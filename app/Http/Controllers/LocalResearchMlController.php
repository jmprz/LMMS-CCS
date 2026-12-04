<?php

namespace App\Http\Controllers;

use App\Models\LabSession;
use App\Models\User;
use App\Services\FrozenResearchAnalyticsService;
use App\Services\RiskPredictionService;
use App\Services\LocalRiskMonitoringService;
use App\Services\LearningSupportSummaryService;
use App\Services\RiskIndicatorEvidenceService;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LocalResearchMlController extends Controller
{
    public function index(Request $request)
    {
        $role = $request->user()->role;
        abort_unless(in_array($role, ['student', 'professor', 'admin'], true), 403);
        if ($role === 'admin') {
            return view('research-ml.monitoring-dashboard', [
                'dashboard' => app(\App\Services\LocalRiskDashboardService::class)->dashboard($request->user()),
            ]);
        }
        $classes = LabSession::query()->where('is_active', true);
        if ($role === 'student') {
            $classes->whereExists(fn ($q) => $q->selectRaw('1')->from('class_student as cs')->whereColumn('cs.lab_session_id', 'lab_sessions.id')
                ->where('cs.user_id', $request->user()->id)->where('cs.joined_at', '<=', now()));
        } elseif ($role === 'professor') {
            $classes->where('faculty_id', $request->user()->id);
        }
        return view('research-ml.index', ['classes' => $classes->orderBy('class_code')->get(), 'studentView' => $role === 'student']);
    }

    public function classroom(Request $request, LabSession $labSession, RiskPredictionService $service, LocalRiskMonitoringService $monitoring)
    {
        $this->manager($request, $labSession);
        $students = $monitoring->eligibleStudents($labSession)
            ->orderBy('last_name')->paginate(10);
        $saved = $monitoring->savedForClass($labSession->id, $students->pluck('id')->all());
        $rows = [];
        foreach ($students as $student) {
            $rows[$student->id] = $this->indicators($service, $student->id, $labSession->id);
        }
        return view('research-ml.classroom', compact('labSession', 'students', 'rows', 'saved'));
    }

    public function indicatorModal(Request $request, LabSession $labSession, User $student,
        RiskPredictionService $service, LocalRiskMonitoringService $monitoring, RiskIndicatorEvidenceService $evidence)
    {
        $this->manager($request, $labSession);
        abort_unless($student->role === 'student' && $monitoring->eligibleStudents($labSession)->whereKey($student->id)->exists(), 404);
        $indicators = $this->indicators($service, $student->id, $labSession->id);
        if (! $indicators || ! isset($indicators['cutoff'], $indicators['predictors'])) {
            return response('Current indicators are unavailable. Please use the dedicated indicators page or try again.', 503)
                ->header('Cache-Control', 'private, no-store');
        }
        $result = $monitoring->saved($student->id, $labSession->id);
        $assessmentEvidence = $evidence->summary($student->id, $labSession->id, Carbon::parse($indicators['cutoff']));
        return response()->view('research-ml.indicator-modal-content', compact('labSession', 'student', 'indicators', 'result', 'assessmentEvidence'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function own(Request $request, LabSession $labSession, RiskPredictionService $service, LocalRiskMonitoringService $monitoring)
    {
        abort_unless($request->user()->role === 'student', 403);
        return $this->show($request, $labSession, $request->user(), $service, $monitoring, false);
    }

    public function student(Request $request, LabSession $labSession, User $student, RiskPredictionService $service, LocalRiskMonitoringService $monitoring)
    {
        $this->manager($request, $labSession);
        return $this->show($request, $labSession, $student, $service, $monitoring, true);
    }

    private function show(Request $request, LabSession $labSession, User $student, RiskPredictionService $service, LocalRiskMonitoringService $monitoring, bool $staff)
    {
        abort_unless($labSession->is_active && $student->role === 'student' && DB::table('class_student')
            ->where('lab_session_id', $labSession->id)->where('user_id', $student->id)->where('joined_at', '<=', now())->exists(), 404);
        $evaluationNotice = null;
        if ($request->isMethod('post')) {
            $attempt = $monitoring->evaluateStudent($request->user(), $labSession, $student);
            $evaluationNotice = in_array($attempt['status'], ['success', 'insufficient_data'], true)
                ? 'Evaluation saved.' : ($attempt['message'] ?? 'Evaluation could not be completed. Any previous result has been retained.');
            if ($staff && $request->input('return_to') === 'monitoring') {
                return redirect()->route('research-ml.classroom', $labSession)->with('risk_evaluation_notice', $evaluationNotice);
            }
        }
        $result = $monitoring->saved($student->id, $labSession->id);
        $indicators = $this->indicators($service, $student->id, $labSession->id);
        $learningSupport = app(LearningSupportSummaryService::class)->summary($student, $labSession);
        return view('research-ml.student', compact('labSession', 'student', 'staff', 'indicators', 'result', 'learningSupport', 'evaluationNotice'));
    }

    public function evaluateAll(Request $request, LabSession $labSession, LocalRiskMonitoringService $monitoring)
    {
        $this->manager($request, $labSession);
        // Local-only synchronous demo action: a full class may exceed PHP's
        // default request time limit. Each Python child retains its own timeout.
        set_time_limit(0);
        $summary = $monitoring->evaluateClass($request->user(), $labSession);
        return redirect()->route('research-ml.classroom', $labSession)->with('risk_bulk_summary', $summary);
    }

    private function indicators(RiskPredictionService $service, int $studentId, int $classId): ?array
    {
        try {
            return $service->indicators($studentId, $classId);
        } catch (\Throwable $e) {
            Log::warning('Local ML indicators unavailable', ['exception_type' => get_class($e)]);
            return null;
        }
    }

    private function manager(Request $request, LabSession $class): void
    {
        abort_unless($request->user()->role === 'admin' || ($request->user()->role === 'professor' && (int) $class->faculty_id === (int) $request->user()->id), 403);
        abort_unless($class->is_active, 404);
    }

    public function analytics(Request $request, FrozenResearchAnalyticsService $service)
    {
        abort_unless($request->user()->role === 'admin', 403);
        try {
            return response()->view('research-ml.analytics', ['report' => $service->report()]);
        } catch (\Throwable $e) {
            Log::warning('Frozen ML analytics unavailable', ['exception_type' => get_class($e)]);
            return response()->view('research-ml.analytics', ['report' => null], 503);
        }
    }
}
