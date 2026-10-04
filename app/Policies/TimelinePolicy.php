<?php

namespace App\Policies;

use App\Models\Manuscript;
use App\Models\User;

/**
 * Who may change a manuscript's SCHEDULED timeline. Registered for the
 * Manuscript model in AppServiceProvider, so use it as
 * $this->authorize('adjustTimeline', $manuscript).
 *
 * Today that is only the EIC of the manuscript's journal (role:eic on the
 * route is not enough). To let publication directors adjust too, change
 * isJournalEic() here; every caller picks it up.
 */
class TimelinePolicy
{
    public function adjustTimeline(User $user, Manuscript $manuscript): bool
    {
        return $this->isJournalEic($user, $manuscript);
    }

    public function decideRequest(User $user, Manuscript $manuscript): bool
    {
        return $this->isJournalEic($user, $manuscript);
    }

    private function isJournalEic(User $user, Manuscript $manuscript): bool
    {
        $eicId = $manuscript->journal?->eic_id;

        return $eicId !== null && (int) $eicId === (int) $user->id;
    }
}
