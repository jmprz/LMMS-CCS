# Simplified Local Quiz Simulator

## Audit and design decision

The pre-Phase-1 implementation is in Git commit `08d0ff7`, at `app/Http/Controllers/Admin/LocalQuizSimulatorController.php`. It selected an existing experiment, two assigned classes and their enrolled students. It created `[LOCAL TEST]` quizzes and experiment mappings, inserted `is_simulated` attempts/details in the operational database, called the real recommendation generator and reset those rows in place. Its simplicity is useful; those operational writes do not meet the current protection requirements.

The Phase 1–4 implementation instead generated separate SQLite databases, cloned synthetic accounts/classes, spawned a PHP worker and retained per-run analytics/exports. That protected the genuine database but imposed unnecessary setup for roster-based previews. Previous runs, archives, workers and explicit legacy compatibility requests are retained; the normal UI and requests without an engine flag now use **`roster-reference-v1`**. The legacy engine is not offered in the new form.

## Normal administrator workflow

1. Open **Admin → Local Quiz Simulator** using the usual local administrator login.
2. Choose an existing experiment and its experimental/control reference classes.
3. Upload a TXT examination and select **Validate and Preview TXT**, or enter questions manually.
4. Assign question topics individually or with bulk ranges. New names remain simulation-only and do not create genuine topic records.
5. Select pre-test, post-test or both. Optional settings contain the reproducible seed and hypothetical missing/engagement scenarios.
6. Select **Review and Run Simulation**, check the examination/roster preview, confirm and select **Run Simulation**.
7. View the normal LMMS descriptive analytics and download **Export statistician package**.

No database initialization, schedule entry, terminal command, new student account, separate website or separate login is required. Timings are calculated internally and replayed immediately. Genuine experiment schedules are never changed. The entire page is labeled **SIMULATION — NOT RESEARCH DATA**.

## Isolation and privacy

- Rosters are read from distinct `class_student` memberships joined to student-role users; the two classes must belong to the selected experiment and share the existing subject scope. A roster digest is bound at preview and checked again before running. Enrollment changes require a fresh preview.
- A new private directory under `storage/app/simulation/roster-runs/` holds each run. No SQL writes, migrations, operational quiz/attempt creation, consent writes, notifications, feature calculations, ML predictions or real recommendations occur.
- `roster.private.json` contains only the run-local pseudonym-to-user/class references. It is outside public storage. Names are fetched only for an authorized local administrator's no-store results response. Export rows use HMAC pseudonyms; they contain no names, emails or school identifiers.
- The same student receives the same pseudonym within a run even if referenced in both classes. Assessment and item rows also contain pseudonymous class/group context so memberships are not confused. Pseudonyms differ between runs.
- Roster membership is not consent. `consent_status=not_asserted_simulation`; the consented count is zero, not a copied or fabricated research consent. These outputs are never eligible genuine research evidence.
- A failed run preserves its private specification; the preview remains available for a new run. State is published only after all reports succeed. No completed run is overwritten.

## Reused behavior

`DockerExamImporter` retains strict TXT/Markdown answer-key parsing. `SimulationExamSpecification` retains manual validation, bulk topics and deterministic profiles. The 50-item Docker TXT retains all 200 choices and 50 answer mappings; other valid examination sizes are accepted.

`QuizAnswerScorer` extracts the existing normalized, sorted option-text comparison from `QuizController`; both genuine submission and the simulation now call that pure helper. Points remain all-or-nothing, including select-all questions. The simulation generates choice responses and scores them; it does not insert arbitrary final grades.

Topic totals are summed from these scored items. The existing topic weakness and rounded overall threshold comparisons are retained. Only the experimental group with recommendations enabled can receive simulated pre-test recommendations. Control and post-test-only cases cannot receive them. Existing `LearningRecommendationService` read-only material/library matchers supply scoped resources; the persistence/generation methods are never called. Missing resources produce a warning, not invented placeholders. Hypothetical engagement is explicitly distinguished from genuine tracked resource use.

`ExperimentAnalyticsService::stats` and `files` provide sample SD summaries and the existing eight CSVs plus `metadata.json`. The familiar shared analytics view provides charts, filters, sorting and pagination. Source hashes, roster digest, seed and examination hash are recorded. Identifying display labels are not written into analytics files or exports. No inferential tests, academic-risk labels or training are performed.

## Cleanup and previous evidence

Cleanup requires a preview and exact run identifier. It removes only that run's private identifying roster linkage; pseudonymous simulation reports are retained. Genuine records and other runs are untouched. Historical SQLite and command-line archives remain available through their prior read-only report paths. No earlier run was migrated, regenerated or deleted.

The previous SQLite `unable to open database file` failure is irrelevant to the new execution path: it has no database initialization, SQLite temporary files or Symfony child process. Ordinary private file storage must still be writable. Export ZIP creation stays inside the run directory, not the system temporary directory.

## Verification

The new file-only engine was executed against the authorized local reference database `lmms_ccs_db_prod_1018`, after checking loopback configuration and XAMPP data-directory identity. It issued **only SELECT queries**. No genuine assessment records or scores were used to fabricate research outcomes.

Run: `roster-20261119231852-971ca143`.

| Measure | Experimental | Control | Total |
|---|---:|---:|---:|
| Enrolled roster references | 58 | 58 | 116 |
| Simulated pre-test responses | 52 | 52 | 104 |
| Simulated post-test responses | 53 | 53 | 106 |
| Matched hypothetical pairs | 47 | 47 | 94 |
| Simulated recommended participants | 0 | 0 | 0 |

All 210 simulated assessment totals reconcile to 10,500 item responses; five-topic mapping yields 1,050 topic rows. Eight CSVs plus metadata were created. The selected genuine reference subject currently has no matching approved resources, so zero recommendations/engagement is a source-coverage limitation. Positive recommendation generation, weak-topic matching and control isolation are verified with approved test fixtures; no genuine resources were created to force those results.

Private aggregate verification is in `storage/app/roster-simplification-live-verification.json`. The run can be viewed at `/admin/local-quiz-simulator/runs/roster-20261119231852-971ca143` with the existing local admin session. The live verification used the application service directly; HTTP workflow/rendering/authorization are covered by Laravel feature tests. Manual browser inspection remains appropriate; no authenticated browser was available to the agent.

Tests cover default file-only requests, TXT/manual input, full rosters, single phases, NULL/zero distinction, scored item reconciliation, stable grouping across classes, source SELECT-only queries, account/consent/attempt preservation, approved resources, control isolation, private exports, changed-roster rejection, authorization, cleanup and historical compatibility. Existing frozen ML and baseline integrity tests are retained.

Final results: **263 Laravel tests passed (4,367 assertions)**; **24 JavaScript tests passed**; Vite build passed with output confined to `storage/app/roster-simulator-build/`. The final focused file-only suite passed six tests (228 assertions). All **816 pre-existing files** in `storage/app/roster-simplification-preservation.json` remain SHA-256 identical, including historical research and simulation evidence. No deployed assets were rebuilt in place.

## Files changed

- New `app/Services/RosterQuizSimulation.php` and `app/Services/QuizAnswerScorer.php`.
- `app/Http/Controllers/Admin/LocalQuizSimulatorController.php`: default file-only workflow, results, exports and linkage cleanup.
- `app/Http/Controllers/QuizController.php`: delegates the unchanged comparison to the pure scorer.
- `app/Services/LocalSimulationPortal.php`: roster-size validation for file-only requests; legacy bounds retained.
- `resources/views/admin/local-quiz-simulator/index.blade.php` and new `roster-results.blade.php`.
- `resources/views/admin/research-experiments/analytics.blade.php`: optional authorized display names/resources and membership-specific topic display.
- `public/js/local-experiment-automation.js`, `public/js/experiment-statistics.js`.
- New `tests/Feature/RosterQuizSimulationTest.php`; explicit legacy engine selection in historical automation tests; related JavaScript tests.
- This document and private verification/log files. No schema, research configuration, model, training, genuine recommendation-eligibility or deployment changes.
