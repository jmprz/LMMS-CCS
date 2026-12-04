# Docker Phase 2: local simulation and statistical preparation

Implemented and verified on 19 November 2026. **SIMULATION — NOT RESEARCH DATA.** No actual student experiment, statistical significance test, ML training, prediction or deployment was performed.

## Retained and new environments

The original `docker-verified-20261119` run is unchanged in `storage/app/simulation/lmms_ccs_simulation_docker_validation_20261119.sqlite`. Its registry and 18 owned table projections were compared with pre-change hashes.

The new run is `docker-phase2-20261119`, in a **different** database: `storage/app/simulation/lmms_ccs_simulation_docker_phase2_20261119.sqlite`. It contains only dedicated simulation accounts and records. Neither `.env` nor genuine database configuration/data was changed. The launcher sets process-local configuration only.

Completed exports are in `storage/app/simulation-reports/docker-phase2-20261119-statistics-v1/`. The earlier verification export in `.../docker-phase2-20261119/` was retained, not overwritten. The final package adds chronology, session coverage and source-code provenance fields. Both packages clearly identify their simulation origin.

## Commands (project-root PowerShell)

```powershell
# Pure TXT structural validation, no database required
powershell -NoProfile -ExecutionPolicy Bypass -File tools/simulation/docker-phase2.ps1 -Action validate -DryRun

# For a NEW empty dedicated Phase 2 database only
powershell -NoProfile -ExecutionPolicy Bypass -File tools/simulation/docker-phase2.ps1 -Action init

# Existing completed run cannot be repeated. Choose a NEW run identifier for another run.
powershell -NoProfile -ExecutionPolicy Bypass -File tools/simulation/docker-phase2.ps1 -Action setup -Run docker-phase2-next -DryRun
powershell -NoProfile -ExecutionPolicy Bypass -File tools/simulation/docker-phase2.ps1 -Action setup -Run docker-phase2-next
powershell -NoProfile -ExecutionPolicy Bypass -File tools/simulation/docker-phase2.ps1 -Action run -Run docker-phase2-next -DryRun
powershell -NoProfile -ExecutionPolicy Bypass -File tools/simulation/docker-phase2.ps1 -Action run -Run docker-phase2-next
powershell -NoProfile -ExecutionPolicy Bypass -File tools/simulation/docker-phase2.ps1 -Action results -Run docker-phase2-next -Export

# Inspect the ALREADY VERIFIED run through the website
powershell -NoProfile -ExecutionPolicy Bypass -File tools/simulation/docker-phase2.ps1 -Action serve -Run docker-phase2-20261119

# Always review cleanup first. Do NOT use the retained Phase 1 run identifier.
powershell -NoProfile -ExecutionPolicy Bypass -File tools/simulation/docker-phase2.ps1 -Action cleanup -Run docker-phase2-next -DryRun
powershell -NoProfile -ExecutionPolicy Bypass -File tools/simulation/docker-phase2.ps1 -Action cleanup -Run docker-phase2-next
```

The completed new run is retained for inspection; only its cleanup **dry-run** was executed. Destructive cleanup was tested in disposable in-memory databases. Reports survive run cleanup. Existing output directories and duplicate run IDs fail instead of overwriting records.

For configuration changes, edit a **copy** of `example.json` and pass it to `php artisan research:docker-simulation setup --config=<copy> --run=<new-id>` in the same guarded environment as the launcher. Do not run that command in your usual shell without the launcher’s environment isolation. The launcher intentionally uses the checked-in example. Supports `students_per_group` (2–100), integer `seed`, explicit profiles, resources, windows and points via the underlying command. Default profiles repeat deterministically when the requested population exceeds ten per group. No randomized group superiority is manufactured.

## Browser access

- Launch as above; open `http://127.0.0.1:8877/login`. No public binding, tunnel or MySQL exposure.
- Login field is **school ID**, not email.
- Admin: `SIM-docker-phase2-20261119-admin`.
- Professor: `SIM-docker-phase2-20261119-professor`.
- Experimental students: `SIM-docker-phase2-20261119-experimental-0` through `-9`.
- Control students: `SIM-docker-phase2-20261119-control-0` through `-9`.
- The dedicated random password is stored only in ignored local `storage/app/simulation/phase2-browser-credentials.json`. Open it locally; never publish it, commit it or reuse a real credential. The launcher reads it without printing it. Deleting/replacing it will not reset existing accounts.
- Admin: existing Research Experiment → select the simulation → Results. Direct shared analytics: `/experiment-statistics/1`. Professor login redirects there. Existing professor classroom has an Experiment Results link. Ownership authorization remains enforced.
- Students: `/student/learning-roadmap`. Student `experimental-0` and `-1` show different weak-topic resources despite equal overall scores. `experimental-8` has an identified weak topic with no approved matching resource. Control students cannot access experimental interventions or statistical exports.
- The banner is fixed at the bottom so existing fixed-layout pages cannot cover it.
- Browser mode is **inspection-only**, except authentication and existing roadmap display recording. Use the guarded CLI for simulated submissions/engagement. It rejects other mutations, ML/outcome paths, public requests, cached/ambiguous/non-SQLite targets and missing environment markers.
- Use Ctrl+C in the server terminal when finished. Normal Laravel authorization still applies; isolation does not grant new permissions.

The local server and authenticated HTTP workflow were tested. Browser automation was unavailable (no connected browser; in-app browser creation rejected), so visual inspection of charts, mobile layouts and keyboard interaction remains manual. Chart rendering/data transforms have automated JavaScript coverage. Chart.js reuses the project’s existing CDN convention; the tables and exports remain usable without the CDN.

## Before any genuine deployment

The new additive migration is `2026_11_19_000001_add_optional_question_personalization.php`. It was applied only to disposable tests and the newly created simulation SQLite database. It was **not applied to genuine databases**. Review/backup/stage it through your normal authorized deployment process before using the new forms on a real database. The guarded `upgrade` action exists only for explicitly selected, marked simulation databases; it runs only this migration and supports `--dry-run`.

Actual student use requires approved protocol/assessment forms, verified real consent, real class mappings, reviewed resources, schedules, exemption handling and a statistician-approved analysis plan. Do not move simulation records into genuine research databases or exports.
