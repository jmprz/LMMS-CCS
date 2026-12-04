<div role="region" aria-label="{{ $comparisonTitle }}" tabindex="0" class="overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-sm focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-gray-500">
    <table class="w-full min-w-[640px] text-left text-sm">
        <caption class="sr-only">{{ $comparisonTitle }}; positive class At-Risk</caption>
        <thead class="bg-gray-50 text-[10px] font-black uppercase tracking-wider text-gray-600">
            <tr><th scope="col" class="px-4 py-3">Metric</th><th scope="col" class="px-4 py-3">Training CV mean</th><th scope="col" class="px-4 py-3">CV population SD</th><th scope="col" class="px-4 py-3">Recorded holdout</th></tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @foreach(['accuracy' => 'Accuracy', 'precision' => 'Precision', 'recall_sensitivity' => 'Recall / sensitivity', 'specificity' => 'Specificity', 'f1' => 'F1', 'balanced_accuracy' => 'Balanced accuracy', 'roc_auc' => 'ROC-AUC'] as $metricName => $metricLabel)
                <tr class="hover:bg-gray-50">
                    <th scope="row" class="px-4 py-3 font-bold text-gray-900">{{ $metricLabel }}</th>
                    @foreach(['cv_mean_metrics', 'cv_std_metrics', 'holdout_metrics'] as $metricSet)
                        <td class="px-4 py-3 tabular-nums text-gray-700">@include('research-ml.metric-value', ['value' => $candidateMetrics[$metricSet][$metricName]])</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
