# Post-defense manuscript revision checklist

Audit date: **2026-11-13**. This is a work plan grounded in saved evidence, not a claim that the panel has accepted revisions. Conditional-pass status and requested revisions come from the researchers' account. No thesis manuscript or institutional formatting guide was available for page-level review.

## Ordered revision plan

| Priority | Action | Existing evidence / completion condition |
|---|---|---|
| 1 | Fix terminology and study scope across Chapters 1, 3, 4 and 5 | 108 genuine supervised students; 86 development / 22 historically inspected holdout; ten model predictors; two OOP classes. Separate 455-row descriptive/simulation work |
| 2 | Record best-model decision and approval | Distinguish baseline KNN from expanded-policy SVM variants. Resolve strict recall-first ROS versus conditional balanced-trade-off SMOTE; obtain explicit SMOTE/final-choice approval |
| 3 | Assemble actual experimentation appendix | Frozen manifests, ten folds, parameters, 60/220/120 CV fit counts, saved scores and integrity records; no new training required |
| 4 | Prepare graphical comparisons | Plot saved means/SDs and per-fold values, with fully labeled scope/units; use saved selected SMOTE OOF matrix, not the similarly named holdout file |
| 5 | Reuse verified Chapter 4 tables | `ml/reports/chapter4-final-tables-v1/` contains exactly three main tables and a three-sheet workbook; sources and reconciliation are already supplied |
| 6 | Obtain statistician review for recommendation analysis | Provide genuine matched score/attrition/exposure evidence, form differences, approved estimand and pairing inputs. No unsupported significance claim |
| 7 | Complete software demonstration evidence | Separately authorize a disposable local simulation and capture actual inputs/response/time/model safely. Audit itself performs no evaluation |
| 8 | Complete ISO evaluation | Locate external prior work if any; otherwise approve instrument, validate content, recruit experts, collect real responses and verify analysis |
| 9 | Reconcile appendices and formatting | Use actual institutional template and revised manuscript; audit cannot certify missing documents |
| 10 | Final claim/source check | Every table/figure/text claim traceable to immutable source and correct denominator; preserve all historical files |

## Chapter 4 table and interpretation checks

- [ ] **Table 4.1:** six untreated algorithms plus a separately labeled tuned SMOTE SVM configuration. SMOTE is not a seventh algorithm. All values are ten-fold means ± population SD; do not substitute pooled or holdout values.
- [ ] Explain KNN's baseline recall/BA/F1 lead and other algorithms' competing strengths. For expanded selection, disclose ROS's higher mean recall/F1/precision and lower recall variability, rather than claiming SMOTE dominates.
- [ ] **Table 4.2:** ten-fold SMOTE RBF C=2/gamma=scale permutation sensitivities only; preserve negative values, fold SD and model/metric dependence. These are not causal explanations or percentages of risk explained.
- [ ] **Table 4.3:** assessment means and change use matched pairs (26/43); participation/exposure counts use consented groups (53/55). Missing post-tests remain missing.
- [ ] Present “Answer to sub-problem” paragraphs as factual findings with their scope and limits, using `chapter-4-interpretation.md`; avoid calling descriptive differences significant.
- [ ] Resolve finalized SOP 3 versus historical `oop-sop4-descriptive-comparison-v1` filenames through a source note; do not rename immutable packages to force numbering consistency.
- [ ] ML SD uses ddof=0 across folds; assessment change SD uses n−1 across matched people. Neither is automatically a confidence interval.

## Figure caption / graph acceptance checks

- [ ] Seven clearly labeled metrics; F1/AUC and percentage axes distinguished; all six algorithms visible, with tuned SVM separate.
- [ ] Error bars describe population fold SD; CV distribution figures show all saved folds and their small minority counts.
- [ ] Ten-fold selected SMOTE OOF heatmap: `[[32,22],[11,21]]`, actual rows/predicted columns, At-Risk positive, n=86 genuine OOF students.
- [ ] Do not attach fold mean recall 74.67% to that matrix as its calculated recall: the saved pooled recall is 65.625%.
- [ ] Historical five-fold operational model C=1/auto and its reused-holdout matrix `[[12,5],[1,4]]` are labeled separately from ten-fold C=2/scale.
- [ ] No silhouette scores, unlabeled readiness or synthetic system-wide overlays presented as supervised accuracy evidence.
- [ ] No external/fresh independent-validation claim; acknowledge holdout reuse, same-fold tuning and two-class sampling.

## Recommendation analysis checks

- [ ] Explicit pre/post mappings: experimental quizzes 8/9; control quizzes 10/11. Do not replace them with other examinations.
- [ ] Record form overlap (18/20 pre, 17/20 post), NULL version metadata, schedules and subject-expert equivalence review status.
- [ ] Attrition shown: 24/53 versus 12/55 missing post-tests; three experimental post-only cases excluded from paired change.
- [ ] Ten experimental recommendation recipients are not ten verified timely users: one recorded timely user, six ever displayed, three ever engaged.
- [ ] One class per condition, non-random assignment and sparse exposure preclude a simple causal recommendation-effect claim.
- [ ] If inferential analysis is later approved, retain its protocol, exact inputs, assumptions, code, results and statistician review in a new versioned package. Do not rewrite the descriptive report.

## Proposed appendix evidence inventory

Final appendix letters/numbers depend on the institution's guide; this is a content list, not an asserted prescribed format.

| Appendix topic | Existing / required material | Privacy and accuracy check |
|---|---|---|
| Research approval and consent | External signed protocol/approval/consent evidence still needs provision | Private originals; public redacted forms/reference only |
| Dataset / feature engineering | Frozen ten-feature dictionary, temporal cutoff, source provenance, exclusion and grouping rules | No names, school IDs, secrets or public row-level OOF/group linkage |
| Actual ML experiments | Ten-fold baseline/imbalance/tuning manifests, selected parameters and fold results; preserve five-fold history | Correct fit counts and CV/holdout separation; no unsupported full-population training |
| Graphs and matrices | Future plots of saved metric fields with caption source paths | Distinguish pooled OOF, fold means and reused holdout |
| Model-selection rationale | Baseline-final report and SVM decision matrix plus new signed methodological decision | Approval is not inferred from report headings |
| Model simulation | Separately captured five-fold local model trace and redacted UI evidence | Current GET values are not historical exact saved inputs; no false pass evidence |
| Recommendation study | Actual mapped test forms, scoring keys, form-review record, participant flow and descriptive tables | Restricted question-bank permissions; no student identities; missing is not zero |
| Statistical review | Approved plan and genuine statistician output, if conducted later | Do not include fabricated p-values or unsigned unperformed analyses |
| ISO expert evaluation | Approved blank instrument, content validation, qualification criteria, genuine aggregate results | Not yet found; avoid exposing expert PII/signatures |
| Reproducibility / limitations | SHA-256 inventories, source versions, dependency manifest and explicit limitations | Do not rewrite original metadata when documenting later changes |

## Formatting review still requiring files

Obtain the editable thesis and institutional guide, then check approved SOP wording, table/figure numbering and cross-references, caption placement, units/rounding, page/section numbering, contents/lists of tables and figures, margins, fonts/spacing, citation style, appendix order, signature pages and PDF rendering. No manuscript, PDF pagination or final compliance claim was inspected here.

## Claim boundaries for the revision

The endpoint is the approved combined later-academic risk definition, predominantly verified nonparticipation (36/37 cases), **not validated institutional failing-grade prediction**. No model is universally best. No genuine new labeled population, external validation, causal recommendation benefit or completed ISO expert rating can be claimed from missing evidence.

This audit only creates the six requested Markdown documents. Existing research/app files are preserved and source inventories verified; no tests that could invoke inference, application actions, database reads/writes, trained models, new figures or statistical significance procedures were run.
