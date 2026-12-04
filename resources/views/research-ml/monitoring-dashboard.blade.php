<x-app-layout>
    @include('research-ml.navigation')
    <div class="mx-auto max-w-7xl space-y-7 pb-16">
        <header>
            <h1 class="mt-2 text-2xl font-black uppercase tracking-tight text-[#383838] sm:text-3xl">Academic Risk Monitoring</h1>
        </header>
        <aside class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900"><strong>Non-OOP classes are experimental/unvalidated.</strong> Saved predictions are not verified academic outcomes. OOP monitoring today does not reproduce historical validation.</aside>
        <!-- Overall Monitoring Status 
        <section aria-labelledby="monitoring-summary">
            <h2 id="monitoring-summary" class="mb-3 text-lg font-black text-gray-900">Overall Monitoring Status</h2>
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                @foreach(['total_classes' => 'Total Classes', 'total_students' => 'Total Students (Class Memberships)', 'evaluated_count' => 'Total Evaluated Students', 'at_risk_count' => 'At-Risk Students', 'not_at_risk_count' => 'Not At-Risk Students', 'insufficient_data_count' => 'Insufficient Data Students', 'coverage_pct' => 'Evaluation Coverage'] as $key => $title)
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-bold text-gray-600">{{ $title }}</p>
                        <p class="mt-2 text-2xl font-black tabular-nums text-gray-900">{{ $key === 'coverage_pct' ? number_format($dashboard['totals'][$key], 2).'%' : number_format($dashboard['totals'][$key]) }}</p>
                    </div>
                @endforeach
            </div>
            <p class="mt-3 text-xs leading-5 text-gray-600">{{ number_format($dashboard['totals']['unique_students']) }} unique enrolled students. Status totals count each student once per eligible class; a student in two classes appears twice. Evaluated includes Insufficient Data. All percentages use enrolled student-class memberships, not only evaluated students. {{ $dashboard['totals']['not_evaluated_count'] }} Not Yet Evaluated.</p>
            <p class="mt-1 text-xs text-gray-500">Current model: {{ $dashboard['model_version'] }}. Membership scope as of {{ $dashboard['as_of']->format('Y-m-d H:i:s T') }}. Saved statuses may be stale; no re-evaluation occurs here.</p>
        </section> -->
        <section aria-labelledby="class-status">
            <h2 id="class-status" class="mb-3 text-lg font-black text-gray-900">Class Monitoring</h2>
            <div class="mb-4 flex flex-wrap gap-4 text-xs text-gray-600" aria-label="Status legend">
                <span><span class="mr-1 inline-block h-2.5 w-2.5 rounded bg-red-500"></span>At-Risk</span>
                <span><span class="mr-1 inline-block h-2.5 w-2.5 rounded bg-emerald-500"></span>Not At-Risk</span>
                <span><span class="mr-1 inline-block h-2.5 w-2.5 rounded bg-amber-400"></span>Insufficient Data</span>
                <span><span class="mr-1 inline-block h-2.5 w-2.5 rounded bg-gray-100 ring-1 ring-gray-300"></span>Not Yet Evaluated</span>
            </div>
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @forelse($dashboard['classes'] as $stats)
                    @php($class = $stats['class'])
                    <article class="min-w-0 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                        <h3 class="break-words text-lg font-black text-gray-900">{{ $class->subject_name }}</h3>
                        <p class="mt-1 break-words text-xs font-bold text-gray-500">{{ $class->class_code }} &middot; {{ $class->program }} {{ $class->year_level }}{{ $class->section }}</p>
                        <dl class="my-4 space-y-2 text-sm tabular-nums">
                            <div class="flex justify-between gap-3"><dt class="text-gray-600">Total students</dt><dd class="font-bold">{{ $stats['total_students'] }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-gray-600">Evaluated</dt><dd class="font-bold">{{ $stats['evaluated_count'] }} ({{ number_format($stats['coverage_pct'], 2) }}%)</dd></div>
                            @foreach(['at_risk' => 'At-Risk', 'not_at_risk' => 'Not At-Risk', 'insufficient_data' => 'Insufficient Data'] as $key => $label)
                                <div class="flex justify-between gap-3"><dt class="text-gray-600">{{ $label }}</dt><dd class="font-bold">{{ $stats[$key.'_count'] }} ({{ number_format($stats[$key.'_pct'], 2) }}%)</dd></div>
                            @endforeach
                            <div class="flex justify-between gap-3"><dt class="text-gray-600">Not Yet Evaluated</dt><dd class="font-bold">{{ $stats['not_evaluated_count'] }}</dd></div>
                        </dl>
                        @include('research-ml.monitoring-distribution')
                        <p class="mt-3 text-xs leading-5 text-gray-500">Last evaluated: {{ $stats['latest_evaluated_at'] ?? 'Not Yet Evaluated' }}{{ $stats['latest_evaluated_at'] ? ' ('.config('app.timezone').')' : '' }}</p>
                        <a class="mt-4 inline-flex items-center gap-2 text-xs font-bold text-gray-700 underline underline-offset-4 hover:text-black" href="{{ route('research-ml.classroom', $class) }}">View class indicators<i class="ri-arrow-right-line" aria-hidden="true"></i></a>
                    </article>
                @empty
                    <p class="rounded-2xl border-2 border-dashed border-gray-200 p-8 text-sm text-gray-600 md:col-span-2 xl:col-span-3">No currently eligible classes are available.</p>
                @endforelse
            </div>
        </section>
        <section aria-labelledby="class-comparison" class="space-y-4">
            <h2 id="class-comparison" class="text-lg font-black text-gray-900">Class Comparison</h2>
            <p class="text-xs leading-5 text-gray-600">Descriptive saved-status counts, not model accuracy or comparable subject outcomes. Class size, evidence coverage and assessment opportunities differ. The ranked table is a review aid, not a validated intervention priority.</p>
            @if($dashboard['classes']->isNotEmpty())
                <div class="grid gap-4 lg:grid-cols-2" data-risk-dashboard-charts>
                    <div class="min-w-0 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                        <h3 class="mb-4 text-sm font-bold text-gray-800">Saved Risk Status by Class</h3>
                        <div class="relative h-80"><canvas id="risk-status-chart" role="img" aria-label="Saved prediction counts by class. Counts are listed in the class cards above."></canvas></div>
                    </div>
                    <div class="min-w-0 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                        <h3 class="mb-4 text-sm font-bold text-gray-800">Evaluation Coverage by Class (%)</h3>
                        <div class="relative h-80"><canvas id="risk-coverage-chart" role="img" aria-label="Evaluation coverage by class. Percentages are listed in the class cards above."></canvas></div>
                    </div>
                    <p data-risk-chart-fallback class="text-xs text-gray-500 lg:col-span-2">If charts are unavailable, all counts and coverage percentages remain available in the class cards above.</p>
                </div>
            @endif
            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                <h3 class="border-b border-gray-100 px-5 py-4 text-sm font-bold text-gray-800">Top Priority Classes — Saved At-Risk Percentage</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-600"><tr><th class="px-5 py-3">Class</th><th class="px-5 py-3">Students</th><th class="px-5 py-3">At-Risk</th><th class="px-5 py-3">At-Risk %</th><th class="px-5 py-3">Coverage</th><th class="px-5 py-3">Model Scope</th></tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($dashboard['priority'] as $stats)
                                <tr class="hover:bg-gray-50"><th scope="row" class="px-5 py-4 font-bold"><a class="underline underline-offset-4" href="{{ route('research-ml.classroom', $stats['class']) }}">{{ $stats['class']->class_code }}</a></th><td class="px-5 py-4">{{ $stats['total_students'] }}</td><td class="px-5 py-4">{{ $stats['at_risk_count'] }}</td><td class="px-5 py-4">{{ number_format($stats['at_risk_pct'], 2) }}%</td><td class="px-5 py-4">{{ number_format($stats['coverage_pct'], 2) }}%</td><td class="px-5 py-4">{{ $stats['studied_context'] ? 'Studied OOP context' : 'Experimental / unvalidated' }}</td></tr>
                            @empty
                                <tr><td colspan="6" class="px-5 py-6 text-gray-600">No saved At-Risk results in the current class scope.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
    @if($dashboard['classes']->isNotEmpty())
        <script id="risk-dashboard-data" type="application/json">{!! json_encode($dashboard['charts'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) !!}</script>
        <script defer src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script defer src="{{ asset('js/risk-monitoring-dashboard.js') }}"></script>
    @endif
</x-app-layout>
