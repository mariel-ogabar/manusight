<?php

namespace App\Http\Requests\Eic;

use Illuminate\Foundation\Http\FormRequest;

class UpdateJournalRequest extends FormRequest
{
    /**
     * Validation only — ownership (is this EIC's own journal?) is enforced
     * separately via JournalPolicy in the controller (see refactor step 5),
     * to keep "is the data well-formed" and "is this user allowed" as two
     * distinct concerns.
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
            'terms_and_publication_agreement' => 'nullable|string',
            'reviewer_guidelines' => 'nullable|string',
        ];
    }
}
