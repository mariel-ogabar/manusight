<?php

namespace App\Services\Monitoring;

use App\Enums\StageStatus;
use App\Models\StageSchedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * "Needs Attention": the unfinished stages whose cached status (written by the
 * hourly monitor and the event hooks) is not on track, limited to what the
 * given user is allowed to see:
 *
 *   publication_director  everything
 *   eic                   manuscripts of the journals they are EIC of
 *   editor                manuscripts assigned to them
 *   author                their own manuscripts
 *   reviewer              Peer Review of manuscripts they are a reviewer on
 *   twg_coordinator       manuscripts of the journals they coordinate
 *   twg_member            manuscripts they are the copyeditor / typesetter of
 *
 * A user with several roles sees the union. Completed and skipped stages and
 * rejected manuscripts never appear. Reads only; changes nothing.
 */
class NeedsAttentionQuery
{
    /** category (the ?category= value) => the status it lists */
    public const CATEGORIES = [
        'overdue'         => StageStatus::OVERDUE,
        'at_risk'         => StageStatus::AT_RISK,
        'approaching'     => StageStatus::APPROACHING_DEADLINE,
        'awaiting_action' => StageStatus::AWAITING_ACTION,
        'blocked'         => StageStatus::BLOCKED,
    ];

    public static function isCategory(?string $category): bool
    {
        return $category !== null && array_key_exists($category, self::CATEGORIES);
    }

    /** @return array<string,int> category => number of stages */
    public function counts(User $user): array
    {
        $byStatus = $this->base($user)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = [];
        foreach (self::CATEGORIES as $category => $status) {
            $counts[$category] = (int) ($byStatus[$status->value] ?? 0);
        }

        return $counts;
    }

    /** @return Collection<int, StageSchedule> most urgent first */
    public function items(User $user, ?string $category = null, int $limit = 100): Collection
    {
        $query = $this->base($user)->with(['manuscript.journal', 'manuscript.user']);

        if (self::isCategory($category)) {
            $query->where('status', self::CATEGORIES[$category]->value);
        }

        return $query
            ->orderByRaw($this->urgencyOrder())
            ->orderBy('scheduled_end_date')
            ->limit($limit)
            ->get();
    }

    /** CATEGORIES order is the urgency order: overdue first, blocked last. */
    private function urgencyOrder(): string
    {
        $when = '';
        $i = 0;
        foreach (self::CATEGORIES as $status) {
            $when .= " when '{$status->value}' then " . $i++;
        }

        return "case status{$when} else 99 end";
    }

    public function total(User $user): int
    {
        return array_sum($this->counts($user));
    }

    private function base(User $user): Builder
    {
        $query = StageSchedule::query()
            ->whereIn('status', collect(self::CATEGORIES)->map(fn (StageStatus $s) => $s->value)->values()->all())
            ->whereNull('actual_end_date')
            ->where('is_skipped', false)
            ->whereHas('manuscript', function (Builder $m) {
                $m->notWithdrawn()->whereDoesntHave('feedbacks', fn (Builder $f) => $f
                    ->where('role_type', 'eic')->where('recommendation', 'reject'));
            });

        return $this->scopeTo($query, $user);
    }

    private function scopeTo(Builder $query, User $user): Builder
    {
        if ($user->hasRole('publication_director')) {
            return $query;
        }

        $scopes = [];

        if ($user->hasRole('eic')) {
            $scopes[] = fn (Builder $q) => $q->whereHas('manuscript.journal', fn (Builder $j) => $j->where('eic_id', $user->id));
        }
        if ($user->hasRole('editor')) {
            $scopes[] = fn (Builder $q) => $q->whereHas('manuscript', fn (Builder $m) => $m->where('assigned_editor_id', $user->id));
        }
        if ($user->hasRole('author')) {
            $scopes[] = fn (Builder $q) => $q->whereHas('manuscript', fn (Builder $m) => $m->where('user_id', $user->id));
        }
        if ($user->hasRole('reviewer')) {
            $scopes[] = fn (Builder $q) => $q->where('stage', 'peer_review')
                ->whereHas('manuscript.reviewers', fn (Builder $r) => $r->where('users.id', $user->id));
        }
        if ($user->hasRole('twg_coordinator')) {
            $scopes[] = fn (Builder $q) => $q->whereHas('manuscript.journal', fn (Builder $j) => $j->where('twg_coordinator_id', $user->id));
        }
        if ($user->hasRole('twg_member')) {
            $scopes[] = fn (Builder $q) => $q->whereHas('manuscript', fn (Builder $m) => $m
                ->where('assigned_copyeditor_id', $user->id)->orWhere('assigned_typesetter_id', $user->id));
        }

        if ($scopes === []) {
            return $query->whereRaw('1 = 0'); // no recognised role: show nothing, never everything
        }

        return $query->where(function (Builder $outer) use ($scopes) {
            foreach ($scopes as $scope) {
                $outer->orWhere($scope);
            }
        });
    }
}
