"""File-only simulation tests: no database, fitted estimator, target or inference."""
from collections import Counter
from copy import deepcopy

import pytest

from lmms_ml import systemwide_feature_simulation as sim


@pytest.fixture(scope='module')
def source():
    return sim.load_audit()[0]


@pytest.fixture(scope='module', params=sim.SCENARIOS, ids=lambda s:s['id'])
def scenario_data(request, source):
    return request.param, sim.generate(source, request.param)


def test_source_causes_are_confidence_qualified(source):
    cells = sim.classify(source)
    assert len(cells) == 4550
    assert Counter(r['category'] for r in cells) == {
        'source_numeric_nonzero':1905, 'source_numeric_zero':1578,
        'missing_no_elapsed_task_opportunity':340,
        'missing_no_recorded_task_submission':45,
        'missing_usable_duration_measurement':51,
        'withheld_integrity':154, 'other_unknown_missingness':477,
    }
    assert all(r['certainty'] and r['evidence_basis'] for r in cells)


def test_population_and_protection(source, scenario_data):
    _, (effective, ledger, provenance) = scenario_data
    assert sim.validate(source, effective, ledger)['rows'] == 455
    assert len({r['student_report_id'] for r in effective}) == 446
    assert len({r['class_report_id'] for r in effective}) == 8
    assert len({(r['student_report_id'],r['class_report_id']) for r in effective}) == 455
    assert len(provenance) == 455*(10+18)
    assert set(sim.FEATURES).issubset(effective[0])
    assert 'academic_risk_status' not in effective[0]
    assert 'final_outcome' not in effective[0]
    zeros = withheld = 0
    for (_, original), row in zip(source.iterrows(),effective):
        for f in sim.FEATURES:
            if original[f] != '' or original[f+'__availability'] == 'unavailable_source_exclusion':
                assert row[f] == original[f]
            zeros += original[f] != '' and float(original[f]) == 0
            withheld += original[f+'__availability'] == 'unavailable_source_exclusion'
    assert (zeros,withheld) == (1578,154)


def test_generation_reproduces_exactly(source, scenario_data):
    scenario, generated = scenario_data
    assert generated == sim.generate(source, scenario)


def test_only_permitted_task_missingness_can_change(source, scenario_data):
    _, (effective, ledger, provenance) = scenario_data
    eligible = source.task_avg.eq('') & source.submission_rate.eq('')
    assert eligible.sum() == 170
    no_hypothetical_submission = 0
    for (_, original), row, extra in zip(source.iterrows(),effective,ledger):
        if original.task_avg == '' and original.submission_rate == '':
            assert float(row['submission_rate']) == extra['additional_submission_rate']
            if extra['additional_task_submissions'] == 0:
                no_hypothetical_submission += 1
                assert row['task_avg'] == ''
                assert float(row['submission_rate']) == 0
        else:
            assert row['task_avg'] == original.task_avg
            assert row['submission_rate'] == original.submission_rate
    # Sparse and moderate fixtures exercise uncompleted hypothetical opportunities.
    if scenario_data[0]['participation_p'] < .9:
        assert no_hypothetical_submission > 0
    changed = [p for p in provenance if p['layer']=='ten_predictor_overlay' and p['is_synthetic']]
    assert all(p['original_value']=='' and p['field'] in ['task_avg','submission_rate'] for p in changed)
    assert all(p['random_seed']==42 and p['stream_seed'] is not None for p in changed)


def test_internal_ledger_consistency_and_withholding(source, scenario_data):
    _, (effective, ledger, _) = scenario_data
    sim.validate(source,effective,ledger)
    blocked = [r for r in ledger if r['quiz_protection']=='blocked_source_withheld']
    assert len(blocked)==77
    assert all(r[k] is None for r in blocked for k in r if k.startswith('additional_quiz'))
    assert all(r['additional_task_opportunities']>0 for r in ledger)


def test_validator_rejects_short_population(source, scenario_data):
    _, (effective, ledger, _) = scenario_data
    with pytest.raises(ValueError, match='Population'):
        sim.validate(source,effective[:-1],ledger)
    with pytest.raises(ValueError, match='Population'):
        sim.validate(source,effective,ledger[:-1])


def test_validator_rejects_real_zero_overwrite(source, scenario_data):
    _, (effective, ledger, _) = scenario_data
    rows=deepcopy(effective)
    position=next(i for i,(_,r) in enumerate(source.iterrows()) if float(r['material_session_count'])==0)
    rows[position]['material_session_count']='1'
    with pytest.raises(ValueError, match='Protected'):
        sim.validate(source,rows,ledger)


def test_validator_rejects_inconsistent_hypothetical_rate(source, scenario_data):
    _, (effective, ledger, _) = scenario_data
    extra=deepcopy(ledger)
    extra[0]['additional_submission_rate']=-1
    with pytest.raises(ValueError, match='submissions'):
        sim.validate(source,effective,extra)


def test_no_overwrite_existing_directory(tmp_path,monkeypatch):
    experiment_root=tmp_path/'ml/experiments'
    experiment_root.mkdir(parents=True)
    out=experiment_root/sim.VERSION
    out.mkdir()
    sentinel=out/'untouched.txt'
    sentinel.write_text('preserve')
    monkeypatch.setattr(sim,'ROOT',tmp_path)
    with pytest.raises(ValueError, match='never overwrite'):
        sim.run(out)
    assert sentinel.read_text()=='preserve'


def test_source_hash_and_ten_predictor_contract():
    _, _, audit=sim.load_audit()
    assert audit['source_dataset_sha256']=='cb5e433ffd6a47435c2fd45397353f1fe92a7e7bb6c4200d8b762f11c9f2d8e8'
    assert len(sim.CONFIG['predictor_allowlist'])==10
    assert sim.CONFIG['target_labels']=='none'
    assert sim.CONFIG['seed']==42

