"""Independent file-only reconciliation; never imports training/inference code."""
import argparse
import hashlib
import json
import math
from pathlib import Path
import xml.etree.ElementTree as ET

ROOT = Path(__file__).resolve().parents[3]
METRICS = ['recall_sensitivity', 'balanced_accuracy', 'f1']


def sha(path):
    return hashlib.sha256(path.read_bytes()).hexdigest()


def verify(directory):
    from PIL import Image
    report = json.loads((directory / 'verification.json').read_text())
    plotted = json.loads((directory / 'plot-values.json').read_text())
    sources = json.loads((directory / 'source-hashes.json').read_text())
    assert all(sha(ROOT / rel) == expected for rel, expected in sources.items())
    models = plotted['models']
    for key, copied in models.items():
        original = json.loads((ROOT / copied['source']).read_text())
        for field in ['hyperparameters', 'strategy', 'cv_mean_metrics', 'cv_std_metrics', 'pooled_oof_metrics']:
            assert copied[field] == original[field], (key, field)
        assert copied['folds'] == [{'fold': r['fold'], 'metrics': {m: r['metrics'][m] for m in METRICS}} for r in original['cv']]
    original_importance = json.loads((ROOT / 'ml/reports/oop-sop2-permutation-importance-v1/importance-summary.json').read_text())
    assert plotted['importance'] == [r for r in original_importance if r['candidate'] == 'svm_selected_smote' and r['metric'] in ['recall_sensitivity', 'balanced_accuracy']]
    assert len(plotted['importance_order']) == len(set(plotted['importance_order'])) == 10
    ba = {r['feature']: r['mean_importance'] for r in plotted['importance'] if r['metric'] == 'balanced_accuracy'}
    assert plotted['importance_order'] == sorted(ba, key=ba.get, reverse=True)
    artists = json.loads((directory / 'artist-verification.json').read_text())
    for artist in artists:
        kind = artist['kind']
        if kind == 'bar_widths':
            assert artist['values'] == [models[k]['cv_mean_metrics'][artist['metric']] for k in artist['candidates']]
        elif kind == 'heatmap_array':
            assert artist['values'] == models['svm_selected_smote']['pooled_oof_metrics']['confusion_matrix'] == [[32, 22], [11, 21]]
        elif kind == 'fold_points_and_mean':
            assert artist['values'] == [r['metrics'][artist['metric']] for r in models[artist['candidate']]['folds']]
            assert artist['mean'] == models[artist['candidate']]['cv_mean_metrics'][artist['metric']]
        elif kind == 'importance_points_and_sd':
            records = [next(r for r in plotted['importance'] if r['feature'] == f and r['metric'] == artist['metric']) for f in artist['features']]
            assert artist['values_pp'] == [r['mean_importance'] * 100 for r in records]
            assert artist['fold_population_sd_pp'] == [r['fold_population_sd'] * 100 for r in records]
        else:
            raise AssertionError('Unknown artist record')
    images = []
    svg_texts = {}
    for figure in report['figures']:
        stem = figure['stem']
        with Image.open(directory / (stem + '.png')) as im:
            assert list(im.size) == figure['png_dimensions'], (stem, im.size)
            assert all(abs(v - 300) < .1 for v in im.info['dpi'])
            im.verify()
        svg = ET.parse(directory / (stem + '.svg')).getroot()
        assert not svg.findall('.//{http://www.w3.org/2000/svg}script')
        assert not svg.findall('.//{http://www.w3.org/2000/svg}image'), 'SVG must remain vector-only'
        text = [e.text for e in svg.iter('{http://www.w3.org/2000/svg}text') if e.text]
        assert text
        svg_texts[stem] = text
        images.append({'stem': stem, 'pixels': figure['png_dimensions'], 'dpi': 300, 'svg_vector_only': True})
    importance_text = '\n'.join(svg_texts['figure-4-5-smote-permutation-importance'])
    assert all(feature in importance_text for feature in plotted['importance_order'])
    assert len(list(directory.glob('figure-*.png'))) == len(list(directory.glob('figure-*.svg'))) == 5
    for line in (directory / 'checksums.sha256').read_text().splitlines():
        expected, name = line.split(maxsplit=1)
        assert sha(directory / name.strip()) == expected, name
    # Plot labels must independently match saved rounded means, not transcribed constants.
    for stem, keys in [('figure-4-1-baseline-performance', list(models)[:6]),
                       ('figure-4-2-svm-strategies', ['svm_random_over', 'svm_selected_smote', 'svm_selected_weighted'])]:
        text = svg_texts[stem]
        for key in keys:
            for metric in METRICS:
                value = models[key]['cv_mean_metrics'][metric]
                label = f'{value:.3f}' if metric == 'f1' else f'{value * 100:.2f}%'
                assert label in text, (stem, key, metric, label)
    return {'status': 'passed', 'source_hashes_checked': len(sources), 'candidate_records_checked': len(models),
            'fold_metric_coordinates_checked': 270, 'bar_mean_coordinates_checked': 27,
            'importance_mean_sd_pairs_checked': 20, 'matrix_cells_checked': 4,
            'svg_numeric_mean_labels_checked': 27, 'figures': images,
            'new_model_fits': 0, 'new_predictions': 0, 'database_access': False}


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--directory', type=Path, default=Path(__file__).parent)
    args = parser.parse_args()
    print(json.dumps(verify(args.directory.resolve()), indent=2))
