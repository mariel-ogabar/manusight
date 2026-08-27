<?php

namespace App\Http\Requests;

use App\Models\JournalStaff;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JournalStaffRequest extends FormRequest
{
    /**
     * Authorization is handled in the controller via
     * $this->authorize('manageStaff', $journal), since the policy needs
     * the {journal} route parameter, not just the authenticated user.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', Rule::in(JournalStaff::ROLES)],

            // Which branch of store() to run: attach an existing user,
            // or invite a brand-new one via StaffInvitationService.
            'mode' => ['required', Rule::in(['existing', 'invite'])],

            // mode = existing
            'user_id' => ['required_if:mode,existing', 'nullable', 'exists:users,id'],

            // mode = invite
            'first_name' => ['required_if:mode,invite', 'nullable', 'string', 'max:100'],
            'middle_initial' => ['nullable', 'string', 'max:5'],
            'last_name' => ['required_if:mode,invite', 'nullable', 'string', 'max:100'],
            'email' => ['required_if:mode,invite', 'nullable', 'email', 'unique:users,email'],
        ];
    }
}