# Manusight timeline monitoring: status and to-do

Branch `feature/timeline-monitoring-alerts`. Status checked against the code and a real test run
(347 passed, 0 failed, including the 13 `DelayDetectionTest` tests).
Legend: [x] done and covered by tests, [ ] still to do.

## Phase 0: Baseline and decisions
- [x] Test baseline recorded (318 passed / 25 failed before; 343 after fixing stale tests; 347 with the export test)
- [x] Decisions written: `docs/monitoring-decisions.md`
- [x] `RecipientResolver` used for every alert recipient

## Phase 1: Config and enums
- [x] `config/timeline.php` with `.env` overrides, notify guard, per-run cap, monitor frequency
- [x] `StageStatus`, `AlertPriority`, `AlertState`, `AlertType`, `AuditEvent`
- [x] `ScheduleAlert::TYPE_*` delegate to `AlertType`

## Phase 2: Additive migrations
- [x] `stage_schedules`: status, status_changed_at, original scheduled end date/duration
- [x] `schedule_alerts`: priority, escalation level, dedupe key, action url, meta, resolution fields
- [x] `schedule_alert_recipients` (state per recipient)
- [x] `schedule_change_requests`: type, extension days, previous/new end date
- [x] `workflow_audit_logs` (exact spec columns), dual-written from `TimelineScheduler`, old rows backfilled
- [x] `manuscripts.agreement_confirmed_at`, set in `storeAgreement`

## Phase 3: Monitoring engine
- [x] `StageStatusEvaluator` (precedence, per-stage progress checks, dependency blocking)
- [x] `DelayDetector` runs through the evaluator
- [x] Deadline checks (approaching, urgent, due today, overdue) from config
- [x] ML-risk detection (longer = TIMELINE RISK, shorter = UPDATED ML ESTIMATE), evaluated immediately by the observer
- [x] Reviewer-invitation check and `EditorController@remindReviewer` with cooldown
- [x] `timeline:monitor` scheduled hourly; event hooks call the monitor

## Phase 4: Alert engine
- [x] `AlertService`, `AlertEngine`, `EscalationPolicy` (Day 0 / 1 / 3 / 5, notify only when the level rises)
- [x] Priority-aware notification channels (INFO in-app only)
- [x] `AlertController` read / acknowledge / resolve; resolve refused with 422 while the condition remains
- [x] Notification list tabs and priority badges; opening a notification marks the alert read
- [x] `manuscripts:check-deadlines` retired from the schedule (one revision reminder per level)
- [x] Rollout guards: `TIMELINE_NOTIFY`, `max_notifications_per_run`, `timeline:adopt-backlog`

## Phase 5: Scheduling-layer completions
- [x] `ExtensionService` (original deadline preserved, approver and reason recorded, cascade, locked-stage handling)
- [x] Author (Revision) and reviewer (Peer Review) extension request paths
- [x] `TimelinePolicy` replaces the inline EIC check
- [x] `schedule_conflict` alert to the EIC when an automatic relayout hits a locked stage

## Phase 6: Audit events
- [x] All 18 event types have an emitter (enforced by `test_every_spec_event_has_an_emitter_in_the_app`)

## Phase 7: UI
- [x] `NeedsAttentionQuery` / `NeedsAttentionController`, scoped per role
- [x] `<x-needs-attention>` on all six dashboards
- [x] `EicDashboardController::index` scoped to the EIC's journals
- [x] Status badge, "N days overdue", countdown, blocked reason, View details
- [x] ML update card with TIMELINE RISK variant (Apply / Keep / Adjust); authors never see internal reasons

## Phase 8: ML training integrity
- [x] Export target is `ml_predictions.actual_days`, never the schedule (`MlExportTargetIntegrityTest`, 4 tests; verified to fail when the exporter is broken on purpose)
- [x] RF-4 / RF-5 export filter by start column (`MlExportStartedAtFilterTest`)
- [x] Stage-completion hooks write actual duration and the STAGE_COMPLETED audit
- [ ] ML repo: run `python -m pytest -q` and confirm `config/feature_manifests.py` lists no schedule / manual-duration field
- [ ] `timeline:backfill --dry-run` on a copy of production data before the real run

## Phase 9: Tests
- [x] Evaluator precedence, reviewer no-response, blocked by agreement, ML risk apply/keep, extensions, escalation ladder,
      alert lifecycle, per-role needs-attention scoping, audit emitters, end-to-end
- [x] Stale tests fixed (UserFactory fields, fake response key, ML service URL, soft-delete assertion, renamed test title)
- [ ] Optional: add a test that `manual_adjusted_duration` never appears in any `/internal/ml-export/*` model (all 9 slugs)

## Phase 10: Demo data, docs, deploy
- [x] `TimelineMonitoringDemoSeeder` (one manuscript per scenario, no emails)
- [x] README section "Timeline monitoring and alerts"
- [x] `deploy/cron.txt` (scheduler entry)
- [ ] Cron entry installed and mail configured on the production server (see Open in `docs/monitoring-decisions.md`)

## Before the pull request (housekeeping)
- [ ] Push the two unpushed commits (Phase 7 and 7b): `git push origin feature/timeline-monitoring-alerts`
- [ ] Unzip this bundle over the repo root and run `php artisan test` (expect 347 passed)
- [ ] Stop tracking files that should not be in the repo:
      `c1b_test.php`, `pre_cleanup_backup.sql`, `package-lock.backup.json`, `_ide_helper.php`, `_ide_helper_models.php`
- [ ] `pre_cleanup_backup.sql` is a MySQL dump with `users` rows and bcrypt password hashes and is already on `origin/main`.
      If any of those accounts are real, change those passwords and consider purging it from history.
- [ ] `.env` is correctly git-ignored (not tracked); rotate `ML_EXPORT_TOKEN` / `ML_ADMIN_TOKEN` if the project zip was shared
- [ ] Open one PR from `feature/timeline-monitoring-alerts` into `develop` (44+ commits; include test counts in the description)

## Commands
```powershell
# apply this bundle (from the repo root; the bundle folder is next to the repo)
Copy-Item -Recurse -Force ..\manusight-timeline-update\* .
php artisan test 2>&1 | Tee-Object -FilePath final-tests.txt

# housekeeping
git rm --cached --ignore-unmatch c1b_test.php pre_cleanup_backup.sql package-lock.backup.json _ide_helper.php _ide_helper_models.php
Add-Content .gitignore "`n/c1b_test.php`n/pre_cleanup_backup.sql`n/package-lock.backup.json`n/_ide_helper.php`n/_ide_helper_models.php"

# commit and push
git add -A
git commit -m "test: fix stale tests, export target integrity; docs: monitoring decisions and todo; deploy: cron"
git push origin feature/timeline-monitoring-alerts
```
