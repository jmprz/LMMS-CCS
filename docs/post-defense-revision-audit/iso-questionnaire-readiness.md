# ISO 25010 expert-evaluation readiness

Audit date: **2026-11-13**. **New expert validation and genuine response collection are still needed on the evidence available in this repository.** No expert ratings, questionnaire answers, reliability coefficient or ISO-compliance score is invented or calculated here.

## Search scope and finding

Read-only searches covered `app`, `routes`, `database`, `resources`, `docs` and `ml`, excluding the ML virtual environment and generated Python caches. A focused content scan of **641 text/code/report files** for ISO 25010, expert evaluation, software-quality evaluation, Likert and Cronbach terms found no matching dedicated instrument/evaluation evidence. Filename searches for questionnaires, surveys, ISO, appendices and document/spreadsheet/PDF manuscripts likewise located no supplied expert questionnaire or completed response workbook in the non-dependency repository scope.

This is a bounded “not found here” finding. Off-repository Google Forms, printed forms, institutional files, Downloads, correspondence and other external stores were not searched. Do not conclude that no evaluation has ever occurred; ask the researchers to supply any existing approved external instrument and responses before collecting duplicates.

## What exists and what it means

| Component | Exact source | Reusable evidence / distinction |
|---|---|---|
| LMS task scoring rubrics | `app/Models/Rubric.php`, `RubricCriterion.php`, `CriterionScore.php`, `SubmissionGrade.php`; professor rubric/task views | Academic assessment rubrics, **not** expert software-quality questionnaires |
| Quiz question/answer infrastructure | `app/Models/Question.php`, `Option.php`, `Quiz.php`, `QuizAttempt.php`; professor quiz builder | Student assessments; “Questionnaire Builder” text does not establish an ISO instrument |
| Experimental research records | `ResearchExperiment.php`, `ResearchGroup.php`, `ResearchParticipant.php`, `ResearchAssessment.php`, `RecommendationOutcome.php` | Consent, assessments and recommendation study, not software-quality expert responses |
| Academic assessment results | `app/Models/AssessmentResult.php` | User/task score, answer accuracy and response time; not expert satisfaction or quality ratings |
| Operational behavior / safeguards | `docs/local-ml-inference.md`, `docs/operational-risk-evidence.md`, `docs/research-freeze-v5.md`, relevant feature tests | Can inform scenarios an expert evaluates; software tests are not human validation |
| Current monitoring and analytics UI | `resources/views/research-ml/`; `LocalResearchMlController.php`, `FrozenResearchAnalyticsService.php`, `LocalRiskDashboardService.php` | Candidate demonstration tasks; saved classifications and ML metrics do not substitute for expert ratings |

No dedicated expert-questionnaire model, migration, controller, route or saved response module was identified in the inspected implementation. An external controlled survey could satisfy collection needs without changing LMMS; adding a module is not automatically necessary.

## Required decisions before data collection

1. Obtain the institution/adviser's required **ISO/IEC 25010 edition, evaluation scope and reporting template**. Do not mix editions, reuse an unlabeled generic checklist or claim certification from a questionnaire.
2. Identify applicable quality characteristics/subcharacteristics and map each proposed item to the approved edition/reference. Have qualified reviewers validate relevance, clarity, coverage and applicability before deployment; this audit does not draft or approve a normative ISO instrument.
3. Approve expert eligibility criteria, recruitment, independence/conflicts, sample rationale and consent/privacy handling. Do not count the 108 student participants or 446 system users as expert evaluators by default.
4. Approve response anchors, not-applicable handling, item wording, any weighting/scoring and interpretation bands **before** collecting ratings. Do not invent passing cutoffs, weights, respondent counts or an overall “acceptable” result.
5. Freeze the evaluated software build, configuration, evaluation tasks and known ML limitations. Ensure experts understand that non-OOP predictions are experimental, the target is predominantly later nonparticipation and the operational five-fold model differs from ten-fold research selection.
6. Establish a safe evaluation environment with authorized test data and accounts. Avoid identifiable student screenshots, genuine prediction replacements or inadvertent research-data collection during expert testing.

## Minimal collection and reporting plan, not executed

| Phase | Required artifact | Acceptance evidence |
|---|---|---|
| Instrument design | Versioned draft with item IDs, characteristic mapping, instructions, response scale and task scenarios | Adviser/institution approval and applicable reference recorded |
| Content validation / pilot | Qualified-reviewer feedback, revisions and final instrument version | Actual reviewer records and resolved issues; no fabricated reliability claim |
| Expert administration | Consented eligible experts, build identifier, scenario completion and original responses | Verifiable dates, respondent eligibility and complete provenance |
| Quality checks | Missing/not-applicable/duplicate checks and exclusion log | Original responses preserved; no conversion of missing responses to favorable scores |
| Approved analysis | Item/characteristic response counts and appropriate summaries; uncertainty/reliability only if justified | Signed reviewed calculations and explicit denominators; ratings separated from objective software tests |
| Manuscript / appendix | Final blank instrument, validation record, anonymized results and approval reference | No expert contact information, signatures or student PII in public appendices |

The statistician/adviser should decide whether and how scale reliability can be assessed for the actual instrument and sample. A small expert panel or heterogeneous quality dimensions may not justify a single reliability coefficient or overall average. No calculation or assertion of reliability was performed.

## Evidence required to close this panel item

Supply the approved instrument and version/reference; reviewer/content-validation record; expert qualification and consent documentation; original genuine responses; approved analysis rules; verified aggregate results; and signed institutional/statistician review where required. Until then, Chapter 4 may describe planned evaluation and existing software tests, but cannot report completed ISO expert evaluation or quantified quality satisfaction.
