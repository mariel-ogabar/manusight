<?php

namespace App\Http\Controllers\Twg;

use App\Http\Controllers\Controller;
use App\Models\PublicationIssue;
use App\Models\User;
use App\Notifications\ManuscriptNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Per-issue layout — the combined issue file (cover, TOC, merged
 * pagination across the already-typeset manuscripts). Distinct from
 * TwgController's per-manuscript typesetting_layout_review, which is
 * unchanged and still handles each manuscript's own file individually.
 *
 * Flow: PD assembles a draft issue and calls
 * PublicationIssueController::sendToLayout(), which sets status =
 * 'layout_in_progress'. From there:
 *   1. Coordinator assigns a Typesetter (assignTypesetter)
 *   2. Typesetter uploads the combined file (uploadLayout)
 *   3. Coordinator reviews and approves it (approveLayout), which sets
 *      status = 'ready_to_publish' — the only status
 *      PublicationIssueController::publish() will accept.
 */
class PublicationIssueLayoutController extends Controller
{
    /**
     * Abort unless the current user is the TWG Coordinator for this
     * issue's journal. Same shape as TwgController::authorizeCoordinator(),
     * just checked against the issue's journal instead of a manuscript's.
     */
    private function authorizeCoordinator(PublicationIssue $issue): void
    {
        $isCoordinator = $issue->journal
            && $issue->journal->twg_coordinator_id === Auth::id();

        if (!$isCoordinator) {
            abort(403, 'Only the TWG Coordinator can perform this action.');
        }
    }

    /**
     * Issues in layout that this user needs to act on. Two audiences share
     * this one screen, same as TwgController::index()/taskQueue() sharing
     * the manuscript dashboard between Coordinator and member:
     *   - Coordinator: every layout_in_progress/ready_to_publish issue for
     *     journals they oversee (assign typesetter, approve).
     *   - Typesetter (twg_member): only issues specifically assigned to
     *     them (upload the file). A twg_member who isn't assigned to
     *     anything sees an empty list, not another coordinator's queue.
     */
    public function index()
    {
        /** @var User $user */
        $user = Auth::user();

        $query = PublicationIssue::whereIn('status', ['layout_in_progress', 'ready_to_publish'])
            ->with(['manuscripts', 'issueTypesetter', 'journal']);

        if ($user->hasRole('twg_coordinator')) {
            $query->whereHas('journal', function ($q) use ($user) {
                $q->where('twg_coordinator_id', $user->id);
            });
        } else {
            $query->where('assigned_issue_typesetter_id', $user->id);
        }

        $issues = $query->latest('updated_at')->get();

        // Per-journal TWG member roster (+ that journal's own Coordinator)
        // for each issue's Typesetter picker — mirrors
        // Journal::twgMemberRoster() and TwgController::show(), which
        // scope the same per-manuscript picker to the journal's roster
        // instead of every twg_member in the app. Keyed by journal_id
        // since $issues can span more than one journal in this list.
        $twgMembersByJournal = $issues
            ->pluck('journal')
            ->filter()
            ->unique('id')
            ->mapWithKeys(function ($journal) {
                $members = $journal->twgMemberRoster();

                if ($journal->twgCoordinator) {
                    $members = $members->push($journal->twgCoordinator)->unique('id');
                }

                return [$journal->id => $members];
            });

        return view('twg.publication-issues.index', compact('issues', 'twgMembersByJournal'));
    }

    /**
     * Coordinator assigns a Typesetter (any twg_member on their journal's
     * roster) to build the combined issue file.
     */
    public function assignTypesetter(Request $request, PublicationIssue $issue)
    {
        $this->authorizeCoordinator($issue);

        if (!$issue->isLayoutInProgress()) {
            return back()->with('error', 'This issue is not currently awaiting layout.');
        }

        // Eligible pool mirrors index()'s $twgMembersByJournal and
        // TwgController::assignRoles() — this issue's journal's
        // twg_member roster plus its own TWG Coordinator. Rejects a
        // tampered request that picks someone outside that pool even
        // though the UI only offers roster members.
        $eligibleIds = $issue->journal->twgMemberRoster()
            ->push($issue->journal->twgCoordinator)
            ->filter()
            ->pluck('id')
            ->unique()
            ->all();

        $validated = $request->validate([
            'assigned_issue_typesetter_id' => ['required', 'exists:users,id', Rule::in($eligibleIds)],
        ], [
            'assigned_issue_typesetter_id.in' => 'Selected typesetter is not on this journal\'s TWG roster.',
        ]);

        $issue->update([
            'assigned_issue_typesetter_id' => $validated['assigned_issue_typesetter_id'],
        ]);

        $typesetter = User::find($validated['assigned_issue_typesetter_id']);

        if ($typesetter) {
            $typesetter->notify(new ManuscriptNotification(
                "You've been assigned to lay out {$issue->label()} for {$issue->journal?->title}.",
                route('twg.publication-issues.index'),
                'View Issue'
            ));
        }

        return back()->with('success', "Typesetter assigned to {$issue->label()}.");
    }

    /**
     * The assigned Typesetter uploads the combined issue file. Stored the
     * same way TwgController::storeVersionedFile() stores per-manuscript
     * files — versioned rows in manuscript_files — except manuscript_id
     * is left null and publication_issue_id is set instead (see
     * add_publication_issue_id_to_manuscript_files_table).
     */
    public function uploadLayout(Request $request, PublicationIssue $issue)
    {
        if (!$issue->isLayoutInProgress()) {
            return back()->with('error', 'This issue is not currently awaiting layout.');
        }

        if (Auth::id() !== $issue->assigned_issue_typesetter_id) {
            abort(403, 'Only the assigned Typesetter can upload the combined issue file.');
        }

        $request->validate([
            'combined_file' => 'required|file|mimes:pdf|max:51200',
        ]);

        $file = $request->file('combined_file');
        $nextVersion = $issue->files()->where('file_type', 'combined_issue')->max('version');

        $issue->files()->create([
            'file_type'     => 'combined_issue',
            'file_path'     => $file->store('publication-issues/combined', 'public'),
            'original_name' => $file->getClientOriginalName(),
            'version'       => ($nextVersion ?? 0) + 1,
        ]);

        if ($coordinator = $issue->journal?->twgCoordinator) {
            $coordinator->notify(new ManuscriptNotification(
                "The combined file for {$issue->label()} has been uploaded and is ready for your review.",
                route('twg.publication-issues.index'),
                'Review Layout'
            ));
        }

        return back()->with('success', "Combined issue file uploaded for {$issue->label()}.");
    }

    /**
     * Coordinator approves the uploaded combined file. This is the
     * gate PublicationIssueController::publish() checks via
     * isReadyToPublish() — nothing else in the app can set this status.
     */
    public function approveLayout(PublicationIssue $issue)
    {
        $this->authorizeCoordinator($issue);

        if (!$issue->isLayoutInProgress()) {
            return back()->with('error', 'This issue is not currently awaiting layout approval.');
        }

        if (!$issue->combinedFile()) {
            return back()->with('error', 'Upload the combined issue file before approving layout.');
        }

        $issue->update([
            'status'             => 'ready_to_publish',
            'layout_approved_at' => now(),
            'layout_approved_by' => Auth::id(),
        ]);

        if ($pd = $issue->createdBy) {
            $pd->notify(new ManuscriptNotification(
                "Layout for {$issue->label()} has been approved and is ready to publish.",
                route('publication-director.publication-issues.index'),
                'View Issue'
            ));
        }

        return back()->with('success', "{$issue->label()} approved and ready to publish.");
    }
}