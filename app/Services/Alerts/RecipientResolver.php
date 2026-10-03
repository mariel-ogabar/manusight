<?php

namespace App\Services\Alerts;

use App\Enums\AlertType;
use App\Models\Manuscript;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Single place that answers "who gets this alert?" from existing relations,
 * so no caller does its own User::role('eic') lookup.
 *
 *   author               manuscripts.user_id
 *   eic                  journals.eic_id
 *   editor               manuscripts.assigned_editor_id
 *   reviewer             manuscript_reviewer pivot
 *   twg_coordinator      journals.twg_coordinator_id
 *   publication_director every user holding that role
 */
class RecipientResolver
{
    public function __construct(private EscalationPolicy $policy)
    {
    }

    /**
     * @param string $responsible role that has to act (from the evaluator)
     * @return list<array{user:User, role:string}> one entry per distinct user
     */
    public function forAlert(Manuscript $manuscript, AlertType $type, string $responsible, int $level = 0, array $meta = []): array
    {
        $roles = array_merge($this->baseRoles($type, $responsible), $this->policy->extraRolesAt($level));

        $out  = [];
        $seen = [];
        foreach (array_unique($roles) as $role) {
            foreach ($this->usersFor($manuscript, $role, $meta) as $user) {
                if (isset($seen[$user->id])) {
                    continue;
                }
                $seen[$user->id] = true;
                $out[] = ['user' => $user, 'role' => $role];
            }
        }

        return $out;
    }

    /** @return list<string> */
    public function baseRoles(AlertType $type, string $responsible): array
    {
        return match ($type) {
            AlertType::OVERDUE, AlertType::AT_RISK => [$responsible, 'eic'],
            AlertType::LATE_START, AlertType::RUNNING_LONG,
            AlertType::ML_TIMELINE_RISK, AlertType::ML_ESTIMATE_UPDATED,
            AlertType::SCHEDULE_CONFLICT, AlertType::EXTENSION_REQUESTED => ['eic'],
            AlertType::REVIEWER_NO_RESPONSE => ['editor'],
            AlertType::AGREEMENT_PENDING    => ['author'],
            AlertType::STAGE_ESCALATED      => ['eic', 'publication_director'],
            default                         => [$responsible], // approaching, urgent, awaiting, blocked
        };
    }

    /** @return list<User> */
    public function usersFor(Manuscript $manuscript, string $role, array $meta = []): array
    {
        $manuscript->loadMissing(['user', 'journal.eic', 'journal.twgCoordinator', 'assignedEditor']);

        $users = match ($role) {
            'author'          => [$manuscript->user],
            'eic'             => [$manuscript->journal?->eic],
            'editor'          => [$manuscript->assignedEditor],
            'twg_coordinator' => [$manuscript->journal?->twgCoordinator],
            'reviewer'        => $this->reviewers($manuscript, $meta),
            'publication_director' => User::role('publication_director')->get()->all(),
            default           => [],
        };

        return array_values(array_filter($users));
    }

    /** @return list<User> */
    private function reviewers(Manuscript $manuscript, array $meta): array
    {
        $ids = $meta['reviewer_ids'] ?? null;

        $query = DB::table('manuscript_reviewer')->where('manuscript_id', $manuscript->id);
        if ($ids !== null) {
            $query->whereIn('reviewer_id', $ids);
        }

        return User::whereIn('id', $query->pluck('reviewer_id'))->get()->all();
    }
}
