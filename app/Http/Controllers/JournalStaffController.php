<?php

namespace App\Http\Controllers;

use App\Http\Requests\JournalStaffRequest;
use App\Models\Journal;
use App\Models\JournalStaff;
use App\Models\User;
use App\Notifications\JournalStaffNotification;
use App\Services\StaffInvitationService;

/**
 * Manages the journal_staff roster (editors + TWG members eligible for
 * assignment on a journal's manuscripts/production workflow). Reviewers
 * are not roster-scoped — any user with the reviewer role is eligible for
 * the Reviewer Recommendation module on every journal; see
 * Journal::editorRoster() and
 * EditorController::getReviewerRecommendations().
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

    /**
     * Human-readable label for a roster role, for notification text.
     * ucfirst() alone renders 'twg_member' as "Twg_member".
     */
    private function roleLabel(string $role): string
    {
        return match ($role) {
            'twg_member' => 'TWG Member',
            default => ucfirst($role),
        };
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
        // Journal::editorRoster()/twgMemberRoster(), which return plain
        // User models with no journal_staff.id) — the view needs each
        // entry's own id to build the "Remove" delete route.
        $roster = $journal->staff()->with('user')->get()->groupBy('role');

        // Candidates for the "existing user" picker: anyone already
        // holding the editor or twg_member role globally. Selectable by
        // name/email, not by raw ID.
        $eligibleUsers = User::role(['editor', 'twg_member'])
            ->get(['id', 'first_name', 'last_name', 'email'])
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => trim("{$user->first_name} {$user->last_name}"),
                'email' => $user->email,
                'roles' => $user->getRoleNames()->intersect(['editor', 'twg_member'])->values(),
            ]);

        return view('journals.staff-manage', [
            'journal' => $journal,
            'editorEntries' => $roster->get('editor', collect()),
            'twgMemberEntries' => $roster->get('twg_member', collect()),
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

        // Only notify on an actual new roster entry — firstOrCreate() found
        // an existing row (already on the roster in this role) shouldn't
        // re-notify anyone.
        if ($entry->wasRecentlyCreated) {
            $actor = auth()->user();
            $roleLabel = $this->roleLabel($data['role']);

            $user->notify(new JournalStaffNotification(
                "You've been added to {$journal->title}'s staff roster as {$roleLabel}.",
                route('dashboard'),
                'Go to Dashboard'
            ));

            // Notify the journal's EIC too, but only when someone else
            // (i.e. the Publication Director, overriding via
            // JournalPolicy::manageStaff()) made the change — an EIC
            // acting on their own journal doesn't need to be told about
            // their own action.
            if ($journal->eic && $actor && $actor->id !== $journal->eic_id) {
                $journal->eic->notify(new JournalStaffNotification(
                    "{$actor->first_name} {$actor->last_name} added {$user->first_name} {$user->last_name} to {$journal->title}'s staff roster as {$roleLabel}.",
                    route('eic.journals.staff.manage', $journal),
                    'View Journal Staff'
                ));
            }
        }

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

        // Capture what we need for notifications before the row is gone.
        $removedUser = $staff->user;
        $roleLabel = $this->roleLabel($staff->role);

        $staff->delete();

        if ($removedUser) {
            $actor = auth()->user();

            $removedUser->notify(new JournalStaffNotification(
                "You've been removed from {$journal->title}'s staff roster ({$roleLabel}).",
                route('dashboard'),
                'Go to Dashboard'
            ));

            if ($journal->eic && $actor && $actor->id !== $journal->eic_id) {
                $journal->eic->notify(new JournalStaffNotification(
                    "{$actor->first_name} {$actor->last_name} removed {$removedUser->first_name} {$removedUser->last_name} from {$journal->title}'s staff roster ({$roleLabel}).",
                    route('eic.journals.staff.manage', $journal),
                    'View Journal Staff'
                ));
            }
        }

        return redirect()
            ->back()
            ->with('success', 'Staff member removed from the roster.');
    }
}