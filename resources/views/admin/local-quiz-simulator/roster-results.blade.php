<x-app-layout>
<x-slot name="header"><h2 class="text-xl font-bold">Local Quiz Simulator Results</h2></x-slot>
<div class="space-y-6">
<a href="{{ route('admin.local-quiz-simulator.index') }}" class="font-semibold text-blue-700 underline">Back to Local Quiz Simulator</a>
<p class="rounded-xl border border-amber-200 bg-amber-50 p-4 font-bold text-amber-900">SIMULATION &mdash; NOT RESEARCH DATA</p>
@if(session('success'))<p class="rounded-xl bg-green-50 p-4 text-green-800">{{ session('success') }}</p>@endif
<section class="rounded-2xl border bg-white p-5"><h3 class="font-bold">{{ $run }}</h3><p class="mt-2 text-sm">{{ $state['question_count'] }} questions · {{ implode(' / ', $state['counts']) }} enrolled roster references · {{ $state['purpose'] }} · {{ $state['state'] }}</p><p class="mt-2 text-sm text-gray-600">Every score, response and resource interaction below is hypothetical. Enrollment is not research consent. No genuine assessment, recommendation, profile or activity was changed. Timing is internal; no waiting or separate website is needed.</p></section>
@php
    // Identifying display labels exist only in this authorized no-store response, never in CSVs.
    foreach ($analytics['participant_scores'] as &$row) {
        $identity = $identities[$row['assigned_group'].':'.$row['participant_id']] ?? null;
        $row['display_name'] = $identity['name'] ?? $row['participant_id'];
        $row['class_label'] = $identity['class'] ?? $row['class_id'];
        $row['simulated_resource_titles'] = collect($analytics['recommendation_engagement'])->where('participant_id',$row['participant_id'])->where('assigned_group',$row['assigned_group'])->pluck('resource_title')->unique()->values()->all();
    }
    unset($row);
    $exportUrl = route('admin.local-quiz-simulator.export', $run);
@endphp
@include('admin.research-experiments.analytics')
@if($state['state'] !== 'cleaned')
<section class="rounded-2xl border bg-white p-5"><h3 class="font-bold">Remove private roster linkage</h3><p class="mt-2 text-sm">Run-specific cleanup removes identifying roster references. Pseudonymous simulated reports remain available. No genuine records or previous runs are deleted.</p><form method="POST" action="{{ route('admin.local-quiz-simulator.cleanup-preview',$run) }}" class="mt-3">@csrf<button class="rounded-xl border px-4 py-2">Preview Cleanup</button></form>
@if(session('cleanup_preview'))<p class="mt-3 text-sm">{{ session('cleanup_preview')['operation'] }}</p><form method="POST" action="{{ route('admin.local-quiz-simulator.cleanup',$run) }}" class="mt-3">@csrf @method('DELETE')<label>Exact run identifier<input name="run_confirmation" required class="m-2 rounded-xl border-gray-200"></label><label><input type="checkbox" name="confirmation" value="1" required> Confirm this run only</label><button class="m-2 rounded-xl bg-red-700 px-4 py-2 text-white">Remove Private Linkage</button></form>@endif</section>
@endif
</div></x-app-layout>
