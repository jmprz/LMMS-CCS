<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class RiskPredictionService
{
    public const VERSION = 'oop-temporal-final-candidate-v1';
    public const FEATURES = ['quiz_avg', 'quiz_attempt_count', 'task_avg', 'submission_rate', 'late_submission_count',
        'materials_accessed', 'material_session_count', 'reading_total_seconds', 'reading_avg_seconds', 'activity_count'];
    public const COUNT_FEATURES = ['quiz_attempt_count', 'late_submission_count', 'materials_accessed', 'material_session_count', 'activity_count'];

    public function __construct(private StudentRiskFeatureService $features, private LocalRiskPythonRunner $runner) {}

    public function enabled(): bool
    {
        return app()->environment('local') && config('research_ml.local_inference') === true;
    }

    public function indicators(int $studentId, int $classId): array
    {
        $cutoff = now();
        $features = $this->features->build($studentId, $classId, $cutoff);
        $input = $this->features->modelInput($features);
        $predictors = [];
        foreach (self::FEATURES as $name) {
            if (! array_key_exists($name, $input)) {
                throw new \RuntimeException('Frozen model predictor missing from projection.');
            }
            $predictors[$name] = $input[$name];
        }
        return ['predictors' => $this->normalizePredictors($predictors), 'topics' => $features['additional_features']['topic_quiz_performance'] ?? [],
            'task_topics' => $features['additional_features']['topic_task_performance'] ?? [], 'cutoff' => $cutoff->toIso8601String()];
    }

    public function evaluate(array $indicators): array
    {
        if (! $this->enabled()) {
            return ['status' => 'disabled', 'message' => 'Local evaluation is disabled.'];
        }
        try {
            if (config('research_ml.model_version') !== self::VERSION || array_keys($indicators['predictors']) !== self::FEATURES) {
                throw new \RuntimeException('Local model configuration mismatch.');
            }
            $predictors = $this->normalizePredictors($indicators['predictors']);
            if (! OperationalRiskEvidence::qualifies($predictors)) {
                return ['status' => 'insufficient_data', 'message' => 'No available learning evidence to evaluate yet.'];
            }
            $raw = $this->runner->run(['model_version' => self::VERSION, 'predictors' => $predictors]);
            $result = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
            if (! is_array($result) || ($result['model_version'] ?? null) !== self::VERSION) {
                throw new \RuntimeException('Local model response mismatch.');
            }
            if (($result['status'] ?? null) === 'insufficient_data' && array_diff(array_keys($result), ['status', 'message', 'model_version']) === []) {
                return ['status' => 'insufficient_data', 'message' => 'No available learning evidence to evaluate yet.'];
            }
            if (($result['status'] ?? null) !== 'success' || ! in_array($result['prediction'] ?? null, ['at_risk', 'not_at_risk'], true)
                || array_diff(array_keys($result), ['status', 'prediction', 'model_version', 'evaluated_at', 'predictors_used']) !== []
                || ! is_array($result['predictors_used'] ?? null) || array_keys($result['predictors_used']) !== self::FEATURES
                || ! is_string($result['evaluated_at'] ?? null)
                || ! preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/', $result['evaluated_at'])) {
                throw new \RuntimeException('Malformed local prediction response.');
            }
            foreach ($predictors as $name => $value) {
                $echo = $result['predictors_used'][$name];
                if ($value === null ? $echo !== null : (! is_int($echo) && ! is_float($echo)) || (float) $value !== (float) $echo) {
                    throw new \RuntimeException('Prediction input echo mismatch.');
                }
            }
            $evaluated = Carbon::parse($result['evaluated_at']);
            if (abs($evaluated->getTimestamp() - now()->getTimestamp()) > 120) {
                throw new \RuntimeException('Invalid evaluation timestamp.');
            }
            return ['status' => 'success', 'prediction' => $result['prediction'], 'evaluated_at' => $evaluated->timezone(config('app.timezone'))->toDateTimeString()];
        } catch (\Throwable $exception) {
            // No raw process output, identifiers or predictor values in logs/UI.
            Log::warning('Local ML inference unavailable', ['exception_type' => get_class($exception)]);
            return ['status' => 'unavailable', 'message' => 'Evaluation is unavailable. Please try again or contact the administrator.'];
        }
    }

    private function normalizePredictors(array $values): array
    {
        if (array_keys($values) !== self::FEATURES) {
            throw new \RuntimeException('Unexpected local predictor schema.');
        }
        $normalized = [];
        foreach (self::FEATURES as $name) {
            $value = $values[$name];
            if ($value === null || (is_string($value) && trim($value) === '')) {
                $normalized[$name] = null;
                continue;
            }
            if (is_bool($value) || ! is_numeric($value) || ! is_finite((float) $value) || (float) $value < 0) {
                throw new \RuntimeException('Invalid local predictor numeric value.');
            }
            if (in_array($name, self::COUNT_FEATURES, true)) {
                if (floor((float) $value) !== (float) $value || (float) $value >= (float) PHP_INT_MAX) {
                    throw new \RuntimeException('Invalid local predictor count.');
                }
                $normalized[$name] = (int) $value;
            } else {
                $normalized[$name] = (float) $value;
            }
        }
        return $normalized;
    }
}
