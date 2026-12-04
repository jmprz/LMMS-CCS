# Prospective quiz-first collection — procedure, not an executed workflow

The technical baseline is `docs/prospective-supervised-collection-spec.md`.
Its four sidecar tables/services are proposed, not installed. First review and
authorize their implementation and the class-specific protocol. This directory
does not implement migrations, enroll students or create a quiz.

1. **Record authority and scope.** Record the class/protocol approval reference,
   responsible researcher, assessment comparability and permitted use. The 70%
   gte direction is established by the current instruction; do not invent remaining
   participant or assessment authority. Keep this research endpoint distinct from
   an institutional final-grade criterion or recommendation threshold.
2. **Select participants explicitly.** Verify enrollment, eligibility and valid
   consent/protocol authorization. Do not copy the active class roster wholesale.
   Freeze consent effective/recorded times and source references; pending or
   unknown is not consent. Existing OOP permission is assessment/cohort-specific.
3. **Preregister one future required quiz per class.** Use its actual class-owned
   ID, assessment version, verified scoring maximum, opening/closing schedule and
   required-participation basis. Opening must be after a future approved cutoff.
   No actual new dates, quiz IDs, participants or scores are assigned here.
4. **Lock roster and exceptions.** Seal per-participant applicability and documented
   exemptions, with withdrawal, cancellation and postponement handling. Freeze
   retry/attempt selection and grading-completeness rules. Do not select assessments
   after observing their scores. Amendments create audited revisions.
5. **Capture predictors prospectively.** Capture only authorized participants using
   one approved cutoff and the unchanged v5 builder; explicitly project the ten
   numerical fields. Preserve NULL/zero, stable HMAC grouping and source/schema/code
   hashes. Seal a unique private package. Do not drop participants through the newer
   operational gate without an approved sampling rule. Do not use the November
   reporting CSV as X for already-completed September/October outcomes.
6. **Block leakage or missed capture.** Verify no post-cutoff source versions or
   mapped-outcome evidence entered X. A scheduled quiz can be created before cutoff
   if it is unavailable until afterward and no outcome attempt contributes to X.
   A missed cutoff is blocked/rescheduled prospectively, not backdated. Task outcome
   support is deferred because task creation currently acts as first availability.
7. **Collect genuine outcomes normally.** After closure and the approved grading
   point, reconcile valid non-simulated attempts, detail totals, maxima and versions.
   Verify exemptions, withdrawals, cancellations and collection completeness.
   Missing rows alone do not prove nonparticipation; ambiguous cases stay pending.
8. **Run read-only readiness.** A cohort-aware adapter should bind the sealed X and
   evidence hashes and pass an explicit approved policy to
   `ResearchOutcomePolicyService::inspect()`. Do not call official-outcome preview
   as an audit: it writes an import batch. Existing file readiness is not a new
   roster-capture or labeled-export implementation.
9. **Approve and export labels.** Only reviewed rows receive the same 70%/required
   nonparticipation policy. Preserve nonparticipant score=NULL. Store reason and
   evidence privately, not as predictors. Export exactly ten X columns, canonical
   target, stable grouping key and approved cohort/subject metadata. Keep exclusion
   accounting and append-only revisions. Never use SVM outputs or clusters as Y.
10. **Review supervised evaluation separately.** Count real labeled participants,
    student groups, target classes and subject representation. Confirm no duplicated
    endpoint or cross-partition student. Only then authorize the isolated comparison.

No supplied evidence currently permits steps 5–10 for additional historical classes.
The blocker is not the numerical threshold; it is authorization and a verified
predictor-before-outcome observation pair.
