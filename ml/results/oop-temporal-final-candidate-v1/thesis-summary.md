# Thesis summary: selected genuine temporal ML candidate

**Final candidate: SVM + SMOTE (RBF, C=1, gamma=auto).** Selected primarily for training-only CV minority-class recall, F1 and balanced accuracy. No universal-optimality claim.

108 real students/rows, 10 frozen-v5 scalar predictors; 86 training / 22 holdout; seed 42; five saved training-group CV folds; student overlap zero.

**Interpretation:** 36/37 at-risk labels are verified later nonparticipation; only one is below-70 performance. The endpoint is combined research-defined academic risk, especially later nonparticipation, not validated failing-grade prediction. There are five at-risk holdout cases; each changes recall by 20 percentage points.

## 1. Six-model real-only baseline

Recorded fixed-holdout metrics, positive class at_risk.

| Model | Accuracy | Precision | Recall | Specificity | F1 | Balanced accuracy | AUC |
|---|---|---|---|---|---|---|---|
| logistic regression | 86.36% | 100.00% | 40.00% | 100.00% | 0.571 | 70.00% | 0.782 |
| decision tree | 72.73% | 33.33% | 20.00% | 88.24% | 0.250 | 54.12% | 0.412 |
| random forest | 68.18% | 25.00% | 20.00% | 82.35% | 0.222 | 51.18% | 0.559 |
| gradient boosting | 77.27% | 50.00% | 20.00% | 94.12% | 0.286 | 57.06% | 0.276 |
| svm | 77.27% | 50.00% | 20.00% | 94.12% | 0.286 | 57.06% | 0.688 |
| knn | 77.27% | 50.00% | 20.00% | 94.12% | 0.286 | 57.06% | 0.712 |

## 2. SVM imbalance-strategy comparison

All use the same ten predictors, seed, holdout and training folds.

| Strategy | CV recall | CV F1 | CV BA | Test recall | Test specificity | Test F1 | Test BA | Test AUC |
|---|---|---|---|---|---|---|---|---|
| none | 40.73% | 0.437 | 60.03% | 20.00% | 94.12% | 0.286 | 57.06% | 0.688 |
| class_weight | 78.17% | 0.597 | 67.54% | 80.00% | 70.59% | 0.571 | 75.29% | 0.688 |
| random_over | 78.17% | 0.618 | 69.77% | 60.00% | 70.59% | 0.462 | 65.29% | 0.653 |
| smote | 83.17% | 0.632 | 71.50% | 80.00% | 70.59% | 0.571 | 75.29% | 0.688 |

## 3. Bounded SVM tuning (training CV only)

Means +/- population SD across five folds; not confidence intervals. Both strategy choices were locked before either holdout evaluation. No kernel/seed/threshold search.

| Strategy | C | Gamma | CV recall | CV F1 | CV BA | CV AUC |
|---|---|---|---|---|---|---|
| class_weight | 0.5 | scale | 78.17% +/- 18.64% | 0.581 +/- 0.123 | 65.77% +/- 8.51% | 0.718 +/- 0.129 |
| class_weight | 0.5 | auto | 78.17% +/- 18.64% | 0.581 +/- 0.123 | 65.77% +/- 8.51% | 0.718 +/- 0.129 |
| class_weight | 1.0 | scale | 78.17% +/- 18.64% | 0.597 +/- 0.130 | 67.54% +/- 9.36% | 0.678 +/- 0.110 |
| class_weight | 1.0 | auto | 78.17% +/- 18.64% | 0.597 +/- 0.130 | 67.54% +/- 9.36% | 0.678 +/- 0.110 |
| class_weight | 2.0 | scale | 73.17% +/- 21.89% | 0.568 +/- 0.172 | 64.27% +/- 13.26% | 0.662 +/- 0.131 |
| class_weight | 2.0 | auto | 73.17% +/- 21.89% | 0.568 +/- 0.172 | 64.27% +/- 13.26% | 0.662 +/- 0.131 |
| smote | 0.5 | scale | 83.17% +/- 20.39% | 0.622 +/- 0.132 | 70.50% +/- 9.55% | 0.692 +/- 0.107 |
| smote | 0.5 | auto | 83.17% +/- 20.39% | 0.622 +/- 0.132 | 70.50% +/- 9.55% | 0.689 +/- 0.107 |
| smote | 1.0 | scale | 83.17% +/- 20.39% | 0.632 +/- 0.143 | 71.50% +/- 10.49% | 0.671 +/- 0.101 |
| smote | 1.0 | auto | 83.17% +/- 20.39% | 0.632 +/- 0.143 | 71.50% +/- 10.49% | 0.673 +/- 0.102 |
| smote | 2.0 | scale | 83.17% +/- 20.39% | 0.638 +/- 0.136 | 72.27% +/- 10.15% | 0.674 +/- 0.118 |
| smote | 2.0 | auto | 83.17% +/- 20.39% | 0.638 +/- 0.136 | 72.27% +/- 10.15% | 0.681 +/- 0.115 |

Locked choices: SMOTE C=1,gamma=auto; weighted comparator C=0.5,gamma=scale. Selection-policy similarity bands explain why the selected configuration need not have the largest numerical value in every CV column. Tuning offered no material classification gain.

## 4. Final candidate performance

| Metric | Training CV mean | CV population SD | Recorded holdout |
|---|---|---|---|
| Accuracy | 65.23% | 14.50% | 72.73% |
| Precision | 55.92% | 17.69% | 44.44% |
| Recall | 83.17% | 20.39% | 80.00% |
| Specificity | 59.82% | 20.17% | 70.59% |
| F1 | 0.632 | 0.143 | 0.571 |
| Balanced accuracy | 71.50% | 10.49% | 75.29% |
| AUC | 0.673 | 0.102 | 0.688 |

Confusion matrix [[TN,FP],[FN,TP]]: [[12, 5], [1, 4]]. These are previously recorded results, not new evaluations.

## Principal non-resampling comparator

| Candidate | C / gamma | CV recall | CV F1 | CV BA | CV AUC | Recall SD |
|---|---|---|---|---|---|---|
| Selected SMOTE SVM | 1 / auto | 83.17% | 0.632 | 71.50% | 0.673 | 20.39% |
| Selected weighted SVM comparator | 0.5 / scale | 78.17% | 0.581 | 65.77% | 0.718 | 18.64% |
| Untuned weighted SVM comparator | 1 / scale | 78.17% | 0.597 | 67.54% | 0.678 | 18.64% |

Balanced weighting achieved the same holdout confusion matrix while avoiding interpolated observations. Its weaker CV minority metrics support retaining it as the main comparator rather than suppressing the alternative.

## SMOTE disclosure and inference limits

SMOTE was confined to training folds and the final 86-student training fit. CV validation and holdout observations stayed genuine. No synthetic FPROG records or synthetic holdout observations were used. Selection was based on training CV. The holdout had already been inspected in previous studies and is not independent confirmation.

- Only 108 genuine students from two OOP classes: 86 training and 22 holdout. There are five at-risk holdout students; each changes sensitivity by 20 percentage points.
- 36 of 37 at-risk labels represent verified later posttest nonparticipation; only one represents below-70 performance. This primarily models the combined research-defined academic-risk endpoint, particularly later nonparticipation. It is not validated prediction of failing grades.
- The holdout was inspected in earlier baseline, imbalance and tuning studies. It is not a fresh independent test; final candidate designation does not erase that limitation.
- CV configuration selection and performance reporting used the same five training folds, without nested CV. Fold means can be optimistic; population SD is not a confidence interval.
- SMOTE introduces interpolated feature-space points, potentially fractional counts and educationally implausible combinations. These are not additional students or genuine observations.
- Experimental/control assignment remains outside X, but intervention, assessment difficulty and class opportunity differences may confound interpretation.
- Task and reading evidence have substantial missingness; existing reading totals can include legacy measurements. Numeric coverage does not prove verified active engagement.
- No claim of universal optimality, calibrated probabilities, external validity, deployment readiness or an institutional final-grade target. No full-cohort refit has been performed.
