# Importance ranking and variability



All score-drop values below are percentage points (metric ×100). Fold SD is across ten fold-average drops; repeat SD is the mean within-fold permutation SD. Neither is a confidence interval.

Positive/zero/negative counts use raw signed fold means. Tiny floating-point values near zero are not substantive evidence; the quality report lists roundoff cases. Tied ranks and constant-fold counts require caution.



## svm_random_over — recall_sensitivity



| Feature | Overall rank | Mean drop ± fold SD | Mean repeat SD | Positive / zero / negative folds | Constant effective folds | Mean fold rank ± SD | First rank folds (ties included) |
|---|---|---|---|---|---|---|---|
| late_submission_count | 1 | +10.08 ± 17.30 | 15.69 | 4 / 4 / 2 | 0 | 3.70 ± 3.13 | 4 |
| quiz_attempt_count | 2 | +7.91 ± 21.46 | 7.20 | 3 / 6 / 1 | 3 | 3.30 ± 2.24 | 3 |
| task_avg | 3 | +5.59 ± 7.06 | 9.71 | 5 / 5 / 0 | 3 | 2.20 ± 0.98 | 1 |
| activity_count | 4 | +2.63 ± 9.06 | 3.37 | 2 / 7 / 1 | 0 | 3.00 ± 2.41 | 1 |
| quiz_avg | 5 | +2.21 ± 4.82 | 3.59 | 2 / 8 / 0 | 0 | 2.60 ± 0.66 | 0 |
| material_session_count | 6 | +1.18 ± 10.74 | 2.23 | 1 / 8 / 1 | 0 | 3.30 ± 2.45 | 1 |
| reading_avg_seconds | 7 | +0.70 ± 2.10 | 1.12 | 1 / 9 / 0 | 1 | 2.70 ± 1.19 | 0 |
| reading_total_seconds | 8 | +0.65 ± 1.95 | 1.10 | 1 / 9 / 0 | 1 | 2.90 ± 1.22 | 0 |
| materials_accessed | 9 | +0.40 ± 8.98 | 2.75 | 1 / 8 / 1 | 0 | 3.50 ± 2.33 | 0 |
| submission_rate | 10 | -0.43 ± 0.89 | 1.31 | 0 / 8 / 2 | 8 | 4.30 ± 2.53 | 0 |



## svm_random_over — balanced_accuracy



| Feature | Overall rank | Mean drop ± fold SD | Mean repeat SD | Positive / zero / negative folds | Constant effective folds | Mean fold rank ± SD | First rank folds (ties included) |
|---|---|---|---|---|---|---|---|
| late_submission_count | 1 | +7.94 ± 8.84 | 13.03 | 7 / 1 / 2 | 0 | 2.80 ± 3.37 | 7 |
| quiz_attempt_count | 2 | +7.48 ± 12.07 | 7.09 | 7 / 3 / 0 | 3 | 2.70 ± 1.79 | 3 |
| task_avg | 3 | +1.38 ± 2.84 | 5.70 | 4 / 5 / 1 | 3 | 4.20 ± 1.78 | 0 |
| activity_count | 4 | +1.15 ± 4.26 | 2.91 | 4 / 3 / 3 | 0 | 5.00 ± 3.13 | 0 |
| reading_avg_seconds | 5 | +0.66 ± 1.97 | 1.08 | 1 / 8 / 1 | 1 | 4.30 ± 1.10 | 0 |
| reading_total_seconds | 6 | +0.65 ± 2.22 | 1.24 | 1 / 8 / 1 | 1 | 4.30 ± 1.42 | 0 |
| material_session_count | 7 | +0.38 ± 5.84 | 1.49 | 1 / 8 / 1 | 0 | 4.10 ± 2.47 | 2 |
| submission_rate | 8 | +0.30 ± 0.62 | 1.33 | 2 / 8 / 0 | 8 | 3.90 ± 1.45 | 1 |
| quiz_avg | 9 | -0.54 ± 2.88 | 2.65 | 2 / 6 / 2 | 0 | 5.40 ± 2.37 | 0 |
| materials_accessed | 10 | -1.23 ± 9.46 | 2.54 | 2 / 7 / 1 | 0 | 4.30 ± 2.19 | 1 |



## svm_selected_smote — recall_sensitivity



| Feature | Overall rank | Mean drop ± fold SD | Mean repeat SD | Positive / zero / negative folds | Constant effective folds | Mean fold rank ± SD | First rank folds (ties included) |
|---|---|---|---|---|---|---|---|
| late_submission_count | 1 | +14.68 ± 19.93 | 17.41 | 5 / 3 / 2 | 0 | 2.80 ± 3.12 | 6 |
| quiz_attempt_count | 2 | +7.91 ± 21.46 | 7.20 | 3 / 6 / 1 | 3 | 3.00 ± 2.45 | 4 |
| task_avg | 3 | +2.41 ± 3.95 | 4.09 | 3 / 7 / 0 | 3 | 2.30 ± 1.00 | 1 |
| reading_avg_seconds | 4 | +1.02 ± 3.08 | 1.23 | 1 / 9 / 0 | 1 | 2.30 ± 0.78 | 1 |
| reading_total_seconds | 5 | +0.97 ± 2.93 | 1.22 | 1 / 9 / 0 | 1 | 2.40 ± 0.92 | 1 |
| activity_count | 6 | +0.87 ± 1.82 | 1.88 | 2 / 8 / 0 | 0 | 2.50 ± 1.43 | 2 |
| materials_accessed | 7 | +0.73 ± 8.05 | 3.40 | 2 / 7 / 1 | 0 | 2.80 ± 2.44 | 1 |
| quiz_avg | 8 | +0.00 ± 0.00 | 0.00 | 0 / 10 / 0 | 0 | 2.70 ± 1.62 | 1 |
| submission_rate | 9 | -0.26 ± 0.78 | 0.67 | 0 / 9 / 1 | 8 | 3.50 ± 2.69 | 1 |
| material_session_count | 10 | -1.75 ± 5.25 | 1.15 | 0 / 9 / 1 | 0 | 3.50 ± 2.69 | 1 |



## svm_selected_smote — balanced_accuracy



| Feature | Overall rank | Mean drop ± fold SD | Mean repeat SD | Positive / zero / negative folds | Constant effective folds | Mean fold rank ± SD | First rank folds (ties included) |
|---|---|---|---|---|---|---|---|
| late_submission_count | 1 | +10.12 ± 11.60 | 14.41 | 8 / 0 / 2 | 0 | 2.90 ± 3.56 | 7 |
| quiz_attempt_count | 2 | +6.87 ± 11.65 | 6.12 | 7 / 3 / 0 | 3 | 2.60 ± 1.74 | 3 |
| reading_avg_seconds | 3 | +1.03 ± 2.16 | 0.99 | 2 / 8 / 0 | 1 | 3.20 ± 1.33 | 1 |
| reading_total_seconds | 4 | +0.80 ± 1.89 | 1.35 | 2 / 7 / 1 | 1 | 4.00 ± 1.41 | 0 |
| task_avg | 5 | +0.70 ± 2.03 | 2.90 | 3 / 5 / 2 | 3 | 4.50 ± 2.50 | 1 |
| activity_count | 6 | +0.27 ± 0.80 | 1.92 | 3 / 5 / 2 | 0 | 4.60 ± 1.80 | 0 |
| submission_rate | 7 | +0.19 ± 0.56 | 0.79 | 1 / 9 / 0 | 8 | 3.70 ± 1.68 | 1 |
| quiz_avg | 8 | -0.50 ± 1.32 | 0.61 | 0 / 8 / 2 | 0 | 5.20 ± 2.04 | 0 |
| material_session_count | 9 | -1.47 ± 3.31 | 1.41 | 0 / 7 / 3 | 0 | 5.50 ± 2.69 | 0 |
| materials_accessed | 10 | -1.85 ± 9.11 | 2.83 | 2 / 6 / 2 | 0 | 4.30 ± 3.03 | 1 |



## svm_selected_weighted — recall_sensitivity



| Feature | Overall rank | Mean drop ± fold SD | Mean repeat SD | Positive / zero / negative folds | Constant effective folds | Mean fold rank ± SD | First rank folds (ties included) |
|---|---|---|---|---|---|---|---|
| late_submission_count | 1 | +13.53 ± 18.36 | 17.41 | 5 / 3 / 2 | 0 | 2.90 ± 3.33 | 6 |
| quiz_attempt_count | 2 | +7.91 ± 21.46 | 7.20 | 3 / 6 / 1 | 3 | 2.80 ± 2.32 | 4 |
| task_avg | 3 | +5.02 ± 7.26 | 8.46 | 4 / 6 / 0 | 3 | 2.00 ± 0.45 | 1 |
| quiz_avg | 4 | +0.68 ± 2.02 | 1.93 | 1 / 9 / 0 | 0 | 2.40 ± 0.66 | 1 |
| activity_count | 5 | +0.55 ± 1.65 | 1.04 | 1 / 9 / 0 | 0 | 2.30 ± 0.90 | 2 |
| material_session_count | 6 | +0.43 ± 1.28 | 0.94 | 1 / 9 / 0 | 0 | 2.40 ± 0.80 | 1 |
| reading_total_seconds | 7 | -0.33 ± 0.97 | 0.84 | 0 / 9 / 1 | 1 | 3.00 ± 2.10 | 1 |
| reading_avg_seconds | 7 | -0.33 ± 0.97 | 0.84 | 0 / 9 / 1 | 1 | 3.00 ± 2.10 | 1 |
| submission_rate | 9 | -0.43 ± 0.89 | 1.31 | 0 / 8 / 2 | 8 | 3.80 ± 2.75 | 1 |
| materials_accessed | 10 | -1.80 ± 5.40 | 1.17 | 0 / 9 / 1 | 0 | 3.30 ± 2.37 | 1 |



## svm_selected_weighted — balanced_accuracy



| Feature | Overall rank | Mean drop ± fold SD | Mean repeat SD | Positive / zero / negative folds | Constant effective folds | Mean fold rank ± SD | First rank folds (ties included) |
|---|---|---|---|---|---|---|---|
| late_submission_count | 1 | +9.91 ± 9.70 | 14.22 | 8 / 0 / 2 | 0 | 2.80 ± 3.37 | 7 |
| quiz_attempt_count | 2 | +7.68 ± 12.61 | 7.10 | 7 / 3 / 0 | 3 | 3.00 ± 2.37 | 3 |
| activity_count | 3 | +1.60 ± 2.22 | 3.44 | 6 / 3 / 1 | 0 | 4.00 ± 1.79 | 0 |
| task_avg | 4 | +1.57 ± 2.77 | 5.00 | 4 / 5 / 1 | 3 | 4.30 ± 2.49 | 1 |
| reading_total_seconds | 5 | +0.96 ± 2.22 | 1.09 | 2 / 8 / 0 | 1 | 3.80 ± 1.25 | 1 |
| reading_avg_seconds | 6 | +0.85 ± 1.99 | 0.92 | 2 / 8 / 0 | 1 | 4.00 ± 1.26 | 1 |
| submission_rate | 7 | +0.30 ± 0.62 | 1.33 | 2 / 8 / 0 | 8 | 4.30 ± 1.90 | 1 |
| quiz_avg | 8 | +0.21 ± 0.40 | 1.59 | 3 / 7 / 0 | 0 | 4.20 ± 1.66 | 1 |
| material_session_count | 9 | -0.09 ± 0.23 | 0.94 | 0 / 8 / 2 | 0 | 5.80 ± 2.14 | 0 |
| materials_accessed | 10 | -1.93 ± 8.77 | 2.24 | 2 / 7 / 1 | 0 | 4.50 ± 2.16 | 1 |
