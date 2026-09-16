<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Copyediting Review: ') }} {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full" x-data="{ openForwardModal: false, openReturnModal: false, openApproveModal: false, openRevertModal: false }">

        <!-- Back to Dashboard -->
        <a href="{{ auth()->user()->hasRole('twg_coordinator') ? route('twg.journals.manuscripts', $manuscript->journal_id) : route('twg.dashboard') }}"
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
            $substageBadgeColors = match($copyeditingSubstage) {
                'awaiting_copyeditor' => 'bg-gray-100 text-gray-700',
                'in_review'           => 'bg-amber-100 text-amber-800',
                'pending_author'      => 'bg-orange-100 text-orange-800',
                'author_responded'    => 'bg-sky-100 text-sky-800',
                'returned_to_twg'     => 'bg-red-100 text-red-700',
                'approved',
                'completed'           => 'bg-emerald-100 text-emerald-800',
                default               => 'bg-gray-100 text-gray-700',
            };

            // Role-aware banner explaining where the manuscript
            // stands right now in the copyediting sub-stage.
            $statusBannerClasses = match($copyeditingSubstage) {
                'awaiting_copyeditor' => 'bg-gray-50 border-gray-200 text-gray-700',
                'in_review'           => 'bg-amber-50 border-amber-200 text-amber-800',
                'pending_author'      => 'bg-orange-50 border-orange-200 text-orange-800',
                'author_responded'    => 'bg-sky-50 border-sky-200 text-sky-800',
                'approved',
                'completed'           => 'bg-emerald-50 border-emerald-200 text-emerald-800',
                default               => 'bg-gray-50 border-gray-200 text-gray-700',
            };

            $latestAction = $copyeditingHistory->first()?->recommendation;

            $statusMessage = match(true) {
                $copyeditingSubstage === 'awaiting_copyeditor' && $latestAction === 'return_to_twg' && $isAssignedCopyeditor =>
                    'This manuscript was returned to you by the TWG Coordinator for further revision. Check their notes below before resubmitting.',
                $copyeditingSubstage === 'awaiting_copyeditor' && $latestAction === 'return_to_twg' && $isCoordinator =>
                    'You returned this manuscript to the Copyeditor for further revision. It will come back to you once they resubmit.',
                $copyeditingSubstage === 'awaiting_copyeditor' && $latestAction === 'return_to_twg' =>
                    'This manuscript was returned to the Copyeditor for further revision.',

                $copyeditingSubstage === 'awaiting_copyeditor' && $isAssignedCopyeditor =>
                    'This manuscript is waiting on you to finish copyediting. Upload your file and mark it ready when done.',
                $copyeditingSubstage === 'awaiting_copyeditor' && $isCoordinator =>
                    'This manuscript is with the Copyeditor for copyediting. You’ll be notified once it’s ready for your review.',
                $copyeditingSubstage === 'awaiting_copyeditor' =>
                    'This manuscript is currently being copyedited.',

                $copyeditingSubstage === 'in_review' && $isCoordinator =>
                    'The Copyeditor has passed this manuscript to you — it’s ready for your review below.',
                $copyeditingSubstage === 'in_review' && $isAssignedCopyeditor =>
                    'You marked this manuscript ready. It’s now under review with the TWG Coordinator.',
                $copyeditingSubstage === 'in_review' =>
                    'This manuscript is under review with the TWG Coordinator.',

                $copyeditingSubstage === 'pending_author' =>
                    'This manuscript has been forwarded to the Author for review. Waiting on their response.',

                $copyeditingSubstage === 'author_responded' && $isCoordinator =>
                    'The Author has responded. Review their reply and decide on the next step.',
                $copyeditingSubstage === 'author_responded' =>
                    'The Author has responded. Awaiting the TWG Coordinator’s review.',

                in_array($copyeditingSubstage, ['approved', 'completed'], true) =>
                    'Copyediting has been approved. This manuscript has moved on to Typesetting & Layout Review.',

                default => null,
            };
        @endphp

        <div class="space-y-6">

            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm">
                    {{ session('error') }}
                </div>
            @endif

            <!-- TWG TRACKER COMPONENT -->
            <x-twg-tracker
                :manuscript="$manuscript"
                :viewingStage="$stage"
            />

            @if($statusMessage)
                <div class="flex items-start justify-between gap-3 px-4 py-3 rounded-xl border text-sm font-medium {{ $statusBannerClasses }}">
                    <div class="flex items-start gap-3">
                        <span class="mt-0.5">ℹ️</span>
                        <span>{{ $statusMessage }}</span>
                    </div>

                    @if($isCoordinator && $manuscript->production_stage === 'typesetting_layout_review' && in_array($copyeditingSubstage, ['approved', 'completed'], true))
                        <button @click="openRevertModal = true"
                                class="shrink-0 whitespace-nowrap text-xs font-bold text-red-700 hover:text-red-900 underline underline-offset-2">
                            Spotted an issue? Send back to Copyediting
                        </button>
                    @endif
                </div>
            @endif

            <!-- MAIN CONTENT -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- LEFT -->
                <div class="lg:col-span-2 space-y-6">

                    <!-- MANUSCRIPT FILE(S) — original working copy for copyediting.
                         Hidden once a copyedited file exists; at that point the
                         Copyedited File card below is the relevant one. -->
                    @if(!$copyeditedFile)
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">
                                Manuscript File <span class="text-xs font-normal text-gray-400">(original — not the copyedited version)</span>
                            </h3>
                            <p class="text-xs text-gray-500">
                                The file forwarded for production. Use this as the working copy for copyediting.
                            </p>
                        </div>

                        <div class="space-y-3">
                            @forelse($productionFiles as $file)
                                <div class="p-4 border border-gray-200 rounded-lg flex items-center justify-between bg-gray-50/50">
                                    <div class="flex items-center space-x-3">
                                        <div class="text-indigo-600">
                                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        </div>
                                        <div>
                                            <div class="flex items-center space-x-2">
                                                <a href="{{ route('manuscripts.preview', [$manuscript->id, $file->id]) }}" class="font-semibold text-indigo-600 hover:text-indigo-900 text-sm hover:underline">
                                                    {{ $file->original_name ?: basename($file->file_path) }}
                                                </a>
                                                <span class="px-2 py-0.5 text-[10px] font-bold bg-gray-200 text-gray-700 rounded uppercase">{{ str_replace('_', ' ', $file->file_type) }}</span>
                                            </div>
                                            <p class="text-xs text-gray-500 mt-0.5">v{{ $file->version ?? 1 }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <!-- Open in Inline Text Editor / Annotator -->
                                        @if(auth()->user()->hasRole('author') || auth()->user()->hasRole('editor') || $isAssignedCopyeditor || $isCoordinator)
                                            <a href="{{ route('manuscripts.annotate', [$manuscript->id, $file->id]) }}" 
                                               class="inline-flex items-center px-2.5 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-semibold rounded-lg transition border border-indigo-200 shadow-sm" 
                                               title="Open in Text Editor / Annotate">
                                                <svg class="w-3.5 h-3.5 mr-1 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                                Edit / Annotate
                                            </a>
                                        @endif

                                        <a href="{{ route('manuscripts.preview', [$manuscript->id, $file->id]) }}" class="p-1.5 text-gray-400 hover:text-indigo-600 rounded-md hover:bg-gray-100 transition" title="Preview File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </a>
                                        <a href="{{ Storage::url($file->file_path) }}" target="_blank" class="p-1.5 text-gray-400 hover:text-indigo-600 rounded-md hover:bg-gray-100 transition" title="Download File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed">
                                    No production file found for this manuscript.
                                </div>
                            @endforelse
                        </div>
                    </div>
                    @endif

                    <!-- COPYEDITOR: UPLOAD & MARK AS READY -->
                    @if($isAssignedCopyeditor && $manuscript->production_stage === 'copyediting_review' && $copyeditingSubstage === 'awaiting_copyeditor')
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">

                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">
                                    Copyeditor Actions
                                </h3>
                                <p class="text-xs text-gray-500">
                                    Upload your copyedited file, then mark this manuscript as ready.
                                </p>
                            </div>

                            <form method="POST"
                                  action="{{ route('twg.manuscripts.copyediting-review', $manuscript) }}"
                                  enctype="multipart/form-data"
                                  class="space-y-4">
                                @csrf
                                <input type="hidden" name="action" value="start_review">

                                <div class="space-y-2">
                                    <label class="block text-xs font-bold text-gray-700 uppercase">
                                        Upload File <span class="text-red-500">*</span>
                                    </label>
                                    <input type="file" name="copyedited_file" accept=".pdf,.doc,.docx" required
                                        class="block w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100" />
                                    @error('copyedited_file')
                                        <p class="text-xs text-red-600 font-medium">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Note to TWG Coordinator (optional)</label>
                                    <textarea name="remarks" rows="3" maxlength="2000" class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500" placeholder="Any notes for the TWG Coordinator..."></textarea>
                                </div>

                                <button type="submit"
                                    class="w-full py-3 px-4 bg-indigo-900 hover:bg-indigo-950 text-white rounded-xl font-bold text-sm shadow-sm transition">
                                    Mark as Ready
                                </button>
                            </form>

                        </div>
                    @endif

                    <!-- TWG COPYEDITOR: RETURN HISTORY — only shown once there's
                         at least one return on record; nothing to show (or say)
                         on a manuscript's first, un-returned pass. -->
                    @php
                        $returnHistory = $copyeditingHistory->where('recommendation', 'return_to_twg')->values();
                    @endphp
                    @if($isAssignedCopyeditor && $returnHistory->isNotEmpty())
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Return History</h3>
                                <p class="text-xs text-gray-500">Times the TWG Coordinator sent this manuscript back to you, with their notes.</p>
                            </div>

                            <div class="space-y-4">
                                @foreach($returnHistory as $entry)
                                    <div class="p-4 border rounded-xl bg-red-50/35 border-red-100 space-y-2">
                                        <div class="flex justify-between items-center border-b border-red-100 pb-2">
                                            <span class="px-3 py-1 text-[11px] font-extrabold uppercase rounded-md bg-red-100 text-red-700">
                                                Returned to Copyeditor
                                            </span>
                                            <span class="text-xs font-semibold text-gray-500">
                                                {{ \Carbon\Carbon::parse($entry->created_at)->format('M d, Y - h:i A') }}
                                            </span>
                                        </div>
                                        @if(!empty(trim($entry->remarks ?? '')))
                                            <div>
                                                <span class="text-xs font-bold text-gray-500 uppercase">Coordinator's Notes:</span>
                                                <p class="text-sm text-gray-800 mt-1 bg-white p-3 rounded-lg border border-gray-200 whitespace-pre-line">{{ $entry->remarks }}</p>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- TWG COORDINATOR: MANUSCRIPT READY FOR REVIEW -->
                    @if($isCoordinator && in_array($copyeditingSubstage, ['in_review', 'author_responded'], true))
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 border-l-4 border-indigo-600">

                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">
                                    @if($copyeditingSubstage === 'in_review')
                                        Manuscript is Ready for Copyediting Review
                                    @else
                                        Author Has Responded — Ready for Your Review
                                    @endif
                                </h3>
                                <p class="text-xs text-gray-500">
                                    @if($copyeditingSubstage === 'in_review')
                                        The Copyeditor has finished and passed along the file below. Review it, then use the decision panel to forward it to the Author or return it to the Copyeditor.
                                    @else
                                        The Author has responded — see their comments below. Review everything, then approve, forward it back to the Author, or return it to the Copyeditor.
                                    @endif
                                </p>
                            </div>

                            @if($copyeditedFile)
                                <div class="p-4 border border-gray-200 rounded-lg flex items-center justify-between bg-gray-50/50">
                                    <div class="flex items-center space-x-3">
                                        <div class="text-indigo-600">
                                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        </div>
                                        <div>
                                            <div class="flex items-center space-x-2">
                                                <a href="{{ route('manuscripts.preview', [$manuscript->id, $copyeditedFile->id]) }}" class="font-semibold text-indigo-600 hover:text-indigo-900 text-sm hover:underline">
                                                    {{ $copyeditedFile->original_name ?: basename($copyeditedFile->file_path) }}
                                                </a>
                                                <span class="px-2 py-0.5 text-[10px] font-bold bg-gray-200 text-gray-700 rounded uppercase">Copyedited</span>
                                            </div>
                                            <p class="text-xs text-gray-500 mt-0.5">v{{ $copyeditedFile->version ?? 1 }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-3">
                                        <a href="{{ route('manuscripts.preview', [$manuscript->id, $copyeditedFile->id]) }}" class="text-gray-400 hover:text-indigo-600 transition" title="Preview File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </a>
                                        <a href="{{ Storage::url($copyeditedFile->file_path) }}" target="_blank" class="text-gray-400 hover:text-indigo-600" title="Download File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                    </div>
                                </div>
                            @else
                                <div class="p-4 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed">
                                    The Copyeditor did not attach a file. Check the note below or the manuscript file above.
                                </div>
                            @endif

                            @if($copyeditorNote && $copyeditorNote->remarks)
                                <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-sm text-gray-700">
                                    <p class="text-xs font-bold text-gray-700 uppercase mb-1">Note from Copyeditor</p>
                                    <p class="whitespace-pre-line">{{ $copyeditorNote->remarks }}</p>
                                </div>
                            @endif

                            @if($copyeditingSubstage === 'author_responded' && $authorFeedback)
                                @php
                                    $authorApproved = $authorFeedback->recommendation === 'author_approved';
                                @endphp
                                <div class="p-4 rounded-xl border {{ $authorApproved ? 'bg-emerald-50/60 border-emerald-200' : 'bg-amber-50/60 border-amber-200' }} space-y-2">
                                    <div class="flex items-center justify-between">
                                        <span class="px-3 py-1 text-[11px] font-extrabold uppercase rounded-md {{ $authorApproved ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                            Author {{ $authorApproved ? 'Approved' : 'Requested Revision' }}
                                        </span>
                                        <span class="text-xs font-semibold text-gray-500">
                                            {{ \Carbon\Carbon::parse($authorFeedback->created_at)->format('M d, Y - h:i A') }}
                                        </span>
                                    </div>
                                    @if(!empty(trim($authorFeedback->remarks ?? '')))
                                        <div>
                                            <p class="text-xs font-bold text-gray-500 uppercase mb-1">Author's Comments</p>
                                            <p class="text-sm text-gray-800 bg-white p-3 rounded-lg border border-gray-200 whitespace-pre-line">{{ $authorFeedback->remarks }}</p>
                                        </div>
                                    @else
                                        <p class="text-sm text-gray-600 italic">The Author did not leave any additional comments.</p>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- PRODUCTION DETAILS — Coordinator/EIC only, mirrors the
                         Copyeditor/Typesetting Details gating further down this
                         page (see the isCoordinator-gated block below). TWG
                         Members shouldn't see cross-substage progress. -->
                    @if($isCoordinator)
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-5">

                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">
                                Production Details
                            </h3>
                            <p class="text-xs text-gray-500">
                                Current progress of the copyediting and typesetting sub-stages.
                            </p>
                        </div>

                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl border border-gray-200">
                            <span class="text-xs font-bold text-gray-700 uppercase tracking-wide">Copyediting Review</span>
                            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase {{ $substageBadgeColors }}">
                                {{ $copyeditingSubstageLabel }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl border border-gray-200">
                            <span class="text-xs font-bold text-gray-700 uppercase tracking-wide">Typesetting</span>
                            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase bg-yellow-100 text-yellow-800">
                                Pending
                            </span>
                        </div>

                        @if($copyeditingNote && $copyeditingNote->remarks)
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-sm text-gray-700">
                                <p class="text-xs font-bold text-gray-700 uppercase mb-1">Instructions from TWG Coordinator</p>
                                <p class="whitespace-pre-line">{{ $copyeditingNote->remarks }}</p>
                            </div>
                        @endif

                    </div>
                    @endif

                    <!-- COPYEDITOR NOTES HISTORY — visible to the Coordinator.
                         start_review fires each round the manuscript passes
                         through awaiting_copyeditor, so this covers every
                         round's note, not just the latest (which the inline
                         "Note from Copyeditor" above only shows, and only
                         when it isn't blank). -->
                    @if($isCoordinator && $copyeditorNoteHistory->where('remarks', '!=', null)->where('remarks', '!=', '')->isNotEmpty())
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Copyeditor Notes</h3>
                                <p class="text-xs text-gray-500">Notes Carlo left across each round of copyediting.</p>
                            </div>

                            <div class="space-y-4">
                                @foreach($copyeditorNoteHistory as $entry)
                                    @continue(empty(trim($entry->remarks ?? '')))
                                    <div class="p-4 border rounded-xl bg-gray-50/60 border-gray-200 space-y-2">
                                        <div class="flex justify-between items-center border-b border-gray-200 pb-2">
                                            <span class="px-3 py-1 text-[11px] font-extrabold uppercase rounded-md bg-gray-200 text-gray-700">
                                                Marked Ready
                                            </span>
                                            <span class="text-xs font-semibold text-gray-500">
                                                {{ \Carbon\Carbon::parse($entry->created_at)->format('M d, Y - h:i A') }}
                                            </span>
                                        </div>
                                        <p class="text-sm text-gray-800 bg-white p-3 rounded-lg border border-gray-200 whitespace-pre-line">{{ $entry->remarks }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- AUTHOR REVIEW HISTORY — visible to the Coordinator -->
                    @if($isCoordinator && $authorFeedbackHistory->isNotEmpty())
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Author Review History</h3>
                                <p class="text-xs text-gray-500">
                                    The Author's past responses on the copyedited file.
                                </p>
                            </div>

                            <div class="space-y-4">
                                @foreach($authorFeedbackHistory as $entry)
                                    @php
                                        $isApprovalEntry = $entry->recommendation === 'author_approved';
                                    @endphp
                                    <div class="p-4 border rounded-xl {{ $isApprovalEntry ? 'bg-emerald-50/40 border-emerald-100' : 'bg-amber-50/40 border-amber-100' }} space-y-2">
                                        <div class="flex justify-between items-center border-b {{ $isApprovalEntry ? 'border-emerald-100' : 'border-amber-100' }} pb-2">
                                            <span class="px-3 py-1 text-[11px] font-extrabold uppercase rounded-md {{ $isApprovalEntry ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                                {{ $isApprovalEntry ? 'Approved' : 'Needs Revision' }}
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

                    <!-- APPROVAL NOTES — the Coordinator's own note when
                         they approved copyediting. Kept visible even after
                         the substage moves past 'approved'/'completed', so
                         it doesn't disappear the moment production advances
                         — this is the durable record of the decision. -->
                    @if($isCoordinator && $copyeditingApprovalNote && $copyeditingApprovalNote->remarks)
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Approval Notes</h3>
                                <p class="text-xs text-gray-500">Your note when copyediting was approved and moved to Typesetting.</p>
                            </div>
                            <div class="p-4 bg-indigo-50/60 border border-indigo-100 rounded-xl text-sm text-gray-800">
                                <p class="whitespace-pre-line">{{ $copyeditingApprovalNote->remarks }}</p>
                                <p class="text-[11px] text-gray-400 mt-2">{{ \Carbon\Carbon::parse($copyeditingApprovalNote->created_at)->format('M d, Y - h:i A') }}</p>
                            </div>
                        </div>
                    @endif

                </div>


                <!-- RIGHT -->
                <div>
                <div class="space-y-6 sticky top-6">

                    <!-- COPYEDITING DECISION (TWG Coordinator only) -->
                    @if($isCoordinator && in_array($copyeditingSubstage, ['in_review', 'author_responded'], true))
                        @php
                            $authorApproved = $copyeditingSubstage === 'author_responded'
                                && $authorFeedback
                                && $authorFeedback->recommendation === 'author_approved';
                        @endphp
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Copyediting Decision</h3>
                                <p class="text-xs text-gray-500">Where this manuscript goes next in the workflow.</p>
                            </div>

                            @if($copyeditingSubstage === 'author_responded')
                                <div class="p-3 rounded-xl border text-xs font-medium {{ $authorApproved ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-amber-50 border-amber-200 text-amber-800' }}">
                                    @if($authorApproved)
                                        The Author approved this file. You can Approve to send it to Typesetting, or Return to TWG if you'd still like changes made.
                                    @else
                                        The Author requested revisions (see their comments above). You can Forward to Author again for their sign-off, or Approve now to send this fixed version straight to Typesetting without a second Author review.
                                    @endif
                                </div>
                            @elseif($copyeditingSubstage === 'in_review')
                                <div class="p-3 rounded-xl border text-xs font-medium bg-amber-50 border-amber-200 text-amber-800">
                                    Approving now sends this straight to Typesetting without the Author reviewing this file. Use Forward to Author instead if you'd like their sign-off first.
                                </div>
                            @endif

                            <!-- Return to TWG Copyeditor -->
                            <button type="button" @click="openReturnModal = true" class="w-full flex items-center justify-center space-x-2 py-3 px-4 bg-red-600 hover:bg-red-700 text-white rounded-xl font-bold text-sm shadow-sm transition {{ $copyeditingSubstage === 'author_responded' && !$authorApproved ? 'ring-2 ring-red-200' : '' }}">
                                <span>Return to Copyeditor</span>
                            </button>

                            <!-- Forward to Author -->
                            <button type="button" @click="openForwardModal = true" class="w-full flex items-center justify-center space-x-2 py-3 px-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-sm shadow-sm transition">
                                <span>Forward to Author</span>
                            </button>

                            <!-- Approve — reachable from 'author_responded' (normal path)
                                 and 'in_review' (Coordinator sign-off without routing back
                                 through the Author again). Either way the modal below makes
                                 clear when this is overriding/skipping an Author review. -->
                            <button type="button" @click="openApproveModal = true" class="w-full flex items-center justify-center space-x-2 py-3 px-4 bg-indigo-900 hover:bg-indigo-950 text-white rounded-xl font-bold text-sm shadow-sm transition {{ $authorApproved ? 'ring-2 ring-indigo-200' : '' }}">
                                <span>Approve</span>
                            </button>

                            <p class="text-[11px] text-gray-400 leading-snug pt-1">
                                "Return to TWG" sends the manuscript back to the assigned Copyeditor with your notes — it will not reach the Author.
                            </p>
                        </div>
                    @endif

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

                        <!-- EIC ASSIGNED (TWG Coordinator only) -->
                        @if($isCoordinator)
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                                <p class="font-bold text-gray-900 uppercase tracking-wide">
                                    EIC Assigned
                                </p>

                                @php
                                    $eic = $manuscript->journal?->eic;
                                @endphp

                                @if($eic)
                                    <p>
                                        👤
                                        {{ $eic->first_name ?? $eic->name }}
                                        {{ $eic->last_name ?? '' }}
                                    </p>
                                    <p class="text-gray-500">
                                        Editor-in-Chief, {{ $manuscript->journal->title ?? 'this journal' }}
                                    </p>
                                @else
                                    <p class="text-red-600 font-semibold">
                                        ⚠ No EIC assigned to this journal.
                                    </p>
                                @endif
                            </div>
                        @endif

                        @if($isCoordinator)
                            <!-- COPYEDITOR -->
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                                <p class="font-bold text-gray-900 uppercase tracking-wide">
                                    Copyeditor
                                </p>

                                @if($manuscript->assignedCopyeditor)
                                    <p>
                                        👤
                                        {{ $manuscript->assignedCopyeditor->first_name }}
                                        {{ $manuscript->assignedCopyeditor->last_name }}
                                    </p>
                                    <p class="text-gray-500">{{ $manuscript->assignedCopyeditor->email }}</p>
                                @else
                                    <p class="text-red-600 font-semibold">⚠ No Copyeditor assigned.</p>
                                @endif
                            </div>

                            <!-- TYPESETTING DETAILS -->
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                                <p class="font-bold text-gray-900 uppercase tracking-wide">
                                    Typesetting Details
                                </p>

                                @if($manuscript->assignedTypesetter)
                                    <p>
                                        👤
                                        {{ $manuscript->assignedTypesetter->first_name }}
                                        {{ $manuscript->assignedTypesetter->last_name }}
                                    </p>
                                    <p class="text-gray-500">{{ $manuscript->assignedTypesetter->email }}</p>
                                    <p class="text-gray-400 italic">
                                        Awaiting copyediting completion before typesetting begins.
                                    </p>
                                @else
                                    <p class="text-red-600 font-semibold">⚠ No Typesetter assigned.</p>
                                @endif

                                @if($typesettingNote && $typesettingNote->remarks)
                                    <div class="mt-2 pt-2 border-t border-gray-200">
                                        <p class="text-[10px] font-bold text-gray-700 uppercase mb-1">Instructions for Typesetter</p>
                                        <p class="text-gray-600 whitespace-pre-line">{{ $typesettingNote->remarks }}</p>
                                    </div>
                                @endif
                            </div>
                        @else
                            <!-- TWG COORDINATOR (shown to TWG Members instead of Copyeditor/Typesetting Details) -->
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                                <p class="font-bold text-gray-900 uppercase tracking-wide">
                                    TWG Coordinator
                                </p>

                                @php
                                    $twgCoordinator = $manuscript->journal?->twgCoordinator;
                                @endphp

                                @if($twgCoordinator)
                                    <p>
                                        👤
                                        {{ $twgCoordinator->first_name ?? $twgCoordinator->name }}
                                        {{ $twgCoordinator->last_name ?? '' }}
                                    </p>
                                    <p class="text-gray-500">{{ $twgCoordinator->email }}</p>
                                @else
                                    <p class="text-red-600 font-semibold">⚠ No TWG Coordinator assigned to this journal.</p>
                                @endif
                            </div>
                        @endif

                    </div>

                </div>
                </div>

            </div>

        </div>

        <!-- ================= FORWARD TO AUTHOR MODAL ================= -->
        <div x-show="openForwardModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4">
            <div @click.away="openForwardModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
                <div class="flex justify-between items-center border-b pb-3">
                    <h3 class="text-lg font-bold text-emerald-700">Forward to Author</h3>
                    <button @click="openForwardModal = false" class="w-8 h-8 flex items-center justify-center rounded-full bg-gray-100 border border-gray-300 text-gray-600 hover:bg-gray-200 hover:text-gray-800 transition">✕</button>
                </div>

                <form action="{{ route('twg.manuscripts.copyediting-review', $manuscript) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <input type="hidden" name="action" value="forward_to_author">

                    <p class="text-sm text-gray-600">
                        This will be sent to {{ $manuscript->user->first_name ?? $manuscript->user->name ?? 'the Author' }} for review.
                    </p>

                    <!-- Auto-fetched file — no picker needed. The Author's
                         view reads the latest copyedited file directly
                         (getLatestFile('copyedited')), so whatever's shown
                         here is exactly what they'll see. Falls back to the
                         production files from an earlier stage if the
                         Copyeditor hasn't uploaded one yet, purely as a
                         reference for the Coordinator — an upload below is
                         still required in that case. -->
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-gray-700 uppercase">File to Forward</label>
                        @if($copyeditedFile)
                            <div class="flex items-center justify-between p-2.5 bg-emerald-50 rounded-lg border border-emerald-200 shadow-sm">
                                <div class="flex items-center space-x-2.5">
                                    <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    <a href="{{ route('manuscripts.preview', [$manuscript->id, $copyeditedFile->id]) }}" class="text-xs font-bold text-gray-900 hover:text-emerald-700 hover:underline">
                                        {{ $copyeditedFile->original_name ?: basename($copyeditedFile->file_path) }}
                                        <span class="text-[10px] font-semibold text-emerald-700">(v{{ $copyeditedFile->version }})</span>
                                    </a>
                                </div>
                                <div class="flex items-center space-x-1 ml-2">
                                    <a href="{{ route('manuscripts.preview', [$manuscript->id, $copyeditedFile->id]) }}" class="text-gray-400 hover:text-emerald-600" title="Preview">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </a>
                                    <a href="{{ Storage::url($copyeditedFile->file_path) }}" target="_blank" class="text-gray-400 hover:text-emerald-600" title="Download">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    </a>
                                </div>
                            </div>
                            <p class="text-[11px] text-gray-400">This is the latest copyedited file on record. Attach a new one below only if you need to replace it.</p>
                        @else
                            @if($productionFiles->count())
                                <div class="space-y-1.5">
                                    @foreach($productionFiles as $pFile)
                                        <div class="flex items-center justify-between p-2 bg-gray-50 rounded-lg border border-gray-200">
                                            <a href="{{ route('manuscripts.preview', [$manuscript->id, $pFile->id]) }}" class="text-[11px] font-medium text-gray-700 hover:text-emerald-600 hover:underline">
                                                {{ $pFile->original_name ?: basename($pFile->file_path) }}
                                            </a>
                                            <div class="flex items-center space-x-1">
                                                <a href="{{ route('manuscripts.preview', [$manuscript->id, $pFile->id]) }}" class="text-gray-400 hover:text-emerald-600" title="Preview">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                </a>
                                                <a href="{{ Storage::url($pFile->file_path) }}" target="_blank" class="text-gray-400 hover:text-emerald-600" title="Download">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                                </a>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <p class="text-[11px] text-amber-600 font-medium">No copyedited file yet — those are the production files from an earlier stage. Attach the copyedited file below before forwarding.</p>
                            @else
                                <p class="text-xs text-gray-500 py-1">No copyedited file has been uploaded yet. Attach one below before forwarding.</p>
                            @endif
                        @endif
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-gray-700 uppercase">
                            {{ $copyeditedFile ? 'Attach a New File (Optional)' : 'Attach Copyedited File' }}
                        </label>
                        <p class="text-[11px] text-gray-400">Uploading here becomes the new latest copyedited version, sent to the Author automatically.</p>
                        <input type="file" name="copyedited_file" accept=".pdf,.doc,.docx"
                            class="block w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100" />
                        @error('copyedited_file')
                            <p class="text-xs text-red-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Comment / Notes to Author (optional)</label>
                        <textarea name="remarks" rows="4" maxlength="2000" class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-emerald-500 focus:border-emerald-500" placeholder="Let the Author know what to check or confirm..."></textarea>
                    </div>

                    <div class="flex justify-end space-x-2 pt-2 border-t">
                        <button type="button" @click="openForwardModal = false" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 transition">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-md">Confirm &amp; Forward</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ================= RETURN TO TWG MODAL ================= -->
        <div x-show="openReturnModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4">
            <div @click.away="openReturnModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
                <div class="flex justify-between items-center border-b pb-3">
                    <h3 class="text-lg font-bold text-red-600">Return to TWG Copyeditor</h3>
                    <button @click="openReturnModal = false" class="w-8 h-8 flex items-center justify-center rounded-full bg-gray-100 border border-gray-300 text-gray-600 hover:bg-gray-200 hover:text-gray-800 transition">✕</button>
                </div>

                <form action="{{ route('twg.manuscripts.copyediting-review', $manuscript) }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="action" value="return_to_twg">

                    <p class="text-sm text-gray-600">
                        This sends the manuscript back to {{ $manuscript->assignedCopyeditor->first_name ?? 'the assigned Copyeditor' }} for another pass. It will not reach the Author.
                    </p>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Comment to TWG Copyeditor <span class="text-red-500">*</span></label>
                        <textarea name="remarks" rows="4" required class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-red-500 focus:border-red-500" placeholder="Describe the revisions needed before this can move forward..."></textarea>
                    </div>

                    <div class="flex justify-end space-x-2 pt-2 border-t">
                        <button type="button" @click="openReturnModal = false" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 transition">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-red-600 hover:bg-red-700 text-white rounded-xl text-xs font-bold shadow-md">Confirm &amp; Return</button>
                    </div>
                </form>
            </div>
        </div>

        @if($isCoordinator && in_array($copyeditingSubstage, ['author_responded', 'in_review'], true))
            @php
                // Same condition the controller checks server-side (see
                // submitCopyeditingReview()): approving from 'in_review'
                // always counts as an override — the Author hasn't seen
                // this file — and so does approving from 'author_responded'
                // unless the Author's own reply was already an approval.
                $isOverridingAuthorRevisionRequest = $copyeditingSubstage === 'in_review' || !$authorApproved;
            @endphp
            <!-- ================= APPROVE MODAL ================= -->
            <div x-show="openApproveModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4">
                <div @click.away="openApproveModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
                    <div class="flex justify-between items-center border-b pb-3">
                        <h3 class="text-lg font-bold text-indigo-900">Approve Copyediting</h3>
                        <button @click="openApproveModal = false" class="w-8 h-8 flex items-center justify-center rounded-full bg-gray-100 border border-gray-300 text-gray-600 hover:bg-gray-200 hover:text-gray-800 transition">✕</button>
                    </div>

                    <form action="{{ route('twg.manuscripts.copyediting-review', $manuscript) }}" method="POST" class="space-y-4">
                        @csrf
                        <input type="hidden" name="action" value="approve">

                        @if($isOverridingAuthorRevisionRequest)
                            <div class="p-3 rounded-xl border bg-amber-50 border-amber-200 text-amber-800 text-sm font-medium">
                                The Author asked for revisions on this file. Approving now overrides that request and sends it straight to Typesetting.
                            </div>
                        @else
                            <p class="text-sm text-gray-600">
                                This completes the copyediting stage and moves the manuscript forward to Typesetting &amp; Layout Review.
                            </p>
                        @endif

                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                {{ $isOverridingAuthorRevisionRequest ? "Why are you approving over the Author's revision request?" : 'Notes (optional)' }}
                                @if($isOverridingAuthorRevisionRequest)
                                    <span class="text-red-500">*</span>
                                @endif
                            </label>
                            <textarea name="remarks" rows="3" maxlength="2000" {{ $isOverridingAuthorRevisionRequest ? 'required' : '' }} class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500" placeholder="{{ $isOverridingAuthorRevisionRequest ? "Explain why this can proceed despite the Author's request..." : 'Any closing notes for the record...' }}"></textarea>
                        </div>

                        <div class="flex justify-end space-x-2 pt-2 border-t">
                            <button type="button" @click="openApproveModal = false" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 transition">Cancel</button>
                            <button type="submit" class="px-5 py-2 bg-indigo-900 hover:bg-indigo-950 text-white rounded-xl text-xs font-bold shadow-md">Approve &amp; Move to Typesetting</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        @if($isCoordinator && $manuscript->production_stage === 'typesetting_layout_review' && in_array($copyeditingSubstage, ['approved', 'completed'], true))
            <!-- ================= REVERT TO COPYEDITING MODAL ================= -->
            <div x-show="openRevertModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4">
                <div @click.away="openRevertModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
                    <div class="flex justify-between items-center border-b pb-3">
                        <h3 class="text-lg font-bold text-red-800">Send Back to Copyediting</h3>
                        <button @click="openRevertModal = false" class="w-8 h-8 flex items-center justify-center rounded-full bg-gray-100 border border-gray-300 text-gray-600 hover:bg-gray-200 hover:text-gray-800 transition">✕</button>
                    </div>

                    <form action="{{ route('twg.manuscripts.revert-to-copyediting', $manuscript) }}" method="POST" class="space-y-4">
                        @csrf

                        <p class="text-sm text-gray-600">
                            This pulls the manuscript out of Typesetting &amp; Layout Review and sends it back to
                            {{ $manuscript->assignedCopyeditor->first_name ?? 'the assigned Copyeditor' }} for another pass.
                            Only available while it's still waiting in Typesetting &mdash; once the Typesetter approves it forward, this option disappears.
                        </p>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">What needs another look? <span class="text-red-500">*</span></label>
                            <textarea name="remarks" rows="4" required class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-red-500 focus:border-red-500" placeholder="Describe what was missed or needs revising..."></textarea>
                        </div>

                        <div class="flex justify-end space-x-2 pt-2 border-t">
                            <button type="button" @click="openRevertModal = false" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 transition">Cancel</button>
                            <button type="submit" class="px-5 py-2 bg-red-600 hover:bg-red-700 text-white rounded-xl text-xs font-bold shadow-md">Confirm &amp; Send Back</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

    </div>
</x-app-layout>