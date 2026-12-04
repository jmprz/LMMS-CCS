"""Render saved results only. No ML/application imports, fitting or prediction."""
from __future__ import annotations

import argparse
import csv
import hashlib
import importlib.metadata
import json
import math
from pathlib import Path
import statistics
import sys

ROOT = Path(__file__).resolve().parents[3]
EXPERIMENT = 'ml/results/oop-temporal-10fold-v1'
IMPORTANCE = 'ml/reports/oop-sop2-permutation-importance-v1'
METRICS = ['recall_sensitivity', 'balanced_accuracy', 'f1']
BASELINES = ['logistic_regression', 'decision_tree', 'random_forest', 'gradient_boosting', 'svm', 'knn']
BASE_NAMES = ['Logistic Regression', 'Decision Tree', 'Random Forest', 'Gradient Boosting', 'Baseline SVM', 'Baseline KNN']
SVM_IDS = ['svm_random_over', 'svm_selected_smote', 'svm_selected_weighted']
SVM_NAMES = ['SVM + Random Oversampling\nUntuned: C=1, gamma=scale',
             'SVM + SMOTE (experimental)\nSelected: C=2, gamma=scale',
             'Class-weighted SVM\nSelected: C=1, gamma=scale']
MODEL_PATHS = {**{k: f'{EXPERIMENT}/baseline/{k}.metrics.json' for k in BASELINES},
               'svm_random_over': f'{EXPERIMENT}/imbalance/svm__random_over.metrics.json',
               'svm_selected_smote': f'{EXPERIMENT}/svm-tuning/smote.metrics.json',
               'svm_selected_weighted': f'{EXPERIMENT}/svm-tuning/class_weight.metrics.json'}
TITLES = {
    'figure-4-1-baseline-performance': 'Figure 4.1. Six Baseline Classifiers: Ten-Fold Development Performance',
    'figure-4-2-svm-strategies': 'Figure 4.2. Leading SVM Configurations: Ten-Fold Development Performance',
    'figure-4-3-smote-pooled-oof-confusion': 'Figure 4.3. Selected SVM + SMOTE: Pooled Out-of-Fold Confusion Matrix',
    'figure-4-4-fold-variability': 'Figure 4.4. Genuine Ten-Fold Validation Performance Variability',
    'figure-4-5-smote-permutation-importance': 'Figure 4.5. Selected SVM + SMOTE: Ten-Predictor Permutation Sensitivity',
}
BLUE, TEAL, ORANGE, PURPLE = '#176B96', '#16836B', '#C47A13', '#8056A5'
SOURCES = {}
CHECKS = []
ARTIST_CHECKS = []


def digest(path):
    return hashlib.sha256(Path(path).read_bytes()).hexdigest()


def source(rel):
    path = ROOT / rel
    SOURCES[rel] = digest(path)
    return json.loads(path.read_text(encoding='utf-8'))


def inventory():
    roots = ['ml', 'docs', 'app', 'config', 'routes', 'resources', 'database', 'tests', 'public/js', 'storage/app/risk-datasets']
    return {p.relative_to(ROOT).as_posix(): digest(p)
            for root in roots for p in (ROOT / root).rglob('*')
            if p.is_file() and not any(k in p.parts for k in ['.venv', '__pycache__', '.pytest_cache'])
            and not p.is_relative_to(Path(__file__).parent)}


def require(condition, message):
    if not condition:
        raise ValueError(message)
    CHECKS.append(message)


def verify_inventory(rel):
    data = source(rel)
    entries = data.get('artifact_sha256', data.get('files', {}))
    parent = (ROOT / rel).parent
    for name, expected in entries.items():
        require(digest(parent / name.replace('\\', '/')) == expected, f'Integrity: {rel} / {name}')
    return len(entries)


def extract():
    for rel in sorted((ROOT / 'docs/post-defense-revision-audit').glob('*.md')):
        SOURCES[rel.relative_to(ROOT).as_posix()] = digest(rel)
    inventories = {rel: verify_inventory(rel) for rel in [f'{EXPERIMENT}/integrity.json', f'{IMPORTANCE}/integrity.json']}
    manifest = source(f'{EXPERIMENT}/manifest.json')
    folds = source(f'{EXPERIMENT}/fold-summary.json')
    selection = source(f'{EXPERIMENT}/selected-configurations.json')
    source(f'{EXPERIMENT}/selection-policy.json')
    require(manifest['real_total_rows'] == manifest['real_unique_students'] == 108, '108 genuine cohort students')
    require(manifest['real_train_rows'] == 86 and manifest['real_test_rows'] == 22, '86 development / 22 historical holdout')
    require(manifest['random_seed'] == 42 and manifest['cv_folds'] == 10, 'Saved seed 42 and ten folds')
    require(selection['strategies']['smote']['parameters'] == {'C': 2.0, 'gamma': 'scale'}, 'Selected SMOTE C=2 / gamma=scale')
    require(selection['strategies']['class_weight']['parameters'] == {'C': 1.0, 'gamma': 'scale'}, 'Selected weighted C=1 / gamma=scale')
    require(all(f['train_validation_overlap'] == f['train_holdout_overlap'] == f['validation_holdout_overlap'] == 0 for f in folds), 'All saved group overlaps zero')
    require(sum(f['validation_rows'] for f in folds) == 86 and all(f['both_labels_in_validation'] for f in folds), '86 genuine validation assignments; both labels in each fold')
    models = {}
    for key, rel in MODEL_PATHS.items():
        data = source(rel)
        require(len(data['cv']) == 10, f'{key}: ten saved fold records')
        require(data['strategy'] == 'none' if key in BASELINES else True, f'{key}: baseline/strategy identity')
        for f, expected in zip(data['cv'], folds):
            require(f['fold'] == expected['fold'] and f['real_training_rows'] == expected['training_rows']
                    and f['real_validation_rows'] == expected['validation_rows'], f'{key}: saved partition counts fold {f["fold"]}')
            require(f['student_group_overlap'] == 0 and f['validation_synthetic_rows'] == 0, f'{key}: genuine non-overlapping validation fold {f["fold"]}')
        for metric in METRICS:
            values = [f['metrics'][metric] for f in data['cv']]
            require(all(v is not None and math.isfinite(v) for v in values), f'{key}: {metric} available in all folds')
            require(math.isclose(statistics.mean(values), data['cv_mean_metrics'][metric], abs_tol=1e-12), f'{key}: {metric} saved mean reconciles')
            require(math.isclose(statistics.pstdev(values), data['cv_std_metrics'][metric], abs_tol=1e-12), f'{key}: {metric} saved population SD reconciles')
        oof_path = rel.replace('.metrics.json', '.oof.csv')
        SOURCES[oof_path] = digest(ROOT / oof_path)
        with (ROOT / oof_path).open(newline='', encoding='utf-8') as stream:
            records = list(csv.DictReader(stream))
        require(len(records) == len({r['row_position'] for r in records}) == 86, f'{key}: one saved OOF record per development student')
        matrix = [[sum(int(r['y_true']) == a and int(r['y_pred']) == b for r in records) for b in [0, 1]] for a in [0, 1]]
        require(matrix == data['pooled_oof_metrics']['confusion_matrix'], f'{key}: OOF counts reconcile to saved pooled matrix')
        models[key] = {'source': rel, 'hyperparameters': data['hyperparameters'], 'strategy': data['strategy'],
                       'cv_mean_metrics': data['cv_mean_metrics'], 'cv_std_metrics': data['cv_std_metrics'],
                       'folds': [{'fold': f['fold'], 'metrics': {m: f['metrics'][m] for m in METRICS}} for f in data['cv']],
                       'pooled_oof_metrics': data['pooled_oof_metrics']}
    require(models['svm_random_over']['hyperparameters']['C'] == 1.0 and models['svm_random_over']['hyperparameters']['gamma'] == 'scale', 'Untuned ROS C=1 / gamma=scale')
    for key, c in [('svm_selected_smote', 2.0), ('svm_selected_weighted', 1.0)]:
        require(models[key]['hyperparameters']['kernel'] == 'rbf' and models[key]['hyperparameters']['C'] == c
                and models[key]['hyperparameters']['gamma'] == 'scale', key + ': RBF configuration')
    require(models['svm_selected_smote']['pooled_oof_metrics']['confusion_matrix'] == [[32, 22], [11, 21]], 'Selected SMOTE saved OOF matrix identity')
    config = source(f'{IMPORTANCE}/configuration.json')
    quality = source(f'{IMPORTANCE}/quality-validation.json')
    require(quality['baseline_reconstruction_discrepancies'] == 0 and quality['status'] == 'passed', 'Prior permutation reconstruction passed')
    require(config['repeats_per_feature_fold'] == 100 and config['folds'] == 10, 'Saved permutation design: 100 repeats and ten folds')
    require(config['candidates']['svm_selected_smote']['hyperparameters'] == models['svm_selected_smote']['hyperparameters'], 'Importance uses exact selected ten-fold SMOTE SVM')
    importance_all = source(f'{IMPORTANCE}/importance-summary.json')
    importance = [r for r in importance_all if r['candidate'] == 'svm_selected_smote' and r['metric'] in ['balanced_accuracy', 'recall_sensitivity']]
    require(len(importance) == 20 and all(r['usable_folds'] == 10 for r in importance), 'Twenty importance rows: ten features and two metrics')
    require({r['feature'] for r in importance} == set(manifest['predictors']) and len(manifest['predictors']) == 10, 'Exact ten retained predictors in importance')
    return {'cohort': {'total_genuine_students': 108, 'development_students': 86, 'historical_holdout_students': 22,
                       'development_at_risk': 32, 'development_not_at_risk': 54, 'classes': 2, 'feature_cutoff': manifest['feature_cutoffs'][0],
                       'timezone': 'Asia/Manila', 'seed': 42},
            'fold_summary': folds, 'models': models, 'importance': importance,
            'importance_order': [r['feature'] for r in sorted(importance, key=lambda r: r['mean_importance'], reverse=True) if r['metric'] == 'balanced_accuracy'],
            'verified_integrity_inventories': inventories}


def write_json(path, value):
    with path.open('x', encoding='utf-8', newline='\n') as stream:
        json.dump(value, stream, indent=2, allow_nan=False)
        stream.write('\n')


def render(data, out):
    import matplotlib
    matplotlib.use('Agg')
    import matplotlib.pyplot as plt
    from matplotlib.lines import Line2D
    from matplotlib.ticker import PercentFormatter
    import numpy as np
    plt.rcParams.update({'font.family': 'DejaVu Sans', 'font.size': 10, 'axes.titlesize': 12,
                         'axes.labelsize': 10, 'axes.spines.top': False, 'axes.spines.right': False,
                         'axes.edgecolor': '#AAB3BC', 'axes.labelcolor': '#243345', 'text.color': '#243345',
                         'xtick.color': '#445366', 'ytick.color': '#243345', 'svg.fonttype': 'none',
                         'svg.hashsalt': 'lmms-post-defense-v1', 'savefig.facecolor': 'white'})
    output_records = []

    def finish(fig, stem, size, extra):
        fig.set_size_inches(*size)
        fig.canvas.draw()
        renderer = fig.canvas.get_renderer()
        outside = []
        for artist in fig.findobj():
            if isinstance(artist, matplotlib.text.Text) and artist.get_visible() and artist.get_text().strip():
                bbox = artist.get_window_extent(renderer)
                if bbox.x0 < -2 or bbox.y0 < -2 or bbox.x1 > fig.bbox.width + 2 or bbox.y1 > fig.bbox.height + 2:
                    outside.append(artist.get_text())
        require(not outside, f'{stem}: all visible text inside figure canvas: {outside}')
        fig.savefig(out / (stem + '.png'), dpi=300, metadata={'Software': 'LMMS saved-result visualization; Matplotlib ' + matplotlib.__version__})
        fig.savefig(out / (stem + '.svg'), metadata={'Date': None, 'Creator': 'LMMS saved-result visualization', 'Title': TITLES[stem]})
        output_records.append({'stem': stem, 'title': TITLES[stem], 'dpi': 300, 'inches': size,
                               'png_dimensions': [round(size[0] * 300), round(size[1] * 300)], **extra})
        plt.close(fig)

    def title(fig, main, subtitle, foot):
        fig.suptitle(main, x=.02, y=.98, ha='left', fontsize=14, fontweight='bold')
        fig.text(.02, .905, subtitle, ha='left', va='top', fontsize=10)
        fig.text(.02, .035, foot, fontsize=9, ha='left', va='bottom', color='#445366')

    def comparison(keys, names, stem, heading, subtitle, colors, height):
        fig, axes = plt.subplots(1, 3, sharey=True, figsize=(13.8, height))
        fig.subplots_adjust(left=.25, right=.965, top=.76, bottom=.18, wspace=.17)
        for ax, metric, label in zip(axes, METRICS, ['Recall / sensitivity', 'Balanced accuracy', 'F1-score']):
            values = [data['models'][k]['cv_mean_metrics'][metric] for k in keys]
            bars = ax.barh(range(len(keys)), values, color=colors, height=.57, edgecolor='white')
            require([b.get_width() for b in bars] == values, f'{stem}: actual {metric} bar widths equal saved values')
            ARTIST_CHECKS.append({'figure': stem, 'kind': 'bar_widths', 'metric': metric, 'candidates': keys, 'values': values})
            ax.set_xlim(0, 1)
            ax.set_ylim(len(keys) - .45, -.65)
            ax.set_xticks([0, .25, .5, .75, 1])
            ax.set_title(label, loc='left', fontweight='bold', pad=12)
            ax.set_axisbelow(True)
            ax.grid(axis='x', color='#E4E8EC')
            ax.set_yticks(range(len(keys)), labels=names)
            ax.tick_params(axis='y', length=0, pad=10)
            if metric != 'f1':
                ax.xaxis.set_major_formatter(PercentFormatter(1, decimals=0))
            for bar, v in zip(bars, values):
                ax.text(v + .018, bar.get_y() + bar.get_height()/2,
                        f'{v:.3f}' if metric == 'f1' else f'{100*v:.2f}%', va='center', fontsize=10, fontweight='bold')
        title(fig, heading, subtitle, '86 genuine development students | 10 saved student-grouped folds | Mean fold metrics; no holdout values plotted')
        finish(fig, stem, (13.8, height), {'plotted_source_fields': ['cv_mean_metrics.' + m for m in METRICS]})

    comparison(BASELINES, BASE_NAMES, 'figure-4-1-baseline-performance',
               'Six baseline classifiers: ten-fold development performance',
               'Original fixed configurations; no resampling or class weighting. KNN is highlighted for its baseline-only recall / BA / F1 lead.',
               [BLUE] * 5 + [TEAL], 6.5)
    comparison(SVM_IDS, SVM_NAMES, 'figure-4-2-svm-strategies',
               'Leading SVM configurations: ten-fold development performance',
               'ROS is untuned; SMOTE and balanced weighting are bounded-search selections. All use RBF kernels.',
               [ORANGE, PURPLE, BLUE], 5.8)

    stem = 'figure-4-3-smote-pooled-oof-confusion'
    matrix = data['models']['svm_selected_smote']['pooled_oof_metrics']['confusion_matrix']
    fig, ax = plt.subplots(figsize=(8.2, 7.2))
    fig.subplots_adjust(left=.23, right=.91, top=.77, bottom=.22)
    mesh = ax.pcolormesh(np.arange(3), np.arange(3), matrix, cmap='Blues', vmin=0, vmax=40,
                         shading='flat', rasterized=False)
    ax.set_aspect('equal')
    ax.set_ylim(2, 0)
    require(mesh.get_array().tolist() == matrix, stem + ': actual vector heatmap array equals saved matrix')
    ARTIST_CHECKS.append({'figure': stem, 'kind': 'heatmap_array', 'values': matrix})
    ax.set_xticks([.5, 1.5], ['Not At-Risk', 'At-Risk'])
    ax.set_yticks([.5, 1.5], ['Not At-Risk\n(n=54)', 'At-Risk\n(n=32)'])
    ax.set_xlabel('Predicted classification', labelpad=12)
    ax.set_ylabel('Actual research-defined label', labelpad=15)
    ax.tick_params(length=0)
    for i in range(2):
        for j in range(2):
            ax.text(j + .5, i + .5, f'{matrix[i][j]}\n{[["True negative", "False positive"], ["False negative", "True positive"]][i][j]}',
                    ha='center', va='center', fontsize=14, color='white' if matrix[i][j] >= 22 else '#173650', linespacing=1.7)
    fig.suptitle('Selected SVM + SMOTE\nPooled out-of-fold confusion matrix', x=.02, y=.97, ha='left', fontsize=16, fontweight='bold')
    fig.text(.02, .855, 'RBF C=2, gamma=scale | 86 genuine development students\nOne held-out validation prediction per student; At-Risk is positive.', fontsize=10, va='top')
    fig.text(.02, .035, 'Saved counts: [[TN, FP], [FN, TP]] = [[32, 22], [11, 21]].\nPooled OOF counts are not equal-fold mean metrics or a fresh independent test.', fontsize=10, va='bottom')
    finish(fig, stem, (8.2, 7.2), {'plotted_source_fields': ['pooled_oof_metrics.confusion_matrix']})

    stem = 'figure-4-4-fold-variability'
    keys = BASELINES + SVM_IDS
    labels = BASE_NAMES + ['Untuned SVM + ROS', 'Selected SVM + SMOTE', 'Selected weighted SVM']
    colors = [BLUE] * 5 + [TEAL, ORANGE, PURPLE, BLUE]
    fig, axes = plt.subplots(1, 3, sharey=True, figsize=(14.2, 8.5))
    fig.subplots_adjust(left=.235, right=.97, top=.80, bottom=.18, wspace=.15)
    for ax, metric, name in zip(axes, METRICS, ['Recall / sensitivity', 'Balanced accuracy', 'F1-score']):
        for row, (key, color) in enumerate(zip(keys, colors)):
            values = [f['metrics'][metric] for f in data['models'][key]['folds']]
            # Fixed vertical separation makes coincident folds visible; x values remain exact.
            jitter = np.linspace(-.18, .18, 10)
            points = ax.scatter(values, row + jitter, s=23, color=color, alpha=.8, linewidths=.4, edgecolors='white')
            require(points.get_offsets()[:, 0].tolist() == values, f'{stem}: {key} {metric} point x-coordinates equal saved folds')
            mean = data['models'][key]['cv_mean_metrics'][metric]
            mean_point = ax.scatter([mean], [row], marker='D', s=48, color='#1E2C3D', edgecolors='white', linewidths=.7, zorder=5)
            require(mean_point.get_offsets()[0, 0] == mean, f'{stem}: {key} {metric} mean marker equals source')
            ARTIST_CHECKS.append({'figure': stem, 'kind': 'fold_points_and_mean', 'candidate': key,
                                  'metric': metric, 'values': values, 'mean': mean})
        ax.axhline(5.5, linestyle='--', color='#9AA5B0', linewidth=.8)
        ax.set_xlim(-.04, 1.04)
        ax.set_ylim(8.65, -.65)
        ax.set_xticks([0, .25, .5, .75, 1])
        ax.set_yticks(range(9), labels)
        ax.tick_params(axis='y', length=0, pad=10)
        ax.set_title(name, loc='left', fontweight='bold', pad=12)
        ax.grid(axis='x', color='#E4E8EC')
        ax.set_axisbelow(True)
        if metric != 'f1':
            ax.xaxis.set_major_formatter(PercentFormatter(1, decimals=0))
    title(fig, 'Performance variability across genuine validation folds',
          'Dots = saved fold scores; diamonds = saved equal-fold means. Baselines are above the dashed divider.',
          '86 genuine development students | 8–9 validation students / fold; At-Risk n=1–6 / fold\nVertical offsets separate coincident scores only. No confidence intervals or synthetic validation records.')
    fig.legend(handles=[Line2D([], [], marker='o', linestyle='', color=BLUE, label='One genuine validation-fold score'),
                        Line2D([], [], marker='D', linestyle='', color='#1E2C3D', label='Saved ten-fold mean')],
               loc='lower center', bbox_to_anchor=(.62, .085), frameon=False, ncol=2, fontsize=10)
    finish(fig, stem, (14.2, 8.5), {'plotted_source_fields': ['cv[].metrics.' + m for m in METRICS] + ['cv_mean_metrics']})

    stem = 'figure-4-5-smote-permutation-importance'
    order = data['importance_order']
    fig, axes = plt.subplots(1, 2, sharey=True, figsize=(14.2, 8.3))
    fig.subplots_adjust(left=.25, right=.965, top=.79, bottom=.20, wspace=.18)
    for ax, metric, label, color in zip(axes, ['recall_sensitivity', 'balanced_accuracy'],
                                       ['Recall decrease (percentage points)', 'Balanced-accuracy decrease (percentage points)'], [PURPLE, TEAL]):
        rows = [next(r for r in data['importance'] if r['feature'] == feature and r['metric'] == metric) for feature in order]
        means = [100 * r['mean_importance'] for r in rows]
        sd = [100 * r['fold_population_sd'] for r in rows]
        artists = ax.errorbar(means, range(10), xerr=sd, fmt='o', color=color, ecolor=color, capsize=4, markersize=6, elinewidth=1.4)
        require(list(artists.lines[0].get_xdata()) == means, stem + ': ' + metric + ' point coordinates equal source mean × 100')
        segments = artists.lines[2][0].get_segments()
        require(all(math.isclose(seg[0][0], mean - spread, abs_tol=1e-12) and math.isclose(seg[1][0], mean + spread, abs_tol=1e-12)
                    for seg, mean, spread in zip(segments, means, sd)), stem + ': ' + metric + ' whiskers equal saved fold SD × 100')
        ARTIST_CHECKS.append({'figure': stem, 'kind': 'importance_points_and_sd', 'metric': metric,
                              'features': order, 'values_pp': means, 'fold_population_sd_pp': sd})
        ax.axvline(0, color='#5D6774', linewidth=1, linestyle='--')
        ax.set_yticks(range(10), order)
        ax.set_ylim(9.7, -.7)
        ax.tick_params(axis='y', length=0, pad=10)
        ax.set_xlabel(label, labelpad=12)
        ax.set_title('Mean drop ± fold population SD', loc='left', fontsize=11, fontweight='bold', pad=12)
        ax.set_axisbelow(True)
        ax.grid(axis='x', color='#E4E8EC')
    title(fig, 'Ten-predictor permutation sensitivity: selected SVM + SMOTE',
          'RBF C=2, gamma=scale | 100 recorded shuffles / feature / fold | Ordered by mean balanced-accuracy decrease',
          '86 genuine development students; held-out validation scores only. Whiskers: ±1 population SD of ten fold-mean drops.\nSigned drops are model sensitivities, not percentages of risk explained. Negative values are retained; SD is not a CI.')
    finish(fig, stem, (14.2, 8.3), {'plotted_source_fields': ['mean_importance', 'fold_population_sd'],
                                 'candidate_filter': 'svm_selected_smote', 'display_units': 'percentage points (raw drops × 100)'})
    return output_records


def documents(data, out):
    common = ('All figures use the same saved ten-fold genuine OOP development experiment: 86 students (32 At-Risk / 54 Not At-Risk) '
              'from a 108-person two-class cohort. The 22-person historical holdout is not plotted or rescored. Seed 42; ten frozen numeric predictors; '
              'predictor cutoff 2026-10-15 17:59:59 Asia/Manila. Each validation fold has 8–9 genuine students; fits have 77–78. '
              'Preprocessing and imbalance treatment were fitted within training folds only. No synthetic FPROG data or synthetic validation data were used. '
              '36 of 37 source-cohort At-Risk labels represent verified later nonparticipation and one represents below-70 performance. '
              'These findings do not validate institutional failing-grade prediction or external deployment.')
    captions = [('# Figure captions and Chapter 4 interpretations\n\nDate: 2026-11-17 (UTC+08). Proposed Figure 4.1–4.5 numbers should be reconciled with the actual manuscript.\n\n' + common)]
    captions.extend([
        '## ' + TITLES['figure-4-1-baseline-performance'] + '\n\n**Caption.** Saved equal-fold mean recall, balanced accuracy and F1 for six untreated baseline pipelines. '
        'No resampling or class weighting. KNN (k=5/uniform/p=2) is highlighted for the baseline-only comparison; all bars use a full 0–1 axis, '
        'with recall/BA displayed as percentages and F1 as a 0–1 score. Dispersion is shown separately in Figure 4.4. '
        'Source: baseline/*.metrics.json, cv_mean_metrics.\n\n**Answer to sub-problem.** KNN had the highest baseline mean recall (58.17%), '
        'balanced accuracy (65.30%) and F1 (0.447). This is a scope-specific preference among the six fixed untreated configurations. '
        'Logistic Regression had higher mean accuracy/specificity, Random Forest higher mean precision and baseline SVM higher AUC. '
        'The figure does not establish statistical superiority or universal optimality.',
        '## ' + TITLES['figure-4-2-svm-strategies'] + '\n\n**Caption.** Untuned ROS SVM (C=1/scale), selected experimental SMOTE SVM (C=2/scale) and '
        'selected balanced-weight SVM (C=1/scale), all RBF. The latter two are saved bounded-search selections; this is not a controlled change of the sampler alone. '
        'Means use the same ten development folds. Sources: imbalance/svm__random_over.metrics.json and svm-tuning/{smote,class_weight}.metrics.json.\n\n'
        '**Answer to sub-problem.** ROS had the largest mean recall (75.50%) and F1 (0.503); SMOTE had recall 74.67%, F1 0.492 and the largest BA of these three (66.82%). '
        'SMOTE had better mean specificity (58.96% versus ROS 54.96%) and fewer pooled false positives (22 versus 24), with 11 false negatives for both. '
        'SMOTE also had lower mean precision and greater recall variability than ROS. Weighted SVM, the main non-resampling comparator, had recall 72.17%, '
        'F1 0.470 and BA 64.57%. Strict recall-first favors ROS; the balanced-trade-off SMOTE preference remains conditional on adviser acceptance. '
        'Saved SMOTE methodology approval is pending, and no candidate is newly finalized here.',
        '## ' + TITLES['figure-4-3-smote-pooled-oof-confusion'] + '\n\n**Caption.** Saved genuine OOF classifications for selected RBF SMOTE SVM C=2/scale. '
        'Actual rows, predicted columns; order Not At-Risk then At-Risk; matrix [[TN,FP],[FN,TP]]=[[32,22],[11,21]], n=86. '
        'Source: svm-tuning/smote.metrics.json, pooled_oof_metrics.confusion_matrix; counts reconcile with smote.oof.csv.\n\n'
        '**Answer to sub-problem.** The saved OOF classifications correctly identified 32 Not At-Risk and 21 At-Risk students, '
        'with 22 false positives and 11 false negatives. Saved pooled recall is 65.625% and pooled balanced accuracy 62.4421%; '
        'these differ from equal-fold means (74.6667% and 66.8155%) because pooling weights individual observations differently. '
        'Do not attach the mean-fold metrics to the matrix as though calculated from its counts. Pooled AUC stays NULL in the saved source. '
        'This matrix is development OOF evidence, not the previously inspected holdout or a fresh external test.',
        '## ' + TITLES['figure-4-4-fold-variability'] + '\n\n**Caption.** Each dot is one of ten saved genuine validation-fold metric values; diamonds are '
        'saved equal-fold means. The six baselines appear above the divider and the three expanded SVM configurations below. '
        'Vertical offsets only separate overlapping dots; metric coordinates are unchanged. Sources: the nine metric JSONs, cv[].metrics and cv_mean_metrics. '
        'Validation At-Risk counts for folds 1–10: 3,4,1,2,4,5,6,1,1,5.\n\n'
        '**Answer to sub-problem.** Small folds produce marked variability. Selected SMOTE recall ranges from 0% to 100%, with population fold SD 36.64 percentage points; '
        'ROS recall SD is 29.85 points and weighted SVM 35.67 points. KNN recall SD is 38.17 points. Three folds contain only one At-Risk student. '
        'The mean ROS–SMOTE recall gap is 0.83 points, arising from two folds; eight fold recalls tie. These descriptive differences are not significance findings. '
        'Training sets overlap; folds are not independent replications, and SD is not a confidence interval.',
        '## ' + TITLES['figure-4-5-smote-permutation-importance'] + '\n\n**Caption.** All ten retained predictors for svm_selected_smote only '
        '(RBF C=2/scale, training-only SMOTE k=5). Signed importance is unpermuted minus permuted genuine-validation score. '
        'Each of 100 saved repeat drops is averaged within its fold, then ten fold means are averaged equally. Points are mean drops and whiskers ±1 population SD '
        'across those fold means, in percentage points. The ordering uses descending unrounded BA drop. Source: '
        'ml/reports/oop-sop2-permutation-importance-v1/importance-summary.json; fields mean_importance and fold_population_sd.\n\n'
        '**Answer to sub-problem.** late_submission_count and quiz_attempt_count have the largest mean BA drops (10.12 and 6.87 points) '
        'and recall drops (14.68 and 7.91 points) for this model. The remaining contributions are smaller and often variable or negative. '
        'Negative values remain visible and do not imply protective effects. Correlations, sparse measurements and tiny validation folds limit marginal rankings. '
        'These are model- and metric-specific sensitivities, not causal effects, RBF coefficients or percentages of academic risk explained.',
        '## Shared interpretation limits\n\nThe original held-out 22-person set was inspected in previous studies; it is not new independent confirmation. '
        'No historical holdout figure is included in this package. Same-fold tuning and selection are not nested CV. Two classes, differing opportunities/interventions, '
        'missing task/reading evidence and the nonparticipation-heavy endpoint constrain generalization. The deployment-reference five-fold model is C=1/gamma=auto, '
        'not the ten-fold C=2/scale research candidate shown here. This figure package changes neither the selection policy nor deployment. '
        'No new feature importance, predictions, inferential tests or model scores were computed; only existing saved results were plotted and reconciled.'
    ])
    (out / 'figure-captions-and-interpretations.md').write_text('\n\n'.join(captions) + '\n', encoding='utf-8')
    lines = ['# Source traceability\n', 'All source paths are repository-relative. Full-precision plotted inputs are in `plot-values.json`; every source SHA-256 is in `source-hashes.json`.\n',
             '| Figure | Source field | Transformation |', '|---|---|---|',
             '| 4.1 | Six baseline metric JSONs: cv_mean_metrics.{recall_sensitivity,balanced_accuracy,f1} | Coordinates stay 0–1; percentage tick labels for recall/BA only |',
             '| 4.2 | ROS imbalance metric JSON and selected SMOTE/weighted tuning metric JSONs: same fields | Same display transformation; fixed recorded parameters labeled |',
             '| 4.3 | svm-tuning/smote.metrics.json:pooled_oof_metrics.confusion_matrix | Saved integer matrix; no normalization or predictions recomputed |',
             '| 4.4 | Nine metric JSONs: cv[].metrics and cv_mean_metrics | Fixed vertical offsets for legibility; metric coordinates unchanged |',
             '| 4.5 | importance-summary.json filtered to candidate=svm_selected_smote and recall_sensitivity/balanced_accuracy | mean_importance and fold_population_sd ×100; sort by saved unrounded BA drop |',
             '\n## Exact model-source mapping\n']
    lines.extend(f'- `{key}` → `{rel}`' for key, rel in MODEL_PATHS.items())
    lines.extend(['\n## Source rules and denominators\n', common,
                  '\nThe supplied reports under `docs/post-defense-revision-audit/` were read as constraints and checked against primary metric files. '
                  'The ten-fold root integrity inventory (135 artifacts) and SOP 2 integrity inventory (15 artifacts) passed before plotting. '
                  'Saved means and population SDs reconcile with saved fold metrics; OOF classification counts reconcile with saved matrices. '
                  'No script imports or executes the saved training/inference implementation, and no joblib is loaded. '
                  'No grouping identifiers or student-level OOF rows are copied into this public figure package.\n',
                  '## Complete signed importance values\n',
                  '| Feature | Recall mean drop (pp) | Recall fold SD (pp) | BA mean drop (pp) | BA fold SD (pp) |', '|---|---:|---:|---:|---:|'])
    for feature in data['importance_order']:
        records = {r['metric']: r for r in data['importance'] if r['feature'] == feature}
        a, b = records['recall_sensitivity'], records['balanced_accuracy']
        lines.append(f'| {feature} | {100*a["mean_importance"]:.2f} | {100*a["fold_population_sd"]:.2f} | {100*b["mean_importance"]:.2f} | {100*b["fold_population_sd"]:.2f} |')
    (out / 'source-traceability.md').write_text('\n'.join(lines) + '\n', encoding='utf-8')
    (out / 'README.md').write_text(
        '# Post-defense ML visualizations v1\n\nFive publication figures, each as a 300-dpi PNG and editable vector SVG. '
        'These are visualizations of saved research evidence, not new ML experiments.\n\n' + common +
        '\n\nRead `figure-captions-and-interpretations.md` for exact manuscript titles, captions and short Answer-to-sub-problem paragraphs. '
        '`source-traceability.md`, `plot-values.json` and `source-hashes.json` identify every plotted value. '
        '`verification-report.md`, `verification.json` and `artist-verification.json` document reconciliation. '
        'No historical holdout figure is included.\n\n## Reproduction\n\nUse a separate plotting interpreter/environment, not the frozen ML inference environment. '
        'The versions actually used are recorded in `rendering-environment.json`; install them in an isolated target/environment if needed. '
        'Do not install into ml/.venv. Set MPLCONFIGDIR to a writable temporary cache. From the repository root, using that plotting interpreter:\n\n'
        '```powershell\n<plot-python> -B ml/reports/post-defense-ml-visualizations-v1/build_visualizations.py --output <NEW-EMPTY-OUTPUT-DIRECTORY>\n'
        '<plot-python> -B ml/reports/post-defense-ml-visualizations-v1/verify_visualizations.py --directory <NEW-OUTPUT-DIRECTORY>\n```\n\n'
        'Existing generated packages are never overwritten by the builder. Reproduction reads only frozen saved inputs; '
        'it does not call Laravel, sklearn, joblib, fitting, inference, permutation scoring or a database. '
        'PNG/SVG geometry is deterministic for the recorded renderer/fonts; byte-identical rendering across different library/font versions is not promised. '
        'Before/after preservation covers the original research and application files.\n', encoding='utf-8')


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--output', type=Path, default=Path(__file__).parent)
    args = parser.parse_args()
    out = args.output.resolve()
    out.mkdir(parents=True, exist_ok=True)
    if any((out / name).exists() for name in ['plot-values.json', 'verification.json', 'README.md']) or list(out.glob('figure-*.png')):
        raise SystemExit('Existing output package detected; use a NEW directory. No overwrite permitted.')
    before = inventory()
    data = extract()
    figures = render(data, out)
    write_json(out / 'plot-values.json', data)
    write_json(out / 'artist-verification.json', ARTIST_CHECKS)
    documents(data, out)
    write_json(out / 'source-hashes.json', SOURCES)
    packages = ['matplotlib', 'numpy', 'pillow', 'contourpy', 'cycler', 'fonttools', 'kiwisolver', 'packaging', 'pyparsing', 'python-dateutil', 'tzdata']
    write_json(out / 'rendering-environment.json', {'python': sys.version.split()[0], 'packages': {p: importlib.metadata.version(p) for p in packages},
               'backend': 'Agg', 'font': 'DejaVu Sans', 'dpi': 300, 'svg_fonttype': 'none',
               'separate_plotting_dependencies': True, 'training_environment_modified': False})
    (out / 'rendering-requirements.txt').write_text(''.join(f'{p}=={importlib.metadata.version(p)}\n' for p in packages), encoding='utf-8')
    changed = [p for p, sha in before.items() if not (ROOT / p).is_file() or digest(ROOT / p) != sha]
    require(not changed, 'Protected pre-existing files unchanged')
    write_json(out / 'verification.json', {'status': 'passed', 'figures': figures, 'source_files_hashed': len(SOURCES),
               'checks': CHECKS, 'artist_checks': len(ARTIST_CHECKS), 'protected_preexisting_files_checked': len(before),
               'protected_files_changed': changed, 'new_model_fits': 0, 'new_predictions': 0, 'new_resampling': 0,
               'new_permutation_runs': 0, 'database_access': False, 'holdout_values_plotted': False,
               'missing_values_imputed_for_figures': False, 'historical_artifacts_modified': False})
    (out / 'verification-report.md').write_text(
        '# Verification report\n\nStatus: **PASSED numerical and source-integrity checks.**\n\n'
        f'- {len(figures)} figures, each 300-dpi PNG and vector SVG.\n'
        f'- {len(SOURCES)} source files hash-bound; original ten-fold and SOP 2 integrity inventories passed.\n'
        '- Nine candidate metric records reconcile to ten saved folds each; all 27 displayed mean/SD pairs reconcile within 1e-12.\n'
        '- All nine OOF files have 86 unique saved row positions; their classification counts reconcile to the saved pooled matrices.\n'
        '- Exact selected parameters and the 86/22 population, seed 42, ten predictors and genuine group-separated fold counts verified.\n'
        '- All bar widths, 270 fold-point coordinates, mean markers, confusion-image cells, 20 importance means and their 20 SD whiskers are checked against saved sources in artist-verification.json.\n'
        '- Full precision retained in plot-values.json; rounding applies only to displayed labels. No missing score is replaced with zero. Negative importance remains signed.\n'
        '- Visible text bounds were checked against every figure canvas. Independent image/SVG checks and visual inspection are recorded separately after generation.\n'
        f'- {len(before):,} pre-existing research/application files verified unchanged; no fitting, prediction, new resampling, new permutation scoring, database access or deployment change.\n\n'
        '## Limitations\n\nNo fresh independent test, significance test, causal interpretation or final-methodology approval is introduced. '
        'The historical holdout remains previously inspected and is not plotted here. Overlapping training folds, small minority validation counts, '
        'same-fold configuration selection and the largely nonparticipation-based endpoint remain limitations. '
        'The deployment-reference five-fold C=1/auto joblib and all historical packages are untouched.\n', encoding='utf-8')
    manifest = {p.name: digest(p) for p in out.iterdir() if p.is_file() and p.name not in ['checksums.sha256']}
    (out / 'checksums.sha256').write_text(''.join(f'{sha}  {name}\n' for name, sha in sorted(manifest.items())), encoding='utf-8')
    print(json.dumps({'status': 'generated', 'figures': len(figures), 'source_files': len(SOURCES), 'protected_files': len(before), 'directory': out.name}))


if __name__ == '__main__':
    main()
