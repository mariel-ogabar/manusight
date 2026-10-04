<?php

namespace App\Services;

use App\Mail\StaffInvitationMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

/**
 * Creates a brand-new, unactivated User and emails them an invite to set
 * their own password — the same flow Admin\StaffInvitationController has
 * always used for global staff invites. Extracted here so any invite
 * entry point (Publication Director's staff page, or the EIC/PD journal
 * roster feature) can create-and-invite a user without duplicating the
 * account-creation + role-assignment + mail steps.
 *
 * This service only ever creates a NEW user. Assigning an EXISTING user
 * to a journal roster does not go through here — that's a plain
 * JournalStaff::create() with no account/mail side effects.
 */
class StaffInvitationService
{
    /**
     * @param array{first_name:string, middle_initial?:?string, last_name:string, email:string} $data
     */
    public function inviteNewUser(array $data, string $role): User
    {
        $user = User::withTrashed()->where('email', $data['email'])->first();

        if ($user) {
            $user->restore();

            $user->update([
                'first_name' => $data['first_name'],
                'middle_initial' => $data['middle_initial'] ?? null,
                'last_name' => $data['last_name'],
                'password' => null, // I-reset ang password para mag-set sila bago mag-log in
            ]);

            $user->syncRoles([$role]);

            if ($user->hasPermissionTo('deactivated')) {
                $user->revokePermissionTo('deactivated');
            }
        } else {
            $user = User::create([
                'first_name' => $data['first_name'],
                'middle_initial' => $data['middle_initial'] ?? null,
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'password' => null,
            ]);

            $user->assignRole($role);
        }

        $token = Password::getRepository()->create($user);

        Mail::to($user->email)->send(new StaffInvitationMail($user, $token));

        return $user;
    }

    /**
     * Sends a fresh invitation email (new password-setup token) to an
     * existing, not-yet-activated user.
     */
    public function resendInvite(User $user): void
    {
        $token = Password::getRepository()->create($user);

        Mail::to($user->email)->send(new StaffInvitationMail($user, $token));
    }
}