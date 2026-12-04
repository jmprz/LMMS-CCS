# Model simulation: implementation evidence and safe demonstration plan

Audit: **2026-11-13**. No application request, database read/write, inference or demonstration was executed. This is a proposed capture procedure, not proof that a fresh simulation succeeded.

## Which model would the demonstration use?

| Identity | Operational-reference five-fold package | Separate ten-fold research candidate |
|---|---|---|
| Path | `ml/results/oop-temporal-final-candidate-v1/final-model.joblib` | `ml/results/oop-temporal-10fold-v1/svm-tuning/svm__smote.joblib` |
| SVM | RBF, C=1, gamma=auto | RBF, C=2, gamma=scale |
| Treatment | Training-only SMOTE | Training-only SMOTE; experimental pending adviser approval |
| Evaluation design | Historical five-fold development CV; reused 22-person holdout | Ten saved group-aware development folds; reused holdout separately |
| Application mapping | Default in `config/research_ml.php`; model/version/hash pinned in Python | Not mapped to Laravel inference; cannot simply be substituted into the strict runner |

The audit verifies files and code defaults, not the effective running server or production deployment. Environment overrides and cached runtime configuration were not bootstrapped. Python only trusts the pinned five-fold path/manifest/model; current ten-fold research preference does not change the operational model.

Five-fold pinned model SHA-256: `e71469f2297a955687812fbcacdddfdce2ecd69acf6f6d0f7bde84978d96a645`.
Pinned manifest SHA-256: `1c883807c17ec52b104d191c3e9b1347227a67980c14e2426932a06b0aa17ff7`.
Both match actual saved bytes. The manifest records dependency versions (Python 3.13.9; NumPy/pandas 2.3.3; SciPy 1.16.2; scikit-learn 1.7.2; imbalanced-learn 0.14.0; joblib 1.5.2; threadpoolctl 3.6.0); installed versions were not re-executed/verified in this audit.

## Existing workflow and controls

| Step | Exact implementation |
|---|---|
| Authentication / ownership | `routes/research_ml.php` is included inside existing auth/verified/activated routes; `EnsureLocalResearchDemo` requires local environment and loopback IP. Controller/service enforce admin or owning professor; students can view/evaluate their own eligible record |
| Roster eligibility | `LocalRiskMonitoringService::eligibleStudents()` requires student role, class membership with `joined_at <= now()`; management requires active class |
| Current values | `RiskPredictionService::indicators()` builds unchanged v5 features at one current cutoff and projects exactly ten predictors; numeric strings normalize to JSON numbers, NULL stays NULL |
| Operational gate | `OperationalRiskEvidence::qualifies()` accepts recorded quiz/task/reading averages including genuine zero; positive evidence counts/totals; or positive submission rate. Zero submission rate alone fails |
| Process | `LocalRiskPythonRunner::run()` resolves absolute paths, working directory and sends strict JSON via STDIN to `ml/tools/predict_student.py`; 20-second child timeout |
| Trusted prediction | `ml/lmms_ml/inference.py` verifies schema, hashes, dependency versions and pipeline contract; `pipeline.predict()` uses fitted imputation/scaling and skips fit-only sampling |
| Response | Success includes `status`, `prediction`, `model_version`, `evaluated_at`, `predictors_used`; Laravel checks exact predictor echo, valid label, model version and timestamp. Invalid/process failures become unavailable, not At-Risk |
| Persistence | Explicit evaluation writes only recognized results to `student_risk_predictions`. Replacement archives prior status/context in `student_risk_prediction_revisions` transactionally; failure retains previous state |
| Display | `research-ml/classroom.blade.php`, `indicator-modal-content.blade.php`, `evaluation-context.blade.php`, `status.blade.php` distinguish saved status/time from reconstructed current indicators |

The exact predictor contract is: `quiz_avg`, `quiz_attempt_count`, `task_avg`, `submission_rate`, `late_submission_count`, `materials_accessed`, `material_session_count`, `reading_total_seconds`, `reading_avg_seconds`, `activity_count`. No identity, experiment assignment, outcome or label enters X.

Direct Python intentionally retains the older evidence gate accepting non-null zero submission rate. Laravel applies the stricter operational gate first (`docs/operational-risk-evidence.md`). Use Laravel, not an isolated CLI call, to demonstrate operational abstention. Gate eligibility does not establish assessment sufficiency or cross-subject validity.

## GET versus evaluation

- `GET /local-research-ml`: admin aggregation service reads saved current-model statuses only; no feature reconstruction or Python. Counts are student-class memberships; unique students are separate.
- `GET /local-research-ml/classes/{class}` and `/classes/{class}/students/{student}`: saved results plus current indicators; no prediction or persistence.
- `GET /local-research-ml/classes/{class}/students/{student}/indicators`: authorized read-only modal, no Python.
- `POST /local-research-ml/classes/{class}/students/{student}`: explicit CSRF-protected individual evaluation; `return_to=monitoring` returns to the roster.
- `POST /local-research-ml/classes/{class}/evaluate-all`: explicit bulk evaluation; **do not use for the audit or a minimal demonstration**.
- Student self-evaluation uses POST `/local-research-ml/classes/{class}/my-status`.

POST routes write operational predictions. They are not read-only audit commands. None was called here.

## Safe reproducible demonstration, for separate authorization

1. Use an approved disposable local copy, with de-identified existing records and access limited to loopback. Verify that copy's connection before any POST. Do not change the current research database or invent research participants for the capture.
2. Record code revision, effective local model/version/path, model/manifest hashes and installed dependency check. Stop on any mismatch; do not relax trusted-artifact checks.
3. Select an existing eligible OOP-context case with genuine source evidence and, if available, an existing evidence-free case. Use report-local case labels in public captures; redact names, IDs and URLs carrying private keys/identifiers.
4. Open View Indicators. Capture all ten numerical/NULL values, current cutoff, opportunity/evidence summary, saved status and saved evaluation timestamp. Label these as **current reconstructed indicators**, not historical saved inputs.
5. Only with authorization for writes to that disposable copy, issue a single explicit Evaluate Risk/Re-evaluate POST. Capture a sanitized trace of actual runtime input and validated Python response in memory plus a before/after UI capture. Do not put sensitive payloads or arbitrary stderr in application logs.
6. Capture actual returned classification and saved timestamp/model in the copy. For a no-evidence case, capture `insufficient_data` with **Python not invoked**; that result is Laravel abstention, not proof of an SVM prediction. A qualifying case must show the real process response to demonstrate the model.
7. Reload via GET to demonstrate saved-state display without additional inference. Keep prior-state/revision evidence if replacing an existing result. Do not stage a guaranteed class by adjusting real feature values.
8. Annotate the capture: “local software demonstration of five-fold C=1/auto model; not a new accuracy study or validation of non-OOP predictions.” Keep names/payloads out of the public appendix and retain approved private provenance separately.

Current indicators can change between a modal GET and evaluation POST; even an immediately preceding screenshot is not proof of the exact input vector. A controlled response capture is needed to bind exact inputs to the actual response. Any new trace/export instrumentation would require a separate reviewed implementation request.

## Proof currently available / absent

The joblib, hash-bound manifest and actual response-validation/process code exist. Tests in `LocalResearchMlTest.php`, `OperationalRiskEvidenceTest.php`, `LocalRiskPersistenceTest.php`, `RiskIndicatorModalTest.php` and `LocalRiskDashboardTest.php` cover process fixtures, abstention, errors, permissions, GET non-execution and history. Test source is not a fresh manual simulation recording; no tests were run here.

The persistence schema saves status, version, evaluated time, source, cutoff and evidence-policy version, **not the complete predictor payload or raw Python response**. Historical exact input reconstruction cannot be promised. No privacy-reviewed current end-to-end capture was located in the audited research packages. The panel's proof requirement therefore still needs a separately authorized, recorded demonstration.

Documentation drift: early `docs/local-ml-inference.md` text says replacements create no history; current service code and the operational policy correctly describe revision archiving. Frozen research packages and deployment are left unchanged.
