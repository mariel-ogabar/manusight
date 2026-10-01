<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Services\StaffInvitationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class StaffInvitationController extends Controller
{
    private const STAFF_ROLES = [
        'eic',
        'editor',
        'reviewer',
        'twg_coordinator',
        'twg_member',
    ];

    public function __construct(
        private StaffInvitationService $invitations
    ) {
    }

    public function index()
    {
        Permission::firstOrCreate(['name' => 'deactivated']);

        $roles = Role::whereIn('name', self::STAFF_ROLES)->get();

        $staffMembers = User::role(self::STAFF_ROLES)->get();

        return view('publication-director.staff.index', compact('roles', 'staffMembers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'first_name'     => 'required|string|max:100',
            'middle_initial' => 'nullable|string|max:5',
            'last_name'      => 'required|string|max:100',
            'email'          => [
                'required',
                'email',
                Rule::unique('users', 'email')->whereNull('deleted_at'),
            ],
            'role'           => ['required', 'string', Rule::in(self::STAFF_ROLES)],
        ], [
            'email.unique' => 'This email is already in use by an active staff member.',
        ]);

        $this->invitations->inviteNewUser($request->only([
            'first_name',
            'middle_initial',
            'last_name',
            'email',
        ]), $request->role);

        return redirect()
            ->route('publication-director.staff.index')
            ->with('success', 'Staff member invited and email sent successfully!');
    }

    /**
     * Resend the invitation email (with a fresh password-setup link)
     * to a staff member who has not yet set their password.
     */
    public function resendInvite(User $user)
    {
        // Only staff roles can be re-invited
        if (!$user->hasAnyRole(self::STAFF_ROLES)) {
            return back()->withErrors([
                'email' => 'This user is not an editorial workflow staff member.',
            ]);
        }

        // Already activated — nothing to resend
        if (!empty($user->password)) {
            return back()->withErrors([
                'email' => "{$user->email} has already activated their account.",
            ]);
        }

        // Deactivated accounts should not receive new invitations
        if ($user->hasPermissionTo('deactivated')) {
            return back()->withErrors([
                'email' => "{$user->email} is deactivated. Activate the account first before resending an invite.",
            ]);
        }

        $this->invitations->resendInvite($user);

        return redirect()
            ->route('publication-director.staff.index')
            ->with('success', "Invitation resent to {$user->email}.");
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'role' => ['required', 'string'],
        ]);

        $user->syncRoles([$request->role]);

        return redirect()
            ->route('publication-director.staff.index')
            ->with('success', 'User role updated successfully.');
    }

    public function deactivate(User $user)
    {
        Permission::firstOrCreate(['name' => 'deactivated']);

        $user->givePermissionTo('deactivated');

        return redirect()
            ->route('publication-director.staff.index')
            ->with('success', 'User account deactivated successfully.');
    }

    public function activate(User $user)
    {
        if ($user->hasPermissionTo('deactivated')) {
            $user->revokePermissionTo('deactivated');
        }

        return redirect()
            ->route('publication-director.staff.index')
            ->with('success', 'User account activated successfully.');
    }

    public function destroy(User $user)
    {
        // 1. Safeguard: Bawal burahin ang sariling account
        if (auth()->id() === $user->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        // 2. Safeguard: Bawal burahin kung active EIC o TWG Coordinator ng Journal
        if ($user->journalsAsEic()->exists()) {
            return back()->with('error', 'Cannot delete this user because they are actively assigned as EIC to a journal.');
        }

        if ($user->journalsAsTwgCoordinator()->exists()) {
            return back()->with('error', 'Cannot delete this user because they are actively assigned as TWG Coordinator to a journal.');
        }

        // 3. I-delete ang account (Soft Delete)
        $user->delete();

        return redirect()
            ->route('publication-director.staff.index')
            ->with('success', 'User account deleted successfully.');
    }

    public function showSetupForm(Request $request)
    {
        $user = User::where('email', $request->email)->first();

        return view('auth.accept-invite', [
            'token' => $request->token,
            'email' => $request->email,
            'role'  => $user?->getRoleNames()->first() ?? 'Staff Member',
        ]);
    }

    public function completeRegistration(Request $request)
    {
        $request->validate([
            'token'    => 'required',
            'email'    => 'required|email|exists:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Password::tokenExists($user, $request->token)) {
            return back()->withErrors([
                'email' => 'This password reset token is invalid or has expired.'
            ]);
        }

        $user->password = Hash::make($request->password);
        $user->setRememberToken(Str::random(60));
        $user->save();

        Password::getRepository()->delete($user);

        event(new PasswordReset($user));

        return redirect()
            ->route('login')
            ->with('success', 'Account activated successfully! You can now log in.');
    }
}