"""Isolated, file-only descriptive clustering; no academic target or SVM calls."""
from __future__ import annotations

import argparse
import csv
import hashlib
import itertools
import json
import os
import platform
import shutil
import subprocess
import sys
import tempfile
from collections import Counter
from datetime import datetime, timezone
from importlib.metadata import version
from pathlib import Path

import joblib
import numpy as np
import pandas as pd
from scipy.stats import spearmanr
from sklearn.cluster import KMeans
from sklearn.decomposition import PCA
from sklearn.impute import SimpleImputer
from sklearn.metrics import calinski_harabasz_score, davies_bouldin_score, normalized_mutual_info_score, silhouette_score
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import StandardScaler
from threadpoolctl import threadpool_limits

ROOT = Path(__file__).resolve().parents[2]
VERSION = 'systemwide-unsupervised-exploratory-v1'
SOURCE = ROOT / 'ml/reports/lmms-systemwide-features-v1'
DATASET_SHA = 'cb5e433ffd6a47435c2fd45397353f1fe92a7e7bb6c4200d8b762f11c9f2d8e8'
METADATA_SHA = '4e5fe8260efb6402ffbac9c075c787e29c07bbbb95cb7ccdf71ad8cef4ea2d36'
FEATURES = ['quiz_avg', 'quiz_attempt_count', 'task_avg', 'submission_rate', 'late_submission_count',
            'materials_accessed', 'material_session_count', 'reading_total_seconds', 'reading_avg_seconds', 'activity_count']
META_COLUMNS = ['student_class_report_id', 'student_report_id', 'class_report_id', 'program_category', 'reporting_cutoff_at', 'feature_version']
CONFIG = {'experiment': VERSION, 'seed': 42, 'features': FEATURES, 'k_values': [2, 3, 4],
          'imputation': 'median fitted on all 455 exploratory rows; no missingness indicators in X',
          'scaling': 'StandardScaler fitted on those same rows',
          'kmeans': {'init': 'k-means++', 'n_init': 20, 'max_iter': 300, 'tol': 0.0001, 'algorithm': 'lloyd', 'random_state': 42},
          'pca': {'n_components': 2, 'svd_solver': 'full', 'whiten': False},
          'fit_space': 'ten imputed/standardized predictors; PCA is visualization only',
          'thread_limit': 1, 'row_weighting': 'one per student-class row; no dropping or deduplication',
          'cluster_labels': 'sklearn cluster integer + 1; arbitrary, not ordinal or academic-risk labels',
          'primary_k': None, 'selection': 'show all three; no automatic preferred k or supervised interpretation'}
LIMITATIONS = '''These are exploratory indicator profiles, NOT At-Risk/Not At-Risk classifications.
No valid system-wide ground truth exists; no accuracy, precision, recall or F1 is computed.
Silhouette/CH/DB scores describe geometry on this dataset, not predictive validity.
Class, program, report IDs, availability flags and missingness masks never enter X.
Class opportunity/difficulty differences affect measured counts, rates and averages.
Median imputation removes explicit missingness but can create common artificial profiles.
77 observations have quiz features withheld because of mapped-posttest overlap. Masks
are diagnostic only, but resulting imputed values can still reflect that redaction pattern.
Zero reading totals do not prove no reading; legacy durations do not establish verified
active engagement. No clipping, log transformation, new normalization or row deletion.
Four students appear in multiple classes. All 455 rows remain, but only 446 are unique
students; repeated memberships carry extra weight and are not independent participants.
Standard scaling does not remove outlier sensitivity, correlated-feature weighting or
class confounding. PCA is a lossy 2D view; clusters are fitted in ten dimensions.
Overlapping plotted points may hide other observations; all 455 projection rows exist.
No cluster stability, external validation, causal effect or research-consent claim is made.
The source scope is operational membership, not the 108-person consenting OOP cohort.
Use only as private internal exploration; broader sharing/inferential research needs review.
No database, frozen SVM, saved risk predictions, outcomes or synthetic rows are used.
'''


def digest(path):
    return hashlib.sha256(Path(path).read_bytes()).hexdigest()


def write_json(path, value):
    with Path(path).open('x', encoding='utf-8') as f:
        json.dump(value, f, indent=2, allow_nan=False)
        f.write('\n')


def write_csv(path, rows):
    rows = list(rows)
    if not rows:
        raise ValueError('Expected non-empty report.')
    with Path(path).open('x', encoding='utf-8', newline='') as f:
        writer = csv.DictWriter(f, fieldnames=list(rows[0]))
        writer.writeheader()
        writer.writerows(rows)


def load_audit(source=SOURCE):
    source = Path(source)
    dataset = source / 'LMMS_All_Students_Engineered_Features.csv'
    if digest(dataset) != DATASET_SHA or digest(source / 'metadata.json') != METADATA_SHA:
        raise ValueError('Source dataset/metadata differs from the authorized export.')
    for line in (source / 'checksums.sha256').read_text().splitlines():
        expected, name = line.split(None, 1)
        p = (source / name.strip()).resolve()
        if p.parent != source.resolve() or digest(p) != expected:
            raise ValueError('Source report integrity check failed.')
    metadata = json.loads((source / 'metadata.json').read_text())
    frame = pd.read_csv(dataset, dtype=str, keep_default_na=False)
    if list(frame.columns) != META_COLUMNS + FEATURES + [f + '__availability' for f in FEATURES] or metadata['predictors'] != FEATURES:
        raise ValueError('Unexpected input schema; metadata/targets must not enter X.')
    if (len(frame) != 455 or frame.student_report_id.nunique() != 446 or frame.class_report_id.nunique() != 8
            or frame.student_class_report_id.nunique() != 455
            or frame.duplicated(['student_report_id', 'class_report_id']).any()
            or set(frame.feature_version) != {'v5'}
            or set(frame.reporting_cutoff_at) != {metadata['reporting_cutoff_at']}
            or dict(frame.class_report_id.value_counts()) != metadata['scope']['per_class_row_counts']):
        raise ValueError('Population, grain, cutoff or version differs.')
    x = frame[FEATURES].replace('', np.nan).astype(float)
    if x.isna().all().any() or np.isinf(x.to_numpy()).any() or (x < 0).any().any():
        raise ValueError('Invalid/all-missing predictor; do not silently drop a column.')
    for f in ['quiz_avg', 'task_avg', 'submission_rate']:
        if (x[f] > 100).any():
            raise ValueError('Percentage out of range.')
    for f in ['quiz_attempt_count', 'late_submission_count', 'materials_accessed', 'material_session_count', 'activity_count']:
        if ((x[f].dropna() % 1) != 0).any():
            raise ValueError('Fractional source count.')
    missingness = []
    for f in FEATURES:
        flag = frame[f + '__availability']
        expected = np.where(x[f].isna(), 'missing', np.where(x[f] == 0, 'numeric_zero', 'numeric_nonzero'))
        withheld = flag == 'unavailable_source_exclusion'
        if (withheld & x[f].notna()).any() or (withheld.any() and f not in ['quiz_avg', 'quiz_attempt_count']):
            raise ValueError('Invalid source-withholding flag.')
        expected = np.where(withheld, 'unavailable_source_exclusion', expected)
        if not np.array_equal(expected, flag.to_numpy()):
            raise ValueError('Availability flags disagree with numeric/NULL values.')
        missingness.append({'predictor': f, 'rows': 455, 'numeric': int(x[f].notna().sum()), 'missing': int(x[f].isna().sum()),
            'missing_percent': float(100*x[f].isna().mean()), 'zero': int((x[f] == 0).sum()),
            'source_withheld': int(withheld.sum()), 'observed_min': float(x[f].min()), 'observed_max': float(x[f].max()),
            'observed_median': float(x[f].median())})
    withheld = frame['quiz_avg__availability'] == 'unavailable_source_exclusion'
    if int(withheld.sum()) != 77 or not np.array_equal(withheld, frame['quiz_attempt_count__availability'] == 'unavailable_source_exclusion'):
        raise ValueError('Expected 77 paired quiz-source exclusions.')
    memberships = frame.student_report_id.value_counts()
    audit = {'status': 'verified_before_fitting', 'rows': 455, 'unique_students': 446, 'classes': 8, 'predictors': FEATURES,
        'cutoff': metadata['reporting_cutoff_at'], 'timezone': metadata['timezone'], 'feature_version': 'v5',
        'class_rows': dict(Counter(frame.class_report_id)), 'duplicate_pairs': 0,
        'repeated_students': int((memberships > 1).sum()), 'extra_memberships': int((memberships-1).sum()),
        'repeated_membership_counts': sorted(int(v) for v in memberships if v > 1),
        'source_withheld_rows': 77, 'genuine_zero_cells': int((x == 0).sum().sum()),
        'missing_cells': int(x.isna().sum().sum()), 'missingness': missingness,
        'feature_input_exclusions': META_COLUMNS + [f+'__availability' for f in FEATURES],
        'origin_limits': metadata['origin_verification_limits'], 'source_dataset_sha256': DATASET_SHA,
        'no_target_labels': True, 'all_rows_retained': True, 'source_files_checksum_verified': 6}
    return frame, x, audit


def fit_exploration(x):
    if list(x.columns) != FEATURES or x.isna().all().any():
        raise ValueError('Exactly ten non-all-missing predictors required.')
    preprocessing = Pipeline([('impute', SimpleImputer(strategy='median')), ('scale', StandardScaler())])
    with threadpool_limits(limits=1):
        z = preprocessing.fit_transform(x)
        pca = PCA(**CONFIG['pca']).fit(z)
        projection = pca.transform(z)
        models = {k: KMeans(n_clusters=k, **CONFIG['kmeans']).fit(z) for k in CONFIG['k_values']}
    return preprocessing, z, pca, projection, models


def associations(frame, x, labels):
    pattern = x.isna().astype(int).astype(str).agg(''.join, axis=1)
    withheld = (frame['quiz_avg__availability'] == 'unavailable_source_exclusion').astype(int)
    pairs = []
    for positions in frame.groupby('student_report_id').indices.values():
        pairs.extend(itertools.combinations(positions, 2))
    return {'class_nmi_posthoc': float(normalized_mutual_info_score(frame.class_report_id, labels)),
        'missingness_pattern_nmi_posthoc': float(normalized_mutual_info_score(pattern, labels)),
        'withholding_nmi_posthoc': float(normalized_mutual_info_score(withheld, labels)),
        'repeated_student_membership_pairs': len(pairs),
        'repeated_pairs_same_cluster': sum(int(labels[a] == labels[b]) for a,b in pairs),
        'repeated_pairs_different_cluster': sum(int(labels[a] != labels[b]) for a,b in pairs)}


def protected_inventory():
    roots = ['ml/results', 'ml/data', 'ml/reports', 'ml/lmms_ml', 'ml/tools', 'ml/experiments',
             'storage/app/risk-datasets', 'app', 'config', 'routes', 'docs', 'resources/views']
    paths = {p for root in roots for p in (ROOT/root).rglob('*') if p.is_file() and not {'__pycache__', '.pytest_cache'}.intersection(p.parts)}
    return {p.relative_to(ROOT).as_posix(): digest(p) for p in sorted(paths)}


def require_unchanged(before):
    if any(not (ROOT/p).is_file() or digest(ROOT/p) != h for p,h in before.items()):
        raise ValueError('Protected source or historical artifact changed.')


def run(output, *, authorize=False, plot_deps=None):
    if not authorize:
        raise ValueError('Explicit --authorize-exploration required.')
    output = Path(output).resolve()
    if output.parent != (ROOT/'ml/experiments').resolve() or not output.name.startswith(VERSION) or output.exists():
        raise ValueError('Require a new isolated experiment directory; never overwrite.')
    frame, x, audit = load_audit()
    before = protected_inventory()
    output.mkdir(parents=True, exist_ok=False)
    try:
        write_json(output/'dataset-audit.json', audit)  # Persist audit before any fit.
        write_csv(output/'missingness-summary.csv', audit['missingness'])
        write_json(output/'configuration.json', CONFIG)
        preprocessing, z, pca, projection, models = fit_exploration(x)
        again, z2, pca2, projection2, models2 = fit_exploration(x)
        if (not np.allclose(z,z2,rtol=0,atol=1e-12) or not np.allclose(projection,projection2,rtol=0,atol=1e-12)
                or any(not np.array_equal(models[k].labels_,models2[k].labels_)
                       or not np.allclose(models[k].cluster_centers_,models2[k].cluster_centers_,rtol=0,atol=1e-12) for k in models)):
            raise ValueError('Identical-seed reproduction failed; no completed package.')
        write_json(output/'reproducibility-check.json', {'status':'passed','independent_identical_config_fits':2,
            'same_seed':42,'same_all_455_rows':True,'cluster_assignments_exactly_equal':True,
            'standardized_values_centers_and_pca_tolerance':1e-12,'seed_search':False})
        assignments = [{'student_class_report_id': frame.iloc[i].student_class_report_id,
                        **{f'cluster_k{k}': int(model.labels_[i])+1 for k,model in models.items()}} for i in range(len(x))]
        write_csv(output/'cluster-assignments.csv', assignments)
        write_csv(output/'pca-projection.csv', [{'student_class_report_id': frame.iloc[i].student_class_report_id,
            'class_report_id': frame.iloc[i].class_report_id, 'PC1': float(pc[0]), 'PC2': float(pc[1])} for i,pc in enumerate(projection)])
        write_json(output/'pca-explained-variance.json', {'explained_variance_ratio': pca.explained_variance_ratio_.tolist(),
            'cumulative_two_components': float(pca.explained_variance_ratio_.sum()), 'fit_space': CONFIG['fit_space']})
        write_csv(output/'pca-components.csv', [{'predictor': f, 'PC1_coefficient': float(pca.components_[0,j]),
            'PC2_coefficient': float(pca.components_[1,j])} for j,f in enumerate(FEATURES)])
        comparison, sizes, summaries, class_clusters, patterns, coverage = [], [], [], [], [], []
        missing_count = x.isna().sum(axis=1)
        for c, idx in frame.groupby('class_report_id').groups.items():
            for f in FEATURES:
                v=x.loc[idx,f]
                coverage.append({'class_report_id': c, 'predictor': f, 'rows': len(idx), 'numeric': int(v.notna().sum()),
                    'missing': int(v.isna().sum()), 'zero': int((v==0).sum()), 'numeric_percent': float(100*v.notna().mean())})
        for k, model in models.items():
            labels = model.labels_
            with threadpool_limits(limits=1):
                comparison.append({'k': k, 'rows': len(x), 'silhouette_euclidean_10d': float(silhouette_score(z,labels)),
                    'inertia': float(model.inertia_), 'calinski_harabasz': float(calinski_harabasz_score(z,labels)),
                    'davies_bouldin': float(davies_bouldin_score(z,labels)), **associations(frame,x,labels)})
            centers = preprocessing.named_steps['scale'].inverse_transform(model.cluster_centers_)
            for cluster in range(k):
                mask=labels==cluster; n=int(mask.sum())
                sizes.append({'k': k, 'cluster': cluster+1, 'rows': n, 'percent_rows': 100*n/len(x)})
                patterns.append({'k': k, 'cluster': cluster+1, 'rows': n, 'mean_missing_predictors': float(missing_count[mask].mean()),
                    'quiz_withheld_rows': int((frame.loc[mask,'quiz_avg__availability']=='unavailable_source_exclusion').sum()),
                    'all_original_counts_zero_rows': int((x.loc[mask,['late_submission_count','materials_accessed','material_session_count','reading_total_seconds','activity_count']].eq(0).all(axis=1)).sum())})
                for j,f in enumerate(FEATURES):
                    v=x.loc[mask,f]
                    summaries.append({'k': k, 'cluster': cluster+1, 'predictor': f, 'rows': n, 'observed_numeric': int(v.notna().sum()),
                        'missing': int(v.isna().sum()), 'zero': int((v==0).sum()),
                        'observed_mean': float(v.mean()) if v.notna().any() else None,
                        'observed_median': float(v.median()) if v.notna().any() else None,
                        'imputed_centroid_original_units': float(centers[cluster,j]),
                        'standardized_centroid': float(model.cluster_centers_[cluster,j])})
                for c in sorted(frame.class_report_id.unique()):
                    count=int(((frame.class_report_id==c)&mask).sum())
                    class_clusters.append({'k': k, 'cluster': cluster+1, 'class_report_id': c, 'rows': count,
                        'percent_of_class': 100*count/int((frame.class_report_id==c).sum())})
        write_csv(output/'cluster-comparison.csv', comparison)
        write_csv(output/'cluster-sizes.csv', sizes)
        write_csv(output/'cluster-feature-summaries.csv', summaries)
        write_csv(output/'class-cluster-diagnostics.csv', class_clusters)
        write_csv(output/'cluster-missingness-diagnostics.csv', patterns)
        write_csv(output/'class-feature-coverage.csv', coverage)
        interpretation=['# Interpretation: measured profiles, not academic-risk groups','',
            'The analysis cannot separate genuine learning behavior from measurement and opportunity differences.',
            'Numeric centroid differences describe the recorded indicators; they do not establish ability, diligence or causal mechanisms.','',
            '| k | Class association NMI | Missingness-pattern NMI | Withholding NMI | Same-cluster repeated pairs / all repeated pairs |',
            '|---|---:|---:|---:|---:|']
        for r in comparison:
            interpretation.append(f"| {r['k']} | {r['class_nmi_posthoc']:.4f} | {r['missingness_pattern_nmi_posthoc']:.4f} | {r['withholding_nmi_posthoc']:.4f} | {r['repeated_pairs_same_cluster']}/{r['repeated_student_membership_pairs']} |")
        interpretation+=['','These are post-hoc associations, not risk accuracy, statistical significance or independent validation.',
            'A zero in class coverage can mean no recorded opportunity/evidence, while a missing average is not a measured zero.',
            'The two withheld quiz columns can create a completion-related imputation pattern even though no flags enter X.',
            'Repeated students are retained once per class, so their class-specific measurements can occupy different clusters.','',
            '## Principal component coefficients']
        for i in range(2):
            order=np.argsort(np.abs(pca.components_[i]))[::-1][:4]
            interpretation.append(f"- PC{i+1}: "+', '.join(f'{FEATURES[j]} ({pca.components_[i,j]:+.3f})' for j in order)+'.')
        interpretation+=['','## Cluster descriptions from standardized centroids',
            'Largest absolute centroid coordinates are descriptive, not feature importance or causal explanations.']
        for k,model in models.items():
            for c,center in enumerate(model.cluster_centers_):
                order=np.argsort(np.abs(center))[::-1][:3]
                interpretation.append(f"- k={k}, Cluster {c+1}, n={int((model.labels_==c).sum())}: "+', '.join(f'{FEATURES[j]} {center[j]:+.2f} SD' for j in order)+'.')
        interpretation+=['','See class-cluster-diagnostics.csv, class-feature-coverage.csv and cluster-missingness-diagnostics.csv before attaching educational meaning.',
            'No academic-risk names should be assigned. Source duration verification and non-consenting operational scope limit generalization.']
        (output/'interpretation.md').write_text('\n'.join(interpretation)+'\n',encoding='utf-8')
        write_csv(output/'pca-missingness-diagnostics.csv', [{'component': f'PC{i+1}', 'spearman_with_missing_predictor_count': float(spearmanr(projection[:,i],missing_count).statistic)} for i in range(2)])
        write_json(output/'preprocessing.json', {'features': FEATURES, 'fit_rows': 455,
            'medians': dict(zip(FEATURES, map(float, preprocessing.named_steps['impute'].statistics_))),
            'scale_means': preprocessing.named_steps['scale'].mean_.tolist(), 'scale_scales': preprocessing.named_steps['scale'].scale_.tolist(),
            'unique_imputed_standardized_profiles': int(np.unique(z,axis=0).shape[0]), 'missingness_masks_used_as_features': False})
        with (output/'exploration-models.joblib').open('xb') as f:
            joblib.dump({'purpose': 'unsupervised descriptive exploration only', 'preprocessing': preprocessing, 'pca': pca, 'kmeans': models}, f)
        plot_script=ROOT/'ml/tools/plot_systemwide_exploration.py'
        env=os.environ.copy()
        if plot_deps:
            env['PYTHONPATH']=str(Path(plot_deps).resolve())
        env['MPLCONFIGDIR']=tempfile.mkdtemp(prefix='lmms-exploratory-mpl-')
        plotted=subprocess.run([sys.executable,'-B',str(plot_script),'--directory',str(output)],env=env,capture_output=True,text=True)
        if plotted.returncode:
            raise RuntimeError('PCA rendering failed; no completed experiment manifest.')
        rendering=json.loads(plotted.stdout)
        software={n: version(n) for n in ['numpy','pandas','scipy','scikit-learn','joblib','threadpoolctl']}
        software['python']=platform.python_version()
        write_json(output/'environment.json', {'analysis': software, 'rendering': rendering, 'thread_limit': 1})
        req='\n'.join(f'{n}=={v}' for n,v in software.items() if n!='python')+'\n'
        (output/'analysis-requirements.txt').write_text(req,encoding='utf-8')
        (output/'plot-requirements.txt').write_text('\n'.join(f'{n}=={v}' for n,v in rendering['packages'].items())+'\n',encoding='utf-8')
        (output/'limitations.txt').write_text(LIMITATIONS,encoding='utf-8')
        lines=['# System-wide unsupervised exploration — not academic-risk classification','',
            '455 student-class rows / 446 students / 8 classes. All rows retained. Seed 42.',
            f"Source cutoff: {audit['cutoff']} {audit['timezone']}; v5. No target labels.",'',
            'Median imputation and standard scaling are fitted on this exploratory dataset only.',
            'K-Means uses ten standardized numerical predictors. PCA is visualization only.',
            'No primary k is selected. Cluster numbers have no risk or ordinal meaning.','',
            '| k | Silhouette | Smallest cluster | Largest cluster | Class NMI | Missingness-pattern NMI |',
            '|---|---:|---:|---:|---:|---:|']
        for r in comparison:
            counts=[s['rows'] for s in sizes if s['k']==r['k']]
            lines.append(f"| {r['k']} | {r['silhouette_euclidean_10d']:.4f} | {min(counts)} | {max(counts)} | {r['class_nmi_posthoc']:.4f} | {r['missingness_pattern_nmi_posthoc']:.4f} |")
        lines+=['',f"Two PCA components explain {100*pca.explained_variance_ratio_.sum():.2f}% of standardized variance.",
            'Silhouette measures within-dataset geometric separation, not accuracy or academic validity.',
            'NMI is a post-hoc association diagnostic (0 to 1), not classification accuracy or causal evidence.','',
            '## Source and files',
            'Source: ml/reports/lmms-systemwide-features-v1/LMMS_All_Students_Engineered_Features.csv.',
            'dataset-audit.json and missingness-summary.csv document the audit before fitting.',
            'cluster-assignments.csv contains report-local row IDs and arbitrary clusters only.',
            'pca-projection.csv contains all 455 projections and anonymous class categories.',
            'cluster-feature-summaries.csv distinguishes observed means from imputed centroids.',
            'Class, missingness, source withholding and repeated membership diagnostics never enter X.',
            'No individual student-group keys, identities, labels or SVM predictions are exported.',
            'PCA scatter plots use transparency; coincident observations overlap.','',
            '## Reproduction (new directory only)',
            'Use the recorded Python and analysis-requirements.txt in an isolated environment.',
            'Install plot-requirements.txt separately; pass its site-packages path through --plot-deps.',
            'From repository root:',
            '```powershell',
            'ml/.venv/Scripts/python.exe -B ml/tools/explore_systemwide.py --audit-only',
            'ml/.venv/Scripts/python.exe -B ml/tools/explore_systemwide.py --authorize-exploration --output ml/experiments/systemwide-unsupervised-exploratory-v1-reproduction --plot-deps "PATH_TO_ISOLATED_PLOT_PACKAGES"',
            '```',
            'Tests verify deterministic refitting separately. Numeric reports should match with the pinned environment;',
            'timestamps, git state and rendered binary file bytes are not cross-machine reproducibility guarantees.','',
            '## Optional SVM comparison — proposal only',
            'No SVM inference was performed. A separately authorized study could cross-tab frozen-model',
            'outputs and clusters as agreement diagnostics only, with scope warnings outside OOP.',
            'Predictions cannot be ground truth. Do not infer accuracy or relabel clusters.','',
            '## Limitations',LIMITATIONS]
        (output/'README.md').write_text('\n'.join(lines),encoding='utf-8')
        require_unchanged(before)
        git=subprocess.run(['git','-c','safe.directory='+str(ROOT),'rev-parse','HEAD'],cwd=ROOT,capture_output=True,text=True)
        source_files=[Path(__file__),ROOT/'ml/tools/explore_systemwide.py',plot_script]
        snapshots=output/'source'; snapshots.mkdir()
        for p in source_files: shutil.copyfile(p,snapshots/p.name)
        write_json(output/'manifest.json', {'status':'completed_unsupervised_exploration','experiment':VERSION,
            'generated_at_utc':datetime.now(timezone.utc).isoformat(),'dataset_sha256':DATASET_SHA,'metadata_sha256':METADATA_SHA,
            'git_commit':git.stdout.strip() if git.returncode==0 else None,'config':CONFIG,'analysis_environment':software,
            'rows_fitted':455,'unique_students':446,'source_only_no_database':True,'supervised_training':False,
            'new_labels':False,'svm_inference':False,'deployment':False,'approval_scope':'User-authorized internal file-only exploratory analysis; not proof of participant consent or publication approval',
            'protected_input_sha256':before,'source_sha256':{p.relative_to(ROOT).as_posix():digest(p) for p in source_files}})
        write_json(output/'integrity.json', {'algorithm':'SHA-256','artifact_sha256':{p.relative_to(output).as_posix():digest(p) for p in sorted(output.rglob('*')) if p.is_file()}})
        (output/'integrity.sha256').write_text(digest(output/'integrity.json')+'  integrity.json\n',encoding='ascii')
        require_unchanged(before)
        return {'status':'completed_unsupervised_exploration','rows':455,'unique_students':446,
            'comparison':comparison,'pca_explained_variance':pca.explained_variance_ratio_.tolist(),'output':output.relative_to(ROOT).as_posix()}
    except Exception as e:
        write_json(output/'FAILED.json', {'status':'failed_do_not_use','exception_class':type(e).__name__})
        raise


def main(argv=None):
    parser=argparse.ArgumentParser(description=__doc__)
    mode=parser.add_mutually_exclusive_group(required=True)
    mode.add_argument('--audit-only',action='store_true')
    mode.add_argument('--authorize-exploration',action='store_true')
    parser.add_argument('--output',type=Path,default=ROOT/'ml/experiments'/VERSION)
    parser.add_argument('--plot-deps',type=Path)
    args=parser.parse_args(argv)
    result=load_audit()[2] if args.audit_only else run(args.output,authorize=args.authorize_exploration,plot_deps=args.plot_deps)
    print(json.dumps(result,allow_nan=False))
    return 0
