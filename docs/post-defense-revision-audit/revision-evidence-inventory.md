# Post-defense revision evidence inventory

Audit date: **2026-11-13, UTC+08**. The conditional pass on November 9 and panel requests are user-reported context; signed panel minutes were not supplied in this repository audit.

This is a file-only audit. Only the six new Markdown reports in `docs/post-defense-revision-audit/` are created. No application execution, database connection, prediction, training, resampling, significance test or source-artifact rewrite was performed. Existing working-tree changes were preserved.

## Revision readiness

| Panel requirement | Existing evidence | Readiness / remaining work |
|---|---|---|
| Actual ML experimentation | Genuine OOP dataset, original five-fold packages, separate ten-fold metrics, folds, OOF outputs, parameters and integrity manifests | Saved evidence exists; compile it with correct experiment/scope captions |
| Comparison graphs and confusion matrices | Six baseline, 22 imbalance and 12 tuning records; per-fold metrics and pooled OOF classifications | Data ready; no supervised comparison figures were found as saved PNG/SVG/PDF files under `ml/` |
| Best-model justification | Baseline-only final report and explicit three-SVM decision matrix | Baseline KNN and conditional expanded-policy SMOTE preference must remain distinct; record adviser selection/SMOTE approval |
| Proof through system simulation | Local-only Laravel → Python runner, pinned joblib and saved-status workflow | Implementation exists; no fresh end-to-end demonstration or live saved-record audit conducted here |
| Revised Chapter 4 | Verified three-table Markdown/XLSX package and interpretation | Reuse existing tables; resolve SOP numbering and add figures/captions without mixing scopes |
| Recommendation statistical evaluation | Genuine aggregate score distributions, descriptive statistics, participant flow and exposure | Statistician review required; no verified inferential result found |
| ISO 25010 expert evaluation | Application functions and software tests, but no dedicated questionnaire/response module found | New approved instrument, qualified experts and genuine response collection required |
| Appendices / formatting | Source code, manifests, model cards, tables, provenance and dictionaries | Assemble appendices; actual thesis manuscript and institutional formatting guide not located, so formatting compliance is unverified |

## Exact source map

All paths below are relative to the repository root.

| Evidence | Exact path(s) / fields |
|---|---|
| Genuine temporal cohort | `storage/app/risk-datasets/oop-temporal-labeled-v1.csv`, `storage/app/risk-datasets/oop-temporal-labeled-v1.schema.json`, `storage/app/risk-datasets/oop-temporal-labeled-v1.provenance.json` |
| Original five-fold baseline | `ml/results/oop-temporal-baseline-v1/comparison.csv`, `manifest.json`, six `*.metrics.json`, `confusion-matrices.json` in that directory |
| Original five-fold imbalance / tuning | `ml/results/oop-temporal-imbalance-v1/`; `ml/results/oop-temporal-svm-tuning-v1/` |
| Ten-fold experiment identity | `ml/results/oop-temporal-10fold-v1/manifest.json`, `validation.json`, `split-indices.json`, `fold-summary.json`, `class-distribution.csv` |
| Six ten-fold baselines | `ml/results/oop-temporal-10fold-v1/baseline/comparison.csv`; `{logistic_regression,decision_tree,random_forest,gradient_boosting,svm,knn}.metrics.json` and corresponding `.oof.csv` files in `baseline/` |
| Complete imbalance comparisons | `ml/results/oop-temporal-10fold-v1/imbalance/comparison.csv` and 22 `*.metrics.json` / `.oof.csv` pairs |
| Twelve bounded tuning configurations | `ml/results/oop-temporal-10fold-v1/svm-tuning/cv-search-results.json`, `cv-search-results.csv`; configuration-specific `.oof.csv` files in that directory |
| Ten-fold selected SVM variants | `ml/results/oop-temporal-10fold-v1/svm-tuning/smote.metrics.json`, `smote.oof.csv`, `class_weight.metrics.json`, `class_weight.oof.csv` |
| Recorded selection policy | `ml/results/oop-temporal-10fold-v1/selection-policy.json`, `selected-configurations.json` — these files are at the experiment root, not inside `svm-tuning/` |
| Saved ten-fold fitted models | `ml/results/oop-temporal-10fold-v1/svm-tuning/svm__smote.joblib`, `svm__class_weight.joblib`; these are development-population fits, not ten separately retained fold models |
| Current inference reference | `config/research_ml.php`; `ml/results/oop-temporal-final-candidate-v1/final-model.joblib`, `manifest.json`, `metrics.json`, `confusion-matrix.json`, `model-card.md` |
| Baseline selection interpretation | `ml/reports/oop-sop1-six-baseline-final-v1/adviser-report.md`, `chapter-4-results.md`, `saved-baseline-evidence.json` |
| Expanded SVM trade-offs | `ml/reports/oop-sop1-decision-matrix-v1/adviser-decision-matrix.md`, `decision-evidence.json` |
| Adviser CSVs | `ml/reports/oop-temporal-10fold-adviser-v1/` |
| Predictor contribution | `ml/reports/oop-sop2-permutation-importance-v1/importance-summary.json`, `fold-importance.json`, `reconstruction-validation.json`, `quality-validation.json`, `chapter-4-tables.md` |
| Recommendation experiment | `ml/reports/oop-sop4-descriptive-comparison-v1/source-aggregates.json`, `participant-flow.json`, `descriptive-statistics.json`, `score-change.json`, `recommendation-exposure.json`, `report.md`, `validation.json` |
| Consolidated Chapter 4 | `ml/reports/chapter4-final-tables-v1/chapter-4-tables.md`, `chapter-4-tables.xlsx`, `chapter-4-interpretation.md`, `source-traceability.md`, `validation-report.md` |
| Scope / integrity rules | `docs/research-freeze-v5.md`, `docs/operational-risk-evidence.md` |

## Verified population and chronology

- The supervised cohort contains **108 genuine students**, 37 At-Risk / 71 Not At-Risk. Of the 37 At-Risk labels, 36 represent verified later nonparticipation and one a below-70 score. Missing post-test scores were not fabricated as zero.
- Ten-fold evaluation uses **86 development students** (32 At-Risk / 54 Not At-Risk), with the historical **22-person holdout** (5 / 17) separate. Each validation fold has 8–9 genuine students; each fit has 77–78. Seed 42; zero saved student overlap.
- Predictor boundary: **2026-10-15 17:59:59 Asia/Manila**. Ten retained model inputs are the historical scalar selection from frozen v5; the broader v5 collection configuration is not identical to this fitted ten-column scope.
- Ten-fold manifest run timestamp: `2026-11-05T18:24:16.256298+00:00` (November 6, UTC+08). Its recorded fit counts are 60 baseline CV, 220 imbalance CV, **120 tuning CV**, and 30 full-development fits. Twelve configurations × ten folds is 120, not the historical five-fold 60.
- Recommendation aggregate capture: **2026-11-07 18:54:18 Asia/Manila**. This audit does not assert that the current database still has those counts.
- System-wide 455 student-class / 446-student feature reports and synthetic augmentation are separate descriptive/supplementary packages; they do not add genuine approved supervised labels to this OOP experiment.

## Verified integrity and reconciliation

SHA-256 inventories checked successfully: ten-fold root 135 entries; baseline 22; imbalance 70; tuning 24; recommendation descriptive package 11; permutation package 15. Nested inventories overlap; these are not additive unique-file counts. All 12 artifacts bound by the five-fold final-candidate manifest matched, and its manifest hash matches the PHP/Python pin.

Additional checksum lists passed: consolidated Chapter 4 package 6 entries; baseline-final report 4; decision matrix 3. Saved KNN and selected SMOTE OOF CSVs each contain 86 distinct row positions; their saved classifications reconcile with their respective saved pooled confusion counts. No predictions were regenerated.

File-only arithmetic checks additionally reconciled all **30 metric packages**, **300 saved fold records** and **210 saved mean/SD pairs** within absolute tolerance 1e-12. Each package's 86 distinct OOF positions and saved confusion counts reconciled. All **49 displayed comparison-table means** in `ml-figures-data-readiness.md` match the rounded saved values. These are reconciliation checks of existing results, not new model scoring or statistical significance tests. Literal repository source paths in the six documents were checked for existence.

A start/end SHA-256 comparison covers **1,019 pre-existing files** across `ml`, `docs`, `app`, `config`, `routes`, `resources`, `database`, `tests`, `public/js` and `storage/app/risk-datasets`, excluding dependency/cache directories. All remained unchanged; only this new six-file documentation directory is added. This is a scoped preservation check, not a claim that every installed dependency or file outside the repository was audited.

## Discrepancies and interpretation hazards

1. Admin ML Analytics (`app/Services/FrozenResearchAnalyticsService.php`) reads the pinned **five-fold** packages, not the ten-fold candidate. Its figures must not be captioned as ten-fold evidence.
2. `baseline/confusion-matrices.json` and the analogous tuning file contain **holdout** matrices; use `pooled_oof_metrics.confusion_matrix` for the genuine 86-person OOF matrix.
3. The saved ten-fold selection is within strategy, with `final_thesis_model_selection=false`; SMOTE remains explicitly experimental/pending approval. A report heading saying “selected” is not institutional approval of the overall winner.
4. `validation.json` retains `training_authorized=false` / `validation_only=true`, and the manifest retains `source_schema_training_authorized=false`. The manifest separately records user authorization for the isolated experiment and completed fits. Document both levels; do not rewrite the old schema or present a chat authorization as institutional approval.
5. Earlier sections of `docs/local-ml-inference.md` say replacement has no history and describe now-removed table columns. Current service code and `docs/operational-risk-evidence.md` describe transactional revision archiving and the simplified table. This audit flags documentation drift without editing it.
6. Historical recommendation reports retain “SOP 4” in their paths; consolidated Chapter 4 calls that analysis **SOP 3**. Reconcile manuscript numbering explicitly.

Software tests were inspected as implementation evidence, not re-executed. No current runtime, expert-rating, inferential-significance or production-deployment success is claimed.
