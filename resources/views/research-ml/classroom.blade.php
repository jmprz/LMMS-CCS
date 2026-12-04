<x-app-layout>
    @include('research-ml.navigation')
    <div class="mx-auto min-w-0 max-w-7xl space-y-6 pb-16">
        <header>
            <p class="text-[10px] font-black uppercase tracking-widest text-gray-500"><a class="hover:underline" href="{{ route('research-ml.index') }}">Class Management</a> / Monitoring</p>
            <h1 class="mt-2 text-2xl font-black uppercase tracking-tight text-[#383838] sm:text-3xl">Academic Risk Monitoring</h1>
            <p class="mt-2 break-words text-sm font-semibold text-gray-600">{{ $labSession->subject_name }} &middot; {{ $labSession->class_code }}</p>
        </header>
        @include('research-ml.evaluation-context', ['monitoringClass' => $labSession])
        @if(session('risk_evaluation_notice'))<p role="status" class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">{{ session('risk_evaluation_notice') }}</p>@endif
        @if($summary = session('risk_bulk_summary'))
            <section role="status" class="rounded-2xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">
                @if($summary['status'] === 'complete')
                    <h2 class="font-black">Evaluation complete</h2>
                    <p class="mt-2 leading-6">{{ $summary['evaluated'] }} students evaluated &middot; {{ $summary['at_risk'] }} At-Risk &middot; {{ $summary['not_at_risk'] }} Not At-Risk &middot; {{ $summary['insufficient_data'] }} Insufficient Data &middot; {{ $summary['failed'] }} Failed</p>
                    @if($summary['failed'] > 0)<p class="mt-2 text-amber-800">Some students could not be evaluated. See system logs for details.</p>@endif
                @else <p>{{ $summary['message'] }}</p> @endif
            </section>
        @endif
        <section class="min-w-0 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-gray-100 p-4 sm:p-5">
                <div class="max-w-xl">
                    <h2 class="text-base font-black text-gray-900">Class learning overview</h2>
                    <p class="mt-2 text-sm leading-6 text-gray-600">Saved local monitoring results for the configured model. Indicators reflect currently available records, not saved evaluation inputs. Opening this page never runs Python.</p>
                    <p class="mt-2 text-xs leading-5 text-gray-500">Explicit re-evaluation archives each previous saved status before replacement. Failed evaluations retain it. Legacy results have no recorded predictor cutoff or evidence policy.</p>
                    <p id="monitoring-details" class="mt-1 text-xs leading-5 text-gray-500">Numeric indicators are available in Student Learning Indicators.</p>
                </div>
                <form method="POST" action="{{ route('research-ml.evaluate-all', $labSession) }}" class="w-full sm:w-auto sm:max-w-xs" onsubmit="this.querySelector('button').disabled=true; this.querySelector('button').textContent='Evaluating all students...';">
                    @csrf
                    <button class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#383838] px-4 py-2.5 text-xs font-black text-white transition hover:bg-black focus-visible:ring-2 focus-visible:ring-gray-500 focus-visible:ring-offset-2 disabled:cursor-wait disabled:opacity-60"><i class="ri-refresh-line" aria-hidden="true"></i>Evaluate All Students</button>
                    <p class="mt-2 text-xs leading-5 text-gray-500">Evaluates the whole eligible class, including other pages. Please keep this page open until the summary appears.</p>
                </form>
            </div>
            <div role="region" aria-label="Student academic risk monitoring table" tabindex="0" class="overflow-x-auto focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-gray-500">
                <table aria-describedby="monitoring-details" class="w-full min-w-[640px] text-left text-sm">
                    <caption class="sr-only">Saved academic risk status for enrolled students</caption>
                    <thead class="border-b border-gray-200 bg-gray-50 text-[10px] font-black uppercase tracking-wider text-gray-600"><tr>
                        @foreach(['Student', 'Risk Status', 'Last Evaluated', 'Actions'] as $heading)<th scope="col" class="px-4 py-3 sm:px-5">{{ $heading }}</th>@endforeach
                    </tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($students as $student)
                            @php
                                $record = $saved->get($student->id, ['status' => 'not_evaluated']);
                                $riskLabel = match($record['prediction'] ?? $record['status']) {
                                    'at_risk' => 'At-Risk', 'not_at_risk' => 'Not At-Risk', 'insufficient_data' => 'Insufficient Data', default => 'Not Yet Evaluated'
                                };
                            @endphp
                            <tr class="align-top transition hover:bg-gray-50">
                                <th scope="row" class="w-1/6 break-words px-4 py-4 font-bold text-gray-900 sm:px-5">{{ $student->first_name }} {{ $student->last_name }}</th>
                                <td class="px-4 py-4 sm:px-5">
                                    <span class="mb-1 block text-xs text-gray-500">Saved status</span>
                                    @include('research-ml.risk-badge')
                                    @if(isset($rows[$student->id]['predictors']) && !\App\Services\OperationalRiskEvidence::qualifies($rows[$student->id]['predictors']))
                                        <p class="mt-2 text-xs font-bold leading-5 text-amber-800">Current evidence: Insufficient Data.</p>
                                        @if(isset($record['evaluated_at']))<p class="text-xs leading-5 text-amber-800">Review required; saved result retained.</p>@endif
                                    @elseif(!isset($rows[$student->id]['predictors']))
                                        <p class="mt-2 text-xs text-gray-500">Current evidence unavailable.</p>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-xs leading-6 text-gray-500 sm:px-5">{{ $record['evaluated_at'] ?? '—' }}</td>
                                <td class="px-4 py-4 sm:px-5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a data-risk-indicators data-indicators-url="{{ route('research-ml.student.indicators', [$labSession, $student]) }}" aria-haspopup="dialog" aria-controls="risk-indicator-dialog" class="inline-flex items-center gap-1 text-xs font-bold text-gray-700 underline decoration-gray-300 underline-offset-4 hover:text-black" href="{{ route('research-ml.student', [$labSession, $student]) }}"><i class="ri-bar-chart-line" aria-hidden="true"></i>View Indicators<span class="sr-only"> for {{ $student->first_name }} {{ $student->last_name }}</span></a>
                                        <form method="POST" action="{{ route('research-ml.student.evaluate', [$labSession, $student]) }}">
                                            @csrf
                                            <input type="hidden" name="return_to" value="monitoring">
                                            <button class="rounded-xl border border-gray-200 px-3 py-2 text-xs font-bold text-gray-700 transition hover:bg-gray-100 focus-visible:ring-2 focus-visible:ring-gray-500">{{ isset($record['evaluated_at']) ? 'Re-evaluate' : 'Evaluate Risk' }}<span class="sr-only"> for {{ $student->first_name }} {{ $student->last_name }}</span></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty <tr><td class="p-8 text-center text-sm text-gray-500" colspan="4">No eligible enrolled students.</td></tr> @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        {{ $students->links() }}
    </div>
    @include('research-ml.indicator-modal')
    <script src="{{ asset('js/risk-indicator-modal.js') }}" defer></script>
</x-app-layout>
