"""Readiness-only tests; all classifier, clustering and preprocessing fits forbidden."""
import numpy as np
import pytest
from sklearn.cluster import KMeans
from sklearn.decomposition import PCA
from sklearn.ensemble import GradientBoostingClassifier, RandomForestClassifier
from sklearn.impute import SimpleImputer
from sklearn.linear_model import LogisticRegression
from sklearn.neighbors import KNeighborsClassifier
from sklearn.preprocessing import StandardScaler
from sklearn.svm import SVC
from sklearn.tree import DecisionTreeClassifier

from lmms_ml import systemwide_readiness as study


@pytest.fixture(autouse=True)
def forbid_fitting(monkeypatch):
    def forbidden(*args,**kwargs):
        raise AssertionError('Readiness must not fit an estimator or preprocessor.')
    for cls in [KMeans,PCA,SimpleImputer,StandardScaler,LogisticRegression,DecisionTreeClassifier,
                RandomForestClassifier,GradientBoostingClassifier,SVC,KNeighborsClassifier]:
        monkeypatch.setattr(cls,'fit',forbidden)


def data():
    frame,x,audit=study.load_audit()
    evidence,classes=study.readiness(frame,x)
    return frame,x,evidence


def test_ten_folds_cover_all_rows_and_student_groups_reproducibly():
    frame,x,evidence=data()
    assignment,diagnostics=study.build_folds(frame,x,evidence)
    again,_=study.build_folds(frame,x,evidence)
    np.testing.assert_array_equal(assignment,again)
    checks=study.validate_folds(frame,assignment)
    assert sum(c['validation_observations'] for c in checks)==455
    assert sum(c['validation_unique_students'] for c in checks)==446
    assert all(c['group_overlap']==0 for c in checks)
    assert sorted(c['validation_observations'] for c in checks)==[45]*5+[46]*5
    for fold in range(1,11):
        assert frame.loc[assignment==fold,'class_report_id'].nunique()==8
    assert 'academic_risk_status' not in diagnostics['dimensions']
    assert not any('outcome' in name for name in diagnostics['dimensions'])


def test_cross_fold_repeated_student_is_rejected():
    frame,x,evidence=data()
    assignment,_=study.build_folds(frame,x,evidence)
    group=frame.student_report_id.value_counts().index[0]
    idx=frame.index[frame.student_report_id==group][0]
    assignment[idx]=assignment[idx]%10+1
    with pytest.raises(ValueError,match='student crosses'):
        study.validate_folds(frame,assignment)


def test_withholding_never_becomes_zero_assessment_count():
    frame,x,evidence=data()
    withheld=frame.quiz_attempt_count__availability.eq('unavailable_source_exclusion')
    assert evidence.loc[withheld,'assessment_category'].eq('unknown_withheld_quiz_count').all()
    assert int(withheld.sum())==77
    assert evidence.operational_evidence.eq('eligible_from_export').sum()==361
    assert evidence.operational_evidence.eq('insufficient_from_export').sum()==94
    idx=frame.index[withheld & x.submission_rate.isna()][0]
    copy=x.copy()
    copy.loc[idx,:]=0
    copy.loc[idx,['quiz_avg','task_avg','reading_avg_seconds','quiz_attempt_count','submission_rate']]=np.nan
    changed,_=study.readiness(frame,copy)
    assert changed.loc[idx,'operational_evidence']=='indeterminate_withholding'
    assert changed.loc[idx,'assessment_category']=='unknown_withheld_quiz_count'


def test_task_counts_do_not_round_rates_into_invented_submissions():
    frame,x,evidence=data()
    copy=x.copy();idx=copy.index[copy.submission_rate.notna()][0]
    copy.loc[idx,'submission_rate']=50
    with pytest.raises(ValueError,match='do not approximate'):
        study.readiness(frame,copy)
    with pytest.raises(ValueError,match='additional source'):
        study.readiness(frame,x,total_source_tasks=6)


def test_zero_submission_rate_alone_does_not_qualify_and_zero_score_does():
    frame,x,evidence=data()
    idx=x.index[x.submission_rate.eq(0)][0]
    copy=x.copy();copy.loc[idx,:]=0
    copy.loc[idx,['quiz_avg','task_avg','reading_avg_seconds']]=np.nan
    changed,_=study.readiness(frame,copy)
    assert changed.loc[idx,'operational_evidence']=='insufficient_from_export'
    copy.loc[idx,'task_avg']=0
    changed,_=study.readiness(frame,copy)
    assert changed.loc[idx,'operational_evidence']=='eligible_from_export'


def test_historical_directory_cannot_be_used_as_output():
    with pytest.raises(ValueError,match='new isolated'):
        study.run(study.ROOT/'ml/results/oop-temporal-10fold-v1')
