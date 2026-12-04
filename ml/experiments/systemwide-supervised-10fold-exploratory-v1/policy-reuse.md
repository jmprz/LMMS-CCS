# Exact OOP policy reuse and limits

## Recorded original rule

References: `ml/tools/export_oop_temporal.php`,
`app/Services/ResearchOutcomePolicyService.php`, and the hash-bound
`storage/app/risk-datasets/oop-temporal-labeled-v1.*` evidence/schema/provenance files.

Original policy: `research-later-academic-v1`; approval reference
`USER-APPROVED-OOP-MAPPED-CONSENTED-ROSTER-20261021`; one mapped later posttest
per class; minimum eligible opportunities 1; assessment type quiz; performance
threshold 70; direction gte; no-participation rule at_risk; equal-opportunity percentage.

1. For a usable score, percentage is `100 * score / total_points`. Compare the
   unrounded percentage: below 70 is At-Risk; at or above 70 is Not At-Risk.
   The original quiz denominator was 20, verified against question/detail totals.
   **Do not hardcode 20 for another quiz**: verify its actual positive maximum,
   point calculation and immutable assessment version.
2. Original outcome attempts were ordered by ID; the latest valid non-simulated
   attempt was selected. No retries existed in the original cohort. The exporter
   checked every observed non-simulated attempt; invalid evidence blocked review
   rather than being discarded and turned into nonparticipation. New retry settings
   must be documented; do not silently switch to best score or drop ambiguous attempts.
3. Original required participation rested on experiment assignment, consent before
   cutoff and explicit mapping to the class posttest, with enrollment verified.
   Active membership or a score by itself did not establish research eligibility.
4. With complete collection and a verified required/eligible opportunity, no valid
   completion can produce At-Risk for confirmed nonparticipation, only after
   checking exemptions, cancellation, withdrawal, record completeness and ambiguity.
   Preserve `risk_reason=nonparticipation` privately and **score=NULL**, not zero.
5. Completed but ungraded, unavailable, unverified, conflicting or invalid evidence
   is indeterminate/manual review, not an automatic fail. Exempt/ineligible
   opportunities do not enter the eligible denominator. No eligible opportunity
   means indeterminate, never nonparticipation risk.
6. General policy supports the mean of eligible opportunity percentages. A confirmed
   required non-completion can contribute zero to that mixed-opportunity aggregation
   only by the explicit policy; missing/ungraded evidence never becomes zero.
   With one posttest, the mean reduces to that quiz's percentage. Preserve **one
   future required quiz per class** for the minimal methodological replication.
   Adding multiple quizzes/tasks or different weighting needs additional review.
7. Require predictor cutoff < outcome first availability, outcome closure within
   the approved later window, and complete evidence by collection/review time.
   No outcome event/opportunity may also contribute to X. Simulated attempts are excluded.

## Historical provenance

OOPRG_2B mapped Quiz 11: opens October 15, 18:00; closes October 16, 01:00.
OOPRG_2A mapped Quiz 9: opens October 16, 20:00; closes October 17, 07:59.
The shared predictor cutoff is October 15, 17:59:59, all Asia/Manila, 2026.
The preserved cohort has 108 genuine students: 37 At-Risk / 71 Not At-Risk;
36 risk labels are later nonparticipation and one is below-threshold performance.

The preserved exemption search found no relevant application-record exceptions
and no supplied offline exemption documents. That is a bounded historical search,
not proof that no exception can exist for a new class or assessment.

## What is reusable unchanged

The percentage formula, gte/equality behavior, null-versus-zero distinctions,
verified nonparticipation requirement, temporal separation, grouping/exclusion
principles and the explicit versioned policy evaluator can be reused for approved
new cohorts. The ten feature definitions remain unchanged and metadata stay out of X.

What is **not** transferable: old participant consent, class/posttest IDs, approval
reference, 53/55 roster sizes, date windows, denominator 20, point/rubric definition,
event provenance or an assumption of comparable assessment difficulty. Those need
their own evidence. The historical exporter/validator are deliberately hard-bound
to OOP; do not edit them to make new cohorts pass.

The adviser's present instruction establishes the 70% methodological direction.
It is not represented as an institutional consent document or implemented cohort
authorization. No environment setting or recommendation threshold is changed.
