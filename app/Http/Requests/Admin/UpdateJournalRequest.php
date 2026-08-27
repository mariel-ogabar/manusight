<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateJournalRequest extends FormRequest
{
    /**
     * Only Publication Directors reach this request (route already gated
     * by the role:publication_director middleware), so we simply allow it.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'abbreviation' => 'required|string|max:100',
            'acronym' => 'required|string|max:20',
            'online_issn' => 'nullable|string|max:50',
            'print_issn' => 'nullable|string|max:50',
            'cover_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'description' => 'required|string',
            'ref_prefix' => 'required|string',
            'ref_year' => 'required|string',
            'ref_digits' => 'required|integer',
            'is_active' => 'boolean',
            'eic_id' => 'nullable|exists:users,id',
            'twg_coordinator_id' => 'nullable|exists:users,id',
            'terms_and_publication_agreement' => 'nullable|string',
            'reviewer_guidelines' => 'nullable|string',
        ];
    }
}
