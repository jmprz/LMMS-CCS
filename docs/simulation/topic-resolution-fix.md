# Local Quiz Simulator topic resolution

## Diagnosis

The former `LocalSimulationPortal::specification()` called `LearningTopic::where('name', $name)->first()`, then rejected that one record when its `subject_key` differed from the selected subject or its owner was neither an administrator nor one of the reference professors. This caused two problems:

- A same-name record from another subject/owner could hide a compatible record.
- The local reference database has no `learning_topics.subject_key` column. Its existing **Docker topic #5 is administrator-owned**, belonging to the legacy shared catalog. Reading its absent scope as NULL caused the strict comparison to reject it.

Read-only local XAMPP inspection confirmed that SYSADM_4A, SYSADM_4B and SYSADM_4C have the same professor and canonical subject `SYSTEMS_ADMINISTRATION_AND_MAINTENANCE`. The selected existing reference pair is SYSADM_4C / SYSADM_4A. Different professors are **not** the cause of this reported failure.

Existing authorization evidence: the legacy quiz editor lists catalog topics; administrator topic creation supports nullable scope and omits it when the column is absent. New genuinely scoped question-topic policies remain stricter. This fix does not alter those genuine policies, ownership or schema.

## Targeted correction

- Validate the final effective question/range mapping, then resolve all matching candidates by subject and authorized owner **per class**.
- A scoped topic must have the canonical subject key and be administrator-owned or owned by that class's professor.
- Legacy unscoped administrator catalog topics remain shared simulation references. An unscoped professor topic is not silently assigned a subject.
- Different professors may resolve separate same-name topics within their own subject/ownership scopes. One professor's topic is not automatically authorized for the other professor.
- Multiple compatible candidates require an explicit selection. Optional existing-topic selectors in the question and bulk-range controls show records compatible with both selected classes. Backend validation also checks the selected ID against the name, subject and ownership; client filtering alone grants no authorization.
- Resolved topic IDs are bound to the specification and used for resource matching. Resources are also restricted to the corresponding authorized class, subject and program. A downstream name-only lookup can no longer choose a different catalog record.
- No existing topic is changed or duplicated. Truly new simulation-only names retain the prior behavior; an existing conflicting name does not trigger duplicate creation.
- Failed validation retains uploaded examination provenance, raw question payload, selected groups, range mappings and explicit selections. Any stale confirmation preview is invalidated.

The local read-only preview now resolves Docker to `[5, 5]` for the selected classes. No assessment, simulation run, source row or migration was created by that verification. Aggregate evidence: `storage/app/topic-scope-audit.json`.

## Files

- `app/Services/LocalSimulationPortal.php`: scoped/owned candidate resolution and bound resource IDs.
- `app/Services/SimulationExamSpecification.php`: validated optional topic IDs on questions/ranges.
- `app/Services/RosterQuizSimulation.php`: resource matching uses resolved IDs and authorization.
- `app/Http/Controllers/Admin/LocalQuizSimulatorController.php`: minimal catalog ownership metadata for authorized selectors.
- `resources/views/admin/local-quiz-simulator/index.blade.php`, `public/js/local-experiment-automation.js`: optional exact-topic selection and recovery.
- `tests/Feature/RosterQuizSimulationTest.php`, `tests/js/local-experiment-automation.test.cjs`: regressions.

Tests cover foreign-subject same-name records, per-professor resolution, a genuinely missing scope column, shared admin topics, ambiguous names, forged/incompatible IDs, conflict messages, TXT/group/range recovery, scoring, no source writes and historical simulation compatibility. Genuine recommendation eligibility, student records, frozen research definitions and models are unchanged.

Validation completed: **268 Laravel tests passed (4,415 assertions)**; focused roster/topic tests **11 passed (273 assertions)**; **25 JavaScript tests passed**; private-output Vite build passed. All **829 protected pre-existing evidence files** in `storage/app/topic-fix-preservation.json` remain SHA-256 identical. No database migration or write was performed against the genuine local reference database.
