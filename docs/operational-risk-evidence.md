# Local operational evidence policy: observed-learning-v1

This is an operational abstention safeguard, not a change to frozen v5 features,
the research target, historical experiments, roadmap rules or the fitted model.

Laravel normalizes and validates the ten inputs, then abstains before invoking
Python unless at least one of these existing v5 semantics establishes evidence:

- A non-null quiz average, task average or reading average, including a genuine
  zero: these require an observed scored assessment or duration record.
- A positive quiz-attempt count, late-submission count, materials-accessed count,
  material-session count, reading total or class activity-event count.
- A positive submission rate, which requires an actual recorded submission.

Zero submission rate alone does **not** qualify. Null stays null; all legitimate
zeros stay zero in X. No minimum activity threshold or statistical transformation
is introduced. Activity counts retain the existing student/class-scoped event
definition; this policy does not certify comprehension, sufficient model quality,
verified active duration or assessment eligibility. Missing duration may coexist
with a qualifying material-open/session record.

## Python boundary

The existing direct Python research/demo contract is unchanged. Its historical
gate accepts non-null zero submission rate. Laravel therefore deliberately applies
the stricter operational gate **before** that contract. Every operationally
accepted vector also passes Python's evidence gate; validation is not weakened.
Direct CLI use is not the operational decision path and can retain legacy behavior.
The model version, payload structure and frozen pipeline are unchanged.

## Saved results and audit

GET requests reconstruct current indicators without inference or persistence.
Current evidence is labeled separately from the saved status and saved evaluation
timestamp. A current Insufficient Data notice never silently changes an old label.
The studied class context is exactly OOPRG_2A/OOPRG_2B, not an assertion that today's
features reproduce the original October 15 prediction boundary. Other classes
display an experimental/unvalidated warning on class, individual and dashboard views.

Migration `2026_11_06_000001_add_local_risk_evaluation_audit` adds nullable cutoff
and evidence-policy context to operational predictions and a private revision table.
It does not update existing predictions, backfill unknown context or touch outcomes.
Before replacement, the previous status, model, timestamps, source and available
context are archived in the same transaction. Class-row locking serializes writes,
including first inserts. Audit failure rolls back replacement. Revision records
contain no predictor payloads, names, emails or school identifiers; they reference
the existing private operational row and follow its deletion/privacy lifecycle.
No new access endpoints are introduced.

Apply the reviewed migration only to the confirmed local database before using
evaluation. Application requests never run migrations or re-evaluate on GET.
Authorized existing per-student POST/Re-evaluate and Evaluate All Students POST
actions remain the explicit paths. Existing authorization/CSRF/throttling stay intact.

The November 6 audit identified 21 AUTOMATA_4A saved At-Risk results with no
qualifying current evidence. They require review, not automatic rewriting. Current
counts can change as genuine evidence arrives. The same pattern was found in 27
active student-class pairs overall. Other unsupported-subject classifications also
require cautious interpretation. Predictions are not ground-truth outcome labels.

## Local implementation verification (November 6, 2026)

The migration was applied only to confirmed loopback/XAMPP `lmms_ccs_db_prod_1018`.
A non-empty private JSON backup of the operational prediction table and its DDL
was checksum-verified before applying it; no isolated restore test was performed.
An initial MariaDB implicit TIMESTAMP-default incompatibility was corrected using
explicit DATETIME revision fields and resumable column additions. All 165 original
prediction rows were verified unchanged, with zero revision rows and no real-user
re-evaluations. Research outcome/snapshot tables were verified unchanged.

At 22:45:10 UTC+08, the gate accepted 361/455 pairs rather than 388/455. The other
94 abstain; 27 are newly abstaining. This is operational eligibility, not an outcome
label distribution or model-performance result. All 21 AUTOMATA saved At-Risk
cases requiring review remain untouched. Validation: 201 Laravel tests, 14 targeted
Python tests and eight JavaScript tests passed; frozen artifact hashes unchanged.
