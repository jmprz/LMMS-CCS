<x-app-layout>
    @include('research-ml.navigation')
    <div class="mx-auto min-w-0 max-w-7xl space-y-7 pb-16">
        <header>
            <p class="text-[10px] font-black uppercase tracking-widest text-gray-500">Admin Research / Recorded Evidence</p>
            <h1 class="mt-2 text-2xl font-black uppercase tracking-tight text-[#383838] sm:text-3xl">ML Analytics</h1>
            <p class="mt-4 rounded-2xl border border-blue-200 bg-blue-50 p-4 text-sm leading-6 text-blue-800">Recorded research evaluation results. These values are not recalculated from current LMS activity. All tables read saved, hash-verified artifacts.</p>
        </header>
        @if(!$report)
            <p role="alert" class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800">Verified recorded research artifacts are unavailable. Contact the administrator.</p>
        @else
            @php
                $strategyLabels = ['none' => 'None', 'class_weight' => 'Balanced class weights', 'random_over' => 'RandomOverSampler', 'smote' => 'SMOTE'];
                $metricLabels = ['recall_sensitivity' => 'Recall', 'f1' => 'F1', 'balanced_accuracy' => 'Balanced accuracy', 'roc_auc' => 'ROC-AUC'];
            @endphp
            <nav aria-label="Research evidence sections" class="flex flex-wrap gap-2 text-xs font-bold text-gray-700">
                @foreach(['baseline' => 'Six-model baseline', 'imbalance' => 'Imbalance comparison', 'tuning' => 'SVM tuning', 'final-candidate' => 'Final candidate', 'limitations' => 'Limitations'] as $anchor => $label)
                    <a href="#{{ $anchor }}" class="rounded-xl border border-gray-200 bg-white px-3 py-2 hover:bg-gray-50 focus-visible:ring-2 focus-visible:ring-gray-500">{{ $label }}</a>
                @endforeach
            </nav>
            <section aria-labelledby="cohort-title">
                <h2 id="cohort-title" class="text-base font-black text-gray-900">Final temporal ML cohort</h2>
                <p class="mb-4 mt-2 text-sm text-gray-600">The evaluated research cohort, not total LMMS enrollment. Student groups are separated across the fixed training and holdout partitions.</p>
                <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach(['rows' => 'Genuine students', 'at_risk' => 'At-Risk', 'not_at_risk' => 'Not At-Risk', 'train' => 'Training', 'test' => 'Fixed holdout'] as $key => $label)
                        <div class="min-w-0 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm"><dt class="text-[10px] font-black uppercase tracking-wider text-gray-600">{{ $label }}</dt><dd class="mt-2 text-2xl font-black tabular-nums text-gray-900">{{ $report['cohort'][$key] }}</dd></div>
                    @endforeach
                </dl>
            </section>
            <p class="rounded-2xl border border-gray-200 bg-white p-4 text-sm leading-6 text-gray-600">Positive class: At-Risk. Training CV means and population SD describe five saved validation folds within training. SD is descriptive, not a confidence interval. Holdout metrics describe the same fixed genuine holdout throughout. SVM ROC-AUC uses decision scores, not calibrated probabilities.</p>

            <section id="baseline" aria-labelledby="baseline-title" class="scroll-mt-24 space-y-4">
                <div><p class="text-[10px] font-black uppercase tracking-widest text-gray-500">01 / Baseline</p><h2 id="baseline-title" class="mt-1 text-xl font-black text-gray-900">Six-Model Baseline</h2><p class="mt-2 text-sm text-gray-600">Six fixed models with no imbalance strategy. Source: <code class="break-all text-xs">oop-temporal-baseline-v1/manifest.json</code></p></div>
                <h3 class="text-sm font-black text-gray-800">Baseline &mdash; recorded holdout metrics</h3>
                @include('research-ml.metrics-table', ['metricRows' => $report['baseline'], 'metricScope' => 'Baseline holdout', 'titleColumn' => 'Model'])
                <h3 class="text-sm font-black text-gray-800">Baseline &mdash; training CV means</h3>
                @include('research-ml.metrics-table', ['metricRows' => $report['baseline_cv'], 'metricScope' => 'Baseline training CV mean', 'titleColumn' => 'Model'])
                <details class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <summary class="cursor-pointer text-sm font-bold text-gray-800">Baseline &mdash; recorded CV population standard deviations</summary>
                    <div class="mt-4">@include('research-ml.metrics-table', ['metricRows' => $report['baseline_sd'], 'metricScope' => 'Baseline CV population SD', 'titleColumn' => 'Model'])</div>
                </details>
            </section>

            <section id="imbalance" aria-labelledby="imbalance-title" class="scroll-mt-24 space-y-4">
                <div><p class="text-[10px] font-black uppercase tracking-widest text-gray-500">02 / Class Imbalance</p><h2 id="imbalance-title" class="mt-1 text-xl font-black text-gray-900">SVM Imbalance Comparison &mdash; Untuned</h2><p class="mt-2 text-sm text-gray-600">Four recorded strategies with the original SVM parameters (C=1, gamma=scale). These precede bounded tuning. Source: <code class="break-all text-xs">oop-temporal-imbalance-v1/manifest.json</code></p></div>
                @php($svmHoldout = collect($report['imbalance'])->mapWithKeys(fn($row) => [$strategyLabels[$row['strategy']] => $row['holdout']])->all())
                <h3 class="text-sm font-black text-gray-800">Untuned SVM &mdash; recorded holdout metrics</h3>
                @include('research-ml.metrics-table', ['metricRows' => $svmHoldout, 'metricScope' => 'Untuned SVM holdout', 'titleColumn' => 'Strategy'])
                <details class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <summary class="cursor-pointer text-sm font-bold text-gray-800">Untuned SVM &mdash; training CV means and population SD</summary>
                    @foreach(['cv' => 'Training CV mean', 'cv_sd' => 'CV population SD'] as $key => $label)
                        <h3 class="mb-3 mt-4 text-sm font-bold text-gray-800">{{ $label }}</h3>
                        @include('research-ml.metrics-table', ['metricRows' => collect($report['imbalance'])->mapWithKeys(fn($row) => [$strategyLabels[$row['strategy']] => $row[$key]])->all(), 'metricScope' => 'Untuned SVM '.$label, 'titleColumn' => 'Strategy'])
                    @endforeach
                </details>
                <details class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <summary class="cursor-pointer text-sm font-bold text-gray-800">Complete 22-combination research results</summary>
                    <p class="mt-3 text-sm text-gray-600">All supported model/strategy comparisons, including the four SVM rows above. Deltas and fold details remain in <code class="break-all text-xs">ml/results/oop-temporal-imbalance-v1/comparison.json</code>.</p>
                    @foreach(['holdout_metrics' => 'Recorded holdout', 'cv_mean_metrics' => 'Training CV mean', 'cv_std_metrics' => 'CV population SD'] as $key => $label)
                        <h3 class="mb-3 mt-5 text-sm font-bold text-gray-800">{{ $label }}</h3>
                        @include('research-ml.metrics-table', ['metricRows' => collect($report['imbalance_all'])->mapWithKeys(fn($row) => [ucwords(str_replace('_', ' ', $row['algorithm'])).' / '.$strategyLabels[$row['strategy']] => $row[$key]])->all(), 'metricScope' => 'Complete imbalance '.$label, 'titleColumn' => 'Model / Strategy'])
                    @endforeach
                    <p class="mt-4 text-xs font-bold text-gray-700">Unsupported native class-weight combinations (not fitted):</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5 text-xs text-gray-600">@foreach($report['unsupported_combinations'] as $row)<li>{{ ucwords(str_replace('_', ' ', $row['algorithm'])) }}: {{ $row['reason'] }}</li>@endforeach</ul>
                </details>
            </section>

            <section id="tuning" aria-labelledby="tuning-title" class="scroll-mt-24 space-y-4">
                <div><p class="text-[10px] font-black uppercase tracking-widest text-gray-500">03 / Bounded Search</p><h2 id="tuning-title" class="mt-1 text-xl font-black text-gray-900">SVM Hyperparameter Tuning &mdash; Training CV Only</h2><p class="mt-2 text-sm text-gray-600">All 12 recorded configurations; 60 saved fold fits. Values are saved means &plusmn; population SD. No holdout metrics were used for this search table.</p><p class="mt-1 text-xs text-gray-500">Source: <code class="break-all">oop-temporal-svm-tuning-v1/cv-search-results.json</code></p></div>
                <div role="region" aria-label="Twelve SVM training CV configurations" tabindex="0" class="overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-sm focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-gray-500">
                    <table class="w-full min-w-[1000px] text-left text-sm">
                        <caption class="sr-only">Twelve recorded SVM configurations, training CV mean and population SD</caption>
                        <thead class="bg-gray-50 text-[10px] font-black uppercase tracking-wider text-gray-600"><tr><th scope="col" class="px-4 py-3">Strategy</th><th scope="col" class="px-4 py-3">C</th><th scope="col" class="px-4 py-3">Gamma</th>@foreach($metricLabels as $label)<th scope="col" class="whitespace-nowrap px-4 py-3">CV {{ $label }}</th>@endforeach<th scope="col" class="px-4 py-3">Recorded selection</th></tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($report['tuning'] as $configuration)
                                <tr data-configuration="{{ $configuration['configuration_id'] }}" class="align-top hover:bg-gray-50">
                                    <th scope="row" class="px-4 py-3 font-bold text-gray-900">{{ $strategyLabels[$configuration['strategy']] }}</th><td class="px-4 py-3 tabular-nums">{{ $configuration['parameters']['C'] }}</td><td class="px-4 py-3">{{ $configuration['parameters']['gamma'] }}</td>
                                    @foreach($metricLabels as $metricName => $label)<td class="whitespace-nowrap px-4 py-3 tabular-nums text-gray-700">@include('research-ml.metric-value', ['value' => $configuration['cv_mean_metrics'][$metricName]]) &plusmn; @include('research-ml.metric-value', ['value' => $configuration['cv_std_metrics'][$metricName]])</td>@endforeach
                                    <td class="px-4 py-3">@if($report['tuning_selection']['strategies'][$configuration['strategy']]['configuration_id'] === $configuration['configuration_id'])<span class="inline-flex rounded-full bg-green-50 px-3 py-1 text-xs font-bold text-green-800">{{ $configuration['strategy'] === 'smote' ? 'Selected final candidate' : 'Selected tuned comparator' }}</span>@else<span class="text-xs text-gray-500">Compared</span>@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <details class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <summary class="cursor-pointer text-sm font-bold text-gray-800">Recorded selection policy</summary>
                    <dl class="mt-4 space-y-3 text-sm leading-6 text-gray-600">
                        <div><dt class="font-bold text-gray-800">Information used</dt><dd>{{ $report['selection_policy']['information'] }}</dd></div>
                        <div><dt class="font-bold text-gray-800">Specificity guard</dt><dd>{{ $report['selection_policy']['specificity_guard'] }}</dd></div>
                        <div><dt class="font-bold text-gray-800">Metric priority</dt><dd>{{ implode(' / ', $report['selection_policy']['priority']) }}</dd></div>
                        <div><dt class="font-bold text-gray-800">Practical similarity band</dt><dd>{{ $report['selection_policy']['practical_similarity_band'] }} metric units</dd></div>
                        <div><dt class="font-bold text-gray-800">Stability priority</dt><dd>{{ implode(' / ', $report['selection_policy']['stability_priority']) }}</dd></div>
                        <div><dt class="font-bold text-gray-800">Tie break</dt><dd>{{ $report['selection_policy']['tie_break'] }}</dd></div>
                        <div><dt class="font-bold text-gray-800">Accuracy used for selection</dt><dd>{{ $report['selection_policy']['accuracy_used_for_selection'] ? 'Yes' : 'No' }}</dd></div>
                    </dl>
                    <p class="mt-4 text-xs text-gray-500">Source: <code class="break-all">oop-temporal-svm-tuning-v1/selection-policy.json</code>. Similarity bands explain why a selected configuration need not have the highest value in every column. Both strategy choices were locked before their holdout evaluations.</p>
                </details>
            </section>

            <section id="final-candidate" aria-labelledby="final-title" class="scroll-mt-24 space-y-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                <div><p class="text-[10px] font-black uppercase tracking-widest text-gray-500">04 / Selected Candidate</p><h2 id="final-title" class="mt-1 text-xl font-black text-gray-900">Final selected research candidate</h2></div>
                <p class="text-sm font-bold text-gray-800">RBF Support Vector Machine + SMOTE &middot; C = {{ $report['final']['parameters']['C'] }} &middot; gamma = {{ $report['final']['parameters']['gamma'] }}</p>
                <p class="text-sm leading-6 text-gray-600">Selected primarily for training-only CV minority recall, F1 and balanced accuracy. No universal-optimality claim. Balanced-weight SVM remains the principal non-resampling comparator and achieved the same holdout confusion matrix.</p>
                <p class="text-xs text-gray-500">Source: <code class="break-all">oop-temporal-final-candidate-v1/metrics.json</code></p>
                @include('research-ml.cv-holdout-table', ['candidateMetrics' => $report['final'], 'comparisonTitle' => 'Final SMOTE candidate CV and holdout metrics'])
                <h3 class="text-sm font-black text-gray-800">Saved holdout confusion matrix</h3>
                @php($cm = $report['confusion_matrix']['matrix'])
                <div role="region" aria-label="Final candidate holdout confusion matrix" tabindex="0" class="overflow-x-auto rounded-xl border border-gray-200">
                    <table class="w-full min-w-[360px] text-center text-sm">
                        <caption class="p-3 text-left text-xs text-gray-600">Actual rows / predicted columns. Source: <code class="break-all">oop-temporal-final-candidate-v1/confusion-matrix.json</code></caption>
                        <thead class="bg-gray-50 text-xs text-gray-600"><tr><th scope="col" class="p-3">Actual / Predicted</th><th scope="col" class="p-3">Not At-Risk</th><th scope="col" class="p-3">At-Risk</th></tr></thead>
                        <tbody class="divide-y divide-gray-100"><tr><th scope="row" class="p-3 text-xs text-gray-600">Not At-Risk</th><td class="p-3 tabular-nums">TN = {{ $cm[0][0] }}</td><td class="p-3 tabular-nums">FP = {{ $cm[0][1] }}</td></tr><tr><th scope="row" class="p-3 text-xs text-gray-600">At-Risk</th><td class="p-3 tabular-nums">FN = {{ $cm[1][0] }}</td><td class="p-3 tabular-nums">TP = {{ $cm[1][1] }}</td></tr></tbody>
                    </table>
                </div>
                <div class="border-t border-gray-100 pt-5">
                    <h3 class="text-base font-black text-gray-900">Tuned balanced-class-weight comparator</h3>
                    <p class="mt-2 text-sm font-bold text-gray-800">RBF SVM + balanced class weights &middot; C = {{ $report['comparator']['parameters']['C'] }} &middot; gamma = {{ $report['comparator']['parameters']['gamma'] }}</p>
                    <p class="mt-2 text-sm leading-6 text-gray-600">This tuned comparator is distinct from the untuned C=1 imbalance comparison. It avoids interpolated training samples. The same holdout confusion matrix does not establish SMOTE superiority.</p>
                    <p class="mb-4 mt-2 text-xs text-gray-500">Source: <code class="break-all">oop-temporal-final-candidate-v1/comparator-metrics.json</code></p>
                    @include('research-ml.cv-holdout-table', ['candidateMetrics' => $report['comparator'], 'comparisonTitle' => 'Tuned balanced-class-weight comparator CV and holdout metrics'])
                </div>
            </section>

            <details class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                <summary class="cursor-pointer text-sm font-bold text-gray-800">Frozen predictor scope</summary>
                <div class="mt-4 grid gap-6 md:grid-cols-2">
                    <div><h2 class="text-base font-black text-gray-900">Final predictors</h2><ol class="mt-3 list-inside list-decimal space-y-2 text-sm text-gray-600">@foreach($report['predictors'] as $name)<li>{{ ucwords(str_replace('_', ' ', $name)) }}</li>@endforeach</ol></div>
                    <div><h2 class="text-base font-black text-gray-900">Excluded / unavailable in scalar X</h2><ul class="mt-3 list-inside list-disc space-y-2 text-sm text-gray-600">@foreach($report['features']['excluded_predictors'] as $name)<li>{{ ucwords(str_replace('_', ' ', $name)) }} &mdash; excluded</li>@endforeach @foreach($report['features']['excluded_all_missing'] as $name)<li>{{ ucwords(str_replace('_', ' ', $name)) }} &mdash; all missing in cohort</li>@endforeach<li>Topic JSON &mdash; scalar encoding pending</li></ul></div>
                </div>
            </details>
            <aside id="limitations" aria-labelledby="limitations-title" class="scroll-mt-24 space-y-3 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm leading-6 text-amber-900 sm:p-6">
                <h2 id="limitations-title" class="text-lg font-black">Research limitations</h2>
                <ul class="list-disc space-y-2 pl-5">
                    <li>108 real students from two OOP classes: 86 training / 22 holdout. Only five At-Risk students are in holdout; each changes recall by 20 percentage points.</li>
                    <li>36/37 At-Risk labels represent verified later nonparticipation; only one represents below-70 performance. This combined research-defined endpoint is not validated failing-grade prediction.</li>
                    <li>Repeated holdout inspection occurred across earlier studies. This holdout is not fresh independent confirmation.</li>
                    <li>SMOTE was training-only: inside training folds and the final training fit. Validation and holdout remained genuine. No synthetic FPROG records were used.</li>
                    <li>The same training folds were used for configuration selection and CV reporting; no nested CV or confidence-interval claim.</li>
                    <li>No external validation has been performed. These small-cohort results do not establish generalization or deployment readiness.</li>
                </ul>
            </aside>
        @endif
    </div>
</x-app-layout>
