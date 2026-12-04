@php
    $prediction = ($result['status'] ?? '') === 'success' ? $result['prediction'] : null;
    $label = $prediction === 'at_risk' ? 'At-Risk' : ($prediction === 'not_at_risk' ? 'Not At-Risk' : (($result['status'] ?? '') === 'insufficient_data' ? 'Insufficient Data' : 'Not Yet Evaluated'));
    $topicSupport = $learningSupport ?? null;
    $resourcesAvailable = ($topicSupport['state'] ?? '') === 'resources_available';
@endphp
<section aria-live="polite" @class([
    'rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6' => !($embedded ?? false),
    'border-t border-gray-100 pt-4' => $embedded ?? false,
])>
    <h2 class="text-sm font-black uppercase tracking-wide text-gray-900">Academic Risk Status</h2>
    @if(isset($labSession))
        <div class="mt-3">@include('research-ml.evaluation-context', ['monitoringClass' => $labSession, 'currentIndicators' => $indicators ?? null, 'savedResult' => $result])</div>
    @endif
    <p class="mt-3 text-xs font-semibold text-gray-500">Saved risk status</p>
    <div class="my-3">@include('research-ml.risk-badge', ['riskLabel' => $label])</div>
    <div class="space-y-2 text-sm leading-6 text-gray-600">
    @if($prediction === 'at_risk')
        @if($resourcesAvailable)
            <h3 class="mb-2 font-bold text-gray-900">{{ $staff ? 'Learning Support Available' : 'Academic Support Recommended' }}</h3>
            <p>Your current learning records indicate that additional review may be helpful. Review your My Learning Roadmap for learning resources related to topics that may need further review.</p>
        @elseif($topicSupport && $topicSupport['weak_topics'] === [] && $topicSupport['state'] !== 'restricted')
            <p>Your current learning records indicate that additional review may be helpful. No specific weak topic has been identified from your available assessments yet.</p>
        @else
            <p>Your current learning records indicate that additional review may be helpful.</p>
            @if(($topicSupport['state'] ?? '') === 'no_resources')<p class="mt-2">A review topic is recorded, but no approved matching learning resources are currently available.</p>@endif
            @if(($topicSupport['state'] ?? '') === 'restricted')<p class="mt-2 text-sm text-gray-600">Personalized resources remain subject to existing roadmap access rules. Normal class resources remain available.</p>@endif
            @if(($topicSupport['state'] ?? '') === 'not_on_roadmap')<p class="mt-2 text-sm text-gray-600">Matching resources exist, but no corresponding recommendation is on the current roadmap. No new recommendations have been created.</p>@endif
        @endif
    @elseif($prediction === 'not_at_risk')
        <p>Continue your learning activities and review available resources as needed.</p>
        @if($resourcesAvailable)<p class="mt-2">Recommended learning resources remain available for your review topics.</p>@endif
    @elseif(($result['status'] ?? '') === 'insufficient_data')
        <p>More learning activity or assessment evidence is needed before an academic-risk evaluation can be made.</p>
    @else
        <p>{{ $result['message'] ?? 'Request an evaluation when learning records are available.' }}</p>
    @endif
    </div>
    <p class="mt-4 border-t border-gray-100 pt-3 text-xs leading-5 text-gray-500">Last evaluated: {{ $result['evaluated_at'] ?? 'Not yet evaluated' }}</p>
    @if(!$staff)
        <a class="mt-4 inline-flex items-center gap-2 rounded-xl bg-[#383838] px-4 py-2.5 text-xs font-black text-white transition hover:bg-black focus-visible:ring-2 focus-visible:ring-gray-500 focus-visible:ring-offset-2" href="{{ route('student.roadmap.index') }}"><i class="ri-route-line" aria-hidden="true"></i>View My Learning Roadmap</a>
    @endif
</section>
