<?php

/*
|--------------------------------------------------------------------------
| Timeline monitoring configuration
|--------------------------------------------------------------------------
| Single source of truth for every threshold used by the stage-status
| evaluator, the alert engine and the escalation policy. Every value can be
| overridden from .env; nothing here changes a schedule date by itself.
*/

return [

    // Deadline proximity (days before scheduled_end_date).
    'approaching_days' => (int) env('TIMELINE_APPROACHING_DAYS', 3),
    'urgent_days'      => (int) env('TIMELINE_URGENT_DAYS', 1),

    // At risk: fraction of the scheduled duration that remains (moved here
    // from DelayDetector::AT_RISK_FRACTION, same default).
    'at_risk_fraction' => (float) env('TIMELINE_AT_RISK_FRACTION', 0.2),

    // At risk by progress: elapsed share of the schedule minus completed
    // share of the work (e.g. reviews submitted) above this gap => at risk.
    'at_risk_progress_gap' => (float) env('TIMELINE_AT_RISK_PROGRESS_GAP', 0.25),

    // Running long: days since actual start > ML estimate x factor.
    'running_long_factor' => (float) env('TIMELINE_RUNNING_LONG_FACTOR', 1.25),

    // Late start: days the previous stage may be finished before the next
    // stage counts as "not started".
    'late_start_grace_days' => (int) env('TIMELINE_LATE_START_GRACE_DAYS', 2),

    // Escalation ladder, in days overdue (or unanswered). Index = level:
    //   0 responsible user, 1 reminder, 2 editor/EIC, 3 EIC + publication director.
    'escalation' => array_map(
        'intval',
        array_filter(
            explode(',', (string) env('TIMELINE_ESCALATION_DAYS', '0,1,3,5')),
            fn ($v) => trim($v) !== ''
        )
    ),

    // Days an invited reviewer may stay silent past response_due_date
    // before the editor is asked to act.
    'reviewer_response_grace_days' => (int) env('TIMELINE_REVIEWER_RESPONSE_GRACE_DAYS', 0),

    // Minimum hours between two manual/automatic reminders to the same person.
    'reminder_cooldown_hours' => (int) env('TIMELINE_REMINDER_COOLDOWN_HOURS', 24),

    // Notification channels per alert priority (keys match AlertPriority values).
    'channels' => [
        'info'     => ['database'],
        'warning'  => ['database', 'mail'],
        'urgent'   => ['database', 'mail'],
        'critical' => ['database', 'mail'],
    ],

    // Rollout guard. TIMELINE_NOTIFY=false still records alerts but sends nothing
    // (use it for the first deploy, then run `php artisan timeline:adopt-backlog`).
    'notify' => (bool) env('TIMELINE_NOTIFY', true),

    // Most notifications one monitor run may send. The rest stay unsent and go
    // out on the next run, oldest first, so a first run on old data cannot flood.
    'max_notifications_per_run' => (int) env('TIMELINE_MAX_NOTIFICATIONS_PER_RUN', 50),

    // How stage dates are produced.
    //   manual (default)  the EIC picks each stage's start and end date on a calendar.
    //                     Nothing is laid out automatically and nothing cascades; the ML
    //                     estimate is only a suggestion. A stage with no dates is "Not scheduled".
    //   auto              legacy behaviour: all stages are laid out back to back from the
    //                     submission date and later stages shift when an earlier one changes.
    'scheduling_mode' => env('TIMELINE_SCHEDULING_MODE', 'manual'),

    // Monitor schedule: 'hourly' (default) or 'daily'. Used by the Phase 3 command.
    'monitor_frequency' => env('TIMELINE_MONITOR_FREQUENCY', 'hourly'),
];
