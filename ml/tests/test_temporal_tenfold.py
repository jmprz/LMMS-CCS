"""Software-only fixtures stay in pytest temp directories, never research inputs."""
import copy
import json
from pathlib import Path
from types import SimpleNamespace
import numpy as np
import pandas as pd
import pytest
from lmms_ml import temporal_tenfold as ten
from lmms_ml.imbalance import AuditedSampler
from lmms_ml.modeling import TrainingMedianImputer, build_pipeline

REPO = Path(__file__).resolve().parents[2]


def test_real_preflight_reproduces_audited_folds_and_preserves_hashes():
    path = REPO / 'storage/app/risk-datasets/oop-temporal-labeled-v1.csv'
    split = REPO / 'ml/results/oop-temporal-baseline-v1/split-indices.json'
    before = ten.sha256(split)
    data, refs, train, test, folds = ten.preflight(path, path.with_suffix('.schema.json'), path.with_suffix('.provenance.json'))
    assert ten.fold_digest(folds) == ten.AUDITED_FOLDS_SHA
    assert len(train) == 86 and len(test) == 22
    assert len(set(data.groups)) == 108
    assert [len(valid) for _, valid in folds] == [9]*6 + [8]*4
    assert [int((data.y[valid] == 1).sum()) for _, valid in folds] == [3,4,1,2,4,5,6,1,1,5]
    assert ten.sha256(split) == before
    assert list(ten.baseline_x(data)) == refs['baseline']['predictors']


@pytest.fixture
def software():
    rng = np.random.default_rng(135)
    x = pd.DataFrame(rng.normal(size=(100,10)), columns=[
        'quiz_avg','quiz_attempt_count','task_avg','submission_rate','late_submission_count',
        'materials_accessed','material_session_count','reading_total_seconds','reading_avg_seconds','activity_count'])
    x.loc[::7, 'task_avg'] = np.nan
    y = np.array([1]*30 + [0]*50 + [1]*8 + [0]*12)
    groups = np.array(['software-only-'+str(i) for i in range(100)])
    train, test = np.arange(80), np.arange(80,100)
    folds = [(train[train % 10 != k], train[train % 10 == k]) for k in range(10)]
    frame = x.assign(class_code='SOFTWARE-ONLY', lab_session_id='TEST', student_group_key=groups)
    data = SimpleNamespace(y=y, groups=groups, frame=frame, report={'origin':'software-test-only'})
    return data, x, train, test, folds


def test_fold_validator_blocks_overlap_missing_class_and_incomplete_coverage(software):
    d, x, train, test, folds = software
    ten.validate_folds(d.y, d.groups, train, test, folds)
    with pytest.raises(ValueError):
        ten.validate_folds(d.y, d.groups, train, test, folds[:5])
    bad = copy.deepcopy(folds); bad[0] = (bad[0][0], np.append(bad[0][1], test[0]))
    with pytest.raises(ValueError):
        ten.validate_folds(d.y, d.groups, train, test, bad)
    bad = copy.deepcopy(folds); bad[1] = bad[0]
    with pytest.raises(ValueError):
        ten.validate_folds(d.y, d.groups, train, test, bad)
    groups = d.groups.copy(); groups[folds[0][0][0]] = groups[folds[0][1][0]]
    with pytest.raises(ValueError):
        ten.validate_folds(d.y, groups, train, test, folds)
    y = d.y.copy(); y[folds[0][1]] = 0
    with pytest.raises(ValueError):
        ten.validate_folds(y, d.groups, train, test, folds)


def test_frozen_model_grid_and_parameters_are_not_relaxed():
    assert len(ten.MODEL_NAMES) == 6
    assert len(ten.CONFIGURATIONS) * len(ten.TUNED_STRATEGIES) == 12
    count = 0
    for name in ten.MODEL_NAMES:
        reference = build_pipeline(name).named_steps['model'].get_params()
        for strategy in ten.STRATEGIES:
            if strategy == 'class_weight' and name not in ten.WEIGHT_SUPPORTED:
                with pytest.raises(ValueError):
                    ten.pipeline_for(name, strategy, reference)
                continue
            pipe = ten.pipeline_for(name, strategy, reference)
            assert ('sampler' in pipe.named_steps) == (strategy in ('random_over','smote'))
            count += 1
    assert count == 22
    reference = build_pipeline('svm').named_steps['model'].get_params()
    with pytest.raises(ValueError):
        ten.pipeline_for('svm','smote',reference,{'C':99,'gamma':'auto'})


def test_fold_imputation_and_sampling_never_fit_validation_or_holdout(software, monkeypatch):
    d, x, train, test, folds = software
    imputed, sampled = [], []
    original_fit, original_sample = TrainingMedianImputer.fit, AuditedSampler.fit_resample
    def fit(self, values, y=None):
        assert set(values.index).isdisjoint(test)
        imputed.append(set(values.index))
        return original_fit(self, values, y)
    def sample(self, values, y):
        sampled.append(len(y))
        assert len(y) == 72
        return original_sample(self, values, y)
    monkeypatch.setattr(TrainingMedianImputer, 'fit', fit)
    monkeypatch.setattr(AuditedSampler, 'fit_resample', sample)
    result = ten.cross_validate(x.iloc[train], pd.Series(d.y[train],index=train), pd.Series(d.groups[train],index=train), folds,
                                lambda: build_pipeline('svm',strategy='smote'), 'smote')
    assert len(imputed) == len(sampled) == 10
    assert imputed == [set(a) for a,b in folds]
    for (a,b), record in zip(folds,result['cv']):
        assert record['preprocessing']['training_medians']['task_avg'] == pytest.approx(x.loc[a,'task_avg'].median())
        assert record['imbalance']['added_training_rows'] == 18
        assert record['real_validation_rows'] == 8 and record['validation_synthetic_rows'] == 0
    assert result['pooled_oof_metrics']['real_rows'] == 80
    assert result['pooled_oof_metrics']['roc_auc'] is None
    assert result['pooled_oof_metrics']['used_for_selection'] is False
    for key in ten.METRICS:
        values = [f['metrics'][key] for f in result['cv']]
        assert result['cv_mean_metrics'][key] == pytest.approx(np.mean(values))
        assert result['cv_std_metrics'][key] == pytest.approx(np.std(values,ddof=0))
    with pytest.raises(ValueError,match='OOF coverage'):
        ten.pool_oof(result['oof_predictions'][:-1],pd.Series(d.y[train],index=train))


def test_authorization_and_existing_output_fail_without_mutation(tmp_path):
    out = tmp_path/'existing'; out.mkdir(); sentinel = out/'keep';sentinel.write_text('unchanged')
    with pytest.raises(ValueError,match='authorize-training'):
        ten.run(out,out,out,out)
    with pytest.raises(FileExistsError):
        ten.run(out,out,out,out,authorize=True)
    assert sentinel.read_text() == 'unchanged'


def test_integrity_detects_modified_missing_and_extra_files(tmp_path):
    p = tmp_path/'record.json';p.write_text('{}')
    ten.seal(tmp_path)
    assert ten.verify_integrity(tmp_path) == 1
    p.write_text('{"changed":true}')
    with pytest.raises(ValueError): ten.verify_integrity(tmp_path)
    p.write_text('{}'); extra = tmp_path/'extra';extra.write_text('unexpected')
    with pytest.raises(ValueError): ten.verify_integrity(tmp_path)
    extra.unlink();p.unlink()
    with pytest.raises(ValueError): ten.verify_integrity(tmp_path)


@pytest.fixture
def reduced_run(software,tmp_path,monkeypatch):
    # Reduced SVM-only orchestration test is not an empirical research run.
    d,x,train,test,folds = software
    root=tmp_path/'software-test-repo';(root/'ml/results').mkdir(parents=True)
    out=root/'ml/results/software-only'
    monkeypatch.setattr(ten,'ROOT',root)
    monkeypatch.setattr(ten,'MODEL_NAMES',('svm',))
    monkeypatch.setattr(ten,'protected_inventory',lambda:{})
    monkeypatch.setattr(ten,'baseline_x',lambda data:x)
    monkeypatch.setattr(ten,'make_manifest',lambda *a:{'software':{'fixture':'software-only'}})
    reference=build_pipeline('svm').named_steps['model'].get_params()
    def old(strategy,parameters=None):
        pipe=ten.pipeline_for('svm',strategy,reference,parameters)
        return {'hyperparameters':pipe.named_steps['model'].get_params(),
                'parameters':parameters or {},'cv_mean_metrics':dict.fromkeys(ten.METRICS,.5),
                'cv_std_metrics':dict.fromkeys(ten.METRICS,.1),'holdout_metrics':dict.fromkeys(ten.METRICS,.5)}
    refs={'baseline':{'algorithms':{'svm':old('none')}},
          'imbalance':{'algorithms':{'svm__'+s:old(s) for s in ten.STRATEGIES}},
          'tuning':{'algorithms':{s:old(s,{'C':1.0,'gamma':'scale'}) for s in ten.TUNED_STRATEGIES}}}
    monkeypatch.setattr(ten,'preflight',lambda *a:(d,refs,train,test,folds))
    return out,test


def test_orchestration_locks_selections_before_holdout_and_preserves_policy(reduced_run,monkeypatch):
    out,test = reduced_run
    original = ten.predictions
    holdouts=[]
    def evaluate(pipe,x,y):
        if set(x.index)==set(test):
            locked=ten.read(out/'selected-configurations.json')
            assert locked['holdout_evaluations_at_selection']==0
            assert set(locked['strategies'])==set(ten.TUNED_STRATEGIES)
            assert locked['selection_policy']==ten.SELECTION_POLICY
            holdouts.append(ten.sha256(out/'selected-configurations.json'))
        return original(pipe,x,y)
    monkeypatch.setattr(ten,'predictions',evaluate)
    manifest=ten.run(out,out,out,out,authorize=True)
    assert manifest['status']=='completed_separate_tenfold_comparison'
    assert len(holdouts)==7 and len(set(holdouts))==1
    assert manifest['fit_counts']=={'baseline_cv':10,'imbalance_cv':40,'tuning_cv':120,'full_training_fits':7}
    assert len(ten.read(out/'svm-tuning/cv-search-results.json')['configurations'])==12
    assert all('holdout_metrics' not in r for r in ten.read(out/'svm-tuning/cv-search-results.json')['configurations'])
    assert ten.verify_integrity(out)>0
    assert ten.read(out/'selection-policy.json')==ten.SELECTION_POLICY


def test_failure_stops_affected_experiment_without_fallback(reduced_run,monkeypatch):
    out,test=reduced_run
    def broken(*args,**kwargs): raise ValueError('software-only deliberate validation failure')
    monkeypatch.setattr(ten,'cross_validate',broken)
    with pytest.raises(ValueError,match='deliberate'):
        ten.run(out,out,out,out,authorize=True)
    assert ten.read(out/'FAILED.json')['stage']=='baseline'
    assert not (out/'manifest.json').exists()
    assert not (out/'selected-configurations.json').exists()
