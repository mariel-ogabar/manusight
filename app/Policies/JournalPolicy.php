<?php

namespace App\Policies;

use App\Models\Journal;
use App\Models\User;

class JournalPolicy
{
    /**
     * Determine whether the user may view/edit/update this journal.
     *
     * Used by Eic\JournalController (show, edit, update, staff) to replace
     * the repeated abort_unless($journal->eic_id === auth()->id(), 403)
     * checks with a single, centrally-defined rule.
     */
    public function update(User $user, Journal $journal): bool
    {
        return $journal->eic_id === $user->id;
    }

    /**
     * Determine whether the user may manage this journal's staff roster
     * (journal_staff — add/remove editors and reviewers).
     *
     * Deliberately separate from update(): the Publication Director can
     * manage staff on any journal (overriding the EIC), but should NOT
     * gain general edit access to journal details via this ability.
     */
    public function manageStaff(User $user, Journal $journal): bool
    {
        return $journal->eic_id === $user->id || $user->hasRole('publication_director');
    }
}