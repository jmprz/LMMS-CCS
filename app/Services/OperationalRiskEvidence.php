<?php

namespace App\Services;

/** Local abstention policy only; never changes frozen v5 measurements or targets. */
final class OperationalRiskEvidence
{
    public const VERSION = 'observed-learning-v1';

    public static function qualifies(array $predictors): bool
    {
        // A recorded score/duration of zero is evidence; a missing average is not.
        foreach (['quiz_avg', 'task_avg', 'reading_avg_seconds'] as $name) {
            if (isset($predictors[$name])) {
                return true;
            }
        }
        // Positive submission rate implies a recorded submission under frozen v5.
        // Zero rate only describes the opportunity denominator, not participation.
        foreach (['submission_rate', 'quiz_attempt_count', 'late_submission_count', 'materials_accessed',
            'material_session_count', 'reading_total_seconds', 'activity_count'] as $name) {
            if (($predictors[$name] ?? 0) > 0) {
                return true;
            }
        }
        return false;
    }

    public static function studiedContext(string $classCode): bool
    {
        return in_array($classCode, ['OOPRG_2A', 'OOPRG_2B'], true);
    }
}
