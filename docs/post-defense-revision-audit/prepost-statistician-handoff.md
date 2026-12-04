# Recommendation experiment: statistician handoff

Audit: **2026-11-13**. **Descriptive evidence only; no significance test, confidence interval or effect-size analysis was executed in this audit.** Saved `validation.json` explicitly records `no_inferential_testing=true`. No verified inferential results were located in the inspected recommendation package.

## Genuine source and assessment mapping

Primary package: `ml/reports/oop-sop4-descriptive-comparison-v1/`. Read `report.md`, `source-aggregates.json`, `descriptive-statistics.json`, `participant-flow.json`, `score-change.json`, `recommendation-exposure.json`, `validation.json` and `extract.php` together.

The historical capture cutoff is **2026-11-07 18:54:18 Asia/Manila**. It records a rolled-back read-only source extraction from the local copy. This audit uses those files and does not reconnect to the database. Technical consent records do not substitute for signed consent and institutional research authorization.

| Assigned group | Class | Pre-test | Post-test | Maximum points | Available windows (Asia/Manila) |
|---|---|---|---|---|---|
| Experimental | OOPRG_2A | Quiz 8 | Quiz 9 | 20 each | Pre: Oct 14 23:00–Oct 15 06:00; post: Oct 16 20:00–Oct 17 07:59, 2026 |
| Control | OOPRG_2B | Quiz 10 | Quiz 11 | 20 each | Pre: Oct 14 18:00–Oct 15 01:00; post: Oct 15 18:00–Oct 16 01:00, 2026 |

Mappings and windows are in `source-aggregates.json:assessment_mappings`. Same topic and denominator do not establish equivalent difficulty. The saved report documents **18/20 common normalized pre-test items and 17/20 post-test items across classes**; `assessment_version` is NULL. This form-overlap finding is inherited from the prior source audit, not a new item-by-item inspection here. Obtain subject-expert review of the actual forms; do not substitute another examination or declare parallel-form equivalence without evidence.

## Participant flow and descriptive results

| Measure | Experimental | Control |
|---|---:|---:|
| Assigned and consented before mapped pre-test | 53 | 55 |
| Valid pre-test | 45 | 51 |
| Valid post-test | 29 | 43 |
| Matched numerical pairs | 26 | 43 |
| Pre-test only / post-test only / neither | 19 / 3 / 5 | 8 / 0 / 4 |
| Missing post-test among consented | 24 (45.28%) | 12 (21.82%) |
| Matched pre-test mean (%) | 80.38 | 86.40 |
| Matched post-test mean (%) | 83.85 | 92.79 |
| Mean paired change (percentage points) | +3.46 | +6.40 |
| Sample SD of paired change | 12.23 | 14.65 |
| Improved / unchanged / decreased matched pairs | 12 / 4 / 10 | 22 / 11 / 10 |

Means and change use **26/43 matched pairs**, not 53/55 or all valid test-takers. Missing assessments stay missing. The saved experimental-minus-control mean change is **−2.9338103756708405 points**, descriptive only. It is not a treatment effect estimate or a significance result.

Valid scores require genuine non-simulated attempts, numerical score within 0–total_points, positive denominator, correct mapped assessment/class/roster and timing checks. Latest valid attempt by ID is the documented rule; saved audit found no repeated roster student/quiz pairs. Percentage=100×score/total_points; change=post percentage−the same person's pre percentage. SD is sample SD (n−1), distinct from ML fold population SD.

Saved quality checks: zero invalid numerical roster attempts, no post-test outside its window, no post at/before its matched pre, no missing technical consent before pre-test, nine non-roster attempts excluded. One pre-test finished four seconds late under the application's earlier-start completion rule; it has no post-test, so matched results are unaffected. No structured exemption evidence was found in the inspected sources; offline exemptions remain unknown.

## Recommendation exposure is not assignment

| Evidence | Experimental | Control |
|---|---:|---:|
| Valid pre-test below 70% | 10 | 7 |
| Eligible for experimental recommendations | 10 | 0 |
| Participants with generated recommendation records | 10 | 0 |
| Generated recommendation rows | 40 | 0 |
| Participants with a display recorded, any time | 6 | 0 |
| Participants with resource opening/engagement, any time | 3 | 0 |
| Participants with generated records before post-test opening | 9 | 0 |
| Participants with display before post-test opening | 4 | 0 |
| Participants with recorded timely engagement | 1 | 0 |
| Timely engagement sessions / reported seconds | 3 / 52 | 0 / 0 |

Timely means opening at/after that student's valid pre-test completion and strictly before the class post-test opens. Generation is not display, opening is not comprehension, and duration is a collection proxy. Five engagement sessions occurred after the person's post-test completion. Four recommendation rows for one recipient were created after the intervention ended. These cannot be treated as timely treatment explaining earlier scores.

Control has no recorded experiment recommendation generation or engagement, but ordinary materials, peer sharing or offline exposure were not ruled out. Seven below-70 controls were not intervention-eligible. Do not compare “all experimental students” as if all received or used recommendations; do not publish the lone timely user's scores.

## Fields available for an approved analysis

| Required information | Existing source / availability | Limitation |
|---|---|---|
| Roster, group and consent chronology | `research_experiments`, `research_groups`, `research_participants`; models `ResearchExperiment`, `ResearchGroup`, `ResearchParticipant` | Signed protocol/consent and allocation mechanism need external verification |
| Assessment type, version and mapping | `research_assessments`; `ResearchAssessment`; quiz class/topic, publication/expiry | `assessment_version` NULL; form equivalence not established |
| Genuine paired outcomes | `quiz_attempts` score, total_points, is_simulated, created_at/updated_at and mapped quiz; `QuizAttempt` | Source identifiers remain private; no new extraction authorized here |
| Optional outcome linkage infrastructure | `RecommendationOutcome` with pre/post attempt references and percentage fields | Model existence is not evidence that this table was populated or used for the descriptive results; captured results were checked against quiz attempts |
| Recommendation eligibility and delivery | `learning_recommendations` trigger attempt/topic/percentage, experiment/class and recommended/displayed/opened timestamps | Below-threshold eligibility and generation select participants; exposure is not randomized |
| Recorded engagement | `recommendation_engagements` open/close/heartbeat/duration; `RecommendationEngagement` | Timely exposure tiny; no comprehension measure |
| Available offline analysis inputs | `source-aggregates.json:groups.*.score_frequency_distributions` includes matched pre, matched post and matched change histograms; SQL moment checks and fingerprints | Marginal histograms do **not** retain a student-level joint pre/post/exposure dataset or grouping keys |

Aggregates support the existing descriptives and may suffice for certain approved calculations on the change distribution. They do not support arbitrary covariate-adjusted or exposure-linked models. A statistician needing individual paired data, ranks with covariates or ANCOVA inputs needs a separately approved private pseudonymous extraction, including original pair linkage, missingness and applicable consent. Do not manufacture joint records from marginal frequencies.

## Questions for statistician review — not tests performed

1. Confirm the estimand and whether the two forms are comparable enough for any inferential contrast. Assigned-class matched participants are the defensible descriptive starting population; actual-exposure effects are not identifiable from one timely user.
2. Review within-group change distributions, ties/ceilings, pairing and assumptions before considering paired t-tests or an appropriate paired nonparametric procedure. A significant within-group change would not prove an intervention difference.
3. If defensible, review a between-group change comparison or baseline-adjusted approach; do not assume ANCOVA assumptions or that it solves class confounding. Different pre/post forms, baseline differences, attrition and post hoc analysis must remain explicit.
4. There is **one intact class per condition**. Student-level testing cannot by itself isolate treatment from class or produce robust between-class generalization. The statistician may appropriately recommend retaining descriptive inference limits rather than issuing a causal significance conclusion.
5. Pre-specify missing-data handling, multiplicity, effect-size/interval reporting and any sensitivity analyses. Do not score nonparticipants as zero, treat ML risk labels as test scores, or infer missingness at random without support.

Required handoff documents still include protocol/consent authorization, assessment-equivalence review, approved research question and test plan, and a signed statistician output if inferential results are added. Keep original descriptive files immutable and store future approved analysis separately.
