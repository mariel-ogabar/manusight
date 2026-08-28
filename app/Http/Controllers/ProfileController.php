<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        // Save AUTHOR profile data if user is an author
        if ($user->hasRole('author')) {
            $user->authorProfile()->updateOrCreate(
                ['user_id' => $user->id],
                $request->only(['affiliation', 'contact_no', 'orcid_id', 'biography', 'address'])
            );
        }

        // Save REVIEWER profile and expertise data if user is a reviewer
        if ($user->hasRole('reviewer')) {
            $user->reviewerProfile()->updateOrCreate(
                ['user_id' => $user->id],
                $request->only(['contact_number', 'orcid', 'address', 'subject'])
            );

            $user->subjectAreas()->sync($request->input('subject_areas', []));
            
            // Sync reviewer expertise keywords
            $user->reviewerExpertises()->delete();
            if ($request->has('expertise') && is_array($request->expertise)) {
                foreach ($request->expertise as $keyword) {
                    if (!empty(trim($keyword))) {
                        $user->reviewerExpertises()->create(['keyword' => trim($keyword)]);
                    }
                }
            }
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}