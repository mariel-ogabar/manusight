<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Mail;
use App\Mail\StaffInvitationMail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;
use Spatie\Permission\Models\Role;

class StaffInvitationController extends Controller
{
    private const STAFF_ROLES = [
        'eic',
        'editor',
        'reviewer',
        'publication_director',
        'twg_coordinator',
        'twg_copyeditor',
        'twg_typesetter',
    ];

    public function index()
    {
        $roles = Role::whereIn('name', self::STAFF_ROLES)->get();

        $staffMembers = User::role(self::STAFF_ROLES)->get();

        return view('eic.staff.index', compact('roles', 'staffMembers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'first_name' => 'required|string|max:100',
            'middle_initial' => 'nullable|string|max:5',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'role' => ['required', 'string', Rule::in(self::STAFF_ROLES)],
        ]);

        $user = User::create([
            'first_name' => $request->first_name,
            'middle_initial' => $request->middle_initial,
            'last_name' => $request->last_name,
            'email' => $request->email,
            'password' => null,
        ]);

        $user->assignRole($request->role);

        $token = Password::getRepository()->create($user);

        Mail::to($user->email)->send(new StaffInvitationMail($user, $token));

        return redirect()->route('eic.staff.index')->with('success', 'Staff member invited and email sent successfully!');
    }

    public function create()
    {
        $roles = Role::whereIn('name', ['editor', 'reviewer', 'publication_director', 'twg_coordinator', 'twg_copyeditor', 'twg_typesetter'])->get();
        return view('eic.staff.create', compact('roles'));
    }

    public function destroy(User $user)
    {
        $user->delete();

        return redirect()->route('eic.staff.index')->with('success', 'Staff member invitation removed successfully.');
    }

    public function showSetupForm(Request $request)
    {
        return view('auth.accept-invite', [
            'token' => $request->token,
            'email' => $request->email
        ]);
    }

    public function completeRegistration(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email|exists:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Password::tokenExists($user, $request->token)) {
            return back()->withErrors(['email' => 'This password reset token is invalid or has expired.']);
        }

        $user->password = Hash::make($request->password);
        $user->setRememberToken(Str::random(60));
        $user->save();

        Password::getRepository()->delete($user);

        event(new PasswordReset($user));

        return redirect()->route('login')->with('success', 'Account activated successfully! You can now log in.');
    }
}