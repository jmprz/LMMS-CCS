# Chapter 4 — Consolidated Results Tables

Exactly three main results tables. Saved, verified results only; no new fitting, predictions, resampling or database access.

## Table 4.1. Ten-Fold Machine-Learning Algorithm Performance on Genuine OOP Development Data

| Classifier / configuration | Accuracy | Precision | Recall (Sensitivity) | Specificity | F1-score | Balanced Accuracy | ROC-AUC |
|---|---|---|---|---|---|---|---|
| Logistic Regression | 63.89 ± 15.97 | 47.50 ± 39.45 | 29.67 ± 30.38 | 84.79 ± 18.03 | 0.297 ± 0.232 | 57.23 ± 14.86 | 0.571 ± 0.255 |
| Decision Tree | 51.25 ± 13.26 | 22.50 ± 29.36 | 21.83 ± 32.51 | 69.75 ± 19.31 | 0.194 ± 0.250 | 45.79 ± 18.34 | 0.490 ± 0.252 |
| Random Forest | 62.64 ± 12.61 | 48.00 ± 38.22 | 41.50 ± 33.02 | 71.68 ± 17.17 | 0.405 ± 0.298 | 56.59 ± 18.34 | 0.575 ± 0.292 |
| Gradient Boosting | 55.69 ± 14.35 | 36.00 ± 34.48 | 37.00 ± 33.18 | 61.92 ± 25.28 | 0.336 ± 0.289 | 49.46 ± 20.97 | 0.457 ± 0.312 |
| Baseline SVM | 63.61 ± 17.99 | 44.50 ± 37.04 | 39.17 ± 36.42 | 81.27 ± 20.32 | 0.349 ± 0.270 | 60.22 ± 16.67 | 0.734 ± 0.202 |
| Baseline KNN | 63.61 ± 18.49 | 46.67 ± 33.16 | 58.17 ± 38.17 | 72.43 ± 15.55 | 0.447 ± 0.277 | 65.30 ± 18.65 | 0.643 ± 0.228 |
| Selected SVM + SMOTE (tuned configuration) | 61.25 ± 17.44 | 43.14 ± 25.77 | 74.67 ± 36.64 | 58.96 ± 13.76 | 0.492 ± 0.268 | 66.82 ± 18.39 | 0.678 ± 0.203 |

**Notes.** (1) Values are saved ten-fold mean ± population SD (ddof=0). Accuracy, precision, recall, specificity and balanced accuracy are percentages; their SDs are percentage points. F1 and ROC-AUC are on 0–1 scales. Displays are rounded; exact source values remain unchanged. (2) The first six rows are distinct baseline algorithms with no resampling or class weighting. The final row is a separately tuned configuration of SVM, not a seventh algorithm: RBF C=2, gamma=scale; training-only SMOTE k_neighbors=5, seed 42. (3) All evaluations use the same 86 genuine OOP development students and ten saved grouped folds, from the 108-student labeled cohort. Validation is genuine; the historical 22-person holdout is not used for these table values or selection. No fresh independent validation is claimed. (4) KNN led the baseline-only comparison in recall, balanced accuracy and F1. Selected SVM + SMOTE was the conditional preference under the expanded recall-prioritized balanced-trade-off Policy B, subject to adviser acceptance and SMOTE approval; it did not dominate every metric. This does not change the historical deployed five-fold C=1/gamma=auto SVM + SMOTE.

## Table 4.2. Predictor Contribution for the Ten-Fold Selected SVM + SMOTE Configuration

| Predictor | Mean recall decrease (pp) | Recall fold SD (pp) | Mean balanced-accuracy decrease (pp) | Balanced-accuracy fold SD (pp) |
|---|---|---|---|---|
| late_submission_count | 14.68 | 19.93 | 10.12 | 11.60 |
| quiz_attempt_count | 7.91 | 21.46 | 6.87 | 11.65 |
| reading_avg_seconds | 1.02 | 3.08 | 1.03 | 2.16 |
| reading_total_seconds | 0.97 | 2.93 | 0.80 | 1.89 |
| task_avg | 2.41 | 3.95 | 0.70 | 2.03 |
| activity_count | 0.87 | 1.82 | 0.27 | 0.80 |
| submission_rate | -0.26 | 0.78 | 0.19 | 0.56 |
| quiz_avg | 0.00 | 0.00 | -0.50 | 1.32 |
| material_session_count | -1.75 | 5.25 | -1.47 | 3.31 |
| materials_accessed | 0.73 | 8.05 | -1.85 | 9.11 |

**Notes.** (1) Only svm_selected_smote is used: ten-fold RBF SVM, C=2, gamma=scale, training-only SMOTE k=5. Rows are ordered by descending unrounded mean balanced-accuracy decrease. All ten retained predictors are present; no ROS or weighted-SVM results are substituted. (2) All four numeric columns are percentage-point score drops. Importance = unpermuted genuine-validation score minus permuted score; 100 repeats are averaged within each fold, then fold means are averaged equally. SD is population SD across ten fold-average drops, not within-fold permutation SD or a confidence interval. (3) These are model/metric-specific marginal permutation sensitivities, not coefficients, causal effects or percentages of academic risk explained. Negative estimates are retained; they may reflect noise or redundancy and do not establish a protective effect. Correlated predictors, missingness and 8–9-student validation folds limit ranking stability.

## Table 4.3. Experimental and Control Group Pre-Test/Post-Test Assessment Comparison

| Measure | OOPRG_2A — Experimental | OOPRG_2B — Control |
|---|---|---|
| Assigned consented participants (n) | 53 | 55 |
| Valid matched pre/post pairs (n) | 26 | 43 |
| Mean pre-test score (%) — matched pairs | 80.38 | 86.40 |
| Mean post-test score (%) — matched pairs | 83.85 | 92.79 |
| Mean paired score change (pp) | 3.46 | 6.40 |
| SD of paired score change (pp; sample SD) | 12.23 | 14.65 |
| Improved matched participants (n) | 12 | 22 |
| Unchanged matched participants (n) | 4 | 11 |
| Decreased matched participants (n) | 10 | 10 |
| Missing post-tests among consented participants (n) | 24 | 12 |
| Participants with generated recommendations (n) | 10 | 0 |
| Participants with recorded engagement before post-test opening (n) | 1 | 0 |

**Notes.** (1) Assessment means, paired change, change SD and improved/unchanged/decreased counts use only 26 experimental and 43 control matched pairs. Assigned/consented, missing-post-test, generated-recommendation and timely-engagement counts refer to the full eligible consented groups of 53 and 55. (2) Scores are percentages; change = each matched student’s post-test percentage minus pre-test percentage. Change SD is sample SD (n−1), distinct from the fold population SDs in Tables 4.1–4.2. Missing assessments are not zero-filled; a zero engagement count is a genuine recorded count. (3) Timely engagement means a recorded recommendation-resource opening at/after the student’s pre-test completion and strictly before the class post-test opens. Generation is not proof of display or use; engagement does not establish comprehension. Later engagement does not explain earlier scores. (4) This is descriptive assigned-class evidence, not a causal intervention-effect estimate. One class per condition, non-random assignment, differential attrition, unverified parallel-form difficulty and sparse timely engagement limit interpretation. The source folder retains its historical SOP 4 name; this consolidated manuscript presents it as finalized SOP 3.
