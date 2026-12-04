# Full-class verification — SIMULATION, NOT RESEARCH DATA

Run `docker-fullclass-v1`; seed 42. Separate local SQLite database, four identical intact 50-question examinations, five question topics and five explicitly approved simulation resources. The original examination hash remains `6bdf82eb738c72c8f15b9a5df199324e9d003b5a905d16c92d97895fb159f026`.

## Actual participant and assessment results

| Measure | Synthetic experimental | Synthetic control | Total |
| --- | ---: | ---: | ---: |
| Assigned/consented simulated participants | 58 | 51 | 109 |
| Pretests | 52 | 46 | 98 |
| Posttests | 53 | 46 | 99 |
| Missing pretests | 6 | 5 | 11 |
| Missing posttests | 5 | 5 | 10 |
| Matched pre/post pairs | 47 | 41 | 88 |
| Improved / unchanged / decreased matched scores | 18 / 18 / 11 | 16 / 15 / 10 | 34 / 33 / 21 |
| Score-based recommendation eligibility | 29 | 26 | 55 |
| Intervention eligibility | 29 | 0 | 29 |
| Participants with recommendations generated | 29 | 0 | 29 |
| Participants with resource engagement | 23 | 0 | 23 |

| Matched-pair descriptive measure | Experimental | Control |
| --- | ---: | ---: |
| Pretest mean (%) | 62.127660 | 62.439024 |
| Pretest sample SD | 25.806653 | 25.394929 |
| Posttest mean (%) | 66.127660 | 66.341463 |
| Posttest sample SD | 20.333755 | 20.044463 |
| Mean individual change (percentage points) | 4.000000 | 3.902439 |
| Change sample SD | 12.043400 | 12.545527 |

These assessment means use **matched pairs**, not all assigned participants. All-available means/SD, medians, minima and maxima are separately available in `group_summary.csv`. No missing assessment is assigned a zero. Genuine simulated measured-zero pretests: **11**. Unanswered item responses: **110**, distinct from answered-but-incorrect items. Data-origin labels refer to a simulation; no fake consent was created for real participants.

Other verified totals:

- **197** attempts, each marked simulated before commit.
- **9,850** item responses and **985** topic results.
- **53** generated recommendations, all experimental; **34** engagement sessions.
- **6** participants with recommendations but no opened resource; **6** with only a subset of recommended resources opened. Other partial-duration profiles can open their sole recommendation, so partial-duration scenarios and subset-access counts are not interchangeable.
- Recorded review duration: **615 seconds**. Before posttest opening: **450**; before individual completion: **300**; after individual completion: **90**. Windows overlap and must not be added. Missing posttests cannot define individual completion windows; some later sessions remain unallocated. These are replayed software durations, not observed study time or comprehension.
- **0** control recommendations, official grades, risk predictions or saved risk feature snapshots.
- All four copies have exactly identical question text, choices, correct answers, points, original numbers, shared item keys and topic mappings. Answer keys were compared internally, not exported.

## Generation and reconciliation

Ten explicitly configured profiles cover below/equal/above 70, topic boundaries, equal totals with different weak topics, zero scores, unanswered items, absent assessments and mixed gains. Both groups receive the **same profile sequence**, repeated to their required sizes. Seed controls deterministic correct-item selection; no independent synthetic posttest effect is assigned to favor experimental participants. Repeated profiles make this a functional volume rehearsal, not a realistic estimate of population variability or treatment effect.

The simulator sends synthetic item-level answers through `QuizController::submit`; it does not directly insert final scores. Overall and topic recommendation rules remain strictly below 70; equality passes. Missing assessments are skipped, not scored zero. Full engagement opens all recommended resources for 30 recorded seconds and records separate later 15-second sessions; partial engagement opens only the first resource for 10 seconds with no later session; none opens no resource. No engagement scenario changes the configured examination scores.

`tools/simulation/verify-fullclass.py` opened only the dedicated SQLite file with `mode=ro` and `PRAGMA query_only=ON`. It reconciled every exported assessment with stored attempts and item-point sums, recomputed topic sums for verification, checked score gains, matched/all-available means and **sample SD (n−1)**, missing/zero distinctions, group counts, duplicates and identical four examinations. All nine files and source-code hashes passed validation. The nine-file ZIP passed CRC and byte-for-byte comparison with its files. These descriptive verification calculations are not inferential tests.

Local results: `storage/app/simulation/fullclass-verification.json`; immutable export metadata: `storage/app/simulation-reports/docker-fullclass-v1-statistics-v1/metadata.json`. The verification tool refuses to overwrite its report/ZIP. HMAC keys and internal linkage used to reconcile sources were not printed or exported. No genuine student row-level data was accessed.

## Website and volume checks

Real loopback login/session/CSRF flows were exercised on port 8878:

- Admin and owning professor: analytics 200, **109** participants in chart/table data, seven chart canvases, valid nine-file ZIP.
- Existing admin Research Experiment Results page: 200.
- Experimental full/no/partial-engagement and control sample accounts: roadmap 200 and simulation banner; student export requests 403. Control roadmap has no experimental topic-feedback section.
- Existing JavaScript executed against the full-size served data: **11 pages**, all 109 participants once, experimental filter 58, control 51, matched 88, missing-assessment 21, search and numeric sorting correct. Seven chart configurations generated; no inference requests.
- Shared analytics HTML: **545,024 bytes**. Five warm local admin GET requests: minimum **0.619 s**, median **0.624 s**, maximum **0.676 s**. First checked admin GET: 0.689 s; professor GET: 0.672 s. These single-user loopback measurements do **not** establish concurrent 109-user capacity.
- File-backed scenario execution: **13.715 s**, including guarded command startup; account creation/setup is separate.

HTTP output: `storage/app/simulation/fullclass-http-verification.json`. Full-data JS output: `storage/app/simulation/fullclass-js-verification.json`. Manual visual/browser checks remain listed in the README; screenshots and human interaction were not verified by these checks.

## Automated tests and changes

- **238 Laravel tests passed, 0 failed, 3,896 assertions** (62.65 seconds).
- **19 JavaScript tests passed, 0 failed**.
- Added two regression tests: exact 58/51 volume/participation/engagement behavior and rejection of invalid group sizes/engagement modes. Existing Phase 1/2 simulation, monitoring, research and authorization tests remain green.

Small implementation changes only:

- `DockerExperimentSimulation`: optional per-group counts and configured class/account year level; existing scalar count/default behavior retained.
- `DockerPhaseTwoSimulation`: optional full/partial/none profile engagement; default remains full, preserving Phase 2 behavior.
- Phase 2 PowerShell launcher: configurable safe simulation filename, config path and loopback port; unique cookie by database.
- New full-class wrapper, configuration, read-only verification tools and two regression tests. No controller, inference, frozen feature, recommendation eligibility or production configuration changes.

## Preservation and safety

**736 pre-existing files were SHA-256 checked and unchanged**, including historical ML data/results/docs, frozen configs, baseline snapshots, previous simulation reports and whole previous SQLite databases. Preservation inventory: `storage/app/simulation/fullclass-preservation-before.json`. Existing working-tree changes were preserved.

The only genuine database access was the explicitly authorized local aggregate reference-class query after local-target verification. All setup/migrations/activity are confined to the **new** simulation SQLite database. No real accounts/assessments were modified, no genuine experiment activated, no models trained/replaced, no labels generated, and no inferential statistics conducted.

Run-specific cleanup **dry-run** passed: four quizzes, 111 dedicated accounts (109 students + professor + admin), 197 attempts. The completed run has **not** been deleted. Exports and old runs remain available.

## Preliminary statistician review

Use this package to inspect field definitions, missing/zero handling, item correspondence, exposure windows and proposed analysis procedures. It is not evidence supporting statistical significance, learning improvement, reliability or causal effectiveness. Real deployment still requires finalized group assignment, genuine consent/authorization, approved schedules/resources, applicability/exemption review and an approved statistical plan. Do not combine simulated rows with genuine research exports.
