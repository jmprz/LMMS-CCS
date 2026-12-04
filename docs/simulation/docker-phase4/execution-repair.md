# Local Quiz Simulator execution repair

## Confirmed failure and repair

The original web run `web-20261119223529-d6e9a153` failed during assessment setup. Its isolated SQLite schema had initialized successfully, but setup rolled back, leaving no synthetic users, classes, quizzes or experiment. The subsequent diagnostic run `web-20261119224600-d0f49576` captured SQLite's **unable to open database file** error during synthetic account insertion in `DockerExperimentSimulation::account`.

This was not an examination parsing, schedule-ordering, topic-mapping or recommendation failure. The same saved configuration succeeded in CLI-driven route tests. The original failing filename/ACL was not captured, so a particular Windows directory permission cannot be asserted as proven.

The child now receives a verified writable, run-private `runtime-tmp` directory through `TEMP`, `TMP`, `TMPDIR`, `SQLITE_TMPDIR` and PHP `sys_temp_dir`. Symfony output capture is disabled because its Windows output-lock files otherwise use the parent's temporary directory. The worker publishes private diagnostic JSON instead. The user confirmed both draft creation and simulation completion in the existing authenticated local web session after this fix.

The reference MySQL connection is never switched for the parent request. Existing SQLite path, environment-marker, local-only and administrator checks remain in force. No genuine database migration, write, import or configuration change was performed.

## Failure recovery

The results page reports run identifier, failure stage, safe description, status, stored isolated registry state when available, and corrective action. Browser output excludes SQL, bindings, credentials and stack traces. Private run files contain diagnostic class, driver error and argument-free stack frames; these remain outside public storage.

Failed setup and interrupted prepared runs can restore their examination, groups, topics and configuration for review and a **new** run. The old run is preserved. Restoration does not execute simulation. Completed attempts are not automatically replayed after a reporting failure; such failures require isolated state review and report recovery. Worker startup/timeouts also produce safe runtime diagnostics. No GET performs simulation or inference.

## Approved resources

The portal previously constructed placeholder URLs. It now copies only approved resource metadata matched to the selected subject/class, program and examination topic. Class-specific resource scope is retained. Source uploader accounts are not copied. Missing approved resources are explicitly reported and do not abort scoring or fabricate recommendations. At most ten mappings are copied, with omitted counts recorded in `resource_coverage`.

The selected genuine reference scope (`SYSADM_4C`, `SYSADM_4A`, 58 enrolled students each) had no matching approved resources. Consequently its completed run correctly has zero recommendations and engagement. Topic-matched recommendation and control isolation are verified separately using approved synthetic test fixtures. Resource file bytes are not duplicated; this repair transfers metadata, not a new media repository.

## Verified live run

`web-20261119225758-475b9ccd`:

| Measure | Experimental | Control | Total |
|---|---:|---:|---:|
| Synthetic participants | 58 | 58 | 116 |
| Pre-test attempts | 52 | 52 | 104 |
| Post-test attempts | 53 | 53 | 106 |
| Matched pairs | 47 | 47 | 94 |
| Recommended participants | 0 | 0 | 0 |
| Engaged participants | 0 | 0 | 0 |

All 210 assessment totals reconcile to 10,500 item-response point totals. The nine-file statistical ZIP passes CRC checks and its data-table row counts match saved analytics. SQLite integrity check returns `ok`.

**Important limitation:** the live saved specification uses `quiz-level-composite`, not five question-level topics. Its zero topic rows are expected. A five-topic browser run still needs explicit selection and mapping; the user's completion confirmation alone does not establish that configuration. Automated web-route tests cover the actual 50-item TXT, five topics, full 58/51 class sizes, scoring, approved-topic recommendations, engagement and control isolation. No authenticated browser was connected to the agent; live UI actions were performed by the user.

## Evidence and preservation

Private aggregate verification: `storage/app/simulation/execution-repair-verification.json`.

Preservation inventory: `storage/app/simulation/execution-repair-preservation-before.json`; 763 pre-existing files remain SHA-256 identical, including frozen ML sources/results, research datasets/configuration, prior reports and simulation databases. New test runs are cleaned only through their own guarded run identifiers. Prior failed and successful user runs remain available.

Regression commands (SQLite in-memory reference fixtures; isolated child SQLite only):

```powershell
C:/xampp/php/php.exe artisan test --filter=LocalExperimentAutomationTest
C:/xampp/php/php.exe artisan test
node --test tests/js/*.test.cjs
```

These are software simulation results, **not research participant observations**. No models, labels, genuine records or deployed inference behavior were changed.

Final validation: **257 Laravel tests passed (4,141 assertions)**; **22 JavaScript tests passed**; Vite build passed with output redirected into private simulation storage, leaving deployed frontend assets unchanged. The targeted simulator suite passed 14 tests, including the invalid inherited Windows-temp regression and failed-configuration recovery. No Python code or model dependency changed.

Files changed for this repair:

- `app/Services/LocalSimulationPortal.php`
- `app/Services/SimulationExecutionFailure.php`
- `app/Services/DockerExperimentSimulation.php`
- `app/Console/Commands/SimulationUiWorker.php`
- `app/Http/Controllers/Admin/LocalQuizSimulatorController.php`
- `resources/views/admin/local-quiz-simulator/index.blade.php`
- `resources/views/admin/local-quiz-simulator/results.blade.php`
- `routes/web.php`
- `tests/Feature/LocalExperimentAutomationTest.php`
- This new repair report and private aggregate verification/log files.

These files already included ongoing Phase 2–4 work; this list does not attribute their entire Git working-tree diff to this repair. Existing unrelated user changes were preserved.
