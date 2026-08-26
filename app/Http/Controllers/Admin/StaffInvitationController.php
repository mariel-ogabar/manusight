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

        return redirect()
            ->route('publication-director.staff.index')
            ->with('success', 'Staff member invited and email sent successfully!');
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

    public function create()
    {
        $roles = Role::whereIn('name', self::STAFF_ROLES)->get();

        return view('publication-director.staff.create', compact('roles'));
    }

    public function destroy(User $user)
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