# System-wide descriptive feature report

## Scope and reporting point

455 student/class rows, 446 distinct students, 8 active enrolled classes. Cutoff: **2026-11-06 12:27:36 Asia/Manila (UTC+08:00)**, captured during current-data preflight. Database read view captured at 2026-11-06 12:33:57. This is not the October 15 historical OOP prediction point.

The population matches the automatic exporter: distinct users.role=student memberships, active lab_sessions and class_student.joined_at <= cutoff. It does not add account-activation, semester, research-consent or experimental-group filters. Current all-class membership has 515 pairs and 506 unique students; 60 pairs in one inactive class are excluded. No eligibility filters were disabled.

All 446 selected students matched local institutional/registration rosters. No selected IDs matched the 50-account test registry; no reviewed test-account patterns were found. No student identities or lookup crosswalk are saved in this report. Account/most-event tables lack explicit synthetic-origin fields, so these checks cannot prove the provenance of every legacy event.

## Important source exclusion

At the current cutoff, unchanged quiz aggregates include mapped posttests for **77 student/class rows**. To satisfy the instruction not to include posttest outcome data, quiz_avg and quiz_attempt_count are empty for these rows, flagged unavailable_source_exclusion. They were not recomputed using an altered formula or replaced with zero. These are reporting redactions, not changes to v5 definitions. Counts from these rows remain in the population denominator. The availability flags and their missingness patterns are descriptive metadata, not predictors.

No outcome scores, target labels, final academic grades, violation fields, identity columns or experiment assignment are exported. Other current learning/activity aggregates follow v5 unchanged; they are not historical early-prediction features.

## Files and columns

- LMMS_All_Students_Engineered_Features.csv: report-local student/class IDs, coarse program category, shared cutoff/version, exactly ten predictor columns and ten availability flags. One student can have several rows across classes; the same report-local student ID is reused. The unique grain is student_report_id + class_report_id.
- LMMS_All_Students_Feature_Summary.csv: 10 overall rows and 80 class/predictor rows. Population counts repeat per feature and must not be summed across feature rows. Numeric availability includes legitimate zeros; zero counts are a subset of numeric availability. Missing counts include both source-null cells and separately counted source exclusions. Completeness is numeric count divided by scope student/class rows.
- LMMS_Feature_Dictionary.csv: exact source/formula/cutoff/zero/missing rules plus current coverage limitations.
- metadata.json: scope, local-connection proof without credentials, read-only transaction details, source hashes and origin/reconstruction limitations.
- validation-report.json: independent population, field, feature, summary and preservation checks.
- checksums.sha256: report-file integrity.

Values are percentages on the original 0-100 scale for quiz_avg/task_avg/submission_rate, seconds for reading fields and counts for count fields. Empty cells are missing or explicitly withheld. Availability values distinguish numeric_zero from missing; no global statistics, imputation or scaling were used.

## Overall availability

| Predictor | Numeric available | Missing | Zero | Withheld source overlap | Coverage |
|---|---:|---:|---:|---:|---:|
| quiz_avg | 185 | 270 | 2 | 77 | 40.66% |
| quiz_attempt_count | 378 | 77 | 193 | 77 | 83.08% |
| task_avg | 240 | 215 | 28 | 0 | 52.75% |
| submission_rate | 285 | 170 | 45 | 0 | 62.64% |
| late_submission_count | 455 | 0 | 313 | 0 | 100.00% |
| materials_accessed | 455 | 0 | 284 | 0 | 100.00% |
| material_session_count | 455 | 0 | 284 | 0 | 100.00% |
| reading_total_seconds | 455 | 0 | 335 | 0 | 100.00% |
| reading_avg_seconds | 120 | 335 | 0 | 0 | 26.37% |
| activity_count | 455 | 0 | 94 | 0 | 100.00% |

## Collection and interpretation limitations

There are zero verified material-duration rows, zero activity-duration sessions and zero verified attendance sessions in the current database. Reading predictors can nevertheless have numeric legacy values: numeric duration availability does not establish verified active engagement. The requested scope excludes attendance_rate and activity_duration_seconds. Current academic grade and violation count are excluded predictors; structured topic JSON is not encoded as one of the ten scalar inputs.

Raw counts depend on class opportunity quantities; averages/rates also depend on assessment difficulty and grading. Source-null task/quiz/reading averages are not silently zero. A zero reading total can mean no measured durations, not proof of no reading. See the dictionary before comparing classes.

The report uses the existing operational enrollment scope, not a verified consenting supervised-study roster. Confirm applicable research authorization/consent and event provenance before broader sharing or inferential research. Local IDs and feature combinations can still be linkable, so this is a privacy-reduced internal adviser report, not a guarantee of irreversible anonymity.

## Difference from the supervised cohort

The frozen experiment has 108 mapped/consented students in two OOP classes, a pre-posttest cutoff of 2026-10-15 17:59:59 and fixed labels/splits. This report spans eight classes and uses current available data; OOP classes currently have 113 operational memberships. It has no target labels, supervised cohort eligibility, training split or new model evaluation. The older October 3 baseline has 329 pairs / 323 students / 6 classes and is preserved.

This dataset is appropriate for descriptive availability and class-opportunity review only. It is not a labeled training dataset, a replacement for the frozen temporal cohort or evidence of ML accuracy. Do not use availability flags, report IDs or program metadata as new model predictors. No frozen artifact, model, inference configuration or database record was modified. Extraction used one InnoDB REPEATABLE READ, READ ONLY consistent snapshot, 4380 SELECT builder queries, zero non-SELECT builder queries, no feature snapshot saves and an explicit rollback.
