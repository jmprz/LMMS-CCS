"""Separate authorized ten-fold OOP experiment; no database or deployment access."""
from __future__ import annotations
import argparse
import csv
import hashlib
import json
import platform
import warnings
from collections import Counter
from datetime import datetime, timezone
from importlib.metadata import version
from pathlib import Path
import joblib
import numpy as np
import pandas as pd
from sklearn.model_selection import StratifiedGroupKFold
from .dataset import sha256
from .imbalance import STRATEGIES, check_sampling_feasibility, imbalance_record
from .modeling import MODEL_NAMES, build_pipeline, check_partition, metrics, partition_summary, preprocessing_record
from .runner import ROOT, make_manifest, write_json
from .temporal_baseline import METRICS, baseline_x, indices_record, verify_inputs
from .temporal_imbalance import WEIGHT_SUPPORTED, summarize_folds
from .temporal_svm_tuning import CONFIGURATIONS, SELECTION_POLICY, select_configuration
VERSION = 'oop-temporal-10fold-v1'
AUDITED_FOLDS_SHA = 'afbf4f563f5412e934c318f87295ca3bf413b72f36eeb8b2f2557bf4cc293742'
FINAL_MANIFEST_SHA = '1c883807c17ec52b104d191c3e9b1347227a67980c14e2426932a06b0aa17ff7'
ORIGINAL_SPLIT_SHA = 'a6e94b80e18869a21744dda2eb48bd41d9542b9398276d9e4d9fe3a533318990'
TUNED_STRATEGIES = ('class_weight', 'smote')
LIMITATIONS = ['108 genuine students, two OOP classes, 86 training and 22 reused holdout; no external validation.', 'Five At-Risk holdout students; each changes recall by 20 percentage points. Repeated holdout inspection means this is not a new independent test.', '36/37 At-Risk labels reflect later nonparticipation; one reflects below-70 performance. Not validated failing-grade prediction.', 'Validation folds have 8-9 students and 1-6 At-Risk cases; singleton-positive folds yield 0% or 100% recall. Class and intervention differences may confound results.', 'The same CV folds select and describe configurations; no nested CV. Population SD across dependent folds is not a confidence interval or significance test.', 'SMOTE remains experimental pending adviser approval. Interpolated/fractional feature combinations are not genuine additional students.', 'Resampling is training-only. No synthetic FPROG data; genuine validation and holdout only. Tree+SMOTE scaling preserves the historical preprocessing exception.', 'Pooled OOF classification metrics are descriptive, not selection criteria. Pooled ROC-AUC is unavailable across independently fitted score scales (especially SVM margins); per-fold AUC is retained.', 'No seed, threshold, kernel, feature or SMOTE-neighbor search; no full-cohort fit, model deployment or inference configuration change.']

def stamp():
    return datetime.now(timezone.utc).isoformat()

def read(path):
    return json.loads(Path(path).read_text(encoding='utf-8'))

def inventory(root):
    return {p.relative_to(root).as_posix(): sha256(p) for p in sorted(root.rglob('*')) if p.is_file()}

def protected_inventory():
    paths = []
    for name in ['ml', 'app', 'config', 'routes', 'resources/views', 'docs', 'storage/app/risk-datasets']:
        paths.extend((p for p in (ROOT / name).rglob('*') if p.is_file() and (not {'.venv', '__pycache__', '.pytest_cache'}.intersection(p.parts))))
    return {p.relative_to(ROOT).as_posix(): sha256(p) for p in sorted(set(paths))}

def require_unchanged(hashes):
    if any((not (ROOT / name).is_file() or sha256(ROOT / name) != digest for name, digest in hashes.items())):
        raise ValueError('Protected input changed; stop and review. No historical hash is updated.')

def seal(folder):
    write_json(folder / 'integrity.json', {'algorithm': 'SHA-256', 'artifact_sha256': inventory(folder)})
    with (folder / 'integrity.sha256').open('x', encoding='ascii') as f:
        f.write(sha256(folder / 'integrity.json') + '  integrity.json\n')

def verify_integrity(folder):
    expected = (folder / 'integrity.sha256').read_text().split()[0]
    if sha256(folder / 'integrity.json') != expected:
        raise ValueError('Integrity inventory checksum mismatch.')
    actual = inventory(folder)
    actual.pop('integrity.json')
    actual.pop('integrity.sha256')
    if actual != read(folder / 'integrity.json')['artifact_sha256']:
        raise ValueError('Experiment artifacts changed, missing or unexpected.')
    return len(actual)

def fold_digest(folds):
    rows = [{'fit': a.tolist(), 'validation': b.tolist()} for a, b in folds]
    return hashlib.sha256(json.dumps(rows, sort_keys=True, separators=(',', ':')).encode()).hexdigest()

def validate_folds(y, groups, train, test, folds):
    check_partition(y, groups, train, test)
    if len(train) != len(set(train)) or len(test) != len(set(test)) or set(train) | set(test) != set(range(len(y))):
        raise ValueError('Outer indices must cover the cohort exactly once.')
    if len(folds) != 10:
        raise ValueError('Exactly ten folds required; no fallback.')
    seen = []
    for fit, valid in folds:
        check_partition(y, groups, fit, valid)
        if len(fit) != len(set(fit)) or len(valid) != len(set(valid)) or set(fit) & set(valid) or (set(fit) | set(valid) != set(train)) or set(groups[fit]) & set(groups[test]) or set(groups[valid]) & set(groups[test]):
            raise ValueError('Fold coverage, duplicate indices or holdout leakage invalid.')
        check_sampling_feasibility(y[fit], 'smote', k_neighbors=5)
        seen.extend(valid.tolist())
    if Counter(seen) != Counter(train.tolist()):
        raise ValueError('Each training row must be validated exactly once.')

def construct_folds(data, train, test):
    folds = [(train[a], train[b]) for a, b in StratifiedGroupKFold(n_splits=10, shuffle=True, random_state=42).split(np.zeros(len(train)), data.y[train], data.groups[train])]
    validate_folds(data.y, data.groups, train, test, folds)
    if fold_digest(folds) != AUDITED_FOLDS_SHA:
        raise ValueError('Assignments differ from reviewed Phase 1 construction.')
    return folds

def preflight(dataset, schema, provenance):
    final = ROOT / 'ml/results/oop-temporal-final-candidate-v1'
    if sha256(final / 'manifest.json') != FINAL_MANIFEST_SHA:
        raise ValueError('Historical final manifest differs.')
    frozen = read(final / 'manifest.json')
    for name, digest in frozen['artifact_sha256'].items():
        if sha256(final / name) != digest:
            raise ValueError('Historical final artifact differs.')
    for name, digest in frozen['source_sha256'].items():
        if sha256(ROOT / name) != digest:
            raise ValueError('Historical source artifact differs.')
    data = verify_inputs(dataset, schema, provenance)
    refs = {k: read(ROOT / f'ml/results/oop-temporal-{v}-v1/manifest.json') for k, v in [('baseline', 'baseline'), ('imbalance', 'imbalance'), ('tuning', 'svm-tuning')]}
    for ref in refs.values():
        for name, digest in ref['implementation_sha256'].items():
            p = ROOT / 'ml' / name if name.startswith('requirements') else Path(__file__).parent / name
            if sha256(p) != digest:
                raise ValueError('Historical script/dependency changed.')
    software = {'python': platform.python_version(), **{n: version(n) for n in ('numpy', 'pandas', 'scipy', 'scikit-learn', 'imbalanced-learn', 'joblib', 'threadpoolctl')}}
    if software != frozen['software']:
        raise ValueError('Installed environment differs.')
    split = ROOT / 'ml/results/oop-temporal-baseline-v1/split-indices.json'
    if sha256(split) != ORIGINAL_SPLIT_SHA:
        raise ValueError('Original split bytes changed.')
    payload = read(split)
    train = np.asarray(payload['train'], dtype=int)
    test = np.asarray(payload['test'], dtype=int)
    if (len(train), len(test), len(set(data.groups))) != (86, 22, 108):
        raise ValueError('Reviewed population changed.')
    if list(baseline_x(data)) != frozen['predictors']:
        raise ValueError('Frozen ten-predictor order differs.')
    return (data, refs, train, test, construct_folds(data, train, test))

def pipeline_for(name, strategy, reference, parameters=None):
    pipe = build_pipeline(name, seed=42, strategy=strategy, smote_k=5)
    expected = dict(reference)
    if strategy == 'class_weight':
        if name not in WEIGHT_SUPPORTED:
            raise ValueError('Unsupported class weighting; no substitution.')
        expected['class_weight'] = 'balanced'
    if parameters is not None:
        if name != 'svm' or parameters not in CONFIGURATIONS:
            raise ValueError('Outside approved grid.')
        pipe.set_params(**{'model__' + k: v for k, v in parameters.items()})
        expected.update(parameters)
    if pipe.named_steps['model'].get_params() != expected:
        raise ValueError('Model settings differ from approved comparison.')
    if ('sampler' in pipe.named_steps) != (strategy in ('random_over', 'smote')):
        raise ValueError('Unexpected sampling pipeline.')
    return pipe

def predictions(pipe, x, y):
    predicted = pipe.predict(x)
    if hasattr(pipe, 'predict_proba'):
        scores = pipe.predict_proba(x)[:, list(pipe.classes_).index(1)]
        kind = 'probability_of_at_risk'
    elif hasattr(pipe, 'decision_function'):
        scores = pipe.decision_function(x)
        kind = 'decision_function_not_calibrated_probability'
    else:
        scores, kind = (None, 'unavailable')
    return ({**metrics(y, predicted, scores), 'roc_score_kind': kind}, predicted, scores)

def pool_oof(records, training_y):
    if Counter((r['row_position'] for r in records)) != Counter(training_y.index.tolist()):
        raise ValueError('OOF coverage invalid.')
    ordered = sorted(records, key=lambda r: r['row_position'])
    actual = [r['y_true'] for r in ordered]
    if actual != training_y.loc[[r['row_position'] for r in ordered]].tolist():
        raise ValueError('OOF labels misaligned.')
    return {**metrics(actual, [r['y_pred'] for r in ordered]), 'scope': 'pooled genuine training OOF, not holdout', 'roc_auc_policy': 'not pooled across fitted score scales; use per-fold AUC', 'used_for_selection': False, 'real_rows': len(ordered), 'synthetic_rows': 0}

def cross_validate(tx, ty, tg, folds, factory, strategy):
    """Only training data enters; no holdout dataframe or labels."""
    if list(tx.index) != list(ty.index) or list(ty.index) != list(tg.index):
        raise ValueError('Training inputs misaligned.')
    results = []
    oof = []
    for number, (fit, valid) in enumerate(folds, 1):
        if set(fit) & set(valid) or set(fit) | set(valid) != set(tx.index) or set(tg.loc[fit]) & set(tg.loc[valid]) or (len(set(ty.loc[fit])) != 2) or (len(set(ty.loc[valid])) != 2):
            raise ValueError('Invalid training-only partition.')
        check_sampling_feasibility(ty.loc[fit], strategy, k_neighbors=5)
        pipe = factory()
        pipe.fit(tx.loc[fit], ty.loc[fit].to_numpy())
        evaluated, predicted, scores = predictions(pipe, tx.loc[valid], ty.loc[valid].to_numpy())
        results.append({'fold': number, 'metrics': evaluated, 'preprocessing': preprocessing_record(pipe), 'imbalance': imbalance_record(pipe, ty.loc[fit].to_numpy(), strategy), 'real_training_rows': len(fit), 'real_validation_rows': len(valid), 'validation_class_counts': {'at_risk': int((ty.loc[valid] == 1).sum()), 'not_at_risk': int((ty.loc[valid] == 0).sum())}, 'student_group_overlap': 0, 'validation_synthetic_rows': 0})
        oof.extend(({'row_position': int(p), 'fold': number, 'y_true': int(ty.loc[p]), 'y_pred': int(predicted[i]), 'score': float(scores[i]) if scores is not None else None, 'score_kind': evaluated['roc_score_kind']} for i, p in enumerate(valid)))
    mean, sd = summarize_folds(results)
    return {'cv': results, 'cv_mean_metrics': mean, 'cv_std_metrics': sd, 'cv_std_definition': 'population SD across ten folds, ddof=0; not confidence interval', 'pooled_oof_metrics': pool_oof(oof, ty), 'oof_predictions': oof}

def csv_file(path, rows):
    if not rows:
        raise ValueError('Cannot export empty comparison.')
    with path.open('x', encoding='utf-8', newline='') as f:
        w = csv.DictWriter(f, fieldnames=list(rows[0]))
        w.writeheader()
        w.writerows(rows)

def flat(record):
    return {'algorithm': record['algorithm'], 'strategy': record['strategy'], 'C': record.get('parameters', {}).get('C'), 'gamma': record.get('parameters', {}).get('gamma'), **{prefix + k: record[field][k] for prefix, field in [('holdout_', 'holdout_metrics'), ('cv_mean_', 'cv_mean_metrics'), ('cv_sd_', 'cv_std_metrics'), ('pooled_oof_', 'pooled_oof_metrics')] for k in METRICS}}

def fold_report(data, train, test, folds):
    rows = []
    for number, (fit, valid) in enumerate(folds, 1):
        row = {'fold': number}
        for prefix, pos in [('training', fit), ('validation', valid)]:
            s = partition_summary(data, pos)
            row.update({prefix + '_rows': len(pos), prefix + '_unique_students': s['unique_students'], prefix + '_at_risk': s['target_counts']['at_risk'], prefix + '_not_at_risk': s['target_counts']['not_at_risk']})
            for code in ['OOPRG_2A', 'OOPRG_2B']:
                row[prefix + '_' + code] = int((data.frame.iloc[pos].class_code == code).sum())
        row.update(train_validation_overlap=len(set(data.groups[fit]) & set(data.groups[valid])), train_holdout_overlap=len(set(data.groups[fit]) & set(data.groups[test])), validation_holdout_overlap=len(set(data.groups[valid]) & set(data.groups[test])), both_labels_in_validation=len(set(data.y[valid])) == 2, smote_k5_training_feasible=True)
        rows.append(row)
    return rows

def historical_comparison(records, refs, stage):
    rows = []
    for key, r in records.items():
        p = refs[stage]['algorithms'][key]
        for k in METRICS:
            rows.append({'stage': stage, 'variant': key, 'metric': k, 'fivefold_configuration': json.dumps(p.get('parameters', {}), sort_keys=True), 'tenfold_configuration': json.dumps(r.get('parameters', {}), sort_keys=True), 'same_parameters': p['hyperparameters'] == r['hyperparameters'], 'fivefold_cv_mean': p['cv_mean_metrics'][k], 'tenfold_cv_mean': r['cv_mean_metrics'][k], 'mean_difference': r['cv_mean_metrics'][k] - p['cv_mean_metrics'][k], 'fivefold_cv_population_sd': p['cv_std_metrics'][k], 'tenfold_cv_population_sd': r['cv_std_metrics'][k], 'fivefold_holdout': p['holdout_metrics'][k], 'tenfold_holdout': r['holdout_metrics'][k]})
    return rows

def render_report(stages, selections, folds, references):

    def val(k, v):
        return 'Unavailable' if v is None else f'{v:.3f}' if k in ('f1', 'roc_auc') else f'{100 * v:.2f}%'

    def table(headers, rows):
        return '| ' + ' | '.join(headers) + ' |\n|' + '|'.join(['---'] * len(headers)) + '|\n' + '\n'.join(('| ' + ' | '.join(map(str, r)) + ' |' for r in rows))
    lines = ['# Separate ten-fold OOP experiment', '108 genuine students; 86 training / 22 reused holdout; seed 42; ten frozen v5 predictors.', '**SMOTE is experimental pending adviser approval. No model is automatically approved or deployed.**', '## Folds', table(['Fold', 'Fit', 'Validation', 'Fit At-Risk', 'Validation At-Risk', 'Overlap'], [[r['fold'], r['training_rows'], r['validation_rows'], r['training_at_risk'], r['validation_at_risk'], r['train_validation_overlap']] for r in folds])]
    for stage in ['baseline', 'imbalance']:
        for scope, label in [('cv_mean_metrics', 'training CV means'), ('holdout_metrics', 'previously inspected fixed holdout')]:
            lines += [f'## {stage.title()}: {label}', table(['Variant', *METRICS], [[key, *[val(k, r[scope][k]) for k in METRICS]] for key, r in stages[stage].items()])]
    lines += ['## Twelve bounded SVM configurations: training CV only', table(['Configuration', 'Recall', 'F1', 'Balanced accuracy', 'AUC'], [[key, *[val(k, r['cv_mean_metrics'][k]) for k in ['recall_sensitivity', 'f1', 'balanced_accuracy', 'roc_auc']]] for key, r in stages['search'].items()]), '## Locked training-CV selections', table(['Strategy', 'C', 'Gamma', 'CV recall', 'CV F1', 'CV balanced accuracy', 'CV AUC'], [[key, choice['parameters']['C'], choice['parameters']['gamma'], *[val(k, choice['cv_mean_metrics'][k]) for k in ['recall_sensitivity', 'f1', 'balanced_accuracy', 'roc_auc']]] for key, choice in selections['strategies'].items()]), '## Selected strategy holdout (not selection evidence)', table(['Strategy', *METRICS, 'Confusion matrix'], [[key, *[val(k, r['holdout_metrics'][k]) for k in METRICS], json.dumps(r['holdout_metrics']['confusion_matrix'])] for key, r in stages['tuning'].items()]), '## Pooled OOF', 'Pooled classification metrics cover 86 genuine OOF predictions, never select configurations and differ from fold means. Pooled AUC is unavailable across independently fitted score scales.', '## Five-fold versus ten-fold', 'Old folds use 68-69 fit / 17-18 validation students; new folds use 77-78 / 8-9. Validation At-Risk counts are 1-6 (old 4-9). Numerical comparisons, SD and any configuration changes are in fivefold-vs-tenfold.csv. This is not a significance test or new independent holdout.', '## Limitations', *['- ' + s for s in LIMITATIONS], '## Adviser review', 'Review both tuned strategies, small-fold uncertainty and SMOTE approval. Retain balanced-weight SVM as the principal non-resampling alternative. No automatic deployment or superiority claim.']
    lines += ['## Selected configurations: five-fold versus ten-fold', table(['Strategy', 'Five-fold C / gamma', 'Ten-fold C / gamma', 'Five-fold CV recall', 'Ten-fold CV recall', 'Five-fold CV F1', 'Ten-fold CV F1', 'Five-fold CV BA', 'Ten-fold CV BA'], [[key, str(references['tuning']['algorithms'][key]['parameters']), str(record['parameters']), val('recall_sensitivity', references['tuning']['algorithms'][key]['cv_mean_metrics']['recall_sensitivity']), val('recall_sensitivity', record['cv_mean_metrics']['recall_sensitivity']), val('f1', references['tuning']['algorithms'][key]['cv_mean_metrics']['f1']), val('f1', record['cv_mean_metrics']['f1']), val('balanced_accuracy', references['tuning']['algorithms'][key]['cv_mean_metrics']['balanced_accuracy']), val('balanced_accuracy', record['cv_mean_metrics']['balanced_accuracy'])] for key, record in stages['tuning'].items()])]
    return '\n\n'.join(lines) + '\n'

def run(dataset, schema, provenance, output, *, authorize=False):
    output = Path(output).resolve()
    if not authorize:
        raise ValueError('Explicit --authorize-training required.')
    if output.exists():
        raise FileExistsError('Output exists; no overwrite allowed.')
    if output.parent != (ROOT / 'ml/results').resolve():
        raise ValueError('New experiment must be a separate direct child of ml/results.')
    data, refs, train, test, folds = preflight(dataset, schema, provenance)
    protected = protected_inventory()
    x = baseline_x(data)
    tx = x.iloc[train].copy()
    ty = pd.Series(data.y[train], index=train)
    tg = pd.Series(data.groups[train], index=train)
    manifest = make_manifest(data, 42, train, test, folds, list(x.columns))
    manifest.update(experiment_version=VERSION, authorization='User approved separate ten-fold experiment, 2026-11-06', cv_folds=10, split_strategy='Exact historical 86/22 outer split; audited ten-fold SGKF within saved training order', original_split_sha256=ORIGINAL_SPLIT_SHA, audited_fold_positions_sha256=fold_digest(folds), source_protection_count=len(protected), dataset_contract=data.report.get('dataset_contract', 'software-test-only'), target_policy_version=data.report.get('target_policy_version', 'software-test-only'), source_schema_training_authorized=False, selection_policy=SELECTION_POLICY, smote_approval='experimental comparison only; pending adviser approval', database_access='none', synthetic_fprog_rows=0, limitations=LIMITATIONS, events=[])
    output.mkdir(exist_ok=False)
    stage_name = 'preparation'
    candidate = None
    caught = []
    try:
        write_json(output / 'protected-input-hashes.json', protected)
        write_json(output / 'validation.json', data.report)
        write_json(output / 'split-indices.json', indices_record(train, test, folds))
        saved = read(output / 'split-indices.json')
        folds = [(np.asarray(r['fit'], dtype=int), np.asarray(r['validation'], dtype=int)) for r in saved['cv']]
        validate_folds(data.y, data.groups, train, test, folds)
        rows = fold_report(data, train, test, folds)
        csv_file(output / 'fold-summary.csv', rows)
        write_json(output / 'fold-summary.json', rows)
        class_rows = []
        for scope, positions in [('cohort', np.arange(len(data.y))), ('training', train), ('holdout', test)]:
            for code in sorted(data.frame.class_code.unique()):
                subset = np.asarray([i for i in positions if data.frame.iloc[i].class_code == code], dtype=int)
                class_rows.append({'scope': scope, 'class_code': code, 'real_rows': len(subset), 'unique_students': len(set(data.groups[subset])), 'at_risk': int((data.y[subset] == 1).sum()), 'not_at_risk': int((data.y[subset] == 0).sum())})
        csv_file(output / 'class-distribution.csv', class_rows)

        write_json(output / 'selection-policy.json', SELECTION_POLICY)
        stages = {'baseline': {}, 'imbalance': {}, 'search': {}, 'tuning': {}}
        factories = {}

        def cv_record(name, strategy, parameters=None):
            reference = refs['baseline']['algorithms'][name]['hyperparameters']
            factory = lambda: pipeline_for(name, strategy, reference, parameters)
            record = cross_validate(tx, ty, tg, folds, factory, strategy)
            record.update(algorithm=name, strategy=strategy, hyperparameters=factory().named_steps['model'].get_params())
            if parameters is not None:
                record['parameters'] = parameters.copy()
            return (record, factory)
        with warnings.catch_warnings(record=True) as caught:
            warnings.simplefilter('always')
            for stage_name in ['baseline', 'imbalance']:
                for name in MODEL_NAMES:
                    for strategy in ['none'] if stage_name == 'baseline' else STRATEGIES:
                        if strategy == 'class_weight' and name not in WEIGHT_SUPPORTED:
                            continue
                        candidate = name if stage_name == 'baseline' else name + '__' + strategy
                        record, factory = cv_record(name, strategy)
                        if stage_name == 'imbalance' and strategy == 'none':
                            if any((record[k] != stages['baseline'][name][k] for k in ['cv', 'cv_mean_metrics', 'cv_std_metrics', 'oof_predictions'])):
                                raise ValueError('No-strategy baseline did not reproduce exactly.')
                        stages[stage_name][candidate] = record
                        factories[stage_name, candidate] = factory
                        print(f'Training CV complete: {stage_name} / {candidate}', flush=True)
            stage_name = 'svm-tuning'
            for strategy in TUNED_STRATEGIES:
                reference = stages['imbalance']['svm__' + strategy]
                for parameters in CONFIGURATIONS:
                    candidate = f"{strategy}__C{parameters['C']:g}__gamma-{parameters['gamma']}"
                    record, factory = cv_record('svm', strategy, parameters)
                    record['configuration_id'] = candidate
                    if parameters == {'C': 1.0, 'gamma': 'scale'} and any((record[k] != reference[k] for k in ['cv', 'cv_mean_metrics', 'cv_std_metrics', 'oof_predictions'])):
                        raise ValueError('Untuned SVM reference did not reproduce exactly.')
                    stages['search'][candidate] = record
                    factories['search', candidate] = factory
                    print(f'Training CV complete: tuning / {candidate}', flush=True)
            selections = {'selected_using': 'ten-fold training CV means and population SD only', 'holdout_evaluations_at_selection': 0, 'smote_approval': manifest['smote_approval'], 'selection_policy': SELECTION_POLICY, 'selected_at_utc': stamp(), 'strategies': {}}
            for strategy in TUNED_STRATEGIES:
                projected = [{k: r[k] for k in ['configuration_id', 'parameters', 'cv_mean_metrics', 'cv_std_metrics']} for r in stages['search'].values() if r['strategy'] == strategy]
                selections['strategies'][strategy] = select_configuration(projected, stages['imbalance']['svm__' + strategy]['cv_mean_metrics'])
            write_json(output / 'selected-configurations.json', selections)
            lock_hash = sha256(output / 'selected-configurations.json')
            manifest['events'].append({'event': 'both_choices_locked_before_any_new_holdout_evaluation', 'at': stamp(), 'sha256': lock_hash})
            require_unchanged(protected)
            for strategy, choice in selections['strategies'].items():
                stages['tuning'][strategy] = dict(stages['search'][choice['configuration_id']])
                factories['tuning', strategy] = factories['search', choice['configuration_id']]
            for stage_name in ['baseline', 'imbalance', 'tuning']:
                folder = output / ('svm-tuning' if stage_name == 'tuning' else stage_name)
                folder.mkdir()
                for candidate, record in stages[stage_name].items():
                    pipe = factories[stage_name, candidate]()
                    pipe.fit(tx, ty.to_numpy())
                    record.update(preprocessing=preprocessing_record(pipe), imbalance=imbalance_record(pipe, ty.to_numpy(), record['strategy']))
                    record['holdout_metrics'], _, _ = predictions(pipe, x.iloc[test], data.y[test])
                    record['holdout_evaluations'] = 1
                    record['holdout_real_rows'] = len(test)
                    record['holdout_synthetic_rows'] = 0
                    model_name = ('svm__' + candidate if stage_name == 'tuning' else candidate) + '.joblib'
                    joblib.dump(pipe, folder / model_name)
                    record['model_sha256'] = sha256(folder / model_name)
                    write_json(folder / (candidate + '.metrics.json'), record)
                    csv_file(folder / (candidate + '.oof.csv'), record['oof_predictions'])
                    manifest['events'].append({'event': 'holdout_evaluated_after_selection_lock', 'stage': stage_name, 'variant': candidate, 'at': stamp()})
                write_json(folder / 'comparison.json', {'variants': stages[stage_name]})
                csv_file(folder / 'comparison.csv', [flat(r) for r in stages[stage_name].values()])
                write_json(folder / 'confusion-matrices.json', {key: r['holdout_metrics']['confusion_matrix'] for key, r in stages[stage_name].items()})
                write_json(folder / 'manifest.json', {'status': 'completed', 'cv_folds': 10, 'split_sha256': sha256(output / 'split-indices.json'), 'selection_lock_sha256': lock_hash, 'software': manifest['software'], 'smote_approval': manifest['smote_approval'], 'algorithms': stages[stage_name]})
            folder = output / 'svm-tuning'
            write_json(folder / 'cv-search-results.json', {'configurations': list(stages['search'].values()), 'holdout_evaluations_during_search': 0})
            csv_file(folder / 'cv-search-results.csv', [{'configuration_id': key, 'strategy': r['strategy'], **r['parameters'], **{'mean_' + k: r['cv_mean_metrics'][k] for k in METRICS}, **{'sd_' + k: r['cv_std_metrics'][k] for k in METRICS}, **{'pooled_oof_' + k: r['pooled_oof_metrics'][k] for k in METRICS}} for key, r in stages['search'].items()])
            for key, record in stages['search'].items():
                csv_file(folder / (key + '.oof.csv'), record['oof_predictions'])
            if sha256(output / 'selected-configurations.json') != lock_hash:
                raise ValueError('Selection lock changed.')
        differences = []
        for stage_name in ['baseline', 'imbalance', 'tuning']:
            differences.extend(historical_comparison(stages[stage_name], refs, stage_name))
        csv_file(output / 'fivefold-vs-tenfold.csv', differences)
        write_json(output / 'fivefold-vs-tenfold.json', differences)
        with (output / 'report.md').open('x', encoding='utf-8') as f:
            f.write(render_report(stages, selections, rows, refs))
        with (output / 'limitations.txt').open('x', encoding='utf-8') as f:
            f.write('\n\n'.join(LIMITATIONS) + '\n')
        require_unchanged(protected)
        manifest.update(status='completed_separate_tenfold_comparison', protected_inputs_unchanged=True, runtime_warnings=sorted({str(w.message) for w in caught}), fit_counts={'baseline_cv': sum((len(r['cv']) for r in stages['baseline'].values())), 'imbalance_cv': sum((len(r['cv']) for r in stages['imbalance'].values())), 'tuning_cv': sum((len(r['cv']) for r in stages['search'].values())), 'full_training_fits': sum((len(stages[k]) for k in ['baseline', 'imbalance', 'tuning']))}, model_deployment_changed=False, pooled_oof_used_for_selection=False, final_model_automatically_selected=False, unsupported_combinations=[{'algorithm': name, 'strategy': 'class_weight', 'status': 'unsupported; not fitted'} for name in MODEL_NAMES if name not in WEIGHT_SUPPORTED])
        write_json(output / 'manifest.json', manifest)
        for folder in [output / 'baseline', output / 'imbalance', output / 'svm-tuning']:
            seal(folder)
            verify_integrity(folder)
        seal(output)
        verified = verify_integrity(output)
        print(f'Completed ten-fold comparison; {verified} artifact hashes verified. SMOTE remains pending adviser approval.', flush=True)
        return manifest
    except Exception as error:
        write_json(output / 'FAILED.json', {'status': 'failed; partial results are not completed evidence', 'stage': stage_name, 'variant': candidate, 'exception_class': type(error).__name__, 'message': str(error)})
        raise

def main(argv=None):
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('dataset', type=Path)
    parser.add_argument('--schema', type=Path, required=True)
    parser.add_argument('--provenance', type=Path, required=True)
    parser.add_argument('--output', type=Path, required=True)
    parser.add_argument('--authorize-training', action='store_true')
    parser.add_argument('--verify-only', action='store_true', help='Verify existing inventory without fitting')
    a = parser.parse_args(argv)
    if a.verify_only:
        print(json.dumps({'verified_artifact_count': verify_integrity(a.output.resolve())}))
        return
    run(a.dataset.resolve(), a.schema.resolve(), a.provenance.resolve(), a.output.resolve(), authorize=a.authorize_training)
if __name__ == '__main__':
    main()
