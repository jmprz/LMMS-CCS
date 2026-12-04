"""Authorized isolated training-only interpolation; no holdout evaluation or deployment."""
from __future__ import annotations

import argparse
import json
import shutil
import warnings
from datetime import datetime, timezone
from pathlib import Path

import numpy as np
import pandas as pd
from sklearn.neighbors import NearestNeighbors
from sklearn.preprocessing import StandardScaler
from threadpoolctl import threadpool_limits

from .modeling import MODEL_NAMES, TrainingMedianImputer, metrics
from .temporal_baseline import METRICS, baseline_x
from . import temporal_tenfold as ten

ROOT=ten.ROOT
VERSION='oop-synthetic-augmentation-10fold-exploratory-v1'
REFERENCE=ROOT/'ml/results/oop-temporal-10fold-v1'
ARMS={'none':None, 'modest':0.8, 'larger':1.0}
CONFIG={'version':VERSION,'seed':42,'arms':ARMS,'neighbor_count':5,
    'method':'training-minority nearest-neighbor convex interpolation; SMOTE-style, custom explicit donor audit',
    'sampling_count':'floor(ratio * genuine majority count) - genuine minority count; never remove genuine rows',
    'preprocessing':'genuine-training-only median and StandardScaler; no refit on augmented points',
    'model_scaling':'original baseline convention: LR/SVM/KNN scaled; trees receive imputed original units',
    'neighbor_geometry':'standardized genuine-training features for every algorithm',
    'synthetic_values':'interpolation in imputed original units; fractional counts allowed as experimental vectors, not raw LMS records',
    'label_assumption':'synthetic vector inherits at_risk from two at_risk genuine training donors, not an observed outcome',
    'coupling':'same seed and ordered larger synthetic pool per fold; modest is its prefix; same points for all six models',
    'selection':'none; fixed comparison, no search or automatic winner/deployment',
    'smote_status':'experimental; no claim of adviser approval as final methodology',
    'validation':'genuine only; exactly the saved 86-development-student ten folds',
    'holdout':'22 historical students excluded from all fitting, generation, scoring and model selection',
    'systemwide_simulation_used':False,'supervised_systemwide_training':False}


def audit_inputs():
    path=ROOT/'storage/app/risk-datasets/oop-temporal-labeled-v1.csv'
    data,_,train,test,constructed=ten.preflight(path,path.with_suffix('.schema.json'),path.with_suffix('.provenance.json'))
    ten.verify_integrity(REFERENCE)
    split=ten.read(REFERENCE/'split-indices.json')
    folds=[(np.array(r['fit'],dtype=int),np.array(r['validation'],dtype=int)) for r in split['cv']]
    if split['train']!=train.tolist() or split['test']!=test.tolist() or ten.fold_digest(folds)!=ten.fold_digest(constructed):
        raise ValueError('Saved folds or outer population changed.')
    ten.validate_folds(data.y,data.groups,train,test,folds)
    reference={name:ten.read(REFERENCE/f'baseline/{name}.metrics.json') for name in MODEL_NAMES}
    return data,train,test,folds,reference


def prepare_fold(x,y,groups,fit,valid):
    """Accept development inputs only. No holdout rows are accessible here."""
    if (set(fit)&set(valid) or set(fit)|set(valid)!=set(x.index)
        or set(groups.loc[fit])&set(groups.loc[valid])
        or len(set(y.loc[fit]))!=2 or len(set(y.loc[valid]))!=2):
        raise ValueError('Invalid fold or student-group overlap.')
    imputer=TrainingMedianImputer().fit(x.loc[fit])
    real=imputer.transform(x.loc[fit]);validation=imputer.transform(x.loc[valid])
    scaler=StandardScaler().fit(real)
    labels=y.loc[fit].to_numpy()
    minority=np.flatnonzero(labels==1);majority=int((labels==0).sum())
    if len(minority)<=5 or len(minority)>=majority:
        raise ValueError('Reviewed minority direction or five-neighbor feasibility changed.')
    standardized=scaler.transform(real)
    neighbors=NearestNeighbors(n_neighbors=6).fit(standardized[minority]).kneighbors(standardized[minority],return_distance=False)
    # Explicitly remove self, even when duplicate profiles affect distance tie order.
    candidates=[row[row!=i][:5] for i,row in enumerate(neighbors)]
    if any(len(row)!=5 for row in candidates):raise ValueError('Neighbor construction failed.')
    rng=np.random.default_rng(42)
    synthetic=[];donors=[]
    for number in range(majority-len(minority)):
        a=int(rng.integers(len(minority)));b=int(candidates[a][rng.integers(5)]);weight=float(rng.random())
        synthetic.append(real[minority[a]]+weight*(real[minority[b]]-real[minority[a]]))
        donors.append({'synthetic_number':number+1,'parent_a_row_position':int(fit[minority[a]]),
            'parent_b_row_position':int(fit[minority[b]]),'interpolation_weight':weight,'inherited_target':1,
            'origin':'synthetic_training_vector_not_student','random_seed':42})
    generated=np.asarray(synthetic)
    if not np.isfinite(generated).all():raise ValueError('Invalid synthetic vector.')
    return {'real':real,'validation':validation,'y':labels,'scaler':scaler,'synthetic':generated,'donors':donors,
        'record':{'fit_row_positions':fit.tolist(),'validation_row_positions':valid.tolist(),
            'retained_columns':imputer.retained_columns_,'training_all_missing_dropped':imputer.dropped_columns_,
            'genuine_training_medians':dict(zip(imputer.retained_columns_,map(float,imputer.imputer_.statistics_))),
            'genuine_training_scaler_mean':scaler.mean_.tolist(),'genuine_training_scaler_scale':scaler.scale_.tolist(),
            'preprocessing_fit_real_rows':len(fit),'preprocessing_fit_synthetic_rows':0,'student_group_overlap':0}}


def augmented(fold,arm):
    ratio=ARMS[arm];real=fold['real'];y=fold['y']
    n=0 if ratio is None else int(ratio*int((y==0).sum()))-int((y==1).sum())
    if not 0<=n<=len(fold['synthetic']):raise ValueError('Invalid fixed augmentation level.')
    return np.concatenate([real,fold['synthetic'][:n]],axis=0),np.concatenate([y,np.ones(n,dtype=int)]),n


def score(model,x,y):
    predicted=model.predict(x)
    values=(model.predict_proba(x)[:,list(model.classes_).index(1)] if hasattr(model,'predict_proba') else model.decision_function(x))
    return metrics(y,predicted,values),predicted,values


def check_control(record,expected):
    for i,(actual,saved) in enumerate(zip(record['cv'],expected['cv'])):
        if actual['metrics']['confusion_matrix']!=saved['metrics']['confusion_matrix']:
            raise ValueError(f'No-augmentation historical control differs in fold {i+1}.')
        for metric in METRICS:
            if not np.isclose(actual['metrics'][metric],saved['metrics'][metric],rtol=0,atol=1e-12):
                raise ValueError(f'No-augmentation historical metric differs: {metric}.')


def run(output,authorize=False):
    output=Path(output).resolve()
    if not authorize:raise ValueError('Explicit --authorize-training required.')
    if output.parent!=(ROOT/'ml/experiments').resolve() or not output.name.startswith(VERSION) or output.exists():
        raise ValueError('A new isolated output directory is required; no overwrites.')
    data,train,test,folds,reference=audit_inputs()
    before=ten.protected_inventory()
    x=baseline_x(data).iloc[train].copy();y=pd.Series(data.y[train],index=train);groups=pd.Series(data.groups[train],index=train)
    original=x.copy(deep=True)
    output.mkdir(parents=True,exist_ok=False)
    try:
        ten.write_json(output/'configuration.json',CONFIG)
        shutil.copyfile(REFERENCE/'split-indices.json',output/'split-indices.json')
        ten.csv_file(output/'fold-distribution.csv',ten.fold_report(data,train,test,folds))
        prepared=[];provenance=[];vectors=[];sizes=[]
        for number,(fit,valid) in enumerate(folds,1):
            f=prepare_fold(x,y,groups,fit,valid);prepared.append(f)
            for r,values in zip(f['donors'],f['synthetic']):
                if {r['parent_a_row_position'],r['parent_b_row_position']}&(set(valid)|set(test)):
                    raise ValueError('Synthetic donor leakage.')
                provenance.append({'fold':number,**r})
                vectors.append({'fold':number,'synthetic_number':r['synthetic_number'],
                    **dict(zip(f['record']['retained_columns'],map(float,values)))})
            for arm in ARMS:
                ax,ay,n=augmented(f,arm)
                sizes.append({'fold':number,'arm':arm,'genuine_training_students':len(fit),'genuine_validation_students':len(valid),
                    'genuine_training_at_risk':int((f['y']==1).sum()),'genuine_training_not_at_risk':int((f['y']==0).sum()),
                    'synthetic_training_vectors':n,'effective_training_vectors':len(ay),'effective_at_risk':int((ay==1).sum()),
                    'effective_not_at_risk':int((ay==0).sum()),'genuine_validation_at_risk':int((y.loc[valid]==1).sum()),
                    'genuine_validation_not_at_risk':int((y.loc[valid]==0).sum()),'synthetic_validation_vectors':0,'donor_validation_holdout_overlap':0})
        ten.write_json(output/'preprocessing-by-fold.json',[f['record'] for f in prepared])
        ten.csv_file(output/'synthetic-donor-provenance.csv',provenance)
        ten.csv_file(output/'synthetic-training-pool.csv',vectors)
        ten.csv_file(output/'sample-size-and-balance.csv',sizes)
        results={};flat=[];summary=[];pooled=[];comparison=[];oof_all=[]
        with warnings.catch_warnings(record=True) as caught,threadpool_limits(limits=1):
            warnings.simplefilter('always')
            for name in MODEL_NAMES:
                for arm in ARMS:
                    record={'algorithm':name,'arm':arm,'cv':[]};oof=[]
                    for number,((fit,valid),f) in enumerate(zip(folds,prepared),1):
                        pipe=ten.pipeline_for(name,'none',reference[name]['hyperparameters'])
                        ax,ay,n=augmented(f,arm);vx=f['validation']
                        if 'scale' in pipe.named_steps:
                            ax=f['scaler'].transform(ax);vx=f['scaler'].transform(vx)
                        model=pipe.named_steps['model'];model.fit(ax,ay)
                        evaluated,predicted,scores=score(model,vx,y.loc[valid].to_numpy())
                        record['cv'].append({'fold':number,'metrics':evaluated,'synthetic_training_vectors':n,'real_validation_rows':len(valid)})
                        flat.append({'algorithm':name,'arm':arm,'fold':number,**{k:evaluated[k] for k in METRICS},
                            'confusion_matrix':json.dumps(evaluated['confusion_matrix']),'genuine_fit_students':len(fit),
                            'synthetic_fit_vectors':n,'genuine_validation_students':len(valid),'synthetic_validation_vectors':0})
                        oof.extend({'row_position':int(p),'fold':number,'y_true':int(y.loc[p]),'y_pred':int(predicted[i]),'score':float(scores[i])} for i,p in enumerate(valid))
                    mean,sd=ten.summarize_folds(record['cv'])
                    pool=ten.pool_oof(oof,y)
                    record.update(cv_mean_metrics=mean,cv_std_metrics=sd,pooled_oof_metrics=pool,hyperparameters=reference[name]['hyperparameters'])
                    if arm=='none':check_control(record,reference[name])
                    results[name+'__'+arm]=record
                    for k in METRICS:
                        summary.append({'algorithm':name,'arm':arm,'metric':k,'cv_mean':mean[k],'cv_population_sd':sd[k],'folds':10})
                        comparison.append({'algorithm':name,'arm':arm,'metric':k,'original_tenfold_mean':reference[name]['cv_mean_metrics'][k],
                            'new_mean':mean[k],'mean_difference':mean[k]-reference[name]['cv_mean_metrics'][k],
                            'original_tenfold_population_sd':reference[name]['cv_std_metrics'][k],'new_population_sd':sd[k]})
                    pooled.append({'algorithm':name,'arm':arm,**{k:pool[k] for k in METRICS},'confusion_matrix':json.dumps(pool['confusion_matrix']),
                        'genuine_oof_students':86,'synthetic_evaluation_rows':0,'auc_policy':'unavailable across independently fitted score scales'})
                    oof_all.extend({'algorithm':name,'arm':arm,**r} for r in oof)
        pd.testing.assert_frame_equal(x,original,check_exact=True)
        ten.write_json(output/'results.json',results)
        for filename,rows in [('fold-results.csv',flat),('cv-summary.csv',summary),('pooled-oof.csv',pooled),
                ('comparison-with-original-baseline.csv',comparison),('genuine-oof-predictions.csv',oof_all)]:
            ten.csv_file(output/filename,rows)
        (output/'README.md').write_text(render_report(results,sizes),encoding='utf-8')
        (output/'methodology-and-limitations.md').write_text(METHODOLOGY,encoding='utf-8')
        scripts=[Path(__file__),ROOT/'ml/tools/run_oop_augmentation.py',ROOT/'ml/tests/test_oop_augmentation.py']
        (output/'source').mkdir()
        for script in scripts:shutil.copyfile(script,output/'source'/script.name)
        ten.require_unchanged(before)
        ten.write_json(output/'manifest.json',{'status':'completed_exploratory_cv_only','generated_at_utc':datetime.now(timezone.utc).isoformat(),
            'configuration':CONFIG,'genuine_cohort_students':108,'genuine_development_students':86,'untouched_holdout_students':22,
            'dataset_sha256':data.report['dataset_sha256'],'saved_folds_sha256':ten.sha256(REFERENCE/'split-indices.json'),
            'fold_assignments_digest':ten.fold_digest(folds),'predictors':list(x.columns),'software':ten.read(REFERENCE/'manifest.json')['software'],
            'classifier_cv_fits':180,'full_population_fits':0,'holdout_predictions':0,'new_actual_outcomes':0,
            'validation_synthetic_rows':0,'student_group_overlap':0,'original_nulls_and_zeros_unchanged':True,
            'no_augmentation_control_matches_historical_all_folds':True,'runtime_warnings':sorted({str(w.message) for w in caught}),
            'database_access':False,'inference_or_deployment_change':False,'all_prior_files_unchanged':True,
            'protected_input_sha256':before,'implementation_sha256':{p.relative_to(ROOT).as_posix():ten.sha256(p) for p in scripts}})
        ten.seal(output);verified=ten.verify_integrity(output)
        return {'status':'completed_exploratory_cv_only','classifier_cv_fits':180,'verified_artifacts':verified,'output':output.relative_to(ROOT).as_posix()}
    except Exception as error:
        ten.write_json(output/'FAILED.json',{'status':'failed_partial_results_not_evidence','exception_class':type(error).__name__,'message':str(error)})
        raise


METHODOLOGY='''# Synthetic training augmentation: method and limitations

This is supervised experimentation on the approved 108-person OOP cohort, using
only its 86 development students. It is NOT supervised training on 455 students.
The 455-row simulation is neither read nor used. No official outcomes are created.

Seed 42; exact saved ten grouped folds; six unchanged untuned baseline algorithms.
No parameter, seed, decision-threshold or augmentation-rate search. All three arms
are reported, with no automatic winner. No model is refitted on all students,
saved for deployment, or evaluated against the historical 22-person holdout.

For each fold, median imputation and StandardScaler are fitted only to genuine
training rows. Missing values stay NULL in original files. Training-all-missing
columns follow the unchanged historical drop-with-warning rule and are recorded.
The scaler is never refitted after augmentation. LR/SVM/KNN use its transformed
vectors; decision tree/random forest/gradient boosting retain original imputed
units, exactly as the historical no-augmentation baseline. Preprocessing statistics
are identical across arms. Shared preprocessing is cached, not fitted on validation.

All synthetic donors are at_risk training students. Five nearest same-class neighbors
are found in genuinely fitted standardized feature space, excluding self explicitly.
Draw base and neighbor uniformly, lambda uniformly in [0,1), seed 42 independently
per fold. Interpolate original imputed units x_a + lambda*(x_b-x_a). This is custom,
audited SMOTE-style generation, not a claim of bit-identical imbalanced-learn SMOTE.
Larger targets a 1:1 training-class ratio; modest targets 0.8:1, rounded down.
Generate the larger pool once; modest takes its prefix. The same vectors are used
for every algorithm, so algorithm results are not confounded by different draws.
Synthetic values inherit the donors' class as an experimental label-preservation
assumption. They have no verified outcome and do not represent additional students.
Real data and labels are not overwritten. Convex interpolation may create fractional
counts and educationally impossible combinations. No claim of real LMS activity,
recovered missing observations or valid raw-event simulation is made. No field-level
rounding or clipping is applied to force plausibility. SMOTE remains experimental,
not automatically approved for the final research methodology.

Only genuine validation records are scored, once per fold per arm/model. At_risk is
positive (1); confusion matrices are [[TN,FP],[FN,TP]]. Accuracy=(TP+TN)/N;
precision=TP/(TP+FP); recall=TP/(TP+FN); specificity=TN/(TN+FP);
F1=2*precision*recall/(precision+recall); BA=(recall+specificity)/2.
Undefined precision/recall/F1 use the historical zero_division=0 convention.
ROC-AUC uses positive-class probabilities or uncalibrated SVM decision margins.
All seven per-fold metrics, their arithmetic means and population SD (ddof=0) are
reported. Pooled OOF confusion matrices/classification metrics cover 86 genuine
students, not 108, and are distinct from fold means. Pooled ROC-AUC remains NULL
across separately fitted score scales; never replace unavailable metrics with zero.

The 108 students have 37 at_risk/71 not_at_risk labels; development has 32/54.
36/37 at_risk outcomes mean verified later nonparticipation, only one below-70
performance. This endpoint is not validated prediction of institutional failing grades.
Only two OOP classes; no external/system-wide validation or causal claims. Tiny
8-9-person validation folds and singleton-positive folds make recall unstable.
Ten folds overlap in training students; fold SD is not a confidence interval or a
statistical significance test. Multiple comparisons increase optimism. No formal
test, winner claim or holdout-based selection is performed. Historical holdout was
previously inspected and cannot become independent confirmation in future work.

Donor row positions are restricted pseudonymous linkage metadata, never predictors.
Keep this package private; genuine OOF labels and predictions remain research data.
Integrity files bind every output and all prior protected inputs. Reproduce only
into a new isolated directory in the exact recorded environment.
'''


def render_report(results,sizes):
    lines=['# Isolated OOP synthetic training augmentation: ten-fold CV','',
        '**86 genuine development students; 22 historical holdout students untouched. Not a 455-student supervised experiment.**','',
        '| Algorithm | Arm | CV recall | CV F1 | CV BA | CV AUC | Pooled OOF confusion matrix |',
        '|---|---|---:|---:|---:|---:|---|']
    for r in results.values():
        m=r['cv_mean_metrics']
        lines.append(f"| {r['algorithm']} | {r['arm']} | {m['recall_sensitivity']:.4f} | {m['f1']:.4f} | {m['balanced_accuracy']:.4f} | {m['roc_auc']:.4f} | {r['pooled_oof_metrics']['confusion_matrix']} |")
    lines+=['','These are fold means, not holdout results. All seven metrics and population SD are in cv-summary.csv.',
        'All no-augmentation folds reproduce historical baseline metrics within 1e-12 and identical confusion matrices.',
        'Synthetic vectors are experimental interpolation, not extra students or real observed outcomes.',
        'See methodology-and-limitations.md, preprocessing-by-fold.json and synthetic-donor-provenance.csv.',
        'No final candidate is selected; any apparent improvements require adviser review and independent validation.','',
        'Reproduce into a new directory only:',
        '```powershell',
        'ml/.venv/Scripts/python.exe -B ml/tools/run_oop_augmentation.py --authorize-training --output ml/experiments/'+VERSION+'-reproduction',
        '```']
    return '\n'.join(lines)+'\n'


def main(argv=None):
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--output',type=Path,default=ROOT/'ml/experiments'/VERSION)
    parser.add_argument('--authorize-training',action='store_true')
    a=parser.parse_args(argv);print(json.dumps(run(a.output,a.authorize_training),allow_nan=False))

