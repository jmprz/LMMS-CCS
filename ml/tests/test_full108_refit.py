"""Preparation-only checks: never fit real OR fabricated observations."""
import json

import pytest
from sklearn.preprocessing import StandardScaler
from sklearn.svm import SVC

from lmms_ml import full108_refit as refit
from lmms_ml.modeling import TrainingMedianImputer
from lmms_ml.imbalance import AuditedSampler


@pytest.fixture(autouse=True)
def forbid_training(monkeypatch):
    def forbidden(*args, **kwargs):
        raise AssertionError('Preparation tests must not fit, predict, score or resample.')
    for cls in [SVC, StandardScaler, TrainingMedianImputer]:
        monkeypatch.setattr(cls, 'fit', forbidden)
    for name in ['predict', 'score', 'decision_function']:
        monkeypatch.setattr(SVC, name, forbidden)
    monkeypatch.setattr(AuditedSampler, 'fit_resample', forbidden)


def test_real_preflight_verifies_exact_cohort_selection_environment_and_no_output(capsys):
    assert refit.main(['--validate-only']) == 0
    report = json.loads(capsys.readouterr().out)
    assert report['status'] == 'validated_not_fitted'
    assert (report['rows'], report['unique_students']) == (108, 108)
    assert report['target_counts'] == {'at_risk': 37, 'not_at_risk': 71}
    assert report['parameters']['C'] == 1
    assert report['parameters']['gamma'] == 'scale'
    assert report['parameters']['class_weight'] == 'balanced'
    assert report['parameters']['random_state'] == 42
    assert not report['parameters']['probability']
    assert report['predictors'] == refit.FEATURES
    assert report['tenfold_artifacts_verified'] == 135
    assert not report['training_performed'] and not report['deployment']
    assert not (refit.ROOT / report['output']).exists()


@pytest.mark.parametrize('arguments', [
    {}, {'authorize': True}, {'authorize': True, 'approval_reference': 'Approved record'},
    {'authorize': True, 'approval_reference': ' ', 'acknowledge_no_holdout': True},
    {'authorize': True, 'approval_reference': 'REPLACE_WITH_APPROVAL_REFERENCE', 'acknowledge_no_holdout': True},
])
def test_missing_or_placeholder_authorization_stops_before_preflight(monkeypatch, arguments):
    def forbidden(*args):
        raise AssertionError('Unauthorized execution must not reach preflight.')
    monkeypatch.setattr(refit, 'preflight', forbidden)
    with pytest.raises(ValueError, match='required'):
        refit.run(**arguments)


def test_cli_requires_an_explicit_mode_and_complete_execution_acknowledgments(capsys):
    with pytest.raises(SystemExit):
        refit.main([])
    assert refit.main(['--authorize-refit']) == 2
    assert json.loads(capsys.readouterr().out)['status'] == 'blocked_or_failed'


def test_parameter_changes_are_rejected_without_training_or_output(tmp_path):
    config = dict(refit.EXPECTED_CONFIG, C=2)
    path = tmp_path / 'invalid-config.json'
    path.write_text(json.dumps(config))
    with pytest.raises(ValueError, match='configuration differs'):
        refit.preflight(path)


def test_existing_output_is_never_reused_or_overwritten(monkeypatch):
    exists = refit.Path.exists
    output = (refit.ROOT / refit.EXPECTED_CONFIG['output']).resolve()
    monkeypatch.setattr(refit.Path, 'exists', lambda p: True if p == output else exists(p))
    with pytest.raises(FileExistsError, match='no overwrite'):
        refit.preflight()


def test_selection_drift_is_rejected_without_editing_any_frozen_file(monkeypatch):
    read = refit.read
    def changed(path):
        result = read(path)
        if refit.Path(path).name == 'selected-configurations.json':
            result['strategies']['class_weight']['parameters']['C'] = 2
        return result
    monkeypatch.setattr(refit, 'read', changed)
    with pytest.raises(ValueError, match='selection/policy differs'):
        refit.preflight()
