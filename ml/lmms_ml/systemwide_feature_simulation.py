"""Assumption-driven synthetic features on real row identities; never genuine outcomes."""
from __future__ import annotations

import argparse
import hashlib
import json
import platform
import shutil
from collections import Counter
from datetime import datetime, timezone
from importlib.metadata import version
from pathlib import Path

import numpy as np
import pandas as pd
from scipy.stats import poisson

from .systemwide_unsupervised import (ROOT, SOURCE, FEATURES, load_audit, digest, write_csv, write_json,
                                      protected_inventory, require_unchanged)

VERSION='systemwide-synthetic-feature-simulation-v1'
SEED=42
SCENARIOS=[
    {'id':'sparse_new_opportunities','quiz_n':1,'task_n':2,'material_n':1,'participation_p':.35,'repeat_p':.25,'duration_median_seconds':20,'extra_activity_lambda':.5},
    {'id':'moderate_new_opportunities','quiz_n':2,'task_n':3,'material_n':2,'participation_p':.65,'repeat_p':.5,'duration_median_seconds':60,'extra_activity_lambda':1.},
    {'id':'dense_new_opportunities','quiz_n':3,'task_n':4,'material_n':3,'participation_p':.9,'repeat_p':.75,'duration_median_seconds':120,'extra_activity_lambda':2.},
]
CONFIG={'version':VERSION,'seed':SEED,'scenarios':SCENARIOS,'target_labels':'none',
    'scope':'real student-class base rows with simulated feature values; not fully observed research data',
    'score_prior':'Beta(4,2)*100; assumed, not fitted to students, labels or institutional outcomes',
    'duration_prior':'lognormal with scenario median and sigma .7; rounded/clipped to synthetic-only bounds 1..600 seconds per session',
    'completion':'independent common uniforms for fixed opportunity slots, thresholded by scenario participation_p',
    'material_sessions':'one session per accessed hypothetical material plus up to two repeats, Bernoulli repeat_p',
    'activity':'completed hypothetical quizzes + submitted hypothetical tasks + hypothetical sessions + Poisson(extra_activity_lambda)',
    'coupling':'seed-42 SHA-256 row/component substreams reused across scenarios (common random numbers)',
    'source_values':'all numeric values and all integrity-withheld cells immutable',
    'overlay':'only NULL task_avg/submission_rate pairs with no elapsed task opportunity; all hypothetical submitted tasks assumed on time',
    'additional_layer':'new quiz/material/activity/task indicators never merged into protected source predictors',
    'hypothetical_time':'unspecified additional opportunities, not recovered history or events at the source cutoff',
    'predictor_allowlist':FEATURES,'provenance_is_not_X':True,'real_participants':446,'base_rows':455}


def classify(frame):
    records=[]
    for _,r in frame.iterrows():
        for f in FEATURES:
            value=r[f];flag=r[f+'__availability']
            if flag=='unavailable_source_exclusion':
                kind='withheld_integrity';basis='explicit source exclusion; never simulate or recover';certainty='explicit_source_flag'
            elif value!='':
                kind='source_numeric_zero' if float(value)==0 else 'source_numeric_nonzero'
                basis='retained source numeric value; count/total zero can be a computed empty-evidence result, not measured inactivity';certainty='explicit_numeric_source'
            elif f=='submission_rate' or (f=='task_avg' and r.submission_rate==''):
                kind='missing_no_elapsed_task_opportunity';basis='frozen submission_rate NULL means no eligible elapsed tasks';certainty='verified_feature_semantics'
            elif f=='task_avg' and r.submission_rate!='' and float(r.submission_rate)==0:
                kind='missing_no_recorded_task_submission';basis='elapsed-task denominator exists, no qualifying recorded submission; not proof of required nonparticipation or offline inactivity';certainty='recorded_LMS_presence_only'
            elif f=='reading_avg_seconds' and float(r.material_session_count)>0:
                kind='missing_usable_duration_measurement';basis='session exists but no usable duration as of cutoff; unclosed/later-updated/unavailable cause cannot be distinguished';certainty='missing_measurement_known_cause_unknown'
            else:
                kind='other_unknown_missingness';basis='no valid scored quiz attempt or no material session; opportunity versus participation/tracking cause not established';certainty='unknown'
            records.append({'student_class_report_id':r.student_class_report_id,'class_report_id':r.class_report_id,
                'predictor':f,'source_value':value,'source_availability':flag,'category':kind,'evidence_basis':basis,'certainty':certainty})
    return records


def rng_for(row_id,component,seed=SEED):
    stream_seed=int.from_bytes(hashlib.sha256(f'{seed}|{row_id}|{component}'.encode()).digest()[:8],'big')
    return np.random.default_rng(stream_seed),stream_seed


def additional_row(source,scenario):
    row_id=source['student_class_report_id'];p=scenario['participation_p'];blocked=source['quiz_avg__availability']=='unavailable_source_exclusion'
    q,_=rng_for(row_id,'quiz');t,_=rng_for(row_id,'task');m,_=rng_for(row_id,'material');a,_=rng_for(row_id,'activity')
    q_uniform=q.random(3);q_scores=q.beta(4,2,size=3)*100
    t_uniform=t.random(4);t_scores=t.beta(4,2,size=4)*100
    material_uniform=m.random(3);repeats=m.random((3,2));normals=m.normal(size=9)
    quiz_scores=[] if blocked else [round(float(q_scores[i]),2) for i in range(scenario['quiz_n']) if q_uniform[i]<p]
    task_scores=[round(float(t_scores[i]),2) for i in range(scenario['task_n']) if t_uniform[i]<p]
    accessed=[i for i in range(scenario['material_n']) if material_uniform[i]<p]
    sessions=sum(1+int((repeats[i]<scenario['repeat_p']).sum()) for i in accessed)
    durations=[int(np.clip(np.rint(np.exp(np.log(scenario['duration_median_seconds'])+.7*normals[i])),1,600)) for i in range(sessions)]
    extras=int(poisson.ppf(float(a.random()),scenario['extra_activity_lambda']))
    total=sum(durations)
    return {'additional_quiz_opportunities':None if blocked else scenario['quiz_n'],
        'additional_quiz_attempt_count':None if blocked else len(quiz_scores),
        'additional_quiz_avg':round(float(np.mean(quiz_scores)),2) if quiz_scores else None,
        'additional_quiz_percentages_json':json.dumps(quiz_scores) if not blocked else None,
        'additional_task_opportunities':scenario['task_n'],'additional_task_submissions':len(task_scores),
        'additional_task_avg':round(float(np.mean(task_scores)),2) if task_scores else None,
        'additional_submission_rate':round(100*len(task_scores)/scenario['task_n'],2),
        'additional_late_submission_count':0,'additional_task_percentages_json':json.dumps(task_scores),
        'additional_material_opportunities':scenario['material_n'],'additional_materials_accessed':len(accessed),
        'additional_material_session_count':sessions,'additional_measured_session_count':sessions,
        'additional_reading_total_seconds':total,'additional_reading_avg_seconds':round(total/sessions,2) if sessions else None,
        'additional_session_durations_json':json.dumps(durations),
        'additional_activity_count':len(quiz_scores)+len(task_scores)+sessions+extras}


def method_for(field):
    if 'quiz' in field:return 'quiz','assumed new quiz opportunities; Bernoulli participation and Beta(4,2) percentage scores'
    if 'task' in field or 'submission' in field:return 'task','assumed new task opportunities; Bernoulli submissions, Beta(4,2) percentages, on-time constraint'
    if 'activity' in field:return 'activity','hypothetical action count plus Poisson extra events'
    return 'material','assumed new material opens/repeats and bounded lognormal session durations'


def generate(frame,scenario):
    effective=[];ledger=[];provenance=[]
    for _,source in frame.iterrows():
        source=source.to_dict();row_id=source['student_class_report_id'];addition=additional_row(source,scenario)
        can_overlay=source['task_avg']=='' and source['submission_rate']==''
        row={'student_class_report_id':row_id,'student_report_id':source['student_report_id'],'class_report_id':source['class_report_id'],
             'source_reporting_cutoff_at':source['reporting_cutoff_at'],'source_feature_version':source['feature_version'],
             'scenario_id':scenario['id'],'data_origin':'real_rows_with_simulated_features','hypothetical_time':'not_a_historical_capture',
             **{f:source[f] for f in FEATURES}}
        for f in FEATURES:
            synthetic=None
            if can_overlay and f=='submission_rate':synthetic=addition['additional_submission_rate']
            if can_overlay and f=='task_avg':synthetic=addition['additional_task_avg']
            if synthetic is not None:row[f]=f'{synthetic:.2f}'
            protected=source[f+'__availability']=='unavailable_source_exclusion'
            reason=('protected_withheld' if protected else 'protected_source_numeric' if source[f]!='' else
                    'no_elapsed_tasks_hypothetical_new_opportunities' if can_overlay and f in ['task_avg','submission_rate'] else
                    'not_filled_would_conflict_with_protected_counts_or_totals_or_unknown_cause')
            provenance.append({'scenario_id':scenario['id'],'student_class_report_id':row_id,'layer':'ten_predictor_overlay','field':f,
                'original_value':source[f],'synthetic_value':synthetic,'effective_value':row[f],
                'is_synthetic':synthetic is not None,'generation_method':method_for('additional_task')[1] if synthetic is not None else 'retained_source',
                'random_seed':SEED,'stream_seed':rng_for(row_id,'task')[1] if synthetic is not None else None,
                'eligibility_reason':reason,'source_availability':source[f+'__availability']})
        effective.append(row)
        ledger.append({'scenario_id':scenario['id'],'student_class_report_id':row_id,'class_report_id':source['class_report_id'],
            'data_origin':'hypothetical_additional_opportunities_only','quiz_protection':'blocked_source_withheld' if source['quiz_avg__availability']=='unavailable_source_exclusion' else 'additional_not_replacement',**addition})
        for f,value in addition.items():
            component,method=method_for(f);protected=value is None and 'quiz' in f and source['quiz_avg__availability']=='unavailable_source_exclusion'
            provenance.append({'scenario_id':scenario['id'],'student_class_report_id':row_id,'layer':'hypothetical_addition','field':f,
                'original_value':None,'synthetic_value':value,'effective_value':value,'is_synthetic':not protected,
                'generation_method':'blocked_source_withheld' if protected else method,'random_seed':SEED,
                'stream_seed':None if protected else rng_for(row_id,component)[1],
                'eligibility_reason':'protected_withheld_no_quiz_generation' if protected else 'additional_hypothetical_period; no counterpart in original dataset; not recovered history',
                'source_availability':'not_an_original_field'})
    return effective,ledger,provenance


def validate(frame,effective,ledger):
    if not (len(effective)==len(ledger)==len(frame)):raise ValueError('Population mismatch.')
    for (_,source),row,extra in zip(frame.iterrows(),effective,ledger):
        if row['student_class_report_id']!=source.student_class_report_id or extra['student_class_report_id']!=source.student_class_report_id:raise ValueError('Row alignment changed.')
        for f in FEATURES:
            protected=source[f]!='' or source[f+'__availability']=='unavailable_source_exclusion'
            if protected and row[f]!=source[f]:raise ValueError('Protected real/withheld value changed.')
            changed=row[f]!=source[f]
            if changed and not(f in ['task_avg','submission_rate'] and source.task_avg=='' and source.submission_rate==''):
                raise ValueError('Unpermitted overlay.')
            if row[f]!='':
                v=float(row[f])
                if not np.isfinite(v) or v<0 or (f in ['quiz_avg','task_avg','submission_rate'] and v>100):raise ValueError('Out-of-bounds effective value.')
                if f in ['quiz_attempt_count','late_submission_count','materials_accessed','material_session_count','activity_count'] and v!=int(v):raise ValueError('Fractional effective count.')
        tasks=json.loads(extra['additional_task_percentages_json']);n=extra['additional_task_opportunities'];submitted=extra['additional_task_submissions']
        if len(tasks)!=submitted or not 0<=submitted<=n or extra['additional_submission_rate']!=round(100*submitted/n,2):raise ValueError('Inconsistent hypothetical submissions.')
        expected=round(float(np.mean(tasks)),2) if tasks else None
        if extra['additional_task_avg']!=expected or extra['additional_late_submission_count']!=0:raise ValueError('Inconsistent hypothetical task scores.')
        if source.task_avg=='' and source.submission_rate=='':
            if float(row['submission_rate'])!=extra['additional_submission_rate']:raise ValueError('Overlay rate mismatch.')
            if (row['task_avg']=='')!=(expected is None) or (expected is not None and float(row['task_avg'])!=expected):raise ValueError('Overlay score mismatch.')
        durations=json.loads(extra['additional_session_durations_json']);sessions=extra['additional_material_session_count']
        if len(durations)!=sessions or sum(durations)!=extra['additional_reading_total_seconds']:raise ValueError('Duration sum mismatch.')
        if not (0<=extra['additional_materials_accessed']<=extra['additional_material_opportunities'] and extra['additional_materials_accessed']<=sessions<=3*extra['additional_materials_accessed']):raise ValueError('Material count mismatch.')
        avg=round(sum(durations)/sessions,2) if sessions else None
        if extra['additional_reading_avg_seconds']!=avg or extra['additional_measured_session_count']!=sessions:raise ValueError('Duration denominator mismatch.')
        if any(type(v) is not int or not 1<=v<=600 for v in durations):raise ValueError('Invalid hypothetical duration.')
        if source.quiz_avg__availability=='unavailable_source_exclusion':
            if any(extra[f] is not None for f in extra if f.startswith('additional_quiz')):raise ValueError('Withheld quiz replacement attempted.')
            quiz_count=0
        else:
            scores=json.loads(extra['additional_quiz_percentages_json']);quiz_count=len(scores)
            if quiz_count!=extra['additional_quiz_attempt_count'] or not 0<=quiz_count<=extra['additional_quiz_opportunities']:raise ValueError('Quiz count mismatch.')
            if extra['additional_quiz_avg']!=(round(float(np.mean(scores)),2) if scores else None):raise ValueError('Quiz mean mismatch.')
            if any(not 0<=v<=100 for v in scores):raise ValueError('Quiz percentage bounds.')
        if any(not 0<=v<=100 for v in tasks):raise ValueError('Task percentage bounds.')
        if extra['additional_activity_count']<quiz_count+submitted+sessions:raise ValueError('Activity/action mismatch.')
        for f,v in extra.items():
            if f.endswith(('count','opportunities','submissions','accessed')) and v is not None and (type(v) is not int or v<0):raise ValueError('Invalid hypothetical count.')
    return {'rows':len(frame),'protected_numeric_cells_unchanged':True,'all_genuine_zero_cells_unchanged':True,
        'withheld_cells_unchanged':True,'no_source_values_clamped':True,'conditional_task_submission_consistency':True,
        'hypothetical_duration_consistency':True,'quiz_additions_never_merged_into_X':True,'models_fitted':0,'risk_labels_created':0,
        'original_duration_reconciliation':'not imposed: original averages can use only measured sessions, not all material opens'}


def numeric_frame(rows):
    return pd.DataFrame(rows)[FEATURES].replace('',np.nan).astype(float)


def stats(values):
    v=np.asarray([float(x) for x in values if x is not None and x!=''],dtype=float)
    return {'numeric':int(len(v)),'mean':float(v.mean()) if len(v) else None,'median':float(np.median(v)) if len(v) else None,
            'population_sd':float(v.std(ddof=0)) if len(v) else None,'minimum':float(v.min()) if len(v) else None,'maximum':float(v.max()) if len(v) else None}


def profiles(x):
    return len({tuple(None if pd.isna(v) else float(v) for v in row) for row in x.to_numpy()})


def run(output):
    output=Path(output).resolve()
    if output.parent!=(ROOT/'ml/experiments').resolve() or not output.name.startswith(VERSION) or output.exists():raise ValueError('Use a new isolated directory; never overwrite.')
    frame,x,audit=load_audit();before=protected_inventory();cells=classify(frame)
    output.mkdir(parents=True,exist_ok=False)
    try:
        (output/'source').mkdir()
        for name in ['checksums.sha256']+[line.split(None,1)[1].strip() for line in (SOURCE/'checksums.sha256').read_text().splitlines()]:
            with (output/'source'/name).open('xb') as target:target.write((SOURCE/name).read_bytes())
        write_json(output/'original-dataset-hash.json',{'sha256':audit['source_dataset_sha256'],'original':str((SOURCE/'LMMS_All_Students_Engineered_Features.csv').relative_to(ROOT)),
            'copy':'source/LMMS_All_Students_Engineered_Features.csv','byte_identical':digest(output/'source/LMMS_All_Students_Engineered_Features.csv')==audit['source_dataset_sha256']})
        write_csv(output/'source-cell-audit.csv',cells)
        reason_counts=Counter((r['predictor'],r['category']) for r in cells)
        write_csv(output/'missingness-reason-summary.csv',[{'predictor':f,'category':c,'cells':n} for (f,c),n in sorted(reason_counts.items())])
        write_json(output/'source-audit.json',{**audit,'category_counts':dict(Counter(r['category'] for r in cells)),
            'cause_limits':'No quiz opportunity/applicability inventory in this export; 477 causes remain unknown. Missing duration cause is not proof tracking was disabled.',
            'participation_limits':'45 task score NULLs accompany no recorded qualifying submission, not a verified required nonparticipation label.'})
        write_json(output/'simulation-configuration.json',CONFIG)
        comparison=[];add_distributions=[];all_ledger=[];all_provenance=[];coverage=[];quality=[];sensitivity=[]
        for scenario in SCENARIOS:
            effective,ledger,provenance=generate(frame,scenario)
            q=validate(frame,effective,ledger)
            again,ledger2,provenance2=generate(frame,scenario)
            if (effective,ledger,provenance)!=(again,ledger2,provenance2):raise ValueError('Reproducibility failure.')
            q.update(scenario_id=scenario['id'],reproduced_exactly=True)
            quality.append(q);all_ledger+=ledger;all_provenance+=provenance
            write_csv(output/(scenario['id']+'.csv'),effective)
            sx=numeric_frame(effective);modified=sx.notna()&x.isna()
            for f in FEATURES:
                source_stats=stats(x[f].dropna());sim_stats=stats(sx[f].dropna())
                comparison.append({'scenario_id':scenario['id'],'predictor':f,'source_missing':int(x[f].isna().sum()),
                    'effective_missing':int(sx[f].isna().sum()),'source_zero':int(x[f].eq(0).sum()),'effective_zero':int(sx[f].eq(0).sum()),
                    'simulated_overlay_cells':int(modified[f].sum()),**{'source_'+k:v for k,v in source_stats.items()},**{'effective_'+k:v for k,v in sim_stats.items()}})
            for f in ledger[0]:
                if f.startswith('additional_') and not f.endswith('_json'):
                    add_distributions.append({'scenario_id':scenario['id'],'field':f,**stats([r[f] for r in ledger])})
            for c,idx in frame.groupby('class_report_id').groups.items():
                coverage.append({'scenario_id':scenario['id'],'class_report_id':c,'base_rows':len(idx),
                    'rows_with_task_overlay':int(modified.loc[idx].any(axis=1).sum()),'task_overlay_cells':int(modified.loc[idx].sum().sum()),
                    'additional_hypothetical_rows':len(idx),'quiz_hypothesis_blocked_rows':int(frame.loc[idx,'quiz_avg__availability'].eq('unavailable_source_exclusion').sum())})
            sensitivity.append({'scenario_id':scenario['id'],'seed':SEED,'real_rows':455,'unique_real_students':446,
                'task_overlay_rows':int(modified.any(axis=1).sum()),'simulated_overlay_cells':int(modified.sum().sum()),
                'source_missing_cells':int(x.isna().sum().sum()),'effective_missing_cells':int(sx.isna().sum().sum()),
                'source_numeric_profiles':profiles(x),'effective_numeric_profiles':profiles(sx),
                'hypothetical_new_task_opportunities_per_class':scenario['task_n'],'hypothetical_participation_p':scenario['participation_p']})
        write_csv(output/'hypothetical-additions.csv',all_ledger)
        write_csv(output/'field-level-provenance.csv',all_provenance)
        write_csv(output/'real-versus-synthetic-feature-comparison.csv',comparison)
        write_csv(output/'hypothetical-addition-distributions.csv',add_distributions)
        write_csv(output/'class-simulation-coverage.csv',coverage)
        write_csv(output/'scenario-sensitivity.csv',sensitivity)
        write_json(output/'data-quality-report.json',{'status':'passed_simulation_constraints','scenario_checks':quality,
            'original_numeric_values_changed':0,'original_zero_values_changed':0,'withheld_values_changed':0,
            'no_actual_records_or_outcomes_created':True,'provenance_rows':len(all_provenance)})
        write_json(output/'reproducibility-check.json',{'status':'passed','base_seed':SEED,'common_random_numbers_across_scenarios':True,
            'generation_repeated_per_scenario':2,'all_generated_rows_and_provenance_exactly_equal':True,'no_model_fitting':True})
        (output/'scenario-assumptions.md').write_text(ASSUMPTIONS,encoding='utf-8')
        (output/'oop-augmentation-proposal.md').write_text(OOP_PROPOSAL,encoding='utf-8')
        readme=['# Real LMMS rows with simulated features — SIMULATION ONLY','',
            '455 real student-class base records / 446 students / eight anonymous classes. No new students or labels.',
            'Three alternative scenarios each contain the same 455 rows; do not add them into 1,365 genuine observations.',
            'The source snapshot is byte-preserved. Every numerical original, including all 1,578 zero cells, remains unchanged.',
            'All 154 integrity-withheld cells stay NULL. No scores, predictions, source records or historical packages are overwritten.','',
            'Only the 170 rows without elapsed task opportunities can receive a missing-only task overlay.',
            'These are hypothetical additional opportunities, not recovered historical measurements or observations at the source cutoff.',
            'Quiz means cannot be filled while preserving real zero attempt counts. Reading means cannot be filled with positive',
            'values while preserving zero duration totals. Those fields therefore remain missing in the ten-column datasets.',
            'Quiz/material/activity experimentation is separate in hypothetical-additions.csv, never merged into protected predictors.','',
            '| Scenario | Simulated overlay cells | Remaining missing cells | Distinct numeric profiles |',
            '|---|---:|---:|---:|']
        for r in sensitivity:readme.append(f"| {r['scenario_id']} | {r['simulated_overlay_cells']} | {r['effective_missing_cells']} | {r['effective_numeric_profiles']} |")
        readme+=['','See source-audit.json and source-cell-audit.csv for confidence-qualified missingness causes.',
            'source_numeric_zero includes legitimate computed empty-evidence counts/totals; it is not always measured inactivity.',
            'No missing score is presumed unrecorded; no absent submission is labeled At-Risk.',
            'The original source cutoff remains source metadata only; synthetic scenarios have no asserted historical timestamp.','',
            '## Interpretation and reproducibility',
            'Any apparent coverage/diversity gain is manufactured by assumptions, not evidence of real behavior or more participants.',
            'Distributions are declared priors, not calibrated using full real data, labels, class identity or model predictions.',
            'Scenario changes use common row/component random substreams to compare assumptions without seed search.',
            'All ten feature names are the declared numerical schema. Scenario/origin/group/class/provenance fields are never predictors.',
            'Never describe these files as fully observed system-wide research data or approved supervised training observations.',
            'No classifier training, SVM inference, academic-risk metrics, official grades or synthetic outcome labels exist.',
            'Simulation data should remain private; report-local identifiers are linkable, not proof of irreversible anonymity.','',
            'Files: three scenario CSVs; immutable source copy/hash; source audit; cell provenance; distribution, class coverage and',
            'sensitivity tables; quality/reproducibility reports; assumptions; optional OOP proposal; environment and integrity.',
            'Reproduce only into a new directory using the same recorded environment:',
            '```powershell',
            'ml/.venv/Scripts/python.exe -B ml/tools/simulate_systemwide_features.py --output ml/experiments/systemwide-synthetic-feature-simulation-v1-reproduction',
            '```',
            'Reproducibility tests (file-only; no model fitting or database access):',
            '```powershell',
            "$env:PYTHONPATH='ml'",
            'ml/.venv/Scripts/python.exe -B -m pytest ml/tests/test_systemwide_feature_simulation.py -q -p no:cacheprovider',
            '```']
        (output/'README.md').write_text('\n'.join(readme)+'\n',encoding='utf-8')
        write_json(output/'environment.json',{'python':platform.python_version(),**{n:version(n) for n in ['numpy','pandas','scipy']}})
        require_unchanged(before)
        (output/'generator-source').mkdir()
        scripts=[Path(__file__),ROOT/'ml/tools/simulate_systemwide_features.py',ROOT/'ml/tests/test_systemwide_feature_simulation.py']
        for p in scripts:shutil.copyfile(p,output/'generator-source'/p.name)
        write_json(output/'manifest.json',{'status':'completed_simulation_only','generated_at_utc':datetime.now(timezone.utc).isoformat(),
            'source_dataset_sha256':audit['source_dataset_sha256'],'config':CONFIG,'real_rows_per_scenario':455,'unique_real_students':446,
            'risk_labels_created':0,'models_trained':0,'database_access':False,'inference':False,'deployment':False,
            'protected_input_sha256':before,'source_sha256':{p.relative_to(ROOT).as_posix():digest(p) for p in scripts}})
        write_json(output/'integrity.json',{'algorithm':'SHA-256','artifact_sha256':{p.relative_to(output).as_posix():digest(p) for p in sorted(output.rglob('*')) if p.is_file()}})
        (output/'integrity.sha256').write_text(digest(output/'integrity.json')+'  integrity.json\n',encoding='ascii')
        return {'status':'completed_simulation_only','source_categories':dict(Counter(r['category'] for r in cells)),
                'sensitivity':sensitivity,'output':output.relative_to(ROOT).as_posix()}
    except Exception as e:
        write_json(output/'FAILED.json',{'status':'failed_do_not_use','exception_class':type(e).__name__});raise


ASSUMPTIONS='''# Scenario assumptions and unresolved source missingness

These are invented numerical fixtures on real row identities, not real student activity.
The priors are explicit hypotheses; they are not estimated from outcomes or chosen
to achieve a risk-class balance. Beta(4,2) has expected percentage 66.67 with bounded
0–100 support; that number is not a pass/fail threshold and no labels are produced.

Sparse/moderate/dense mean fewer/more invented opportunities and participation,
not weak/strong students or academic-risk categories. Each class receives the same
scenario opportunity quantities. Row/component randomness is reproducible with seed
42 and reused across scenarios; no donor sampling or seed optimization is performed.

Only task_avg and submission_rate can be overlaid where BOTH are source NULL,
which the frozen builder identifies as no elapsed task opportunity. New tasks are
hypothetical, not recovered assignments. No synthetic completion means a NULL task
average, not a zero score. Existing late_submission_count=0 stays unchanged; all
new hypothetical submissions are assumed on time. Existing actual task averages and
submission rates (including zero) are protected, even if more convenient to fill.

All quiz counts are already observed/computed or integrity-withheld. A missing quiz
average with a genuine zero attempt count cannot be filled consistently without
changing that zero. The independent additional-quiz ledger is not a replacement:
for all 77 integrity-withheld rows, quiz generation is entirely blocked. Remaining
additional quizzes describe an unspecified new period and never enter the overlay.

Reading-average NULLs with session records establish missing usable measurements,
not their precise cause. Positive invented durations cannot be merged while keeping
real zero totals. Additional material sessions/durations/activity are therefore only
in the separate hypothetical ledger. All hypothetical sessions have measured synthetic
durations, so their average denominator is explicitly known. Original reading averages
can use fewer measured sessions than total opens; do not force original average*all
sessions=total, fabricate duration from wall-clock gaps or claim verified engagement.

Task-average NULL plus zero submission rate means no qualifying LMS submission,
not proven required nonparticipation or offline inactivity. Quiz opportunity absence
cannot be distinguished reliably from no valid scored participation in this export;
those causes remain unknown. Never turn unknown missingness into actual scores.

Provenance records every overlay field and hypothetical field, its original value
(NULL when no original field exists), synthetic value, origin, method, scenario,
base/stream seeds and eligibility reason. Hypothetical fields with no completion
retain NULL scores. None of this provenance is an ML predictor or target.
'''

OOP_PROPOSAL='''# Optional OOP augmentation — proposal only, NOT executed

Do not append the 455 simulation rows to the 108 labeled OOP cohort. They lack
approved genuine targets; do not obtain targets from SVM predictions or clusters.
Do not assign an original label automatically to arbitrary changed feature vectors:
that requires an explicitly approved label-preservation assumption and methodology.

If an OOP training-only augmentation study is separately approved, retain the exact
genuine cohort/labels and saved student-group outer split and CV assignments. Fit
or calibrate any generator using only the current training partition, independently
inside each CV fit. Do not use the full 455 pool or held-out OOP measurements to
calibrate it. Validation and final test remain genuine, unmodified and student-disjoint.
Document synthetic rows separately from real participants and require compatible
feature combinations. No final holdout-driven search, no deployed-model replacement,
and no claim that synthetic features establish additional real academic outcomes.
'''


def main(argv=None):
    p=argparse.ArgumentParser(description=__doc__);p.add_argument('--output',type=Path,default=ROOT/'ml/experiments'/VERSION)
    args=p.parse_args(argv);print(json.dumps(run(args.output),allow_nan=False));return 0
