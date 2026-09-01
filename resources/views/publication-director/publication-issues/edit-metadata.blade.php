<x-app-layout>
    @php
        $issue = $manuscript->publicationIssue;
        $isPublished = $issue?->isPublished() ?? false;
        $finalProofFile = $manuscript->getLatestFile('final_proof');
    @endphp

    <div class="py-6 px-4 sm:px-6 lg:px-8 max-w-3xl mx-auto w-full">

        @if($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl relative shadow-sm mb-6">
                <ul class="list-disc list-inside text-xs">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mb-6 text-left">
            @if($issue)
                <a href="{{ route('publication-director.publication-issues.published', $issue->journal) }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-2">
                    ← Back to Published Manuscripts
                </a>
            @endif
            <h1 class="text-3xl font-bold text-[#11244E]">Publication Details</h1>
            <p class="text-gray-500 mt-1 text-sm">
                {{ $manuscript->reference_no }} — {{ $manuscript->title }}
            </p>
        </div>

        @if($isPublished)
            <div class="p-4 bg-amber-50 border border-amber-200 rounded-xl text-amber-800 text-xs font-medium shadow-sm mb-6">
                This manuscript is already published in {{ $issue->label() }}. Any change here is a correction to
                live, citable metadata — the author will be notified, and a reason is required.
            </div>
        @endif

        @if($finalProofFile)
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 mb-6 flex items-center justify-between">
                <div class="flex items-center gap-2 text-sm text-gray-700">
                    <span class="font-semibold text-gray-900">{{ $finalProofFile->original_name ?: basename($finalProofFile->file_path) }}</span>
                    <span class="text-gray-400 text-xs">v{{ $finalProofFile->version ?? 1 }}</span>
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('manuscripts.preview', [$manuscript->id, $finalProofFile->id]) }}?back={{ urlencode($issue ? route('publication-director.publication-issues.published', $issue->journal) : route('publication-director.publication-issues.index')) }}" target="_blank"
                        class="text-gray-400 hover:text-indigo-600 transition" title="Preview File">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                    </a>
                    <a href="{{ Storage::url($finalProofFile->file_path) }}" download
                        class="text-gray-400 hover:text-gray-600 transition" title="Download File">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    </a>
                </div>
            </div>
        @endif

        @if($manuscript->ai_declaration)
            <div class="bg-gray-50 border border-gray-200 rounded-xl p-4 mb-6">
                <span class="block text-xs font-semibold text-gray-700 mb-1">AI Declaration Statement <span class="text-gray-400 font-normal">(submitted by author, read-only)</span></span>
                <p class="text-sm text-gray-600 leading-relaxed whitespace-pre-line">{{ $manuscript->ai_declaration }}</p>
            </div>
        @endif

        @if($manuscript->acknowledgement)
            <div class="bg-gray-50 border border-gray-200 rounded-xl p-4 mb-6">
                <span class="block text-xs font-semibold text-gray-700 mb-1">Acknowledgement <span class="text-gray-400 font-normal">(submitted by author, read-only)</span></span>
                <p class="text-sm text-gray-600 leading-relaxed whitespace-pre-line">{{ $manuscript->acknowledgement }}</p>
            </div>
        @endif

        <form action="{{ route('publication-director.manuscripts.publication-details.update', $manuscript) }}" method="POST"
            class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">DOI</label>
                <input type="text" name="doi" value="{{ old('doi', $manuscript->doi) }}"
                    placeholder="e.g., 10.1234/journal.2026.1"
                    class="w-full text-sm rounded-lg border-gray-300 focus:border-[#11244E] focus:ring-[#11244E]">
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">
                    License <span class="text-red-500">*</span>
                    @unless($manuscript->license)
                        <span class="text-amber-600 font-normal normal-case">— required before this manuscript's issue can be published</span>
                    @endunless
                </label>
                <select name="license" class="w-full text-sm rounded-lg border-gray-300 focus:border-[#11244E] focus:ring-[#11244E]">
                    <option value="">— None —</option>
                    @foreach(\App\Http\Controllers\PublicationDirector\PublicationIssueController::LICENSES as $option)
                        <option value="{{ $option }}" @selected(old('license', $manuscript->license) === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Publication Issue</label>
                @if($issue)
                    <div class="flex items-center justify-between gap-3 w-full text-sm rounded-lg border border-gray-300 bg-gray-50 px-3 py-2">
                        <span class="text-gray-800 font-medium">{{ $issue->label() }}</span>
                        @unless($isPublished)
                            <a href="{{ route('publication-director.publication-issues.manage', $issue) }}"
                                class="text-xs font-semibold text-[#11244E] hover:underline flex-shrink-0">
                                Manage issue
                            </a>
                        @endunless
                    </div>
                    <p class="text-[11px] text-gray-400 mt-1">
                        Volume and issue number come from this manuscript's assigned issue.
                        To change them, detach and reattach the manuscript from a different issue.
                    </p>
                @else
                    <div class="w-full text-sm rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-gray-500">
                        Not yet assigned to a publication issue
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Starting Page</label>
                    <input type="number" min="1" name="starting_page" value="{{ old('starting_page', $manuscript->starting_page) }}"
                        class="w-full text-sm rounded-lg border-gray-300 focus:border-[#11244E] focus:ring-[#11244E]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Ending Page</label>
                    <input type="number" min="1" name="ending_page" value="{{ old('ending_page', $manuscript->ending_page) }}"
                        class="w-full text-sm rounded-lg border-gray-300 focus:border-[#11244E] focus:ring-[#11244E]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Published Date</label>
                    <input type="date" name="published_at" value="{{ old('published_at', $manuscript->published_at ? \Carbon\Carbon::parse($manuscript->published_at)->format('Y-m-d') : '') }}"
                        class="w-full text-sm rounded-lg border-gray-300 focus:border-[#11244E] focus:ring-[#11244E]">
                </div>
            </div>
            @error('ending_page')
                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
            @enderror

            @if($isPublished)
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Reason for correction <span class="text-red-500">*</span></label>
                    <textarea name="reason" rows="2" required
                        class="w-full text-sm rounded-lg border-gray-300 focus:border-[#11244E] focus:ring-[#11244E]"
                        placeholder="e.g., DOI was mistyped at publish time.">{{ old('reason') }}</textarea>
                </div>
            @endif

            <div class="flex justify-end gap-2 pt-2">
                <button type="submit"
                    class="px-4 py-2 text-xs font-semibold text-white bg-[#11244E] rounded-lg hover:bg-opacity-90 transition-colors cursor-pointer">
                    Save Changes
                </button>
            </div>
        </form>

    </div>
</x-app-layout>