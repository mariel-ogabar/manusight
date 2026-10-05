<?php

namespace App\Services\Alerts;

use App\Enums\AlertPriority;
use App\Enums\AlertState;
use App\Enums\AlertType;
use App\Enums\AuditEvent;
use App\Models\Manuscript;
use App\Models\ScheduleAlert;
use App\Models\ScheduleAlertRecipient;
use App\Models\User;
use App\Notifications\ManuscriptNotification;
use App\Services\AuditLogger;
use Throwable;

/**
 * Creates, escalates and closes alerts. Alerts never change a date.
 *
 * One OPEN alert exists per (manuscript, stage, type); its dedupe_key is
 * "manuscript:stage:type:level" and moves up when the alert escalates.
 * Lifecycle (unread/read/acknowledged/resolved) lives on the recipient rows.
 */
class AlertService
{
    /** Notifications sent in the current capped run; null = no cap (event hooks). */
    private ?int $budget = null;

    public function __construct(
        private RecipientResolver $recipients,
        private EscalationPolicy $policy,
        private AuditLogger $audit,
    ) {
    }

    // ---- run budget (rollout guard) -------------------------------------

    public function beginRun(): void
    {
        $this->budget = max(0, (int) config('timeline.max_notifications_per_run', 50));
    }

    public function endRun(): void
    {
        $this->budget = null;
    }

    // ---- raise / escalate / resolve --------------------------------------

    /**
     * @param array{role?:string, meta?:array, priority?:AlertPriority, level?:int, silent?:bool} $opts
     */
    public function raise(Manuscript $manuscript, string $stage, AlertType $type, string $message, array $opts = []): ?ScheduleAlert
    {
        $level = (int) ($opts['level'] ?? 0);
        $meta  = $opts['meta'] ?? [];
        $key   = self::key($manuscript->id, $stage, $type, $level);

        // Same condition already open (any level): never a second alert.
        if (ScheduleAlert::where('manuscript_id', $manuscript->id)->where('stage', $stage)
            ->where('type', $type->value)->unresolved()->exists()
            || ScheduleAlert::where('dedupe_key', $key)->exists()) {
            return null;
        }

        $priority = $opts['priority'] ?? $type->defaultPriority();

        $alert = ScheduleAlert::create([
            'manuscript_id'    => $manuscript->id,
            'stage'            => $stage,
            'type'             => $type->value,
            'message'          => $message,
            'priority'         => $priority->value,
            'escalation_level' => $level,
            'dedupe_key'       => $key,
            'meta'             => $meta ?: null,
        ]);

        $this->attachRecipients($alert, $manuscript, $type, $opts['role'] ?? 'eic', $level, $meta);

        $this->audit->record($manuscript, $stage, AuditEvent::ALERT_CREATED, null, [
            'alert_id' => $alert->id, 'type' => $type->value, 'priority' => $priority->value, 'level' => $level,
        ], null, $message);

        if ($event = $this->eventFor($type)) {
            $this->audit->record($manuscript, $stage, $event, null, ['alert_id' => $alert->id], null, $message);
        }

        $this->deliverAll($alert, $manuscript, $level, ! empty($opts['silent']));

        return $alert;
    }

    /** Move an open alert up the ladder. Notifies only because the level rose. */
    public function escalate(ScheduleAlert $alert, Manuscript $manuscript, int $newLevel, string $message, AlertPriority $priority, string $role, bool $silent = false): void
    {
        if ($newLevel <= $alert->escalation_level) {
            return;
        }

        $type     = AlertType::from($alert->type);
        $previous = $alert->escalation_level;
        $priority = $priority->atLeast(AlertPriority::from($alert->priority)) ? $priority : AlertPriority::from($alert->priority);

        $alert->update([
            'escalation_level'  => $newLevel,
            'last_escalated_at' => now(),
            'priority'          => $priority->value,
            'message'           => $message,
            'dedupe_key'        => self::key($manuscript->id, $alert->stage, $type, $newLevel),
        ]);

        $this->attachRecipients($alert, $manuscript, $type, $role, $newLevel, $alert->meta ?? []);

        if ($newLevel >= 2) {
            $this->audit->record($manuscript, $alert->stage, AuditEvent::STAGE_ESCALATED,
                ['level' => $previous], ['level' => $newLevel, 'alert_id' => $alert->id], null, $message);
        }

        // Everyone on the alert hears about the new level once.
        $alert->recipients()->whereNull('resolved_at')->update(['notified_at' => null]);
        $this->deliverAll($alert, $manuscript, $newLevel, $silent);
    }

    /** The condition cleared (or the stage finished): close the alert for everyone. */
    public function resolveAuto(ScheduleAlert $alert): void
    {
        if ($alert->resolved_at) {
            return;
        }

        $this->closeRecipients($alert);
        $alert->markResolved('auto');

        $this->audit->record($alert->manuscript_id, $alert->stage, AuditEvent::ALERT_RESOLVED,
            null, ['alert_id' => $alert->id, 'resolution' => 'auto']);
    }

    // ---- per-recipient lifecycle -----------------------------------------

    public function markRead(ScheduleAlertRecipient $row): void
    {
        $this->advance($row, AlertState::READ, ['read_at' => now()]);
    }

    public function acknowledge(ScheduleAlertRecipient $row, User $by): void
    {
        $before = $row->state;
        $this->advance($row, AlertState::ACKNOWLEDGED, ['read_at' => $row->read_at ?? now(), 'acknowledged_at' => now()]);

        if ($row->state !== $before) {
            $alert = $row->alert;
            $this->audit->record($alert->manuscript_id, $alert->stage, AuditEvent::ALERT_ACKNOWLEDGED,
                null, ['alert_id' => $alert->id, 'user_id' => $by->id], $by);
        }
    }

    /**
     * Manual resolve by the recipient. Refused while the condition still
     * exists; the monitor closes the alert itself once it clears.
     *
     * @throws AlertStillActive
     */
    public function resolveForRecipient(ScheduleAlertRecipient $row, User $by, AlertEngine $engine): void
    {
        $alert = $row->alert;

        if ($alert->resolved_at === null && $engine->conditionStillActive($alert)) {
            throw new AlertStillActive('This alert cannot be resolved while the condition still exists.');
        }

        $this->advance($row, AlertState::RESOLVED, [
            'read_at'         => $row->read_at ?? now(),
            'acknowledged_at' => $row->acknowledged_at ?? now(),
            'resolved_at'     => now(),
        ]);

        $this->audit->record($alert->manuscript_id, $alert->stage, AuditEvent::ALERT_RESOLVED,
            null, ['alert_id' => $alert->id, 'user_id' => $by->id, 'resolution' => 'manual'], $by);

        if (! $alert->recipients()->whereNull('resolved_at')->exists() && $alert->resolved_at === null) {
            $alert->markResolved('manual', $by->id);
        }
    }

    // ---- rollout ----------------------------------------------------------

    /** Send what the cap or TIMELINE_NOTIFY held back, oldest first. Returns how many went out. */
    public function flushPending(): int
    {
        if (! config('timeline.notify', true)) {
            return 0;
        }

        $sent = 0;
        ScheduleAlertRecipient::whereNull('notified_at')->whereNull('resolved_at')
            ->whereHas('alert', fn ($q) => $q->whereNull('resolved_at'))
            ->with(['alert.manuscript', 'user'])->orderBy('id')->get()
            ->each(function (ScheduleAlertRecipient $row) use (&$sent) {
                if ($this->deliver($row, $row->alert->manuscript, $row->alert->escalation_level)) {
                    $sent++;
                }
            });

        return $sent;
    }

    /** Mark every unsent recipient row as handled without sending anything. */
    public function adoptPending(): int
    {
        return ScheduleAlertRecipient::whereNull('notified_at')->update(['notified_at' => now()]);
    }

    // ---- internals --------------------------------------------------------

    public static function key(int $manuscriptId, string $stage, AlertType $type, int $level): string
    {
        return "{$manuscriptId}:{$stage}:{$type->value}:{$level}";
    }

    private function attachRecipients(ScheduleAlert $alert, Manuscript $m, AlertType $type, string $role, int $level, array $meta): void
    {
        foreach ($this->recipients->forAlert($m, $type, $role, $level, $meta) as $r) {
            ScheduleAlertRecipient::firstOrCreate(
                ['alert_id' => $alert->id, 'user_id' => $r['user']->id],
                ['role' => $r['role'], 'state' => AlertState::UNREAD->value],
            );
        }
    }

    private function deliverAll(ScheduleAlert $alert, Manuscript $m, int $level, bool $silent): void
    {
        foreach ($alert->recipients()->whereNull('notified_at')->whereNull('resolved_at')->with('user')->get() as $row) {
            if ($silent) {
                $row->update(['notified_at' => now()]);
                continue;
            }
            $this->deliver($row, $m, $level);
        }
    }

    /** Sends one notification unless notifications are off or the run budget is used up. */
    private function deliver(ScheduleAlertRecipient $row, Manuscript $m, int $level): bool
    {
        if (! config('timeline.notify', true) || ($this->budget !== null && $this->budget <= 0) || ! $row->user) {
            return false;
        }

        $alert    = $row->alert;
        $priority = AlertPriority::from($alert->priority);
        $prefix   = $level >= 1 ? $this->policy->label($level) . ': ' : '';

        try {
            $row->user->notify(new ManuscriptNotification(
                "{$prefix}Manuscript {$m->reference_no}: {$alert->message}",
                $this->urlFor($m, $alert->stage, $row->role),
                'View Manuscript',
                $priority,
                $alert->id,
                $priority->color(),
            ));
        } catch (Throwable $e) {
            report($e); // a mail failure must not stop the monitor
            return false;
        }

        $row->update(['notified_at' => now()]);
        if ($this->budget !== null) {
            $this->budget--;
        }

        return true;
    }

    private function urlFor(Manuscript $m, string $stage, ?string $role): string
    {
        return match ($role) {
            'author'          => route('author.manuscripts.stage', [$m, $stage]),
            'editor'          => route('editor.manuscripts.stage', [$m, 'reviewer-assignment']),
            'reviewer'        => route('reviewer.manuscripts.show', $m),
            'twg_coordinator' => route('twg.manuscripts.stage', [$m, $stage]),
            'publication_director' => route('dashboard'),
            default           => route('eic.manuscripts.stage', [$m, $stage]),
        };
    }

    private function advance(ScheduleAlertRecipient $row, AlertState $to, array $stamps): void
    {
        if (! $row->state->canTransitionTo($to)) {
            return; // states only move forward
        }

        $row->update($stamps + ['state' => $to->value]);
    }

    private function closeRecipients(ScheduleAlert $alert): void
    {
        $alert->recipients()->whereNull('resolved_at')->update([
            'state'       => AlertState::RESOLVED->value,
            'resolved_at' => now(),
        ]);
    }

    private function eventFor(AlertType $type): ?AuditEvent
    {
        return match ($type) {
            AlertType::APPROACHING_DEADLINE, AlertType::DEADLINE_URGENT => AuditEvent::DEADLINE_APPROACHING,
            AlertType::OVERDUE => AuditEvent::STAGE_OVERDUE,
            default            => null,
        };
    }
}
