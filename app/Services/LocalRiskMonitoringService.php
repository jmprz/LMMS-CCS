<?php

namespace App\Services;

use App\Models\LabSession;
use App\Models\StudentRiskPrediction;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class LocalRiskMonitoringService
{
    public function __construct(private RiskPredictionService $engine) {}

    public function modelVersion(): string
    {
        return (string) config('research_ml.model_version', RiskPredictionService::VERSION);
    }

    public function authorizeManager(User $actor, LabSession $class): void
    {
        abort_unless($actor->role === 'admin' || ($actor->role === 'professor' && (int) $class->faculty_id === (int) $actor->id), 403);
        abort_unless($class->is_active, 404);
    }

    public function eligibleStudents(LabSession $class): Builder
    {
        return User::where('role', 'student')->whereExists(fn ($q) => $q->selectRaw('1')->from('class_student as cs')
            ->whereColumn('cs.user_id', 'users.id')->where('cs.lab_session_id', $class->id)->where('cs.joined_at', '<=', now()));
    }

    public function saved(int $studentId, int $classId): array
    {
        abort_unless(app()->environment('local'), 404);
        $row = StudentRiskPrediction::where('user_id', $studentId)->where('lab_session_id', $classId)
            ->where('model_version', $this->modelVersion())->first();
        return $this->result($row);
    }

    public function savedForClass(int $classId, array $studentIds): Collection
    {
        abort_unless(app()->environment('local'), 404);
        return StudentRiskPrediction::where('lab_session_id', $classId)->whereIn('user_id', $studentIds)
            ->where('model_version', $this->modelVersion())->get()->keyBy('user_id')
            ->map(fn ($row) => $this->result($row));
    }

    private function result(?StudentRiskPrediction $row): array
    {
        if (! $row) {
            return ['status' => 'not_evaluated'];
        }
        $result = ['status' => $row->risk_status === 'insufficient_data' ? 'insufficient_data' : 'success',
            'evaluated_at' => $row->evaluated_at->format('Y-m-d H:i:s'),
            'feature_cutoff_at' => $row->feature_cutoff_at?->format('Y-m-d H:i:s'),
            'evidence_policy_version' => $row->evidence_policy_version];
        if ($row->risk_status !== 'insufficient_data') {
            $result['prediction'] = $row->risk_status;
        } else {
            $result['message'] = 'Evaluated, but there is not enough learning evidence yet.';
        }
        return $result;
    }

    public function evaluateStudent(User $actor, LabSession $class, User $student, string $source = 'manual'): array
    {
        abort_unless(app()->environment('local'), 404);
        if ($actor->role !== 'student' || $actor->id !== $student->id) {
            $this->authorizeManager($actor, $class);
        }
        abort_unless($class->is_active && $student->role === 'student' && $this->eligibleStudents($class)->where('users.id', $student->id)->exists(), 404);
        if (! $this->engine->enabled()) {
            return ['status' => 'disabled', 'message' => 'Local evaluation is disabled.'];
        }
        try {
            $indicators = $this->engine->indicators($student->id, $class->id);
            $result = $this->engine->evaluate($indicators);
            $status = ($result['status'] ?? null) === 'success' ? ($result['prediction'] ?? null)
                : (($result['status'] ?? null) === 'insufficient_data' ? 'insufficient_data' : null);
            if (! in_array($status, ['at_risk', 'not_at_risk', 'insufficient_data'], true)) {
                return ['status' => 'unavailable', 'message' => 'Evaluation could not be completed. Any previous saved result has been retained.'];
            }
            $evaluatedAt = isset($result['evaluated_at']) ? Carbon::parse($result['evaluated_at']) : now();
            $replacement = [
                'user_id' => $student->id, 'lab_session_id' => $class->id, 'model_version' => $this->modelVersion(),
                'risk_status' => $status, 'evaluated_at' => $evaluatedAt,
                'evaluation_source' => $source === 'bulk' ? 'bulk' : 'manual',
                'feature_cutoff_at' => isset($indicators['cutoff']) ? Carbon::parse($indicators['cutoff']) : null,
                'evidence_policy_version' => OperationalRiskEvidence::VERSION,
            ];
            DB::transaction(function () use ($class, $student, $replacement) {
                // Serialize even the first insert. Archive and replacement commit together;
                // if the audit schema/write is unavailable, the old result is retained.
                LabSession::whereKey($class->id)->lockForUpdate()->firstOrFail();
                $previous = StudentRiskPrediction::where('user_id', $student->id)->where('lab_session_id', $class->id)
                    ->where('model_version', $this->modelVersion())->lockForUpdate()->first();
                if ($previous) {
                    DB::table('student_risk_prediction_revisions')->insert([
                        'student_risk_prediction_id' => $previous->id,
                        ...$previous->only(['risk_status', 'model_version', 'evaluated_at', 'evaluation_source',
                            'feature_cutoff_at', 'evidence_policy_version']),
                        'original_created_at' => $previous->created_at, 'original_updated_at' => $previous->updated_at,
                        'superseded_at' => now(),
                    ]);
                }
                StudentRiskPrediction::upsert([$replacement], ['user_id', 'lab_session_id', 'model_version'],
                    ['risk_status', 'evaluated_at', 'evaluation_source', 'feature_cutoff_at', 'evidence_policy_version', 'updated_at']);
            });
            return ['status' => $status === 'insufficient_data' ? 'insufficient_data' : 'success',
                ...($status === 'insufficient_data' ? [] : ['prediction' => $status]), 'evaluated_at' => $evaluatedAt->format('Y-m-d H:i:s')];
        } catch (\Throwable $exception) {
            Log::warning('Local monitoring evaluation failed; previous result retained', ['exception_type' => get_class($exception)]);
            return ['status' => 'unavailable', 'message' => 'Evaluation could not be completed. Any previous saved result has been retained.'];
        }
    }

    public function evaluateClass(User $actor, LabSession $class): array
    {
        abort_unless(app()->environment('local'), 404);
        $this->authorizeManager($actor, $class);
        if (! $this->engine->enabled()) {
            return ['status' => 'disabled', 'message' => 'Local evaluation is disabled.'];
        }
        $summary = ['status' => 'complete', 'attempted' => 0, 'evaluated' => 0, 'at_risk' => 0,
            'not_at_risk' => 0, 'insufficient_data' => 0, 'failed' => 0];
        // Every eligible member, not just the visible page. No all-class transaction:
        // one failed student does not undo other successfully saved results.
        foreach ($this->eligibleStudents($class)->orderBy('users.id')->lazyById(100) as $student) {
            $summary['attempted']++;
            try {
                $result = $this->evaluateStudent($actor, $class, $student, 'bulk');
                $status = $result['status'] === 'success' ? $result['prediction'] : $result['status'];
                if (in_array($status, ['at_risk', 'not_at_risk', 'insufficient_data'], true)) {
                    $summary[$status]++;
                    $summary['evaluated']++;
                } else {
                    $summary['failed']++;
                }
            } catch (\Throwable $exception) {
                $summary['failed']++;
                Log::warning('Local bulk evaluation skipped a student', ['exception_type' => get_class($exception)]);
            }
        }
        return $summary;
    }

    public function studentDashboard(User $student, int $selectedId = 0): array
    {
        abort_unless(app()->environment('local') && $student->role === 'student', 403);
        $classes = LabSession::where('is_active', true)->whereExists(fn ($q) => $q->selectRaw('1')->from('class_student as cs')
            ->whereColumn('cs.lab_session_id', 'lab_sessions.id')->where('cs.user_id', $student->id)->where('cs.joined_at', '<=', now()))
            ->orderBy('class_code')->get();
        $selected = $selectedId ? $classes->firstWhere('id', $selectedId) : $classes->first();
        abort_if($selectedId && ! $selected, 404);
        $indicators = null;
        if ($selected) {
            try {
                $indicators = $this->engine->indicators($student->id, $selected->id);
            } catch (\Throwable $exception) {
                Log::warning('Current local monitoring indicators unavailable', ['exception_type' => get_class($exception)]);
            }
        }
        return ['classes' => $classes, 'selected' => $selected,
            'indicators' => $indicators,
            'result' => $selected ? $this->saved($student->id, $selected->id) : ['status' => 'not_evaluated'],
            'learning_support' => $selected ? app(LearningSupportSummaryService::class)->summary($student, $selected) : null];
    }
}
