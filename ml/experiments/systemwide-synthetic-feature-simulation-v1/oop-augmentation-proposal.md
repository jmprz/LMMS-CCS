# Optional OOP augmentation — proposal only, NOT executed

Do not append the 455 simulation rows to the 108 labeled OOP cohort. They lack
approved genuine targets; do not obtain targets from SVM predictions or clusters.
Do not assign an original label automatically to arbitrary changed feature vectors:
that requires an explicitly approved label-preservation assumption and methodology.

If an OOP training-only augmentation study is separately approved, retain the exact
genuine cohort/labels and saved student-group outer split and CV assignments. Fit
or calibrate any generator using only the current training partition, independently
inside each CV fit. Do not use the full 455 pool or held-out OOP measurements to
calibrate it. Validation and final test remain genuine, unmodified and student-disjoint.
Document synthetic rows separately from real participants and require compatible
feature combinations. No final holdout-driven search, no deployed-model replacement,
and no claim that synthetic features establish additional real academic outcomes.
