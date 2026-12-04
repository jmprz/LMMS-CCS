"""Authorized, bounded SOP 2 reconstruction and genuine validation permutation scoring."""
from __future__ import annotations
import argparse
import hashlib
import json
import platform
import sys
import warnings
from datetime import datetime,timezone
from importlib.metadata import version
from pathlib import Path

HERE=Path(__file__).resolve().parent
ROOT=HERE.parents[2]
sys.path.insert(0,str(ROOT/'ml'))
import numpy as np
import pandas as pd
from threadpoolctl import threadpool_limits
from lmms_ml import temporal_tenfold as ten
from lmms_ml.modeling import preprocessing_record
from lmms_ml.imbalance import imbalance_record

VERSION='oop-sop2-permutation-importance-v1'
REPEATS=100
SEED=42
CANDIDATES={
    'svm_random_over':{'source':'imbalance/svm__random_over.metrics.json','strategy':'random_over','parameters':None,'status':'provisional recall-first; not an approved overall final model'},
    'svm_selected_smote':{'source':'svm-tuning/smote.metrics.json','strategy':'smote','parameters':{'C':2.,'gamma':'scale'},'status':'selected within SMOTE search; provisional globally; SMOTE final-methodology approval pending'},
    'svm_selected_weighted':{'source':'svm-tuning/class_weight.metrics.json','strategy':'class_weight','parameters':None,'status':'selected within weighted search; non-resampling comparator; not an approved overall final model'},
}
CONFIG={'experiment':VERSION,'authorization':'Explicit user request: SOP 2 Cross-Validated Permutation Feature Importance',
    'seed':SEED,'repeats_per_feature_fold':REPEATS,'genuine_cohort':108,'development_students':86,'excluded_holdout_students':22,
    'reconstruction_fits':30,'folds':10,'primary_scoring':'recall_sensitivity','secondary_scoring':['f1','balanced_accuracy'],
    'safeguards':['precision','specificity'],'supporting':['roc_auc','accuracy'],
    'importance':'unpermuted genuine validation score minus perturbed score; negative values retained',
    'permutation':'shuffle one raw validation column including NaNs; SHA256(42|fold|feature) substream; same orders across candidates',
    'aggregation':'100 repeat mean within fold, then unweighted mean and population SD across ten fold means; separate repeat SD',
    'correlations':'raw genuine development and training folds only; pairwise complete Pearson/Spearman, n>=3; undefined stays NULL',
    'imputation_scaling':'fit on genuine training fold only, before training-only ROS/SMOTE or class weights',
    'prediction':'fixed original SVC boundary; decision_function for AUC; no fit/resampling during predict',
    'baseline_tolerance':1e-12,'candidate_selection_or_feature_selection':False,'holdout_scoring':False,
    'grouped_permutation':'not performed; marginal importance only','models_saved_or_deployed':False,
    'new_measurements_or_labels':False,'database_access':False,'systemwide_or_FPROG_data':False}

def write(path,obj):
    with path.open('x',encoding='utf-8') as f:json.dump(obj,f,indent=2,allow_nan=False);f.write('\n')

def read(path):return json.loads(path.read_text(encoding='utf-8'))

def permutation_orders(fold,feature,n,repeats=REPEATS):
    seed=int.from_bytes(hashlib.sha256(f'{SEED}|{fold}|{feature}'.encode()).digest()[:8],'big')
    rng=np.random.default_rng(seed)
    return seed,np.stack([rng.permutation(n) for _ in range(repeats)])

def score_many(y,predicted,scores):
    """Vectorized historical definitions; both labels required in every real fold."""
    y=np.asarray(y);predicted=np.asarray(predicted);scores=np.asarray(scores)
    if set(y)!={0,1} or predicted.shape!=scores.shape or predicted.shape[1]!=len(y):raise ValueError('Invalid scoring partition.')
    positive=y==1;negative=y==0
    tp=(predicted[:,positive]==1).sum(axis=1);fn=positive.sum()-tp
    tn=(predicted[:,negative]==0).sum(axis=1);fp=negative.sum()-tn
    recall=tp/positive.sum();specificity=tn/negative.sum()
    precision=np.divide(tp,tp+fp,out=np.zeros(len(tp),dtype=float),where=(tp+fp)!=0)
    f1=np.divide(2*tp,2*tp+fp+fn,out=np.zeros(len(tp),dtype=float),where=(2*tp+fp+fn)!=0)
    pairwise=scores[:,positive,None]-scores[:,None,negative]
    auc=((pairwise>0)+.5*(pairwise==0)).mean(axis=(1,2))
    return {'accuracy':(tp+tn)/len(y),'precision':precision,'recall_sensitivity':recall,'specificity':specificity,
        'f1':f1,'balanced_accuracy':(recall+specificity)/2,'roc_auc':auc}

def guard_prediction_only(pipe):
    def blocked(*args,**kwargs):raise RuntimeError('Fit/resampling is forbidden during permutation scoring.')
    pipe.fit=blocked
    for step in pipe.named_steps.values():
        if hasattr(step,'fit'):step.fit=blocked
        if hasattr(step,'fit_resample'):step.fit_resample=blocked

def correlation_rows(x,scope):
    rows=[]
    pearson=x.corr(method='pearson',min_periods=3);spearman=x.corr(method='spearman',min_periods=3)
    for i,a in enumerate(x.columns):
        for b in x.columns[i+1:]:
            both=x[[a,b]].dropna();n=len(both)
            def number(v):return float(v) if pd.notna(v) else None
            rows.append({'scope':scope,'feature_a':a,'feature_b':b,'pairwise_available_n':n,
                'pearson':number(pearson.loc[a,b]),'spearman':number(spearman.loc[a,b]),
                'constant_or_insufficient':n<3 or both[a].nunique()<2 or both[b].nunique()<2})
    return rows

def summarize(records):
    for candidate in CANDIDATES:
        for fold in range(1,11):
            subset=[r for r in records if r['candidate']==candidate and r['fold']==fold]
            for metric in ten.METRICS:
                ranks=pd.Series({r['feature']:r['metric_summary'][metric]['mean_drop'] for r in subset if r['training_feature_used']}).rank(ascending=False,method='min')
                for r in subset:r['metric_summary'][metric]['fold_rank_including_ties']=int(ranks[r['feature']]) if r['feature'] in ranks else None
    rows=[]
    for candidate in CANDIDATES:
        features=list(dict.fromkeys(r['feature'] for r in records if r['candidate']==candidate))
        for feature in features:
            subset=[r for r in records if r['candidate']==candidate and r['feature']==feature]
            for metric in ten.METRICS:
                usable=[r for r in subset if r['training_feature_used']]
                values=np.asarray([r['metric_summary'][metric]['mean_drop'] for r in usable])
                rows.append({'candidate':candidate,'feature':feature,'metric':metric,'usable_folds':len(values),
                    'mean_importance':float(values.mean()) if len(values) else None,
                    'fold_population_sd':float(values.std(ddof=0)) if len(values) else None,
                    'mean_within_fold_permutation_sd':float(np.mean([r['metric_summary'][metric]['permutation_population_sd'] for r in usable])) if usable else None,
                    'minimum_fold_mean':float(values.min()) if len(values) else None,'maximum_fold_mean':float(values.max()) if len(values) else None,
                    'positive_mean_folds':int((values>0).sum()),'negative_mean_folds':int((values<0).sum()),'zero_mean_folds':int((values==0).sum()),
                    'constant_raw_validation_folds':sum(r['raw_validation_distinct_including_missing']==1 for r in subset),
                    'constant_effective_validation_folds':sum(r['effective_validation_constant'] for r in subset),
                    'all_missing_training_dropped_folds':sum(not r['training_feature_used'] for r in subset),
                    'mean_fold_rank':float(np.mean([r['metric_summary'][metric]['fold_rank_including_ties'] for r in usable])) if usable else None,
                    'fold_rank_population_sd':float(np.std([r['metric_summary'][metric]['fold_rank_including_ties'] for r in usable],ddof=0)) if usable else None,
                    'folds_ranked_first_including_ties':sum(r['metric_summary'][metric]['fold_rank_including_ties']==1 for r in usable)})
    for candidate in CANDIDATES:
        for metric in ten.METRICS:
            subset=[r for r in rows if r['candidate']==candidate and r['metric']==metric]
            scores=pd.Series({r['feature']:r['mean_importance'] for r in subset})
            ranks=scores.rank(ascending=False,method='min')
            for r in subset:r['rank_including_ties']=int(ranks[r['feature']]) if pd.notna(ranks[r['feature']]) else None
    return rows

def render(summary,correlations,reconstruction,fold_records):
    def table(headers,rows):return '\n'.join(['| '+' | '.join(headers)+' |','|'+'|'.join(['---']*len(headers))+'|']+['| '+' | '.join(map(str,r))+' |' for r in rows])
    feature_order=list(dict.fromkeys(r['feature'] for r in summary))
    def ranking(metric):
        def cell(c,f):
            r=next(r for r in summary if r['candidate']==c and r['feature']==f and r['metric']==metric)
            if r['mean_importance'] is None:return 'Not used / unavailable'
            return f"#{r['rank_including_ties']}: {100*r['mean_importance']:+.2f} ± {100*r['fold_population_sd']:.2f}"
        return table(['Predictor',*CANDIDATES],[[f,*[cell(c,f) for c in CANDIDATES]] for f in feature_order])
    top=[]
    for c in CANDIDATES:
        for metric in ['recall_sensitivity','balanced_accuracy','f1']:
            rs=sorted([r for r in summary if r['candidate']==c and r['metric']==metric and r['mean_importance'] is not None],key=lambda r:r['mean_importance'],reverse=True)
            lead=rs[0]
            top.append(f"- {c}, {metric}: {lead['feature']} has the largest observed mean signed drop ({100*lead['mean_importance']:+.2f} percentage points; fold SD {100*lead['fold_population_sd']:.2f}; positive in {lead['positive_mean_folds']}/{lead['usable_folds']} folds).")
    strongest=sorted([r for r in correlations if r['scope']=='development_86' and r['spearman'] is not None],key=lambda r:abs(r['spearman']),reverse=True)[:8]
    corrtable=table(['Predictors','Pairwise n','Pearson','Spearman'],[[r['feature_a']+' / '+r['feature_b'],r['pairwise_available_n'],f"{r['pearson']:.3f}" if r['pearson'] is not None else 'Unavailable',f"{r['spearman']:.3f}"] for r in strongest])
    chapter='\n\n'.join(['# Chapter 4: SOP 2 cross-validated predictor contribution',
        '**Marginal permutation sensitivity on genuine OOP validation observations; not causal effects or finalized model selection.**',
        'Table 4.S2-A. Recall importance: rank; mean signed drop ± population SD across ten fold-average drops (percentage points)',ranking('recall_sensitivity'),
        'Table 4.S2-B. Balanced-accuracy importance: same units and aggregation',ranking('balanced_accuracy'),
        'Table 4.S2-C. F1 importance: values shown ×100 for readability (0.01 F1 = one point)',ranking('f1'),
        'Each importance is the unpermuted score minus the score after shuffling one predictor in genuine validation rows. '
        'Within each fold, 100 permutations are averaged; the table then averages ten fold means. Reported SD is across fold means, '
        'not the within-fold repeat SD and not a confidence interval. Negative values are retained. Ties receive the same minimum rank. '
        'Scores do not sum to 100% and are not coefficients or percentages of risk explained.',
        'Observed model/metric-specific findings','\n'.join(top),
        'Thesis-ready interpretation',
        '“Thirty fixed fold-specific SVM pipelines were reconstructed using the saved ten-fold OOP development partitions. '
        'All unpermuted validation classifications and metrics reproduced the frozen records before explanation proceeded. '
        'Marginal permutation analysis then quantified changes in genuine validation recall, balanced accuracy and other recorded '
        'metrics after shuffling each of the ten inputs. Predictor rankings were conditional on the model and scoring metric, '
        'with variability across small validation folds. These results describe predictive reliance on the combined research-defined '
        'academic-risk endpoint, predominantly later nonparticipation; they do not establish causal educational effects or prediction '
        'of institutional failing grades. No configuration was designated final and no predictors were removed.”'])+'\n'
    report='\n\n'.join(['# SOP 2: completed cross-validated permutation analysis',
        '## Scope and reconstruction gate',
        'Exactly 30 reconstruction fits: three fixed candidates × ten saved grouped folds. The 108-person genuine historical '
        'cohort has 37 At-Risk/71 Not At-Risk labels; only its 86 development students (32/54) enter these fits and scores. '
        'The 22 historical holdout students are excluded from fitting, scoring, correlation estimation and feature selection. '
        'Every validation row is genuine; all original NULLs and zeros remain unchanged in source records.',
        'All 30 unpermuted validation label predictions, decision scores (absolute tolerance 1e-12), confusion matrices, seven '
        'metrics and recorded preprocessing/imbalance metadata reproduced their corresponding frozen results. No discrepancy '
        'was tolerated before importance. reconstruction-validation.json retains the per-fold checks and aggregate metrics only.',
        '## Exact candidates and status',table(['Candidate','C / gamma','Training treatment','Status'],[
            [c,('2 / scale' if s['strategy']=='smote' else '1 / scale'),s['strategy'],s['status']] for c,s in CANDIDATES.items()]),
        'All use RBF SVC with the exact recorded remaining hyperparameters. svm_selected_weighted uses balanced class weights; '
        'the other two use class_weight=None. SMOTE retains k_neighbors=5; ROS and SMOTE use sampling_strategy=auto and seed 42. '
        'TrainingMedianImputer and StandardScaler fit only genuine training-fold rows; sampling occurs afterward, during fit only. '
        'No kernel/parameter/threshold search, synthetic FPROG/system-wide data, full-cohort fit or deployed-model replacement.',
        '## Main contribution tables',ranking('recall_sensitivity'),ranking('balanced_accuracy'),
        'The Chapter 4 file additionally includes F1 and factual interpretation. importance-summary.json contains all seven '
        'scorers: primary recall; secondary F1/BA; precision/specificity safeguards; supporting ROC-AUC/accuracy. Rankings are '
        'model- and metric-specific. Differences between model rankings do not establish that one configuration is final.',
        '\n'.join(top),
        '## Permutation procedure and uncertainty',
        'For each fold/predictor, 100 fixed permutations shuffle that raw validation column, including NULL placement. '
        'All other columns and validation labels stay fixed. Candidate models share identical validation-local permutation '
        'orders from a seed-42 SHA-256 fold/feature substream; permutation-plan.json records those orders and seeds. '
        'Perturbed rows are temporary evaluation fixtures, not new observed student measurements. '
        'The already fitted full pipeline transforms each copy; fitting, preprocessing refits and resampling methods are '
        'guarded against invocation during scoring. No genuine validation or holdout student is a sampler donor.',
        'Scoring batches repeat copies for efficiency but every record remains within its genuine original validation fold. '
        'Vectorized scoring uses the original metric definitions and is cross-checked against sklearn on actual perturbed '
        'validation subsets. Original SVC predictions/decision scores are used, not calibrated probabilities. '
        'The historical zero_division=0 policy for precision/recall/F1 is retained; all ten validation folds contain both classes.',
        'Importance = baseline metric minus perturbed metric. Each fold reports the repeat mean and permutation population '
        'SD. Across folds, the report uses an unweighted mean and population SD of fold-average drops. The mean within-fold '
        'permutation SD is separate. No pooled AUC across independently fitted margins is computed. '
        '100 permutations do not create 100 independent students or confidence intervals. Repeated permutations can be '
        'identical or feature-equivalent in 8–9-person/zero-heavy folds. No statistical significance or noninferiority claim.',
        'Raw/effectively constant columns, missing counts, training-dropped columns and positive/negative/zero fold counts '
        'are recorded per predictor. A constant validation column cannot change under permutation and a training-dropped '
        'column is not used in that fit; neither proves educational irrelevance. Negative drops can reflect noise, redundancy '
        'or weak fitted behavior and are never clipped. No importance is normalized into a fraction of risk or assigned causal direction.',
        '## Correlation diagnostics and marginal-importance limits',corrtable,
        'These are pairwise-complete correlations on the 86 genuine development records only, without imputation or target '
        'use. Pairwise n differs; undefined correlations (constant feature or fewer than three measurements) remain NULL. '
        'correlations.json also reports each original genuine fitting partition, not validation-fitted preprocessing. '
        'The displayed pairs are sorted descriptively by absolute Spearman correlation, with no significance threshold.',
        'Correlation can spread/mask marginal importance, and independent shuffling can create implausible combinations '
        'of quiz averages/counts, task submissions/scores, and reading totals/averages/session counts. A small individual drop '
        'does not establish no joint signal. These diagnostics do not select or alter features. Joint/conditional permutation '
        'was not performed, so the report does not claim effects independent of correlated predictors.',
        '## Limitations and permitted Chapter 4 statements',
        '- The endpoint is research-defined later posttest nonparticipation or below-70 performance: 36/37 At-Risk cases in '
        'the full cohort are nonparticipation, only one below-threshold performance. Not validated failing-grade prediction.\n'
        '- Only two OOP classes; class/treatment/opportunity differences may influence predictors even though those metadata '
        'are not X. Substantial task/reading missingness and legacy engagement measurements limit interpretation.\n'
        '- Validation folds have 8–9 students and 1–6 positives; three have a single positive. Recall changes in 100-point '
        'steps in singleton-positive folds. Training sets overlap, so fold dispersion is descriptive, not independent uncertainty.\n'
        '- These same folds supported prior model comparisons and selection; this post hoc analysis is not nested or '
        'external validation. Historical holdout remains previously inspected and was not used here.\n'
        '- Permutation importance measures this fitted model’s performance sensitivity, not an intrinsic educational ranking, '
        'causal effect, signed protective relationship or percentage explained. No predictor is removed or declared universally dominant.\n'
        '- Shortlisted candidates remain provisional; SMOTE remains experimental pending final-methodology approval. '
        'The historical five-fold C=1/gamma=auto deployed candidate is a different model and was not re-explained or changed.',
        'It is now supportable to report the observed signed validation score drops, their metric-specific ordering and '
        'dispersion for each precisely identified candidate. It remains unsupported to call those causal effects, RBF '
        'coefficients, institutional-grade predictors, universal importance or proof of superiority.',
        '## Files and reproduction',
        'configuration.json and manifest.json record exact parameters, environment, authorization and input/source hashes. '
        'reconstruction-validation.json records all 30 gates; permutation-scores.json stores baseline/permuted/drop arrays; '
        'fold-importance.json and importance-summary.json separate fold/repeat variability; correlations.json and '
        'permutation-plan.json document diagnostics and deterministic orders; chapter-4-tables.md supplies adviser-facing tables. '
        'No student names, raw IDs, HMAC keys or row-level outcome/prediction exports are included.',
        'Reproduce into a NEW reporting directory only, in the recorded environment:',
        '```powershell\nml/.venv/Scripts/python.exe -B ml/reports/'+VERSION+'/analysis.py --authorize-reconstruction --output ml/reports/'+VERSION+'-reproduction\n```',
        'Software checks: python -B -m unittest discover -s ml/reports/'+VERSION+' -p test_analysis.py. '
        'No existing research package is overwritten. Source-preservation hashes are checked before sealing outputs.'])+'\n'
    return report,chapter

def run(out,authorize=False):
    if not authorize:raise ValueError('Explicit --authorize-reconstruction required.')
    out=Path(out).resolve()
    if out.parent!=(ROOT/'ml/reports').resolve() or not out.name.startswith(VERSION):raise ValueError('Isolated output required.')
    if out.exists() and any(p.name not in ['analysis.py','test_analysis.py'] for p in out.iterdir()):raise FileExistsError('Never overwrite results.')
    dataset=ROOT/'storage/app/risk-datasets/oop-temporal-labeled-v1.csv'
    data,_,train,test,constructed=ten.preflight(dataset,dataset.with_suffix('.schema.json'),dataset.with_suffix('.provenance.json'))
    reference=ROOT/'ml/results/oop-temporal-10fold-v1';ten.verify_integrity(reference)
    split=read(reference/'split-indices.json');folds=[(np.asarray(r['fit']),np.asarray(r['validation'])) for r in split['cv']]
    if ten.fold_digest(folds)!=ten.fold_digest(constructed) or split['train']!=train.tolist() or split['test']!=test.tolist():raise ValueError('Exact saved partitions differ.')
    ten.validate_folds(data.y,data.groups,train,test,folds)
    x=ten.baseline_x(data).iloc[train].copy();original=x.copy(deep=True)
    y=pd.Series(data.y[train],index=train);groups=pd.Series(data.groups[train],index=train)
    base=read(reference/'baseline/svm.metrics.json')['hyperparameters']
    saved={c:read(reference/s['source']) for c,s in CANDIDATES.items()}
    for c,r in saved.items():
        if r['hyperparameters']['kernel']!='rbf':raise ValueError('Unapproved kernel.')
    protected=ten.protected_inventory();out.mkdir(parents=True,exist_ok=True)
    try:
        write(out/'configuration.json',{**CONFIG,'predictors':list(x.columns),'candidates':{c:{**s,'hyperparameters':saved[c]['hyperparameters']} for c,s in CANDIDATES.items()}})
        fitted=[];validation=[]
        with threadpool_limits(limits=1),warnings.catch_warnings(record=True) as caught:
            warnings.simplefilter('always')
            for c,s in CANDIDATES.items():
                for number,(fit,valid) in enumerate(folds,1):
                    if set(groups.loc[fit])&set(groups.loc[valid]) or set(fit)&set(test) or set(valid)&set(test):raise ValueError('Student leakage.')
                    pipe=ten.pipeline_for('svm',s['strategy'],base,s['parameters'])
                    if pipe.named_steps['model'].get_params()!=saved[c]['hyperparameters']:raise ValueError('Candidate parameters differ.')
                    pipe.fit(x.loc[fit],y.loc[fit].to_numpy())
                    evaluated,predicted,scores=ten.predictions(pipe,x.loc[valid],y.loc[valid].to_numpy())
                    ref=saved[c]['cv'][number-1];expected={r['row_position']:r for r in saved[c]['oof_predictions']}
                    differences={m:float(evaluated[m]-ref['metrics'][m]) for m in ten.METRICS}
                    score_delta=max(abs(float(scores[i])-expected[int(p)]['score']) for i,p in enumerate(valid))
                    labels_match=all(int(predicted[i])==expected[int(p)]['y_pred'] for i,p in enumerate(valid))
                    preprocess=preprocessing_record(pipe);sampling=imbalance_record(pipe,y.loc[fit].to_numpy(),s['strategy'])
                    passed=(all(abs(v)<=1e-12 for v in differences.values()) and score_delta<=1e-12 and labels_match
                        and evaluated['confusion_matrix']==ref['metrics']['confusion_matrix'] and preprocess==ref['preprocessing'] and sampling==ref['imbalance'])
                    validation.append({'candidate':c,'fold':number,'passed':passed,'metric_differences':differences,'maximum_abs_decision_score_difference':score_delta,
                        'labels_match_saved':labels_match,'confusion_matrix':evaluated['confusion_matrix'],'baseline_metrics':{m:evaluated[m] for m in ten.METRICS},
                        'preprocessing':preprocess,'training_imbalance':sampling,'real_fit_students':len(fit),'genuine_validation_students':len(valid),
                        'validation_at_risk':int((y.loc[valid]==1).sum()),'validation_not_at_risk':int((y.loc[valid]==0).sum()),
                        'student_group_overlap':0,'validation_synthetic_rows':0})
                    if not passed:
                        write(out/'reconstruction-validation.json',{'status':'failed_stop_before_importance','folds':validation})
                        raise ValueError('Reconstruction mismatch; stop before importance.')
                    guard_prediction_only(pipe)
                    fitted.append((c,number,fit,valid,pipe,evaluated))
                print('Reconstruction verified: '+c+' (10/10 folds)',flush=True)
            write(out/'reconstruction-validation.json',{'status':'all_30_passed_before_importance','folds':validation,'tolerance':1e-12})
            plans={};plan_records=[]
            for number,(_,valid) in enumerate(folds,1):
                for f in x.columns:
                    stream,orders=permutation_orders(number,f,len(valid));plans[number,f]=orders
                    plan_records.append({'fold':number,'feature':f,'stream_seed':stream,'validation_local_permutation_orders':orders.tolist()})
            write(out/'permutation-plan.json',{'seed':SEED,'repeats':REPEATS,'shared_across_candidates':True,'plans':plan_records})
            raw=[];records=[];vector_checks=0
            for c,number,fit,valid,pipe,baseline in fitted:
                vx=x.loc[valid].copy();vy=y.loc[valid].to_numpy()
                transformed=pipe.named_steps['impute'].transform(vx)
                retained=pipe.named_steps['impute'].retained_columns_
                for f in x.columns:
                    orders=plans[number,f];copies=[]
                    for order in orders:
                        copy=vx.copy();copy[f]=vx[f].to_numpy()[order];copies.append(copy)
                    batch=pd.concat(copies,ignore_index=True)
                    predictions=pipe.predict(batch).reshape(REPEATS,len(valid));scores=pipe.decision_function(batch).reshape(REPEATS,len(valid))
                    values=score_many(vy,predictions,scores)
                    # Check actual permuted subsets against the historical sklearn scorer.
                    for repeat in [0,REPEATS-1]:
                        checked,pp,ss=ten.predictions(pipe,copies[repeat],vy)
                        if not np.array_equal(pp,predictions[repeat]) or not np.allclose(ss,scores[repeat],rtol=0,atol=1e-12):raise ValueError('Batched scoring changed predictions.')
                        if any(abs(checked[m]-values[m][repeat])>1e-12 for m in ten.METRICS):raise ValueError('Vectorized scorer differs.')
                        vector_checks+=1
                    drops={m:baseline[m]-values[m] for m in ten.METRICS}
                    used=f in retained
                    effective_constant=(not used) or bool(np.all(transformed[:,retained.index(f)]==transformed[0,retained.index(f)]))
                    status={'candidate':c,'fold':number,'feature':f,'training_feature_used':used,
                        'raw_validation_distinct_including_missing':int(vx[f].nunique(dropna=False)),
                        'validation_missing':int(vx[f].isna().sum()),'validation_numeric_zero':int(vx[f].eq(0).sum()),
                        'effective_validation_constant':effective_constant,'genuine_validation_students':len(valid),'repeats':REPEATS}
                    raw.append({**status,'baseline':{m:baseline[m] for m in ten.METRICS},'permuted_scores':{m:values[m].tolist() for m in ten.METRICS},
                        'signed_drops':{m:drops[m].tolist() for m in ten.METRICS}})
                    records.append({**status,'metric_summary':{m:{'mean_drop':float(drops[m].mean()),'permutation_population_sd':float(drops[m].std(ddof=0)),
                        'minimum_repeat_drop':float(drops[m].min()),'maximum_repeat_drop':float(drops[m].max())} for m in ten.METRICS}})
            print('Permutation scoring complete: 30,000 validation perturbations, no additional fits.',flush=True)
        pd.testing.assert_frame_equal(x,original,check_exact=True)
        summary=summarize(records);corr=correlation_rows(x,'development_86')
        for number,(fit,_) in enumerate(folds,1):corr+=correlation_rows(x.loc[fit],f'training_fold_{number}')
        report,chapter=render(summary,corr,validation,records)
        for name,obj in [('permutation-scores.json',raw),('fold-importance.json',records),('importance-summary.json',summary),('correlations.json',corr)]:write(out/name,obj)
        for name,text in [('report.md',report),('chapter-4-tables.md',chapter)]:
            with (out/name).open('x',encoding='utf-8') as f:f.write(text)
        ten.require_unchanged(protected)
        write(out/'manifest.json',{'status':'completed_authorized_reconstruction_and_validation_permutation','generated_at_utc':datetime.now(timezone.utc).isoformat(),
            'configuration':CONFIG,'predictors':list(x.columns),'dataset_sha256':data.report['dataset_sha256'],
            'saved_split_sha256':ten.sha256(reference/'split-indices.json'),'fold_digest':ten.fold_digest(folds),
            'software':{'python':platform.python_version(),**{n:version(n) for n in ['numpy','pandas','scipy','scikit-learn','imbalanced-learn','joblib','threadpoolctl']}},
            'reconstruction_fits':30,'all_reconstructed_baselines_match':True,'holdout_predictions':0,'synthetic_validation_rows':0,
            'feature_fold_candidate_records':len(records),'permutation_sets_scored':len(raw)*REPEATS,'metrics_per_set':7,
            'actual_permuted_subsets_scorer_crosschecks':vector_checks,'no_fit_or_resample_during_scoring_guards':True,
            'original_development_values_unchanged':True,'database_access':False,'source_inputs_unchanged':True,
            'protected_source_sha256':protected,'source_readiness_report_sha256':ten.sha256(ROOT/'ml/reports/oop-sop2-predictor-contribution-readiness-v1/adviser-readiness-report.md'),
            'runtime_warnings':sorted({str(w.message) for w in caught})})
        if out!=HERE:
            import shutil
            for name in ['analysis.py','test_analysis.py']:shutil.copyfile(HERE/name,out/name)
        ten.seal(out);verified=ten.verify_integrity(out)
        return {'status':'completed','output':out.relative_to(ROOT).as_posix(),'fits':30,'reconstruction_discrepancies':0,'importance_summary_rows':len(summary),'integrity_artifacts':verified}
    except Exception as e:
        write(out/'FAILED.json',{'status':'failed_do_not_interpret_partial_importance','exception_class':type(e).__name__,'message':str(e)})
        raise

def main():
    p=argparse.ArgumentParser(description=__doc__);p.add_argument('--authorize-reconstruction',action='store_true');p.add_argument('--output',type=Path,default=HERE)
    a=p.parse_args();print(json.dumps(run(a.output,a.authorize_reconstruction),allow_nan=False))

if __name__=='__main__':main()
