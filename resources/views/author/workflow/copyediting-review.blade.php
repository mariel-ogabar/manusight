<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Manuscript Tracking: ') }} {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full" x-data="{ openApproveModal: false, openRevisionModal: false }">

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

            <!-- ================= PRODUCTION SUB-STAGE TABS ================= -->
            <x-production-tabs :manuscript="$manuscript" :stage="$stage ?? null" />
            <!-- ================= END TABS ================= -->

            <!-- Session Alert Messages -->
            @if(session('success'))
                <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center space-x-3 text-emerald-800 text-sm font-medium shadow-sm">
                    <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 bg-red-50 border border-red-200 rounded-xl flex items-center space-x-3 text-red-700 text-sm font-medium shadow-sm">
                    <svg class="w-5 h-5 text-red-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/></svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @php
                $substage = $copyeditingSubstage ?? 'awaiting_copyeditor';
            @endphp

            <!-- Status / Notice Banner -->
            @if($substage === 'pending_author')
                <div class="p-4 bg-sky-50 border border-sky-200 rounded-xl flex items-center space-x-3 text-sky-800 text-sm font-medium shadow-sm">
                    <svg class="w-5 h-5 text-sky-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Your manuscript is <strong>ready for copyediting review</strong>. Please check the copyedited file below and let us know if it's good to go or needs further changes.</span>
                </div>
            @elseif($substage === 'author_responded')
                <div class="p-4 bg-purple-50 border border-purple-200 rounded-xl flex items-center space-x-3 text-purple-800 text-sm font-medium shadow-sm">
                    <svg class="w-5 h-5 text-purple-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                    <span>Thanks — we've recorded your response. The TWG Coordinator will review it next.</span>
                </div>
            @elseif(in_array($substage, ['approved', 'completed'], true))
                <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center space-x-3 text-emerald-800 text-sm font-medium shadow-sm">
                    <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Copyediting for your manuscript has been <strong>approved</strong>. It's now moving forward to typesetting & layout.</span>
                </div>
            @else
                <div class="p-4 bg-gray-50 border border-gray-200 rounded-xl flex items-center space-x-3 text-gray-700 text-sm font-medium shadow-sm">
                    <svg class="w-5 h-5 text-gray-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Your manuscript is currently being <strong>copyedited</strong> by our team. We'll notify you once it's ready for your review.</span>
                </div>
            @endif

            <!-- COPYEDITED FILE -->
            <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 border border-gray-100">
                <div class="border-b pb-3">
                    <h3 class="text-lg font-bold text-gray-900">Copyedited Manuscript File</h3>
                    <p class="text-xs text-gray-500">The file passed along by our Copyediting team.</p>
                </div>

                @if($copyeditedFile)
                    <div class="p-4 border border-gray-200 rounded-xl flex items-center justify-between bg-gray-50/50 hover:bg-gray-50 transition">
                        <div class="flex items-center space-x-3">
                            <div class="text-blue-600 bg-blue-50 p-2.5 rounded-lg">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            </div>
                            <div>
                                <div class="flex items-center space-x-2">
                                    <a href="{{ route('manuscripts.preview', [$manuscript->id, $copyeditedFile->id]) }}" class="font-semibold text-gray-900 hover:text-indigo-600 text-sm hover:underline">
                                        {{ $copyeditedFile->original_name ?: basename($copyeditedFile->file_path) }}
                                    </a>
                                    <span class="px-2 py-0.5 text-[10px] font-bold bg-blue-100 text-blue-800 rounded uppercase">Copyedited</span>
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
                            <a href="{{ Storage::url($copyeditedFile->file_path) }}" target="_blank" class="inline-flex items-center space-x-1 text-indigo-600 hover:text-indigo-900 font-semibold bg-indigo-50 hover:bg-indigo-100 px-3 py-2 rounded-lg text-xs transition">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                Download
                            </a>
                        </div>
                    </div>
                @else
                    <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed">
                        No copyedited file has been made available yet.
                    </div>
                @endif
            </div>

            <!-- FEEDBACK SUMMARY -->
            @if($forwardFeedback && $forwardFeedback->remarks)
                <div class="bg-white p-6 shadow sm:rounded-lg space-y-3 border border-gray-100">
                    <div class="border-b pb-3">
                        <h3 class="text-lg font-bold text-gray-900">Feedback Summary</h3>
                        <p class="text-xs text-gray-500">Notes from the TWG Coordinator on the copyedited file.</p>
                    </div>
                    <div class="p-4 bg-sky-50/60 border border-sky-100 rounded-xl text-sm text-gray-800">
                        <p class="whitespace-pre-line">{{ $forwardFeedback->remarks }}</p>
                        <p class="text-[11px] text-gray-400 mt-2">{{ \Carbon\Carbon::parse($forwardFeedback->created_at)->format('M d, Y - h:i A') }}</p>
                    </div>
                </div>
            @endif

            <!-- APPROVAL NOTES — the Coordinator's note when they approved
                 copyediting, most relevant when it overrode a "needs
                 revision" the Author had asked for. -->
            @if($copyeditingApprovalNote && $copyeditingApprovalNote->remarks)
                <div class="bg-white p-6 shadow sm:rounded-lg space-y-3 border border-gray-100">
                    <div class="border-b pb-3">
                        <h3 class="text-lg font-bold text-gray-900">TWG Coordinator's Approval Note</h3>
                        <p class="text-xs text-gray-500">Left when the Coordinator approved copyediting and moved this to typesetting.</p>
                    </div>
                    <div class="p-4 bg-indigo-50/60 border border-indigo-100 rounded-xl text-sm text-gray-800">
                        <p class="whitespace-pre-line">{{ $copyeditingApprovalNote->remarks }}</p>
                        <p class="text-[11px] text-gray-400 mt-2">{{ \Carbon\Carbon::parse($copyeditingApprovalNote->created_at)->format('M d, Y - h:i A') }}</p>
                    </div>
                </div>
            @endif

            <!-- AUTHOR DECISION (pending_author only) -->
            @if($substage === 'pending_author')
                <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 border-l-4 border-sky-500">
                    <div class="border-b pb-3">
                        <h3 class="text-lg font-bold text-gray-900">Your Response</h3>
                        <p class="text-xs text-gray-500">Let us know if the copyedited file is ready to move forward, or if it needs further changes.</p>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-3">
                        <button type="button" @click="openApproveModal = true" class="flex-1 py-3 px-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-sm shadow-sm transition">
                            Approved
                        </button>
                        <button type="button" @click="openRevisionModal = true"
                            class="flex-1 py-3 px-4 text-white rounded-xl font-bold text-sm shadow-sm transition hover:opacity-90"
                            style="background-color:#f59e0b;">
                            Needs Revision
                        </button>
                    </div>
                </div>
            @endif

            <!-- YOUR RESPONSE HISTORY -->
            @if($authorFeedbackHistory->isNotEmpty())
                <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 border border-gray-100">
                    <div class="border-b pb-3">
                        <h3 class="text-lg font-bold text-gray-900">Your Response History</h3>
                        <p class="text-xs text-gray-500">Your past responses on the copyedited manuscript.</p>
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

        </div>

        <!-- ================= APPROVE MODAL ================= -->
        <div x-show="openApproveModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4">
            <div @click.away="openApproveModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
                <div class="flex justify-between items-center border-b pb-3">
                    <h3 class="text-lg font-bold text-emerald-700">Approve Copyedited Manuscript</h3>
                    <button @click="openApproveModal = false" class="w-8 h-8 flex items-center justify-center rounded-full bg-gray-100 border border-gray-300 text-gray-600 hover:bg-gray-200 hover:text-gray-800 transition">✕</button>
                </div>

                <form action="{{ route('author.manuscripts.copyediting-review.store', $manuscript) }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="decision" value="approve">

                    <p class="text-sm text-gray-600">
                        This confirms the copyedited file looks good to you. It will be sent back to the TWG Coordinator for final approval.
                    </p>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Comment (optional)</label>
                        <textarea name="remarks" rows="3" maxlength="2000" class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-emerald-500 focus:border-emerald-500" placeholder="Anything you'd like the Coordinator to know..."></textarea>
                    </div>

                    <div class="flex justify-end space-x-2 pt-2 border-t">
                        <button type="button" @click="openApproveModal = false" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 transition">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-md">Confirm Approval</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ================= NEEDS REVISION MODAL ================= -->
        <div x-show="openRevisionModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4">
            <div @click.away="openRevisionModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
                <div class="flex justify-between items-center border-b pb-3">
                    <h3 class="text-lg font-bold text-amber-600">Request Further Changes</h3>
                    <button @click="openRevisionModal = false" class="w-8 h-8 flex items-center justify-center rounded-full bg-gray-100 border border-gray-300 text-gray-600 hover:bg-gray-200 hover:text-gray-800 transition">✕</button>
                </div>

                <form action="{{ route('author.manuscripts.copyediting-review.store', $manuscript) }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="decision" value="needs_revision">

                    <p class="text-sm text-gray-600">
                        Let us know what needs to be corrected. This will be sent to the TWG Coordinator to arrange further revisions.
                    </p>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">What needs revision? <span class="text-red-500">*</span></label>
                        <textarea name="remarks" rows="4" required class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-amber-500 focus:border-amber-500" placeholder="Describe the changes needed..."></textarea>
                    </div>

                    <div class="flex justify-end space-x-2 pt-2 border-t">
                        <button type="button" @click="openRevisionModal = false" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 transition">Cancel</button>
                        <button type="submit" class="px-5 py-2 text-white rounded-xl text-xs font-bold shadow-md hover:opacity-90 transition" style="background-color:#f59e0b;">Submit Request</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-app-layout>