# Model card: genuine OOP temporal final candidate v1

**Selected thesis ML candidate: RBF SVM + SMOTE, C=1, gamma=auto.** Research analysis artifact; not a claim of universal optimality or deployment validation.

108 real students/rows, 10 frozen-v5 scalar predictors; 86 training / 22 holdout; seed 42; five saved training-group CV folds; student overlap zero.

## Intended endpoint and population

The combined research-defined academic-risk endpoint concerns later posttest nonparticipation or below-70 performance in OOPRG_2A/2B, using cutoff 2026-10-15 17:59:59 UTC+08. Of 37 at-risk cases, 36 are verified nonparticipation and one is below-70 performance. It primarily reflects this combined endpoint, particularly later nonparticipation; it is not validated prediction of failing grades.

## Fitted pipeline and inputs

`quiz_avg`, `quiz_attempt_count`, `task_avg`, `submission_rate`, `late_submission_count`, `materials_accessed`, `material_session_count`, `reading_total_seconds`, `reading_avg_seconds`, `activity_count`.

Training-fold median imputation -> training-fold StandardScaler -> fit-only SMOTE -> SVC. Missingness remains distinct from legitimate zeros. SMOTE: k_neighbors=5, sampling_strategy=auto, random_state=42. SVC retains the recorded remaining defaults, with probability=False; AUC uses decision scores, not calibrated probabilities. Target mapping: not_at_risk=0, at_risk=1. Default SVC decision boundary is unchanged.

The copied final artifact was already fitted on the 86 training students only; no full-cohort refit. Its SMOTE fit added 22 interpolated points, yielding 108 effective training rows. These are not extra genuine students. SMOTE was applied separately within training folds; all validation/holdout rows remained genuine. No synthetic FPROG records were used.

## Recorded performance

| Metric | Training CV mean | CV population SD | Recorded holdout |
|---|---|---|---|
| Accuracy | 65.23% | 14.50% | 72.73% |
| Precision | 55.92% | 17.69% | 44.44% |
| Recall | 83.17% | 20.39% | 80.00% |
| Specificity | 59.82% | 20.17% | 70.59% |
| F1 | 0.632 | 0.143 | 0.571 |
| Balanced accuracy | 71.50% | 10.49% | 75.29% |
| AUC | 0.673 | 0.102 | 0.688 |

Confusion matrix [[TN,FP],[FN,TP]]: [[12, 5], [1, 4]]. No evaluation was rerun during packaging.

## Comparator

SVM + balanced class weights remains the principal non-resampling comparator.

| Candidate | C / gamma | CV recall | CV F1 | CV BA | CV AUC | Recall SD |
|---|---|---|---|---|---|---|
| Selected SMOTE SVM | 1 / auto | 83.17% | 0.632 | 71.50% | 0.673 | 20.39% |
| Selected weighted SVM comparator | 0.5 / scale | 78.17% | 0.581 | 65.77% | 0.718 | 18.64% |
| Untuned weighted SVM comparator | 1 / scale | 78.17% | 0.597 | 67.54% | 0.678 | 18.64% |

See selection-rationale.md for trade-offs.

## Limitations

- Only 108 genuine students from two OOP classes: 86 training and 22 holdout. There are five at-risk holdout students; each changes sensitivity by 20 percentage points.
- 36 of 37 at-risk labels represent verified later posttest nonparticipation; only one represents below-70 performance. This primarily models the combined research-defined academic-risk endpoint, particularly later nonparticipation. It is not validated prediction of failing grades.
- The holdout was inspected in earlier baseline, imbalance and tuning studies. It is not a fresh independent test; final candidate designation does not erase that limitation.
- CV configuration selection and performance reporting used the same five training folds, without nested CV. Fold means can be optimistic; population SD is not a confidence interval.
- SMOTE introduces interpolated feature-space points, potentially fractional counts and educationally implausible combinations. These are not additional students or genuine observations.
- Experimental/control assignment remains outside X, but intervention, assessment difficulty and class opportunity differences may confound interpretation.
- Task and reading evidence have substantial missingness; existing reading totals can include legacy measurements. Numeric coverage does not prove verified active engagement.
- No claim of universal optimality, calibrated probabilities, external validity, deployment readiness or an institutional final-grade target. No full-cohort refit has been performed.
