# Chapter 4 — SOP 1: six original baseline classifiers

**Baseline-only scope: no SMOTE, Random Oversampling or class weighting.**

Table 4.S1-A. Ten-fold development validation: recorded mean ± population SD

| Baseline classifier | Accuracy | Precision | Recall | Specificity | F1-score | Balanced accuracy | ROC-AUC |
|---|---|---|---|---|---|---|---|
| Logistic Regression | 63.89 ± 15.97 | 47.50 ± 39.45 | 29.67 ± 30.38 | 84.79 ± 18.03 | 0.297 ± 0.232 | 57.23 ± 14.86 | 0.571 ± 0.255 |
| Decision Tree | 51.25 ± 13.26 | 22.50 ± 29.36 | 21.83 ± 32.51 | 69.75 ± 19.31 | 0.194 ± 0.250 | 45.79 ± 18.34 | 0.490 ± 0.252 |
| Random Forest | 62.64 ± 12.61 | 48.00 ± 38.22 | 41.50 ± 33.02 | 71.68 ± 17.17 | 0.405 ± 0.298 | 56.59 ± 18.34 | 0.575 ± 0.292 |
| Gradient Boosting | 55.69 ± 14.35 | 36.00 ± 34.48 | 37.00 ± 33.18 | 61.92 ± 25.28 | 0.336 ± 0.289 | 49.46 ± 20.97 | 0.457 ± 0.312 |
| Support Vector Machine | 63.61 ± 17.99 | 44.50 ± 37.04 | 39.17 ± 36.42 | 81.27 ± 20.32 | 0.349 ± 0.270 | 60.22 ± 16.67 | 0.734 ± 0.202 |
| K-Nearest Neighbors | 63.61 ± 18.49 | 46.67 ± 33.16 | 58.17 ± 38.17 | 72.43 ± 15.55 | 0.447 ± 0.277 | 65.30 ± 18.65 | 0.643 ± 0.228 |

Accuracy/precision/recall/specificity/BA use percent ± percentage points; F1 and AUC use 0–1 units. SD is across ten folds (ddof=0), not a confidence interval. No holdout scores enter these tables.

Table 4.S1-B. Per-metric ranks (higher saved mean is better)

| Baseline classifier | Accuracy | Precision | Recall | Specificity | F1-score | Balanced accuracy | ROC-AUC |
|---|---|---|---|---|---|---|---|
| Logistic Regression | 1 | 2 | 5 | 1 | 5 | 3 | 4 |
| Decision Tree | 6 | 6 | 6 | 5 | 6 | 6 | 5 |
| Random Forest | 4 | 1 | 2 | 4 | 2 | 4 | 3 |
| Gradient Boosting | 5 | 5 | 4 | 6 | 4 | 5 | 6 |
| Support Vector Machine | 2 | 4 | 3 | 2 | 3 | 2 | 1 |
| K-Nearest Neighbors | 2 | 3 | 1 | 3 | 1 | 1 | 2 |

Rank 1 is highest; exact ties use competition ranks. SVM and KNN tie on mean accuracy. No composite rank or metric weights were invented.

Table 4.S1-C. Genuine pooled OOF errors

| Baseline | Pooled OOF [[TN,FP],[FN,TP]] | False positives | False negatives | True positives | Saved pooled recall | Saved pooled BA |
|---|---|---|---|---|---|---|
| Logistic Regression | [[46, 8], [23, 9]] | 8 | 23 | 9 | 28.12% | 56.66% |
| Decision Tree | [[37, 17], [25, 7]] | 17 | 25 | 7 | 21.88% | 45.20% |
| Random Forest | [[39, 15], [17, 15]] | 15 | 17 | 15 | 46.88% | 59.55% |
| Gradient Boosting | [[35, 19], [19, 13]] | 19 | 19 | 13 | 40.62% | 52.72% |
| Support Vector Machine | [[45, 9], [22, 10]] | 9 | 22 | 10 | 31.25% | 57.29% |
| K-Nearest Neighbors | [[40, 14], [17, 15]] | 14 | 17 | 15 | 46.88% | 60.47% |

All pooled matrices cover the same 86 genuine development students (32 At-Risk/54 Not At-Risk). Fold means and pooled metrics use different weighting; they must not be substituted for one another. Pooled AUC is not available across independently fitted score scales.

Thesis-ready interpretation

Among the six original unweighted baseline classifiers evaluated on the same ten grouped OOP development folds, K-Nearest Neighbors (k=5, uniform weights, Minkowski p=2) was identified as the most suitable baseline for the requested recall and balanced-accuracy emphasis. It recorded mean recall of 58.17% (population SD 38.17 percentage points), balanced accuracy of 65.30% (SD 18.65 points), F1-score of 0.447, accuracy of 63.61%, precision of 46.67%, specificity of 72.43% and ROC-AUC of 0.643. However, it missed 17 of 32 genuine out-of-fold At-Risk students and showed substantial fold variability. Logistic Regression offered higher specificity and baseline SVM higher ROC-AUC. The selection is restricted to these fixed baseline pipelines and the research-defined OOP endpoint; it does not establish statistical superiority, generalization to other subjects, causal effects or a replacement for the deployed SVM + SMOTE model.
