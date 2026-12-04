# Synthetic augmentation ten-fold adviser reports

**Synthetic augmentation experiment — 86 genuine OOP development students; NOT 455 system-wide supervised training.**

This report copies saved results only. No fitting, prediction generation, metric recalculation,
holdout evaluation, database access or deployment changes occurred. The original 108-student
cohort includes 22 historical holdout students, who are not evaluated in these reports.

## Files and reading the CSVs

- 18 algorithm/augmentation CSVs: six baseline algorithms, each with none/modest/larger arms.
  Each contains folds 1–10, Recorded CV Mean and Recorded CV Population SD.
- `10fold_Combined_Results.csv`: exactly 180 fold rows. Summary rows are excluded to avoid
  treating them as additional folds; they remain in individual files and the summary.
- `10fold_Comparison_Summary.csv`: 18 rows, with saved mean and population SD side by side
  for accuracy, precision, recall, specificity, F1, balanced accuracy and ROC-AUC.
- `10fold_Historical_Baseline_Comparison.csv`: 126 algorithm/arm/metric rows. Includes both
  historical five-fold and ten-fold no-augmentation baselines. Ten-fold mean differences are
  copied from the completed experiment, not recalculated. Different fold schemes must not
  be interpreted as interchangeable uncertainty estimates.
- `source-mapping.json`: exact saved fields, filenames, parameters and source SHA-256 hashes.
- `validation-report.json`: complete cell read-back, source cross-checks and discrepancy status.
- `checksums.sha256`: integrity of all reporting files, excluding the checksum file itself.

Columns retain the existing adviser template's order through Unavailable Metrics, then append
algorithm/arm, recorded parameters, augmentation details, sample counts and the required scope
notice. Training Students and Validation Students count genuine people only. Synthetic Training
Vectors are additional interpolated vectors, never additional students. Effective Training
Vectors includes both genuine and synthetic fit rows. Validation is always genuine.

Means and population SD are copied directly from saved JSON, cross-checked against the saved
summary CSV. Summary count cells are deliberately blank: count means/SD were not recorded.
All metrics remain on their original 0–1 scale (0.8 means 80%). Stored numeric precision is
preserved. Blank metric cells mean saved null/unavailable, not zero; literal zeros are retained.
Unavailable Metrics lists affected metric names. CSVs use comma delimiters and UTF-8 with BOM.

## Augmentation and source mapping

Source directory: `ml/experiments/oop-synthetic-augmentation-10fold-exploratory-v1/`.
Fold metrics: `results.json/<algorithm>__<arm>/cv/<fold>/metrics`, independently checked against
`fold-results.csv`. Recorded means/SD: `cv_mean_metrics`/`cv_std_metrics`, checked against
`cv-summary.csv`. Counts: `sample-size-and-balance.csv`, joined by arm and fold. Model parameters
are copied from `results.json`. Historical baselines are the six model metrics files under
`ml/results/oop-temporal-baseline-v1/` and `ml/results/oop-temporal-10fold-v1/baseline/`.

None adds zero vectors. Modest targets 0.8 minority/majority, adding 5–15 vectors per fold.
Larger targets 1.0, adding 15–26. These are custom audited SMOTE-style within-training-class
interpolations, not claims of bit-identical imbalanced-learn SMOTE. Modest uses a prefix of the
larger pool; all six algorithms share those points. Median imputation/scaling were fitted only
on genuine training observations. Original tree/non-tree preprocessing conventions were retained.
All no-augmentation controls reproduce the historical ten-fold confusion matrices and metrics
(1e-12 tolerance for the recorded numeric controls). No historical results are overwritten.

## Metrics and limitations

At-Risk is positive. TP/TN/FP/FN denote true positive/true negative/false positive/false negative.
Accuracy=(TP+TN)/N; precision=TP/(TP+FP); recall=TP/(TP+FN);
specificity=TN/(TN+FP); F1 is the harmonic mean of precision and recall;
balanced accuracy=(recall+specificity)/2. ROC-AUC describes score ranking across thresholds;
SVM uses uncalibrated decision scores. Undefined precision/recall/F1 follow the historical
zero_division=0 convention. CV mean is the unweighted ten-fold mean; population SD uses ddof=0
and is neither a confidence interval nor a significance test. These are not holdout or pooled
OOF metrics. Pooled genuine OOF results remain in the experiment's `pooled-oof.csv`.

Synthetic vectors inherit training-donor labels as an experimental assumption; they have no
verified outcome and may contain fractional counts or implausible combinations. No 455-record
simulation data, pseudo-labels or new genuine outcomes were used. Only 86 genuine students
contribute to these CV results, with 8–9-person validation folds and unstable minority metrics.
Of the full cohort's 37 At-Risk labels, 36 represent later nonparticipation, only one below-70
performance. No validated failing-grade, external-validity or system-wide performance claim is
supported. Historical holdout inspection remains a limitation; augmentation is experimental,
not automatically approved for the final methodology. No winner or deployment is authorized.
