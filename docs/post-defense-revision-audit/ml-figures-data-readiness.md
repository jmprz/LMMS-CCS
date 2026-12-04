# ML figures: verified source readiness

Audit: **2026-11-13**. This document identifies figure inputs; no figures, models, new scores or predictions are generated.

## Ready-to-plot sources

| Proposed figure | Exact saved source | Fields and scope | Caption safeguards |
|---|---|---|---|
| Six-algorithm grouped metric bars | `ml/results/oop-temporal-10fold-v1/baseline/comparison.csv` and six baseline `*.metrics.json` | `cv_mean_metrics` / `cv_std_metrics`; CSV `cv_mean_*` / `cv_sd_*`; seven metrics | Ten-fold development validation, six untreated baselines; no SMOTE/class weighting |
| Expanded strategy comparison | `ml/results/oop-temporal-10fold-v1/imbalance/comparison.csv` | 22 supported algorithm/strategy rows, mean and population SD | Keep untuned SVM rows distinct from bounded-tuned candidates |
| Twelve-configuration tuning plot | `ml/results/oop-temporal-10fold-v1/svm-tuning/cv-search-results.json` / `.csv` | Six configurations per strategy; saved means/SDs; 120 CV fits | Training-only selection; not twelve independent trials or independent tests |
| Selected SMOTE confusion heatmap | `ml/results/oop-temporal-10fold-v1/svm-tuning/smote.metrics.json` | `pooled_oof_metrics.confusion_matrix` | 86 genuine development OOF records, not 108, not the holdout |
| Fold variability / dot or box plot | Each model `*.metrics.json` | `cv[].fold`, `cv[].metrics`, `real_training_rows`, `real_validation_rows`, `validation_class_counts` | Plot saved fold values; overlapping fits and tiny validation sets preclude treating folds as independent study replications |
| Baseline KNN confusion heatmap | `ml/results/oop-temporal-10fold-v1/baseline/knn.metrics.json` | `pooled_oof_metrics.confusion_matrix` | Baseline-only candidate, same 86 records |
| Separate historical holdout figure | Model `holdout_metrics.confusion_matrix`; `ml/results/oop-temporal-final-candidate-v1/confusion-matrix.json` for operational-reference five-fold candidate | Previously inspected 22-person holdout | State experiment/configuration explicitly; never call it fresh independent validation |
| Predictor-contribution plot (SOP 2) | `ml/reports/oop-sop2-permutation-importance-v1/importance-summary.json` | `svm_selected_smote` only for C=2/scale; saved means and fold population SD | Permutation sensitivity, not causal contribution or percentage of risk explained |

Saved OOF CSVs (`baseline/{algorithm}.oof.csv`, `svm-tuning/smote.oof.csv`) have columns `row_position,fold,y_true,y_pred,score,score_kind`. Each selected file inspected has 86 unique positions. Row positions are internal audit metadata, not predictors or appendix-level student identities. Do not derive a pooled ROC-AUC: the saved pooled AUC is NULL because scores from separate fitted pipelines are not pooled across score scales. Per-fold AUC and its saved mean are available.

Metric definitions are implemented in `ml/lmms_ml/modeling.py:metrics`: accuracy=(TP+TN)/n; precision=TP/(TP+FP); recall=TP/(TP+FN); specificity=TN/(TN+FP); F1 is the harmonic mean of precision and recall; balanced accuracy=(recall+specificity)/2; ROC-AUC uses continuous scores rather than thresholded labels. SVM uses decision scores, not calibrated probabilities (`temporal_tenfold.py` records `roc_score_kind`). The saved zero-division policy uses zero for undefined precision/recall/F1 and NULL for unavailable specificity/AUC/BA; retain saved values and do not silently replace NULL with zero in plots.

## Complete mean comparison available now

Copied from the saved ten-fold metric JSONs; rates shown as percent, F1/AUC as 0–1. Saved SDs are available beside every mean, and the existing consolidated Table 4.1 already presents mean ± SD.

| Configuration | Accuracy | Precision | Recall | Specificity | F1 | Balanced accuracy | ROC-AUC |
|---|---:|---:|---:|---:|---:|---:|---:|
| Logistic Regression baseline | 63.89 | 47.50 | 29.67 | 84.79 | 0.297 | 57.23 | 0.571 |
| Decision Tree baseline | 51.25 | 22.50 | 21.83 | 69.75 | 0.194 | 45.79 | 0.490 |
| Random Forest baseline | 62.64 | 48.00 | 41.50 | 71.68 | 0.405 | 56.59 | 0.575 |
| Gradient Boosting baseline | 55.69 | 36.00 | 37.00 | 61.92 | 0.336 | 49.46 | 0.457 |
| SVM baseline, RBF C=1/scale | 63.61 | 44.50 | 39.17 | 81.27 | 0.349 | 60.22 | 0.734 |
| KNN baseline, k=5/uniform | 63.61 | 46.67 | 58.17 | 72.43 | 0.447 | 65.30 | 0.643 |
| Tuned SVM + SMOTE, RBF C=2/scale | 61.25 | 43.14 | 74.67 | 58.96 | 0.492 | 66.82 | 0.678 |

The last row is a separate SVM configuration, not a seventh algorithm. Suitable presentation: seven small metric panels with shared algorithm labels, or recall/F1/BA panels plus a complete table. Avoid putting F1/AUC on an unlabeled 0–100 axis. Error bars are **population SD across ten folds (ddof=0), not confidence intervals**.

## Selected candidate matrix: exact counts

For **ten-fold SVM + SMOTE, C=2, gamma=scale**, the saved OOF matrix is:

| Actual / predicted | Not At-Risk | At-Risk |
|---|---:|---:|
| Not At-Risk | 32 (TN) | 22 (FP) |
| At-Risk | 11 (FN) | 21 (TP) |

Source: `svm-tuning/smote.metrics.json:pooled_oof_metrics`; corresponding `.oof.csv` classifications reconcile. Positive class=At-Risk; matrix order `[[TN,FP],[FN,TP]]`. Saved pooled recall **65.625%** differs legitimately from equal-fold mean recall **74.6667%**. Saved pooled BA **62.4421%** differs from fold mean **66.8155%**. Do not print fold-mean metrics as though calculated from this matrix.

Baseline KNN's saved OOF matrix is `[[40,14],[17,15]]`. The operational-reference **five-fold C=1/auto** candidate's saved holdout matrix is `[[12,5],[1,4]]` from `ml/results/oop-temporal-final-candidate-v1/confusion-matrix.json`. These are different scopes and configurations.

**Warning:** `ml/results/oop-temporal-10fold-v1/baseline/confusion-matrices.json` contains six holdout matrices summing to 22, not six OOF matrices summing to 86. The tuning `confusion-matrices.json` likewise supplies holdout results. Use explicit metric-field paths rather than inferring scope from filenames.

## Variability and fold composition

`fold-summary.json` records fit/validation sizes and zero train/validation/holdout group overlap. Validation At-Risk counts across folds 1–10 are **3,4,1,2,4,5,6,1,1,5**; validation sizes **9,9,9,9,9,9,8,8,8,8**. Three folds have a single At-Risk observation. All folds have both labels.

Selected SMOTE recall is **74.67 ± 36.64 percentage points**, F1 **0.492 ± 0.268**, BA **66.82 ± 18.39 points**. Baseline KNN recall is **58.17 ± 38.17**, F1 **0.447 ± 0.277**, BA **65.30 ± 18.65**. Show the broad variability rather than only polished mean bars.

## Justification that the evidence supports

`ml/reports/oop-sop1-six-baseline-final-v1/adviser-report.md` supports KNN as the baseline-only candidate under recall/BA emphasis. It does not win every metric: LR has higher mean accuracy/specificity; baseline SVM higher AUC; RF higher mean precision.

`ml/reports/oop-sop1-decision-matrix-v1/adviser-decision-matrix.md` supports two explicit expanded comparisons:

- Strict mean-recall-first: **SVM + Random Oversampling**, recall 75.50%, F1 0.503, BA 65.23%.
- Recall-prioritized balanced trade-off: conditional **SVM + SMOTE C=2/scale**, recall 74.67%, F1 0.492, BA 66.82%; two fewer pooled false positives with equal pooled false negatives than ROS, but lower mean recall/F1/precision and greater variability.
- Main no-resampling comparator: **balanced-weight SVM C=1/scale**, recall 72.17%, F1 0.470, BA 64.57%, AUC 0.694.

Policy B is a qualitative trade-off requiring adviser acceptance, not an already unique mathematical ordering. The retained historical policy selected within strategies and records `final_thesis_model_selection=false`. SMOTE approval remains pending in the saved evidence. Do not retroactively change this record or select using the repeatedly inspected holdout.

## Remaining figure-production work

Only the unrelated system-wide exploratory `pca-scatter.png` / `.svg` was found among saved ML figure files; it is not supervised risk-performance evidence. Supervised figure inputs are ready, but final publication figures, captions and manuscript placement still need a separately authorized presentation step. Admin Analytics currently maps five-fold sources; its screenshots cannot substitute for ten-fold graphs.

Every figure should state: 108-person source cohort / 86-person development CV, two classes, ten retained features, temporal cutoff, genuine validation, training-only preprocessing/SMOTE, population SD definition, 36/37 nonparticipation endpoint and no external validation. Neither same-fold tuning nor previous holdout inspection constitutes fresh independent confirmation.
