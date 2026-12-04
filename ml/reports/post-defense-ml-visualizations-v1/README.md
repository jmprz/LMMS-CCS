# Post-defense ML visualizations v1

Five publication figures, each as a 300-dpi PNG and editable vector SVG. These are visualizations of saved research evidence, not new ML experiments.

All figures use the same saved ten-fold genuine OOP development experiment: 86 students (32 At-Risk / 54 Not At-Risk) from a 108-person two-class cohort. The 22-person historical holdout is not plotted or rescored. Seed 42; ten frozen numeric predictors; predictor cutoff 2026-10-15 17:59:59 Asia/Manila. Each validation fold has 8–9 genuine students; fits have 77–78. Preprocessing and imbalance treatment were fitted within training folds only. No synthetic FPROG data or synthetic validation data were used. 36 of 37 source-cohort At-Risk labels represent verified later nonparticipation and one represents below-70 performance. These findings do not validate institutional failing-grade prediction or external deployment.

Read `figure-captions-and-interpretations.md` for exact manuscript titles, captions and short Answer-to-sub-problem paragraphs. `source-traceability.md`, `plot-values.json` and `source-hashes.json` identify every plotted value. `verification-report.md`, `verification.json` and `artist-verification.json` document reconciliation. No historical holdout figure is included.

## Reproduction

Use a separate plotting interpreter/environment, not the frozen ML inference environment. The versions actually used are recorded in `rendering-environment.json`; install them in an isolated target/environment if needed. Do not install into ml/.venv. Set MPLCONFIGDIR to a writable temporary cache. From the repository root, using that plotting interpreter:

```powershell
<plot-python> -B ml/reports/post-defense-ml-visualizations-v1/build_visualizations.py --output <NEW-EMPTY-OUTPUT-DIRECTORY>
<plot-python> -B ml/reports/post-defense-ml-visualizations-v1/verify_visualizations.py --directory <NEW-OUTPUT-DIRECTORY>
```

Existing generated packages are never overwritten by the builder. Reproduction reads only frozen saved inputs; it does not call Laravel, sklearn, joblib, fitting, inference, permutation scoring or a database. PNG/SVG geometry is deterministic for the recorded renderer/fonts; byte-identical rendering across different library/font versions is not promised. Before/after preservation covers the original research and application files.
