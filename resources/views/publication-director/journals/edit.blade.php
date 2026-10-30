<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Journal') }}
        </h2>
    </x-slot>

    <!-- Main Container Wrapper -->
    <div class="max-w-[1200px] mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 font-sans text-xs space-y-6">

        <!-- Header & Back Link Section -->
        <div>
            <a href="{{ route('publication-director.dashboard') }}" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-900 mb-2 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Back to Dashboard
            </a>
            <h1 class="text-xl font-bold text-[#11244E]">Edit Journal</h1>
            <p class="text-xs text-gray-600 mt-0.5">Update journal configuration, terms, and guidelines for publication management.</p>
        </div>

        <div class="space-y-6">

            <!-- Validation Errors Banner -->
            @if ($errors->any())
                <div class="p-4 bg-red-50 border border-red-200 rounded-xl text-red-700 text-xs font-medium space-y-1">
                    <p class="font-bold">Please fix the following errors before submitting:</p>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Tabbed Container Card & Navigation -->
            <div class="bg-white rounded-2xl shadow-xs border border-gray-200 p-6 space-y-5">
                <div class="border-b border-gray-200 pb-3">
                    <nav class="flex gap-8" aria-label="Journal Details">
                        <button
                            type="button"
                            onclick="showJournalTab('configuration')"
                            id="tab-configuration"
                            class="journal-tab py-2 border-b-2 border-[#11244E] text-[#11244E] text-xs font-semibold transition cursor-pointer"
                        >
                            Journal Configuration
                        </button>
                        <button
                            type="button"
                            onclick="showJournalTab('terms')"
                            id="tab-terms"
                            class="journal-tab py-2 border-b-2 border-transparent text-gray-500 hover:text-gray-700 text-xs font-semibold transition cursor-pointer"
                        >
                            Terms and Publication Agreement
                        </button>
                        <button
                            type="button"
                            onclick="showJournalTab('guidelines')"
                            id="tab-guidelines"
                            class="journal-tab py-2 border-b-2 border-transparent text-gray-500 hover:text-gray-700 text-xs font-semibold transition cursor-pointer"
                        >
                            Reviewer Guidelines
                        </button>
                    </nav>
                </div>

                <form
                    action="{{ route('publication-director.journals.update', $journal) }}"
                    method="POST"
                    enctype="multipart/form-data"
                    class="space-y-6"
                >
                    @csrf
                    @method('PUT')

                    <!-- ===================================================== -->
                    <!-- JOURNAL CONFIGURATION -->
                    <!-- ===================================================== -->
                    <div id="content-configuration" class="journal-tab-content space-y-5">
                        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

                            <!-- LEFT COLUMN (Span 2) -->
                            <div class="lg:col-span-2 space-y-4">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                        Journal Title *
                                    </label>
                                    <input
                                        type="text"
                                        name="title"
                                        value="{{ old('title', $journal->title) }}"
                                        class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]"
                                        required
                                    >
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                            Abbreviation *
                                        </label>
                                        <input
                                            type="text"
                                            name="abbreviation"
                                            value="{{ old('abbreviation', $journal->abbreviation) }}"
                                            class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]"
                                            required
                                        >
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                            Acronym *
                                        </label>
                                        <input
                                            type="text"
                                            name="acronym"
                                            value="{{ old('acronym', $journal->acronym) }}"
                                            class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]"
                                            required
                                        >
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                            Online ISSN
                                        </label>
                                        <input
                                            type="text"
                                            name="online_issn"
                                            value="{{ old('online_issn', $journal->online_issn) }}"
                                            class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]"
                                        >
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                            Print ISSN
                                        </label>
                                        <input
                                            type="text"
                                            name="print_issn"
                                            value="{{ old('print_issn', $journal->print_issn) }}"
                                            class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]"
                                        >
                                    </div>
                                </div>

                                <div class="border-t border-gray-100 pt-5 mt-6 space-y-4">
                                    <div>
                                        <h3 class="text-sm font-bold text-[#11244E]">
                                            Article Configuration *
                                        </h3>
                                        <p class="text-xs text-gray-500 mt-0.5">
                                            Configure reference prefixes, year settings, and identifier digit structures for manuscripts.
                                        </p>
                                    </div>

                                    <!-- Reminder Banner -->
                                    <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl text-amber-800 text-xs flex items-start space-x-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-amber-600 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>
                                            <strong>Locked Setting:</strong> These article configuration settings (Prefix, Year, and Digits) are permanent and <strong>cannot be changed</strong> once the journal has been created to maintain reference numbering integrity.
                                        </span>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                        <!-- Prefix -->
                                        <div>
                                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                                Prefix * <span class="text-gray-400 font-normal">(e.g., JHD)</span>
                                            </label>
                                            <input
                                                type="text"
                                                value="{{ $journal->ref_prefix }}"
                                                class="w-full rounded-xl border-gray-200 bg-gray-100 text-gray-500 text-xs shadow-xs cursor-not-allowed"
                                                disabled
                                            >
                                            <!-- Hidden input para maipasa pa rin ang value sa backend update -->
                                            <input type="hidden" name="ref_prefix" value="{{ $journal->ref_prefix }}">
                                            <p class="text-[10px] text-gray-400 mt-1">Journal abbreviation code.</p>
                                        </div>

                                        <!-- Year -->
                                        <div>
                                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                                Year * <span class="text-gray-400 font-normal">(e.g., 2026)</span>
                                            </label>
                                            <input
                                                type="text"
                                                value="{{ $journal->ref_year }}"
                                                class="w-full rounded-xl border-gray-200 bg-gray-100 text-gray-500 text-xs shadow-xs cursor-not-allowed"
                                                disabled
                                            >
                                            <input type="hidden" name="ref_year" value="{{ $journal->ref_year }}">
                                            <p class="text-[10px] text-gray-400 mt-1">Publication year setting.</p>
                                        </div>

                                        <!-- Digits -->
                                        <div>
                                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                                Digits * <span class="text-gray-400 font-normal">(e.g., 3)</span>
                                            </label>
                                            <input
                                            type="number"
                                                value="{{ $journal->ref_digits }}"
                                                class="w-full rounded-xl border-gray-200 bg-gray-100 text-gray-500 text-xs shadow-xs cursor-not-allowed"
                                                disabled
                                            >
                                            <input type="hidden" name="ref_digits" value="{{ $journal->ref_digits }}">
                                            <p class="text-[10px] text-gray-400 mt-1">Result format: {{ $journal->ref_prefix }}-{{ $journal->ref_year }}-0<strong>01</strong></p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Associated Subject Areas -->
                                <div class="border-t border-gray-100 pt-5 mt-6 space-y-3">
                                    <h3 class="text-sm font-bold text-[#11244E]">Associated Subject Areas</h3>
                                    <p class="text-xs text-gray-500">Select the fields and disciplines covered by this journal.</p>
                                    
                                    <div class="border border-gray-200 rounded-xl p-4 bg-gray-50 max-h-56 overflow-y-auto space-y-2">
                                        @forelse($subjectAreas as $area)
                                            <label class="flex items-center space-x-2 text-xs text-gray-700 cursor-pointer">
                                                <input type="checkbox" name="subject_areas[]" value="{{ $area->id }}" 
                                                    {{ (is_array(old('subject_areas')) ? in_array($area->id, old('subject_areas')) : $journal->subjectAreas->contains($area->id)) ? 'checked' : '' }}
                                                    class="rounded border-gray-300 text-[#11244E] focus:ring-[#11244E]">
                                                <span class="font-medium">{{ $area->name }}</span>
                                            </label>
                                        @empty
                                            <p class="text-xs text-gray-400">No subject areas found. Please add in master list first.</p>
                                        @endforelse
                                    </div>
                                </div>
                            </div><!-- End of Left Column -->

                            <!-- RIGHT COLUMN: Journal Cover Image, Settings & Open Checkbox (Span 1) -->
                            <div class="lg:col-span-1 space-y-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5 text-center">
                                    Journal Cover Image
                                </label>

                                @if ($errors->has('cover_image'))
                                    <div class="p-3 bg-red-50 border border-red-200 rounded-xl text-red-700 text-xs font-medium">
                                        {{ $errors->first('cover_image') }}
                                    </div>
                                @endif

                                <div
                                    id="preview-container"
                                    class="border-2 border-dashed border-[#11244E]/40 rounded-2xl p-4 text-center h-64 flex flex-col items-center justify-center relative overflow-hidden hover:border-[#11244E] bg-blue-50/20 transition cursor-pointer shadow-xs group"
                                >
                                    <img
                                        id="image-preview"
                                        src="{{ $journal->cover_image_path ? asset('storage/'.$journal->cover_image_path) : '#' }}"
                                        class="h-full max-w-full object-contain {{ $journal->cover_image_path ? '' : 'hidden' }}"
                                        alt="Journal Cover Preview"
                                    >

                                    <div id="placeholder-content" class="flex flex-col items-center justify-center space-y-2 {{ $journal->cover_image_path ? 'hidden' : '' }}">
                                        <div class="w-10 h-10 rounded-full bg-[#11244E]/10 flex items-center justify-center text-[#11244E] group-hover:scale-110 transition-transform">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                            </svg>
                                        </div>
                                        <span class="text-xs font-semibold text-[#11244E]">
                                            Click to upload or drag image
                                        </span>
                                    </div>

                                    <input
                                        type="file"
                                        name="cover_image"
                                        id="file-input"
                                        accept="image/jpeg,image/png,image/jpg"
                                        class="absolute inset-0 opacity-0 cursor-pointer"
                                    >
                                </div>

                                <p class="text-xs text-gray-500 text-center mt-1.5">
                                    JPG, JPEG, or PNG. Maximum size: 2MB.
                                </p>

                                <!-- Open Journal for Submissions Checkbox -->
                                <div class="py-3 px-4 bg-blue-50/60 rounded-2xl border border-blue-200 shadow-sm space-y-1 mt-4">
                                    <label class="flex items-center space-x-3 cursor-pointer">
                                        <input
                                            type="checkbox"
                                            name="is_active"
                                            value="1"
                                            {{ old('is_active', $journal->is_active ?? true) ? 'checked' : '' }}
                                            class="form-checkbox h-4 w-4 rounded text-[#11244E] focus:ring-[#11244E] border-gray-300 cursor-pointer"
                                        >
                                        <span class="text-xs font-bold text-[#11244E]">
                                            Open Journal for Submissions
                                        </span>
                                    </label>
                                    <p class="text-[11px] text-blue-900/80 leading-relaxed pl-7">
                                        If checked, authors will be able to see this journal and submit manuscripts.
                                    </p>
                                </div>

                                <!-- Journal Settings (EIC & TWG Coordinator) -->
                                <div class="p-4 bg-gray-50 rounded-2xl border border-gray-200 space-y-4 mt-4">
                                    <h3 class="font-bold text-xs text-gray-700">Journal Settings</h3>
                                
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">Editor-in-Chief</label>
                                        <select name="eic_id" class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]">
                                            <option value="">— Unassigned —</option>
                                            @foreach($eicUsers as $user)
                                                <option value="{{ $user->id }}" {{ old('eic_id', $journal->eic_id) == $user->id ? 'selected' : '' }}>
                                                    {{ $user->first_name }} {{ $user->last_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">TWG Coordinator</label>
                                        <select name="twg_coordinator_id" class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]">
                                            <option value="">— Unassigned —</option>
                                            @foreach($twgUsers as $user)
                                                <option value="{{ $user->id }}" {{ old('twg_coordinator_id', $journal->twg_coordinator_id) == $user->id ? 'selected' : '' }}>
                                                    {{ $user->first_name }} {{ $user->last_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div><!-- End of Right Column -->

                            <!-- FULL WIDTH ROW (Span 3) for Description -->
                            <div class="lg:col-span-3 space-y-1.5 mt-2">
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                    Description *
                                </label>
                                <textarea
                                    name="description"
                                    rows="8"
                                    class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E] trumbowyg-editor"
                                    required
                                >{{ old('description', $journal->description) }}</textarea>
                            </div>

                        </div>
                    </div>

                    <!-- ===================================================== -->
                    <!-- TERMS AND PUBLICATION AGREEMENT -->
                    <!-- ===================================================== -->
                    <div id="content-terms" class="journal-tab-content hidden space-y-4">
                        <div class="pb-3 border-b border-gray-100">
                            <h3 class="text-sm font-bold text-[#11244E]">
                                Terms and Publication Agreement
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Define the publication terms and agreement that authors must read and confirm before proceeding with the manuscript workflow.
                            </p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                Publication Terms and Agreement
                            </label>
                            <textarea
                                name="terms_and_publication_agreement"
                                rows="14"
                                class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E] trumbowyg-editor"
                            >{{ old('terms_and_publication_agreement', $journal->terms_and_publication_agreement) }}</textarea>
                        </div>
                    </div>

                    <!-- ===================================================== -->
                    <!-- REVIEWER GUIDELINES -->
                    <!-- ===================================================== -->
                    <div id="content-guidelines" class="journal-tab-content hidden space-y-4">
                        <div class="pb-3 border-b border-gray-100">
                            <h3 class="text-sm font-bold text-[#11244E]">
                                Reviewer Guidelines
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Define the guidelines and instructions that reviewers should follow when evaluating manuscripts.
                            </p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                Reviewer Guidelines and Instructions
                            </label>
                            <textarea
                                name="reviewer_guidelines"
                                rows="14"
                                class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E] trumbowyg-editor"
                            >{{ old('reviewer_guidelines', $journal->reviewer_guidelines) }}</textarea>
                        </div>
                    </div>

                    <!-- ===================================================== -->
                    <!-- ACTION BUTTONS -->
                    <!-- ===================================================== -->
                    <div class="flex justify-end gap-3 pt-6 border-t border-gray-200">
                        <a
                            href="{{ route('publication-director.journals.index') }}"
                            class="inline-flex items-center px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 text-xs font-semibold rounded-xl transition shadow-xs cursor-pointer"
                        >
                            Cancel
                        </a>
                        <button
                            type="submit"
                            class="inline-flex items-center px-4 py-2 bg-[#11244E] hover:bg-[#1E386B] text-white text-xs font-semibold rounded-xl transition shadow-xs cursor-pointer"
                        >
                            Update Journal
                        </button>
                    </div>

                </form>
            </div>

        </div>
    </div>

    <!-- Frontend Image Validation & Preview Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const fileInput = document.getElementById('file-input');

            if (fileInput) {
                fileInput.addEventListener('change', function (e) {
                    const file = e.target.files[0];
                    if (!file) return;

                    if (file.size > 2 * 1024 * 1024) {
                        alert('The cover image must not exceed 2MB in size.');
                        fileInput.value = '';
                        return;
                    }

                    const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
                    if (!allowedTypes.includes(file.type)) {
                        alert('The cover image must be a file of type: jpeg, png, jpg.');
                        fileInput.value = '';
                        return;
                    }

                    const reader = new FileReader();
                    reader.onload = function (event) {
                        const img = document.getElementById('image-preview');
                        const placeholderContent = document.getElementById('placeholder-content');

                        if (img) {
                            img.src = event.target.result;
                            img.classList.remove('hidden');
                        }

                        if (placeholderContent) {
                            placeholderContent.classList.add('hidden');
                        }
                    };
                    reader.readAsDataURL(file);
                });
            }
        });

        function showJournalTab(tab) {
            document.querySelectorAll('.journal-tab-content').forEach(function (content) {
                content.classList.add('hidden');
            });

            document.querySelectorAll('.journal-tab').forEach(function (button) {
                button.classList.remove('border-[#11244E]', 'text-[#11244E]');
                button.classList.add('border-transparent', 'text-gray-500');
            });

            const selectedContent = document.getElementById('content-' + tab);
            if (selectedContent) {
                selectedContent.classList.remove('hidden');
            }

            const selectedTab = document.getElementById('tab-' + tab);
            if (selectedTab) {
                selectedTab.classList.remove('border-transparent', 'text-gray-500');
                selectedTab.classList.add('border-[#11244E]', 'text-[#11244E]');
            }
        }
    </script>
</x-app-layout>