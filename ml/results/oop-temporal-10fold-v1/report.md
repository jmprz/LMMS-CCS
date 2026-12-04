# Separate ten-fold OOP experiment

108 genuine students; 86 training / 22 reused holdout; seed 42; ten frozen v5 predictors.

**SMOTE is experimental pending adviser approval. No model is automatically approved or deployed.**

## Folds

| Fold | Fit | Validation | Fit At-Risk | Validation At-Risk | Overlap |
|---|---|---|---|---|---|
| 1 | 77 | 9 | 29 | 3 | 0 |
| 2 | 77 | 9 | 28 | 4 | 0 |
| 3 | 77 | 9 | 31 | 1 | 0 |
| 4 | 77 | 9 | 30 | 2 | 0 |
| 5 | 77 | 9 | 28 | 4 | 0 |
| 6 | 77 | 9 | 27 | 5 | 0 |
| 7 | 78 | 8 | 26 | 6 | 0 |
| 8 | 78 | 8 | 31 | 1 | 0 |
| 9 | 78 | 8 | 31 | 1 | 0 |
| 10 | 78 | 8 | 27 | 5 | 0 |

## Baseline: training CV means

| Variant | accuracy | precision | recall_sensitivity | specificity | f1 | balanced_accuracy | roc_auc |
|---|---|---|---|---|---|---|---|
| logistic_regression | 63.89% | 47.50% | 29.67% | 84.79% | 0.297 | 57.23% | 0.571 |
| decision_tree | 51.25% | 22.50% | 21.83% | 69.75% | 0.194 | 45.79% | 0.490 |
| random_forest | 62.64% | 48.00% | 41.50% | 71.68% | 0.405 | 56.59% | 0.575 |
| gradient_boosting | 55.69% | 36.00% | 37.00% | 61.92% | 0.336 | 49.46% | 0.457 |
| svm | 63.61% | 44.50% | 39.17% | 81.27% | 0.349 | 60.22% | 0.734 |
| knn | 63.61% | 46.67% | 58.17% | 72.43% | 0.447 | 65.30% | 0.643 |

## Baseline: previously inspected fixed holdout

| Variant | accuracy | precision | recall_sensitivity | specificity | f1 | balanced_accuracy | roc_auc |
|---|---|---|---|---|---|---|---|
| logistic_regression | 86.36% | 100.00% | 40.00% | 100.00% | 0.571 | 70.00% | 0.782 |
| decision_tree | 72.73% | 33.33% | 20.00% | 88.24% | 0.250 | 54.12% | 0.412 |
| random_forest | 68.18% | 25.00% | 20.00% | 82.35% | 0.222 | 51.18% | 0.559 |
| gradient_boosting | 77.27% | 50.00% | 20.00% | 94.12% | 0.286 | 57.06% | 0.276 |
| svm | 77.27% | 50.00% | 20.00% | 94.12% | 0.286 | 57.06% | 0.688 |
| knn | 77.27% | 50.00% | 20.00% | 94.12% | 0.286 | 57.06% | 0.712 |

## Imbalance: training CV means

| Variant | accuracy | precision | recall_sensitivity | specificity | f1 | balanced_accuracy | roc_auc |
|---|---|---|---|---|---|---|---|
| logistic_regression__none | 63.89% | 47.50% | 29.67% | 84.79% | 0.297 | 57.23% | 0.571 |
| logistic_regression__class_weight | 55.42% | 35.98% | 57.17% | 52.54% | 0.402 | 54.85% | 0.576 |
| logistic_regression__random_over | 54.17% | 33.81% | 49.67% | 52.54% | 0.371 | 51.10% | 0.576 |
| logistic_regression__smote | 58.89% | 42.14% | 71.00% | 54.54% | 0.474 | 62.77% | 0.557 |
| decision_tree__none | 51.25% | 22.50% | 21.83% | 69.75% | 0.194 | 45.79% | 0.490 |
| decision_tree__class_weight | 56.11% | 38.00% | 37.50% | 64.26% | 0.351 | 50.88% | 0.501 |
| decision_tree__random_over | 57.92% | 33.33% | 32.33% | 71.00% | 0.297 | 51.67% | 0.530 |
| decision_tree__smote | 53.47% | 42.83% | 41.33% | 65.67% | 0.340 | 53.50% | 0.611 |
| random_forest__none | 62.64% | 48.00% | 41.50% | 71.68% | 0.405 | 56.59% | 0.575 |
| random_forest__class_weight | 62.64% | 48.00% | 41.50% | 71.68% | 0.405 | 56.59% | 0.583 |
| random_forest__random_over | 61.53% | 47.14% | 53.50% | 64.35% | 0.440 | 58.92% | 0.587 |
| random_forest__smote | 64.86% | 52.17% | 54.00% | 71.68% | 0.469 | 62.84% | 0.603 |
| gradient_boosting__none | 55.69% | 36.00% | 37.00% | 61.92% | 0.336 | 49.46% | 0.457 |
| gradient_boosting__random_over | 60.42% | 45.98% | 44.83% | 61.58% | 0.417 | 53.21% | 0.475 |
| gradient_boosting__smote | 56.94% | 40.67% | 41.50% | 60.49% | 0.383 | 50.99% | 0.488 |
| svm__none | 63.61% | 44.50% | 39.17% | 81.27% | 0.349 | 60.22% | 0.734 |
| svm__class_weight | 59.03% | 41.14% | 72.17% | 56.96% | 0.470 | 64.57% | 0.694 |
| svm__random_over | 59.03% | 45.14% | 75.50% | 54.96% | 0.503 | 65.23% | 0.619 |
| svm__smote | 61.25% | 43.14% | 74.67% | 58.96% | 0.492 | 66.82% | 0.647 |
| knn__none | 63.61% | 46.67% | 58.17% | 72.43% | 0.447 | 65.30% | 0.643 |
| knn__random_over | 62.22% | 45.71% | 69.83% | 65.57% | 0.496 | 67.70% | 0.637 |
| knn__smote | 62.36% | 44.17% | 70.17% | 64.71% | 0.483 | 67.44% | 0.645 |

## Imbalance: previously inspected fixed holdout

| Variant | accuracy | precision | recall_sensitivity | specificity | f1 | balanced_accuracy | roc_auc |
|---|---|---|---|---|---|---|---|
| logistic_regression__none | 86.36% | 100.00% | 40.00% | 100.00% | 0.571 | 70.00% | 0.782 |
| logistic_regression__class_weight | 77.27% | 50.00% | 60.00% | 82.35% | 0.545 | 71.18% | 0.765 |
| logistic_regression__random_over | 77.27% | 50.00% | 60.00% | 82.35% | 0.545 | 71.18% | 0.735 |
| logistic_regression__smote | 72.73% | 42.86% | 60.00% | 76.47% | 0.500 | 68.24% | 0.759 |
| decision_tree__none | 72.73% | 33.33% | 20.00% | 88.24% | 0.250 | 54.12% | 0.412 |
| decision_tree__class_weight | 59.09% | 16.67% | 20.00% | 70.59% | 0.182 | 45.29% | 0.447 |
| decision_tree__random_over | 77.27% | 50.00% | 40.00% | 88.24% | 0.444 | 64.12% | 0.512 |
| decision_tree__smote | 77.27% | 50.00% | 20.00% | 94.12% | 0.286 | 57.06% | 0.459 |
| random_forest__none | 68.18% | 25.00% | 20.00% | 82.35% | 0.222 | 51.18% | 0.559 |
| random_forest__class_weight | 68.18% | 25.00% | 20.00% | 82.35% | 0.222 | 51.18% | 0.582 |
| random_forest__random_over | 63.64% | 20.00% | 20.00% | 76.47% | 0.200 | 48.24% | 0.594 |
| random_forest__smote | 68.18% | 25.00% | 20.00% | 82.35% | 0.222 | 51.18% | 0.524 |
| gradient_boosting__none | 77.27% | 50.00% | 20.00% | 94.12% | 0.286 | 57.06% | 0.276 |
| gradient_boosting__random_over | 77.27% | 50.00% | 20.00% | 94.12% | 0.286 | 57.06% | 0.288 |
| gradient_boosting__smote | 68.18% | 25.00% | 20.00% | 82.35% | 0.222 | 51.18% | 0.359 |
| svm__none | 77.27% | 50.00% | 20.00% | 94.12% | 0.286 | 57.06% | 0.688 |
| svm__class_weight | 72.73% | 44.44% | 80.00% | 70.59% | 0.571 | 75.29% | 0.688 |
| svm__random_over | 68.18% | 37.50% | 60.00% | 70.59% | 0.462 | 65.29% | 0.653 |
| svm__smote | 72.73% | 44.44% | 80.00% | 70.59% | 0.571 | 75.29% | 0.688 |
| knn__none | 77.27% | 50.00% | 20.00% | 94.12% | 0.286 | 57.06% | 0.712 |
| knn__random_over | 77.27% | 50.00% | 20.00% | 94.12% | 0.286 | 57.06% | 0.682 |
| knn__smote | 72.73% | 40.00% | 40.00% | 82.35% | 0.400 | 61.18% | 0.700 |

## Twelve bounded SVM configurations: training CV only

| Configuration | Recall | F1 | Balanced accuracy | AUC |
|---|---|---|---|---|
| class_weight__C0.5__gamma-scale | 72.17% | 0.458 | 62.85% | 0.702 |
| class_weight__C0.5__gamma-auto | 72.17% | 0.458 | 62.85% | 0.702 |
| class_weight__C1__gamma-scale | 72.17% | 0.470 | 64.57% | 0.694 |
| class_weight__C1__gamma-auto | 72.17% | 0.470 | 64.57% | 0.694 |
| class_weight__C2__gamma-scale | 72.17% | 0.470 | 64.57% | 0.660 |
| class_weight__C2__gamma-auto | 72.17% | 0.470 | 64.57% | 0.660 |
| smote__C0.5__gamma-scale | 72.17% | 0.464 | 64.57% | 0.710 |
| smote__C0.5__gamma-auto | 72.17% | 0.464 | 64.57% | 0.724 |
| smote__C1__gamma-scale | 74.67% | 0.492 | 66.82% | 0.647 |
| smote__C1__gamma-auto | 74.67% | 0.492 | 66.82% | 0.665 |
| smote__C2__gamma-scale | 74.67% | 0.492 | 66.82% | 0.678 |
| smote__C2__gamma-auto | 74.67% | 0.492 | 66.82% | 0.693 |

## Locked training-CV selections

| Strategy | C | Gamma | CV recall | CV F1 | CV balanced accuracy | CV AUC |
|---|---|---|---|---|---|---|
| class_weight | 1.0 | scale | 72.17% | 0.470 | 64.57% | 0.694 |
| smote | 2.0 | scale | 74.67% | 0.492 | 66.82% | 0.678 |

## Selected strategy holdout (not selection evidence)

| Strategy | accuracy | precision | recall_sensitivity | specificity | f1 | balanced_accuracy | roc_auc | Confusion matrix |
|---|---|---|---|---|---|---|---|---|
| class_weight | 72.73% | 44.44% | 80.00% | 70.59% | 0.571 | 75.29% | 0.688 | [[12, 5], [1, 4]] |
| smote | 72.73% | 44.44% | 80.00% | 70.59% | 0.571 | 75.29% | 0.688 | [[12, 5], [1, 4]] |

## Pooled OOF

Pooled classification metrics cover 86 genuine OOF predictions, never select configurations and differ from fold means. Pooled AUC is unavailable across independently fitted score scales.

## Five-fold versus ten-fold

Old folds use 68-69 fit / 17-18 validation students; new folds use 77-78 / 8-9. Validation At-Risk counts are 1-6 (old 4-9). Numerical comparisons, SD and any configuration changes are in fivefold-vs-tenfold.csv. This is not a significance test or new independent holdout.

## Limitations

- 108 genuine students, two OOP classes, 86 training and 22 reused holdout; no external validation.

- Five At-Risk holdout students; each changes recall by 20 percentage points. Repeated holdout inspection means this is not a new independent test.

- 36/37 At-Risk labels reflect later nonparticipation; one reflects below-70 performance. Not validated failing-grade prediction.

- Validation folds have 8-9 students and 1-6 At-Risk cases; singleton-positive folds yield 0% or 100% recall. Class and intervention differences may confound results.

- The same CV folds select and describe configurations; no nested CV. Population SD across dependent folds is not a confidence interval or significance test.

- SMOTE remains experimental pending adviser approval. Interpolated/fractional feature combinations are not genuine additional students.

- Resampling is training-only. No synthetic FPROG data; genuine validation and holdout only. Tree+SMOTE scaling preserves the historical preprocessing exception.

- Pooled OOF classification metrics are descriptive, not selection criteria. Pooled ROC-AUC is unavailable across independently fitted score scales (especially SVM margins); per-fold AUC is retained.

- No seed, threshold, kernel, feature or SMOTE-neighbor search; no full-cohort fit, model deployment or inference configuration change.

## Adviser review

Review both tuned strategies, small-fold uncertainty and SMOTE approval. Retain balanced-weight SVM as the principal non-resampling alternative. No automatic deployment or superiority claim.

## Selected configurations: five-fold versus ten-fold

| Strategy | Five-fold C / gamma | Ten-fold C / gamma | Five-fold CV recall | Ten-fold CV recall | Five-fold CV F1 | Ten-fold CV F1 | Five-fold CV BA | Ten-fold CV BA |
|---|---|---|---|---|---|---|---|---|
| class_weight | {'C': 0.5, 'gamma': 'scale'} | {'C': 1.0, 'gamma': 'scale'} | 78.17% | 72.17% | 0.581 | 0.470 | 65.77% | 64.57% |
| smote | {'C': 1.0, 'gamma': 'auto'} | {'C': 2.0, 'gamma': 'scale'} | 83.17% | 74.67% | 0.632 | 0.492 | 71.50% | 66.82% |
