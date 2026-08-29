<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Journal') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-white p-8 rounded-lg shadow">

                <h2 class="text-2xl font-bold mb-6">
                    Edit Journal
                </h2>

                {{-- Validation Errors --}}
                @if ($errors->any())
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg">
                        <div class="font-semibold text-red-700 mb-2">
                            Please fix the following errors:
                        </div>

                        <ul class="list-disc list-inside text-sm text-red-600">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form
                    action="{{ route('eic.journals.update', $journal) }}"
                    method="POST"
                    enctype="multipart/form-data"
                >
                    @csrf
                    @method('PUT')

                    {{-- ===================================================== --}}
                    {{-- TABS --}}
                    {{-- ===================================================== --}}

                    <div class="border-b border-gray-200 mb-6">

                        <nav
                            class="flex gap-8"
                            aria-label="Journal Details"
                        >

                            <button
                                type="button"
                                onclick="showJournalTab('configuration')"
                                id="tab-configuration"
                                class="journal-tab py-3 border-b-2 border-blue-600 text-blue-600 text-sm font-semibold"
                            >
                                Journal Configuration
                            </button>

                            <button
                                type="button"
                                onclick="showJournalTab('terms')"
                                id="tab-terms"
                                class="journal-tab py-3 border-b-2 border-transparent text-gray-500 hover:text-gray-700 text-sm font-semibold"
                            >
                                Terms and Publication Agreement
                            </button>

                            <button
                                type="button"
                                onclick="showJournalTab('guidelines')"
                                id="tab-guidelines"
                                class="journal-tab py-3 border-b-2 border-transparent text-gray-500 hover:text-gray-700 text-sm font-semibold"
                            >
                                Reviewer Guidelines
                            </button>

                        </nav>

                    </div>


                    {{-- ===================================================== --}}
                    {{-- JOURNAL CONFIGURATION --}}
                    {{-- ===================================================== --}}

                    <div
                        id="content-configuration"
                        class="journal-tab-content"
                    >

                        <div class="grid grid-cols-3 gap-8">

                            {{-- LEFT COLUMN --}}
                            <div class="col-span-2 space-y-4">

                                {{-- Journal Title --}}
                                <div>

                                    <label class="block font-medium text-gray-700 mb-1">
                                        Journal Title *
                                    </label>

                                    <input
                                        type="text"
                                        name="title"
                                        value="{{ old('title', $journal->title) }}"
                                        class="w-full border border-gray-300 p-2 rounded focus:ring-blue-500 focus:border-blue-500"
                                        required
                                    >

                                </div>


                                {{-- Abbreviation / Acronym --}}
                                <div class="grid grid-cols-2 gap-4">

                                    <div>

                                        <label class="block font-medium text-gray-700 mb-1">
                                            Abbreviation *
                                        </label>

                                        <input
                                            type="text"
                                            name="abbreviation"
                                            value="{{ old('abbreviation', $journal->abbreviation) }}"
                                            class="w-full border border-gray-300 p-2 rounded focus:ring-blue-500 focus:border-blue-500"
                                            required
                                        >

                                    </div>


                                    <div>

                                        <label class="block font-medium text-gray-700 mb-1">
                                            Acronym *
                                        </label>

                                        <input
                                            type="text"
                                            name="acronym"
                                            value="{{ old('acronym', $journal->acronym) }}"
                                            class="w-full border border-gray-300 p-2 rounded focus:ring-blue-500 focus:border-blue-500"
                                            required
                                        >

                                    </div>

                                </div>


                                {{-- ISSN --}}
                                <div class="grid grid-cols-2 gap-4">

                                    <div>

                                        <label class="block font-medium text-gray-700 mb-1">
                                            Online ISSN
                                        </label>

                                        <input
                                            type="text"
                                            name="online_issn"
                                            value="{{ old('online_issn', $journal->online_issn) }}"
                                            class="w-full border border-gray-300 p-2 rounded focus:ring-blue-500 focus:border-blue-500"
                                        >

                                    </div>


                                    <div>

                                        <label class="block font-medium text-gray-700 mb-1">
                                            Print ISSN
                                        </label>

                                        <input
                                            type="text"
                                            name="print_issn"
                                            value="{{ old('print_issn', $journal->print_issn) }}"
                                            class="w-full border border-gray-300 p-2 rounded focus:ring-blue-500 focus:border-blue-500"
                                        >

                                    </div>

                                </div>


                                {{-- Article Configuration --}}
                                <div class="border-t pt-4 mt-6">

                                    <h3 class="font-bold text-lg mb-4">
                                        Article Configuration
                                    </h3>

                                    <div class="grid grid-cols-3 gap-4">

                                        <div>

                                            <label class="block font-medium text-gray-700 mb-1">
                                                Prefix
                                            </label>

                                            <input
                                                type="text"
                                                name="ref_prefix"
                                                value="{{ old('ref_prefix', $journal->ref_prefix) }}"
                                                class="w-full border border-gray-300 p-2 rounded focus:ring-blue-500 focus:border-blue-500"
                                                required
                                            >

                                        </div>


                                        <div>

                                            <label class="block font-medium text-gray-700 mb-1">
                                                Year
                                            </label>

                                            <input
                                                type="text"
                                                name="ref_year"
                                                value="{{ old('ref_year', $journal->ref_year) }}"
                                                class="w-full border border-gray-300 p-2 rounded focus:ring-blue-500 focus:border-blue-500"
                                                required
                                            >

                                        </div>


                                        <div>

                                            <label class="block font-medium text-gray-700 mb-1">
                                                Digits
                                            </label>

                                            <input
                                                type="number"
                                                name="ref_digits"
                                                value="{{ old('ref_digits', $journal->ref_digits) }}"
                                                class="w-full border border-gray-300 p-2 rounded focus:ring-blue-500 focus:border-blue-500"
                                                min="1"
                                                required
                                            >

                                        </div>

                                    </div>

                                </div>

                            </div>


                            {{-- RIGHT COLUMN --}}
                            <div class="col-span-1">

                                {{-- Cover Image --}}
                                <label class="block text-center font-bold mb-2">
                                    Journal Cover Image
                                </label>

                                <div
                                    id="preview-container"
                                    class="border-2 border-dashed border-gray-300 rounded-lg p-4 text-center h-64 flex flex-col items-center justify-center relative overflow-hidden hover:border-blue-400 transition"
                                >

                                    <img
                                        id="image-preview"
                                        src="{{ $journal->cover_image_path ? asset('storage/' . $journal->cover_image_path) : '#' }}"
                                        class="h-full max-w-full object-contain {{ $journal->cover_image_path ? '' : 'hidden' }}"
                                        alt="Journal Cover Preview"
                                    >

                                    <span
                                        id="placeholder-text"
                                        class="text-xs text-gray-400 {{ $journal->cover_image_path ? 'hidden' : '' }}"
                                    >
                                        Click to upload or drag image
                                    </span>

                                    <input
                                        type="file"
                                        name="cover_image"
                                        id="file-input"
                                        accept="image/jpeg,image/png"
                                        class="absolute inset-0 opacity-0 cursor-pointer"
                                    >

                                </div>

                                <p class="text-xs text-gray-500 mt-2 text-center">
                                    JPG, JPEG, or PNG. Maximum size: 2MB.
                                </p>


                                {{-- Submission Status --}}
                                <div class="mt-5 p-4 bg-gray-50 rounded-lg border">

                                    <label class="flex items-center space-x-3">

                                        <input
                                            type="checkbox"
                                            name="is_active"
                                            value="1"
                                            {{ old('is_active', $journal->is_active ?? false) ? 'checked' : '' }}
                                            class="form-checkbox h-5 w-5 text-blue-600"
                                        >

                                        <span class="font-bold text-gray-700">
                                            Open Journal for Submissions
                                        </span>

                                    </label>

                                    <p class="text-xs text-gray-500 mt-2">
                                        If checked, authors will be able to see this journal and submit manuscripts.
                                    </p>

                                </div>

                            </div>


                            {{-- DESCRIPTION --}}
                            <div class="col-span-3 space-y-2 mt-2">

                                <label class="block font-semibold text-gray-700">
                                    Description *
                                </label>

                                <textarea
                                    name="description"
                                    rows="8"
                                    class="w-full border border-gray-300 p-3 rounded focus:ring-blue-500 focus:border-blue-500 trumbowyg-editor"
                                    required
                                >{{ old('description', $journal->description) }}</textarea>

                            </div>

                        </div>

                    </div>


                    {{-- ===================================================== --}}
                    {{-- TERMS AND PUBLICATION AGREEMENT --}}
                    {{-- ===================================================== --}}

                    <div
                        id="content-terms"
                        class="journal-tab-content hidden"
                    >

                        <div class="space-y-5">

                            <div>

                                <h3 class="text-lg font-bold text-gray-800">
                                    Terms and Publication Agreement
                                </h3>

                                <p class="text-sm text-gray-500 mt-1">
                                    Define the publication terms and agreement that authors must read and confirm before proceeding with the manuscript workflow.
                                </p>

                            </div>


                            <div>

                                <label class="block font-medium text-gray-700 mb-2">
                                    Publication Terms and Agreement
                                </label>

                                <textarea
                                    name="terms_and_publication_agreement"
                                    rows="14"
                                    class="w-full border border-gray-300 p-3 rounded focus:ring-blue-500 focus:border-blue-500 trumbowyg-editor"
                                >{{ old('terms_and_publication_agreement', $journal->terms_and_publication_agreement) }}</textarea>

                            </div>

                        </div>

                    </div>


                    {{-- ===================================================== --}}
                    {{-- REVIEWER GUIDELINES --}}
                    {{-- ===================================================== --}}

                    <div
                        id="content-guidelines"
                        class="journal-tab-content hidden"
                    >

                        <div class="space-y-5">

                            <div>

                                <h3 class="text-lg font-bold text-gray-800">
                                    Reviewer Guidelines
                                </h3>

                                <p class="text-sm text-gray-500 mt-1">
                                    Define the guidelines and instructions that reviewers should follow when evaluating manuscripts.
                                </p>

                            </div>


                            <div>

                                <label class="block font-medium text-gray-700 mb-2">
                                    Reviewer Guidelines and Instructions
                                </label>

                                <textarea
                                    name="reviewer_guidelines"
                                    rows="14"
                                    class="w-full border border-gray-300 p-3 rounded focus:ring-blue-500 focus:border-blue-500 trumbowyg-editor"
                                >{{ old('reviewer_guidelines', $journal->reviewer_guidelines) }}</textarea>

                            </div>

                        </div>

                    </div>


                    {{-- ===================================================== --}}
                    {{-- ACTION BUTTONS --}}
                    {{-- ===================================================== --}}

                    <div class="flex justify-end gap-4 mt-8 pt-6 border-t">

                        <a
                            href="{{ route('eic.journals.index') }}"
                            class="bg-gray-300 text-gray-800 px-6 py-2 rounded hover:bg-gray-400 transition"
                        >
                            Cancel
                        </a>

                        <button
                            type="submit"
                            class="bg-blue-600 text-white px-8 py-2 rounded hover:bg-blue-700 transition"
                        >
                            Update Journal
                        </button>

                    </div>

                </form>

            </div>

        </div>
    </div>


    {{-- ========================================================= --}}
    {{-- JAVASCRIPT --}}
    {{-- ========================================================= --}}

    <script>

        document.addEventListener('DOMContentLoaded', function () {

            const fileInput = document.getElementById('file-input');

            if (fileInput) {

                fileInput.addEventListener('change', function (e) {

                    const file = e.target.files[0];

                    if (!file) {
                        return;
                    }

                    const reader = new FileReader();

                    reader.onload = function (event) {

                        const img = document.getElementById('image-preview');
                        const placeholder = document.getElementById('placeholder-text');

                        if (img) {
                            img.src = event.target.result;
                            img.classList.remove('hidden');
                        }

                        if (placeholder) {
                            placeholder.classList.add('hidden');
                        }

                    };

                    reader.readAsDataURL(file);

                });

            }

        });


        function showJournalTab(tab) {

            // Hide all tab content
            document
                .querySelectorAll('.journal-tab-content')
                .forEach(function (content) {

                    content.classList.add('hidden');

                });


            // Reset all tabs
            document
                .querySelectorAll('.journal-tab')
                .forEach(function (button) {

                    button.classList.remove(
                        'border-blue-600',
                        'text-blue-600'
                    );

                    button.classList.add(
                        'border-transparent',
                        'text-gray-500'
                    );

                });


            // Show selected content
            const selectedContent =
                document.getElementById('content-' + tab);

            if (selectedContent) {

                selectedContent.classList.remove('hidden');

            }


            // Activate selected tab
            const selectedTab =
                document.getElementById('tab-' + tab);

            if (selectedTab) {

                selectedTab.classList.remove(
                    'border-transparent',
                    'text-gray-500'
                );

                selectedTab.classList.add(
                    'border-blue-600',
                    'text-blue-600'
                );

            }

        }

    </script>

</x-app-layout>