<?php

namespace App\Services;

use Illuminate\Support\Facades\File;

class FrozenResearchAnalyticsService
{
    public const MANIFEST_SHA = '1c883807c17ec52b104d191c3e9b1347227a67980c14e2426932a06b0aa17ff7';

    // Presentation of recorded results only: no fitting, prediction or metric aggregation.
    public function report(): array
    {
        $folder = base_path('ml/results/oop-temporal-final-candidate-v1');
        $manifest = $this->verifiedJson($folder.'/manifest.json', self::MANIFEST_SHA);
        $sourceHashes = [];
        foreach ($manifest['source_sha256'] as $path => $hash) {
            $sourceHashes[str_replace('\\', '/', $path)] = $hash;
        }
        $final = fn (string $name) => $this->verifiedJson($folder.'/'.$name, $manifest['artifact_sha256'][$name] ?? null);
        $source = fn (string $path) => $this->verifiedJson(base_path($path), $sourceHashes[$path] ?? null);
        $reports = [];
        foreach (['baseline' => 'oop-temporal-baseline-v1', 'imbalance' => 'oop-temporal-imbalance-v1'] as $key => $version) {
            $reports[$key] = $source('ml/results/'.$version.'/manifest.json');
        }
        $tuningFolder = 'ml/results/oop-temporal-svm-tuning-v1/';
        $search = $source($tuningFolder.'cv-search-results.json');
        $counts = [];
        foreach (['at_risk', 'not_at_risk'] as $label) {
            $counts[$label] = $manifest['train']['target_counts'][$label] + $manifest['holdout']['target_counts'][$label];
        }

        return [
            'cohort' => ['rows' => $manifest['train']['rows'] + $manifest['holdout']['rows'], ...$counts,
                'train' => $manifest['train']['rows'], 'test' => $manifest['holdout']['rows']],
            'predictors' => $manifest['predictors'],
            'features' => $final('feature-list.json'),
            'final' => $final('metrics.json'),
            'confusion_matrix' => $final('confusion-matrix.json'),
            'comparator' => $final('comparator-metrics.json'),
            'baseline' => array_map(fn ($row) => $row['holdout_metrics'], $reports['baseline']['algorithms']),
            'baseline_cv' => array_map(fn ($row) => $row['cv_mean_metrics'], $reports['baseline']['algorithms']),
            'baseline_sd' => array_map(fn ($row) => $row['cv_std_metrics'], $reports['baseline']['algorithms']),
            'imbalance' => array_values(array_map(fn ($row) => ['strategy' => $row['strategy'],
                'holdout' => $row['holdout_metrics'], 'cv' => $row['cv_mean_metrics'], 'cv_sd' => $row['cv_std_metrics']],
                array_filter($reports['imbalance']['algorithms'], fn ($row) => $row['algorithm'] === 'svm'))),
            'imbalance_all' => $reports['imbalance']['algorithms'],
            'unsupported_combinations' => $reports['imbalance']['unsupported_combinations'],
            'tuning' => $search['configurations'],
            'selection_policy' => $source($tuningFolder.'selection-policy.json'),
            'tuning_selection' => $source($tuningFolder.'selected-configurations.json'),
            'version' => RiskPredictionService::VERSION,
        ];
    }

    private function verifiedJson(string $path, ?string $expectedHash): array
    {
        if (! $expectedHash || ! is_file($path)) {
            throw new \RuntimeException('Frozen research artifact unavailable.');
        }
        $contents = File::get($path);
        if (! hash_equals($expectedHash, hash('sha256', $contents))) {
            throw new \RuntimeException('Frozen research artifact integrity mismatch.');
        }

        return json_decode($contents, true, 128, JSON_THROW_ON_ERROR);
    }
}
