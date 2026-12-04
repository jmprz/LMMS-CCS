# Actual verification, 19 November 2026

## Automated checks

- Full Laravel suite: **236 passed, 0 failed; 3,875 assertions** (60.64 s).
- New Phase 2 tests: **11 passed; 295 assertions**. Includes scoring/topic reconciliation, thresholds, equal overall/different topics, control isolation, missing resources, missing assessments, unanswered/zero, exposure chronology, nine-file hashes/privacy, read-only analytics, ownership, remote/unsafe-write rejection, invalid mapping rollback, historical edit locks, legacy unknown response flags, shared admin page, session-cookie-preserving professor login, idempotence and student answer-key exclusion.
- Original simulation tests: **14 passed; 493 assertions** before final full-suite run; all included in final run.
- Restored monitoring regression subset: **19 passed; 290 assertions**, no assertion changes to hide failures.
- JavaScript: **19 passed**, including three new analytics tests (seven charts, separated topic phases, null/zero distinctions, filtering/pagination, no requests and graceful missing-chart-library behavior).
- Vite production build: passed, 55 modules. Build output deliberately written to `storage/app/simulation/phase2-vite-build/`, leaving the existing deployed `public/build` untouched.

Commands: `C:/xampp/php/php.exe artisan test`; `node --test tests/js/*.test.cjs`; `node node_modules/vite/bin/vite.js build --outDir storage/app/simulation/phase2-vite-build`. Node was invoked from the installed Codex runtime path because it was not on shell PATH. Laravel tests use disposable SQLite `:memory:`.

## File-backed isolated run

| Check | Actual result |
| --- | --- |
| Run | docker-phase2-20261119 |
| Accounts | 22: 20 synthetic students, professor, admin |
| Assessments | 4 identical complete examinations |
| Questions / choices / correct mappings | 200 / 800 / 200 across four copies |
| Attempts | 36, all marked simulated before transaction commit |
| Matched pairs | 16 (8 experimental, 8 control) |
| Missing pre / post | 2 / 2 across both groups |
| Item / topic rows | 1,800 / 180 |
| Unanswered items | 20; distinct from 0-point incorrect answers |
| Recommendations / sessions | 7 / 14 |
| Control recommendations | 0 |
| Score-eligible / intervention-eligible / receiving recommendations (experimental) | 5 / 5 / 4; one deliberately lacks a matching resource |
| Improved / unchanged / decreased | 3 / 3 / 2 matched participants per group |
| Matched pre / post / gain mean | 62.5% / 66.0% / +3.5 percentage points in each group |
| Matched gain sample SD | 13.1257652838 percentage points |
| Risk labels, official outcomes, feature snapshots, predictions | None generated |

These are deterministic software scenarios, not evidence of intervention benefit. The original TXT SHA-256 is `6bdf82eb738c72c8f15b9a5df199324e9d003b5a905d16c92d97895fb159f026`.

Separate verification read the final CSVs and confirmed 20 participants/36 assessments/1,800 items/180 topics, eight CSV hashes, all item-score/maximum sums against assessment totals, matched means and **sample** SD, empty scores, and zero control recommendations. Output: ignored local `storage/app/simulation/phase2-export-verification.json`.

## HTTP and browser status

Started the launcher on `127.0.0.1:8877`. Authenticated HTTP tests exercised real login/session/CSRF flows against the isolated SQLite database:

- Admin and professor: analytics HTTP 200; seven chart canvases; nine-file ZIP download.
- Experimental student: roadmap HTTP 200; topic review feedback; statistical export HTTP 403.
- Control student: roadmap HTTP 200 without experimental topic-review feedback; statistical export HTTP 403.
- Simulation banner present for every tested page.
- Regression tests additionally reject remote requests, unrelated professors, student analytics and unsafe browser mutations.

HTTP verification found and fixed a simulation-only redirect-response replacement that discarded regenerated session cookies. The fix changes the existing redirect target while preserving response cookies. Genuine application login behavior is unchanged.

No browser is connected to the available automation tool and in-app browser creation returned unavailable. **Visual browser screenshots, responsive appearance and keyboard interactions are not claimed as verified.** Complete that manual inspection using the launch instructions. JavaScript chart construction is verified separately.

## Preservation and cleanup

- **709 pre-existing research/configuration/artifact files checked; zero changed.** Includes existing ML results/data, baseline snapshots, v5 and target configuration, documentation and synthetic candidates. Pre-check hashes are retained locally in `storage/app/simulation/phase2-frozen-preservation-before.json`.
- Retained `docker-verified-20261119`: exact registry SHA-256 `a7c3115a4e0278e7566875235cbc917142e6c77a85f5b9ce68863d61094621fb` and all **18 owned table projections unchanged**. Its SQLite database was not migrated or used for the Phase 2 run.
- Final export files have immutable per-file hashes and source-code hashes in metadata. Duplicate output names fail safely. No genuine database connection was used.
- File-backed new-run cleanup **dry-run** succeeded: 4 quizzes, 22 accounts, 36 attempts. Actual cleanup was exercised only in disposable tests; the inspected run and its exports remain available.
- No OOP records, five-fold/ten-fold artifacts, classifier files, v5 formulas, inference configuration, passing criterion or research labels were changed. No inferential tests or actual student experiment were executed.
