<?php

namespace App\Services;

use App\Models\LabSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Saved operational monitoring only. Never builds features or invokes inference. */
class LocalRiskDashboardService
{
    public function dashboard(User $actor): array
    {
        abort_unless(app()->environment('local') && $actor->role === 'admin', 403);
        $asOf = now();
        $classes = LabSession::where('is_active', true)->orderBy('class_code')->get();
        $version = (string) config('research_ml.model_version', RiskPredictionService::VERSION);

        // DISTINCT protects the student/class grain even if a legacy pivot is duplicated.
        $members = DB::table('class_student as cs')->join('users as u', 'u.id', '=', 'cs.user_id')
            ->join('lab_sessions as ls', 'ls.id', '=', 'cs.lab_session_id')
            ->where('ls.is_active', true)->where('u.role', 'student')->where('cs.joined_at', '<=', $asOf)
            ->select('cs.user_id', 'cs.lab_session_id')->distinct();
        $uniqueStudents = DB::query()->fromSub(clone $members, 'members')->distinct()->count('members.user_id');
        $stats = DB::query()->fromSub($members, 'members')
            ->leftJoin('student_risk_predictions as p', function ($join) use ($version) {
                $join->on('p.user_id', '=', 'members.user_id')->on('p.lab_session_id', '=', 'members.lab_session_id')
                    ->where('p.model_version', $version);
            })->groupBy('members.lab_session_id')->select('members.lab_session_id')
            ->selectRaw('COUNT(*) as total_students')
            ->selectRaw("SUM(CASE WHEN p.risk_status = 'at_risk' THEN 1 ELSE 0 END) as at_risk_count")
            ->selectRaw("SUM(CASE WHEN p.risk_status = 'not_at_risk' THEN 1 ELSE 0 END) as not_at_risk_count")
            ->selectRaw("SUM(CASE WHEN p.risk_status = 'insufficient_data' THEN 1 ELSE 0 END) as insufficient_data_count")
            ->selectRaw("MAX(CASE WHEN p.risk_status IN ('at_risk','not_at_risk','insufficient_data') THEN p.evaluated_at END) as latest_evaluated_at")
            ->get()->keyBy('lab_session_id');

        $rows = $classes->map(function ($class) use ($stats) {
            $saved = $stats->get($class->id);
            $row = ['class' => $class, 'studied_context' => OperationalRiskEvidence::studiedContext($class->class_code),
                'latest_evaluated_at' => $saved?->latest_evaluated_at];
            foreach (['total_students', 'at_risk_count', 'not_at_risk_count', 'insufficient_data_count'] as $field) {
                $row[$field] = (int) ($saved?->$field ?? 0);
            }
            return $this->percentages($row);
        });
        $totals = ['total_classes' => $classes->count(), 'unique_students' => $uniqueStudents];
        foreach (['total_students', 'at_risk_count', 'not_at_risk_count', 'insufficient_data_count'] as $field) {
            $totals[$field] = $rows->sum($field);
        }
        $totals = $this->percentages($totals);
        $totals['latest_evaluated_at'] = $rows->pluck('latest_evaluated_at')->filter()->sortDesc()->first();

        return ['classes' => $rows, 'totals' => $totals, 'as_of' => $asOf, 'model_version' => $version,
            'priority' => $rows->where('at_risk_count', '>', 0)->sortBy([
                ['at_risk_pct', 'desc'], ['at_risk_count', 'desc'], ['class.class_code', 'asc'],
            ])->take(5)->values(),
            'charts' => ['labels' => $classes->pluck('class_code')->values()->all(),
                'at_risk' => $rows->pluck('at_risk_count')->all(),
                'not_at_risk' => $rows->pluck('not_at_risk_count')->all(),
                'insufficient_data' => $rows->pluck('insufficient_data_count')->all(),
                'not_evaluated' => $rows->pluck('not_evaluated_count')->all(),
                'coverage' => $rows->pluck('coverage_pct')->all()]];
    }

    private function percentages(array $row): array
    {
        $row['evaluated_count'] = $row['at_risk_count'] + $row['not_at_risk_count'] + $row['insufficient_data_count'];
        $row['not_evaluated_count'] = $row['total_students'] - $row['evaluated_count'];
        foreach (['at_risk', 'not_at_risk', 'insufficient_data', 'not_evaluated', 'coverage'] as $key) {
            $count = $key === 'coverage' ? $row['evaluated_count'] : $row[$key.'_count'];
            $row[$key.'_pct'] = $row['total_students'] > 0 ? round(100 * $count / $row['total_students'], 2) : 0.0;
        }
        return $row;
    }
}
