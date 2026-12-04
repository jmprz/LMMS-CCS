# Prospective system-wide supervised collection — implementation specification

**Status: PROPOSED / awaiting protocol and implementation approval.**
Prepared November 7, 2026, UTC+08. This document implements nothing and authorizes
no enrollment, capture, outcomes, labels, predictions, migration or training.
All names below prefixed `Prospective` or `prospective_` are proposed, not existing.

## 1. Scope and preserved boundaries

Build a separate, CLI-first collection workflow around existing calculations.
Do not modify the 108-student OOP cohort, its labels/splits, the deployed five-fold
SVM, ten-fold results, operational inference/evidence gate, recommendation access,
the October 3 baseline, or any existing snapshot. Do not auto-enroll active students.

The frozen native v5 schema has eleven core scalars, optional attendance and topic
structures. This specification uses the **existing ten numerical model predictors**
as a separately named projection contract, `prospective-v5-ten-numeric-v1`:

`quiz_avg`, `quiz_attempt_count`, `task_avg`, `submission_rate`,
`late_submission_count`, `materials_accessed`, `material_session_count`,
`reading_total_seconds`, `reading_avg_seconds`, `activity_count`.

Projection value types: `quiz_avg`, `task_avg`, `submission_rate` and
`reading_avg_seconds` are nullable finite numbers; percentages remain 0–100.
`quiz_attempt_count`, `late_submission_count`, `materials_accessed`,
`material_session_count` and `activity_count` are nonnegative integer counts under
the unchanged builder. `reading_total_seconds` is its nonnegative numeric seconds
total. Counts/totals of zero are not substituted for missing averages. The capture
adapter validates rather than clamps malformed values or converts NULL to zero.

No v5 formula or configuration changes are proposed. Store projection/schema/code
hashes separately from `feature_version=v5`. Changes to feature meanings require a
new reviewed feature version, not an amendment to v5. Changes to target meanings
require a separate target-policy version and compatibility review.

## 2. Approval gates — unresolved decisions, not defaults

| Gate | Decision required before implementation/use |
|---|---|
| G1: protocol authority | Authorized classes/population, approval reference/version, responsible researcher and approved internal/external uses |
| G2: consent | Valid consent evidence, participant eligibility, effective timestamps, withdrawal/retention rules; any waiver requires explicit institutional evidence, never inferred consent |
| G3: temporal design | Fixed cutoff versus approved capture-event boundary; allowed capture timing, later assessment window, handling a missed boundary |
| G4: endpoint | Required assessments, individual applicability, scale, threshold, direction, equality, opportunity minimum, aggregation, retries and nonparticipation |
| G5: exceptions | Exemptions, cancelled/postponed assessments, ungraded/unresolved evidence, grading-close date, corrections and review authority |
| G6: dataset/evaluation | Whether classes/subjects can be pooled, duplicate/longitudinal observation policy, group namespace, holdout design and training authorization |

Recommended MVP target support is **only the already implemented semantics of
`research-later-academic-v1`, if approved for the new cohorts**. Do not default its
threshold to 70, reuse recommendation thresholds, or assume OOP approval generalizes.
An official-course-grade endpoint remains a separate workflow. If selected instead,
revise Stage 4 before implementation; do not silently substitute its interpretation.

Generic technical registry development can begin after design approval, but no
cohort activation can proceed without G1–G5. Supervised training remains separately
gated by G6 and actual outcome availability. Approval references record authority;
an application administrator cannot manufacture institutional approval.

## 3. Existing infrastructure and exact reuse boundaries

| Existing file/interface | Reuse | Do not assume |
|---|---|---|
| `StudentRiskFeatureService::build()` and `modelInput()` | Unchanged computation at an explicit cutoff, followed by an exact ordered ten-field allowlist | That a delayed build reconstructs earlier mutable data; that all returned diagnostic fields should be stored |
| `RiskFeatureSchema::groupingKey()` | Existing stable HMAC grouping across student/class/cohort observations | That `APP_KEY` rotation is safe for grouping; never export the key secret |
| `StudentRiskDatasetService` | CSV empty-cell/zero conventions and shared-cutoff patterns | Its operational enrollment selector is an authorized research roster |
| `ResearchSnapshotService` | Consistent read-view, exclusive creation and hashing patterns | Direct invocation selects the proposed cohort or implements the DB/file sealing contract below |
| `research_participants`, `research_groups`, `research_assessments` | Read supporting consent/mapping evidence where valid | Current consent is historical proof, task mappings exist, or creating groups is harmless: groups affect recommendations |
| `ResearchOutcomePolicyService::configurationErrors()` / `inspect(features,bundle,policy)` | Explicit cohort policy validation and aggregate temporal/completeness checks | Global environment configuration is a per-cohort approval; `ready_for_review` authorizes export/training |
| `ResearchOutcomeFileService` | Hash-bound evidence-ingress patterns | It directly accepts the ten-column projection: it currently requires native core columns and uses global policy configuration |
| `OfficialOutcomeService`, `OfficialOutcomeResearchService`, `RiskTargetService` | Separate official-outcome provenance if that endpoint is later approved | Official preview is read-only: `preview()` inserts an import batch |
| `ml/lmms_ml/systemwide_readiness.py` | Group-overlap checks and coverage-report ideas | Its report-local IDs, unlabeled balancing, fixed source hash or task-rate count inference are suitable as a prospective supervised validator |
| `ml/lmms_ml/temporal_dataset.py` | Reference for exclusions and temporal invariants | Its hard-bound 108-row/OOP contract should be relaxed for future data |

Do not call `snapshot()` or save full diagnostic feature payloads by default.
The new canonical artifact stores only the ten required predictors and necessary
metadata. Grade/violation diagnostics and unused attendance/topic fields are not X.

## 4. Minimal schema proposal — one future migration, four sidecar tables

Proposed migration name: `create_prospective_research_registry`. No migration file
is created by this specification. Create tables in the following order; later MVP
stages use the same schema without altering historical research tables.

| Table | Required fields / constraints |
|---|---|
| `prospective_research_cohorts` | UUID ID; cohort/protocol revision; `lab_session_id`; protocol/approval reference; responsible user; cutoff and outcome window; policy JSON/version/SHA-256; required-assessment manifest hash; feature/projection versions and schema hash; status; created/approved actor/time; optimistic `lock_version`. Unique protocol/cohort/class/revision identity. |
| `prospective_research_participants` | ID; cohort FK; private user FK; eligibility state/source; consent state/source and effective/recorded timestamps; enrollment-verification evidence; creation metadata. Unique `(cohort_id,user_id)`. Current state is a convenience projection, not the historical truth. |
| `prospective_research_artifacts` | UUID; cohort FK; kind; revision; parent/superseded artifact FK; private storage key; content and manifest SHA-256; schema/code hashes; cutoff; row count; creator and sealed timestamp. Unique `(cohort_id,kind,revision)`. Append-only once registered. |
| `prospective_research_audit_events` | ID; cohort FK; optional participant/artifact FK; event type; actor; effective and recorded timestamps; source reference/hash; validated event payload; idempotency key. Append-only, no updates to prior events. |

Use UTC instants with explicitly retained display timezone/precision. The adapter
must convert to the unchanged builder/policy timestamp contract consistently.
Use explicit datetime definitions compatible with the local MariaDB version;
avoid implicit multi-TIMESTAMP defaults and generated FK names exceeding 64 chars.

Required-assessment mapping, frozen roster and participant/opportunity applicability
matrices are private, schema-validated immutable artifacts. This avoids adding
dedicated requirements/eligibility tables in the first version. Mapping entries
must resolve to real quizzes/tasks owned by the cohort class by outcome verification;
an unbound planned task is allowed only under the explicitly approved deferred
binding procedure below. JSON references are not permission to omit referential
validation or source-version evidence.

No cascade deletion of audit history is the default proposal. Institutional
withdrawal/retention/erasure rules must approve the final deletion design before
migration review. Append-only does not override those obligations.

Artifact records reference existing user/class records privately. Research CSVs
must never contain raw user IDs, school IDs, names, emails or private consent sources.

## 5. Authorization and state transitions

Proposed MVP application roles, subject to G1/G2 approval:

- Existing admin: register protocol evidence, approve/activate cohorts, seal export
  approval and review authorized amendments. This is not institutional approval by itself.
- Assigned class professor: propose the class roster/mappings, submit verified
  consent/applicability evidence and review outcomes for their class only.
- Student: no cohort-management, third-party evidence or export access. Self-consent
  UI is out of MVP scope unless the protocol explicitly requires it.
- Scheduled/CLI capture: authenticated research operator identity or narrowly scoped
  service principal; command-line access alone does not bypass cohort authority.

If separation of proposer and approver is required, activation/export must reject
the same actor. Resolve this institutionally before implementing those actions.
Do not change the users role schema or existing professor/admin permissions.

Lifecycle: `draft -> approved -> roster_locked -> features_sealed -> outcomes_review
-> export_approved -> closed`. Terminal/blocking states: `cancelled`, `missed_cutoff`,
`blocked_review`. Every transition is authorized and audited, with optimistic locking.
An invalid transition makes no change. Stage retry uses an explicit idempotency key.

Protocol, roster, mapping, policy and cutoff are locked before collection. A change
after locking creates a reviewed revision/amendment; it never rewrites an earlier
sealed package or authorizes a retrospectively convenient cutoff/assessment.

## 6. MVP implementation stages

### Stage 1 — Authorized cohort registration

**Proposed component:** `ProspectiveCohortService`; CLI/admin integration only after
approval. Reuse existing class ownership relationships, audit patterns and
`ResearchOutcomePolicyService::configurationErrors()` with the explicit policy.

**Tables/migration:** shared migration; cohort and audit-event tables. No updates
to `research_groups`, recommendation switches or global target configuration.

**Input:** class reference; protocol document/reference/revision; approval actor/time;
target family/version/parameters; planned cutoff/window; projection hash; mapping
manifest with real quiz mappings or approved planned-task definitions, class ownership,
first availability, closure, version and individual requiredness basis.
No implicit population selection or default threshold.

**Output:** a versioned cohort ID in `draft`, then `approved` after all applicable
gates pass; policy/mapping hashes and audit events. Cohort approval is not training approval.

**Task availability decision:** quizzes support preregistered IDs with future
`published_at`/`expires_at`. Tasks currently have creation/deadline timestamps, no
separate approved release boundary; a task created before cutoff is not a later
opportunity merely because its deadline is later. Smallest initial scope is mapped
quizzes. Task outcomes require G3/G4 approval of a locked planned-task definition
(protocol opportunity UUID, class, content/rubric/maximum/version hash), followed
by atomic task creation and audited binding after cutoff, before the new task is
committed/visible to students. A new binding artifact references the locked planned
manifest; it does not overwrite it. Absence of submissions cannot prove that nobody
accessed an already-visible task, and the present schema provides no universal
first-access proof. Consequently task capture/binding is a separately approved
extension beyond quiz-first MVP. Unbound or discrepant planned tasks block verification.
Do not backdate a task or retrospectively choose a task based on scores. If the
institution instead requires advance-created scheduled-release tasks, that is a
separately scoped application/schema design before enabling task outcomes.

**Failure/rollback:** validate before activation; one DB transaction for the registry
and audit write; stale revision, invalid window or missing authority leaves the
cohort inactive. An approved amendment creates a new revision, not an in-place policy edit.

**Tests/acceptance:** reject unauthorized class ownership, missing protocol reference,
invalid transitions, missing policy values, mismatched quiz/task class and concurrent
revision edits. Accept only an explicitly authorized class and policy; no student
or recommendation records are created as a side effect.

### Stage 2 — Participant eligibility and consent verification

**Proposed component:** `ProspectiveParticipantService`. Read existing enrollment
and consent structures as evidence; never bulk-copy all active students as eligible.

**Tables/migration:** participant and audit-event tables; roster/eligibility artifacts
in the artifact table. No additional migration and no intervention-group writes.

**Input:** explicit selected user/class membership; eligibility/consent source;
effective and recorded times; approved per-participant required-assessment matrix;
exemptions and source references. Pending, declined and withdrawn states are not consent.

Consent manifest contract per participant: private participant reference,
eligibility state/basis, consent state, effective/recorded times, verifier and
document hash/reference. Applicability contract per participant/opportunity:
stable planned/actual opportunity key, required flag, eligible/ineligible/unknown
state, exemption reference if applicable, verification actor/time and source hash.
Unknown verification is not a false absent/completion state. Planned-task entries
must later receive the controlled binding described in Stage 1.

**Output:** locked roster and applicability artifact revisions, their hashes and
aggregate eligibility/exclusion counts. A snapshot of consent as of cutoff is distinct
from later current status. Later changes append events; frozen roster files remain intact.

**Failure/rollback:** duplicates, unresolved identities, absent evidence or late consent
block inclusion. Commit roster registration and audit events together. Withdrawal
does not overwrite the capture: apply the approved use/retention rule to subsequent
exports, with an auditable exclusion/revision. Do not invent consent or waiver timestamps.

**Tests/acceptance:** no auto-enrollment; exact unique participant/class grain;
consent/eligibility effective by cutoff; pending/declined excluded; enrollment changes
do not rewrite frozen eligibility; other-class professor cannot read or modify it.

### Stage 3 — Immutable ten-predictor capture

**Proposed component:** `ProspectiveCaptureService`. Reuse unchanged
`StudentRiskFeatureService::build()`/`modelInput()`, `RiskFeatureSchema::groupingKey()`
and the established consistent-read/exclusive-file patterns, not the all-enrollment exporter.

**Tables/migration:** artifact/audit tables; cohort state transition. No changes to
`student_feature_snapshots` or any source-record tables.

**Input:** approved cohort revision, locked roster/applicability hashes and approved
cutoff. Use exactly the selected participants, one shared cutoff and the ordered ten
columns. Record the HMAC key namespace/version without its secret. Keep the approved
grouping namespace stable across cohorts; do not rotate an application key as a research shortcut.

**Output:** private feature CSV plus manifest and dependency provenance. Manifest
records requested/actual capture/read-view times, cutoff/timezone, v5 and projection
versions, code/schema hashes, row/class/student counts and roster/policy bindings.
Dependency provenance records source identities/versions, relevant event/update
timestamps and source content hashes only for the ten predictors. Completeness and
opportunities remain metadata. No imputation, operational evidence-based exclusion,
future outcome fields or excluded diagnostic predictors.

**Temporal acceptance:** the read view and row timestamps must establish that no
post-cutoff source/version was used. Mutable task deadlines/points and grades require
explicit dependency checks. If the unchanged builder cannot establish a valid
as-of value, abort/review rather than silently filter/recalculate with new semantics.
Do not reconstruct a missed historical boundary without independently verified
source versions. No automatic backdating or moving the cutoff after seeing outcomes.

**Failure/rollback:** stage files privately with exclusive creation; validate and flush,
seal in a unique same-volume directory, then register completion atomically in a DB
transaction with its audit event. DB and filesystem are not one atomic transaction:
unregistered sealed files are orphans, never exportable, pending explicit reconciliation.
Failed/staged packages lack completion registration; never overwrite or auto-resume them.
No existing sealed files are removed during cleanup. Reject duplicate completion keys.

**Tests/acceptance:** NULL remains empty and zero remains numeric zero; all ten names,
types/order and hashes match; no simulated quiz attempts; shared cutoff; no future
events or future source versions; crash/collision/orphan handling; all approved rows
accounted for or capture blocked; later membership/source changes cannot alter sealed X.

### Stage 4 — Later outcome evidence verification

**Proposed component:** `ProspectiveOutcomeVerificationService`. Reuse
`ResearchOutcomePolicyService::inspect(features,bundle,explicitPolicy)`; do not
enable/change global config. Reuse the file-evidence hash-binding patterns.

**Tables/migration:** append outcome-evidence artifacts and review audit events;
cohort enters `outcomes_review`. No new migration; no writes to official grade tables
for the research endpoint. The separate official-outcome import is not readiness.

**Input:** sealed X/roster/policy/mapping hashes; completed later assessment window;
verified participant applicability and exemptions; non-simulated scored quiz attempts
or actual task submissions/grade evidence; event and grading/recording timestamps;
retry/version choice and confirmation of collection completeness.

**Output:** versioned private evidence bundle with four distinguishable states:
no eligible opportunity; completed usable evidence; verified required non-completion;
unavailable/ungraded/unverified evidence. Unknown/exempt/conflicting cases receive
explicit review/exclusion reasons, not invented scores. Preserve source IDs and
raw outcome values privately, outside predictor/export X.

**Failure/rollback:** outcome first availability must be after cutoff, closure within
the approved window, and collection/grading complete by approved review time. Reject
predictor/outcome opportunity reuse and cross-row event reuse. Missing attempts alone
cannot prove nonparticipation. Corrections create a superseding evidence revision.
Audit/registration failure leaves the prior version authoritative; no automatic labels.

**Tests/acceptance:** score zero versus unknown, nonparticipation proof, exemptions,
cancelled/postponed mappings, ungraded results, invalid maxima, retry selection,
post-cutoff chronology, explicit policy identity, event reuse and correction history.
No ready flag is produced by coercing unverified eligibility flags to true.

### Stage 5 — Leakage-safe labeled export

**Proposed component:** `ProspectiveDatasetExportService` and a new prospective
contract validator. Do not relax the frozen OOP Python validator or repurpose
`RiskLabelDatasetService::export()` for a different ground-truth construct.

**Tables/migration:** append labeled-export artifact and approval audit events.
No additional migration. Separate export authorization is required after readiness.

**Input:** exact sealed feature/evidence versions, protocol/policy and approved
export roster; current withdrawal/use restrictions interpreted under the protocol.
Global duplicate and leakage checks must pass across all cohorts to be combined.

**Output CSV contract:** exactly the ten numeric X fields listed in section 1;
`academic_risk_status` in `{at_risk,not_at_risk}`; `student_group_key` for grouping;
`cohort_id`, approved pseudonymous class/subject category, `feature_cutoff_at`,
`feature_version`, `projection_version` and `target_policy_version` as metadata only.
Missing predictors remain empty, counts remain numeric, and no imputation is applied.
Use a manifest allowlist to define X explicitly, never every numeric CSV column.

Private exclusion/provenance artifacts account for every original roster row without
publishing identities, consent, outcome scores, event IDs, risk reasons or source
references in X. Keep target evidence separate even though Y necessarily derives
from later records. Exclude indeterminate cases from labeled output with documented reasons.

**Policy reuse detail:** the existing evaluator is private and `inspect()` returns
aggregate counts. Validate the whole bundle once for cross-row duplicate/leakage
checks, then a new adapter may call `inspect()` on each already-validated row/context
with the same explicit policy and map its unique result bucket to Y. Do not copy
threshold logic or expose/change the frozen private method. Totals must reconcile
with the full-bundle inspection. Exemption/review reasons come from verified artifacts.

**Failure/rollback:** no export on an unapproved or incompatible target definition,
hash mismatch, duplicate grain/event or unresolved timing. Use exclusive revisioned
files and the sealing contract from Stage 3. Idempotent re-request returns the same
registered artifact only for identical inputs; changed inputs require a new revision.

**Tests/acceptance:** exact X allowlist; class/group/consent/outcome metadata never
becomes X; no identity leakage; global/per-row policy results reconcile; no fabricated
labels; canonical nonparticipation has NULL score in private evidence unless an
explicit mixed-opportunity aggregation defines a contribution. Training remains disabled.

### Stage 6 — Group-aware supervised training readiness

**Proposed component:** `ProspectiveTrainingReadinessService` or isolated Python
file-only validator. Reuse grouping/coverage test concepts; do not invoke any estimator.

**Tables/migration:** none. Read only registered sealed artifacts. Readiness must not
persist audit events, imports, predictions, snapshots, labels or files by default.
Saving a report, if needed, is a separate explicit artifact action, not inspection.

**Input:** approved export/hash/schema/policy; all grouped observations; a proposed
evaluation design. Group every observation of the same student across classes, dates
and cohorts together. Reject repeated outcome events unless an approved longitudinal
sampling design explicitly resolves them; grouping alone does not prevent duplicated endpoints.

**Output:** counts of real labeled rows/unique students/classes, balance and missingness,
group overlap checks and candidate-fold feasibility. Report per-fold minority and
majority groups/rows, class representation and any all-missing training columns.
No accuracy/precision/recall/F1 or training authorization is inferred from readiness.

**Ten-fold criterion:** use outcome-stratified grouped folds only after actual labels
exist; require at least ten minority student groups in the intended CV population
as a necessary screen, then verify realized folds contain both classes, no student
overlap, and adequate counts under the approved evaluation plan. This screen is not
a universal sample-size justification. With an outer holdout, assess the remaining
training groups, not all dataset groups. Never substitute ungrouped splitting.

**Failure/alternatives:** report infeasible folds honestly. Fewer grouped folds,
temporal held-out cohorts or exploratory class-held-out validation require review;
none is selected automatically. Class/subject generalization and minority-count
limitations remain visible even when folds are technically valid. Any future learned
preprocessing/resampling must fit only within training partitions.

**Tests/acceptance:** repeated students in multiple cohorts stay together, insufficient
minority groups block ten-fold claims, realized fold classes checked, no outcome
stratification invented for unlabeled rows, zero writes and zero fit/predict calls.

## 7. Cross-stage invariants and data contracts

- Capture grain: cohort revision + participant + class + cutoff. Combining exports
  must enforce the approved observation/endpoint policy, not simply concatenate CSVs.
- Eligibility and consent evidence must be effective by cutoff; later verification
  cannot backdate participation. If late verification is permissible, its documentary
  basis and recorded/effective distinction must be approved and auditable.
- `cutoff < outcome first availability <= outcome closure`; grading/recording can be
  later but must be known by the approved collection/review point. No grading delay
  silently becomes a score of zero.
- All participants, mappings, policies, snapshots and evidence are hash/version bound.
  Class membership today never substitutes for the frozen eligibility roster.
- Readiness is not preview/commit. In particular, do not call `OfficialOutcomeService::preview()`
  because it writes `academic_outcome_imports`.
- No pipeline calls from collection/export into `RiskPredictionService`, Python SVM,
  `LocalRiskMonitoringService`, recommendation generation or historical retagging.
- Reports are aggregate and privacy reduced. HMAC grouping is pseudonymization, not
  irreversible anonymity. Private crosswalks/evidence require scoped access.
- Policy changes do not silently relabel earlier rows. Existing exports retain their
  original policy/hash; revoke future use through a reviewed event if necessary.

## 8. Phased adviser/implementation checklist

### Review gate — before code or migrations

- [ ] Approve G1–G6 decisions or explicitly identify stages that remain blocked.
- [ ] Approve the four-table sidecar design, deletion/retention policy and actor permissions.
- [ ] Confirm no new intervention groups or recommendation eligibility changes.
- [ ] Approve precise cutoff capture/recovery rules and individual applicability evidence.
- [ ] Confirm one target-policy family and class-comparability assumptions.
- [ ] Confirm projection hash, HMAC namespace management and privacy/export contract.

### Implementation authorization — future work only

- [ ] Implement migration/models and Stage 1–2 services in an isolated test database.
- [ ] Review generated SQL, FK names, temporal types, unique constraints and backup/restore plan.
- [ ] Implement capture/sealing; test crashes, concurrency, late jobs and source mutations.
- [ ] Implement verified later-evidence ingestion without default target parameters.
- [ ] Implement explicit export approval and prospective schema validator.
- [ ] Implement read-only grouped readiness and infeasibility reporting.
- [ ] Run relevant Laravel/Python tests; compare frozen model/data/result/source hashes.
- [ ] Review an end-to-end fake test fixture, clearly separate from research observations.

### Real cohort collection — after protocol and deployment review

- [ ] Register approved classes and explicitly selected/consented participants.
- [ ] Lock the roster, policy and required-assessment applicability before the boundary.
- [ ] Capture and seal X prospectively; do not reconstruct an unverified missed cutoff.
- [ ] Collect later evidence through normal LMS workflows; review exemptions and grading completeness.
- [ ] Run read-only readiness/leakage checks and resolve documented ambiguities.
- [ ] Approve and seal a new privacy-preserving labeled export with exclusion accounting.
- [ ] Review grouped evaluation feasibility and authorize training separately.

No box above is completed merely because the existing 455-row descriptive report,
unlabeled ten-fold readiness package or historical 108-row OOP experiment exists.

## 9. Proposed deliverables after implementation approval

New cohort/participant/capture/outcome/export/readiness services and corresponding
tests, four sidecar models, one reviewed migration, and a prospective Python contract
validator. Proposed CLI/admin action names and UI are to be reviewed with the actor
permissions; they are not existing commands and must not be run from this document.
Existing historical services/configurations remain unchanged unless a separately
reviewed compatibility adjustment is proved necessary before editing.

Completion means: an explicitly authorized cohort can be captured prospectively,
later evidence can be reviewed without leakage, and a reproducible labeled export
can pass readiness checks. It does not mean a model was trained, validated across
subjects, approved for deployment or assigned any accuracy claim.
