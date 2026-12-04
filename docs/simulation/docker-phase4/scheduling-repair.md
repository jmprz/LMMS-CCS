# Automatic simulation schedules and form recovery

This supersedes the manual-only scheduling instructions in the original Phase 4 runbook. It applies only to **new isolated Local Quiz Simulator runs**. Genuine experiment dates, historical simulation databases, research artifacts and model configuration are unchanged.

## Researcher workflow

1. Open Local Quiz Simulator with your normal local administrator login.
2. Keep **Automatic Simulation Schedule** selected (the default).
3. Import/edit the examination, map topics and choose reference groups as before.
4. Preview, confirm draft creation, then explicitly Run Isolated Simulation.

No waiting for the displayed opening dates is necessary. The existing isolated worker replays synthetic pretests, recommendation/engagement events and posttests using its private virtual clock, then restores that clock. No genuine application clock or scheduling restriction is changed.

## Automatic windows

One server-time reference, in the application time zone (`Asia/Manila` in this installation), determines:

- Pretest opening: approximately ten minutes ahead, rounded down to minute precision.
- Pretest duration: `max(15, time_limit + 5)` minutes.
- Gap between pretest closing and posttest opening: ten minutes.
- Posttest duration: the same duration as the pretest.

For example, at server time 10:00 with a 60-minute limit: pretest 10:10–11:15; posttest 11:25–12:30. These are **virtual simulation timestamps**, not claimed genuine activity times.

Automatic dates are recalculated when the new run is created, so an old preview cannot accidentally create expired windows. The examination, topics, participant counts and other approved settings are retained. The created run page shows its actual stored schedule. Export metadata records its mode, time zone, windows and isolated replay clock. Existing runs are never rescheduled.

## Optional manual schedule

Choose **Manual Schedule** to expose editable dates. Times without an explicit UTC offset use the displayed application time zone. Pretest opening must be future; each closing time must follow its opening by more than five minutes; posttest opening must follow pretest closing. Exactly five minutes remains invalid, preserving the existing isolated-service rule.

Validation now identifies each affected field, including missing/unparseable dates, past pretest opening, reversed closing/opening times, windows too short and posttest overlap. Manual dates are validated again before creation and are never silently rebased. Older confirmed previews without a schedule mode retain their original manual-date interpretation.

If a manual preview expires before confirmation, the preview is retained and no run/database is created. Correct the dates and preview again. Automatic mode avoids this maintenance.

## Preserved form content

After validation errors, the latest submitted payload takes precedence over any older preview. It restores:

- Parsed uploaded questions, choices, correct keys and points.
- Individual topic mappings and bulk ranges.
- Selected experiment and both groups.
- Input method, schedule mode and uploaded filename/summary.

The browser cannot refill a file-picker selection for security reasons; the parsed examination is restored, so re-upload is not required for a date correction. A new preview submission invalidates the older confirmation token, preventing accidental creation of the older examination when the new submission fails.

The warning banner uses HTML `&mdash;`, rendering **SIMULATION — NOT RESEARCH DATA** without depending on shell/source encoding.

## Verification

Regression coverage includes automatic defaults and server-relative timing, automatic refresh of a two-day-old preview, exact manual date preservation, malformed/missing/impossible dates, field-specific chronology errors, rejected five-minute windows, stale manual confirmation without run creation, latest-upload/mapping/group restoration, and immediate isolated execution while its recorded assessment opening is still future.

The real child-process test verifies pretest-before-posttest ordering, engagement after pretest, ordered session opening/closing and recorded before/after-posttest classifications. JavaScript tests verify that a failed submission overrides an older preview without changing question content. Genuine records are not used for these disposable test runs.

Full results are recorded in private local logs:

- `storage/app/simulation/schedule-repair-final-laravel.log`
- `storage/app/simulation/schedule-repair-js.log`
- Build output: `storage/app/simulation/schedule-repair-build/`
- Preservation inventory: `storage/app/simulation/schedule-repair-preservation-before.json`

Final verification: **254 Laravel tests passed (4,099 assertions)**, **22 JavaScript tests passed**, and the frontend build passed (55 modules, private build output). SHA-256 checks confirmed **758 pre-existing protected files unchanged**, including historical simulation databases/reports and frozen research/model artifacts.

No new genuine database migration, cache clearing, deployment, ML training or model change is required. Manual visual inspection of the schedule selector and recovered form remains useful; automated route/worker/JavaScript checks are not browser screenshots.
