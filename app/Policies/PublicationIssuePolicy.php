<?php

namespace App\Policies;

use App\Models\Journal;
use App\Models\PublicationIssue;
use App\Models\User;

class PublicationIssuePolicy
{
    /**
     * Determine whether the user may create a new issue for this journal
     * (journals.issues.create / .store). EIC-own-journal only — there's no
     * PublicationIssue instance yet, so this is checked against the
     * Journal directly via `$this->authorize('create', [PublicationIssue::class, $journal])`.
     */
    public function create(User $user, Journal $journal): bool
    {
        return $journal->eic_id === $user->id;
    }

    /**
     * Determine whether the user may view this issue's detail page
     * (issues.show) — shared by EIC, TWG Coordinator, and PD.
     */
    public function view(User $user, PublicationIssue $issue): bool
    {
        $journal = $issue->journal;

        return $journal->eic_id === $user->id
            || $journal->twg_coordinator_id === $user->id
            || $user->hasRole('publication_director');
    }

    /**
     * Draft Preparation stage: curating which ready_for_publication
     * manuscripts go into the issue, and downloading the batch.
     * EIC-own-journal only — TWG and PD are view-only at this stage.
     */
    public function manageDraft(User $user, PublicationIssue $issue): bool
    {
        return $issue->journal->eic_id === $user->id;
    }

    /**
     * Layout Compilation stage: uploading the compiled file produced by
     * the external layout app. TWG Coordinator-own-journal only.
     */
    public function manageLayout(User $user, PublicationIssue $issue): bool
    {
        return $issue->journal->twg_coordinator_id === $user->id;
    }

    /**
     * Issue Proofreading stage: uploading/approving the final proof and
     * advancing the issue into Publication. EIC-own-journal only.
     */
    public function manageProofing(User $user, PublicationIssue $issue): bool
    {
        return $issue->journal->eic_id === $user->id;
    }

    /**
     * Publication stage: setting/editing publish_date, toggling is_locked,
     * and triggering go-live. PD only, and only once the issue has
     * actually reached the Publication stage — PD has no early authority
     * over Draft Prep/Layout/Proofing.
     */
    public function managePublication(User $user, PublicationIssue $issue): bool
    {
        return $user->hasRole('publication_director') && $issue->stage === 'publication';
    }
}