"""Independently verify cached scores and finalize only this new SOP 2 package. No fits/scoring."""
import argparse
import hashlib
import json
import math
import statistics
from pathlib import Path

HERE=Path(__file__).resolve().parent
ROOT=HERE.parents[2]
digest=lambda p:hashlib.sha256(p.read_bytes()).hexdigest()
read=lambda p:json.loads(p.read_text(encoding='utf-8'))

def verify(finalize=False):
    manifest=read(HERE/'manifest.json')
    old=read(HERE/'integrity.json')['artifact_sha256']
    if digest(HERE/'integrity.json')!=(HERE/'integrity.sha256').read_text().split()[0]:raise ValueError('Inventory checksum mismatch.')
    if any(digest(HERE/n)!=h for n,h in old.items()):raise ValueError('Existing package artifact changed unexpectedly.')
    if any(not (ROOT/n).is_file() or digest(ROOT/n)!=h for n,h in manifest['protected_source_sha256'].items()):raise ValueError('Protected input changed.')
    raw=read(HERE/'permutation-scores.json');folds=read(HERE/'fold-importance.json');summary=read(HERE/'importance-summary.json')
    assert len(raw)==len(folds)==300 and len(summary)==210
    assert manifest['reconstruction_fits']==30 and manifest['holdout_predictions']==0
    assert all(r['passed'] for r in read(HERE/'reconstruction-validation.json')['folds'])
    index={(r['candidate'],r['fold'],r['feature']):r for r in folds}
    checks=0;constant_noise=[];tiny_records=0
    for r in raw:
        f=index[r['candidate'],r['fold'],r['feature']]
        for m,values in r['signed_drops'].items():
            assert len(values)==len(r['permuted_scores'][m])==100
            assert all(math.isfinite(v) for v in values)
            for drop,score in zip(values,r['permuted_scores'][m]):
                assert math.isclose(drop,r['baseline'][m]-score,rel_tol=0,abs_tol=1e-15);checks+=1
            expected=f['metric_summary'][m]
            assert math.isclose(statistics.mean(values),expected['mean_drop'],rel_tol=0,abs_tol=1e-14)
            assert math.isclose(statistics.pstdev(values),expected['permutation_population_sd'],rel_tol=0,abs_tol=1e-14)
            if any(0<abs(v)<1e-12 for v in values):tiny_records+=1
            if r['effective_validation_constant']:
                maximum=max(abs(v) for v in values)
                assert maximum<=1e-12
                if maximum>0:constant_noise.append({'candidate':r['candidate'],'fold':r['fold'],'feature':r['feature'],'metric':m,'maximum_absolute_drop':maximum})
    for r in summary:
        values=[f['metric_summary'][r['metric']]['mean_drop'] for f in folds if f['candidate']==r['candidate'] and f['feature']==r['feature'] and f['training_feature_used']]
        assert len(values)==r['usable_folds']
        assert math.isclose(statistics.mean(values),r['mean_importance'],rel_tol=0,abs_tol=1e-14)
        assert math.isclose(statistics.pstdev(values),r['fold_population_sd'],rel_tol=0,abs_tol=1e-14)
    plans=read(HERE/'permutation-plan.json')['plans'];assert len(plans)==100
    for p in plans:
        assert len(p['validation_local_permutation_orders'])==100
        for order in p['validation_local_permutation_orders']:assert sorted(order)==list(range(len(order)))
    quality={'status':'passed','baseline_reconstruction_discrepancies':0,'model_fits':30,'additional_fits_during_verification':0,
        'signed_drop_values_independently_checked':checks,'fold_feature_records_checked':300,'summary_records_checked':210,
        'genuine_validation_perturbation_sets':30000,'permutations_validated':10000,'metrics_per_set':7,
        'independent_aggregation_tolerance':1e-14,'protected_source_files_verified':len(manifest['protected_source_sha256']),
        'protected_source_files_changed':0,'tiny_floating_point_metric_records':tiny_records,
        'constant_feature_roundoff_records':constant_noise,
        'numeric_caveat':'Raw signed drops, including negative values and approximately 1e-16 AUC roundoff, are retained. Values below the 1e-12 baseline reproduction tolerance have no substantive interpretation; near-zero exact rank/sign counts are numerically fragile. No clipping or effect-significance threshold is applied.',
        'validation_students':'86 genuine development students; 8-9 per fold; no synthetic or holdout evaluation rows',
        'new_labels':0,'database_access':False,'configuration_finalized':False}
    if finalize:
        if (HERE/'quality-validation.json').exists():raise FileExistsError('Already finalized; verification only allowed.')
        def table(headers,rows):return '\n'.join(['| '+' | '.join(headers)+' |','|'+'|'.join(['---']*len(headers))+'|']+['| '+' | '.join(map(str,r))+' |' for r in rows])
        text=['# Importance ranking and variability','',
            'All score-drop values below are percentage points (metric ×100). Fold SD is across ten fold-average drops; repeat SD is the mean within-fold permutation SD. Neither is a confidence interval.',
            'Positive/zero/negative counts use raw signed fold means. Tiny floating-point values near zero are not substantive evidence; the quality report lists roundoff cases. Tied ranks and constant-fold counts require caution.']
        for c in dict.fromkeys(r['candidate'] for r in summary):
            for metric in ['recall_sensitivity','balanced_accuracy']:
                rows=sorted([r for r in summary if r['candidate']==c and r['metric']==metric],key=lambda r:r['rank_including_ties'])
                text+=['','## '+c+' — '+metric,'',table(['Feature','Overall rank','Mean drop ± fold SD','Mean repeat SD','Positive / zero / negative folds','Constant effective folds','Mean fold rank ± SD','First rank folds (ties included)'],[
                    [r['feature'],r['rank_including_ties'],f"{100*r['mean_importance']:+.2f} ± {100*r['fold_population_sd']:.2f}",
                     f"{100*r['mean_within_fold_permutation_sd']:.2f}",f"{r['positive_mean_folds']} / {r['zero_mean_folds']} / {r['negative_mean_folds']}",
                     r['constant_effective_validation_folds'],f"{r['mean_fold_rank']:.2f} ± {r['fold_rank_population_sd']:.2f}",r['folds_ranked_first_including_ties']] for r in rows])]
        (HERE/'ranking-and-variability.md').write_text('\n\n'.join(text)+'\n',encoding='utf-8')
        (HERE/'quality-validation.json').write_text(json.dumps(quality,indent=2,allow_nan=False)+'\n',encoding='utf-8')
        note=('\n\n## Final independent validation\n\n'
              'All 210,000 signed score drops and all fold/overall means and population SDs were independently checked from cached scores; no additional model fitting or prediction was performed. '
              'See quality-validation.json and ranking-and-variability.md for explicit repeat/fold dispersion, sign counts and rank stability. '
              'Some AUC drops on mechanically constant inputs differ from zero by approximately 1e-16 due to equivalent scorer arithmetic. Raw values are retained; these are numerical roundoff, not genuine importance or meaningful negative effects. '
              'Near-zero ranks/sign counts should not be overinterpreted. No feature was removed or configuration designated final.\n\n'
              'After reproducing analysis.py into a new directory, use the original package’s verify_results.py --directory NEW_DIRECTORY --finalize to repeat this independent finalization. '
              'Verification alone (no --finalize) never writes output.\n')
        for name in ['report.md','chapter-4-tables.md']:
            with (HERE/name).open('a',encoding='utf-8') as f:f.write(note)
        manifest['independent_finalization']={'signed_values_checked':checks,'summary_rows_checked':210,
            'additional_model_fits':0,'raw_roundoff_retained':True,'verifier_sha256':digest(Path(__file__))}
        (HERE/'manifest.json').write_text(json.dumps(manifest,indent=2,allow_nan=False)+'\n',encoding='utf-8')
        inventory={p.relative_to(HERE).as_posix():digest(p) for p in sorted(HERE.rglob('*')) if p.is_file() and p.name not in ['integrity.json','integrity.sha256'] and '__pycache__' not in p.parts}
        (HERE/'integrity.json').write_text(json.dumps({'algorithm':'SHA-256','artifact_sha256':inventory},indent=2)+'\n',encoding='utf-8')
        (HERE/'integrity.sha256').write_text(digest(HERE/'integrity.json')+'  integrity.json\n',encoding='ascii')
    return quality

if __name__=='__main__':
    p=argparse.ArgumentParser(description=__doc__);p.add_argument('--finalize',action='store_true');p.add_argument('--directory',type=Path)
    a=p.parse_args()
    if a.directory:
        target=a.directory.resolve()
        if target.parent!=(ROOT/'ml/reports').resolve() or not target.name.startswith('oop-sop2-permutation-importance-v1'):raise ValueError('Use an isolated SOP 2 reporting directory.')
        HERE=target
    r=verify(a.finalize)
    print(json.dumps({k:r[k] for k in ['status','signed_drop_values_independently_checked','protected_source_files_changed','additional_fits_during_verification','tiny_floating_point_metric_records']}))
