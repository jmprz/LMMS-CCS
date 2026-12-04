"""Unsupervised software fixtures only; no supervised fitting or source-data writes."""
import numpy as np
import pandas as pd
import pytest

from lmms_ml import systemwide_unsupervised as study


def test_authorized_source_audit_keeps_all_rows_missingness_and_zeroes():
    frame,x,audit=study.load_audit()
    assert x.shape==(455,10)
    assert list(x.columns)==study.FEATURES
    assert audit['unique_students']==446 and audit['classes']==8
    assert audit['duplicate_pairs']==0 and audit['repeated_students']==4
    assert audit['extra_memberships']==9 and audit['source_withheld_rows']==77
    assert audit['genuine_zero_cells']==1578 and audit['missing_cells']==1067
    assert audit['source_files_checksum_verified']==6
    withheld=frame['quiz_avg__availability']=='unavailable_source_exclusion'
    assert x.loc[withheld,['quiz_avg','quiz_attempt_count']].isna().all().all()
    assert not set(study.META_COLUMNS).intersection(x.columns)


def test_fitting_is_explicit_and_output_path_cannot_overwrite_historical_results(tmp_path):
    with pytest.raises(ValueError,match='authorize-exploration'):
        study.run(tmp_path/'not-authorized')
    with pytest.raises(ValueError,match='new isolated'):
        study.run(study.ROOT/'ml/results/oop-temporal-final-candidate-v1',authorize=True)


def test_corrupt_source_is_rejected_before_fitting(tmp_path):
    (tmp_path/'LMMS_All_Students_Engineered_Features.csv').write_text('corrupt source')
    with pytest.raises(ValueError,match='differs from'):
        study.load_audit(tmp_path)


def test_seeded_unsupervised_fit_is_reproducible_and_does_not_mutate_input():
    rng=np.random.default_rng(90210)
    x=pd.DataFrame(rng.normal(size=(80,10)),columns=study.FEATURES)
    x.iloc[::3,0]=np.nan
    x.iloc[:25,3]=0
    original=x.copy(deep=True)
    a,z,pca,projection,models=study.fit_exploration(x)
    b,z2,pca2,projection2,models2=study.fit_exploration(x)
    pd.testing.assert_frame_equal(original,x)
    assert np.isfinite(z).all() and z.shape==(80,10) and projection.shape==(80,2)
    assert a.named_steps['impute'].statistics_[0]==x.iloc[:,0].median()
    assert a.named_steps['impute'].statistics_[3]==x.iloc[:,3].median()
    np.testing.assert_allclose(z,z2,rtol=0,atol=1e-12)
    np.testing.assert_allclose(projection,projection2,rtol=0,atol=1e-12)
    for k in [2,3,4]:
        assert len(models[k].labels_)==80 and len(set(models[k].labels_))==k
        np.testing.assert_array_equal(models[k].labels_,models2[k].labels_)


def test_metadata_cannot_be_added_as_an_extra_clustering_feature():
    x=pd.DataFrame(np.ones((20,10)),columns=study.FEATURES)
    x['class_report_id']=0
    with pytest.raises(ValueError,match='Exactly ten'):
        study.fit_exploration(x)


def test_class_and_repeated_memberships_are_posthoc_only():
    x=pd.DataFrame(np.zeros((6,10)),columns=study.FEATURES)
    frame=pd.DataFrame({'student_report_id':['repeat','repeat','other1','other2','other3','other4'],
        'class_report_id':['A','B','A','B','A','B'],'quiz_avg__availability':['missing']*6})
    result=study.associations(frame,x,np.array([0,1,0,1,0,1]))
    assert result['repeated_student_membership_pairs']==1
    assert result['repeated_pairs_different_cluster']==1
    assert result['class_nmi_posthoc']==1
    assert not any(key in result for key in ['accuracy','precision','recall','f1'])
