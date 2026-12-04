# Local academic-risk inference and recorded ML analytics

This integration is for the Windows/XAMPP thesis-defense demonstration only.
Production infrastructure and deployment are outside scope. Inference is disabled
by default and requires **both APP_ENV=local and an explicit inference flag**.
New pages also require an authenticated, activated account and a loopback client
IP (127.0.0.1 or ::1). Remote requests and production environments receive 404.

## Architecture and model

Laravel authorizes the class/student -> unchanged StudentRiskFeatureService::build
and modelInput -> exact ten-field projection -> Symfony Process JSON stdin ->
`ml/tools/predict_student.py` -> trusted frozen imblearn pipeline -> JSON stdout ->
saved local monitoring result. No shell-interpolated commands or research feature
snapshots are created. Class/student IDs never reach Python.

Artifact: `ml/results/oop-temporal-final-candidate-v1/final-model.joblib`.
Version: `oop-temporal-final-candidate-v1`; RBF SVC C=1,gamma=auto. Model SHA-256:
`e71469f2297a955687812fbcacdddfdce2ecd69acf6f6d0f7bde84978d96a645`.
The inference helper pins the reviewed manifest and model hashes, verifies the
feature-list hash/order and fitted parameters, and checks dependency versions.
An arbitrary configured model path is rejected. Never load untrusted joblib files.

X, in order: quiz_avg, quiz_attempt_count, task_avg, submission_rate,
late_submission_count, materials_accessed, material_session_count,
reading_total_seconds, reading_avg_seconds, activity_count. No other columns,
identifiers, outcomes, topic JSON or treatment assignment enter X.

Missing numeric cells are JSON null, not zero. Legitimate zeros are preserved.
Laravel explicitly converts numeric strings to float/null for quiz_avg, task_avg,
submission_rate, reading_total_seconds and reading_avg_seconds, and int/null for
the five count fields before serialization. Empty numeric cells remain null;
booleans, nonnumeric values and fractional counts fail safely. Encoding preserves
zero fractions (for example, 50.0) and sends the exact two-key envelope via stdin.
The stored imputer/scaler are applied, never fitted. imblearn Pipeline.predict
skips its fit-only SMOTE step; no sampling or synthetic rows are produced.
Results are binary statuses, not probabilities or confidence percentages.

## Local setup (Windows / XAMPP)

Use the existing pinned Python environment. If restoring dependencies is necessary,
create a dedicated virtual environment and install `ml/requirements-lock.txt`;
do not run composer setup, migrations, training scripts or a Python web service.
The recorded library versions are required; the original environment used
Python 3.13.9. Test from the repository root:

```powershell
ml/.venv/Scripts/python.exe -m pytest ml/tests/test_inference.py -q
php artisan test --filter=LocalResearchMlTest
```

For the local defense app, manually set the following in local `.env` only:

```dotenv
APP_ENV=local
RESEARCH_ML_LOCAL_INFERENCE=true
RESEARCH_ML_PYTHON=ml/.venv/Scripts/python.exe
RESEARCH_ML_MODEL_PATH=ml/results/oop-temporal-final-candidate-v1/final-model.joblib
RESEARCH_ML_MODEL_VERSION=oop-temporal-final-candidate-v1
```

These contain no credentials. Defaults already provide the relative executable,
model path and version; only the enable flag needs changing in an existing local
environment. If local configuration is cached, `php artisan config:clear` is a
manual local-only activation step. It was not run by this implementation.
Serve through local XAMPP or an existing loopback Laravel server. Do not expose
this demonstration remotely or alter MySQL exposure. No production setup required.

To disable, set `RESEARCH_ML_LOCAL_INFERENCE=false` and refresh local cached
configuration if applicable. Executable and model settings may be relative to the
Laravel base directory or absolute local file paths; the runner resolves both
with realpath before constructing a Process argument array. No machine-specific
path is hardcoded and the working directory is the resolved Laravel base path.
On Windows, the runner explicitly inherits SystemRoot from the parent OS
environment (falling back to WINDIR). Symfony normally filters inherited
variables against $_SERVER, which can omit SystemRoot under php artisan serve.
Without it, Windows socket initialization can raise WinError 10106 while loading
sklearn/joblib, even though the same payload works from a terminal. This process
environment fix does not change Python validation, preprocessing or feature values.
No process executes when disabled. Recorded analytics
can still be viewed locally without Python.

## Pages and authorization

- `/local-research-ml`: eligible classes for the current user.
- `/local-research-ml/classes/{class}/my-status`: student own status only.
- `/local-research-ml/classes/{class}`: authorized professor/admin class monitoring.
- POST `/local-research-ml/classes/{class}/evaluate-all`: authorized class-wide evaluation.
- `/local-research-ml/classes/{class}/students/{student}`: authorized staff indicators.
- `/local-research-ml/analytics`: admin-only frozen research evaluation.

POST the own-status or staff-student URL to Evaluate Risk. GET never invokes
Python. POST uses CSRF and a ten-per-minute rate limit. Professors are restricted
to faculty_id-owned classes; students must be enrolled in the active class with
joined_at <= now. Admins can monitor eligible students system-wide. The model's
historical roster does not authorize access to present-day student records.

Links appear locally in Student Dashboard (Academic Support), Professor Classroom
(Academic Risk Monitoring), and Admin Research Experiments (ML Analytics).
No production navigation changes appear. Existing control/experimental roadmap
authorization remains unchanged; evaluation creates no recommendations.

## Saved local monitoring and bulk evaluation

`student_risk_predictions` stores one current row per user/class/model version,
enforced by a unique index. Columns: user_id, lab_session_id, risk_status,
model_version, evaluated_at, evaluation_source and timestamps. Foreign keys
reference users/lab_sessions with cascade deletion. StudentRiskPrediction exposes
user() and labSession() relationships.

The existing risk_predictions table requires a research feature snapshot and is
not repurposed. The new additive migration is
`2026_10_26_000001_create_student_risk_predictions_table.php`. Apply only to the
intended local database after backup/review; no production migration is part of
this demonstration. No existing research tables/rows are altered.

Successful manual evaluation upserts at_risk/not_at_risk with source=manual.
Insufficient evidence upserts insufficient_data with an evaluation timestamp.
Errors, timeouts, disabled inference and save failures do not erase a previous
valid row or create an error-status row. No probabilities, input features,
ground-truth labels, posttests, synthetic rows or frozen metrics are stored.
Read current status using the configured model_version only; a different
version's stored result is not silently displayed.

Authorized professor/admin views share these saved statuses with the student.
The student dashboard has a class selector and reads the student's own saved
status/time without executing Python. No saved record means Not Yet Evaluated;
a saved insufficient_data record means Insufficient Data, with its last attempt
time. Previously saved statuses remain readable while inference is disabled.
New evaluations replace the current row rather than creating a history.

Evaluate All Students is an explicit CSRF-protected POST, throttled to three
requests/minute. It iterates the full current eligible roster, not just the
displayed page, and uses the unchanged feature builder/process/model per student.
Each result saves independently; one failure does not roll back others. The
summary shows attempted/evaluated, At-Risk, Not At-Risk, Insufficient Data and
Failed counts. Error details stay in local logs without student identifiers.
This synchronous local action removes PHP's overall execution limit while keeping
the 20-second timeout on each Python process. It may take a few minutes for a
large class. The button disables after submission; keep the page open for summary.
No queue or Python service is required.

Re-evaluate on a class row returns to monitoring with the updated saved status.
Opening any monitoring/dashboard page only reads saved results and indicators;
no automatic Python executions. Eligibility remains active class, student role
and joined_at <= current time, with faculty ownership/admin authorization.
Normal existing Laravel session/auth behavior is unaffected.

Staff see observed Student Learning Indicators, topic performance and existing
review-topic/roadmap statuses. These are not per-predictor explanations of the
model decision; no contribution analysis or new weak-topic threshold is added.

## Topic-based Learning Support (read-only)

Risk classification and learning support remain independent. The support summary
does not accept risk status and never invokes inference or recommendation
generation. The saved risk affects emphasis in the view only: At-Risk plus an
accessible existing recommendation shows Academic Support Recommended and a
prominent View My Learning Roadmap button. Not At-Risk never suppresses existing
topic recommendations. Insufficient Data shows the need for more evidence and
keeps normal roadmap access, without generating resources.

LearningRecommendationService now exposes its original read-only pretest/context
check and resource-matching queries as shared helpers. The original generator
uses those same helpers; its threshold, triggers, resource scopes and firstOrCreate
behavior are unchanged. Weak topics use the experiment's configured
weak_topic_threshold, not the SVM's target boundary or a new default threshold.
Only consented experimental participants with recommendations enabled in an active
experiment have personalized roadmap access. Existing per-resource roadmap
authorization remains untouched. Control/withdrawn/inactive access is not expanded.

LearningSupportSummaryService reads existing recommendations as original topic
evidence. For unrecorded support, it can inspect valid non-simulated mapped pretest
attempts using the existing eligible experiment/window and threshold check. It
conservatively requires quiz updated_at <= attempt created_at so later edits or
retagging cannot manufacture new topic evidence for historical assessments.
Missing provenance/untagged assessments do not become zero scores or invented
topics. Existing recommendation records retain their recorded topic even after a
quiz is edited. Tasks retain their topic indicators; no task-driven recommendation
rule is introduced because the existing generator is pretest-driven.

Resource matching reuses same-class professor materials and approved library
resources through learning_resource_topic, with the existing class-code/canonical
subject-key and compatible-program rules. Resources Available means at least one
currently eligible resource is already linked to an accessible existing roadmap
recommendation. Staff can inspect topic/title/status and recorded engagement count
in the authorized Student Learning Indicators page; no resource URLs or other
students' roadmap endpoints are exposed.

Other states are No Weak Topic Identified, No Approved Resources, Insufficient
Learning Evidence and Learning Support Restricted. If a matching resource was
approved later but no existing recommendation links it, the truthful additional
state is Approved Resources Not Yet on Roadmap. This feature does not regenerate
historical recommendations or claim that an empty roadmap contains resources.
No automatic backfill, new recommendation records or display/open/engagement
updates occur when viewing these summaries.

Professor/Admin monitoring adds Weak Topic(s), Learning Support and a link to the
authorized support summary. Student dashboard and own-status page share the same
summary. No new routes, migrations or database changes are needed for this
read-only integration. The existing roadmap still controls all resource opens
and engagement recording when students explicitly choose to use it.

## Recorded research versus current local prediction

Admin analytics reads the pinned final-candidate manifest, metrics and feature
list, plus baseline/imbalance manifests whose hashes are bound in that frozen
manifest. There are no database queries for cohort counts/metrics and no Python
process. Missing/tampered artifacts show a safe unavailable page. Windows path
separators in the archived source inventory are normalized when verifying hashes.

The 108-row research cohort, labels, split and metrics remain historical facts.
The current-prediction path uses an in-memory feature build at one current cutoff
per student/class. All eligible observations follow existing v5 rules, including
simulated-attempt exclusion; no outcome tables or risk-label rules are consulted.
Its current observation window is different from the original October 15 research
cutoff. This is a demonstration, not a new validation of current-cohort performance.

If all averages/rates are unknown and observed counts/totals are absent or zero,
the CLI abstains as insufficient_data. An observed quiz average of zero is valid
evidence. This is a demo abstention rule, not a change to v5 feature calculations
or the academic target boundary. Null values with other available evidence use
the existing fitted imputer. No artificial durations or grades are inferred.

36/37 research risk cases represent later nonparticipation; only one represents
below-70 performance. With 22 holdout students and five risk cases, each changes
recall by 20 points. The endpoint is not validated failing-grade prediction.
Student pages use supportive language, show no probabilities or training metrics,
and link to My Learning Roadmap.

## Failure handling and checks

Disabled inference, unavailable Python/model, pinned-version/hash mismatch, process
timeout (20 seconds), malformed JSON and invalid feature/output schemas fail safely.
These operational statuses are not official outcomes, research ground truth or
new Chapter 4 observations. Frozen analytics never query this monitoring table.
Do not export these predictions as training labels or revise recorded research
cohort counts/metrics from them.

No raw stderr/tracebacks, identifiers or predictor values are logged/displayed.
On ProcessFailedException, local diagnostic logs include exit code, resolved
Python/model paths and working directory, sanitized stdout status/error code,
and redacted stderr length/exception types. Arbitrary messages, predictor echoes
and non-JSON output are suppressed. A debug entry records predictor types only.
UI errors remain generic; resolved paths are for local developer logs only.
JSON uses strict numeric and
column validation, rejects NaN/duplicate keys, and caps input/output size.

The direct CLI accepts JSON stdin with exactly `model_version` and `predictors`
(all ten keys, each a number or null). It outputs JSON only; exit 0 means success
or insufficient_data, exit 2 means unavailable/invalid. Do not pass identities or
outcomes. The Python inference tests include a trusted-artifact prediction smoke
test with fabricated feature inputs and forbid fitting/resampling during prediction.

Run full checks with `php artisan test`, from ml/ `.venv/Scripts/python.exe -m pytest -q`,
and `node --test tests/js/activity-engagement.test.cjs tests/js/material-engagement.test.cjs`.
Laravel tests use isolated SQLite fixtures; Python software fixtures do not alter
research datasets. Frozen artifact SHA-256 inventories should remain unchanged.
