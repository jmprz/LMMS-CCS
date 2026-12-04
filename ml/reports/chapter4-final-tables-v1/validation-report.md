# Validation report — consolidated Chapter 4 tables

**Status: PASSED.** Exactly three main manuscript tables and three workbook worksheets were verified.

- Table 4.1: seven configuration rows (six baseline algorithms plus one clearly separated tuned SVM + SMOTE configuration); 98 saved mean/SD values reconciled.
- Table 4.2: ten exact features, selected ten-fold SMOTE SVM only (RBF C=2/gamma=scale); 40 importance values reconciled; descending unrounded BA-decrease order verified.
- Table 4.3: twelve measures across two groups; 24 aggregate values reconciled. Score denominators 26/43 and full consented-group counts 53/55 remain distinct.
- All **162 numeric workbook cells** were independently read from the exported XLSX XML and matched to saved source values within 1e-12. Header/label cells also matched. The authoring tool's in-memory value check was exact.
- Existing integrity inventories/checksums passed for six input packages; 190 source files were fingerprinted and remained unchanged during report construction.
- All three worksheets were rendered and visually inspected. No clipped titles, headers, numbers or notes were observed. A cell error scan found zero matches. No formulas, macros, external workbook links, hidden source sheets or learned calculations were introduced.
- Numeric values retain source precision subject to Excel floating-point storage. Markdown uses consistent display rounding: two decimals for percentages/pp/assessment values, three for F1/AUC; counts remain integers. Excel uses separate numeric mean and SD columns for Table 4.1.
- No training, reconstruction fits, prediction generation, resampling, label generation, database access or deployment changes occurred.

## Reconciliation rules

Table 4.1 uses cv_mean_metrics and cv_std_metrics only; pooled OOF/holdout scores are not substituted. Baseline KNN remains the six-algorithm leader. The additional SMOTE row is a tuned SVM configuration, not a seventh algorithm or an independently validated cohort. The expanded Policy B preference remains conditional on adviser acceptance and pending final-methodology SMOTE approval.

Table 4.2 uses candidate=svm_selected_smote only. Mean importance and fold_population_sd are multiplied by 100 for percentage-point presentation. Within-fold permutation SD is not substituted. Negative estimates and genuine zeros remain; no values are reinterpreted as percentages of risk explained.

Table 4.3 uses matched_pre/matched_post/matched_change for scores, with sample SD (n−1) for change. Missing-post counts refer to consented participants, including post-test-only cases correctly. Recommendation/engagement columns count participants, not resources or sessions. Missing scores are never assigned zero; zero control engagement is an observed count.

## Interpretation limits

This compilation does not resolve the small two-class OOP sample, 36/37 nonparticipation-based At-Risk labels, noisy validation folds, same-fold tuning/selection, previous holdout inspection or lack of external validation. Permutation sensitivity is not causation. Assessment forms/timing differ; class assignment is not established as random; post-test attrition differs; only one experimental participant has timely recorded resource engagement. No causal recommendation-effectiveness or statistical-superiority claim is warranted.

No live Excel desktop session was used. Verification covered artifact-tool rendering, exported OOXML structure and numerical read-back. All source definitions, exact paths and units are documented in source-traceability.md; machine-readable checks and fingerprints are in validation-details.json. checksums.sha256 records this package's final file integrity.
