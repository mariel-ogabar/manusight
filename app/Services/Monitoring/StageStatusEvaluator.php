<?php

namespace App\Services\Monitoring;

use App\Enums\AlertType;
use App\Enums\StageStatus;
use App\Models\Manuscript;
use App\Models\StageSchedule;
use App\Services\TimelineScheduler;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Computes the status of every scheduled stage of a manuscript. It reads
 * (schedule rows, EIC feedback, reviewer pivot, manuscript columns, config)
 * and returns StageEvaluation objects; it never writes anything.
 *
 * Precedence (see StageStatus): COMPLETED > BLOCKED > OVERDUE >
 * AWAITING_ACTION > AT_RISK > APPROACHING_DEADLINE > ON_TRACK.
 * A blocked stage is never reported as overdue / at risk / late to start.
 */
class StageStatusEvaluator
{
    /** Production sub-steps that are waiting on someone: [substage => responsible role]. */
    private const COPYEDITING_WAITING = [
        'awaiting_copyeditor' => 'twg_coordinator',
        'pending_author'      => 'author',
        'author_responded'    => 'twg_coordinator',
        'returned_to_twg'     => 'twg_coordinator',
        'approved'            => 'twg_coordinator',
    ];
    private const TYPESETTING_WAITING = [
        'awaiting_typesetter' => 'twg_coordinator',
        'returned_to_twg'     => 'twg_coordinator',
        'approved'            => 'twg_coordinator',
    ];
    private const FINAL_PROOF_WAITING = [
        'pending_author_review' => 'author',
        'needs_correction'      => 'twg_coordinator',
    ];

    /** @return array<string, StageEvaluation> keyed by stage, in workflow order */
    public function evaluateAll(Manuscript $manuscript, ?CarbonInterface $now = null): array
    {
        // An EIC reject ends the workflow; nothing is "late" after it.
        if ($this->isRejected($manuscript)) {
            return [];
        }

        $today   = CarbonImmutable::instance($now ?? now())->startOfDay();
        $rows    = $manuscript->stageSchedules->sortBy('position')->values();
        $current = $this->currentStage($manuscript);
        $ctx     = $this->context($manuscript);
        $out     = [];
        $prevEnd = null; // actual end of the last completed stage while nothing unfinished precedes

        foreach ($rows as $row) {
            if ($row->is_skipped) {
                continue;
            }

            if ($row->isCompleted()) {
                $prevEnd = CarbonImmutable::instance($row->actual_end_date)->startOfDay();
                $out[$row->stage] = new StageEvaluation($row->stage, StageStatus::COMPLETED);
                continue;
            }

            $out[$row->stage] = $this->evaluateRow($row, $manuscript, $rows, $current, $ctx, $today, $prevEnd);
            $prevEnd = null; // later stages cannot start before this unfinished one ends
        }

        return $out;
    }

    public function evaluate(Manuscript $manuscript, string $stage, ?CarbonInterface $now = null): ?StageEvaluation
    {
        return $this->evaluateAll($manuscript, $now)[$stage] ?? null;
    }

    // ------------------------------------------------------------------

    private function evaluateRow(
        StageSchedule $row,
        Manuscript $m,
        Collection $rows,
        string $current,
        array $ctx,
        CarbonImmutable $today,
        ?CarbonImmutable $prevEnd,
    ): StageEvaluation {
        $stage   = $row->stage;
        $label   = ucwords(str_replace('_', ' ', $stage));
        $started = $row->actual_start_date !== null;
        $active  = $started || $stage === $current;
        $end     = $row->scheduled_end_date ? CarbonImmutable::instance($row->scheduled_end_date)->startOfDay() : null;

        $mlRisk = $this->mlRisk($row);

        // ---- BLOCKED: a dependency is not met. Never overdue / late. ----
        if ($blocked = $this->blockedReason($row, $m, $rows, $current, $ctx, $started)) {
            return new StageEvaluation(
                $stage, StageStatus::BLOCKED, $blocked['role'], [$blocked['reason']],
                [['type' => $blocked['alert'], 'message' => "{$label} is blocked: {$blocked['reason']}", 'role' => $blocked['role']]],
                $blocked['reason'], $end, null, null, null, false, false, $mlRisk,
            );
        }

        $findings   = [];
        $reasons    = [];
        $candidates = [];
        $role       = null;

        // Revision runs to the author's deadline from the EIC feedback, when there is one.
        $due = $end;
        if ($stage === 'revision' && $ctx['revisionDeadline']) {
            $due = $ctx['revisionDeadline'];
        }

        $daysOverdue = null;
        $daysLeft    = null;
        $dueToday    = false;
        $urgent      = false;
        $dayLabel    = null;

        if ($active && $due) {
            $approaching = (int) config('timeline.approaching_days', 3);
            $urgentDays  = (int) config('timeline.urgent_days', 1);
            $frac        = (float) config('timeline.at_risk_fraction', 0.2);

            if ($today->gt($due)) {
                $daysOverdue = (int) $due->diffInDays($today);
                $candidates[] = StageStatus::OVERDUE;
                $msg = "{$label} is {$daysOverdue} " . ($daysOverdue === 1 ? 'day' : 'days') . " overdue (it was scheduled to end {$due->format('M j')}).";
                $reasons[]  = $msg;
                $findings[] = ['type' => AlertType::OVERDUE, 'message' => $msg, 'role' => $this->roleFor($stage, $m, $ctx)];
            } else {
                $daysLeft = (int) $today->diffInDays($due);
                $dueToday = $daysLeft === 0;
                $urgent   = $daysLeft <= $urgentDays;

                // Legacy "at risk": less than 20% of the scheduled duration remains.
                if ($row->scheduled_duration && $daysLeft < $frac * $row->scheduled_duration) {
                    $candidates[] = StageStatus::AT_RISK;
                    $msg = "{$label} is at risk: {$daysLeft} " . ($daysLeft === 1 ? 'day' : 'days') . " left of its {$row->scheduled_duration}-day schedule.";
                    $reasons[]  = $msg;
                    $findings[] = ['type' => AlertType::AT_RISK, 'message' => $msg, 'role' => $this->roleFor($stage, $m, $ctx)];
                }

                if ($daysLeft <= $approaching) {
                    $candidates[] = StageStatus::APPROACHING_DEADLINE;
                    $when = $dueToday ? 'is due today' : "is due in {$daysLeft} " . ($daysLeft === 1 ? 'day' : 'days');
                    $msg  = "{$label} {$when} ({$due->format('M j')}).";
                    $reasons[]  = $msg;
                    $findings[] = [
                        'type'    => $urgent ? AlertType::DEADLINE_URGENT : AlertType::APPROACHING_DEADLINE,
                        'message' => $msg,
                        'role'    => $this->roleFor($stage, $m, $ctx),
                    ];
                }
            }

            if ($row->scheduled_duration && $row->scheduled_start_date) {
                $day      = (int) CarbonImmutable::instance($row->actual_start_date ?? $row->scheduled_start_date)->startOfDay()->diffInDays($today) + 1;
                $dayLabel = 'Day ' . max(1, $day) . ' of ' . $row->scheduled_duration;
            }
        }

        // Running long (ML estimate x factor) - informational for the EIC.
        if ($started && $row->ml_estimated_duration !== null) {
            $elapsed   = (int) CarbonImmutable::instance($row->actual_start_date)->startOfDay()->diffInDays($today);
            $threshold = (float) $row->ml_estimated_duration * (float) config('timeline.running_long_factor', 1.25);
            if ($elapsed > $threshold) {
                $findings[] = [
                    'type'    => AlertType::RUNNING_LONG,
                    'message' => "{$label} has run {$elapsed} days, over 125% of its " . number_format((float) $row->ml_estimated_duration, 1) . '-day ML estimate.',
                    'role'    => 'eic',
                ];
            }
        }

        // Late start: the previous stage ended more than the grace period ago and this one has not begun.
        if (! $started && $prevEnd) {
            $grace = (int) config('timeline.late_start_grace_days', 2);
            if ($prevEnd->diffInDays($today) > $grace) {
                $gap = (int) $prevEnd->diffInDays($today);
                $findings[] = [
                    'type'    => AlertType::LATE_START,
                    'message' => "{$label} has not started, {$gap} days after the previous stage ended.",
                    'role'    => 'eic',
                ];
            }
        }

        // ---- Stage progress and who must act ----
        if ($active) {
            [$progress, $role2] = $this->progress($row, $m, $current, $ctx, $today);
            foreach ($progress['candidates'] as $c) {
                $candidates[] = $c;
            }
            foreach ($progress['findings'] as $f) {
                $findings[] = $f;
            }
            foreach ($progress['reasons'] as $r) {
                $reasons[] = $r;
            }
            $role = $role2;
        }

        $status = StageStatus::highest(...$candidates);

        return new StageEvaluation(
            $stage, $status, $role ?? $this->roleFor($stage, $m, $ctx), $reasons, $findings,
            null, $due, $daysOverdue, $daysLeft, $dayLabel, $dueToday, $urgent, $mlRisk,
        );
    }

    /**
     * Dependency checks. Returns null when nothing blocks the stage.
     * @return array{reason:string, role:string, alert:AlertType}|null
     */
    private function blockedReason(StageSchedule $row, Manuscript $m, Collection $rows, string $current, array $ctx, bool $started): ?array
    {
        if ($started) {
            return null;
        }

        switch ($row->stage) {
            case 'peer_review':
                // EIC approved, but the author has not confirmed the agreement yet.
                if ($current === 'initial_assessment' && $ctx['eicApproved'] && $m->agreement_confirmed_at === null) {
                    return ['reason' => 'waiting for the author to confirm the Author Agreement', 'role' => 'author', 'alert' => AlertType::AGREEMENT_PENDING];
                }
                break;

            case 'production':
                if ($current === 'twg_endorsement') {
                    return ['reason' => 'waiting for TWG endorsement', 'role' => 'twg_coordinator', 'alert' => AlertType::BLOCKED];
                }
                break;

            case 'publication':
                $production = $rows->firstWhere('stage', 'production');
                if ($current === 'publication' && $production && ! $production->is_skipped && ! $production->isCompleted()) {
                    return ['reason' => 'production is not complete yet', 'role' => 'twg_coordinator', 'alert' => AlertType::BLOCKED];
                }
                break;
        }

        return null;
    }

    /**
     * Per-stage progress checks.
     * @return array{0: array{candidates:list<StageStatus>, findings:array, reasons:list<string>}, 1:?string}
     */
    private function progress(StageSchedule $row, Manuscript $m, string $current, array $ctx, CarbonImmutable $today): array
    {
        $out  = ['candidates' => [], 'findings' => [], 'reasons' => []];
        $role = null;
        $label = ucwords(str_replace('_', ' ', $row->stage));

        switch ($row->stage) {
            case 'initial_assessment':
                if ($current === 'initial_assessment') {
                    if (! $ctx['hasEicFeedback']) {
                        $role = 'eic';
                        $out['candidates'][] = StageStatus::AWAITING_ACTION;
                        $out['reasons'][]    = 'awaiting the EIC initial assessment decision';
                    }
                }
                break;

            case 'peer_review':
                if ($current !== 'peer_review') {
                    break;
                }
                if ($m->assigned_editor_id === null) {
                    $role = 'eic';
                    $out['candidates'][] = StageStatus::AWAITING_ACTION;
                    $out['reasons'][]    = 'awaiting the EIC to assign an editor';
                    break;
                }

                $reviewers = $ctx['reviewers'];
                if ($reviewers->isEmpty()) {
                    $role = 'editor';
                    $out['candidates'][] = StageStatus::AWAITING_ACTION;
                    $out['reasons'][]    = 'awaiting the editor to assign reviewers';
                    break;
                }

                // Invited reviewers who have not answered past response_due_date.
                $grace  = (int) config('timeline.reviewer_response_grace_days', 0);
                $silent = $reviewers->filter(fn ($p) => $p->status === 'invited'
                    && $p->response_due_date
                    && $today->gt(CarbonImmutable::parse($p->response_due_date)->startOfDay()->addDays($grace)));

                if ($silent->isNotEmpty()) {
                    $role = 'editor';
                    $out['candidates'][] = StageStatus::AWAITING_ACTION;
                    $msg = $silent->count() . ' invited ' . ($silent->count() === 1 ? 'reviewer has' : 'reviewers have') . ' not responded by the response due date.';
                    $out['reasons'][]  = $msg;
                    $out['findings'][] = [
                        'type' => AlertType::REVIEWER_NO_RESPONSE, 'message' => $msg, 'role' => 'editor',
                        'meta' => [
                            'reviewer_ids' => $silent->pluck('reviewer_id')->values()->all(),
                            'days_late'    => (int) $silent->map(fn ($p) => CarbonImmutable::parse($p->response_due_date)->startOfDay()->diffInDays($today))->max(),
                        ],
                    ];
                }

                // Progress: share of the schedule used vs share of reviews submitted.
                $counted   = $reviewers->filter(fn ($p) => ! in_array($p->status, ['declined', 'cancelled'], true));
                $submitted = $counted->filter(fn ($p) => in_array($p->status, ['review_submitted', 'completed'], true))->count();
                $start     = $row->actual_start_date ?? $row->scheduled_start_date;

                if ($counted->isNotEmpty() && $start && $row->scheduled_duration) {
                    $elapsedPct   = min(1.0, max(0.0, CarbonImmutable::instance($start)->startOfDay()->diffInDays($today) / $row->scheduled_duration));
                    $submittedPct = $submitted / $counted->count();
                    if ($submittedPct < 1 && ($elapsedPct - $submittedPct) > (float) config('timeline.at_risk_progress_gap', 0.25)) {
                        $out['candidates'][] = StageStatus::AT_RISK;
                        $out['reasons'][]    = sprintf('%d%% of the schedule is used but only %d of %d reviews are submitted.', round($elapsedPct * 100), $submitted, $counted->count());
                    }
                }
                break;

            case 'revision':
                if ($current === 'revision') {
                    $role = 'author';
                    $out['candidates'][] = StageStatus::AWAITING_ACTION;
                    $out['reasons'][]    = 'awaiting the author\'s revised manuscript';
                }
                break;

            case 'production':
                if ($current === 'production') {
                    [$wait, $role] = $this->productionWait($m);
                    if ($wait) {
                        $out['candidates'][] = StageStatus::AWAITING_ACTION;
                        $out['reasons'][]    = $wait;
                    }
                }
                break;

            case 'publication':
                if ($current === 'publication' && $m->publication_issue_id === null) {
                    $role = 'twg_coordinator';
                    $out['candidates'][] = StageStatus::AWAITING_ACTION;
                    $out['reasons'][]    = 'not assigned to a publication issue yet';
                }
                break;
        }

        return [$out, $role];
    }

    /** @return array{0:?string, 1:?string} [what it is waiting for, responsible role] */
    private function productionWait(Manuscript $m): array
    {
        $fp = $m->final_proof_substage;
        if ($fp !== null && $fp !== 'completed') {
            return isset(self::FINAL_PROOF_WAITING[$fp])
                ? ['final proof: ' . str_replace('_', ' ', $fp), self::FINAL_PROOF_WAITING[$fp]]
                : [null, 'twg_coordinator'];
        }

        $ts = $m->typesetting_substage;
        if ($ts !== null && $ts !== 'completed') {
            return isset(self::TYPESETTING_WAITING[$ts])
                ? ['typesetting: ' . str_replace('_', ' ', $ts), self::TYPESETTING_WAITING[$ts]]
                : [null, 'twg_coordinator'];
        }

        $ce = $m->copyediting_substage;
        if ($ce !== 'completed') {
            if ($ce === null) {
                return ['copyediting has not been set up', 'twg_coordinator'];
            }

            return isset(self::COPYEDITING_WAITING[$ce])
                ? ['copyediting: ' . str_replace('_', ' ', $ce), self::COPYEDITING_WAITING[$ce]]
                : [null, 'twg_coordinator'];
        }

        return [null, 'twg_coordinator'];
    }

    /** ML estimate vs schedule, only while the EIC has not yet applied or kept it. */
    private function mlRisk(StageSchedule $row): ?array
    {
        if (! $row->ml_update_pending || $row->ml_estimated_duration === null || $row->is_skipped) {
            return null;
        }

        $new       = TimelineScheduler::roundDays($row->ml_estimated_duration);
        $scheduled = (int) $row->scheduled_duration;

        if ($new === $scheduled) {
            return null;
        }

        return [
            'kind'      => $new > $scheduled ? 'risk' : 'shorter',
            'previous'  => $row->previous_ml_estimated_duration !== null ? (float) $row->previous_ml_estimated_duration : null,
            'new'       => $new,
            'scheduled' => $scheduled,
        ];
    }

    private function roleFor(string $stage, Manuscript $m, array $ctx): string
    {
        return match ($stage) {
            'initial_assessment' => 'eic',
            'peer_review'        => $m->assigned_editor_id ? 'editor' : 'eic',
            'revision'           => 'author',
            'production', 'publication' => 'twg_coordinator',
            default              => 'eic',
        };
    }

    private function isRejected(Manuscript $m): bool
    {
        return $m->feedbacks()->where('role_type', 'eic')->where('recommendation', 'reject')->exists();
    }

    private function currentStage(Manuscript $m): string
    {
        return is_object($m->stage) ? ($m->stage->value ?? '') : (string) $m->stage;
    }

    /** Facts read once per manuscript. */
    private function context(Manuscript $m): array
    {
        $feedbacks = $m->relationLoaded('feedbacks') ? $m->feedbacks : $m->feedbacks()->get();
        $eic       = $feedbacks->where('role_type', 'eic')->sortByDesc('created_at');
        $latestEic = $eic->first();

        $revision = $eic->first(fn ($f) => $f->recommendation === 'revision' && $f->deadline !== null);

        $round     = $m->current_round ?? 1;
        $reviewers = DB::table('manuscript_reviewer')
            ->where('manuscript_id', $m->id)
            ->where('round', $round)
            ->get();

        return [
            'hasEicFeedback'   => $latestEic !== null,
            'eicApproved'      => $latestEic && $latestEic->recommendation === 'approve',
            'revisionDeadline' => $revision ? CarbonImmutable::parse($revision->deadline)->startOfDay() : null,
            'reviewers'        => $reviewers,
        ];
    }
}
