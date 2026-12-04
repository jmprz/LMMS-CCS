@php
    $riskLabel = match($result['prediction'] ?? $result['status']) {
        'at_risk' => 'At-Risk', 'not_at_risk' => 'Not At-Risk', 'insufficient_data' => 'Insufficient Data', default => 'Not Yet Evaluated'
    };
    $qualifies = \App\Services\OperationalRiskEvidence::qualifies($indicators['predictors']);
@endphp
<div class="space-y-4">
    <section aria-label="Student context" class="rounded-xl border border-gray-200 p-4">
        <h3 class="break-words font-bold">{{ $student->first_name }} {{ $student->last_name }}</h3>
        <p class="mt-1 break-words text-sm text-gray-600">{{ $labSession->class_code }} &middot; {{ $labSession->subject_name }}</p>
        <div class="mt-3 flex flex-wrap items-center gap-2 text-sm"><span>Saved risk classification:</span>@include('research-ml.risk-badge')</div>
        <p class="mt-2 text-sm">Saved evaluation timestamp: {{ $result['evaluated_at'] ?? 'Not Yet Evaluated' }}</p>
        <p class="mt-2 text-sm font-semibold">Current operational evidence: {{ $qualifies ? 'Eligible for inference (not a new prediction)' : 'Insufficient Data' }}</p>
    </section>
    @include('research-ml.evaluation-context', ['monitoringClass' => $labSession, 'currentIndicators' => $indicators, 'savedResult' => $result])
    @if($qualifies && $assessmentEvidence['observed_assessments'] < 2)
        <aside class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900"><strong>Limited Assessment Evidence.</strong>
            {{ $assessmentEvidence['observed_assessments'] }} recorded assessment{{ $assessmentEvidence['observed_assessments'] === 1 ? '' : 's' }}.
            @if($assessmentEvidence['observed_assessments'] === 0) Current eligibility is based on engagement evidence only. @endif
            This non-blocking notice does not change inference eligibility or saved predictions.
        </aside>
    @endif
    <section class="rounded-xl border border-gray-200 p-4">
        <h3 class="font-bold">Current assessment evidence</h3>
        <p class="mt-1 text-xs leading-5 text-gray-500">Class opportunities are not student participation or proof that an assessment was individually required. Quizzes are those created by cutoff; elapsed tasks follow the existing deadline rules.</p>
        <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
            @foreach(['quiz_opportunities' => 'Class quiz opportunities', 'elapsed_tasks' => 'Eligible elapsed tasks', 'scored_quizzes' => 'Distinct scored quiz assessments', 'task_submissions' => 'Actual task submissions', 'scored_tasks' => 'Scored task count'] as $key => $label)
                <div><dt class="text-gray-600">{{ $label }}</dt><dd class="font-bold tabular-nums" data-evidence="{{ $key }}">{{ $assessmentEvidence[$key] }}</dd></div>
            @endforeach
        </dl>
    </section>
    <section class="rounded-xl border border-gray-200 p-4">
        <h3 class="font-bold">Ten current predictors</h3>
        <p class="mt-1 text-xs text-gray-500">Missing values remain Not Available. These reconstructed values are not claimed to be the saved inference inputs.</p>
        <dl class="mt-3 grid gap-3 sm:grid-cols-2">
            @foreach(\App\Services\RiskPredictionService::FEATURES as $name)
                @php
                    $value = $indicators['predictors'][$name] ?? null;
                    $formatted = $value === null ? 'Not Available' : (in_array($name, ['quiz_avg', 'task_avg', 'submission_rate'], true)
                        ? number_format($value, 2).'%'
                        : (in_array($name, ['reading_total_seconds', 'reading_avg_seconds'], true) ? number_format($value, 2).' s' : number_format($value, 0)));
                @endphp
                <div class="min-w-0 rounded-lg bg-gray-50 p-3"><dt class="break-all text-xs text-gray-600">{{ $name }}</dt><dd data-predictor="{{ $name }}" class="mt-1 font-bold tabular-nums">{{ $formatted }}</dd></div>
            @endforeach
        </dl>
    </section>
    <a class="inline-flex text-sm font-bold text-gray-700 underline underline-offset-4" href="{{ route('research-ml.student', [$labSession, $student]) }}#learning-support">View Learning Support</a>
</div>
