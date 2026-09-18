<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('TWG Endorsement') }} - {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    @php
        // Endorsed = the manuscript has already moved past TWG Endorsement.
        // submitEndorsement() sets stage to 'production' on endorse, so the stage alone is
        // the source of truth. Do NOT infer this from role_type='twg' feedback: other code
        // (inline editor saves, TWG role-assignment notes) also writes role_type='twg' rows
        // with recommendations like 'content_revised', which wrongly hid the buttons.
        $currentStage = is_object($manuscript->stage) ? ($manuscript->stage->value ?? null) : $manuscript->stage;
        $isEndorsed = in_array($currentStage, ['production', 'publication'], true);
        
        $latestAcceptFeedback = $manuscript->feedbacks
            ->where('role_type', 'eic')
            ->where('recommendation', 'accept')
            ->sortByDesc('created_at')
            ->first();

        $productionFileIds = $latestAcceptFeedback ? (json_decode($latestAcceptFeedback->file_path, true) ?? []) : [];
        
        // Kunin ang mga eksaktong file gamit ang ID na isinave sa modal
        $productionFiles = \App\Models\ManuscriptFile::whereIn('id', $productionFileIds)->get();

        $finalDecision = $manuscript->feedbacks->where('role_type', 'eic')->where('stage', 'final_editorial_decision')->sortByDesc('created_at')->first();
        $twgHistory = $manuscript->feedbacks->where('role_type', 'twg')->sortByDesc('created_at');
        $twgCoordinator = $manuscript->journal?->twgCoordinator;
    @endphp

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full" x-data="{ openEndorseModal: false, openNotEndorseModal: false }">

        <a href="{{ route('eic.journals.manuscripts', $manuscript->journal_id) }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>

        <div class="space-y-6">

            <!-- ================= EIC TRACKER COMPONENT ================= -->
            <x-eic-tracker :manuscript="$manuscript" :stage="$stage" />
            <!-- ================= END TRACKER ================= -->

            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Main Grid Layout (Left: Context, Right: Endorsement Action) -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- LEFT COLUMN: Context the EIC needs before endorsing (Span 2) -->
                <div class="lg:col-span-2 space-y-6">

                    <!-- 1. FINAL EDITORIAL DECISION RECAP -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-3 border-l-4 border-indigo-600">
                        <h3 class="text-lg font-bold text-gray-900">Final Editorial Decision Recap</h3>
                        @if($finalDecision)
                            <div class="text-sm text-gray-800 bg-gray-50 p-4 rounded-xl border border-gray-200 space-y-1">
                                <p class="font-bold text-indigo-900">
                                    Decision: <span class="uppercase font-extrabold">{{ str_replace('_', ' ', $finalDecision->recommendation) }}</span>
                                </p>
                                <p class="text-gray-700 mt-1">
                                    <strong>Editorial Remarks:</strong> {{ $finalDecision->remarks ?: 'No remarks provided.' }}
                                </p>
                                <p class="text-xs text-gray-500 mt-1">
                                    📅 Decided {{ $finalDecision->created_at->format('n/j/Y g:i A') }}
                                </p>
                            </div>
                        @else
                            <div class="p-4 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed">
                                No final editorial decision on record yet.
                            </div>
                        @endif
                    </div>

                    <!-- 2. FILES FORWARDED TO PRODUCTION -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Files Forwarded to Production</h3>
                            <p class="text-xs text-gray-500">These are the exact files the TWG Coordinator will receive if endorsed</p>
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
                                    <!-- 🟢 PREVIEW AT DOWNLOAD ICON BUTTONS -->
                                    <div class="flex items-center space-x-3">
                                        <a href="{{ route('manuscripts.preview', [$manuscript->id, $file->id]) }}" class="text-gray-400 hover:text-indigo-600 transition" title="Preview File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </a>
                                        <a href="{{ Storage::url($file->file_path) }}" target="_blank" class="text-gray-400 hover:text-indigo-600" title="Download File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-center text-sm text-red-600 bg-red-50 rounded-lg border border-dashed border-red-200">
                                    ⚠ No files are marked as selected for production. Endorsing now would send the TWG Coordinator an empty package.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- 3. TWG ENDORSEMENT HISTORY -->
                    @if($twgHistory->isNotEmpty())
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Endorsement History</h3>
                                <p class="text-xs text-gray-500">Previous TWG endorsement decisions for this manuscript</p>
                            </div>
                            <div class="space-y-3">
                                @foreach($twgHistory as $entry)
                                    @php
                                        $badge = match($entry->recommendation) {
                                            'endorse' => 'bg-emerald-100 text-emerald-700',
                                            'endorse_with_comments' => 'bg-indigo-100 text-indigo-700',
                                            'not_endorse' => 'bg-red-100 text-red-700',
                                            default => 'bg-gray-100 text-gray-700',
                                        };
                                    @endphp
                                    <div class="p-4 bg-gray-50 rounded-xl border border-gray-200 space-y-2">
                                        <div class="flex justify-between items-center text-xs text-gray-500 border-b pb-2">
                                            <span class="px-2.5 py-1 text-xs rounded-md font-bold uppercase {{ $badge }}">
                                                {{ str_replace('_', ' ', $entry->recommendation) }}
                                            </span>
                                            <span>📅 {{ $entry->created_at->format('n/j/Y g:i A') }}</span>
                                        </div>
                                        @if($entry->remarks)
                                            <p class="text-sm text-gray-800 whitespace-pre-line">{{ $entry->remarks }}</p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                </div>

                <!-- RIGHT COLUMN: Endorsement Action Panel -->
                <div class="space-y-6">
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 sticky top-6">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Endorsement Decision</h3>
                            <p class="text-xs text-gray-500">Where this manuscript goes next in the workflow</p>
                        </div>

                        <!-- TWG Coordinator receiving this manuscript -->
                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                            <p class="font-bold text-gray-900 uppercase tracking-wide">Routes to</p>
                            @if($twgCoordinator)
                                <p>👤 {{ $twgCoordinator->first_name ?? $twgCoordinator->name }} {{ $twgCoordinator->last_name ?? '' }}</p>
                                <p class="text-gray-500">TWG Coordinator, {{ $manuscript->journal->title ?? 'this journal' }}</p>
                            @else
                                <p class="text-red-600 font-semibold">⚠ No TWG Coordinator assigned to this journal.</p>
                            @endif
                        </div>

                        @if($isEndorsed)
                            <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-semibold text-center">
                                This manuscript has already been endorsed and forwarded to production.
                            </div>
                        @else
                            <!-- Forward to TWG Coordinator -->
                            <button type="button" @click="openEndorseModal = true" class="w-full flex items-center justify-center space-x-2 py-3 px-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-sm shadow-sm transition">
                                <span>Forward to TWG Coordinator</span>
                            </button>

                            <!-- Send Back -->
                            <button type="button" @click="openNotEndorseModal = true" class="w-full flex items-center justify-center space-x-2 py-3 px-4 bg-red-600 hover:bg-red-700 text-white rounded-xl font-bold text-sm shadow-sm transition">
                                <span>Send Back</span>
                            </button>

                            <p class="text-[11px] text-gray-400 leading-snug pt-1">
                                "Send Back" sends the manuscript back to Final Editorial Decision — it will not reach production.
                            </p>
                        @endif
                    </div>
                </div>

            </div>

        </div>

        <!-- ================= FORWARD MODAL ================= -->
            <div x-show="openEndorseModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4">
                <div @click.away="openEndorseModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
                    <div class="flex justify-between items-center border-b pb-3">
                        <h3 class="text-lg font-bold text-emerald-700">Endorse for Production</h3>
                        <button @click="openEndorseModal = false" class="text-gray-400 hover:text-gray-600">✕</button>
                    </div>

                    <form action="{{ route('eic.manuscripts.endorse', $manuscript) }}" method="POST" class="space-y-4">
                        @csrf
                        <input type="hidden" name="decision" value="endorse">

                        <p class="text-sm text-gray-600">
                            This forwards the selected files above to the TWG Coordinator and moves the manuscript into production.
                        </p>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Note to TWG (optional)</label>
                            <textarea name="justification" rows="3" class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-emerald-500 focus:border-emerald-500" placeholder="Any handoff notes for the coordinator..."></textarea>
                        </div>

                        <div class="flex justify-end space-x-2 pt-2 border-t">
                            <button type="button" @click="openEndorseModal = false" class="px-4 py-2 bg-gray-200 rounded-xl text-xs font-bold">Cancel</button>
                            <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-md">Confirm & Forward</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ================= SEND BACK MODAL ================= -->
            <div x-show="openNotEndorseModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4">
                <div @click.away="openNotEndorseModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
                    <div class="flex justify-between items-center border-b pb-3">
                        <h3 class="text-lg font-bold text-red-600">Do Not Endorse</h3>
                        <button @click="openNotEndorseModal = false" class="text-gray-400 hover:text-gray-600">✕</button>
                    </div>

                    <form action="{{ route('eic.manuscripts.endorse', $manuscript) }}" method="POST" class="space-y-4">
                        @csrf
                        <input type="hidden" name="decision" value="not_endorse">

                        <p class="text-sm text-gray-600">
                            This manuscript will <strong>not</strong> go to production. It is sent back to Final Editorial Decision, and the assigned editor is notified with your reason.
                        </p>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Reason for Sending Back <span class="text-red-500">*</span></label>
                            <textarea name="justification" rows="4" required class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-red-500 focus:border-red-500" placeholder="State the reason this manuscript cannot proceed to production..."></textarea>
                        </div>

                        <div class="flex justify-end space-x-2 pt-2 border-t">
                            <button type="button" @click="openNotEndorseModal = false" class="px-4 py-2 bg-gray-200 rounded-xl text-xs font-bold">Cancel</button>
                            <button type="submit" class="px-5 py-2 bg-red-600 hover:bg-red-700 text-white rounded-xl text-xs font-bold shadow-md">Confirm & Send Back</button>
                        </div>
                    </form>
                </div>
            </div>

    </div>
</x-app-layout>