# Source traceability and metric definitions

All paths below are repository-relative. No live database extraction was performed. All metric cells are copied from saved numerical artifacts; scaling by 100 changes display units only.

## Table 4.1: every classifier row and metric

Each metric uses cv_mean_metrics.<key> and cv_std_metrics.<key> in its row’s source JSON. Mean/SD mappings: Accuracy → accuracy, Precision → precision, Recall (Sensitivity) → recall_sensitivity, Specificity → specificity, F1-score → f1, Balanced Accuracy → balanced_accuracy, ROC-AUC → roc_auc.

- Logistic Regression: `ml/results/oop-temporal-10fold-v1/baseline/logistic_regression.metrics.json`.

- Decision Tree: `ml/results/oop-temporal-10fold-v1/baseline/decision_tree.metrics.json`.

- Random Forest: `ml/results/oop-temporal-10fold-v1/baseline/random_forest.metrics.json`.

- Gradient Boosting: `ml/results/oop-temporal-10fold-v1/baseline/gradient_boosting.metrics.json`.

- Baseline SVM: `ml/results/oop-temporal-10fold-v1/baseline/svm.metrics.json`.

- Baseline KNN: `ml/results/oop-temporal-10fold-v1/baseline/knn.metrics.json`.

- Selected SVM + SMOTE (tuned configuration): `ml/results/oop-temporal-10fold-v1/svm-tuning/smote.metrics.json`.

The six baseline rows reconcile to `ml/reports/oop-sop1-six-baseline-final-v1/saved-baseline-evidence.json` and the original adviser CSVs. The selected SMOTE row reconciles to `ml/reports/oop-sop1-decision-matrix-v1/decision-evidence.json` → candidates["Selected SVM + SMOTE"]. It is C=2/gamma=scale, not the historical five-fold model.

Accuracy=(TP+TN)/N; precision=TP/(TP+FP); recall=TP/(TP+FN); specificity=TN/(TN+FP); F1=2TP/(2TP+FP+FN); balanced accuracy=(recall+specificity)/2. Positive class is At-Risk. ROC-AUC uses saved positive-class probabilities or SVM decision margins. The original zero_division=0 convention applies. Values are unweighted fold means and population SD across ten folds, not pooled OOF metrics.

## Table 4.2: every predictor row and column

Source: `ml/reports/oop-sop2-permutation-importance-v1/importance-summary.json`. Filter candidate=svm_selected_smote, then match each exact feature name in Table 4.2. Mean recall decrease → metric=recall_sensitivity / mean_importance; recall fold SD → metric=recall_sensitivity / fold_population_sd. Mean BA decrease → metric=balanced_accuracy / mean_importance; BA fold SD → metric=balanced_accuracy / fold_population_sd. All four are multiplied by 100 for percentage-point display.

- late_submission_count: the two metric records for this exact feature; ten usable folds in each.

- quiz_attempt_count: the two metric records for this exact feature; ten usable folds in each.

- reading_avg_seconds: the two metric records for this exact feature; ten usable folds in each.

- reading_total_seconds: the two metric records for this exact feature; ten usable folds in each.

- task_avg: the two metric records for this exact feature; ten usable folds in each.

- activity_count: the two metric records for this exact feature; ten usable folds in each.

- submission_rate: the two metric records for this exact feature; ten usable folds in each.

- quiz_avg: the two metric records for this exact feature; ten usable folds in each.

- material_session_count: the two metric records for this exact feature; ten usable folds in each.

- materials_accessed: the two metric records for this exact feature; ten usable folds in each.

Model identity is checked against `configuration.json` → candidates.svm_selected_smote.hyperparameters. Fold means and dispersion originate in `fold-importance.json`, while `permutation-scores.json` and `reconstruction-validation.json` retain repeat-level scores and reconstruction checks. These were integrity-verified, not rerun. Ordering uses unrounded balanced-accuracy mean_importance.

## Table 4.3: every reported row

Source directory: `ml/reports/oop-sop4-descriptive-comparison-v1/`. Experimental values use OOPRG_2A; control values use OOPRG_2B. This preserved historical source folder is mapped to manuscript SOP 3 without renaming it.

- Assigned consented participants (n): `ml/reports/oop-sop4-descriptive-comparison-v1/participant-flow.json` → <class_code>.consented.

- Valid matched pre/post pairs (n): `ml/reports/oop-sop4-descriptive-comparison-v1/participant-flow.json` → <class_code>.matched.

- Mean pre-test score (%) — matched pairs: `ml/reports/oop-sop4-descriptive-comparison-v1/descriptive-statistics.json` → <class_code>.matched_pre.mean.

- Mean post-test score (%) — matched pairs: `ml/reports/oop-sop4-descriptive-comparison-v1/descriptive-statistics.json` → <class_code>.matched_post.mean.

- Mean paired score change (pp): `ml/reports/oop-sop4-descriptive-comparison-v1/descriptive-statistics.json` → <class_code>.matched_change.mean.

- SD of paired score change (pp; sample SD): `ml/reports/oop-sop4-descriptive-comparison-v1/descriptive-statistics.json` → <class_code>.matched_change.sample_sd.

- Improved matched participants (n): `ml/reports/oop-sop4-descriptive-comparison-v1/participant-flow.json` → <class_code>.improved.

- Unchanged matched participants (n): `ml/reports/oop-sop4-descriptive-comparison-v1/participant-flow.json` → <class_code>.unchanged.

- Decreased matched participants (n): `ml/reports/oop-sop4-descriptive-comparison-v1/participant-flow.json` → <class_code>.decreased.

- Missing post-tests among consented participants (n): `ml/reports/oop-sop4-descriptive-comparison-v1/participant-flow.json` → <class_code>.missing_posttest.

- Participants with generated recommendations (n): `ml/reports/oop-sop4-descriptive-comparison-v1/recommendation-exposure.json` → <class_code>.generated_students.

- Participants with recorded engagement before post-test opening (n): `ml/reports/oop-sop4-descriptive-comparison-v1/recommendation-exposure.json` → <class_code>.engaged_before_post_open_students.

Means use genuine matched-pair score percentages. Paired change is post−pre within student; its SD divides by n−1. Improved/unchanged/decreased are exact comparisons within the same matched pairs. Missing-post counts use consented minus valid post-test count, not consented minus matched count. Recommendation/engagement rows are distinct participant counts, not resource/session totals.

The captured source audit cutoff is 2026-11-07 18:54:18 Asia/Manila. Timely engagement is at/after that student’s pre-test completion and before the class post-test opens. Four late recommendation records after intervention end and subsequent engagement do not establish timely exposure.

## Precision and workbook layout

Manuscript rates, percentage-point decreases/SDs and assessment scores use two decimal places. F1/AUC use three. Excel stores numeric means and SDs in paired columns for Table 4.1 (not concatenated text); rates and their SDs are scaled ×100, while F1/AUC remain 0–1. Tables 4.2 and 4.3 are numeric, with integer counts and two-decimal displays. Display rounding does not replace source precision. Small negative permutation values are retained. Exactly three result regions and three worksheets are provided; no additional analyses are introduced.
