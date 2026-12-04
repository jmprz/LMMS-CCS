# Statistical package and limitations

All nine final files are under `storage/app/simulation-reports/docker-phase2-20261119-statistics-v1/`. They are **software-test data**, not observations supporting a thesis effectiveness claim. The same service can export genuine stored data after authorized deployment and protocol review.

| File | Grain and purpose |
| --- | --- |
| participant_scores.csv | One assigned participant/class/group; consent, pre/post raw/max/percentage, completion, matched flag, chronology, raw gain, percentage-point gain, derived eligibility, generation/display/access/session counts and durations |
| assessment_scores_long.csv | One selected valid assessment; phase, group, score, maximum, percentage, completion time |
| item_responses.csv | One stored selected-attempt item; pseudonym, phase, shared content-bound item key, original number, topic, answered/unanswered/unknown, stored correctness, earned/max points |
| topic_scores.csv | One stored attempt/topic result; phase/group, raw/max/percentage, weakness and versioned rule; unavailable for historical quizzes without new question evidence |
| recommendation_engagement.csv | One review session, or generated recommendation without a session; generated/displayed/opened/closed timestamps, recorded seconds and exposure-window classification |
| group_summary.csv | Assigned and consented counts, completion/missing/matched flow, eligibility/delivery/engagement, improved/unchanged/decreased, matched and all-available pre/post descriptive statistics, matched change statistics |
| participation_status.csv | Every assigned participant, including missing assessments and non-consented statuses; not a complete-case-only export |
| data_dictionary.csv | Every emitted column, meaning, empty-cell convention and analytical role |
| metadata.json | Origin, policy, time zone, attempt rule, limitations, missing-topic coverage, simulation source/configuration/seed, source-code hashes and hashes of all eight CSVs |

Pseudonyms use application-key HMAC, separated participant/class/recommendation namespaces. They are stable within an installation/key and preserve repeated-participant linkage. Do not export the key or a lookup table. A key change changes linkage. Experiment ID is a study reference, not a student identifier. No names, school IDs, email, option text, student answer text or answer keys are included. Spreadsheet formula prefixes are escaped for text fields; negative numeric gains remain numeric.

Empty cell means unavailable/not applicable, never an automatically assigned zero. A scored 0/50 is genuine measured zero within the simulation scenario; a missing assessment has no numeric score. Incorrect and unanswered are distinct for new submissions. Historical `answered=NULL` remains `unknown`; item keys tied only to a legacy question ID cannot prove equivalence across examination copies. Old default-zero possible points are not valid item-analysis denominators: check maximum points > 0 and reconcile totals before analysis.

## Exposure interpretation

Generation, display, opening and recorded duration are different variables. Generated-only recommendations remain in the exposure file with absent session fields. Review duration is recorded viewer-tracker time, not evidence of understanding. Unclosed/unmeasured session counts remain explicit.

The three exposure windows are:

1. After the participant's pretest and fully before posttest opening.
2. After pretest and fully before that participant's posttest completion.
3. Fully after that participant's posttest completion.

A closed session must be wholly inside a known window with measurable duration; crossing/unknown boundaries are not split by invented proportional time. The first two windows can overlap; **never add window totals together**. Missing individual posttest completion cannot define its before/after windows. Unallocated sessions remain flagged. Interpreting exposure relative to examinations requires the actual examination schedule and completion timestamps, not only the date a report is downloaded.

Score eligibility is the rounded pretest score below the configured recommendation threshold. Derived intervention eligibility additionally uses consented experimental assignment, enabled recommendations and intervention timing. It does not assert historical state changes were independently audited, that a suitable resource existed, or that anything was delivered/viewed. Actual generation/display/session records are separate evidence. The control group may be score-eligible while never intervention-eligible.

## Handoff for statistician review

- Paired tests: valid matched participants and per-person changes; inspect distributions/assumptions before deciding a paired t-test or alternative.
- Between-group tests, ANOVA, mixed designs or ANCOVA: review assignment mechanism, baseline differences, forms/content equivalence, group sizes, attrition, repeated observations, variance/normality assumptions and covariates. Do not use assigned-group membership as proof of actual exposure.
- Effect sizes: statistician must select estimator, direction, denominator and uncertainty procedure.
- Item analysis / KR-20: only eligible same-form complete assessments with reliable dichotomous correctness and identifiable item correspondence. Review unanswered handling, multidomain topic content, item difficulty/discrimination, missingness and sample adequacy. No reliability coefficient has been computed.
- Missing assessments are not nonparticipation-derived zero scores. Exemptions, cancellations, withdrawals, assessment applicability and genuine consent require documentary review. This module does not invent missing institutional evidence or authorize new research participants.
- The simulation has identical varied profiles in both groups deliberately; no superiority was built in. Genuine OOP forms, samples and historical reports were not substituted with this Docker examination.

No significance tests, p-values, effect sizes, confidence intervals, reliability estimates, new ML labels or causal effectiveness claims are produced by this implementation.
