# Phase 4 verification

## Automated evidence

- Full Laravel suite: **246 passed**, zero failures, **3,999 assertions**, **92.87 seconds** (output retained in `storage/app/simulation/phase4-verified-final-laravel.log`).
- JavaScript: **21 passed**, zero failures, including two new importer/topic/preview-control tests.
- Frontend build: passed, 55 modules; output in `storage/app/simulation/phase4-verified-final-build/`. Existing deployed `public/build` was not overwritten.
- Historical Phase 1–3 simulation subset: **27 passed, 809 assertions**, including the retained strict 50-item parser, thresholds, isolation, roadmap, topic behavior, malformed mappings and full-class scenarios.

New web tests exercise real guarded child PHP processes and newly created SQLite files while the reference test database remains in-memory:

1. Two-question UTF-8/Windows-newline TXT with a Markdown two-pair key row: eight choices, four points; valid preview, malformed key rejection, no source DML, student denial.
2. Six manually configured items containing multiple-choice, true/false, select-all and unequal point values: four isolated drafts, real scoring, paired simulation, nine-file ZIP, duplicate-run rejection and preview-confirm cleanup.
3. Posttest-only legacy composite drafts: exactly two assessments; paired simulation safely blocked instead of creating a fake pretest.
4. Invalid overlapping ranges, duplicate reference groups, forged preview token and unsafe legacy source-database simulation endpoints rejected.
5. Read-only UI/history, remote denial, professor denial and no inference execution on GET.
6. Original 50-item Docker TXT through upload/preview/create/run, using synthetic reference memberships of **58 / 51**: **109 synthetic participants**, **197 attempts**, **9,850 item records**, zero control recommendations; reference users, attempts and experiment status unchanged.
7. Legacy source schema: New Experiment omits the unavailable optional policy field; unsupported genuine question-topic selection rejects clearly without inserting a second study.
8. Existing full-class archive: authenticated read-only display and nine-file ZIP; original file hashes unchanged.

The disposable web-test runs were cleaned through the guarded ownership service; no actual student experiment was created in the genuine database. The old stored full-class run remains available through its read-only archive. The new simulator is ready for the administrator to create a persistent web run explicitly.

## Commands

```powershell
C:/xampp/php/php.exe artisan test
node --test tests/js/*.test.cjs
node node_modules/vite/bin/vite.js build --outDir storage/app/simulation/phase4-verified-final-build
```

Node was invoked using the installed runtime's full path where it was absent from PATH. No migrations, cache clearing or deployment commands were run on the genuine database.

## Local schema and login audit

A guarded aggregate-only schema check confirmed local XAMPP and found the three optional Phase 2 topic/policy columns absent in the genuine reference copy. The new UI handles this without migration. See private local `phase4-reference-schema.php` audit output context; it prints no credentials or student records.

The retained full-class site on `127.0.0.1:8878` was tested with its dedicated admin and professor credentials using real cookie/CSRF login flows: both authenticated and received analytics HTTP 200. Passwords were not printed. Evidence: `storage/app/simulation/phase4-login-audit.json`. The reported failure was not reproduced, so it is not attributed to an unverified password or authentication defect. Using those accounts on the genuine website is invalid by design. The embedded UI instead requires the already-authorized normal administrator session.

## Source preservation

Pre-change inventory: **750 files**, including frozen ML/configuration/docs/datasets, baseline snapshots, all previous simulation reports and whole previous simulation SQLite files. Final SHA-256 reconciliation found **zero changed protected files**. Inventory: `storage/app/simulation/phase4-preservation-before.json`.

Only the existing simulator workflow, supporting simulation services, routes and views were enhanced, plus a schema compatibility guard in the Research Experiment controller/view. No genuine users, enrollments, attempts, recommendations, outcomes, research labels or old experiment states were modified by these tests. No retraining, model deployment, inference changes or inferential statistical tests were performed.

## Remaining manual checks

Use your real admin login on the normal local site to inspect the file chooser, large editable examination, range feedback, preview/review, create/run confirmations, request timing, responsive appearance, charts, keyboard navigation, run history and downloaded ZIPs. No real administrator was impersonated to produce a browser screenshot. Authentication/route/process behavior and chart/control logic are automated-test evidence, not visual browser or concurrent-load verification.

Statistical exports remain **simulation software-test evidence**. They do not justify causal effectiveness, reliability, p-values, real learning outcomes or genuine research participation. The generic simulation's resource URLs are explicit placeholders; genuine assessment/resource/consent deployment remains a separately reviewed research activity.

## Changed components

- `app/Http/Controllers/Admin/LocalQuizSimulatorController.php`
- `app/Services/LocalSimulationPortal.php`, `SimulationExamSpecification.php`, `ArchivedSimulationReport.php`
- `app/Console/Commands/SimulationUiWorker.php`
- Existing `DockerExamImporter`, `DockerExperimentSimulation`, `DockerPhaseTwoSimulation` (shared compatible generalization)
- `resources/views/admin/local-quiz-simulator/index.blade.php`, `sidebar.blade.php`, `results.blade.php`
- `public/js/local-experiment-automation.js`
- `routes/web.php`
- Existing `Admin/ResearchExperimentController` and experiment view (optional-schema compatibility only)
- `tests/Feature/LocalExperimentAutomationTest.php`, `tests/js/local-experiment-automation.test.cjs`
- This Phase 4 documentation directory

Existing user working-tree changes were retained, not reset. No new genuine database migration or configuration edit was required.
