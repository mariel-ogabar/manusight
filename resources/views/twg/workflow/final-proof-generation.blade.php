<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Final Proof Generation: ') }} {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full">

        <!-- Back to Dashboard -->
        <a href="{{ route('twg.dashboard') }}"
           class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">

            <svg xmlns="http://www.w3.org/2000/svg"
                 class="w-3.5 h-3.5 mr-1"
                 fill="none"
                 viewBox="0 0 24 24"
                 stroke="currentColor">

                <path stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M10 19l-7-7m0 0l7-7m-7 7h18" />

            </svg>

            Back to Dashboard
        </a>

        @php
            $isComplete = $manuscript->production_stage === 'ready_for_publication';

            $substageBadgeColors = match($finalProofSubstage) {
                'pending_author_review' => 'bg-amber-100 text-amber-800',
                'needs_correction'      => 'bg-red-100 text-red-700',
                'completed'             => 'bg-emerald-100 text-emerald-800',
                default                 => 'bg-gray-100 text-gray-700',
            };

            $statusBannerClasses = match(true) {
                $isComplete                                    => 'bg-emerald-50 border-emerald-200 text-emerald-800',
                $finalProofSubstage === 'needs_correction'      => 'bg-red-50 border-red-200 text-red-800',
                $finalProofSubstage === 'pending_author_review' => 'bg-amber-50 border-amber-200 text-amber-800',
                default                                         => 'bg-cyan-50 border-cyan-200 text-cyan-800',
            };

            $statusMessage = match(true) {
                $isComplete && $isCoordinator =>
                    'The Author approved the final proof. This manuscript has moved on to Ready for Publication.',
                $isComplete =>
                    'You approved the final proof. This manuscript is ready for publication.',

                $finalProofSubstage === 'needs_correction' && $isCoordinator =>
                    'The Author flagged the proof as needing correction. Check their notes below, then upload a corrected version.',
                $finalProofSubstage === 'needs_correction' =>
                    'Thanks — we\'ve recorded your correction request. A corrected proof will be uploaded shortly.',

                $finalProofSubstage === 'pending_author_review' && $isCoordinator =>
                    'The proof is with the Author for review. You\'ll be notified once they respond.',
                $finalProofSubstage === 'pending_author_review' =>
                    'A final proof is ready for your review. Please check it for typos or formatting issues.',

                $isCoordinator =>
                    'Typesetting is complete. Review the typeset manuscript below, then upload the camera-ready final proof for the Author\'s review.',
                default =>
                    'This manuscript is with the TWG Coordinator for final proof generation.',
            };
        @endphp

        <div class="space-y-6">
            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl text-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm">
                    {{ $errors->first() }}
                </div>
            @endif

            <!-- TWG TRACKER COMPONENT -->
            <x-twg-tracker
                :manuscript="$manuscript"
                :viewingStage="$stage"
            />

            @if($statusMessage)
                <div class="flex items-start gap-3 px-4 py-3 rounded-xl border text-sm font-medium {{ $statusBannerClasses }}">
                    <span class="mt-0.5">ℹ️</span>
                    <span>{{ $statusMessage }}</span>
                </div>
            @endif

            <!-- MAIN CONTENT -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- LEFT -->
                <div class="lg:col-span-2 space-y-6">

                    <!-- TYPESET FILE — the finished, approved layout this proof is generated from.
                         Only relevant before a final proof exists; once one has been uploaded,
                         the Final Proof card below is the source of truth. -->
                    @unless($finalProofFile)
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Approved Typeset Manuscript</h3>
                                <p class="text-xs text-gray-500">
                                    The finished layout from Typesetting &amp; Layout Review. Use this as the source for the camera-ready final proof.
                                </p>
                            </div>

                            @if($typesetFile)
                                <div class="p-4 border border-gray-200 rounded-lg flex items-center justify-between bg-gray-50/50">
                                    <div class="flex items-center space-x-3">
                                        <div class="text-indigo-600">
                                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        </div>
                                        <div>
                                            <div class="flex items-center space-x-2">
                                                <a href="{{ route('manuscripts.preview', [$manuscript->id, $typesetFile->id]) }}" class="font-semibold text-indigo-600 hover:text-indigo-900 text-sm hover:underline">
                                                    {{ $typesetFile->original_name ?: basename($typesetFile->file_path) }}
                                                </a>
                                                <span class="px-2 py-0.5 text-[10px] font-bold bg-gray-200 text-gray-700 rounded uppercase">typeset</span>
                                            </div>
                                            <p class="text-xs text-gray-500 mt-0.5">v{{ $typesetFile->version ?? 1 }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-1">
                                        <a href="{{ route('manuscripts.preview', [$manuscript->id, $typesetFile->id]) }}" class="text-gray-400 hover:text-indigo-600" title="Preview File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </a>
                                        <a href="{{ Storage::url($typesetFile->file_path) }}" target="_blank" class="text-gray-400 hover:text-indigo-600" title="Download File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                    </div>
                                </div>
                            @else
                                <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed">
                                    No typeset file found for this manuscript.
                                </div>
                            @endif
                        </div>
                    @endunless

                    <!-- FINAL PROOF — the Coordinator's generated camera-ready file, once it exists -->
                    @if($finalProofFile)
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 border-l-4 border-emerald-600">
                            <div class="border-b pb-3 flex items-center justify-between">
                                <div>
                                    <h3 class="text-lg font-bold text-gray-900">Final Proof</h3>
                                    <p class="text-xs text-gray-500">
                                        The camera-ready proof generated for this manuscript.
                                    </p>
                                </div>
                                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase {{ $substageBadgeColors }}">
                                    {{ $finalProofSubstageLabel }}
                                </span>
                            </div>

                            <div class="p-4 border border-gray-200 rounded-lg flex items-center justify-between bg-gray-50/50">
                                <div class="flex items-center space-x-3">
                                    <div class="text-emerald-600">
                                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                    </div>
                                    <div>
                                        <div class="flex items-center space-x-2">
                                            <a href="{{ route('manuscripts.preview', [$manuscript->id, $finalProofFile->id]) }}" class="font-semibold text-indigo-600 hover:text-indigo-900 text-sm hover:underline">
                                                {{ $finalProofFile->original_name ?: basename($finalProofFile->file_path) }}
                                            </a>
                                            <span class="px-2 py-0.5 text-[10px] font-bold bg-emerald-100 text-emerald-700 rounded uppercase">final proof</span>
                                        </div>
                                        <p class="text-xs text-gray-500 mt-0.5">v{{ $finalProofFile->version ?? 1 }}</p>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-1">
                                    <a href="{{ route('manuscripts.preview', [$manuscript->id, $finalProofFile->id]) }}" class="text-gray-400 hover:text-emerald-600" title="Preview File">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </a>
                                    <a href="{{ Storage::url($finalProofFile->file_path) }}" target="_blank" class="text-gray-400 hover:text-emerald-600" title="Download File">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    </a>
                                </div>
                            </div>

                            @if($manuscript->doi || $manuscript->volume || $manuscript->issue_number || $manuscript->starting_page || $manuscript->published_at)
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                                    @if($manuscript->doi)
                                        <div class="p-2 bg-gray-50 rounded-lg border border-gray-200">
                                            <span class="font-bold text-gray-500 uppercase block">DOI</span>
                                            <span class="text-gray-800">{{ $manuscript->doi }}</span>
                                        </div>
                                    @endif
                                    @if($manuscript->volume)
                                        <div class="p-2 bg-gray-50 rounded-lg border border-gray-200">
                                            <span class="font-bold text-gray-500 uppercase block">Volume</span>
                                            <span class="text-gray-800">{{ $manuscript->volume }}</span>
                                        </div>
                                    @endif
                                    @if($manuscript->issue_number)
                                        <div class="p-2 bg-gray-50 rounded-lg border border-gray-200">
                                            <span class="font-bold text-gray-500 uppercase block">Issue No.</span>
                                            <span class="text-gray-800">{{ $manuscript->issue_number }}</span>
                                        </div>
                                    @endif
                                    @if($manuscript->starting_page)
                                        <div class="p-2 bg-gray-50 rounded-lg border border-gray-200">
                                            <span class="font-bold text-gray-500 uppercase block">Pages</span>
                                            <span class="text-gray-800">{{ $manuscript->starting_page }}–{{ $manuscript->starting_page + ($manuscript->page_count ?? 1) - 1 }}</span>
                                        </div>
                                    @endif
                                    @if($manuscript->published_at)
                                        <div class="p-2 bg-gray-50 rounded-lg border border-gray-200">
                                            <span class="font-bold text-gray-500 uppercase block">Published</span>
                                            <span class="text-gray-800">{{ \Carbon\Carbon::parse($manuscript->published_at)->format('M d, Y') }}</span>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            @if($finalProofNote && !empty(trim($finalProofNote->remarks ?? '')))
                                <div>
                                    <span class="text-xs font-bold text-gray-500 uppercase">Coordinator's Notes:</span>
                                    <p class="text-sm text-gray-800 mt-1 bg-white p-3 rounded-lg border border-gray-200 whitespace-pre-line">{{ $finalProofNote->remarks }}</p>
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- COORDINATOR: GENERATE / RE-GENERATE FINAL PROOF -->
                    @if($isCoordinator && $manuscript->production_stage === 'final_proof_generation' && in_array($finalProofSubstage, [null, 'needs_correction'], true))
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 border-l-4 border-indigo-600">

                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">
                                    {{ $finalProofSubstage === 'needs_correction' ? 'Upload Corrected Proof' : 'Generate Final Proof' }}
                                </h3>
                                <p class="text-xs text-gray-500">
                                    Upload the camera-ready PDF. This sends it to the Author for their review — approval moves the manuscript to Ready for Publication.
                                </p>
                            </div>

                            <form method="POST"
                                  action="{{ route('twg.manuscripts.final-proof', $manuscript) }}"
                                  enctype="multipart/form-data"
                                  class="space-y-4">
                                @csrf

                                <div class="space-y-2">
                                    <label class="block text-xs font-bold text-gray-700 uppercase">
                                        Final Proof PDF <span class="text-red-500">*</span>
                                    </label>
                                    <input type="file" name="proof_file" accept=".pdf" required
                                        class="block w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100" />
                                </div>

                                @if($manuscript->journal?->online_issn || $manuscript->journal?->print_issn || $manuscript->page_count)
                                    <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-600">
                                        <span class="font-bold text-gray-500 uppercase block mb-1">Already on file — no need to retype</span>
                                        <div class="flex flex-wrap gap-x-5 gap-y-1">
                                            @if($manuscript->journal?->online_issn)
                                                <span>E-ISSN: <span class="font-semibold text-gray-800">{{ $manuscript->journal->online_issn }}</span></span>
                                            @endif
                                            @if($manuscript->journal?->print_issn)
                                                <span>P-ISSN: <span class="font-semibold text-gray-800">{{ $manuscript->journal->print_issn }}</span></span>
                                            @endif
                                            @if($manuscript->page_count)
                                                <span>Submitted length: <span class="font-semibold text-gray-800">{{ $manuscript->page_count }} pages</span>
                                                    <span class="text-gray-400">(check this still matches the uploaded proof — layout can shift page count)</span>
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                @endif

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div class="space-y-1">
                                        <label class="block text-xs font-bold text-gray-700 uppercase">DOI</label>
                                        <input type="text" name="doi" value="{{ old('doi', $manuscript->doi) }}"
                                            placeholder="{{ $manuscript->journal?->doi_prefix ? 'Leave blank to auto-generate' : '10.66206/eduheart.2026.332' }}"
                                            class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500" />
                                    </div>
                                    <div class="space-y-1">
                                        <label class="block text-xs font-bold text-gray-700 uppercase">Volume</label>
                                        <input type="text" name="volume" value="{{ old('volume', $manuscript->volume) }}"
                                            placeholder="3"
                                            class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500" />
                                    </div>
                                    <div class="space-y-1">
                                        <label class="block text-xs font-bold text-gray-700 uppercase">Issue No.</label>
                                        <input type="text" name="issue_number" value="{{ old('issue_number', $manuscript->issue_number) }}"
                                            placeholder="3"
                                            class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500" />
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div class="space-y-1">
                                        <label class="block text-xs font-bold text-gray-700 uppercase">Starting Page</label>
                                        <input type="number" min="1" name="starting_page" value="{{ old('starting_page', $manuscript->starting_page) }}"
                                            placeholder="e.g. 45"
                                            class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500" />
                                        <p class="text-[11px] text-gray-400">Where this article lands within the issue, not the article's own page count.</p>
                                    </div>
                                    <div class="space-y-1">
                                        <label class="block text-xs font-bold text-gray-700 uppercase">Publication Date</label>
                                        <input type="date" name="published_at" value="{{ old('published_at', optional($manuscript->published_at)->format('Y-m-d')) }}"
                                            class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500" />
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Notes (optional)</label>
                                    <textarea name="remarks" rows="3" maxlength="2000" class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500" placeholder="Any closing notes for the record..."></textarea>
                                </div>

                                <button type="submit"
                                    class="w-full py-3 px-4 bg-indigo-900 hover:bg-indigo-950 text-white rounded-xl font-bold text-sm shadow-sm transition">
                                    {{ $finalProofSubstage === 'needs_correction' ? 'Send Corrected Proof to Author' : 'Send Proof to Author for Review' }}
                                </button>
                            </form>

                        </div>
                    @endif

                    <!-- AUTHOR REVIEW HISTORY — visible to the Coordinator -->
                    @if($isCoordinator && $finalProofAuthorHistory->isNotEmpty())
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Author Review History</h3>
                                <p class="text-xs text-gray-500">
                                    The Author's past responses on the generated proof.
                                </p>
                            </div>

                            <div class="space-y-4">
                                @foreach($finalProofAuthorHistory as $entry)
                                    @php
                                        $isApprovalEntry = $entry->recommendation === 'author_approved';
                                    @endphp
                                    <div class="p-4 border rounded-xl {{ $isApprovalEntry ? 'bg-emerald-50/40 border-emerald-100' : 'bg-red-50/35 border-red-100' }} space-y-2">
                                        <div class="flex justify-between items-center border-b {{ $isApprovalEntry ? 'border-emerald-100' : 'border-red-100' }} pb-2">
                                            <span class="px-3 py-1 text-[11px] font-extrabold uppercase rounded-md {{ $isApprovalEntry ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                                                {{ $isApprovalEntry ? 'Approved' : 'Needs Correction' }}
                                            </span>
                                            <span class="text-xs font-semibold text-gray-500">
                                                {{ \Carbon\Carbon::parse($entry->created_at)->format('M d, Y - h:i A') }}
                                            </span>
                                        </div>
                                        @if(!empty(trim($entry->remarks ?? '')))
                                            <p class="text-sm text-gray-800 bg-white p-3 rounded-lg border border-gray-200 whitespace-pre-line">{{ $entry->remarks }}</p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                </div>

                <!-- RIGHT: assignment summary / pipeline status -->
                <div>
                <div class="space-y-6 sticky top-6">

                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">

                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">
                                Assignment Summary
                            </h3>
                            <p class="text-xs text-gray-500">
                                Production roles for this manuscript.
                            </p>
                        </div>

                        <!-- MANUSCRIPT SUMMARY -->
                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                            <p class="font-bold text-gray-900 uppercase tracking-wide">
                                Manuscript
                            </p>
                            <p class="font-semibold text-indigo-900">
                                {{ $manuscript->reference_no }}
                            </p>
                            <p class="text-gray-500">
                                {{ $manuscript->title ?? 'Untitled Manuscript' }}
                            </p>
                        </div>

                        <!-- COPYEDITOR (completed) -->
                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                            <div class="flex items-center justify-between">
                                <p class="font-bold text-gray-900 uppercase tracking-wide">
                                    Copyeditor
                                </p>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800">
                                    Completed
                                </span>
                            </div>

                            @if($manuscript->assignedCopyeditor)
                                <p>
                                    👤
                                    {{ $manuscript->assignedCopyeditor->first_name }}
                                    {{ $manuscript->assignedCopyeditor->last_name }}
                                </p>
                            @endif
                        </div>

                        <!-- TYPESETTER (completed) -->
                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                            <div class="flex items-center justify-between">
                                <p class="font-bold text-gray-900 uppercase tracking-wide">
                                    Typesetter
                                </p>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800">
                                    Completed
                                </span>
                            </div>

                            @if($manuscript->assignedTypesetter)
                                <p>
                                    👤
                                    {{ $manuscript->assignedTypesetter->first_name }}
                                    {{ $manuscript->assignedTypesetter->last_name }}
                                </p>
                            @endif
                        </div>

                        <!-- FINAL PROOF GENERATION (current stage) -->
                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                            <div class="flex items-center justify-between">
                                <p class="font-bold text-gray-900 uppercase tracking-wide">
                                    Final Proof Generation
                                </p>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $substageBadgeColors }}">
                                    {{ $finalProofSubstageLabel }}
                                </span>
                            </div>

                            @if($isCoordinator)
                                @php
                                    $twgCoordinator = $manuscript->journal?->twgCoordinator;
                                @endphp

                                @if($twgCoordinator)
                                    <p>
                                        👤
                                        {{ $twgCoordinator->first_name ?? $twgCoordinator->name }}
                                        {{ $twgCoordinator->last_name ?? '' }}
                                    </p>
                                @endif
                            @endif
                        </div>

                        <!-- READY FOR PUBLICATION (next stage, pending) -->
                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                            <div class="flex items-center justify-between">
                                <p class="font-bold text-gray-900 uppercase tracking-wide">
                                    Ready for Publication
                                </p>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $isComplete ? 'bg-emerald-100 text-emerald-800' : 'bg-yellow-100 text-yellow-800' }}">
                                    {{ $isComplete ? 'Reached' : 'Pending' }}
                                </span>
                            </div>
                            @unless($isComplete)
                                <p class="text-gray-400 italic">
                                    Awaiting final proof generation.
                                </p>
                            @endunless
                        </div>

                    </div>

                </div>
                </div>

            </div>
        </div>

    </div>
</x-app-layout>