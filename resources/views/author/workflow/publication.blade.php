<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Publication: ') }} {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    @php
        $issue = $manuscript->publicationIssue;
        $finalProofFile = $manuscript->getLatestFile('final_proof');
        $isPublished = $issue && $issue->isPublished();
    @endphp

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full">

        <a href="{{ route('author.journals.manuscripts', $manuscript->journal_id) }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>

        <div class="space-y-6">

            <!-- ================= AUTHOR TRACKER COMPONENT ================= -->
            <x-author-tracker :manuscript="$manuscript" :viewingStage="$stage ?? null" />
            <!-- ================= END TRACKER ================= -->

            <!-- Status Banner -->
            @if($isPublished)
                <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center space-x-3 text-emerald-800 text-sm font-medium shadow-sm">
                    <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Congratulations — your manuscript has been published in <strong>{{ $issue->label() }}</strong>.</span>
                </div>
            @elseif($issue)
                <div class="p-4 bg-amber-50 border border-amber-200 rounded-xl flex items-center space-x-3 text-amber-800 text-sm font-medium shadow-sm">
                    <svg class="w-5 h-5 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Your manuscript has been scheduled into <strong>{{ $issue->label() }}</strong>, which is still being assembled. You'll be notified once it's published.</span>
                </div>
            @else
                <div class="p-4 bg-sky-50 border border-sky-200 rounded-xl flex items-center space-x-3 text-sky-800 text-sm font-medium shadow-sm">
                    <svg class="w-5 h-5 text-sky-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Production is complete. Your manuscript is awaiting assignment to a publication issue — DOI, volume/issue, and page numbers will appear here once that happens.</span>
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- LEFT -->
                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 {{ $isPublished ? 'border-l-4 border-emerald-600' : '' }}">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Published File</h3>
                            <p class="text-xs text-gray-500">The final camera-ready version of your manuscript.</p>
                        </div>

                        @if($finalProofFile)
                            <div class="p-4 border border-gray-200 rounded-lg flex items-center justify-between bg-gray-50/50">
                                <div class="flex items-center space-x-3">
                                    <div class="text-emerald-600">
                                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                    </div>
                                    <div>
                                        <a href="{{ route('manuscripts.preview', [$manuscript->id, $finalProofFile->id]) }}" class="font-semibold text-indigo-600 hover:text-indigo-900 text-sm hover:underline">
                                            {{ $finalProofFile->original_name ?: basename($finalProofFile->file_path) }}
                                        </a>
                                        <p class="text-xs text-gray-500 mt-0.5">v{{ $finalProofFile->version ?? 1 }}</p>
                                    </div>
                                </div>
                                <a href="{{ Storage::url($finalProofFile->file_path) }}" target="_blank" class="text-gray-400 hover:text-emerald-600" title="Download File">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                </a>
                            </div>
                        @else
                            <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed">
                                No final proof file found for this manuscript.
                            </div>
                        @endif
                    </div>
                </div>

                <!-- RIGHT: publication details -->
                <div>
                    <div class="space-y-6 sticky top-6">
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Publication Details</h3>
                            </div>

                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-2">
                                <div class="flex justify-between">
                                    <span class="font-bold text-gray-900 uppercase tracking-wide">DOI</span>
                                    <span>
                                        @if($manuscript->doi)
                                            <a href="https://doi.org/{{ $manuscript->doi }}" target="_blank" class="text-indigo-600 hover:underline">{{ $manuscript->doi }}</a>
                                        @else
                                            —
                                        @endif
                                    </span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-bold text-gray-900 uppercase tracking-wide">Volume</span>
                                    <span>{{ $manuscript->volume ?? '—' }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-bold text-gray-900 uppercase tracking-wide">Issue</span>
                                    <span>{{ $manuscript->issue_number ?? '—' }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-bold text-gray-900 uppercase tracking-wide">Pages</span>
                                    <span>
                                        @if($manuscript->starting_page && $manuscript->ending_page)
                                            {{ $manuscript->starting_page }}–{{ $manuscript->ending_page }}
                                        @else
                                            {{ $manuscript->starting_page ?? '—' }}
                                        @endif
                                    </span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-bold text-gray-900 uppercase tracking-wide">Published</span>
                                    <span>{{ $manuscript->published_at ? \Carbon\Carbon::parse($manuscript->published_at)->format('M d, Y') : '—' }}</span>
                                </div>
                            </div>

                            <div class="p-3 rounded-xl border text-xs {{ $isPublished ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-gray-50 border-gray-200 text-gray-500' }}">
                                @if($isPublished)
                                    ✅ Published
                                @elseif($issue)
                                    ⏳ Scheduled — issue not yet released
                                @else
                                    ⏳ Awaiting issue assignment
                                @endif
                            </div>
                        </div>

                        @if($isPublished)
                            <div class="bg-white p-6 shadow sm:rounded-lg space-y-3">
                                <div class="flex items-center justify-between border-b pb-3">
                                    <h3 class="text-lg font-bold text-gray-900">How to Cite</h3>
                                    <button type="button" onclick="copyAuthorCitation(this)"
                                        class="text-xs font-semibold text-[#11244E] hover:underline cursor-pointer">
                                        Copy
                                    </button>
                                </div>
                                <p id="author-citation-text" class="text-xs text-gray-600 leading-relaxed">
                                    {{ $manuscript->citation }}
                                </p>
                            </div>
                        @endif
                    </div>
                </div>

            </div>
        </div>

    </div>

    @if($isPublished)
        <script>
            function copyAuthorCitation(button) {
                const text = document.getElementById('author-citation-text').innerText;
                navigator.clipboard.writeText(text).then(function() {
                    const original = button.innerText;
                    button.innerText = 'Copied!';
                    setTimeout(function() { button.innerText = original; }, 1200);
                });
            }
        </script>
    @endif
</x-app-layout>