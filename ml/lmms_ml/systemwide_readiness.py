"""Ten grouped data-readiness folds. No estimator fitting, imputation or outcomes."""
from __future__ import annotations

import argparse
import json
import platform
import shutil
from collections import Counter
from datetime import datetime, timezone
from importlib.metadata import version
from pathlib import Path

import numpy as np
import pandas as pd

from .systemwide_unsupervised import (ROOT, SOURCE, FEATURES, load_audit, digest, write_csv, write_json,
                                      protected_inventory, require_unchanged)
from .temporal_baseline import verify_inputs, baseline_x

VERSION = 'systemwide-10fold-readiness-v1'
ASSESSMENT_CATEGORIES = ['zero_observed', 'one_observed', 'multiple_observed', 'unknown_withheld_quiz_count']
CONFIG = {'seed': 42, 'folds': 10, 'purpose': 'data readiness only; no outcome labels or supervised evaluation',
          'group_column': 'student_report_id', 'grouping_scope': 'report-local; HMAC unavailable; no identity crosswalk reconstructed',
          'algorithm': 'seeded greedy group allocation; validation-row capacities 45/46; balance marginal class and evidence counts',
          'weights': {'rows': 20, 'groups': 5, 'each_class': 1, 'each_availability': .5,
                      'each_assessment_category': .5, 'withholding': .5, 'operational_evidence': .5},
          'objective': 'increment in weighted squared deviations from per-fold targets, normalized by max(target,1)^2',
          'group_order': 'descending membership count, then seed-42 random tie order over sorted report-local group IDs',
          'fold_ties': 'seeded preference order per assignment; no seed search or outcome stratification',
          'no_imputation_scaling_or_classifier_fit': True, 'model_predictors_unchanged': FEATURES}


def readiness(frame, x, total_source_tasks=5):
    """Metadata only. Preserve unknown quiz counts and distinguish availability from participation."""
    task_classes = [c for c, idx in frame.groupby('class_report_id').groups.items() if x.loc[idx, 'submission_rate'].notna().any()]
    # There are five total source tasks and five classes with an elapsed-task rate.
    # Each such class must therefore have exactly one task. Do not generalize to
    # multiple tasks by reverse-engineering rounded rates; stop if evidence changes.
    if len(task_classes) != total_source_tasks or not x.submission_rate.dropna().isin([0, 100]).all():
        raise ValueError('Exact task-submission counts need additional source records; do not approximate rounded rates.')
    for c,idx in frame.groupby('class_report_id').groups.items():
        if c in task_classes and x.loc[idx,'submission_rate'].isna().any():
            raise ValueError('Class task-eligibility pattern is ambiguous.')
    result = pd.DataFrame(index=frame.index)
    result['quiz_count_withheld'] = frame.quiz_attempt_count__availability.eq('unavailable_source_exclusion')
    result['task_submission_count'] = x.submission_rate.eq(100).astype(int)
    result['observed_assessment_known_lower_bound'] = x.quiz_attempt_count.fillna(0).astype(int) + result.task_submission_count
    result['assessment_category'] = [
        'unknown_withheld_quiz_count' if withheld else ('zero_observed' if n == 0 else 'one_observed' if n == 1 else 'multiple_observed')
        for withheld,n in zip(result.quiz_count_withheld,result.observed_assessment_known_lower_bound)]
    visible_evidence = x[['quiz_avg','task_avg','reading_avg_seconds']].notna().any(axis=1) | (
        x[['submission_rate','quiz_attempt_count','late_submission_count','materials_accessed','material_session_count',
           'reading_total_seconds','activity_count']].fillna(0) > 0).any(axis=1)
    result['operational_evidence'] = np.where(visible_evidence, 'eligible_from_export',
        np.where(result.quiz_count_withheld, 'indeterminate_withholding', 'insufficient_from_export'))
    return result, task_classes


def build_folds(frame, x, evidence, *, seed=42):
    """Class/evidence balancing uses metadata only; no outcome or pseudo-target exists."""
    if len(frame) != 455 or frame.student_report_id.nunique() != 446:
        raise ValueError('Unexpected population for this versioned fold design.')
    classes = sorted(frame.class_report_id.unique())
    names = ['rows','groups'] + ['class_'+c for c in classes]
    parts = [np.ones(len(frame)), np.zeros(len(frame))]
    weights = [20., 5.]
    for c in classes:
        parts.append(frame.class_report_id.eq(c).astype(float).to_numpy()); weights.append(1.)
    for f in ['quiz_avg','task_avg','submission_rate','reading_avg_seconds']:
        names.append(f+'_available'); parts.append(x[f].notna().astype(float).to_numpy()); weights.append(.5)
    for category in ASSESSMENT_CATEGORIES:
        names.append(category); parts.append(evidence.assessment_category.eq(category).astype(float).to_numpy()); weights.append(.5)
    names += ['withheld_quiz_count','operationally_eligible']
    parts += [evidence.quiz_count_withheld.astype(float).to_numpy(), evidence.operational_evidence.eq('eligible_from_export').astype(float).to_numpy()]
    weights += [.5,.5]
    matrix = np.column_stack(parts)
    groups = sorted(frame.groupby('student_report_id').indices.items())
    vectors = []
    for group,idx in groups:
        v = matrix[idx].sum(axis=0); v[1] = 1
        vectors.append(v)
    vectors = np.asarray(vectors)
    rng = np.random.default_rng(seed)
    random_ties = rng.random(len(groups))
    order = sorted(range(len(groups)), key=lambda i: (-len(groups[i][1]), random_ties[i]))
    capacities = np.array([46]*5 + [45]*5)
    rng.shuffle(capacities)
    bins = np.zeros((10,len(names)))
    targets = vectors.sum(axis=0)/10
    scale = np.maximum(targets,1)**2
    assignment = np.full(len(frame),-1,dtype=int)
    for i in order:
        group,idx = groups[i]; v = vectors[i]
        candidates = [int(f) for f in rng.permutation(10) if bins[f,0]+len(idx) <= capacities[f]]
        if not candidates:
            raise ValueError('Whole group cannot fit the fixed capacities; stop rather than split a student.')
        def objective(f):
            return float(np.sum(np.asarray(weights)*((bins[f]+v-targets)**2-(bins[f]-targets)**2)/scale))
        chosen = min(candidates,key=objective)
        bins[chosen] += v
        assignment[idx] = chosen+1
    return assignment, {'dimensions': names, 'weights': weights, 'validation_row_capacities': capacities.tolist(),
                        'targets_per_fold': targets.tolist(), 'allocated_marginals': bins.tolist()}


def validate_folds(frame, assignment):
    if len(assignment) != 455 or set(assignment) != set(range(1,11)):
        raise ValueError('Every row must have exactly one of ten fold assignments.')
    if frame.assign(fold=assignment).groupby('student_report_id').fold.nunique().max() != 1:
        raise ValueError('A student crosses validation folds.')
    checks=[]
    for f in range(1,11):
        valid=assignment==f; train=~valid
        overlap=set(frame.loc[valid,'student_report_id']) & set(frame.loc[train,'student_report_id'])
        if overlap or not valid.any() or not train.any():
            raise ValueError('Empty partition or student overlap.')
        checks.append({'fold':f,'training_observations':int(train.sum()),'validation_observations':int(valid.sum()),
            'training_unique_students':int(frame.loc[train,'student_report_id'].nunique()),
            'validation_unique_students':int(frame.loc[valid,'student_report_id'].nunique()),'group_overlap':len(overlap)})
    if sum(c['validation_observations'] for c in checks)!=455:
        raise ValueError('Validation coverage incomplete.')
    return checks


def run(output):
    output=Path(output).resolve()
    if output.parent != (ROOT/'ml/experiments').resolve() or not output.name.startswith(VERSION) or output.exists():
        raise ValueError('Use a new isolated output directory; no overwrite or resume.')
    frame,x,audit=load_audit()
    source_meta=json.loads((SOURCE/'metadata.json').read_text())
    evidence,task_classes=readiness(frame,x,source_meta['source_table_counts']['tasks'])
    assignment,balancing=build_folds(frame,x,evidence,seed=42)
    again,_=build_folds(frame,x,evidence,seed=42)
    if not np.array_equal(assignment,again):
        raise ValueError('Seed-42 fold reproduction differs.')
    checks=validate_folds(frame,assignment)
    old_dir=ROOT/'ml/results/oop-temporal-10fold-v1'
    old_integrity=json.loads((old_dir/'integrity.json').read_text())
    if digest(old_dir/'integrity.json')!=(old_dir/'integrity.sha256').read_text().split()[0] or any(
            digest(old_dir/name)!=h for name,h in old_integrity['artifact_sha256'].items()):
        raise ValueError('Historical ten-fold integrity mismatch.')
    dataset=ROOT/'storage/app/risk-datasets/oop-temporal-labeled-v1.csv'
    old=verify_inputs(dataset,dataset.with_suffix('.schema.json'),dataset.with_suffix('.provenance.json'))
    old_x=baseline_x(old)
    old_split=json.loads((old_dir/'split-indices.json').read_text())
    before=protected_inventory()
    output.mkdir(parents=True,exist_ok=False)
    try:
        write_json(output/'dataset-audit.json',audit)
        write_json(output/'configuration.json',{**CONFIG,'realized_balance':balancing,
            'task_count_derivation':'5 total source tasks / 5 classes with non-null elapsed-task rate implies exactly 1 per such class; all observed rates are 0 or 100',
            'classes_with_one_elapsed_task':task_classes,'unknown_assessment_counts':'77 withheld quiz counts remain unknown; not zero',
            'operational_evidence_scope':'current policy applied to visible export only, not fresh DB evidence; withheld-only failure would be indeterminate'})
        write_csv(output/'fold-assignments.csv',[{'source_row_position':i,'student_class_report_id':r.student_class_report_id,
            'student_report_id':r.student_report_id,'class_report_id':r.class_report_id,'validation_fold':int(assignment[i])}
            for i,r in frame.iterrows()])
        summaries=[];availability=[];class_rows=[]
        for check in checks:
            f=check['fold']; valid=assignment==f
            row=dict(check,validation_classes=int(frame.loc[valid,'class_report_id'].nunique()))
            for name in ['quiz_avg','task_avg','submission_rate','reading_avg_seconds']:
                row['validation_'+name+'_available']=int(x.loc[valid,name].notna().sum())
            for category in ASSESSMENT_CATEGORIES:
                row['validation_'+category]=int(evidence.loc[valid,'assessment_category'].eq(category).sum())
            for state in ['eligible_from_export','insufficient_from_export','indeterminate_withholding']:
                row['validation_'+state]=int(evidence.loc[valid,'operational_evidence'].eq(state).sum())
            row['validation_missing_predictor_cells']=int(x.loc[valid].isna().sum().sum())
            row['validation_zero_predictor_cells']=int(x.loc[valid].eq(0).sum().sum())
            row['validation_withheld_quiz_rows']=int(evidence.loc[valid,'quiz_count_withheld'].sum())
            summaries.append(row)
            for partition,mask in [('training',~valid),('validation',valid)]:
                for feature in FEATURES:
                    v=x.loc[mask,feature];n=len(v)
                    availability.append({'fold':f,'partition':partition,'predictor':feature,'rows':n,
                        'numeric':int(v.notna().sum()),'missing':int(v.isna().sum()),'zero':int(v.eq(0).sum()),
                        'numeric_percent':100*float(v.notna().mean()),'missing_percent':100*float(v.isna().mean()),
                        'withheld_source_exclusion':int(frame.loc[mask,feature+'__availability'].eq('unavailable_source_exclusion').sum())})
                for c in sorted(frame.class_report_id.unique()):
                    n=int((frame.loc[mask,'class_report_id']==c).sum())
                    class_rows.append({'fold':f,'partition':partition,'class_report_id':c,'observations':n,
                        'percent_partition':100*n/int(mask.sum())})
        write_csv(output/'fold-summary.csv',summaries)
        write_csv(output/'feature-availability-by-fold.csv',availability)
        write_csv(output/'class-distribution-by-fold.csv',class_rows)
        write_csv(output/'fold-summary-statistics.csv',[{'measure':key,'mean':float(np.mean([r[key] for r in summaries])),
            'population_sd':float(np.std([r[key] for r in summaries],ddof=0)),
            'minimum':int(min(r[key] for r in summaries)),'maximum':int(max(r[key] for r in summaries))}
            for key in summaries[0] if key!='fold'])
        write_csv(output/'comparison-feature-missingness.csv',[{'predictor':f,'systemwide_rows':455,
            'systemwide_missing':int(x[f].isna().sum()),'systemwide_missing_percent':100*float(x[f].isna().mean()),
            'historical_oop_rows':108,'historical_oop_missing':int(old_x[f].isna().sum()),
            'historical_oop_missing_percent':100*float(old_x[f].isna().mean())} for f in FEATURES])
        write_json(output/'validation.json',{'status':'passed_data_readiness_only','source_rows':455,'unique_students':446,
            'validation_assignments':455,'each_record_validated_once':True,'whole_student_groups':True,'group_overlap_all_folds':0,
            'reproduced_assignments_exactly':True,'seed':42,'supervised_training':False,'labels_generated':False,
            'models_fitted':0,'preprocessors_fitted':0,'grouping_source':'report-local student_report_id, not reconstructed HMAC',
            'global_assessment_categories':dict(Counter(evidence.assessment_category)),
            'global_operational_evidence':dict(Counter(evidence.operational_evidence)),'fold_checks':checks})
        comparison=['# Comparison with the frozen OOP ten-fold experiment','',
            '| Item | System-wide readiness | Historical OOP supervised experiment |',
            '|---|---|---|',
            '| Population | 455 student-class rows / 446 students / eight classes | 108 rows / 108 students / two classes |',
            '| CV population | All 455 rows, no outer holdout | 86 training rows in CV; 22 held out |',
            '| Split construction | Whole groups; seed 42; balance class/evidence marginals | Ten StratifiedGroupKFold folds within original training partition |',
            '| Target stratification | None: no approved system-wide labels | Approved research endpoint; 32 At-Risk / 54 Not At-Risk in training |',
            '| Overall labels | No labels in export, none joined or generated | 37 At-Risk / 71 Not At-Risk; 36 risk labels are later nonparticipation |',
            '| Prediction boundary | November 6, 2026, 12:27:36 Asia/Manila reporting point | October 15, 2026, 17:59:59 Asia/Manila early cutoff |',
            '| Group identifiers | Report-local IDs, stable within this export | HMAC student_group_key; not predictors |',
            '| Repeat membership | Four students, nine extra observations; grouped intact | No repeat students among 108 observations |',
            '| Assessment opportunities | Source totals: nine quizzes, five tasks; unequal class coverage, no verified required roster | Two mapped pre/posttest class contexts; row task denominators 0 or 1 |',
            '| Missingness | 77 paired quiz-source redactions plus source missingness | Frozen pre-posttest feature reconstruction; no current-posttest redaction |',
            '| Preprocessing now | None fitted | Historical fold-local median imputation/scaling and applicable imbalance treatment |',
            '| Permitted conclusion | Fold coverage, grouping and data-readiness diagnostics | Existing narrowly scoped supervised metrics, with documented limitations |','',
            'The same ten feature names do not make different cutoffs, populations or assessment opportunities equivalent.',
            'Known OOP labels cannot simply be joined to November current indicators: outcomes would precede X.',
            'This readiness partition is not evidence that ten stratified target folds will be feasible after outcomes arrive.',
            'Valid supervised expansion still requires authorization/consent, required-opportunity evidence, a consistent target,',
            'predictor-before-outcome reconstruction, class balance review and grouped train/test design.',
            'No clustering silhouette or other unsupervised diagnostic is compared with supervised risk metrics.',
            'See comparison-feature-missingness.csv for exact, unimputed coverage of all ten fields.',
            f"Historical saved fold validation sizes: {[len(f['validation']) for f in old_split['cv']]}. Existing artifacts were read only."]
        (output/'comparison-with-oop-10fold.md').write_text('\n'.join(comparison)+'\n',encoding='utf-8')
        lines=['# System-wide ten-fold data readiness — NOT supervised training','',
            'All 455 active-scope student-class records, 446 report-local students and eight anonymous classes.',
            'Reporting cutoff: November 6, 2026, 12:27:36 Asia/Manila. Ten v5 numeric fields; source checksum verified.',
            'Seed 42. Each row is validation exactly once and training nine times. Zero student overlap within every fold.','',
            '## Grouping and balance',
            'HMAC keys are absent from this report and no identity crosswalk was exported. Use its verified student_report_id',
            'to keep all repeated memberships together. This key is not asserted stable across unrelated exports.',
            'The allocator is custom grouped balancing, NOT outcome-stratified StratifiedGroupKFold. It uses only class and',
            'availability/observable-evidence marginals. No At-Risk proxy, target, pseudo-label or model prediction is constructed.',
            'Whole larger groups are placed first, followed by seeded single groups, within five 46-row and five 45-row capacities.',
            'configuration.json records the objective, weights, realized marginals and deterministic tie policy.',
            'No seed search or optimization against performance was performed. Balanced data coverage is not proof of generalization.','',
            '| Fold | Training rows | Validation rows | Training students | Validation students | Classes | Group overlap |',
            '|---|---:|---:|---:|---:|---:|---:|']
        for r in summaries:
            lines.append('| '+ ' | '.join(str(r[k]) for k in ['fold','training_observations','validation_observations','training_unique_students','validation_unique_students','validation_classes','group_overlap'])+' |')
        lines+=['','## Evidence accounting',
            'Distinct scored quiz count uses the existing quiz_attempt_count, not retry counts. A withheld count is unknown, not zero.',
            'The 77 quiz-redacted rows are categorized unknown_withheld_quiz_count; any known task submission is only a lower bound.',
            'The source has exactly five total tasks and five classes with a non-null elapsed-task rate. This establishes one task',
            'per such class; their rates are exclusively 0 or 100, so actual submission presence is identifiable for this export.',
            'The workflow fails if that derivation stops being valid; it does not generally multiply rounded rates into counts.',
            'Operational evidence follows observed-learning-v1 on visible values only: zero submission rate alone fails;',
            'a real zero score qualifies. A withheld-only failing row would be indeterminate rather than silently insufficient.',
            'This is not a fresh database evaluation, outcome eligibility proof or revision of any saved risk status.','',
            '## Files and interpretation',
            'fold-assignments.csv contains report-local grouping metadata and validation fold only; these are never X.',
            'fold-summary.csv reports ten validation folds and training complements. Feature/class tables contain both partitions.',
            'fold-summary-statistics.csv uses population SD (ddof=0), not confidence intervals or performance variability.',
            'Source NULLs, legitimate zeros and withheld cells are counted separately. No imputation or scaling is performed.',
            'Reported availability does not establish trustworthy active reading or comparable assessment difficulty.',
            'The source scope is operational enrollment, not verified consent for a broader supervised study.',
            'All records remain included even if they fail operational inference evidence checks.',
            'There is no accuracy, precision, recall, F1, outcome class balance or model artifact in this package.','',
            '## Reproduce in a new directory',
            '```powershell',
            'ml/.venv/Scripts/python.exe -B ml/tools/prepare_systemwide_folds.py --output ml/experiments/systemwide-10fold-readiness-v1-reproduction',
            '```',
            'Use the recorded environment versions. Do not overwrite this package. Source scripts are copied under source/.']
        (output/'README.md').write_text('\n'.join(lines)+'\n',encoding='utf-8')
        require_unchanged(before)
        source_files=[Path(__file__),ROOT/'ml/tools/prepare_systemwide_folds.py']
        (output/'source').mkdir()
        for p in source_files:shutil.copyfile(p,output/'source'/p.name)
        write_json(output/'manifest.json',{'status':'completed_data_readiness_only','generated_at_utc':datetime.now(timezone.utc).isoformat(),
            'config':CONFIG,'dataset_sha256':audit['source_dataset_sha256'],'metadata_sha256':digest(SOURCE/'metadata.json'),
            'software':{'python':platform.python_version(),**{n:version(n) for n in ['numpy','pandas','scikit-learn']}},
            'source_sha256':{p.relative_to(ROOT).as_posix():digest(p) for p in source_files},'protected_input_sha256':before,
            'classifiers_fitted':0,'preprocessors_fitted':0,'labels_generated':False,'database_access':False,'deployment':False})
        write_json(output/'integrity.json',{'algorithm':'SHA-256','artifact_sha256':{p.relative_to(output).as_posix():digest(p) for p in sorted(output.rglob('*')) if p.is_file()}})
        (output/'integrity.sha256').write_text(digest(output/'integrity.json')+'  integrity.json\n',encoding='ascii')
        return {'status':'completed_data_readiness_only','rows':455,'unique_students':446,'folds':checks,
            'all_classes_per_validation_fold':[r['validation_classes'] for r in summaries],
            'operational_evidence':dict(Counter(evidence.operational_evidence)),
            'assessment_categories':dict(Counter(evidence.assessment_category)),'output':output.relative_to(ROOT).as_posix()}
    except Exception as e:
        write_json(output/'FAILED.json',{'status':'failed_do_not_use','exception_class':type(e).__name__})
        raise


def main(argv=None):
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--output',type=Path,default=ROOT/'ml/experiments'/VERSION)
    args=parser.parse_args(argv)
    print(json.dumps(run(args.output),allow_nan=False))
    return 0
