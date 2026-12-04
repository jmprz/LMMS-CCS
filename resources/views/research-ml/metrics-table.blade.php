<div role="region" aria-label="{{ $metricScope ?? 'Recorded' }} {{ $titleColumn ?? 'Model' }} performance comparison" tabindex="0" class="min-w-0 overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-sm focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-gray-500">
    <table class="w-full min-w-[800px] text-left text-sm"><caption class="sr-only">{{ $metricScope ?? 'Recorded' }} performance metrics; positive class At-Risk</caption><thead class="bg-gray-50 text-[10px] font-black uppercase tracking-wider text-gray-600"><tr><th scope="col" class="px-4 py-3">{{ $titleColumn ?? 'Model' }}</th>
        @foreach(['Accuracy', 'Precision', 'Recall', 'Specificity', 'F1', 'Balanced accuracy', 'ROC-AUC'] as $label)<th scope="col" class="whitespace-nowrap px-4 py-3">{{ $label }}</th>@endforeach
    </tr></thead><tbody class="divide-y divide-gray-100">
        @foreach($metricRows as $label => $metrics)
            <tr class="transition hover:bg-gray-50"><th scope="row" class="px-4 py-4 font-bold text-gray-900">{{ ucwords(str_replace('_', ' ', $label)) }}</th>
                @foreach(['accuracy', 'precision', 'recall_sensitivity', 'specificity', 'f1', 'balanced_accuracy', 'roc_auc'] as $key)
                    <td class="whitespace-nowrap px-4 py-4 tabular-nums text-gray-700">@include('research-ml.metric-value', ['metricName' => $key, 'value' => $metrics[$key]])</td>
                @endforeach
            </tr>
        @endforeach
    </tbody></table>
</div>
