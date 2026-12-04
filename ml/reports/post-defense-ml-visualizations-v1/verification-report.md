# Verification report

Status: **PASSED numerical and source-integrity checks.**

- 5 figures, each 300-dpi PNG and vector SVG.
- 33 source files hash-bound; original ten-fold and SOP 2 integrity inventories passed.
- Nine candidate metric records reconcile to ten saved folds each; all 27 displayed mean/SD pairs reconcile within 1e-12.
- All nine OOF files have 86 unique saved row positions; their classification counts reconcile to the saved pooled matrices.
- Exact selected parameters and the 86/22 population, seed 42, ten predictors and genuine group-separated fold counts verified.
- All bar widths, 270 fold-point coordinates, mean markers, confusion-image cells, 20 importance means and their 20 SD whiskers are checked against saved sources in artist-verification.json.
- Full precision retained in plot-values.json; rounding applies only to displayed labels. No missing score is replaced with zero. Negative importance remains signed.
- Visible text bounds were checked against every figure canvas. Independent image/SVG checks and visual inspection are recorded separately after generation.
- 1,025 pre-existing research/application files verified unchanged; no fitting, prediction, new resampling, new permutation scoring, database access or deployment change.

## Limitations

No fresh independent test, significance test, causal interpretation or final-methodology approval is introduced. The historical holdout remains previously inspected and is not plotted here. Overlapping training folds, small minority validation counts, same-fold configuration selection and the largely nonparticipation-based endpoint remain limitations. The deployment-reference five-fold C=1/auto joblib and all historical packages are untouched.

## Final independent verification and visual inspection

**PASSED.** `independent-verification.json` records source/read-back checks for all 33 hashed inputs, nine candidate records, 27 bar means, 270 saved fold points, 20 importance mean/SD pairs and four confusion cells. The 27 rendered SVG mean labels match their saved rounded values. All five PNGs decode successfully at 300 dpi and the recorded dimensions; all five SVGs are vector-only (no embedded bitmap or script). All ten predictor names are present. All five figures were visually inspected; no clipped labels, overlapping text or missing legends were observed. Negative importance and the broad SD whiskers remain visible.

The rendering dependencies were installed into a separate temporary tools target, not the frozen ML environment. No training or inference packages were changed. The final package includes the renderer, independent verifier and pinned rendering requirements; `checksums.sha256` covers every other delivered file.

## Rendering reproducibility

A fresh rendering-only reproduction was generated in a separate temporary directory from the same saved inputs. All **ten PNG/SVG figure files were SHA-256-identical** to the delivered figures. This repeated drawing only, not model fitting, validation scoring or permutation procedures. See `reproducibility-verification.json`.
