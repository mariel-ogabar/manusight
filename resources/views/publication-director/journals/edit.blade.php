<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Journal') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-6xl mx-auto w-full">
            
            <a href="{{ route('publication-director.dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Back to Dashboard
            </a>

            <div class="bg-white p-8 rounded shadow">
                <h2 class="text-2xl font-bold mb-6">Edit Journal</h2>

            <form
                action="{{ route('publication-director.journals.update', $journal) }}"
                method="POST"
                enctype="multipart/form-data"
            >
                @csrf
                @method('PUT')

                <div class="border-b border-gray-200 mb-6">
                    <nav class="flex gap-8" aria-label="Journal Details">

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

                <div id="content-configuration" class="journal-tab-content">
                    <div class="grid grid-cols-3 gap-8">

                        <div class="col-span-2 space-y-4">

                            <div>
                                <label class="block font-medium text-gray-700 mb-1">
                                    Journal Title *
                                </label>

                                <input
                                    type="text"
                                    name="title"
                                    value="{{ old('title', $journal->title) }}"
                                    class="w-full border p-2 rounded"
                                    required
                                >
                            </div>

                            <div class="grid grid-cols-2 gap-4">

                                <div>
                                    <label class="block font-medium text-gray-700 mb-1">
                                        Abbreviation *
                                    </label>

                                    <input
                                        type="text"
                                        name="abbreviation"
                                        value="{{ old('abbreviation', $journal->abbreviation) }}"
                                        class="w-full border p-2 rounded"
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
                                        class="w-full border p-2 rounded"
                                        required
                                    >
                                </div>

                            </div>

                            <div class="grid grid-cols-2 gap-4">

                                <div>
                                    <label class="block font-medium text-gray-700 mb-1">
                                        Online ISSN
                                    </label>

                                    <input
                                        type="text"
                                        name="online_issn"
                                        value="{{ old('online_issn', $journal->online_issn) }}"
                                        class="w-full border p-2 rounded"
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
                                        class="w-full border p-2 rounded"
                                    >
                                </div>

                            </div>

                            <div class="border-t pt-4 mt-4">

                                <h3 class="font-bold text-lg mb-2">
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
                                            class="w-full border p-2 rounded"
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
                                            class="w-full border p-2 rounded"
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
                                            class="w-full border p-2 rounded"
                                            required
                                        >
                                    </div>

                                </div>

                            </div>

                            <div class="border-t pt-4 mt-4">
                                <h3 class="font-bold text-lg mb-2">Associated Subject Areas</h3>
                                <p class="text-xs text-gray-500 mb-3">Select the fields and disciplines covered by this journal.</p>
                                
                                <div class="border border-gray-200 rounded p-4 bg-gray-50 max-h-56 overflow-y-auto space-y-2">
                                    @forelse($subjectAreas as $area)
                                        <label class="flex items-center space-x-2 text-xs text-gray-700 cursor-pointer">
                                            <input type="checkbox" name="subject_areas[]" value="{{ $area->id }}" 
                                                {{ (is_array(old('subject_areas')) ? in_array($area->id, old('subject_areas')) : $journal->subjectAreas->contains($area->id)) ? 'checked' : '' }}
                                                class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                            <span class="font-medium">{{ $area->name }}</span>
                                        </label>
                                    @empty
                                        <p class="text-xs text-gray-400">No subject areas found. Please add in master list first.</p>
                                    @endforelse
                                </div>
                            </div>

                        </div>

                        <div class="col-span-1">

                            <label class="block text-center font-bold mb-2">
                                Journal Cover Image
                            </label>

                            <div
                                id="preview-container"
                                class="border-2 border-dashed border-gray-300 rounded p-4 text-center h-64 flex flex-col items-center justify-center relative overflow-hidden"
                            >

                                <img
                                    id="image-preview"
                                    src="{{ $journal->cover_image_path ? asset('storage/'.$journal->cover_image_path) : '#' }}"
                                    class="h-full object-cover {{ $journal->cover_image_path ? '' : 'hidden' }}"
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
                                    class="absolute inset-0 opacity-0 cursor-pointer"
                                >

                            </div>

                            <div class="mt-4 p-4 bg-gray-50 rounded border">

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

                                <p class="text-xs text-gray-500 mt-1">
                                    If checked, authors will be able to see this journal and submit manuscripts.
                                </p>

                            </div>

                            <div class="mt-4 p-4 bg-gray-50 rounded border space-y-4">

                                <h3 class="font-bold text-gray-700">
                                    Journal Settings
                                </h3>

                                <div>

                                    <label class="block font-medium text-gray-700 mb-1">
                                        Editor-in-Chief
                                    </label>

                                    <select
                                        name="eic_id"
                                        class="w-full border p-2 rounded"
                                    >

                                        <option value="">
                                            — Unassigned —
                                        </option>

                                        @foreach($eicUsers as $user)

                                            <option
                                                value="{{ $user->id }}"
                                                {{ old('eic_id', $journal->eic_id) == $user->id ? 'selected' : '' }}
                                            >
                                                {{ $user->first_name }} {{ $user->last_name }}
                                            </option>

                                        @endforeach

                                    </select>

                                </div>

                                <div>

                                    <label class="block font-medium text-gray-700 mb-1">
                                        TWG Coordinator
                                    </label>

                                    <select
                                        name="twg_coordinator_id"
                                        class="w-full border p-2 rounded"
                                    >

                                        <option value="">
                                            — Unassigned —
                                        </option>

                                        @foreach($twgUsers as $user)

                                            <option
                                                value="{{ $user->id }}"
                                                {{ old('twg_coordinator_id', $journal->twg_coordinator_id) == $user->id ? 'selected' : '' }}
                                            >
                                                {{ $user->first_name }} {{ $user->last_name }}
                                            </option>

                                        @endforeach

                                    </select>

                                </div>

                            </div>

                        </div>

                        <div class="col-span-3 space-y-4 mt-4">

                            <label class="block font-semibold">
                                Description *
                            </label>

                            <textarea
                                name="description"
                                rows="8"
                                class="w-full border p-2 rounded trumbowyg-editor"
                                required
                            >{{ old('description', $journal->description) }}</textarea>

                        </div>

                    </div>
                </div>

                <div
                    id="content-terms"
                    class="journal-tab-content hidden"
                >

                    <div class="space-y-4">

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
                                class="w-full border p-3 rounded trumbowyg-editor"
                            >{{ old('terms_and_publication_agreement', $journal->terms_and_publication_agreement) }}</textarea>

                        </div>

                    </div>

                </div>

                <div
                    id="content-guidelines"
                    class="journal-tab-content hidden"
                >

                    <div class="space-y-4">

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
                                class="w-full border p-3 rounded trumbowyg-editor"
                            >{{ old('reviewer_guidelines', $journal->reviewer_guidelines) }}</textarea>

                        </div>

                    </div>

                </div>

                <div class="flex justify-end gap-4 mt-8 pt-6 border-t">

                    <a
                        href="{{ route('publication-director.journals.index') }}"
                        class="bg-gray-300 px-6 py-2 rounded hover:bg-gray-400 transition"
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
</x-app-layout>

<script>
    document.getElementById('file-input').addEventListener('change', function(e) {
        const file = e.target.files[0];

        if (file) {
            const reader = new FileReader();

            reader.onload = function(event) {
                const img = document.getElementById('image-preview');

                img.src = event.target.result;
                img.classList.remove('hidden');

                document.getElementById('placeholder-text').classList.add('hidden');
            }

            reader.readAsDataURL(file);
        }
    });

    function showJournalTab(tab) {
        document.querySelectorAll('.journal-tab-content').forEach(function(content) {
            content.classList.add('hidden');
        });

        document.querySelectorAll('.journal-tab').forEach(function(button) {
            button.classList.remove(
                'border-blue-600',
                'text-blue-600'
            );

            button.classList.add(
                'border-transparent',
                'text-gray-500'
            );
        });

        const selectedContent = document.getElementById('content-' + tab);

        if (selectedContent) {
            selectedContent.classList.remove('hidden');
        }

        const selectedTab = document.getElementById('tab-' + tab);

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