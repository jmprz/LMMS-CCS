# Comparison with the frozen OOP ten-fold experiment

| Item | System-wide readiness | Historical OOP supervised experiment |
|---|---|---|
| Population | 455 student-class rows / 446 students / eight classes | 108 rows / 108 students / two classes |
| CV population | All 455 rows, no outer holdout | 86 training rows in CV; 22 held out |
| Split construction | Whole groups; seed 42; balance class/evidence marginals | Ten StratifiedGroupKFold folds within original training partition |
| Target stratification | None: no approved system-wide labels | Approved research endpoint; 32 At-Risk / 54 Not At-Risk in training |
| Overall labels | No labels in export, none joined or generated | 37 At-Risk / 71 Not At-Risk; 36 risk labels are later nonparticipation |
| Prediction boundary | November 6, 2026, 12:27:36 Asia/Manila reporting point | October 15, 2026, 17:59:59 Asia/Manila early cutoff |
| Group identifiers | Report-local IDs, stable within this export | HMAC student_group_key; not predictors |
| Repeat membership | Four students, nine extra observations; grouped intact | No repeat students among 108 observations |
| Assessment opportunities | Source totals: nine quizzes, five tasks; unequal class coverage, no verified required roster | Two mapped pre/posttest class contexts; row task denominators 0 or 1 |
| Missingness | 77 paired quiz-source redactions plus source missingness | Frozen pre-posttest feature reconstruction; no current-posttest redaction |
| Preprocessing now | None fitted | Historical fold-local median imputation/scaling and applicable imbalance treatment |
| Permitted conclusion | Fold coverage, grouping and data-readiness diagnostics | Existing narrowly scoped supervised metrics, with documented limitations |

The same ten feature names do not make different cutoffs, populations or assessment opportunities equivalent.
Known OOP labels cannot simply be joined to November current indicators: outcomes would precede X.
This readiness partition is not evidence that ten stratified target folds will be feasible after outcomes arrive.
Valid supervised expansion still requires authorization/consent, required-opportunity evidence, a consistent target,
predictor-before-outcome reconstruction, class balance review and grouped train/test design.
No clustering silhouette or other unsupervised diagnostic is compared with supervised risk metrics.
See comparison-feature-missingness.csv for exact, unimputed coverage of all ten fields.
Historical saved fold validation sizes: [9, 9, 9, 9, 9, 9, 8, 8, 8, 8]. Existing artifacts were read only.
