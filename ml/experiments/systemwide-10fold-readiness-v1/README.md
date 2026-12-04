# System-wide ten-fold data readiness — NOT supervised training

All 455 active-scope student-class records, 446 report-local students and eight anonymous classes.
Reporting cutoff: November 6, 2026, 12:27:36 Asia/Manila. Ten v5 numeric fields; source checksum verified.
Seed 42. Each row is validation exactly once and training nine times. Zero student overlap within every fold.

## Grouping and balance
HMAC keys are absent from this report and no identity crosswalk was exported. Use its verified student_report_id
to keep all repeated memberships together. This key is not asserted stable across unrelated exports.
The allocator is custom grouped balancing, NOT outcome-stratified StratifiedGroupKFold. It uses only class and
availability/observable-evidence marginals. No At-Risk proxy, target, pseudo-label or model prediction is constructed.
Whole larger groups are placed first, followed by seeded single groups, within five 46-row and five 45-row capacities.
configuration.json records the objective, weights, realized marginals and deterministic tie policy.
No seed search or optimization against performance was performed. Balanced data coverage is not proof of generalization.

| Fold | Training rows | Validation rows | Training students | Validation students | Classes | Group overlap |
|---|---:|---:|---:|---:|---:|---:|
| 1 | 409 | 46 | 400 | 46 | 8 | 0 |
| 2 | 409 | 46 | 400 | 46 | 8 | 0 |
| 3 | 410 | 45 | 403 | 43 | 8 | 0 |
| 4 | 410 | 45 | 403 | 43 | 8 | 0 |
| 5 | 410 | 45 | 401 | 45 | 8 | 0 |
| 6 | 409 | 46 | 400 | 46 | 8 | 0 |
| 7 | 409 | 46 | 400 | 46 | 8 | 0 |
| 8 | 410 | 45 | 401 | 45 | 8 | 0 |
| 9 | 410 | 45 | 404 | 42 | 8 | 0 |
| 10 | 409 | 46 | 402 | 44 | 8 | 0 |

## Evidence accounting
Distinct scored quiz count uses the existing quiz_attempt_count, not retry counts. A withheld count is unknown, not zero.
The 77 quiz-redacted rows are categorized unknown_withheld_quiz_count; any known task submission is only a lower bound.
The source has exactly five total tasks and five classes with a non-null elapsed-task rate. This establishes one task
per such class; their rates are exclusively 0 or 100, so actual submission presence is identifiable for this export.
The workflow fails if that derivation stops being valid; it does not generally multiply rounded rates into counts.
Operational evidence follows observed-learning-v1 on visible values only: zero submission rate alone fails;
a real zero score qualifies. A withheld-only failing row would be indeterminate rather than silently insufficient.
This is not a fresh database evaluation, outcome eligibility proof or revision of any saved risk status.

## Files and interpretation
fold-assignments.csv contains report-local grouping metadata and validation fold only; these are never X.
fold-summary.csv reports ten validation folds and training complements. Feature/class tables contain both partitions.
fold-summary-statistics.csv uses population SD (ddof=0), not confidence intervals or performance variability.
Source NULLs, legitimate zeros and withheld cells are counted separately. No imputation or scaling is performed.
Reported availability does not establish trustworthy active reading or comparable assessment difficulty.
The source scope is operational enrollment, not verified consent for a broader supervised study.
All records remain included even if they fail operational inference evidence checks.
There is no accuracy, precision, recall, F1, outcome class balance or model artifact in this package.

## Reproduce in a new directory
```powershell
ml/.venv/Scripts/python.exe -B ml/tools/prepare_systemwide_folds.py --output ml/experiments/systemwide-10fold-readiness-v1-reproduction
```
Use the recorded environment versions. Do not overwrite this package. Source scripts are copied under source/.
