# Ten-fold findings for adviser review

This is post-run interpretation, not a new selection policy. SMOTE remains experimental pending adviser approval. No model was deployed.

## What was done

The same 108 genuine students and original 86/22 split were used. Each of the 86 training students was validated exactly once across ten saved group-aware folds. All ten folds contained both target labels, with no student overlap. The 22 holdout students were never included in CV.

The run completed 60 baseline, 220 imbalance and 120 bounded tuning CV fits, followed by 30 full-training fits. Both tuning choices were saved and hashed before any new holdout prediction. No runtime warnings were recorded.

## Main finding

The retained policy selected weighted SVM C=1, gamma=scale and experimental SMOTE SVM C=2, gamma=scale. The earlier selections were weighted C=0.5, gamma=scale and SMOTE C=1, gamma=auto. This is a change in per-strategy parameters, not an automatic replacement of the existing thesis candidate. The policy does not choose an overall winner across all 22 model/strategy combinations.

| Strategy | Five-fold C / gamma | Ten-fold C / gamma | Five-fold CV recall | Ten-fold CV recall | Five-fold CV F1 | Ten-fold CV F1 | Five-fold CV BA | Ten-fold CV BA |
|---|---|---|---|---|---|---|---|---|
| class_weight | 0.5 / scale | 1.0 / scale | 78.17% | 72.17% | 0.581 | 0.470 | 65.77% | 64.57% |
| smote | 1.0 / auto | 2.0 / scale | 83.17% | 74.67% | 0.632 | 0.492 | 71.50% | 66.82% |



Changes for these selected configurations reflect both fold construction and changed selected parameters. The separate fivefold-vs-tenfold.csv flags parameter equality; fixed baseline/imbalance rows allow comparison at unchanged parameters.

## How to read the uncertainty

Ten-fold CV does not create more genuine students. It trains on 77-78 and validates on only 8-9 students per fold, compared with 68-69 and 17-18 under five folds. Folds 3, 8 and 9 each have one At-Risk validation student: catching or missing that single student changes fold recall from 0% to 100%. Equal averaging across folds can differ materially from pooling every genuine validation prediction.

| Ten-fold selected strategy | Fold-mean recall | Recall population SD | Pooled OOF recall | Fold-mean F1 | Pooled OOF F1 |
|---|---|---|---|---|---|
| class_weight | 72.17% | 35.67% | 62.50% | 0.470 | 0.533 |
| smote | 74.67% | 36.64% | 65.62% | 0.492 | 0.560 |



The pooled rows describe 86 genuine out-of-fold predictions and did not select any configuration. Pooled ROC-AUC was deliberately omitted across separately fitted score scales; per-fold ROC-AUC remains available. SD is not a confidence interval and these differences are not statistical significance claims.

## Holdout interpretation

Both tuned candidates have confusion matrix [[12,5],[1,4]]: 12 true negatives, 5 false positives, 1 false negative and 4 true positives. Both have 72.73% accuracy, 44.44% precision, 80.00% recall, 70.59% specificity, F1 0.571 and balanced accuracy 75.29%; ROC-AUC rounds to 0.688. These are the previously inspected 22 genuine holdout students, including only five At-Risk cases. Each At-Risk holdout student changes recall by 20 percentage points. This is not new independent confirmation.

## Comparison rather than automatic winner

SMOTE SVM has modestly stronger ten-fold CV recall/F1/balanced accuracy than weighted SVM, but large fold variability remains. Other comparisons are competitive: KNN with random oversampling has CV balanced accuracy 67.70%, and SVM with random oversampling has CV recall 75.50%. No universal superiority or overall model selection follows from the bounded SVM policy. The earlier broad SMOTE preference should be revisited with the full evidence, not treated as settled by the new run.

## Genuine students versus training samples

The final SMOTE fit uses 86 genuine training students plus 22 interpolated training samples, for 108 effective training rows. That coincidental total does not mean all 108 cohort students were used for fitting: the 22 genuine holdout students remain separate. CV SMOTE adds 15-26 interpolated rows per fit. Validation and holdout have zero synthetic rows. No FPROG synthetic records were used. Weighted SVM adds no training samples.

## Recommendation for the adviser

Accept the ten-fold report as the requested evaluation protocol while retaining five-fold results as historical sensitivity evidence. Review the unstable singleton-positive folds, the competitive non-SMOTE alternatives and whether interpolation is methodologically acceptable. Keep balanced-weight SVM as the principal alternative pending a specific SMOTE decision. Do not retune against the holdout or automatically deploy a new candidate.

The target is predominantly later nonparticipation (36 of 37 At-Risk labels), not validated institutional failing grades. The two-class intervention/opportunity differences, same-fold tuning optimism and lack of external validation remain material limitations.

## Reproducible evidence

- results/oop-temporal-10fold-v1/report.md: complete baseline and 22-combination CV/holdout tables and twelve-configuration tuning table.

- fold-summary.csv, class-distribution.csv and split-indices.json: aggregate distributions and exact saved row assignments.

- baseline/comparison.csv, imbalance/comparison.csv and svm-tuning/cv-search-results.csv: full precision means, population SD and separate pooled OOF metrics.

- selected-configurations.json and selection-policy.json: retained policy, selection traces and lock time.

- fivefold-vs-tenfold.csv: 210 metric comparisons across 6 baseline, 22 imbalance and 2 selected tuned candidates.

- manifest.json, protected-input-hashes.json and integrity.json / integrity.sha256: environment, parameters, protected-source hashes and complete artifact inventories.

- OOP_TENFOLD.md: exact execution and verification commands.

The experiment is sealed; this interpretation document is an external addendum and does not modify its artifacts.

## Verification results

- Python: 171 tests passed, including eight new ten-fold tests.
- Laravel: 192 tests passed (2,794 assertions), using the existing test environment.
- JavaScript: eight tests passed.
- Root inventory: 135 artifact hashes verified; all three stage inventories also verified.
- All 479 files existing before this task remained byte-identical. The runner also verified its 482 protected inputs (including the three new implementation/documentation files present at run start).
- Both choices were locked before all 30 new holdout evaluations; no search record contains holdout metrics.
- All validation and holdout synthetic-row counts are zero. No runtime warnings or failed experiments.
