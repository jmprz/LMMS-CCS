# Chapter 4: SOP 2 cross-validated predictor contribution

**Marginal permutation sensitivity on genuine OOP validation observations; not causal effects or finalized model selection.**

Table 4.S2-A. Recall importance: rank; mean signed drop ± population SD across ten fold-average drops (percentage points)

| Predictor | svm_random_over | svm_selected_smote | svm_selected_weighted |
|---|---|---|---|
| quiz_avg | #5: +2.21 ± 4.82 | #8: +0.00 ± 0.00 | #4: +0.68 ± 2.02 |
| quiz_attempt_count | #2: +7.91 ± 21.46 | #2: +7.91 ± 21.46 | #2: +7.91 ± 21.46 |
| task_avg | #3: +5.59 ± 7.06 | #3: +2.41 ± 3.95 | #3: +5.02 ± 7.26 |
| submission_rate | #10: -0.43 ± 0.89 | #9: -0.26 ± 0.78 | #9: -0.43 ± 0.89 |
| late_submission_count | #1: +10.08 ± 17.30 | #1: +14.68 ± 19.93 | #1: +13.53 ± 18.36 |
| materials_accessed | #9: +0.40 ± 8.98 | #7: +0.73 ± 8.05 | #10: -1.80 ± 5.40 |
| material_session_count | #6: +1.18 ± 10.74 | #10: -1.75 ± 5.25 | #6: +0.43 ± 1.28 |
| reading_total_seconds | #8: +0.65 ± 1.95 | #5: +0.97 ± 2.93 | #7: -0.33 ± 0.97 |
| reading_avg_seconds | #7: +0.70 ± 2.10 | #4: +1.02 ± 3.08 | #7: -0.33 ± 0.97 |
| activity_count | #4: +2.63 ± 9.06 | #6: +0.87 ± 1.82 | #5: +0.55 ± 1.65 |

Table 4.S2-B. Balanced-accuracy importance: same units and aggregation

| Predictor | svm_random_over | svm_selected_smote | svm_selected_weighted |
|---|---|---|---|
| quiz_avg | #9: -0.54 ± 2.88 | #8: -0.50 ± 1.32 | #8: +0.21 ± 0.40 |
| quiz_attempt_count | #2: +7.48 ± 12.07 | #2: +6.87 ± 11.65 | #2: +7.68 ± 12.61 |
| task_avg | #3: +1.38 ± 2.84 | #5: +0.70 ± 2.03 | #4: +1.57 ± 2.77 |
| submission_rate | #8: +0.30 ± 0.62 | #7: +0.19 ± 0.56 | #7: +0.30 ± 0.62 |
| late_submission_count | #1: +7.94 ± 8.84 | #1: +10.12 ± 11.60 | #1: +9.91 ± 9.70 |
| materials_accessed | #10: -1.23 ± 9.46 | #10: -1.85 ± 9.11 | #10: -1.93 ± 8.77 |
| material_session_count | #7: +0.38 ± 5.84 | #9: -1.47 ± 3.31 | #9: -0.09 ± 0.23 |
| reading_total_seconds | #6: +0.65 ± 2.22 | #4: +0.80 ± 1.89 | #5: +0.96 ± 2.22 |
| reading_avg_seconds | #5: +0.66 ± 1.97 | #3: +1.03 ± 2.16 | #6: +0.85 ± 1.99 |
| activity_count | #4: +1.15 ± 4.26 | #6: +0.27 ± 0.80 | #3: +1.60 ± 2.22 |

Table 4.S2-C. F1 importance: values shown ×100 for readability (0.01 F1 = one point)

| Predictor | svm_random_over | svm_selected_smote | svm_selected_weighted |
|---|---|---|---|
| quiz_avg | #6: +1.19 ± 4.98 | #8: -0.08 ± 0.24 | #7: +0.43 ± 0.85 |
| quiz_attempt_count | #1: +5.28 ± 8.49 | #2: +5.27 ± 8.47 | #2: +5.32 ± 8.62 |
| task_avg | #5: +1.91 ± 2.38 | #5: +0.67 ± 2.24 | #3: +1.46 ± 2.43 |
| submission_rate | #10: -0.02 ± 0.06 | #7: -0.00 ± 0.01 | #9: -0.02 ± 0.06 |
| late_submission_count | #2: +3.86 ± 7.08 | #1: +7.02 ± 11.81 | #1: +6.73 ± 9.41 |
| materials_accessed | #9: +0.52 ± 11.34 | #10: -1.57 ± 8.28 | #10: -1.85 ± 7.51 |
| material_session_count | #4: +2.28 ± 11.58 | #9: -1.51 ± 3.72 | #8: +0.20 ± 0.61 |
| reading_total_seconds | #8: +0.61 ± 1.43 | #4: +0.75 ± 1.51 | #5: +0.56 ± 1.41 |
| reading_avg_seconds | #7: +0.64 ± 1.38 | #3: +0.85 ± 1.70 | #6: +0.50 ± 1.31 |
| activity_count | #3: +3.34 ± 10.36 | #6: +0.50 ± 1.19 | #4: +1.20 ± 1.48 |

Each importance is the unpermuted score minus the score after shuffling one predictor in genuine validation rows. Within each fold, 100 permutations are averaged; the table then averages ten fold means. Reported SD is across fold means, not the within-fold repeat SD and not a confidence interval. Negative values are retained. Ties receive the same minimum rank. Scores do not sum to 100% and are not coefficients or percentages of risk explained.

Observed model/metric-specific findings

- svm_random_over, recall_sensitivity: late_submission_count has the largest observed mean signed drop (+10.08 percentage points; fold SD 17.30; positive in 4/10 folds).
- svm_random_over, balanced_accuracy: late_submission_count has the largest observed mean signed drop (+7.94 percentage points; fold SD 8.84; positive in 7/10 folds).
- svm_random_over, f1: quiz_attempt_count has the largest observed mean signed drop (+5.28 percentage points; fold SD 8.49; positive in 6/10 folds).
- svm_selected_smote, recall_sensitivity: late_submission_count has the largest observed mean signed drop (+14.68 percentage points; fold SD 19.93; positive in 5/10 folds).
- svm_selected_smote, balanced_accuracy: late_submission_count has the largest observed mean signed drop (+10.12 percentage points; fold SD 11.60; positive in 8/10 folds).
- svm_selected_smote, f1: late_submission_count has the largest observed mean signed drop (+7.02 percentage points; fold SD 11.81; positive in 7/10 folds).
- svm_selected_weighted, recall_sensitivity: late_submission_count has the largest observed mean signed drop (+13.53 percentage points; fold SD 18.36; positive in 5/10 folds).
- svm_selected_weighted, balanced_accuracy: late_submission_count has the largest observed mean signed drop (+9.91 percentage points; fold SD 9.70; positive in 8/10 folds).
- svm_selected_weighted, f1: late_submission_count has the largest observed mean signed drop (+6.73 percentage points; fold SD 9.41; positive in 7/10 folds).

Thesis-ready interpretation

“Thirty fixed fold-specific SVM pipelines were reconstructed using the saved ten-fold OOP development partitions. All unpermuted validation classifications and metrics reproduced the frozen records before explanation proceeded. Marginal permutation analysis then quantified changes in genuine validation recall, balanced accuracy and other recorded metrics after shuffling each of the ten inputs. Predictor rankings were conditional on the model and scoring metric, with variability across small validation folds. These results describe predictive reliance on the combined research-defined academic-risk endpoint, predominantly later nonparticipation; they do not establish causal educational effects or prediction of institutional failing grades. No configuration was designated final and no predictors were removed.”


## Final independent validation

All 210,000 signed score drops and all fold/overall means and population SDs were independently checked from cached scores; no additional model fitting or prediction was performed. See quality-validation.json and ranking-and-variability.md for explicit repeat/fold dispersion, sign counts and rank stability. Some AUC drops on mechanically constant inputs differ from zero by approximately 1e-16 due to equivalent scorer arithmetic. Raw values are retained; these are numerical roundoff, not genuine importance or meaningful negative effects. Near-zero ranks/sign counts should not be overinterpreted. No feature was removed or configuration designated final.

After reproducing analysis.py into a new directory, use the original package’s verify_results.py --directory NEW_DIRECTORY --finalize to repeat this independent finalization. Verification alone (no --finalize) never writes output.
