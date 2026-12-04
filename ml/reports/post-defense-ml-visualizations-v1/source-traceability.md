# Source traceability

All source paths are repository-relative. Full-precision plotted inputs are in `plot-values.json`; every source SHA-256 is in `source-hashes.json`.

| Figure | Source field | Transformation |
|---|---|---|
| 4.1 | Six baseline metric JSONs: cv_mean_metrics.{recall_sensitivity,balanced_accuracy,f1} | Coordinates stay 0–1; percentage tick labels for recall/BA only |
| 4.2 | ROS imbalance metric JSON and selected SMOTE/weighted tuning metric JSONs: same fields | Same display transformation; fixed recorded parameters labeled |
| 4.3 | svm-tuning/smote.metrics.json:pooled_oof_metrics.confusion_matrix | Saved integer matrix; no normalization or predictions recomputed |
| 4.4 | Nine metric JSONs: cv[].metrics and cv_mean_metrics | Fixed vertical offsets for legibility; metric coordinates unchanged |
| 4.5 | importance-summary.json filtered to candidate=svm_selected_smote and recall_sensitivity/balanced_accuracy | mean_importance and fold_population_sd ×100; sort by saved unrounded BA drop |

## Exact model-source mapping

- `logistic_regression` → `ml/results/oop-temporal-10fold-v1/baseline/logistic_regression.metrics.json`
- `decision_tree` → `ml/results/oop-temporal-10fold-v1/baseline/decision_tree.metrics.json`
- `random_forest` → `ml/results/oop-temporal-10fold-v1/baseline/random_forest.metrics.json`
- `gradient_boosting` → `ml/results/oop-temporal-10fold-v1/baseline/gradient_boosting.metrics.json`
- `svm` → `ml/results/oop-temporal-10fold-v1/baseline/svm.metrics.json`
- `knn` → `ml/results/oop-temporal-10fold-v1/baseline/knn.metrics.json`
- `svm_random_over` → `ml/results/oop-temporal-10fold-v1/imbalance/svm__random_over.metrics.json`
- `svm_selected_smote` → `ml/results/oop-temporal-10fold-v1/svm-tuning/smote.metrics.json`
- `svm_selected_weighted` → `ml/results/oop-temporal-10fold-v1/svm-tuning/class_weight.metrics.json`

## Source rules and denominators

All figures use the same saved ten-fold genuine OOP development experiment: 86 students (32 At-Risk / 54 Not At-Risk) from a 108-person two-class cohort. The 22-person historical holdout is not plotted or rescored. Seed 42; ten frozen numeric predictors; predictor cutoff 2026-10-15 17:59:59 Asia/Manila. Each validation fold has 8–9 genuine students; fits have 77–78. Preprocessing and imbalance treatment were fitted within training folds only. No synthetic FPROG data or synthetic validation data were used. 36 of 37 source-cohort At-Risk labels represent verified later nonparticipation and one represents below-70 performance. These findings do not validate institutional failing-grade prediction or external deployment.

The supplied reports under `docs/post-defense-revision-audit/` were read as constraints and checked against primary metric files. The ten-fold root integrity inventory (135 artifacts) and SOP 2 integrity inventory (15 artifacts) passed before plotting. Saved means and population SDs reconcile with saved fold metrics; OOF classification counts reconcile with saved matrices. No script imports or executes the saved training/inference implementation, and no joblib is loaded. No grouping identifiers or student-level OOF rows are copied into this public figure package.

## Complete signed importance values

| Feature | Recall mean drop (pp) | Recall fold SD (pp) | BA mean drop (pp) | BA fold SD (pp) |
|---|---:|---:|---:|---:|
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
