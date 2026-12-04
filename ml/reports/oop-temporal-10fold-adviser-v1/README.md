# Ten-fold cross-validation CSV reports

These reports copy frozen training-CV results from oop-temporal-10fold-v1. No model was fitted, predictions generated, or means/SD recomputed.

## Files and units

Eight model CSVs each contain ten fold rows, a Recorded CV Mean row and a Recorded CV Population SD row. All seven metrics use the original 0-1 scale (0.8 means 80%). Stored numeric precision is retained; Excel may display fewer decimal places. Summary-row count cells are intentionally blank: no mean or SD of student counts was recorded or invented.

10fold_Combined_Results.csv combines all eight reports (96 data rows). 10fold_Comparison_Summary.csv gives one row per model/strategy with recorded means and population SD side by side (8 rows). Neither includes holdout or pooled OOF metrics. The combined report repeats each model's summary rows; these are not extra folds or students.

A blank metric cell means the saved value is null, not zero. Unavailable Metrics names affected metrics in individual/combined rows. A literal zero is preserved, including the historical precision/recall/F1 zero-division convention. Missing metric keys would block export.

Training/validation counts are unique genuine students, checked against saved fold manifests. SMOTE interpolated samples are excluded from student counts. There are 86 distinct training students across CV, not the sum of repeated fold counts. The 22 fixed holdout students do not enter these files.

## Metrics

Positive class is At-Risk. TP=true positive, TN=true negative, FP=false positive, FN=false negative.

- Accuracy: fraction correctly classified, (TP+TN)/N.
- Precision: fraction of predicted At-Risk students actually At-Risk, TP/(TP+FP).
- Recall/sensitivity: fraction of actual At-Risk students identified, TP/(TP+FN).
- Specificity: fraction of Not At-Risk students correctly identified, TN/(TN+FP).
- F1-score: harmonic mean of precision and recall.
- Balanced accuracy: mean of recall and specificity.
- ROC-AUC: ranking discrimination across decision thresholds; SVM uses uncalibrated decision scores. This is the recorded per-fold AUC.

Recorded CV Mean is the stored unweighted mean of ten folds. Recorded CV Population SD is the stored dispersion across folds (ddof=0), not a confidence interval. They are copied as recorded, not recalculated from CSV rows.

## Parameters and provenance

The Random Forest used n_estimators=200 and max_depth=None (no configured depth limit). The adviser's example max_depth=10 is not the configuration in this experiment. Filename n denotes n_estimators, not the number of students. Full recorded parameters, SHA-256 source hashes and exact JSON field mappings are in source-mapping.json.

| Exported CSV | Original metrics source |
|---|---|
| 10fold_Logistic_Regression_none_(C=1_solver=lbfgs_max_iter=2000).csv | ml/results/oop-temporal-10fold-v1/baseline/logistic_regression.metrics.json |
| 10fold_Decision_Tree_none_(criterion=gini_max_depth=None).csv | ml/results/oop-temporal-10fold-v1/baseline/decision_tree.metrics.json |
| 10fold_Random_Forest_none_(n=200_max_depth=None).csv | ml/results/oop-temporal-10fold-v1/baseline/random_forest.metrics.json |
| 10fold_Gradient_Boosting_none_(n=100_learning_rate=0.1_max_depth=3).csv | ml/results/oop-temporal-10fold-v1/baseline/gradient_boosting.metrics.json |
| 10fold_SVM_none_(kernel=rbf_C=1_gamma=scale).csv | ml/results/oop-temporal-10fold-v1/baseline/svm.metrics.json |
| 10fold_KNN_none_(k=5_weights=uniform_p=2).csv | ml/results/oop-temporal-10fold-v1/baseline/knn.metrics.json |
| 10fold_SVM_balanced_class_weight_(kernel=rbf_C=1_gamma=scale).csv | ml/results/oop-temporal-10fold-v1/svm-tuning/class_weight.metrics.json |
| 10fold_SVM_experimental_SMOTE_(kernel=rbf_C=2_gamma=scale_k_neighbors=5).csv | ml/results/oop-temporal-10fold-v1/svm-tuning/smote.metrics.json |

The matching baseline/manifest.json or svm-tuning/manifest.json algorithms entry was checked against each metrics file. Counts were also checked against fold-summary.json. Selected SVM parameters were checked against selected-configurations.json. Source files are under the unchanged frozen experiment; these reporting files are outside it.

## Research limits

The selected SMOTE SVM (C=2, gamma=scale, k_neighbors=5) remains experimental pending adviser approval. The weighted SVM uses C=1, gamma=scale. These selections are within the two bounded strategy searches, not automatic overall model approval. No FPROG synthetic observations were used.

The cohort has 108 genuine students; CV uses only the original 86 training students. Validation folds have 8-9 students, and three folds have one At-Risk case. Thirty-six of 37 cohort At-Risk labels reflect later nonparticipation. These results are not external validation or validated prediction of institutional failing grades. Prior holdout inspection remains a limitation of the broader experiment.

validation-report.json records independent source-to-export comparisons. checksums.sha256 records report-file integrity. CSVs are UTF-8 with BOM and comma delimiters; use Excel Data > From Text/CSV if needed.
