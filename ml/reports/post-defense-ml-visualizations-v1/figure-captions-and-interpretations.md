# Figure captions and Chapter 4 interpretations

Date: 2026-11-17 (UTC+08). Proposed Figure 4.1–4.5 numbers should be reconciled with the actual manuscript.

All figures use the same saved ten-fold genuine OOP development experiment: 86 students (32 At-Risk / 54 Not At-Risk) from a 108-person two-class cohort. The 22-person historical holdout is not plotted or rescored. Seed 42; ten frozen numeric predictors; predictor cutoff 2026-10-15 17:59:59 Asia/Manila. Each validation fold has 8–9 genuine students; fits have 77–78. Preprocessing and imbalance treatment were fitted within training folds only. No synthetic FPROG data or synthetic validation data were used. 36 of 37 source-cohort At-Risk labels represent verified later nonparticipation and one represents below-70 performance. These findings do not validate institutional failing-grade prediction or external deployment.

## Figure 4.1. Six Baseline Classifiers: Ten-Fold Development Performance

**Caption.** Saved equal-fold mean recall, balanced accuracy and F1 for six untreated baseline pipelines. No resampling or class weighting. KNN (k=5/uniform/p=2) is highlighted for the baseline-only comparison; all bars use a full 0–1 axis, with recall/BA displayed as percentages and F1 as a 0–1 score. Dispersion is shown separately in Figure 4.4. Source: baseline/*.metrics.json, cv_mean_metrics.

**Answer to sub-problem.** KNN had the highest baseline mean recall (58.17%), balanced accuracy (65.30%) and F1 (0.447). This is a scope-specific preference among the six fixed untreated configurations. Logistic Regression had higher mean accuracy/specificity, Random Forest higher mean precision and baseline SVM higher AUC. The figure does not establish statistical superiority or universal optimality.

## Figure 4.2. Leading SVM Configurations: Ten-Fold Development Performance

**Caption.** Untuned ROS SVM (C=1/scale), selected experimental SMOTE SVM (C=2/scale) and selected balanced-weight SVM (C=1/scale), all RBF. The latter two are saved bounded-search selections; this is not a controlled change of the sampler alone. Means use the same ten development folds. Sources: imbalance/svm__random_over.metrics.json and svm-tuning/{smote,class_weight}.metrics.json.

**Answer to sub-problem.** ROS had the largest mean recall (75.50%) and F1 (0.503); SMOTE had recall 74.67%, F1 0.492 and the largest BA of these three (66.82%). SMOTE had better mean specificity (58.96% versus ROS 54.96%) and fewer pooled false positives (22 versus 24), with 11 false negatives for both. SMOTE also had lower mean precision and greater recall variability than ROS. Weighted SVM, the main non-resampling comparator, had recall 72.17%, F1 0.470 and BA 64.57%. Strict recall-first favors ROS; the balanced-trade-off SMOTE preference remains conditional on adviser acceptance. Saved SMOTE methodology approval is pending, and no candidate is newly finalized here.

## Figure 4.3. Selected SVM + SMOTE: Pooled Out-of-Fold Confusion Matrix

**Caption.** Saved genuine OOF classifications for selected RBF SMOTE SVM C=2/scale. Actual rows, predicted columns; order Not At-Risk then At-Risk; matrix [[TN,FP],[FN,TP]]=[[32,22],[11,21]], n=86. Source: svm-tuning/smote.metrics.json, pooled_oof_metrics.confusion_matrix; counts reconcile with smote.oof.csv.

**Answer to sub-problem.** The saved OOF classifications correctly identified 32 Not At-Risk and 21 At-Risk students, with 22 false positives and 11 false negatives. Saved pooled recall is 65.625% and pooled balanced accuracy 62.4421%; these differ from equal-fold means (74.6667% and 66.8155%) because pooling weights individual observations differently. Do not attach the mean-fold metrics to the matrix as though calculated from its counts. Pooled AUC stays NULL in the saved source. This matrix is development OOF evidence, not the previously inspected holdout or a fresh external test.

## Figure 4.4. Genuine Ten-Fold Validation Performance Variability

**Caption.** Each dot is one of ten saved genuine validation-fold metric values; diamonds are saved equal-fold means. The six baselines appear above the divider and the three expanded SVM configurations below. Vertical offsets only separate overlapping dots; metric coordinates are unchanged. Sources: the nine metric JSONs, cv[].metrics and cv_mean_metrics. Validation At-Risk counts for folds 1–10: 3,4,1,2,4,5,6,1,1,5.

**Answer to sub-problem.** Small folds produce marked variability. Selected SMOTE recall ranges from 0% to 100%, with population fold SD 36.64 percentage points; ROS recall SD is 29.85 points and weighted SVM 35.67 points. KNN recall SD is 38.17 points. Three folds contain only one At-Risk student. The mean ROS–SMOTE recall gap is 0.83 points, arising from two folds; eight fold recalls tie. These descriptive differences are not significance findings. Training sets overlap; folds are not independent replications, and SD is not a confidence interval.

## Figure 4.5. Selected SVM + SMOTE: Ten-Predictor Permutation Sensitivity

**Caption.** All ten retained predictors for svm_selected_smote only (RBF C=2/scale, training-only SMOTE k=5). Signed importance is unpermuted minus permuted genuine-validation score. Each of 100 saved repeat drops is averaged within its fold, then ten fold means are averaged equally. Points are mean drops and whiskers ±1 population SD across those fold means, in percentage points. The ordering uses descending unrounded BA drop. Source: ml/reports/oop-sop2-permutation-importance-v1/importance-summary.json; fields mean_importance and fold_population_sd.

**Answer to sub-problem.** late_submission_count and quiz_attempt_count have the largest mean BA drops (10.12 and 6.87 points) and recall drops (14.68 and 7.91 points) for this model. The remaining contributions are smaller and often variable or negative. Negative values remain visible and do not imply protective effects. Correlations, sparse measurements and tiny validation folds limit marginal rankings. These are model- and metric-specific sensitivities, not causal effects, RBF coefficients or percentages of academic risk explained.

## Shared interpretation limits

The original held-out 22-person set was inspected in previous studies; it is not new independent confirmation. No historical holdout figure is included in this package. Same-fold tuning and selection are not nested CV. Two classes, differing opportunities/interventions, missing task/reading evidence and the nonparticipation-heavy endpoint constrain generalization. The deployment-reference five-fold model is C=1/gamma=auto, not the ten-fold C=2/scale research candidate shown here. This figure package changes neither the selection policy nor deployment. No new feature importance, predictions, inferential tests or model scores were computed; only existing saved results were plotted and reconciled.
