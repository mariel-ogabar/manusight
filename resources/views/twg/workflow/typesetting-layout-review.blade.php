<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Typesetting & Layout Review: ') }} {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full" x-data="{ openReturnModal: false, openApproveModal: false, openRevertModal: false }">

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
            $substageBadgeColors = match($typesettingSubstage) {
                'awaiting_typesetter' => 'bg-gray-100 text-gray-700',
                'in_review'           => 'bg-amber-100 text-amber-800',
                'returned_to_twg'     => 'bg-red-100 text-red-700',
                'approved',
                'completed'           => 'bg-emerald-100 text-emerald-800',
                default               => 'bg-gray-100 text-gray-700',
            };

            $statusBannerClasses = match($typesettingSubstage) {
                'awaiting_typesetter' => 'bg-gray-50 border-gray-200 text-gray-700',
                'in_review'           => 'bg-amber-50 border-amber-200 text-amber-800',
                'approved',
                'completed'           => 'bg-emerald-50 border-emerald-200 text-emerald-800',
                default               => 'bg-gray-50 border-gray-200 text-gray-700',
            };

            $latestTypesettingAction = $typesettingHistory->first()?->recommendation;

            $statusMessage = match(true) {
                $typesettingSubstage === 'awaiting_typesetter' && $latestTypesettingAction === 'return_to_twg' && $isAssignedTypesetter =>
                    'This manuscript was returned to you by the TWG Coordinator for further revision. Check their notes below before resubmitting.',
                $typesettingSubstage === 'awaiting_typesetter' && $latestTypesettingAction === 'return_to_twg' && $isCoordinator =>
                    'You returned this manuscript to the Typesetter for further revision. It will come back to you once they resubmit.',
                $typesettingSubstage === 'awaiting_typesetter' && $isAssignedTypesetter =>
                    'This manuscript is waiting on you for typesetting and layout. Upload your file and mark it ready when done.',
                $typesettingSubstage === 'awaiting_typesetter' && $isCoordinator =>
                    'This manuscript is with the Typesetter for typesetting and layout. You\'ll be notified once it\'s ready for your review.',
                $typesettingSubstage === 'awaiting_typesetter' =>
                    'This manuscript is currently being typeset.',

                $typesettingSubstage === 'in_review' && $isCoordinator =>
                    'The Typesetter has passed this manuscript to you — it\'s ready for your review below.',
                $typesettingSubstage === 'in_review' && $isAssignedTypesetter =>
                    'You marked this manuscript ready. It\'s now under review with the TWG Coordinator.',
                $typesettingSubstage === 'in_review' =>
                    'This manuscript is under typesetting review with the TWG Coordinator.',

                in_array($typesettingSubstage, ['approved', 'completed'], true) =>
                    'Typesetting has been approved. This manuscript has moved on to Final Proof Generation.',

                default => null,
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
                <div class="flex items-start justify-between gap-3 px-4 py-3 rounded-xl border text-sm font-medium {{ $statusBannerClasses }}">
                    <div class="flex items-start gap-3">
                        <span class="mt-0.5">ℹ️</span>
                        <span>{{ $statusMessage }}</span>
                    </div>

                    @if($isCoordinator && $manuscript->production_stage === 'final_proof_generation' && in_array($typesettingSubstage, ['approved', 'completed'], true))
                        <button @click="openRevertModal = true"
                                class="shrink-0 whitespace-nowrap text-xs font-bold text-red-700 hover:text-red-900 underline underline-offset-2">
                            Spotted an issue? Send back to Typesetting
                        </button>
                    @endif
                </div>
            @endif

            <!-- MAIN CONTENT -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- LEFT -->
                <div class="lg:col-span-2 space-y-6">

                    <!-- COPYEDITED FILE — what the Typesetter downloads to start their work.
                         Hidden once a typeset file exists (mirrors "Manuscript
                         File" on the Copyediting Review page, hidden once a
                         copyedited file exists) — from that point on, the
                         Typeset Manuscript below is the working file, even if
                         the manuscript later loops back through
                         awaiting_typesetter on a revision round. -->
                    @if(!$typesetFile)
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Copyedited Manuscript</h3>
                                <p class="text-xs text-gray-500">
                                    The final copyedited file from the Copyediting Review stage. Use this as the working copy for typesetting and layout.
                                </p>
                            </div>

                            @if($copyeditedFileForTypesetting)
                                <div class="p-4 border border-gray-200 rounded-lg flex items-center justify-between bg-gray-50/50">
                                    <div class="flex items-center space-x-3">
                                        <div class="text-indigo-600">
                                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        </div>
                                        <div>
                                            <div class="flex items-center space-x-2">
                                                <a href="{{ route('manuscripts.preview', [$manuscript->id, $copyeditedFileForTypesetting->id]) }}" class="font-semibold text-indigo-600 hover:text-indigo-900 text-sm hover:underline">
                                                    {{ $copyeditedFileForTypesetting->original_name ?: basename($copyeditedFileForTypesetting->file_path) }}
                                                </a>
                                                <span class="px-2 py-0.5 text-[10px] font-bold bg-gray-200 text-gray-700 rounded uppercase">copyedited</span>
                                            </div>
                                            <p class="text-xs text-gray-500 mt-0.5">v{{ $copyeditedFileForTypesetting->version ?? 1 }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-3">
                                        <a href="{{ route('manuscripts.preview', [$manuscript->id, $copyeditedFileForTypesetting->id]) }}" class="text-gray-400 hover:text-indigo-600 transition" title="Preview File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </a>
                                        <a href="{{ Storage::url($copyeditedFileForTypesetting->file_path) }}" target="_blank" class="text-gray-400 hover:text-indigo-600" title="Download File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                    </div>
                                </div>
                            @else
                                <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed">
                                    No copyedited file found for this manuscript.
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- TYPESET FILE — the Typesetter's latest submitted work. Stays visible
                         to the Coordinator and Typesetter at every sub-stage once it exists,
                         including after approval, so it's never lost from view. -->
                    <!-- TYPESET FILE — the Typesetter's latest submitted work. Shown standalone
                         except when the Coordinator's decision card below is showing, since that
                         card nests the file inline (matching the Copyediting Review page pattern). -->
                    @if($typesetFile && !($isCoordinator && $typesettingSubstage === 'in_review'))
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Typeset Manuscript</h3>
                                <p class="text-xs text-gray-500">
                                    The latest typeset file submitted by the Typesetter.
                                </p>
                            </div>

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
                                <div class="flex items-center space-x-3">
                                    <a href="{{ route('manuscripts.preview', [$manuscript->id, $typesetFile->id]) }}" class="text-gray-400 hover:text-indigo-600 transition" title="Preview File">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                    </a>
                                    <a href="{{ Storage::url($typesetFile->file_path) }}" target="_blank" class="text-gray-400 hover:text-indigo-600" title="Download File">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- TWG COORDINATOR: MANUSCRIPT READY FOR REVIEW — file is nested
                         inline here (not in a separate card above) to match the
                         Copyediting Review page's single-card pattern. -->
                    @if($isCoordinator && $typesettingSubstage === 'in_review')
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 border-l-4 border-indigo-600">

                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Manuscript is Ready for Typesetting Review</h3>
                                <p class="text-xs text-gray-500">
                                    @if($typesetFile)
                                        The Typesetter has finished and passed along the file below. Review it, then approve or return it for revision.
                                    @else
                                        The Typesetter has marked this manuscript ready, but no file is attached. Check their note below, or return it to the Typesetter to attach one.
                                    @endif
                                    @if($typesetterNote && !empty(trim($typesetterNote->remarks ?? '')))
                                        Their note for this round is in Typesetter Notes below.
                                    @endif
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
                                    <div class="flex items-center space-x-3">
                                        <a href="{{ route('manuscripts.preview', [$manuscript->id, $typesetFile->id]) }}" class="text-gray-400 hover:text-indigo-600 transition" title="Preview File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </a>
                                        <a href="{{ Storage::url($typesetFile->file_path) }}" target="_blank" class="text-gray-400 hover:text-indigo-600" title="Download File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                    </div>
                                </div>
                            @else
                                <div class="p-4 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed">
                                    The Typesetter did not attach a file. Check their note below.
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- COORDINATOR'S INSTRUCTION — given at role assignment time -->
                    @if($typesettingNote)
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-2">
                            <h3 class="text-sm font-bold text-gray-900">TWG Coordinator's Instructions</h3>
                            <p class="text-sm text-gray-700 bg-gray-50 p-3 rounded-lg border border-gray-200 whitespace-pre-line">{{ $typesettingNote->remarks }}</p>
                        </div>
                    @endif

                    <!-- TYPESETTER: UPLOAD & MARK AS READY -->
                    @if($isAssignedTypesetter && $manuscript->production_stage === 'typesetting_layout_review' && $typesettingSubstage === 'awaiting_typesetter')
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">

                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Typesetter Actions</h3>
                                <p class="text-xs text-gray-500">
                                    Upload your typeset file, then mark this manuscript as ready.
                                </p>
                            </div>

                            <form method="POST"
                                  action="{{ route('twg.manuscripts.typesetting-review', $manuscript) }}"
                                  enctype="multipart/form-data"
                                  class="space-y-4">
                                @csrf
                                <input type="hidden" name="action" value="start_review">

                                <div class="space-y-2">
                                    <label class="block text-xs font-bold text-gray-700 uppercase">
                                        Upload File <span class="text-red-500">*</span>
                                    </label>
                                    <input type="file" name="typeset_file" accept=".pdf,.doc,.docx" required
                                        class="block w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100" />
                                    @error('typeset_file')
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

                    <!-- RETURN HISTORY — visible to both the assigned Typesetter
                         and the TWG Coordinator, but only once there's actually
                         a return on record (mirrors the Copyediting Review
                         page's Return History, which is likewise absent on a
                         manuscript's first, un-returned pass). -->
                    @php
                        $typesettingReturnHistory = $typesettingHistory->where('recommendation', 'return_to_twg')->values();
                    @endphp
                    @if(($isAssignedTypesetter || $isCoordinator) && $typesettingReturnHistory->isNotEmpty())
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Return History</h3>
                                <p class="text-xs text-gray-500">
                                    {{ $isAssignedTypesetter
                                        ? 'Times the TWG Coordinator sent this manuscript back to you, with their notes.'
                                        : 'Times this manuscript was sent back to the Typesetter for revision, with the notes given.' }}
                                </p>
                            </div>

                            <div class="space-y-4">
                                @foreach($typesettingReturnHistory as $entry)
                                    <div class="p-4 border rounded-xl bg-red-50/35 border-red-100 space-y-2">
                                        <div class="flex justify-between items-center border-b border-red-100 pb-2">
                                            <span class="px-3 py-1 text-[11px] font-extrabold uppercase rounded-md bg-red-100 text-red-700">
                                                Returned to Typesetter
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


                    <!-- TYPESETTER NOTES HISTORY — visible to both the assigned
                         Typesetter and the TWG Coordinator. start_review fires
                         each round the manuscript passes through
                         awaiting_typesetter, so this covers every round's note,
                         not just the latest (mirrors "Copyeditor Notes" on the
                         Copyediting Review page). -->
                    @if(($isAssignedTypesetter || $isCoordinator) && $typesetterNoteHistory->where('remarks', '!=', null)->where('remarks', '!=', '')->isNotEmpty())
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Typesetter Notes</h3>
                                <p class="text-xs text-gray-500">Notes left across each round of typesetting.</p>
                            </div>

                            <div class="space-y-4">
                                @foreach($typesetterNoteHistory as $entry)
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

                    <!-- APPROVAL NOTES — the Coordinator's own note when they
                         approved typesetting. Kept visible even after the
                         substage moves past 'approved'/'completed', so it
                         doesn't disappear once production advances to Final
                         Proof Generation (mirrors "Approval Notes" on the
                         Copyediting Review page). -->
                    @if($isCoordinator && $typesettingApprovalNote && $typesettingApprovalNote->remarks)
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Approval Notes</h3>
                                <p class="text-xs text-gray-500">Your note when typesetting was approved and moved to Final Proof Generation.</p>
                            </div>
                            <div class="p-4 bg-indigo-50/60 border border-indigo-100 rounded-xl text-sm text-gray-800">
                                <p class="whitespace-pre-line">{{ $typesettingApprovalNote->remarks }}</p>
                                <p class="text-[11px] text-gray-400 mt-2">{{ \Carbon\Carbon::parse($typesettingApprovalNote->created_at)->format('M d, Y - h:i A') }}</p>
                            </div>
                        </div>
                    @endif

                    <!-- TWG COORDINATOR: MANUSCRIPT READY FOR REVIEW -->

                    <!-- PRODUCTION DETAILS — Coordinator/EIC only, mirrors the
                         Copyediting Review page's own "Production Details"
                         panel: both sub-stages shown together, gated the same
                         way. TWG Members (e.g. the assigned Copyeditor, who
                         can also reach this page) shouldn't see cross-role
                         progress; the Typesetter's own instructions are
                         already shown to them separately above. -->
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
                            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase bg-emerald-100 text-emerald-800">
                                {{ $copyeditingSubstageLabel }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl border border-gray-200">
                            <span class="text-xs font-bold text-gray-700 uppercase tracking-wide">Typesetting</span>
                            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase {{ $substageBadgeColors }}">
                                {{ $typesettingSubstageLabel }}
                            </span>
                        </div>

                        @if($typesettingNote && $typesettingNote->remarks)
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-sm text-gray-700">
                                <p class="text-xs font-bold text-gray-700 uppercase mb-1">Instructions from TWG Coordinator</p>
                                <p class="whitespace-pre-line">{{ $typesettingNote->remarks }}</p>
                            </div>
                        @endif

                    </div>
                    @endif

                </div>

                <!-- RIGHT: assignment summary + full typesetting review history -->
                <div>
                <div class="space-y-6 sticky top-6">

                    <!-- TYPESETTING DECISION (TWG Coordinator only) -->
                    @if($isCoordinator && $typesettingSubstage === 'in_review')
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Typesetting Decision</h3>
                                <p class="text-xs text-gray-500">Where this manuscript goes next in the workflow.</p>
                            </div>

                            <!-- Return to TWG Typesetter -->
                            <button type="button" @click="openReturnModal = true" class="w-full flex items-center justify-center space-x-2 py-3 px-4 bg-red-600 hover:bg-red-700 text-white rounded-xl font-bold text-sm shadow-sm transition">
                                <span>Return to Typesetter</span>
                            </button>

                            <!-- Approve -->
                            <button type="button" @click="openApproveModal = true" class="w-full flex items-center justify-center space-x-2 py-3 px-4 bg-indigo-900 hover:bg-indigo-950 text-white rounded-xl font-bold text-sm shadow-sm transition">
                                <span>Approve</span>
                            </button>

                            <p class="text-[11px] text-gray-400 leading-snug pt-1">
                                "Return to Typesetter" sends the manuscript back to the assigned Typesetter with your notes.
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

                        <!-- EIC ASSIGNED -->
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

                            <!-- COPYEDITOR (already completed by this stage) -->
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

                            <!-- TYPESETTER (current stage) -->
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                                <p class="font-bold text-gray-900 uppercase tracking-wide">
                                    Typesetter
                                </p>

                                @if($manuscript->assignedTypesetter)
                                    <p>
                                        👤
                                        {{ $manuscript->assignedTypesetter->first_name }}
                                        {{ $manuscript->assignedTypesetter->last_name }}
                                    </p>
                                    <p class="text-gray-500">{{ $manuscript->assignedTypesetter->email }}</p>
                                @else
                                    <p class="text-red-600 font-semibold">⚠ No Typesetter assigned.</p>
                                @endif
                            </div>
                        @else
                            <!-- TWG COORDINATOR (shown to TWG Members instead of the full breakdown) -->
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

        @if($isCoordinator && $typesettingSubstage === 'in_review')
            <!-- ================= RETURN TO TYPESETTER MODAL ================= -->
            <div x-show="openReturnModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4">
                <div @click.away="openReturnModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
                    <div class="flex justify-between items-center border-b pb-3">
                        <h3 class="text-lg font-bold text-red-800">Return to Typesetter</h3>
                        <button @click="openReturnModal = false" class="w-8 h-8 flex items-center justify-center rounded-full bg-gray-100 border border-gray-300 text-gray-600 hover:bg-gray-200 hover:text-gray-800 transition">✕</button>
                    </div>

                    <form action="{{ route('twg.manuscripts.typesetting-review', $manuscript) }}" method="POST" class="space-y-4">
                        @csrf
                        <input type="hidden" name="action" value="return_to_twg">

                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">What needs revision? <span class="text-red-500">*</span></label>
                            <textarea name="remarks" rows="4" required class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-red-500 focus:border-red-500" placeholder="Describe the layout or formatting issues..."></textarea>
                        </div>

                        <div class="flex justify-end space-x-2 pt-2 border-t">
                            <button type="button" @click="openReturnModal = false" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 transition">Cancel</button>
                            <button type="submit" class="px-5 py-2 bg-red-600 hover:bg-red-700 text-white rounded-xl text-xs font-bold shadow-md">Send Back</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ================= APPROVE MODAL ================= -->
            <div x-show="openApproveModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4">
                <div @click.away="openApproveModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
                    <div class="flex justify-between items-center border-b pb-3">
                        <h3 class="text-lg font-bold text-indigo-900">Approve Typesetting</h3>
                        <button @click="openApproveModal = false" class="w-8 h-8 flex items-center justify-center rounded-full bg-gray-100 border border-gray-300 text-gray-600 hover:bg-gray-200 hover:text-gray-800 transition">✕</button>
                    </div>

                    <form action="{{ route('twg.manuscripts.typesetting-review', $manuscript) }}" method="POST" class="space-y-4">
                        @csrf
                        <input type="hidden" name="action" value="approve">

                        <p class="text-sm text-gray-600">
                            This completes the typesetting stage and moves the manuscript forward to Final Proof Generation.
                        </p>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Notes (optional)</label>
                            <textarea name="remarks" rows="3" maxlength="2000" class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500" placeholder="Any closing notes for the record..."></textarea>
                        </div>

                        <div class="flex justify-end space-x-2 pt-2 border-t">
                            <button type="button" @click="openApproveModal = false" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 transition">Cancel</button>
                            <button type="submit" class="px-5 py-2 bg-indigo-900 hover:bg-indigo-950 text-white rounded-xl text-xs font-bold shadow-md">Approve &amp; Move to Final Proof</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        @if($isCoordinator && $manuscript->production_stage === 'final_proof_generation' && in_array($typesettingSubstage, ['approved', 'completed'], true))
            <!-- ================= REVERT TO TYPESETTING MODAL ================= -->
            <div x-show="openRevertModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4">
                <div @click.away="openRevertModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
                    <div class="flex justify-between items-center border-b pb-3">
                        <h3 class="text-lg font-bold text-red-800">Send Back to Typesetting</h3>
                        <button @click="openRevertModal = false" class="w-8 h-8 flex items-center justify-center rounded-full bg-gray-100 border border-gray-300 text-gray-600 hover:bg-gray-200 hover:text-gray-800 transition">✕</button>
                    </div>

                    <form action="{{ route('twg.manuscripts.revert-to-typesetting', $manuscript) }}" method="POST" class="space-y-4">
                        @csrf

                        <p class="text-sm text-gray-600">
                            This pulls the manuscript out of Final Proof Generation and sends it back to
                            {{ $manuscript->assignedTypesetter->first_name ?? 'the assigned Typesetter' }} for another pass.
                            Only available while it's still waiting in Final Proof Generation &mdash; once the Author approves the proof, this option disappears.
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