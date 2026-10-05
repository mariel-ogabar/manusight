<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between font-sans text-xs">
            <div>
                <!-- Main Header Title -->
                <h2 class="text-xl font-bold text-[#11244E] leading-tight">
                    {{ __('Final Editorial Decision') }} - {{ $manuscript->reference_no }}
                </h2>
            </div>
        </div>
    </x-slot>

    @php
        $isFinalCompleted = in_array($manuscript->stage, ['production', 'rejected']);
        
        $currentActiveRound = $manuscript->current_round ?? 1;
        $isPastRound = $round < $currentActiveRound;
        
        $latestEicDecisionThisRound = $manuscript->feedbacks
            ->where('role_type', 'eic')
            ->where('round', $round)
            ->sortByDesc('created_at')
            ->first();

        $twgReturnFeedbacks = $manuscript->feedbacks
            ->where('role_type', 'twg')
            ->where('recommendation', 'not_endorse')
            ->sortByDesc('created_at');

        // If the TWG (via twg-endorsement) sent the manuscript back to Final
        // Editorial Decision AFTER the EIC's latest decision this round, that
        // decision has been overturned — the EIC needs to decide again, so it
        // no longer counts as "already decided" for locking purposes.
        $latestTwgReturn = $twgReturnFeedbacks->first();
        $wasReturnedAfterDecision = $latestEicDecisionThisRound && $latestTwgReturn
            && $latestTwgReturn->created_at->gt($latestEicDecisionThisRound->created_at);

        $hasEicDecisionThisRound = $latestEicDecisionThisRound && !$wasReturnedAfterDecision;

        $isDecisionLocked = $isFinalCompleted || $isPastRound || ($hasEicDecisionThisRound && in_array($manuscript->stage, ['final_editorial_decision', 'production', 'rejected']));

        // 1. EIC Decision History (Round Filtered)
        $eicFeedbacks = $manuscript->feedbacks
            ->where('role_type', 'eic')
            ->where('stage', 'final_editorial_decision')
            ->where('round', $round)
            ->sortByDesc('created_at');
        
        $latestRevisionFeedback = $eicFeedbacks->first();
        
        // 2. Revision Files (Round Assigned Filtered)
        $revisionFiles = $manuscript->files
            ->where('version', '>', 1)
            ->where('round_assigned', $round)
            ->where('is_selected', false)
            ->sortByDesc('created_at');

        // 3. Section Editor's Recommendations (Round Filtered)
        $editorFeedbacks = $manuscript->feedbacks
            ->where('role_type', 'editor')
            ->where('round', $round)
            ->sortByDesc('created_at');

        $latestEditorFeedback = $editorFeedbacks->first();
        $roundReviews = $manuscript->reviews->where('round', $round);

        // 4. Reviewer Reports Summary (Round Filtered)
        
        $allAssignedReviewersCount = $manuscript->reviewers()->wherePivot('round', $round)->count();
        $completedReviewsCount = $roundReviews->where('is_submitted', true)->count();

        // Target file for reviewer annotations link
        $targetFile = $manuscript->files->where('round_assigned', $round)->where('file_type', 'manuscript')->first() 
            ?? $manuscript->files->where('file_type', 'manuscript')->first() 
            ?? $manuscript->files->first();
    @endphp

    <div class="max-w-7xl mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 space-y-6 font-sans text-xs" 
     x-data="{ 
         openAcceptModal: {{ $errors->has('selected_file_ids') ? 'true' : 'false' }}, 
         openRevisionModal: {{ $errors->has('revision_files.*') || ($errors->has('remarks') && old('decision') !== 'accept' && old('decision') !== 'reject') ? 'true' : 'false' }}, 
         openRejectModal: {{ $errors->has('remarks') && old('decision') === 'reject' ? 'true' : 'false' }}, 
         revisionType: '{{ old('decision', 'minor_revision') }}' 
     }">
        
        <a href="{{ route('eic.journals.manuscripts', $manuscript->journal_id) }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>

        <div class="space-y-6">

            <!-- ================= EIC TRACKER COMPONENT ================= -->
            <x-eic-tracker :manuscript="$manuscript" :stage="$stage" />
            <!-- ================= END TRACKER ================= -->

            <x-round-tabs :manuscript="$manuscript" :stage="$stage" :round="$round" />

            <!-- Success Message Alert -->
            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Main Grid Layout -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- LEFT COLUMN -->
                <div class="lg:col-span-2 space-y-6">
                    
                    <!-- 1. REVIEW FILES SECTION -->
                    <div class="bg-white p-6 shadow-xs rounded-2xl border border-gray-200 border-l-4 border-l-[#11244E] space-y-4">
                        <div class="border-b border-gray-100 pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Review Files</h3>
                            <p class="text-xs font-normal text-gray-700 mt-0.5">Files selected and approved for peer review.</p>
                        </div>

                        <div class="space-y-3">
                            @forelse($manuscript->files->where('is_selected', true)->where('round_assigned', $round) as $file)
                                <div class="p-4 border border-gray-200 rounded-xl flex items-center justify-between bg-gray-50/50">
                                    <div class="flex items-center space-x-3">
                                        <div class="text-[#11244E] p-1">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        </div>
                                        <div>
                                            <div class="flex items-center space-x-2">
                                                <a href="{{ route('manuscripts.preview', [$manuscript->id, $file->id]) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-900 hover:underline">
                                                    {{ $file->original_name ?: basename($file->file_path) }}
                                                </a>
                                                <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-gray-200 text-gray-700 rounded-md">{{ str_replace('_', ' ', $file->file_type) }}</span>
                                            </div>
                                            <p class="text-xs font-normal text-gray-700 mt-0.5">
                                                📅 Uploaded: {{ $file->created_at->format('n/j/Y') }} &nbsp;|&nbsp; v{{ $file->version ?? 1 }}
                                            </p>
                                        </div>
                                    </div>
                                    <!-- Preview & Download Icon Buttons -->
                                    <div class="flex items-center space-x-3">
                                        <a href="{{ route('manuscripts.preview', [$manuscript->id, $file->id]) }}" class="text-gray-400 hover:text-indigo-600 transition" title="Preview File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </a>
                                        <a href="{{ Storage::url($file->file_path) }}" class="text-gray-400 hover:text-gray-600 transition" title="Download File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-center text-xs font-normal text-gray-700 bg-gray-50 rounded-xl border border-dashed border-gray-200">
                                    No review files found.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- RETURNED FROM TWG ENDORSEMENT -->
                    @if($twgReturnFeedbacks->isNotEmpty())
                        <div class="bg-white p-6 shadow-xs rounded-2xl border border-gray-200 border-l-4 border-l-red-500 space-y-4">
                            <div class="border-b border-gray-100 pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Returned from TWG Endorsement</h3>
                                <p class="text-xs font-normal text-gray-700 mt-0.5">The manuscript was sent back before reaching production. Review the reason below.</p>
                            </div>

                            <div class="space-y-3">
                                @foreach($twgReturnFeedbacks as $twgFeedback)
                                    <div class="p-4 border border-red-100 rounded-xl bg-red-50/40 space-y-2">
                                        <div class="flex justify-between items-center border-b border-red-100 pb-2">
                                            <span class="px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-md bg-red-100 text-red-800">
                                                Sent Back
                                            </span>
                                            <span class="text-xs font-semibold text-gray-500 flex items-center">
                                                <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                {{ \Carbon\Carbon::parse($twgFeedback->created_at)->format('M d, Y - h:i A') }}
                                            </span>
                                        </div>

                                        @if(!empty(trim($twgFeedback->remarks)))
                                            <div>
                                                <span class="text-[10px] font-bold text-gray-700 uppercase tracking-wider">Reason for Sending Back:</span>
                                                <p class="text-xs font-normal text-gray-700 mt-1 bg-white p-3 rounded-xl border border-gray-200 whitespace-pre-line">{{ $twgFeedback->remarks }}</p>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- EIC's Decision History -->
                    <div class="bg-white p-6 shadow-xs rounded-2xl border border-gray-200 border-l-4 border-l-[#11244E] space-y-4">
                        <div class="border-b border-gray-100 pb-3">
                            <h3 class="text-lg font-bold text-gray-900">EIC's Decision History</h3>
                            <p class="text-xs font-normal text-gray-700 mt-0.5">History of final editorial decisions and revision requests made for this manuscript.</p>
                        </div>

                        <div class="space-y-4">

                            @forelse($eicFeedbacks as $eicFeedback)
                                <div class="p-4 border border-gray-200 rounded-xl bg-gray-50/50 space-y-3">
                                    <div class="flex justify-between items-center border-b border-gray-100 pb-2">
                                        <span class="px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-md {{ in_array(strtolower($eicFeedback->recommendation), ['reject', 'rejected', 'decline', 'declined']) ? 'bg-red-100 text-red-800' : 'bg-purple-100 text-purple-800' }}">
                                            {{ str_replace('_', ' ', $eicFeedback->recommendation) }}
                                        </span>
                                        <span class="text-xs font-semibold text-gray-500 flex items-center">
                                            <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            {{ \Carbon\Carbon::parse($eicFeedback->created_at)->format('M d, Y - h:i A') }}
                                        </span>
                                    </div>

                                    @if(!empty(trim($eicFeedback->remarks)))
                                        <div>
                                            <span class="text-[10px] font-bold text-gray-700 uppercase tracking-wider">Notes / Decision Letter:</span>
                                            <p class="text-xs font-normal text-gray-700 mt-1 bg-white p-3 rounded-xl border border-gray-200 whitespace-pre-line">{{ $eicFeedback->remarks }}</p>
                                        </div>
                                    @endif

                                    @if($eicFeedback->deadline)
                                        <div>
                                            <span class="text-[10px] font-bold text-red-600 uppercase tracking-wider">Deadline:</span>
                                            <span class="text-xs font-semibold text-red-700 ml-1">{{ \Carbon\Carbon::parse($eicFeedback->deadline)->format('F d, Y') }}</span>
                                        </div>
                                    @endif

                                    @if($eicFeedback->file_path)
        @php
            $decodedData = json_decode($eicFeedback->file_path, true);
            $fileItems = is_array($decodedData) ? $decodedData : [$eicFeedback->file_path];
            
            // Alamin kung ang laman ay IDs o actual paths
            $isIdList = !empty($fileItems) && ctype_digit((string)$fileItems[0]);
            
            // Kung ID list (galing sa Accept modal), kunin ang mga file records mula sa database
            $productionAttachedFiles = $isIdList ? \App\Models\ManuscriptFile::whereIn('id', $fileItems)->get() : collect();
        @endphp

        <div class="mt-3 pt-3 border-t border-gray-200 space-y-2">
            <span class="text-[10px] font-bold text-gray-700 uppercase tracking-wider block">Attached File/s:</span>
            <div class="space-y-2">
                {{-- A. Kung ito ay mga file IDs galing sa Accept modal --}}
                @if($isIdList)
                    @foreach($productionAttachedFiles as $prodFile)
                        <div class="p-3 border border-gray-200 rounded-xl flex items-center justify-between bg-white shadow-2xs">
                            <div class="flex items-center space-x-2.5">
                                <div class="text-indigo-600 bg-indigo-50 p-2 rounded-lg">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                </div>
                                <span class="font-semibold text-gray-900 text-xs">{{ $prodFile->original_name ?: basename($prodFile->file_path) }}</span>
                            </div>

                            <div class="flex items-center space-x-3">
                                <a href="{{ route('manuscripts.preview', [$manuscript->id, $prodFile->id]) }}" class="text-gray-400 hover:text-indigo-600 transition" title="Preview File">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </a>
                                <a href="{{ Storage::url($prodFile->file_path) }}" class="text-gray-400 hover:text-gray-600 transition" title="Download File">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                    </svg>
                                </a>
                            </div>
                        </div>
                    @endforeach
                {{-- B. Kung ito ay mga direct file paths (galing sa Revision/Reject modals) --}}
                @else
                    @foreach($fileItems as $index => $path)
                        @php
                            $fileDisplayName = basename($path);
                            if (strpos($fileDisplayName, '_') !== false) {
                                $fileDisplayName = substr($fileDisplayName, strpos($fileDisplayName, '_') + 1);
                            }
                        @endphp
                        <div class="p-3 border border-gray-200 rounded-xl flex items-center justify-between bg-white shadow-2xs">
                            <div class="flex items-center space-x-2.5">
                                <div class="text-indigo-600 bg-indigo-50 p-2 rounded-lg">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                </div>
                                <span class="font-semibold text-gray-900 text-xs">{{ $fileDisplayName }}</span>
                            </div>

                            <div class="flex items-center space-x-3">
                                <a href="{{ route('manuscripts.preview', [$manuscript->id, $eicFeedback->id]) }}?type=feedback&index={{ $loop->index }}" class="text-gray-400 hover:text-indigo-600 transition" title="Preview File">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </a>
                                <a href="{{ Storage::url($path) }}" class="text-gray-400 hover:text-gray-600 transition" title="Download File">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                    </svg>
                                </a>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    @endif
                                </div>
                            @empty
                                <div class="p-6 text-center text-xs font-normal text-gray-700 bg-gray-50 rounded-xl border border-dashed border-gray-200">
                                    <p>No final decisions or revision requests issued by EIC yet.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- SUBMITTED AUTHOR REVISIONS -->
                    @if($revisionFiles->count() > 0)
                        <div class="bg-white p-6 shadow-xs rounded-2xl border border-gray-200 border-l-4 border-l-orange-500 space-y-4">
                            <div class="border-b border-gray-100 pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Revision Files</h3>
                                <p class="text-xs font-normal text-gray-700 mt-0.5">Carefully review the revised documents submitted by the author before making a final decision.</p>
                            </div>
                            
                            @php
                                $authorFeedbacks = $manuscript->feedbacks
                                    ->where('role_type', 'author')
                                    ->sortByDesc('created_at');

                                $groupedRevisionFiles = $revisionFiles->groupBy(function($file) {
                                    return $file->created_at->format('Y-m-d H:i');
                                });
                            @endphp

                            <div class="space-y-6 mt-2">
                                @forelse($groupedRevisionFiles as $uploadBatchTime => $filesInBatch)
                                    <div class="p-4 border border-gray-200 rounded-xl bg-gray-50/50 space-y-3" x-data="{ showEicMsg: false }">
                                        <div class="space-y-3">
                                            @foreach($filesInBatch as $revFile)
                                                <div class="p-3 border border-gray-200 rounded-xl flex justify-between items-center bg-white shadow-2xs">
                                                    <div class="flex items-center space-x-3">
                                                        <div class="text-orange-600 bg-orange-50 p-2.5 rounded-lg">
                                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                                        </div>
                                                        <div>
                                                            <div class="flex items-center space-x-2">
                                                                <span class="font-bold text-xs text-gray-900">{{ $revFile->original_name ?: basename($revFile->file_path) }}</span>
                                                                <span class="text-[10px] bg-orange-100 text-orange-800 px-2 py-0.5 rounded-md font-bold uppercase tracking-wider">
                                                                    {{ str_replace('_', ' ', $revFile->file_type) }} v{{ $revFile->version }}
                                                                </span>
                                                            </div>
                                                            <p class="text-xs font-normal text-gray-700 mt-1">📅 Uploaded: {{ $revFile->created_at->format('M j, Y - g:i A') }}</p>
                                                        </div>
                                                    </div>

                                                    <div class="flex items-center space-x-3">
                                                        <a href="{{ route('manuscripts.preview', [$manuscript->id, $revFile->id]) }}" class="text-gray-400 hover:text-indigo-600 transition" title="Preview File">
                                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                            </svg>
                                                        </a>
                                                        <a href="{{ Storage::url($revFile->file_path) }}" class="text-gray-400 hover:text-gray-600 transition" title="Download File">
                                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                                        </a>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>

                                        @php
                                            $batchFeedback = $authorFeedbacks->first(function($fb) use ($uploadBatchTime) {
                                                return $fb->created_at->format('Y-m-d H:i') === $uploadBatchTime;
                                            });
                                        @endphp

                                        @if($batchFeedback && !empty(trim($batchFeedback->remarks)))
                                            <div class="mt-3 pt-3 border-t border-gray-200">
                                                <button @click="showEicMsg = !showEicMsg" type="button" class="w-full flex items-center justify-between text-xs font-bold text-indigo-700 hover:text-indigo-900 focus:outline-none bg-indigo-50/70 p-2.5 rounded-xl transition">
                                                    <span class="flex items-center space-x-1.5">
                                                        <span>💬 See Author Message</span>
                                                    </span>
                                                    <svg class="w-4 h-4 transform transition-transform duration-200" :class="{ 'rotate-180': showEicMsg }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                                    </svg>
                                                </button>

                                                <div x-show="showEicMsg" x-transition class="mt-2 p-3 bg-white border border-indigo-100 rounded-xl text-xs font-normal text-gray-700 whitespace-pre-line leading-relaxed shadow-2xs">
                                                    {{ $batchFeedback->remarks }}
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <div class="p-6 text-center text-xs font-normal text-gray-700 bg-gray-50 rounded-xl border border-dashed border-gray-200">
                                        No revision files submitted by the author yet.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    @endif

                    <!-- Editor's Recommendation History -->
                    <div class="bg-white p-6 shadow-xs rounded-2xl border border-gray-200 border-l-4 border-l-[#11244E] space-y-4">
                        <div class="border-b border-gray-100 pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Editor's Recommendations</h3>
                            <p class="text-xs font-normal text-gray-700 mt-0.5">History of evaluations and recommendations from the assigned editor.</p>
                        </div>

                        <div class="space-y-4">
                            @php
                                $editorFeedbacks = $manuscript->feedbacks
                                    ->where('role_type', 'editor')
                                    ->where('round', $round)
                                    ->sortByDesc('created_at');
                            @endphp

                            @forelse($editorFeedbacks as $feedback)
                                <div class="p-4 border border-gray-200 rounded-xl bg-gray-50/50 space-y-3">
                                    <div class="flex justify-between items-center mb-2 border-b border-gray-100 pb-2">
                                        <div class="flex items-center space-x-2">
                                            <span class="text-[10px] font-bold text-gray-700 uppercase tracking-wider">Action:</span>
                                            <span class="px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-md {{ in_array(strtolower($feedback->recommendation), ['reject', 'rejected', 'decline', 'declined']) ? 'bg-red-100 text-red-800' : ($feedback->recommendation === 'accept' ? 'bg-emerald-100 text-emerald-800' : 'bg-orange-100 text-orange-800') }}">
                                                {{ str_replace('_', ' ', $feedback->recommendation) }}
                                            </span>
                                            <span class="text-[10px] bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded-md font-bold">Round {{ $feedback->round ?? 1 }}</span>
                                        </div>
                                        
                                        <span class="text-xs font-semibold text-gray-500">
                                           {{ \Carbon\Carbon::parse($feedback->created_at)->format('M d, Y - h:i A') }}
                                        </span>
                                    </div>

                                    <div>
                                        <span class="text-[10px] font-bold text-gray-700 uppercase tracking-wider">Editor Notes:</span>
                                        <p class="text-xs font-normal text-gray-700 mt-1 bg-white p-3 rounded-xl border border-gray-200 whitespace-pre-line">{{ $feedback->remarks }}</p>
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-center text-xs font-normal text-gray-700 bg-gray-50 rounded-xl border border-dashed border-gray-200">
                                    <p>The assigned editor has not submitted a recommendation yet.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- 3. REVIEWER REPORTS -->
                    <div class="bg-white p-6 shadow-xs rounded-2xl border border-gray-200 border-l-4 border-l-[#11244E] space-y-4">
                        <div class="border-b border-gray-100 pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Reviewer Reports</h3>
                            <p class="text-xs font-normal text-gray-700 mt-0.5">Reviewers' comments and decision recommendation.</p>
                        </div>

                        <div class="space-y-3">
                            @forelse($roundReviews as $review)
                                @php
                                    $hasAnnotations = false;
                                    if ($targetFile) {
                                        $hasAnnotations = App\Models\ManuscriptAnnotation::where('manuscript_id', $manuscript->id)
                                            ->where('manuscript_file_id', $targetFile->id)
                                            ->where('user_id', $review->reviewer_id)
                                            ->exists();
                                    }
                                @endphp

                                <div class="p-4 bg-white rounded-xl border border-gray-200 space-y-3 shadow-xs">
                                    <div class="flex justify-between items-center font-bold text-xs text-gray-900 border-b border-gray-100 pb-2">
                                        <span>{{ $review->reviewer->name ?? (($review->reviewer->first_name ?? '') . ' ' . ($review->reviewer->last_name ?? '')) }}</span>

                                        @if($targetFile && $hasAnnotations)
                                            <a href="{{ route('manuscripts.annotate', [$manuscript->id, $targetFile->id]) }}?reviewer_id={{ $review->reviewer_id }}" class="inline-flex items-center space-x-1 text-[10px] font-bold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 px-2 py-1 rounded-lg transition shadow-2xs">
                                                <span>🔍 View Annotations</span>
                                            </a>
                                        @endif

                                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-md {{ in_array(strtolower($review->recommendation ?? ''), ['reject', 'rejected', 'decline', 'declined']) ? 'bg-red-100 text-red-800' : 'bg-indigo-100 text-indigo-700' }}">
                                            {{ str_replace('_', ' ', $review->recommendation ?? 'Pending') }}
                                        </span>
                                    </div>
                                    
                                    <div class="text-xs font-normal text-gray-700 space-y-2">
                                        <!-- Comments to Editor -->
                                        <div class="bg-amber-50 p-3 rounded-xl border border-amber-100 space-y-1">
                                            <p class="font-bold text-amber-900 flex items-center text-xs">
                                                <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                                Comments to Editor
                                            </p>
                                            <p class="text-xs font-normal text-gray-700">{{ $review->comments_to_editor ?: 'No confidential comments provided.' }}</p>
                                        </div>

                                        <!-- Comments to Author -->
                                        <div class="bg-gray-50/50 p-3 rounded-xl border border-gray-100 space-y-1">
                                            <p class="font-bold text-gray-900 text-xs">Comments to Author</p>
                                            <p class="text-xs font-normal text-gray-700">{{ $review->comments_to_author_and_editor ?: 'No comments provided for the author.' }}</p>
                                        </div>
                                    </div>

                                    <!-- Reviewer Attachments Section -->
                                    @if(method_exists($review, 'attachments') && $review->attachments->count() > 0)
                                        <div class="mt-3 pt-3 border-t border-gray-200 space-y-2">
                                            <span class="text-[10px] font-bold text-gray-700 uppercase tracking-wider block">Reviewer Attachments:</span>
                                            <div class="space-y-2">
                                                @foreach($review->attachments as $att)
                                                    <div class="p-3 border border-gray-200 rounded-xl flex items-center justify-between bg-white shadow-2xs">
                                                        <div class="flex items-center space-x-2.5">
                                                            <div class="text-indigo-600 bg-indigo-50 p-2 rounded-lg">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                                            </div>
                                                            <span class="font-medium text-gray-900 text-xs">{{ $att->original_name ?: basename($att->file_path) }}</span>
                                                        </div>

                                                        <div class="flex items-center space-x-3">
                                                            <a href="{{ route('manuscripts.preview', [$manuscript->id, $att->id]) }}?type=reviewer_attachment" class="text-gray-400 hover:text-indigo-600 transition" title="Preview File">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                                </svg>
                                                            </a>
                                                            <a href="{{ Storage::url($att->file_path) }}" class="text-gray-400 hover:text-gray-600 transition" title="Download File">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                                            </a>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="p-6 text-center text-xs font-normal text-gray-700 bg-gray-50 rounded-xl border border-dashed border-gray-200">
                                    No reviewer reports found.
                                </div>
                            @endforelse
                        </div>
                    </div>

                </div>

                <!-- RIGHT COLUMN: Actions & Buttons -->
                <div class="space-y-6">
                    
                    <!-- WORKFLOW STATUS CARD -->
                    <div class="bg-white p-6 shadow-xs rounded-2xl border border-gray-200 space-y-4">
                        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                            <span class="text-sm font-bold text-gray-900">Workflow Status (Round {{ $round }})</span>
                            <span class="relative flex h-2.5 w-2.5">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                            </span>
                        </div>

                        <div class="space-y-3 text-xs">
                            <div class="grid grid-cols-2 gap-3 pb-3 border-b border-gray-100">
                                <div>
                                    <span class="text-[10px] font-medium text-gray-500 uppercase tracking-wider block">Assigned Editor</span>
                                    <p class="font-bold text-gray-900 mt-0.5 text-xs truncate">
                                        {{ $manuscript->assignedEditor->name ?? (($manuscript->assignedEditor->first_name ?? '') . ' ' . ($manuscript->assignedEditor->last_name ?? '')) ?: 'None Assigned' }}
                                    </p>
                                </div>
                                <div>
                                    <span class="text-[10px] font-medium text-gray-500 uppercase tracking-wider block">Current Status</span>
                                    <div class="mt-0.5">
                                        @php
                                            $currentRound = $round;

                                            $latestEicFeedbackThisRound = $manuscript->feedbacks
                                                ->where('role_type', 'eic')
                                                ->where('round', $currentRound)
                                                ->sortByDesc('created_at')
                                                ->first();

                                            $isEicRevisionRequested = $latestEicFeedbackThisRound && in_array($latestEicFeedbackThisRound->recommendation, ['minor_revision', 'major_revision', 'revision']);
                                            $isEicAccepted = $latestEicFeedbackThisRound && $latestEicFeedbackThisRound->recommendation === 'accept';

                                            $currentRoundEditorFeedback = $manuscript->feedbacks
                                                ->where('role_type', 'editor')
                                                ->where('round', $currentRound)
                                                ->sortByDesc('created_at')
                                                ->first();

                                            $hasEditorSubmittedThisRound = $currentRoundEditorFeedback && in_array($currentRoundEditorFeedback->recommendation, ['accept', 'minor_revision', 'major_revision', 'decline', 'declined']);

                                            $hasAuthorSubmittedThisRound = false;
                                            if ($isEicRevisionRequested) {
                                                $hasAuthorSubmittedThisRound = $manuscript->files
                                                    ->where('round_assigned', $currentRound)
                                                    ->where('created_at', '>', $latestEicFeedbackThisRound->created_at)
                                                    ->isNotEmpty();
                                            }

                                            $acceptedReviewersForRound = $manuscript->reviewers()
                                                ->wherePivot('round', $round)
                                                ->wherePivotIn('status', ['in_progress', 'completed', 'review_submitted'])
                                                ->get();

                                            $allAcceptedReviewersCount = $acceptedReviewersForRound->count();
                                            
                                            $completedReviewsCount = $manuscript->reviews()
                                                ->where('round', $round)
                                                ->where('is_submitted', true)
                                                ->whereIn('reviewer_id', $acceptedReviewersForRound->pluck('id'))
                                                ->count();

                                            if ($isEicAccepted || $manuscript->stage === 'production' || $manuscript->stage === 'publication') {
                                                $statusText = 'Accepted';
                                                $statusColor = 'bg-emerald-100 text-emerald-800';
                                            } elseif ($hasEditorSubmittedThisRound) {
                                                $statusText = 'Awaiting EiC Decision';
                                                $statusColor = 'bg-amber-100 text-amber-800';
                                            } elseif ($isEicRevisionRequested && $hasAuthorSubmittedThisRound) {
                                                $statusText = 'Revision Submitted';
                                                $statusColor = 'bg-cyan-100 text-cyan-800';
                                            } elseif ($isEicRevisionRequested && !$hasAuthorSubmittedThisRound) {
                                                $statusText = 'Revision Requested';
                                                $statusColor = 'bg-orange-100 text-orange-800';
                                            } elseif ($manuscript->assigned_editor_id) {
                                                $statusText = 'With Editor / In Review';
                                                $statusColor = 'bg-indigo-100 text-indigo-800';
                                            } else {
                                                $statusText = 'Assign Editor';
                                                $statusColor = 'bg-purple-100 text-purple-800';
                                            }
                                        @endphp

                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider {{ $statusColor }}">
                                            {{ $statusText }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Reviewers Progress Counter -->
                            <div>
                                <span class="text-[10px] font-medium text-gray-500 uppercase tracking-wider block">Reviewers Completed</span>
                                <p class="font-bold text-gray-900 mt-0.5 text-xs">
                                    {{ $completedReviewsCount }} out of {{ max($allAcceptedReviewersCount, 0) }} completed
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons Card -->
                    <div class="bg-white p-6 shadow-xs rounded-2xl border border-gray-200 space-y-4 sticky top-6">
                        <div class="border-b border-gray-100 pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Decision & Actions</h3>
                            <p class="text-xs font-normal text-gray-700 mt-0.5">Manage submission review outcomes and decisions.</p>
                        </div>

                        <!-- Accept Button (Solid Emerald) -->
                        <button @if($isDecisionLocked) disabled @else @click="openAcceptModal = true" @endif type="button" class="w-full flex items-center justify-center space-x-2 py-2.5 px-4 {{ $isDecisionLocked ? 'bg-emerald-50 text-emerald-400 border border-emerald-300 opacity-60 cursor-not-allowed' : 'bg-emerald-700 hover:bg-emerald-800 text-white' }} rounded-xl font-bold text-xs shadow-xs transition">
                            <svg class="w-4 h-4 {{ $isDecisionLocked ? 'text-emerald-400' : 'text-white' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Accept for Production</span>
                        </button>

                        <!-- Minor Revision Button (Solid Yellow) -->
                        <button @if($isDecisionLocked) disabled @else @click="revisionType = 'minor_revision'; openRevisionModal = true" @endif type="button" class="w-full flex items-center justify-center space-x-2 py-2.5 px-4 {{ $isDecisionLocked ? 'bg-yellow-100 text-yellow-400 opacity-60 cursor-not-allowed' : 'bg-yellow-500 hover:bg-yellow-600 text-white' }} rounded-xl font-bold text-xs shadow-xs transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            <span>Minor Revision</span>
                        </button>

                        <!-- Major Revision Button (Solid Orange) -->
                        <button @if($isDecisionLocked) disabled @else @click="revisionType = 'major_revision'; openRevisionModal = true" @endif type="button" class="w-full flex items-center justify-center space-x-2 py-2.5 px-4 {{ $isDecisionLocked ? 'bg-orange-200 text-white opacity-60 cursor-not-allowed' : 'bg-orange-600 hover:bg-orange-700 text-white' }} rounded-xl font-bold text-xs shadow-xs transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <span>Major Revision</span>
                        </button>

                        <!-- Reject Button (Solid Red) -->
                        <button @if($isDecisionLocked) disabled @else @click="openRejectModal = true" @endif type="button" class="w-full flex items-center justify-center space-x-2 py-2.5 px-4 {{ $isDecisionLocked ? 'bg-red-200 text-white opacity-60 cursor-not-allowed' : 'bg-red-600 hover:bg-red-700 text-white' }} rounded-xl font-bold text-xs shadow-xs transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Reject Manuscript</span>
                        </button>

                        @if($isDecisionLocked)
                            <div class="bg-emerald-50 border border-emerald-200 p-4 rounded-xl space-y-2 text-center mt-4">
                                <span class="px-3 py-1 text-[10px] font-bold uppercase tracking-wider rounded-full bg-emerald-100 text-emerald-800">
                                    Decision Finalized
                                </span>
                                <p class="text-xs font-normal text-emerald-700 mt-2">A final decision has already been recorded for this round or this is a past review round.</p>
                            </div>
                        @endif
                    </div>

                </div>

            </div>
        </div>

        <!-- ================= ACCEPT MODAL ================= -->
        <div x-show="openAcceptModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/50 backdrop-blur-sm flex items-center justify-center p-4">
            <div @click.away="openAcceptModal = false" class="bg-white rounded-2xl max-w-4xl w-full my-auto shadow-2xl relative border border-gray-200 overflow-hidden max-h-[85vh] flex flex-col">
                
                <div class="flex justify-between items-center px-6 py-4 border-b border-gray-100 flex-shrink-0">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Accept & Proceed to Production</h3>
                        <p class="text-xs font-normal text-gray-700 mt-0.5">Configure final acceptance settings and production files.</p>
                    </div>
                    <button @click="openAcceptModal = false" class="text-gray-400 hover:text-gray-600">✕</button>
                </div>

                <form action="{{ route('eic.manuscripts.final-decision', $manuscript) }}" method="POST" class="flex flex-col flex-1 overflow-hidden">
                    @csrf
                    <input type="hidden" name="decision" value="accept">

                    @if ($errors->any())
                        <div class="mx-6 mt-4 p-4 bg-red-50 border border-red-200 rounded-2xl text-red-700 text-xs font-medium space-y-1">
                            <p class="font-bold">Please fix the following errors:</p>
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="p-6 overflow-y-auto flex-1 space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Decision Letter *</label>
                            <textarea name="remarks" rows="4" required class="w-full border-gray-300 rounded-xl shadow-xs text-xs font-normal text-gray-700 font-mono leading-relaxed focus:ring-[#11244E] focus:border-[#11244E]" placeholder="Enter decision letter content..."></textarea>
                        </div>

                        <div class="flex items-center space-x-2 bg-gray-50/50 p-3 rounded-xl border border-gray-200">
                            <input type="checkbox" name="include_annotations" value="1" id="acceptAnnot" class="rounded border-gray-300 text-[#11244E] w-4 h-4 shadow-xs focus:ring-[#11244E]" checked>
                            <label for="acceptAnnot" class="text-xs font-semibold text-gray-700 cursor-pointer">
                                Include reviewer annotations.
                            </label>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Select Files for Production *</label>
                            <div class="space-y-2 border border-gray-200 p-3 rounded-xl bg-gray-50/50 max-h-48 overflow-y-auto">
                                @php
                                    $groupedFiles = $manuscript->files->sortByDesc('version')->groupBy('file_type');
                                @endphp

                                @foreach($groupedFiles as $type => $files)
                                    <div class="mb-2 last:mb-0">
                                        <span class="text-[10px] font-bold text-gray-700 uppercase tracking-wider px-1">{{ str_replace('_', ' ', $type) }}</span>
                                        <div class="space-y-1.5 mt-1">
                                            @foreach($files as $file)
                                                <label class="flex items-center space-x-3 bg-white p-2 rounded-xl border {{ $loop->first ? 'border-emerald-200 shadow-2xs' : 'border-gray-200 opacity-60' }} cursor-pointer hover:bg-gray-50 transition">
                                                    <input type="checkbox" name="selected_file_ids[]" value="{{ $file->id }}" class="rounded border-gray-300 text-emerald-600 shadow-xs focus:ring-emerald-500 w-4 h-4">
                                                    <div class="flex-1 flex items-center justify-between">
                                                        <span class="text-xs font-semibold {{ $loop->first ? 'text-gray-900' : 'text-gray-700' }}">{{ $file->original_name ?: basename($file->file_path) }}</span>
                                                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-md {{ $loop->first ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-700' }}">v{{ $file->version }}</span>
                                                    </div>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-3 px-6 py-3 bg-white flex-shrink-0 border-t border-gray-100">
                        <button type="button" @click="openAcceptModal = false" class="px-4 py-2 bg-white border border-gray-200 rounded-xl text-gray-700 text-xs font-semibold hover:bg-gray-50 transition">
                            CANCEL
                        </button>
                        <button type="submit" class="px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white rounded-xl text-xs font-semibold shadow-xs transition">
                            SEND DECISION LETTER
                        </button>
                    </div>
                </form>

            </div>
        </div>

        <!-- ================= REVISION MODAL ================= -->
        <div x-show="openRevisionModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/50 backdrop-blur-sm flex items-center justify-center p-4">
            <div @click.away="openRevisionModal = false" x-data="eicRevisionUpload()" class="bg-white rounded-2xl max-w-5xl w-full my-auto shadow-2xl relative border border-gray-200 overflow-hidden max-h-[85vh] flex flex-col">
                
                <div class="flex justify-between items-center px-6 py-4 border-b border-gray-100 flex-shrink-0">
                    <div>
                        <h3 class="text-base font-bold text-gray-900" x-text="revisionType === 'minor_revision' ? 'Request Minor Revision' : 'Request Major Revision'"></h3>
                        <p class="text-xs font-normal text-gray-700 mt-0.5">Specify feedback details, upload instructions, and deadlines.</p>
                    </div>
                    <button @click="openRevisionModal = false" class="text-gray-400 hover:text-gray-600">✕</button>
                </div>

                <form id="revision-form" action="{{ route('eic.manuscripts.final-decision', $manuscript) }}" method="POST" enctype="multipart/form-data" @submit="syncFilesToForm()" class="flex flex-col flex-1 overflow-hidden">
                    @csrf
                    <input type="hidden" name="decision" x-model="revisionType">

                    @if ($errors->any())
                        <div class="mx-6 mt-4 p-4 bg-red-50 border border-red-200 rounded-2xl text-red-700 text-xs font-medium space-y-1">
                            <p class="font-bold">Please fix the following errors:</p>
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="p-6 grid grid-cols-1 lg:grid-cols-12 gap-6 overflow-y-auto flex-1">
                        <!-- Left Column (Notes & Deadline): 5 cols out of 12 -->
                        <div class="lg:col-span-5 flex flex-col justify-between space-y-4">
                            <div class="flex-1 flex flex-col">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Decision Letter *</label>
                                <textarea name="remarks" rows="4" required class="w-full flex-1 border-gray-300 rounded-xl shadow-xs text-xs font-normal text-gray-700 font-mono leading-relaxed focus:ring-[#11244E] focus:border-[#11244E]" placeholder="Enter decision letter content..."></textarea>
                            </div>

                            <div class="space-y-3">
                                <div class="flex items-center space-x-2 bg-gray-50/50 p-3 rounded-xl border border-gray-200">
                                    <input type="checkbox" name="include_annotations" value="1" id="revAnnot" class="rounded border-gray-300 text-[#11244E] w-4 h-4 shadow-xs focus:ring-[#11244E]" checked>
                                    <label for="revAnnot" class="text-xs font-semibold text-gray-700 cursor-pointer">
                                        Include reviewer annotations.
                                    </label>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Revision Deadline *</label>
                                    <input type="date" name="deadline" value="{{ optional($latestRevisionFeedback)->deadline ? \Carbon\Carbon::parse($latestRevisionFeedback->deadline)->format('Y-m-d') : '' }}" required class="w-full border-gray-300 rounded-xl shadow-xs text-xs font-normal text-gray-700 focus:ring-[#11244E] focus:border-[#11244E]">
                                </div>
                            </div>
                        </div>

                        <!-- Right Column (File Attachments & Table): 7 cols out of 12 -->
                        <div class="lg:col-span-7 space-y-4">
                            <div class="space-y-1">
                                <label class="block text-xs font-semibold text-gray-700">Attach Files (Optional)</label>
                                <div class="p-4 bg-gray-50/50 rounded-xl border border-gray-200 flex items-center gap-4">
                                    <div class="flex-1 flex space-x-2">
                                        <input type="file" x-ref="fileInput" class="w-full text-xs font-normal text-gray-700 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-gray-200 file:text-gray-700 hover:file:bg-gray-300 cursor-pointer">
                                        <button type="button" @click="addFile()" class="px-4 py-2 bg-[#11244E] text-white rounded-xl text-xs font-semibold hover:bg-[#1E386B] transition shadow-xs">
                                            Add
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="overflow-x-auto border border-gray-200 rounded-xl">
                                <table class="min-w-full divide-y divide-gray-200 text-xs">
                                    <thead class="bg-gray-50 text-[10px] font-bold uppercase tracking-wider text-gray-500">
                                        <tr>
                                            <th class="px-4 py-3 text-center border-r border-gray-200">#</th>
                                            <th class="px-4 py-3 text-center border-r border-gray-200">File Name</th>
                                            <th class="px-4 py-3 text-center border-r border-gray-200">File Format</th>
                                            <th class="px-4 py-3 text-center">Action(s)</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 bg-white">
                                        <template x-for="(item, index) in filesList" :key="index">
                                            <tr class="divide-x divide-gray-200">
                                                <td class="px-4 py-3 text-xs font-normal text-gray-700 text-center" x-text="index + 1"></td>
                                                <td class="px-4 py-3 text-xs font-medium text-gray-900 text-center" x-text="item.file.name"></td>
                                                <td class="px-4 py-3 text-xs font-normal text-gray-700 uppercase text-center" x-text="item.extension"></td>
                                                <td class="px-4 py-3 text-center">
                                                    <button type="button" @click="removeFile(index)" class="text-red-500 hover:text-red-700" title="Delete">
                                                        <svg class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                    </button>
                                                </td>
                                            </tr>
                                        </template>
                                        <template x-if="filesList.length === 0">
                                            <tr>
                                                <td colspan="4" class="px-4 py-6 text-center text-xs font-normal text-gray-400">
                                                    No files added to the queue yet.
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div style="display:none;" x-ref="realInputs"></div>
                    </div>

                    <div class="flex justify-end space-x-3 px-6 py-4 bg-white flex-shrink-0 border-t border-gray-100">
                        <button type="button" @click="openRevisionModal = false" class="px-4 py-2 bg-white border border-gray-200 rounded-xl text-gray-700 text-xs font-semibold hover:bg-gray-50 transition">
                            CANCEL
                        </button>
                        <button type="submit" class="px-4 py-2 bg-[#11244E] hover:bg-[#1E386B] text-white rounded-xl text-xs font-semibold shadow-xs transition">
                            SEND DECISION LETTER
                        </button>
                    </div>
                </form>

            </div>
        </div>

        <!-- ================= REJECT MODAL ================= -->
        <div x-show="openRejectModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/50 backdrop-blur-sm flex items-center justify-center p-4">
            <div @click.away="openRejectModal = false" class="bg-white rounded-2xl max-w-lg w-full my-auto shadow-2xl relative border border-gray-200 overflow-hidden max-h-[85vh] flex flex-col">
                
                <div class="flex justify-between items-center px-6 py-4 border-b border-gray-100 flex-shrink-0">
                    <div>
                        <h3 class="text-base font-bold text-red-600">Reject Manuscript</h3>
                        <p class="text-xs font-normal text-gray-700 mt-0.5">State the final reason for manuscript rejection.</p>
                    </div>
                    <button @click="openRejectModal = false" class="text-gray-400 hover:text-gray-600">✕</button>
                </div>

                <form action="{{ route('eic.manuscripts.final-decision', $manuscript) }}" method="POST" class="flex flex-col flex-1 overflow-hidden">
                    @csrf
                    <input type="hidden" name="decision" value="reject">

                    @if ($errors->any())
                        <div class="mx-6 mt-4 p-4 bg-red-50 border border-red-200 rounded-2xl text-red-700 text-xs font-medium space-y-1">
                            <p class="font-bold">Please fix the following errors:</p>
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="p-6 overflow-y-auto flex-1 space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Reason for Rejection *</label>
                            <textarea name="remarks" rows="5" required class="w-full border-gray-300 rounded-xl shadow-xs text-xs font-normal text-gray-700 focus:ring-red-500 focus:border-red-500" placeholder="State reason..."></textarea>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-3 px-6 py-3 bg-white flex-shrink-0 border-t border-gray-100">
                        <button type="button" @click="openRejectModal = false" class="px-4 py-2 bg-white border border-gray-200 rounded-xl text-gray-700 text-xs font-semibold hover:bg-gray-50 transition">
                            CANCEL
                        </button>
                        <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-xl text-xs font-semibold shadow-xs transition">
                            CONFIRM REJECTION
                        </button>
                    </div>
                </form>

            </div>
        </div>

    </div>

    <!-- SCRIPT FOR DYNAMIC FILE UPLOAD QUEUEING -->
    <script>
        function eicRevisionUpload() {
            return {
                filesList: [],
                addFile() {
                    const fileInput = this.$refs.fileInput;
                    if (fileInput.files.length === 0) {
                        alert('Please choose a file to upload.');
                        return;
                    }

                    const file = fileInput.files[0];
                    const extension = file.name.split('.').pop();

                    this.filesList.push({
                        file: file,
                        extension: extension
                    });

                    this.syncFilesToForm();
                    fileInput.value = '';
                },
                removeFile(index) {
                    this.filesList.splice(index, 1);
                    this.syncFilesToForm();
                },
                syncFilesToForm() {
                    const container = this.$refs.realInputs;
                    container.innerHTML = `<input type="hidden" name="has_file_queue" value="1">`;
                    
                    this.filesList.forEach((item, index) => {
                        const dt = new DataTransfer();
                        dt.items.add(item.file);

                        const input = document.createElement('input');
                        input.type = 'file';
                        input.name = `revision_files[]`;
                        input.files = dt.files;
                        container.appendChild(input);
                    });
                }
            }
        }
    </script>
</x-app-layout>