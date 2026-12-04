@php
    $studiedContext = \App\Services\OperationalRiskEvidence::studiedContext($monitoringClass->class_code);
    $currentEvidence = isset($currentIndicators['predictors'])
        ? \App\Services\OperationalRiskEvidence::qualifies($currentIndicators['predictors']) : null;
@endphp
<aside class="space-y-2 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-900" aria-label="Evaluation scope and context">
    @if($studiedContext)
        <p><strong>Studied OOP class context.</strong> Current monitoring does not reproduce historical temporal validation.</p>
    @else
        <p><strong>Experimental, unvalidated non-OOP prediction.</strong> This model was studied only in OOPRG_2A and OOPRG_2B. It does not provide validated academic outcomes for this subject.</p>
    @endif
    @if(isset($currentIndicators))
        <p>Current indicators reconstructed at: {{ $currentIndicators['cutoff'] ?? 'Unavailable' }}. They are not the saved evaluation inputs.</p>
    @endif
    @if($currentEvidence === false)
        <p><strong>Current evidence: Insufficient Data.</strong> A zero submission rate alone does not qualify.</p>
        @if(isset($savedResult['evaluated_at']))<p><strong>Review required.</strong> Saved result retained. Explicit re-evaluation archives the previous status before replacement.</p>@endif
    @elseif($currentEvidence === null && isset($savedResult))
        <p>Current evidence unavailable. No new evaluation has been performed.</p>
    @endif
    @if(isset($savedResult['evaluated_at']))
        <p>Saved predictor cutoff: {{ $savedResult['feature_cutoff_at'] ?? 'Not recorded (legacy evaluation)' }}. Evidence policy: {{ $savedResult['evidence_policy_version'] ?? 'Not recorded (legacy evaluation)' }}.</p>
    @endif
</aside>
