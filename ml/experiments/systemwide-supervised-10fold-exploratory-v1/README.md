# System-wide 70% supervised comparison — BLOCKED / NOT TRAINED

Readiness audit: November 7, 2026, 14:58:32 UTC+08. Confirmed local database
`lmms_ccs_db_prod_1018`, loopback XAMPP MariaDB; aggregate SELECT-only read views,
rolled back. No production connection or database writes.

**Today's eligible historical cohort remains 108 OOP observations. No additional
class or student-class observation has passed the authorization and temporal gates.**
The adviser's 70% direction is acknowledged; it does not establish additional
participant consent, required-assessment applicability or earlier feature snapshots.

| Class | Active enrolled | Quizzes | Tasks | Approved historical labels reusable | Additional labels ready today |
|---|---:|---:|---:|---:|---:|
| SYSADM_4C | 58 | 1 | 0 | 0 | 0 |
| AUTOMATA_4A | 49 | 0 | 1 | 0 | 0 |
| SYSADM_4B | 51 | 1 | 1 | 0 | 0 |
| OOPRG_2B | 59 | 2 | 1 | 55 | 0 |
| FPROG_1C | 63 | 2 | 1 | 0 | 0 |
| SYSADM_4A | 58 | 1 | 0 | 0 | 0 |
| FPROG_1B | 63 | 0 | 1 | 0 | 0 |
| OOPRG_2A | 54 | 2 | 0 | 53 | 0 |

455 active student-class records represent 446 students. Enrollment is not consent.
The five extra OOP memberships are outside the original approved roster. Existing
approval is not automatically extended to those students or to a new assessment.

## Verified evidence and blockers

- Original OOPRG_2B: 55 mapped/consented/enrolled before cutoff, 43 completers,
  12 verified mapped noncompleters. Archived labels: 12 At-Risk / 43 Not At-Risk.
- Original OOPRG_2A: 53 mapped/consented/enrolled before cutoff, 29 completers,
  24 verified mapped noncompleters. Archived labels: 25 At-Risk / 28 Not At-Risk.
- Shared original cutoff: October 15, 2026, 17:59:59 Asia/Manila. Zero non-simulated
  posttest attempts at/before cutoff. Current posttest invalid-record and detail
  reconciliation aggregate checks both returned zero.
- Only those two classes have recorded research participants and mapped posttests.
  No additional authorization/consent records were established by this audit.
- No class currently has a future-published quiz. New future opportunities must
  be defined; a future required quiz was not created by this task.
- Six other classes' existing assessments do not have an established combination
  of approved participant applicability and verified pre-outcome v5 snapshots.
- The earliest inspected all-class v5 archive is October 3, after the September
  assessments. AUTOMATA has an earlier October 1 archive, but it is v2; its October
  3 v5 data follow task creation/availability, even if earlier than the deadline.
- One FPROG_1C task still has a deadline before creation. Do not repair/infer its
  temporal eligibility by guessing dates or timezone adjustments.
- Zero persisted feature snapshots, official outcomes/imports/revisions, and zero
  implemented prospective-registry tables were found. The prospective design is
  documentation, not an installed capture workflow.
- Global research policy remains disabled and the institutional grade criterion
  remains unset. Neither fact invalidates the separately approved historical OOP
  bundle; neither should be changed automatically for this expansion.

## Contents and status

- `class-readiness.csv`: aggregate enrollment, opportunities, consent/mapping and
  temporal blockers for every active class; research eligibility is separate.
- `readiness-audit.json`: source/count/status evidence. No student identities.
- `policy-reuse.md`: exact OOP rule, limits and what can/cannot be copied.
- `prospective-collection-procedure.md`: gated quiz-first workflow; no executable
  enrollment, snapshot, label or training commands are provided.
- `future-comparison-plan.md`: six-model group-aware comparison plan, conditional
  on genuine approved multi-subject labels.
- `historical-oop-baseline-reference.csv` and
  `historical-oop-fold-confusion-matrices.csv`: **previously saved historical OOP
  results only**, copied by field without fitting/re-evaluation/recomputation.
- `source-integrity.json`, `integrity.json` and `integrity.sha256`: source mappings
  and hashes. No new multi-subject metrics/model/labels exist in this directory.

Historical OOP results remain valid within their original, limited context. They
are not evidence of current system-wide model accuracy. No classwise performance
or new multi-subject result is fabricated to complete a comparison table.

## Decision

**NOT READY — additional authorized, temporally valid outcome coverage is absent.**
Use the prospective procedure for the six additional classes and any new OOP
participants. If independently verified historical source versions and already-valid
participation authorization are later supplied, review those as a separate evidence
recovery submission; do not presume the current 255 numeric-evidence candidates qualify.

No old labels, snapshot, feature formula, deployed SVM, global policy, recommendation
eligibility or existing five-/ten-fold results were changed. No new training or
predictions occurred. Threshold direction alone cannot recover missing ground truth.
