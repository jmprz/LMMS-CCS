# Scenario assumptions and unresolved source missingness

These are invented numerical fixtures on real row identities, not real student activity.
The priors are explicit hypotheses; they are not estimated from outcomes or chosen
to achieve a risk-class balance. Beta(4,2) has expected percentage 66.67 with bounded
0–100 support; that number is not a pass/fail threshold and no labels are produced.

Sparse/moderate/dense mean fewer/more invented opportunities and participation,
not weak/strong students or academic-risk categories. Each class receives the same
scenario opportunity quantities. Row/component randomness is reproducible with seed
42 and reused across scenarios; no donor sampling or seed optimization is performed.

Only task_avg and submission_rate can be overlaid where BOTH are source NULL,
which the frozen builder identifies as no elapsed task opportunity. New tasks are
hypothetical, not recovered assignments. No synthetic completion means a NULL task
average, not a zero score. Existing late_submission_count=0 stays unchanged; all
new hypothetical submissions are assumed on time. Existing actual task averages and
submission rates (including zero) are protected, even if more convenient to fill.

All quiz counts are already observed/computed or integrity-withheld. A missing quiz
average with a genuine zero attempt count cannot be filled consistently without
changing that zero. The independent additional-quiz ledger is not a replacement:
for all 77 integrity-withheld rows, quiz generation is entirely blocked. Remaining
additional quizzes describe an unspecified new period and never enter the overlay.

Reading-average NULLs with session records establish missing usable measurements,
not their precise cause. Positive invented durations cannot be merged while keeping
real zero totals. Additional material sessions/durations/activity are therefore only
in the separate hypothetical ledger. All hypothetical sessions have measured synthetic
durations, so their average denominator is explicitly known. Original reading averages
can use fewer measured sessions than total opens; do not force original average*all
sessions=total, fabricate duration from wall-clock gaps or claim verified engagement.

Task-average NULL plus zero submission rate means no qualifying LMS submission,
not proven required nonparticipation or offline inactivity. Quiz opportunity absence
cannot be distinguished reliably from no valid scored participation in this export;
those causes remain unknown. Never turn unknown missingness into actual scores.

Provenance records every overlay field and hypothetical field, its original value
(NULL when no original field exists), synthetic value, origin, method, scenario,
base/stream seeds and eligibility reason. Hypothetical fields with no completion
retain NULL scores. None of this provenance is an ML predictor or target.
