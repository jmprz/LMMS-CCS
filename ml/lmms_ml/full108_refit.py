"""Prepared file-only full-cohort refit. Validation never fits or writes artifacts."""
from __future__ import annotations

import argparse
import json
import platform
import subprocess
from datetime import datetime, timezone
from importlib.metadata import version
from pathlib import Path

from .dataset import sha256
from .modeling import build_pipeline, preprocessing_record
from .runner import ROOT, write_json
from .temporal_baseline import baseline_x, verify_inputs
from .temporal_tenfold import verify_integrity

EXPERIMENT = 'oop-temporal-full108-weighted-svm-v1'
TENFOLD = ROOT / 'ml/results/oop-temporal-10fold-v1'
TENFOLD_INTEGRITY_SHA = '01d8c1e0d0b47dde31ff399ee49c762da63bac02537a33367401b734119aa553'
DEFAULT_CONFIG = ROOT / 'ml/experiments' / EXPERIMENT / 'refit-config.json'
FEATURES = ['quiz_avg', 'quiz_attempt_count', 'task_avg', 'submission_rate', 'late_submission_count',
            'materials_accessed', 'material_session_count', 'reading_total_seconds', 'reading_avg_seconds', 'activity_count']
EXPECTED_CONFIG = {
    'experiment': EXPERIMENT,
    'dataset': 'storage/app/risk-datasets/oop-temporal-labeled-v1.csv',
    'schema': 'storage/app/risk-datasets/oop-temporal-labeled-v1.schema.json',
    'provenance': 'storage/app/risk-datasets/oop-temporal-labeled-v1.provenance.json',
    'output': f'ml/experiments/{EXPERIMENT}/outputs/refit-v1',
    'algorithm': 'svm', 'strategy': 'class_weight', 'C': 1.0, 'gamma': 'scale', 'seed': 42,
    'fit_rows': 108, 'independent_holdout': False, 'deployment': False,
}
LIMITATIONS = '''Exploratory full-108 fit, not an independently evaluated model.
All 108 genuine OOP students, including the former 22-person holdout, are fitting data.
There is no independent holdout, new cross-validation or reported training accuracy.
Earlier five-/ten-fold metrics belong to the earlier 86-row fits, not this refit.
The ten-fold policy selected a weighted-SVM configuration within that strategy;
it did not establish an overall winning methodology or authorize deployment.
37 At-Risk labels: 36 verified later nonparticipation and one below-70 performance.
This is not validated prediction of failing institutional final grades.
Two classes, treatment/control differences, missingness and unequal opportunities
limit interpretation. No external validation or calibrated probabilities exist.
No SMOTE, oversampling, synthetic FPROG records or additional labels are used.
'''


def read(path):
    return json.loads(Path(path).read_text(encoding='utf-8'))


def protected_hashes():
    files = set()
    for directory in ['ml/results', 'ml/data', 'storage/app/risk-datasets']:
        files.update(p for p in (ROOT / directory).rglob('*') if p.is_file())
    for name in ['config/risk_features.php', 'config/risk_target.php', 'config/research_ml.php',
                 'docs/research-freeze-v5.md', 'app/Services/StudentRiskFeatureService.php',
                 'ml/lmms_ml/inference.py', 'ml/lmms_ml/modeling.py', 'ml/lmms_ml/temporal_baseline.py',
                 'ml/lmms_ml/full108_refit.py', 'ml/tools/refit_full108.py']:
        files.add(ROOT / name)
    return {p.relative_to(ROOT).as_posix(): sha256(p) for p in sorted(files)}


def require_unchanged(bound):
    if any(not (ROOT / name).is_file() or sha256(ROOT / name) != digest for name, digest in bound.items()):
        raise ValueError('Protected research inputs changed; stop and review.')


def preflight(config_path=DEFAULT_CONFIG):
    config_path = Path(config_path).resolve()
    config = read(config_path)
    if config != EXPECTED_CONFIG:
        raise ValueError('Refit configuration differs from the fixed weighted-SVM procedure.')
    if sha256(TENFOLD / 'integrity.json') != TENFOLD_INTEGRITY_SHA:
        raise ValueError('Ten-fold integrity inventory differs from the reviewed experiment.')
    checked = verify_integrity(TENFOLD)
    historical_checked = {}
    for name in ['oop-temporal-baseline-v1', 'oop-temporal-imbalance-v1', 'oop-temporal-svm-tuning-v1']:
        folder = ROOT / 'ml/results' / name
        inventory = read(folder / 'integrity.json')['artifact_sha256']
        if any(sha256(folder / filename) != digest for filename, digest in inventory.items()):
            raise ValueError('Historical five-fold artifacts differ: ' + name)
        historical_checked[name] = len(inventory)
    final = ROOT / 'ml/results/oop-temporal-final-candidate-v1'
    if sha256(final / 'manifest.json') != '1c883807c17ec52b104d191c3e9b1347227a67980c14e2426932a06b0aa17ff7':
        raise ValueError('Deployed five-fold candidate manifest differs.')
    frozen = read(final / 'manifest.json')
    if any(sha256(final / filename) != digest for filename, digest in frozen['artifact_sha256'].items()):
        raise ValueError('Deployed five-fold candidate artifact differs.')
    if any(sha256(ROOT / filename) != digest for filename, digest in frozen['source_sha256'].items()):
        raise ValueError('Historical candidate source provenance differs.')
    historical_checked[final.name] = len(frozen['artifact_sha256'])
    manifest = read(TENFOLD / 'manifest.json')
    for name, digest in manifest['implementation_sha256'].items():
        p = ROOT / 'ml' / name if name.startswith('requirements') else Path(__file__).parent / name
        if sha256(p) != digest:
            raise ValueError('Historical implementation/dependency definition changed.')
    for name, expected in manifest['software'].items():
        actual = platform.python_version() if name == 'python' else version(name)
        if actual != expected:
            raise ValueError('Environment differs from the recorded ten-fold versions: ' + name)
    selection = read(TENFOLD / 'selected-configurations.json')
    chosen = selection['strategies']['class_weight']
    if (chosen['parameters'] != {'C': 1.0, 'gamma': 'scale'}
            or selection['holdout_evaluations_at_selection'] != 0
            or selection['selection_policy'] != read(TENFOLD / 'selection-policy.json')):
        raise ValueError('Recorded training-CV selection/policy differs.')
    data = verify_inputs(*(ROOT / config[k] for k in ['dataset', 'schema', 'provenance']))
    x = baseline_x(data)
    if list(x.columns) != FEATURES or len(x) != 108 or len(set(data.groups)) != 108:
        raise ValueError('Expected exactly 108 real unique students and ten ordered predictors.')
    pipeline = build_pipeline('svm', seed=42, strategy='class_weight')
    pipeline.set_params(model__C=1.0, model__gamma='scale')
    recorded = read(TENFOLD / 'svm-tuning/class_weight.metrics.json')['hyperparameters']
    if list(pipeline.named_steps) != ['impute', 'scale', 'model'] or pipeline.named_steps['model'].get_params() != recorded:
        raise ValueError('Complete estimator/preprocessing contract differs from saved selection.')
    source_feature = (ROOT / config['schema']).parent / read(ROOT / config['schema'])['source_feature_filename']
    if sha256(source_feature) != read(ROOT / config['schema'])['feature_sha256']:
        raise ValueError('Source feature file hash mismatch.')
    output = (ROOT / config['output']).resolve()
    if output.exists():
        raise FileExistsError('Output already exists; no overwrite or automatic resume.')
    report = {'status': 'validated_not_fitted', 'experiment': EXPERIMENT, 'rows': 108, 'unique_students': 108,
              'classes': 2, 'target_counts': data.report['target_counts'], 'predictors': FEATURES,
              'feature_version': 'v5', 'prediction_cutoff': '2026-10-15 17:59:59 Asia/Manila',
              'strategy': 'class_weight', 'parameters': recorded, 'software': manifest['software'],
              'tenfold_artifacts_verified': checked, 'independent_holdout': False,
              'historical_artifacts_verified': historical_checked,
              'training_performed': False, 'deployment': False, 'output': config['output']}
    bound = protected_hashes()
    bound[config_path.relative_to(ROOT).as_posix()] = sha256(config_path)
    return report, data, x, pipeline, output, bound


def run(config_path=DEFAULT_CONFIG, *, authorize=False, approval_reference=None, acknowledge_no_holdout=False):
    # Reject before constructing/fitting a pipeline or creating any output.
    if not authorize or not acknowledge_no_holdout or not isinstance(approval_reference, str) or not approval_reference.strip():
        raise ValueError('Refit blocked: explicit authorization, approval reference and no-holdout acknowledgment required.')
    if approval_reference.strip().upper().startswith(('REPLACE', 'TODO', 'PENDING', '<')):
        raise ValueError('An actual documented approval reference is required, not a placeholder.')
    report, data, x, pipeline, output, bound = preflight(config_path)
    output.mkdir(parents=True, exist_ok=False)
    try:
        pipeline.fit(x, data.y)  # The sole fit: all 108; never predict, score, search or resample.
        require_unchanged(bound)
        import joblib
        with (output / 'full108-weighted-svm.joblib').open('xb') as stream:
            joblib.dump(pipeline, stream)
        write_json(output / 'feature-list.json', {'X': FEATURES, 'target': 'academic_risk_status', 'student_group_key': 'metadata_only'})
        write_json(output / 'fit-population.json', {'rows': 108, 'unique_students': 108, 'target_counts': report['target_counts'],
                   'positions': list(range(108)), 'position_basis': 'zero-based row position in hash-bound CSV',
                   'former_training_rows_in_fit': 86, 'former_holdout_rows_in_fit': 22, 'independent_holdout_rows': 0})
        preprocessing = preprocessing_record(pipeline)
        preprocessing.update(imputation='median learned within this single 108-row fit', scaling='StandardScaler learned within this single 108-row fit')
        write_json(output / 'preprocessing.json', preprocessing)
        write_json(output / 'config.json', read(config_path))
        (output / 'limitations.txt').write_text(LIMITATIONS, encoding='utf-8')
        commit = subprocess.run(['git', '-c', 'safe.directory='+str(ROOT), 'rev-parse', 'HEAD'], cwd=ROOT, capture_output=True, text=True)
        metadata = {**report, 'status': 'completed_exploratory_full108_refit', 'training_performed': True,
                    'fit_rows': 108, 'unique_fitting_students': 108, 'former_holdout_rows_in_fit': 22,
                    'generated_at_utc': datetime.now(timezone.utc).isoformat(), 'approval_reference': approval_reference.strip(),
                    'approval_scope': 'Operator attestation for this refit only; not verified institutional approval or deployment authorization',
                    'git_commit': commit.stdout.strip() if commit.returncode == 0 else None,
                    'input_sha256': bound, 'source_sha256': {p.relative_to(ROOT).as_posix(): sha256(p) for p in
                        [Path(__file__), ROOT / 'ml/tools/refit_full108.py']},
                    'class_weights': {label: 108 / (2 * count) for label, count in report['target_counts'].items()},
                    'resampling': 'none', 'synthetic_rows': 0, 'independent_holdout_metrics': None,
                    'new_cv_metrics': None, 'training_metrics': None, 'automatically_registered_or_deployed': False,
                    'artifact_sha256': {p.name: sha256(p) for p in sorted(output.iterdir()) if p.is_file()}}
        require_unchanged(bound)
        write_json(output / 'manifest.json', metadata)
        with (output / 'manifest.sha256').open('x', encoding='ascii') as stream:
            stream.write(sha256(output / 'manifest.json') + '  manifest.json\n')
        return {'status': metadata['status'], 'rows_fitted': 108, 'independent_holdout_metrics': None, 'deployment': False}
    except Exception as error:
        write_json(output / 'FAILED.json', {'status': 'failed_do_not_use', 'exception_class': type(error).__name__})
        raise


def main(argv=None):
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--config', type=Path, default=DEFAULT_CONFIG)
    mode = parser.add_mutually_exclusive_group(required=True)
    mode.add_argument('--validate-only', action='store_true')
    mode.add_argument('--authorize-refit', action='store_true')
    parser.add_argument('--approval-reference')
    parser.add_argument('--acknowledge-no-independent-holdout', action='store_true')
    args = parser.parse_args(argv)
    try:
        result = preflight(args.config)[0] if args.validate_only else run(args.config, authorize=args.authorize_refit,
            approval_reference=args.approval_reference, acknowledge_no_holdout=args.acknowledge_no_independent_holdout)
        print(json.dumps(result, allow_nan=False))
        return 0
    except Exception as error:
        print(json.dumps({'status': 'blocked_or_failed', 'reason': str(error)}))
        return 2
