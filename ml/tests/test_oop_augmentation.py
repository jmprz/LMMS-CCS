"""Partition, provenance and leakage guards; fixtures never become research data."""
from copy import deepcopy
import numpy as np
import pandas as pd
import pytest
from lmms_ml import oop_augmentation as aug


@pytest.fixture(scope='module')
def inputs():
    data,train,test,folds,refs=aug.audit_inputs()
    x=aug.baseline_x(data).iloc[train].copy()
    return data,x,pd.Series(data.y[train],index=train),pd.Series(data.groups[train],index=train),train,test,folds,refs


def test_exact_saved_population_folds_and_labels(inputs):
    data,x,y,g,train,test,folds,refs=inputs
    assert (len(data.y),len(train),len(test),len(folds),len(x.columns))==(108,86,22,10,10)
    assert y.value_counts().to_dict()=={0:54,1:32}
    assert aug.ten.fold_digest(folds)==aug.ten.AUDITED_FOLDS_SHA
    assert set(x.index)==set(train)
    assert not set(x.index)&set(test)
    assert sorted(np.concatenate([v for _,v in folds]).tolist())==sorted(train.tolist())


@pytest.mark.parametrize('number',range(10))
def test_all_synthetic_parents_are_genuine_training_only(inputs,number):
    data,x,y,g,train,test,folds,refs=inputs
    fit,valid=folds[number]
    before=x.copy(deep=True)
    prepared=aug.prepare_fold(x,y,g,fit,valid)
    assert prepared['record']['preprocessing_fit_synthetic_rows']==0
    assert not set(g.loc[fit])&set(g.loc[valid])
    for row,vector in zip(prepared['donors'],prepared['synthetic']):
        a,b=row['parent_a_row_position'],row['parent_b_row_position']
        assert a!=b and a in fit and b in fit
        assert not {a,b}&(set(valid)|set(test))
        assert y.loc[a]==y.loc[b]==row['inherited_target']==1
        ia=list(fit).index(a);ib=list(fit).index(b);w=row['interpolation_weight']
        np.testing.assert_array_equal(vector,prepared['real'][ia]+w*(prepared['real'][ib]-prepared['real'][ia]))
    pd.testing.assert_frame_equal(x,before,check_exact=True)


def test_augmentation_sizes_nested_pool_and_original_values(inputs):
    _,x,y,g,train,test,folds,_=inputs
    prepared=aug.prepare_fold(x,y,g,*folds[0])
    previous=-1
    for arm in aug.ARMS:
        ax,ay,n=aug.augmented(prepared,arm)
        assert n>previous
        previous=n
        np.testing.assert_array_equal(ax[:len(prepared['real'])],prepared['real'])
        np.testing.assert_array_equal(ay[:len(prepared['y'])],prepared['y'])
        assert np.all(ay[len(prepared['y']):]==1)
        np.testing.assert_array_equal(ax[len(prepared['real']):],prepared['synthetic'][:n])
    assert int((ay==0).sum())==int((ay==1).sum())


def test_validation_values_cannot_affect_generation_or_preprocessing(inputs):
    _,x,y,g,train,test,folds,_=inputs
    fit,valid=folds[0]
    a=aug.prepare_fold(x,y,g,fit,valid)
    changed=x.copy();changed.loc[valid,:]=1e12
    b=aug.prepare_fold(changed,y,g,fit,valid)
    assert a['record']==b['record']
    assert a['donors']==b['donors']
    np.testing.assert_array_equal(a['synthetic'],b['synthetic'])
    np.testing.assert_array_equal(a['real'],b['real'])
    assert not np.array_equal(a['validation'],b['validation'])


def test_deterministic_generation(inputs):
    _,x,y,g,_,_,folds,_=inputs
    a=aug.prepare_fold(x,y,g,*folds[2]);b=aug.prepare_fold(x,y,g,*folds[2])
    assert a['donors']==b['donors'] and a['record']==b['record']
    np.testing.assert_array_equal(a['synthetic'],b['synthetic'])


def test_leakage_group_overlap_rejected(inputs):
    _,x,y,g,train,test,folds,_=inputs
    fit,valid=folds[0];changed=g.copy();changed.loc[valid[0]]=g.loc[fit[0]]
    with pytest.raises(ValueError,match='overlap'):
        aug.prepare_fold(x,y,changed,fit,valid)
    with pytest.raises(ValueError):
        aug.prepare_fold(x,y,g,np.append(fit,valid[0]),valid)


def test_parameters_and_preprocessing_preserve_baseline(inputs):
    *_,refs=inputs
    for name in aug.MODEL_NAMES:
        p=aug.ten.pipeline_for(name,'none',refs[name]['hyperparameters'])
        assert p.named_steps['model'].get_params()==refs[name]['hyperparameters']
        assert ('scale' in p.named_steps)==(name in ['logistic_regression','svm','knn'])
        assert 'sampler' not in p.named_steps


def test_control_check_fails_if_historical_metrics_differ(inputs):
    *_,refs=inputs
    reference=refs['svm'];aug.check_control(reference,reference)
    changed=deepcopy(reference);changed['cv'][0]['metrics']['accuracy']+=.01
    with pytest.raises(ValueError,match='differs'):
        aug.check_control(changed,reference)


def test_authorization_and_existing_output_guard(tmp_path,monkeypatch):
    with pytest.raises(ValueError,match='authorize'):
        aug.run(tmp_path/'x')
    monkeypatch.setattr(aug,'ROOT',tmp_path)
    out=tmp_path/'ml/experiments'/aug.VERSION;out.mkdir(parents=True)
    with pytest.raises(ValueError,match='overwrites'):
        aug.run(out,True)

