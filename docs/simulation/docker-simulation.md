# Docker pre/post software simulation

This automation is **simulation only**. It neither registers genuine research participants nor supplies genuine research outcomes, labels or ML observations. It does not change the deployed SVM, frozen v5, recommendation rules or historical experiments.

## Audit and compatibility decision

- Existing `app/Http/Controllers/Admin/LocalQuizSimulatorController.php` creates paired quizzes, marks attempts `is_simulated=true`, calls the recommendation engine, and resets selected simulated attempts. Its random modes are not reproducible boundary cases; its environment-only guard does not establish database isolation. The new workflow does not call its broad reset or reuse real class enrollments.
- Reuse: `Quiz`, `Question`, `Option`, `ResearchExperiment`, `ResearchGroup`, `ResearchParticipant`, `ResearchAssessment`, `LearningResource`, and their existing relationships. The new importer writes existing schema inside a transaction; it does not add question columns or production migrations.
- Scoring uses the existing `QuizController::submit`, not an independently invented scoring formula. Recommendation generation remains `LearningRecommendationService::generateFromQuizAttempt`. Roadmap display and engagement use existing `Student/LearningRoadmapController` methods.
- **Only quiz-level topic mapping exists:** `quizzes.learning_topic_id`. `questions` has no topic column/relationship, and recommendation eligibility uses the quiz percentage/topic. The intact 50-item exam is not silently split into five quizzes.
- Explicit `topic_mode=quiz-level-composite` acknowledges this limitation. One run-specific Docker composite topic is assigned to all four assessments and the configured resources. The five question-range labels are retained in the parsed exam/registry as metadata, **not** five diagnosed weak topics. Finer recommendations require a separate approved architecture change and are not implemented here.
- The existing Admin Research Experiments controller uses MySQL-specific aggregate SQL. This SQLite automation supplies portable run-scoped analytics and matched-pair exports; that existing admin analytics page is not certified to work on SQLite and was not changed. Roadmap HTML and backend engagement endpoints are exercised, not a full interactive browser/resource-delivery session.

## Strict isolation

`SimulationDatabaseGuard` requires all of:

1. Effective Laravel environment local/testing and explicit `LMMS_SIMULATION_ENABLED=true`.
2. No Laravel configuration cache. The process-local cache-path override below selects a nonexistent cache file; it does not clear or rewrite the ordinary cache.
3. SQLite only. **All MySQL/MariaDB/network targets, including prod_1018, are rejected before connection.** URL/read-write connection overrides are rejected.
4. An exact absolute file under `storage/app/simulation/` named `lmms_ccs_simulation_<name>.sqlite`, without directory aliases/symlinks, and verified actual SQLite file/foreign-key enforcement. In-memory SQLite is accepted only by automated testing.
5. A private simulation-environment marker, initialized only on an empty database. Renaming/copying an ordinary research database is not accepted. Do not import research backups into the simulation database.

`init` runs the existing application migrations **only after this guard confirms the dedicated SQLite target**, then adds a simulation-only `research_simulation_runs` registry. There is no new globally deployed migration. Initialization failure can leave a partially initialized *isolated* schema: stop and inspect that file; no automatic database deletion/reset is attempted.

The new console provider blocks every `risk:*` command when the simulation flag is enabled or the effective database filename uses the simulation prefix, even if the flag is subsequently disabled. Frozen research exporters are not edited. Do not bypass the guard, call research services manually on the simulation database, or copy simulation CSV rows into genuine datasets. Isolation and simulation provenance must be preserved when sharing files.

## One-time local shell setup

Open a **new PowerShell terminal** in the project root. These variables affect that terminal and its children only; no `.env`, production config, model config or ordinary config cache is modified. Close the terminal after simulation; do not use it for genuine research commands.

```powershell
cd C:\xampp\htdocs\LMMS-CCS
$env:APP_ENV = 'local'
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = Join-Path (Get-Location) 'storage/app/simulation/lmms_ccs_simulation_docker_demo.sqlite'
$env:DB_URL = ''
$env:LMMS_SIMULATION_ENABLED = 'true'
$env:APP_CONFIG_CACHE = Join-Path (Get-Location) 'storage/app/simulation/no-config-cache.php'
$env:CACHE_STORE = 'array'
$env:SESSION_DRIVER = 'array'
$env:QUEUE_CONNECTION = 'sync'
$env:MAIL_MAILER = 'array'

# no-config-cache.php must not exist. Do not delete an existing cache to proceed.
C:/xampp/php/php.exe artisan research:docker-simulation init --dry-run
C:/xampp/php/php.exe artisan research:docker-simulation init
```

The existing APP_KEY may load from the existing environment; it is not printed. No database credential is needed for the SQLite file. Do not run `composer run setup`, `migrate:fresh`, production migrations or the old simulator against the research database.

## Five routine actions

### 1. Validate the original examination — no database access

```powershell
C:/xampp/php/php.exe artisan research:docker-simulation validate --dry-run
```

Default source: `storage/app/research/sysadm-docker/System-Ad-test.txt`. Override with `--file=<path>`; use `--points=2` (integer 1–100) if desired. UTF-8 BOM and Windows/newline formats are supported. Questions must be consecutive 1–50 with A–D choices and exactly one Markdown answer-key mapping per number; multiple number/answer pairs per table row are supported. Malformed, missing, repeated or ambiguous content fails. The existing option column is 255 characters; overlong choices fail rather than being truncated.

The source text is not rewritten. Structural numbering/choice labels and newlines become normal quiz records; question wording, choice bodies and key answers remain exact. The source byte SHA-256 and canonical parsed-content SHA-256 are recorded.

### 2. Create/import all four identical assessments

```powershell
C:/xampp/php/php.exe artisan research:docker-simulation setup --run=docker-demo --config=docs/simulation/docker-example.json --dry-run
C:/xampp/php/php.exe artisan research:docker-simulation setup --run=docker-demo --config=docs/simulation/docker-example.json
```

Dry-run is optional but recommended. The command transaction creates one professor, ten synthetic students, two new synthetic classes, one draft experiment, groups/technical simulation consent, four pre/post mappings, one composite topic and approved simulation resource definitions. Accounts use `SIM`/run-specific names and `example.invalid` addresses, with unreported random passwords. No genuine accounts or existing classes are reused. IDs are privately tracked in the registry; dependent records inherit the run through their owned parent graph. This is not genuine informed consent or institutional resource approval.

Each assessment has **50 questions / 200 choices / 50 correct mappings**. Four assessments total **200 / 800 / 200**. Every stored question, choice, correct flag and point value is reconciled against the parsed source. An existing run ID or class code is rejected; a new run intentionally creates a separate simulation. Existing content is never replaced.

There is no quiz publication boolean in the current schema. NULL publication is not a safe draft flag. Assessments are scheduled in the future (default seven days ahead) and the experiment starts in draft. Simulation advances only the process-local clock; it does not publish quizzes for current-time users or change the system clock.

Configuration (`docker-example.json`):

- `recommendation_threshold`: proposed simulation default 70; does not change the old OOP experiment or global/target thresholds.
- `subject_name`, `program`, `quiz_topic`, integer `time_limit` (1–240).
- Optional `class_codes`: exactly `experimental` and `control`, both beginning `SIM-<UPPERCASE-RUN>-`. Real class IDs are deliberately rejected; synthetic isolation takes precedence over reusing live classes.
- Optional ISO-8601 `pretest_opens_at`, `pretest_closes_at`, `posttest_opens_at`, `posttest_closes_at`, ordered in the future with windows longer than five minutes. Example: `2026-12-01T09:00:00+08:00`. Save exact windows in your run config; do not backdate them.
- `resources`: 1–10 title/HTTP(S) URL definitions with `approved_for_simulation=true`. These create run-owned approved-library entries matched to the composite topic and subject/program. URLs are not fetched by the CLI; availability/content quality need manual review. No arbitrary existing resource is reapproved.

### 3. Run deterministic scenarios

```powershell
C:/xampp/php/php.exe artisan research:docker-simulation run --run=docker-demo --dry-run
C:/xampp/php/php.exe artisan research:docker-simulation run --run=docker-demo
```

Both groups use five distinct synthetic students with these pre-test cases:

| Correct / 50 | Percentage | Experimental recommendation at 70% | Control |
|---|---:|---|---|
| 25 | 50% | Yes | No |
| 34 | 68% | Yes | No |
| 35 | 70% | No | No |
| 36 | 72% | No | No |
| 45 | 90% | No | No |

The first N items use their actual correct option texts; the remaining items use an actual incorrect option. Original answers are not changed. The ordinary scoring controller must produce N×configured points and 50 details. Each post-test uses `min(50, N+5)` correct items, solely to exercise matched-pair plumbing. The deliberately constructed +5 items is **not evidence of learning improvement**.

The real submit controller has no simulated-input parameter. The enclosing transaction marks each newly created attempt `is_simulated=true` before commit, so no unmarked attempt is committed. All scoring, recommendations, roadmap displays, test engagement, post-tests and the run report commit together; any mismatch rolls everything back to prepared state. Duplicate simulation execution is rejected.

The existing roadmap controller is rendered for each synthetic student; expected accessibility and resource counts are checked. Each generated recommendation starts, heartbeats and closes one **simulated 30-second** engagement. This checks storage/lifecycle behavior, not browser visibility, real reading or resource comprehension. The process clock and authenticated user are restored even on failure.

### 4. Inspect analytics and export matched pairs

```powershell
C:/xampp/php/php.exe artisan research:docker-simulation results --run=docker-demo
C:/xampp/php/php.exe artisan research:docker-simulation results --run=docker-demo --export
```

Results are read from the saved simulation report; no new evaluation occurs. With the example mapping, expect 20 simulated attempts, 10 matched pairs, two experimental recommendations, zero control recommendations and two closed engagement sessions. Group summaries intentionally have pre mean 70%, post mean 80% for this artificial construction; they are not research findings or a treatment effect.

Export location: `storage/app/simulation-reports/docker-demo/`:

- `SIMULATION-results.json`: source hash, explicit simulation warning, windows, cases and group summaries.
- `SIMULATION-matched-prepost.csv`: `data_origin,run_id,case,group,pre_points,post_points,total_points,pre_percentage,post_percentage`.

No student identifiers, answer key, risk labels or ML predictions are exported. Existing report directories are never overwritten. These files must remain separate from `risk-datasets`, official outcomes, frozen experiments and thesis genuine-participant statistics.

### 5. Preview and clean this run only

```powershell
C:/xampp/php/php.exe artisan research:docker-simulation cleanup --run=docker-demo --dry-run
C:/xampp/php/php.exe artisan research:docker-simulation cleanup --run=docker-demo
```

Cleanup verifies run-owned prefixes, IDs, enrollments, simulated flags and the dependent graph, including legacy relationship columns without SQL foreign keys. Unowned or cross-run dependents block deletion. Only the run's attempts/details, recommendations/engagements, experiment/roster, quizzes/questions/options, resources/topic, activity logs, classes and synthetic accounts are removed transactionally. Other runs, the initialized environment and genuine databases are untouched. Schema/foreign-key failures roll back cleanup. Simulation report files are deliberately retained as labeled evidence; cleanup does not recursively delete files or the database.

## Validation and limits

See `docker-validation.md` for the actual original-file validation, isolated CLI smoke run, test results and known existing suite failures. No question-level recommendation redesign, official label generation, ML fitting/inference, public remote access or deployment configuration change is part of this implementation. Actual research setup and participant enrollment require a separate authorized workflow after the simulation review.
