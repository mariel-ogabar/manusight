# Timeline monitoring: decisions

Branch: `feature/timeline-monitoring-alerts` (Phases 1-7b). Keep this file in sync with the code.

## Test baseline
| When | Result |
|---|---|
| Before any change (developer machine) | 318 passed, 25 failed (all 25 were stale Breeze/ML tests; none in monitoring) |
| After stale-test fixes | 343 passed, 0 failed |
| After `MlExportTargetIntegrityTest` | 347 passed, 0 failed |
| `DelayDetectionTest` | 13 passed throughout |

## Roles and escalation
- "Admin" in the spec = `publication_director`. No separate admin role exists.
- Escalation ladder (`timeline.escalation` = 0,1,3,5 days): responsible user, reminder, editor/EIC, EIC + publication_director.
- Recipients are resolved only through `RecipientResolver`.

## Who can change the schedule
- Adjust, lock, unlock, apply/keep ML update: the journal's own EIC only (`TimelinePolicy::adjustTimeline`).
- Schedule-change requests: assigned editor, TWG coordinator, publication director. TWG members cannot request (coordinator only).
- Publication director scope is unchanged: any publication director can request on any journal.
- Extension requests: authors (Revision stage) and reviewers (Peer Review stage) ask the EIC.
- Requests on locked stages are allowed; the EIC must unlock before approving.

## Alerts
- Alert state is stored per recipient (unread / read / acknowledged / resolved).
- Resolve is refused (HTTP 422) while the condition still exists. Auto-resolve is system-only.
- Monitor runs hourly (`TIMELINE_MONITOR_FREQUENCY=daily` to relax). It never changes a date.
- Notifications are sent inline, not queued. INFO = in-app only; WARNING and above also email.
- Cap per monitor run: `TIMELINE_MAX_NOTIFICATIONS_PER_RUN` (default 50); the rest go out on the next run.
- `manuscripts:check-deadlines` is no longer scheduled (it re-notified authors daily); the monitor sends one reminder per level.

## Visibility
- Authors see Scheduled and Actual dates and the stage status. They never see the ML estimate or internal reasons.

## ML training integrity
- Training target = `ml_predictions.actual_days`. Scheduled and manual durations are never the target and never exported
  (`MlExportTargetIntegrityTest`).
- RF-4 / RF-5: only rows whose manuscript has `production_started_at` / `publication_started_at` are exported (`MlExportStartedAtFilterTest`).
- No RF-4/RF-5 training cutoff date; old rows are filtered at export time by those start columns.
- The ML architecture (early + recalculation models in the FastAPI repo) is unchanged. Laravel owns scheduling, locking, audit, notifications and actual durations.

## Rollout order (first deploy)
1. `TIMELINE_NOTIFY=false`
2. `php artisan migrate --force`
3. `php artisan timeline:backfill --dry-run`, then `php artisan timeline:backfill`
4. `php artisan timeline:adopt-backlog` (records current conditions as alerts, notifies nobody)
5. `TIMELINE_NOTIFY=true`, then `php artisan config:clear`

## Open
- [ ] Cron entry (`deploy/cron.txt`) confirmed on the production server. Owner / date: ____
- [ ] Mail configured on the production server (`MAIL_MAILER`). Owner / date: ____
- [ ] `ShouldQueue` on `ManuscriptNotification`: currently off by choice. Revisit if SMTP is slow.
