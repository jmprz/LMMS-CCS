@php
    $badgeClass = match($riskLabel) {
        'At-Risk' => 'bg-red-50 text-red-800',
        'Not At-Risk' => 'bg-green-50 text-green-800',
        'Insufficient Data' => 'bg-amber-50 text-amber-800',
        default => 'bg-gray-100 text-gray-700',
    };
@endphp
<span class="inline-flex rounded-full px-3 py-1.5 text-xs font-bold leading-5 {{ $badgeClass }}">{{ $riskLabel }}</span>
