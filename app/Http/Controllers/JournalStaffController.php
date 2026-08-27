<?php

namespace App\Http\Controllers;

use App\Http\Requests\JournalStaffRequest;
use App\Models\Journal;
use App\Models\JournalStaff;
use App\Models\User;
use App\Services\StaffInvitationService;

/**
 * Manages the journal_staff roster (editors + reviewers eligible for
 * assignment on a journal's manuscripts).
 *
 * Mounted under both the `eic` and `publication-director` route groups
 * (see routes/web.php) — the EIC can only manage their own journal's
 * roster, the Publication Director can manage any journal's roster.
 * That distinction is enforced by JournalPolicy::manageStaff(), not by
 * which group the request came through, so this controller is
 * intentionally not namespaced under Eic\ or PublicationDirector\.
 */
class JournalStaffController extends Controller
{
    public function __construct(
        private StaffInvitationService $invitations
    ) {
    }

    public function index(Journal $journal)
    {
        $this->authorize('manageStaff', $journal);

        // Route name is either "eic.journals.staff.manage" or
        // "publication-director.journals.staff.manage" — derive the
        // prefixes the view needs to build role-correct route() calls
        // for store/destroy and the "back to journal" link, without
        // hardcoding which role is viewing.
        $currentRouteName = request()->route()->getName();
        $rolePrefix = str($currentRouteName)->before('.journals')->toString();
        $routePrefix = str($currentRouteName)->beforeLast('.manage')->toString();

        // Query JournalStaff entries directly (not
        // Journal::editorRoster()/reviewerRoster(), which return plain
        // User models with no journal_staff.id) — the view needs each
        // entry's own id to build the "Remove" delete route.
        $roster = $journal->staff()->with('user')->get()->groupBy('role');

        // Candidates for the "existing user" picker: anyone already
        // holding the editor or reviewer role globally. Selectable by
        // name/email, not by raw ID.
        $eligibleUsers = User::role(['editor', 'reviewer'])
            ->get(['id', 'first_name', 'last_name', 'email'])
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => trim("{$user->first_name} {$user->last_name}"),
                'email' => $user->email,
                'roles' => $user->getRoleNames()->intersect(['editor', 'reviewer'])->values(),
            ]);

        return view('journals.staff-manage', [
            'journal' => $journal,
            'editorEntries' => $roster->get('editor', collect()),
            'reviewerEntries' => $roster->get('reviewer', collect()),
            'eligibleUsers' => $eligibleUsers,
            'routePrefix' => $routePrefix,
            'backRoute' => $rolePrefix.'.journals.show',
        ]);
    }

    public function store(JournalStaffRequest $request, Journal $journal)
    {
        $this->authorize('manageStaff', $journal);

        $data = $request->validated();

        if ($data['mode'] === 'existing') {
            $user = User::findOrFail($data['user_id']);
        } else {
            $user = $this->invitations->inviteNewUser([
                'first_name' => $data['first_name'],
                'middle_initial' => $data['middle_initial'] ?? null,
                'last_name' => $data['last_name'],
                'email' => $data['email'],
            ], $data['role']);
        }

        $entry = JournalStaff::firstOrCreate(
            [
                'journal_id' => $journal->id,
                'user_id' => $user->id,
                'role' => $data['role'],
            ],
            ['invited_by' => auth()->id()]
        );

        // TODO (Notifications step): notify $user, and notify the
        // journal's EIC too when auth()->id() !== $journal->eic_id
        // (i.e. a Publication Director made the change on their behalf).

        return redirect()
            ->back()
            ->with('success', $entry->wasRecentlyCreated
                ? 'Staff member added to the roster.'
                : 'That user is already on the roster in this role.');
    }

    public function destroy(Journal $journal, JournalStaff $staff)
    {
        $this->authorize('manageStaff', $journal);

        abort_unless($staff->journal_id === $journal->id, 404);

        $staff->delete();

        // TODO (Notifications step): notify the removed user, and notify
        // the journal's EIC too when auth()->id() !== $journal->eic_id.

        return redirect()
            ->back()
            ->with('success', 'Staff member removed from the roster.');
    }
}