# Conditional future six-model comparison — no new results

## Entry gate

Require a newly approved, hash-bound multi-subject labeled dataset and prospective
contract. Do not expand the hardcoded OOP validator or join its labels to current
system-wide features. Authorization/consent, required quiz mapping, temporal evidence,
exemptions, class comparability and canonical target generation must be verified.

## Evaluation design to approve

- Algorithms: Logistic Regression, Decision Tree, Random Forest, Gradient Boosting,
  SVM and KNN; start from the saved original six-model baseline parameters and
  applicable preprocessing. No new hyperparameter/threshold search is authorized here.
- Seed 42, student-group separation across classes/cohorts, no identity/class/treatment,
  outcome evidence, availability flags or grouping keys in the ten-column X.
- If retaining an outer holdout, lock it by student before fitting and assess CV
  feasibility using only the remaining training groups. The historical OOP ten-fold
  experiment used 86 training students for CV and 22 for holdout, not 108 in CV.
- Ten outcome-stratified grouped folds require enough minority groups as a necessary
  screen and both labels in every realized training/validation fold. Report actual
  rows/groups/minority counts per fold. Do not silently use ungrouped splits, seed
  search, artificial labels or duplicated samples to manufacture feasibility.
- If inadequate, stop for a reviewed alternative: fewer grouped folds or a suitable
  temporal/cohort validation design. The 455-row unlabeled readiness folds are not
  automatically approved supervised folds or evidence of minority-class feasibility.
- Median imputation and any training-all-missing column handling, scaling and any
  separately approved imbalance treatment belong inside training folds only. Never
  fit preprocessing on validation/holdout. SMOTE remains a separate approval issue;
  do not add it automatically. Validation/holdout must remain genuine observations.
- No choice of algorithm, parameters or threshold using a final holdout. Because the
  old holdout was repeatedly inspected, retain that limitation for historical references.

## Future recorded outputs

Use a new versioned run subdirectory only after authorization. Record exact X/Y
contract, label reasons privately, population and class counts, input/source hashes,
environment, algorithm parameters, split/fold assignments and student-overlap checks.
Report accuracy, precision, recall/sensitivity, specificity, F1, balanced accuracy and
ROC-AUC with the original positive class (At-Risk), score-kind and zero-division
conventions. Save fold confusion matrices with explicit [[TN,FP],[FN,TP]] order,
fold means and population SD. Undefined classwise metrics remain null with reasons.

Class/subject metadata are for post-hoc evaluation only. Record classwise performance,
label balance, evidence opportunity/coverage and missingness. Minority counts and
uncertainty must accompany interpretation. Do not invent classwise historical metrics
that were not saved; a separately authorized calculation would need its own provenance.

## Present references versus absent results

`historical-oop-baseline-reference.csv` and
`historical-oop-fold-confusion-matrices.csv` contain **saved old values only**.
No new multi-subject metrics or trained model exist. `readiness-audit.json` explicitly
records zero additional eligible labels and `training_performed=false`.

When a valid future dataset exists, compare methodology as well as values: population,
subjects/difficulty, opportunity counts, cutoff/window, consent scope, target-reason
composition, missingness, label balance, grouping and holdout design all may differ.
Do not attribute performance differences solely to sample size, and do not compare
clustering silhouette with risk-classification metrics. The combined endpoint is not
validated prediction of failing institutional final grades.
