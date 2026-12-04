# Feature engineering evidence

## Findings before export

The frozen labeled CSV has 108 genuine observations and 45 source columns. The fitted five-fold and ten-fold models use the same ten engineered scalar predictors. The wider v5 schema additionally contains activity_duration_seconds and attendance_rate (both all missing here), structured topic JSON, supporting counts, grouping identifiers, temporal/eligibility metadata, later-outcome measurements and the research target. No predictor-period raw event table is embedded in that CSV. LMMS_Source_Column_Classification.csv classifies every original column.

The existing oop-temporal-labeled-v1.features.csv contains engineered features, not raw-to-feature examples. No raw-to-feature CSV or provenance-bound predictor-event archive was found in the inspected repository/cohort bundle. A database/database.sqlite file exists without a cohort-provenance binding and was not opened. The saved evidence JSON preserves later posttest outcomes, which must never be reused as predictor raw data. This is a scoped archive finding, not proof that no historical backup exists elsewhere.

The inspected builder, temporal exporter and target evaluator match the original provenance hashes. The cohort exporter reconstructed features using StudentRiskFeatureService::build at 2026-10-15 17:59:59 Asia/Manila (UTC+08:00), in a read-only source transaction and without saving feature snapshots. Generic ML-ready exports separate grouping metadata from X; ResearchSnapshotService uses one cutoff/read view, does not save features by default and never creates labels. None of those database-backed commands was executed for this report.

## Files

- LMMS_Feature_Engineering_Dataset.csv: report-local row ID, ten contiguous X columns, and the unchanged academic_risk_status target in the last column. There are exactly 108 rows. Missing values and numeric cell text are copied exactly; no imputation, scaling, new feature calculation or label generation.
- LMMS_Feature_Dictionary.csv: ten formulas, sources, types, missing/zero meanings, cutoff guards and code references. Quiz/score percentages remain 0-100; durations are seconds; counts remain counts.
- LMMS_Raw_to_Feature_Examples.csv: **availability register, not empirical raw examples**. All ten rows are explicitly UNAVAILABLE. Raw-record, intermediate and engineered-result cells are intentionally empty. It lists the exact historical inputs needed; no raw scores, timestamps or counts were invented or reverse-engineered from a feature average.
- LMMS_Source_Column_Classification.csv: all original column roles, without original record values or grouping keys.
- validation-report.json: value/label/privacy/split checks, source mappings/hashes and reconstruction limitations.
- checksums.sha256: reporting-file integrity.

## Privacy and usage

FE_0001 through FE_0108 are presentation-local sequential row identifiers, not derived from student identity or HMAC keys. No names, school IDs, emails, original user IDs, student-group keys, event IDs or identity crosswalk are exported. Class and experiment membership are omitted. Feature combinations may remain linkable; share within the authorized research-review context.

The row ID and target are not predictors. X is exactly: quiz_avg, quiz_attempt_count, task_avg, submission_rate, late_submission_count, materials_accessed, material_session_count, reading_total_seconds, reading_avg_seconds, activity_count. This presentation CSV is **not a training input**: it omits the student_group_key required by the original grouping safeguards. Use the original hash-bound dataset and saved split for any authorized training, never repartition this report. The original 86/22 split and all ten folds remain unchanged.

## Interpretation and reconstruction limits

The label is the existing research-defined later academic-risk endpoint: 37 At-Risk and 71 Not At-Risk, with 36 At-Risk labels due to verified later nonparticipation and only one below-70 result. It is not an official institutional final-grade target. No outcome score, outcome timestamp, risk reason or experiment assignment appears in X.

Material total zero can mean no measurable duration, while reading average remains missing. Legacy recorded durations can contribute; recorded seconds do not automatically establish verified active engagement. Quiz count means one selected valid attempt per quiz, not all retries. Submission rate uses already-due tasks, not future assignments. Full rules are in the dictionary.

Exact original predictor raw-to-feature reconstruction cannot be independently established from the stored aggregates. It would require an authorized, provenance-bound historical extract of quiz attempts/quizzes, tasks/submissions/grades, material logs/materials and activity logs, with original timestamps, applicability and score/denominator fields. Current database values must not substitute for such an archive. Historical raw data availability and comparison against the frozen feature companion must be verified before presenting empirical examples.

No model, database, Laravel/inference code, existing experiment or research artifact was changed. CSV files use UTF-8 BOM and comma delimiters.
