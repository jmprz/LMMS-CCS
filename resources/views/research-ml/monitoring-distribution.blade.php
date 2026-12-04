<div class="flex h-3 overflow-hidden rounded-full bg-gray-100" role="img" aria-label="{{ $stats['at_risk_count'] }} At-Risk, {{ $stats['not_at_risk_count'] }} Not At-Risk, {{ $stats['insufficient_data_count'] }} Insufficient Data, {{ $stats['not_evaluated_count'] }} Not Yet Evaluated">
    <span class="bg-red-500" style="width: {{ $stats['at_risk_pct'] }}%"></span>
    <span class="bg-emerald-500" style="width: {{ $stats['not_at_risk_pct'] }}%"></span>
    <span class="bg-amber-400" style="width: {{ $stats['insufficient_data_pct'] }}%"></span>
</div>
