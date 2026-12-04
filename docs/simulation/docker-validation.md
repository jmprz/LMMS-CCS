# Docker simulation validation — 2026-11-19

**Simulation workflow verified. Full Laravel suite is not wholly green:** five existing monitoring-view assertions still fail and were left unchanged. This file records software-test evidence, not genuine research data or learning-effect results.

## Original examination

Source: `storage/app/research/sysadm-docker/System-Ad-test.txt`.

SHA-256: `6bdf82eb738c72c8f15b9a5df199324e9d003b5a905d16c92d97895fb159f026`.

`php artisan research:docker-simulation validate --dry-run` succeeded: 50 consecutive questions, 200 A–D choices, 50 Markdown answer-key mappings, one point per item / 50 total. The test independently compares every source question, choice and answer-key pair with the parser, then verifies all four stored copies against the parsed source. Original source bytes remain unchanged. During this session the examination was supplied/moved by the user from `app/research/sysadm-docker/` to the requested `storage/app/research/sysadm-docker/` location; the initial and final content hashes are identical. The automation did not move or rewrite it.

## Actual isolated CLI run

Database: `storage/app/simulation/lmms_ccs_simulation_docker_validation_20261119.sqlite` — newly initialized local SQLite, not MySQL/MariaDB or prod_1018.

Run: `docker-verified-20261119`.

Executed with process-local isolation overrides documented in `docker-simulation.md`:

1. `research:docker-simulation init --dry-run`, then `init`.
2. `research:docker-simulation setup --run=docker-verified-20261119 --config=docs/simulation/docker-example.json --dry-run`, then the actual setup.
3. `research:docker-simulation run --run=docker-verified-20261119`.
4. `research:docker-simulation results --run=docker-verified-20261119 --export`.
5. `research:docker-simulation cleanup --run=docker-verified-20261119 --dry-run`.
6. Attempted `risk:export-all-classes` on that simulation connection: **rejected before handler execution**, as required.

The actual persistent run is retained for review. Its cleanup commit was not executed; committed cleanup and preservation of another run were exercised on isolated in-memory SQLite in automated tests. No whole database reset or production migration was performed.

## Verified stored counts

Aggregate-only queries against the known simulation SQLite file, opened read-only, verified:

| Record | Count |
|---|---:|
| Synthetic users (10 students + 1 professor) | 11 |
| Synthetic classes / experiment / groups | 2 / 1 / 2 |
| Simulation participants / assessment mappings | 10 / 4 |
| Imported quizzes / questions / choices | 4 / 200 / 800 |
| Correct option flags, total | 200 |
| Marked simulated attempts | 20 |
| Per-item attempt details | 1,000 |
| Matched simulated pre/post pairs | 10 |
| Experimental generated recommendations | 2 |
| Control generated recommendations | 0 |
| Closed simulated 30-second engagement records | 2 |
| Activity logs from ordinary scoring workflow | 20 |
| Subject grades / feature snapshots / research risk predictions / operational risk predictions | 0 / 0 / 0 / 0 |

The source exam was imported intact into all four assessments. For both groups, pre-test correct-item counts were 25,34,35,36,45; ordinary scoring returned those exact points out of 50. Only experimental 25/50 and 34/50 generated recommendations. Equality at 35/50 did not qualify. All five controls generated none. Post-tests deliberately used five additional correct items to verify matching, not to assert educational improvement.

Output files:

- `storage/app/simulation-reports/docker-verified-20261119/SIMULATION-results.json`
- `storage/app/simulation-reports/docker-verified-20261119/SIMULATION-matched-prepost.csv`

The CSV contains ten simulation-labeled rows and no names, school/user IDs or academic-risk labels. Report files retain run ID, origin warning and source hash. Their directory cannot be silently overwritten.

## Automated checks

`C:/xampp/php/php.exe artisan test --filter=DockerResearchSimulationTest`: **14 passed**. Coverage includes UTF-8/CRLF and multi-pair keys, malformed/missing/duplicate input rejection, actual original source reconciliation, exact four-copy imports, duplicate run prevention, setup rollback, safe-connection rejection before queries, dry runs, actual scoring, threshold equality, group/consent isolation, roadmap render, engagement closure, post-test pairing, no grade/risk writes, run-specific cleanup and unowned-dependent refusal, and simulation-only exports with no overwrite.

`node --test tests/js/*.test.cjs` using the installed Node executable: **16 passed**. No JavaScript or frontend collection behavior was changed.

Final full Laravel run: **225 tests; 220 passed, 5 failed**. The same five failures were independently reproduced with every new simulation test excluded (**211 existing tests; 206 passed, 5 failed**):

- `LocalRiskDashboardTest::test_admin_counts_percentages_charts_and_ranking_use_only_eligible_current_model_saved_results`
- `OperationalRiskEvidenceTest::test_get_shows_saved_status_current_insufficiency_scope_and_legacy_context_without_writes`
- `RiskIndicatorModalTest::test_compact_table_and_paginated_rows_use_one_lazy_modal_with_navigation_fallback`
- `RiskIndicatorModalTest::test_modal_returns_correct_student_ten_values_zero_and_missing_without_writes`
- `RiskIndicatorModalTest::test_engagement_only_and_empty_cases_have_distinct_nonblocking_notices`

These are assertion mismatches in existing monitoring presentation. No existing monitoring view, prediction/evidence service or corresponding test was edited to suppress them. The full suite is **not claimed green**.

## Test-development correction

Laravel suppresses Symfony command-event rerouting under PHPUnit. Before the guard test explicitly enabled the same rerouting used by real Artisan, that test allowed an **empty, header-only** export into `risk-datasets`. It contained zero observation rows, was confirmed to be newly created during this task, and was removed. No synthetic student observations entered that export. The corrected test verifies guard rejection, zero queries and no output file, and tracks its own uniquely named temporary output for cleanup if a future regression occurs. The persistent real Artisan invocation also confirmed export blocking.

## Preservation and remaining limits

Existing scoring/recommendation/roadmap controllers and research formulas were reused without edits. The only pre-existing application registration file changed is `bootstrap/providers.php`, adding the new simulation command guard. All inventoried pre-existing research/application files other than the user-relocated input remain checksum-identical; the relocated input is byte-identical. `.env` and deployed-model configuration were not edited, and genuine databases were not queried or written.

Question-level topic recommendations remain unsupported; range labels are metadata only. Roadmap HTML and engagement controller behavior were verified, but an interactive browser, external resource delivery, actual student participation, assessment equivalence, signed consent and real research outcomes were not validated. Existing MySQL-specific Admin Research Experiments analytics were not certified for SQLite; use the portable simulation-only results command here. No model was retrained, reconfigured or used to create research labels.
