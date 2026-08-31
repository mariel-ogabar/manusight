<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Final Editorial Decision') }} - {{ $manuscript->reference_no }}
        </h2>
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

        // Target file para sa reviewer annotations link
        $targetFile = $manuscript->files->where('round_assigned', $round)->where('file_type', 'manuscript')->first() 
            ?? $manuscript->files->where('file_type', 'manuscript')->first() 
            ?? $manuscript->files->first();
    @endphp

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full" x-data="{ openAcceptModal: false, openRevisionModal: false, openRejectModal: false, revisionType: 'minor_revision' }">
        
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
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Review Files</h3>
                            <p class="text-xs text-gray-500">Files selected and approved for peer review</p>
                        </div>

                        <div class="space-y-3">
                            @forelse($manuscript->files->where('is_selected', true)->where('round_assigned', $round) as $file)
                                <div class="p-4 border border-gray-200 rounded-lg flex items-center justify-between bg-gray-50/50">
                                    <div class="flex items-center space-x-3">
                                        <div class="text-blue-600">
                                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        </div>
                                        <div>
                                            <div class="flex items-center space-x-2">
                                                <a href="{{ route('manuscripts.preview', [$manuscript->id, $file->id]) }}" class="font-semibold text-indigo-600 hover:text-indigo-900 text-sm hover:underline">
                                                    {{ $file->original_name ?: basename($file->file_path) }}
                                                </a>
                                                <span class="px-2 py-0.5 text-[10px] font-bold bg-gray-200 text-gray-700 rounded uppercase">{{ str_replace('_', ' ', $file->file_type) }}</span>
                                            </div>
                                            <p class="text-xs text-gray-500 mt-0.5">
                                                📅 Uploaded: {{ $file->created_at->format('n/j/Y') }} &nbsp;|&nbsp; v{{ $file->version ?? 1 }}
                                            </p>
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
                                        <a href="{{ Storage::url($file->file_path) }}" class="text-gray-400 hover:text-gray-600 transition" title="Download File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed">
                                    No review files found.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- 🟢 BAGO: RETURNED FROM TWG ENDORSEMENT -->
                    @if($twgReturnFeedbacks->isNotEmpty())
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 border-l-4 border-red-500">
                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Returned from TWG Endorsement</h3>
                                <p class="text-xs text-gray-500">The manuscript was sent back before reaching production. Review the reason below.</p>
                            </div>

                            <div class="space-y-3">
                                @foreach($twgReturnFeedbacks as $twgFeedback)
                                    <div class="p-4 border rounded-xl bg-red-50/40 border-red-100 space-y-2">
                                        <div class="flex justify-between items-center border-b border-red-100 pb-2">
                                            <span class="px-3 py-1 text-[11px] font-extrabold uppercase rounded-md bg-red-100 text-red-800">
                                                Sent Back
                                            </span>
                                            <span class="text-xs font-semibold text-gray-500 flex items-center">
                                                <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                {{ \Carbon\Carbon::parse($twgFeedback->created_at)->format('M d, Y - h:i A') }}
                                            </span>
                                        </div>

                                        @if(!empty(trim($twgFeedback->remarks)))
                                            <div>
                                                <span class="text-xs font-bold text-gray-500 uppercase">Reason for Sending Back:</span>
                                                <p class="text-sm text-gray-800 mt-1 bg-white p-3 rounded-lg border border-gray-200 whitespace-pre-line">{{ $twgFeedback->remarks }}</p>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- EIC's Decision History -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">EIC's Decision History</h3>
                            <p class="text-xs text-gray-500">History of final editorial decisions and revision requests made for this manuscript.</p>
                        </div>

                        <div class="space-y-4">

                            @forelse($eicFeedbacks as $eicFeedback)
                                <div class="p-4 border rounded-xl bg-purple-50/30 border-purple-100 space-y-3">
                                    <div class="flex justify-between items-center border-b border-purple-100 pb-2">
                                        <span class="px-3 py-1 text-[11px] font-extrabold uppercase rounded-md bg-purple-100 text-purple-800">
                                            {{ str_replace('_', ' ', $eicFeedback->recommendation) }}
                                        </span>
                                        <span class="text-xs font-semibold text-gray-500 flex items-center">
                                            <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            {{ \Carbon\Carbon::parse($eicFeedback->created_at)->format('M d, Y - h:i A') }}
                                        </span>
                                    </div>

                                    @if(!empty(trim($eicFeedback->remarks)))
                                        <div>
                                            <span class="text-xs font-bold text-gray-500 uppercase">Notes / Decision Letter:</span>
                                            <p class="text-sm text-gray-800 mt-1 bg-white p-3 rounded-lg border border-gray-200 whitespace-pre-line">{{ $eicFeedback->remarks }}</p>
                                        </div>
                                    @endif

                                    @if($eicFeedback->deadline)
                                        <div>
                                            <span class="text-xs font-bold text-red-600 uppercase">Deadline:</span>
                                            <span class="text-xs font-semibold text-red-700 ml-1">{{ \Carbon\Carbon::parse($eicFeedback->deadline)->format('F d, Y') }}</span>
                                        </div>
                                    @endif

                                    @if($eicFeedback->file_path)
                                        @php
                                            $decodedData = json_decode($eicFeedback->file_path, true);
                                            $fileItems = is_array($decodedData) ? $decodedData : [$eicFeedback->file_path];
                                            
                                            $decodedPreviews = json_decode($eicFeedback->pdf_preview_path ?? '', true);
                                            $previewItems = is_array($decodedPreviews) ? $decodedPreviews : [$eicFeedback->pdf_preview_path];

                                            $isIdList = !empty($fileItems) && ctype_digit((string)$fileItems[0]);
                                        @endphp

                                        @if(!$isIdList)
                                            <div class="mt-3 pt-3 border-t border-purple-100 space-y-2">
                                                <span class="text-[11px] font-bold text-gray-700 uppercase block">Attached File/s:</span>
                                                <div class="space-y-2">
                                                    @foreach($fileItems as $index => $path)
                                                        @php
                                                            $currentPreviewPath = $previewItems[$index] ?? $path;
                                                            $fileDisplayName = basename($path);
                                                            if (strpos($fileDisplayName, '_') !== false) {
                                                                $fileDisplayName = substr($fileDisplayName, strpos($fileDisplayName, '_') + 1);
                                                            }
                                                        @endphp
                                                        <div class="p-3 border border-purple-100 rounded-xl flex items-center justify-between bg-white shadow-2xs">
                                                            <div class="flex items-center space-x-2.5">
                                                                <div class="text-indigo-600 bg-indigo-50 p-2 rounded-lg">
                                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                                                </div>
                                                                <span class="font-semibold text-gray-900 text-xs">{{ $fileDisplayName }}</span>
                                                            </div>

                                                            <div class="flex items-center space-x-3">
                                                                <a href="{{ route('manuscripts.preview', [$manuscript->id, $eicFeedback->id]) }}?type=feedback" class="text-gray-400 hover:text-indigo-600 transition" title="Preview File">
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
                                                </div>
                                            </div>
                                        @endif
                                    @endif
                                </div>
                            @empty
                                <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-xl border border-dashed">
                                    <p>No final decisions or revision requests issued by EIC yet.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- 🟢 BAGO: 1.5 SUBMITTED AUTHOR REVISIONS -->
                    @if($revisionFiles->count() > 0)
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 border-l-4 border-orange-500">
                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Revision Files</h3>
                                <p class="text-xs text-gray-500">Carefully review the revised documents submitted by the author before making a final decision.</p>
                            </div>
                            
                            @php
                                // Kunin ang mga mensahe/feedback ng author sa round na ito
                                $authorFeedbacks = $manuscript->feedbacks
                                    ->where('role_type', 'author')
                                    ->sortByDesc('created_at');

                                // I-group ang revision files base sa oras ng pagka-upload (batch upload)
                                $groupedRevisionFiles = $revisionFiles->groupBy(function($file) {
                                    return $file->created_at->format('Y-m-d H:i');
                                });
                            @endphp

                            <div class="space-y-6 mt-2">
                                @forelse($groupedRevisionFiles as $uploadBatchTime => $filesInBatch)
                                    <div class="p-4 border border-gray-200 rounded-xl bg-gray-50/50 space-y-3" x-data="{ showEicMsg: false }">
                                        <div class="space-y-3">
                                            @foreach($filesInBatch as $revFile)
                                                <div class="p-3 border border-gray-200 rounded-lg flex justify-between items-center bg-white shadow-2xs">
                                                    <div class="flex items-center space-x-3">
                                                        <div class="text-orange-600 bg-orange-50 p-2.5 rounded-lg">
                                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                                        </div>
                                                        <div>
                                                            <div class="flex items-center space-x-2">
                                                                <span class="font-bold text-sm text-gray-900">{{ $revFile->original_name ?: basename($revFile->file_path) }}</span>
                                                                <span class="text-[10px] bg-orange-100 text-orange-800 px-2 py-0.5 rounded font-extrabold uppercase tracking-wide">
                                                                    {{ str_replace('_', ' ', $revFile->file_type) }} v{{ $revFile->version }}
                                                                </span>
                                                            </div>
                                                            <p class="text-xs text-gray-500 mt-1">📅 Uploaded: {{ $revFile->created_at->format('M j, Y - g:i A') }}</p>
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

                                        <!-- 🟢 I-match ang mensahe ng author sa batch ng upload na ito -->
                                        @php
                                            $batchFeedback = $authorFeedbacks->first(function($fb) use ($uploadBatchTime) {
                                                return $fb->created_at->format('Y-m-d H:i') === $uploadBatchTime;
                                            });
                                        @endphp

                                        @if($batchFeedback && !empty(trim($batchFeedback->remarks)))
                                            <div class="mt-3 pt-3 border-t border-gray-200">
                                                <button @click="showEicMsg = !showEicMsg" type="button" class="w-full flex items-center justify-between text-xs font-bold text-indigo-700 hover:text-indigo-900 focus:outline-none bg-indigo-50/70 p-2.5 rounded-lg transition">
                                                    <span class="flex items-center space-x-1.5">
                                                        <span>💬 See Author Message</span>
                                                    </span>
                                                    <svg class="w-4 h-4 transform transition-transform duration-200" :class="{ 'rotate-180': showEicMsg }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                                    </svg>
                                                </button>

                                                <!-- Expandable Message Content -->
                                                <div x-show="showEicMsg" x-transition class="mt-2 p-3 bg-white border border-indigo-100 rounded-lg text-xs text-gray-700 whitespace-pre-line leading-relaxed shadow-2xs">
                                                    {{ $batchFeedback->remarks }}
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed">
                                        No revision files submitted by the author yet.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    @endif

                    <!-- Editor's Recommendation History -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Editor's Recommendations</h3>
                            <p class="text-xs text-gray-500">History of evaluations and recommendations from the assigned editor.</p>
                        </div>

                        <div class="space-y-4">
                            @php
                                $editorFeedbacks = $manuscript->feedbacks
                                    ->where('role_type', 'editor')
                                    ->where('round', $round)
                                    ->sortByDesc('created_at');
                            @endphp

                            @forelse($editorFeedbacks as $feedback)
                                <div class="p-4 border rounded-xl bg-gray-50 space-y-3">
                                    <div class="flex justify-between items-center mb-2 border-b border-gray-200 pb-2">
                                        <div class="flex items-center space-x-2">
                                            <span class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Action:</span>
                                            <span class="px-2.5 py-1 text-[10px] font-extrabold uppercase rounded-md {{ $feedback->recommendation === 'accept' ? 'bg-emerald-100 text-emerald-800' : 'bg-orange-100 text-orange-800' }}">
                                                {{ str_replace('_', ' ', $feedback->recommendation) }}
                                            </span>
                                            <span class="text-[10px] bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded font-bold">Round {{ $feedback->round ?? 1 }}</span>
                                        </div>
                                        
                                        <span class="text-xs font-semibold text-gray-500">
                                            {{ \Carbon\Carbon::parse($feedback->created_at)->format('M d, Y - h:i A') }}
                                        </span>
                                    </div>

                                    <div>
                                        <span class="text-xs font-bold text-gray-500 uppercase">Editor Notes:</span>
                                        <p class="text-sm text-gray-800 mt-1 bg-white p-3 rounded-lg border border-gray-200 whitespace-pre-line">{{ $feedback->remarks }}</p>
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-xl border border-dashed">
                                    <p>The assigned editor has not submitted a recommendation yet.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- 3. REVIEWER REPORTS -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Reviewer Reports</h3>
                            <p class="text-xs text-gray-500">Reviewers' comments and decision recommendation.</p>
                        </div>

                        <div class="space-y-3">
                            @forelse($roundReviews as $review)
                                @php
                                    // 🟢 SURIIN KUNG MAYROONG KAHIT ISANG ANNOTATION ANG REVIEWER NA ITO PARA SA TARGET FILE
                                    $hasAnnotations = false;
                                    if ($targetFile) {
                                        $hasAnnotations = App\Models\ManuscriptAnnotation::where('manuscript_id', $manuscript->id)
                                            ->where('manuscript_file_id', $targetFile->id)
                                            ->where('user_id', $review->reviewer_id)
                                            ->exists();
                                    }
                                @endphp

                                <div class="p-4 bg-white rounded-xl border border-gray-200 space-y-3 shadow-sm">
                                    <div class="flex justify-between items-center font-bold text-sm text-gray-800 border-b border-gray-100 pb-2">
                                        <span>{{ $review->reviewer->name ?? (($review->reviewer->first_name ?? '') . ' ' . ($review->reviewer->last_name ?? '')) }}</span>

                                        <!-- BUTTON PARA SA PARTIKULAR NA REVIEWER ANNOTATIONS (LALABAS LANG KUNG MAY ANNOTATION) -->
                                        @if($targetFile && $hasAnnotations)
                                            <a href="{{ route('manuscripts.annotate', [$manuscript->id, $targetFile->id]) }}?reviewer_id={{ $review->reviewer_id }}" class="inline-flex items-center space-x-1 text-[11px] font-bold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 px-2.5 py-1 rounded-lg transition shadow-2xs">
                                                <span>🔍 View Annotations</span>
                                            </a>
                                        @endif

                                        <span class="px-2.5 py-1 text-xs rounded-md bg-indigo-100 text-indigo-700 uppercase">
                                            {{ str_replace('_', ' ', $review->recommendation ?? 'Pending') }}
                                        </span>
                                    </div>
                                    
                                    <div class="text-xs text-gray-700 space-y-2">
                                        <!-- Comments to Editor -->
                                        <div class="bg-amber-50 p-3 rounded-lg border border-amber-100">
                                            <p class="font-bold text-amber-900 mb-1 flex items-center">
                                                <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                                Comments to Editor
                                            </p>
                                            <p class="text-gray-800">{{ $review->comments_to_editor ?: 'No confidential comments provided.' }}</p>
                                        </div>

                                        <!-- Comments to Author -->
                                        <div class="bg-gray-50 p-3 rounded-lg border border-gray-100 space-y-2">
                                            <p class="font-bold text-gray-900 mb-1">Comments to Author</p>
                                            <p class="text-gray-800">{{ $review->comments_to_author_and_editor ?: 'No comments provided for the author.' }}</p>
                                        </div>
                                    </div>

                                    <!-- Reviewer Attachments Section -->
                                    @if(method_exists($review, 'attachments') && $review->attachments->count() > 0)
                                        <div class="mt-3 pt-3 border-t border-gray-200 space-y-2">
                                            <span class="text-[10px] font-bold text-gray-500 uppercase block">Reviewer Attachments:</span>
                                            <div class="space-y-2">
                                                @foreach($review->attachments as $att)
                                                    <div class="p-2.5 border border-gray-200 rounded-lg flex items-center justify-between bg-white shadow-2xs">
                                                        <div class="flex items-center space-x-2">
                                                            <div class="text-indigo-600 bg-indigo-50 p-1.5 rounded-md">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                                            </div>
                                                            <span class="font-semibold text-gray-900 text-xs">{{ $att->original_name ?: basename($att->file_path) }}</span>
                                                        </div>

                                                        <!-- Preview at Download Icons -->
                                                        <div class="flex items-center space-x-2.5">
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
                                <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed border-gray-300">
                                    No reviewer reports found.
                                </div>
                            @endforelse
                        </div>
                    </div>

                </div>

                <!-- RIGHT COLUMN: Actions & Buttons -->
                <div class="space-y-6">
                    
                    <!-- LIVE STATUS FLAG & REVIEWER PROGRESS CARD -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 border-t-4 border-indigo-600">
                        <h3 class="text-sm font-bold text-gray-900 border-b pb-2 flex items-center justify-between">
                            <span>Workflow Status (Round {{ $round }})</span>
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        </h3>

                        <div class="space-y-3 text-xs">
                            <div class="grid grid-cols-2 gap-3 pb-3 border-b border-gray-100">
                                <div>
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Assigned Editor</span>
                                    <p class="font-bold text-gray-800 mt-0.5 text-xs truncate">
                                        {{ $manuscript->assignedEditor->name ?? (($manuscript->assignedEditor->first_name ?? '') . ' ' . ($manuscript->assignedEditor->last_name ?? '')) ?: 'None Assigned' }}
                                    </p>
                                </div>
                                <div>
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Current Status</span>
                                    <div class="mt-0.5">
                                        @php
                                            $currentRound = $round;

                                            // EIC Feedback para sa kasalukuyang round na ito
                                            $latestEicFeedbackThisRound = $manuscript->feedbacks
                                                ->where('role_type', 'eic')
                                                ->where('round', $currentRound)
                                                ->sortByDesc('created_at')
                                                ->first();

                                            $isEicRevisionRequested = $latestEicFeedbackThisRound && in_array($latestEicFeedbackThisRound->recommendation, ['minor_revision', 'major_revision', 'revision']);
                                            $isEicAccepted = $latestEicFeedbackThisRound && $latestEicFeedbackThisRound->recommendation === 'accept';

                                            // Editor Feedback para sa kasalukuyang round na ito
                                            $currentRoundEditorFeedback = $manuscript->feedbacks
                                                ->where('role_type', 'editor')
                                                ->where('round', $currentRound)
                                                ->sortByDesc('created_at')
                                                ->first();

                                            $hasEditorSubmittedThisRound = $currentRoundEditorFeedback && in_array($currentRoundEditorFeedback->recommendation, ['accept', 'minor_revision', 'major_revision', 'decline']);

                                            // Kung nag-submit ang author ng bagong file pagkatapos humiling ng revision sa round na ito
                                            $hasAuthorSubmittedThisRound = false;
                                            if ($isEicRevisionRequested) {
                                                $hasAuthorSubmittedThisRound = $manuscript->files
                                                    ->where('round_assigned', $currentRound)
                                                    ->where('created_at', '>', $latestEicFeedbackThisRound->created_at)
                                                    ->isNotEmpty();
                                            }

                                            // Bilangin ang mga nag-accept na reviewer para sa round na ito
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

                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-extrabold {{ $statusColor }}">
                                            {{ $statusText }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Reviewers Progress Counter -->
                            <div>
                                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Reviewers Completed</span>
                                <p class="font-bold text-gray-800 mt-0.5 text-xs">
                                    {{ $completedReviewsCount }} out of {{ max($allAcceptedReviewersCount, 0) }} completed
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons Card -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 sticky top-6">
                        <h3 class="text-lg font-bold text-gray-900 border-b pb-3">Decision Actions</h3>

                        <!-- Accept Button -->
                        <button @if($isDecisionLocked) disabled @else @click="openAcceptModal = true" @endif type="button" class="w-full flex items-center justify-center space-x-2 py-3 px-4 border border-emerald-600 {{ $isDecisionLocked ? 'bg-emerald-50 text-emerald-400 opacity-60 cursor-not-allowed' : 'text-emerald-700 bg-white hover:bg-emerald-50' }} rounded-xl font-bold text-sm shadow-sm transition">
                            <span>Accept for Production</span>
                        </button>

                        <!-- Minor Revision Button -->
                        <button @if($isDecisionLocked) disabled @else @click="revisionType = 'minor_revision'; openRevisionModal = true" @endif type="button" class="w-full flex items-center justify-center space-x-2 py-3 px-4 border border-blue-600 {{ $isDecisionLocked ? 'bg-blue-50 text-blue-400 opacity-60 cursor-not-allowed' : 'text-blue-700 bg-white hover:bg-blue-50' }} rounded-xl font-bold text-sm shadow-sm transition">
                            <span>Minor Revision</span>
                        </button>

                        <!-- Major Revision Button -->
                        <button @if($isDecisionLocked) disabled @else @click="revisionType = 'major_revision'; openRevisionModal = true" @endif type="button" class="w-full flex items-center justify-center space-x-2 py-3 px-4 border border-purple-600 {{ $isDecisionLocked ? 'bg-purple-50 text-purple-400 opacity-60 cursor-not-allowed' : 'text-purple-700 bg-white hover:bg-purple-50' }} rounded-xl font-bold text-sm shadow-sm transition">
                            <span>Major Revision</span>
                        </button>

                        <!-- Reject Button -->
                        <button @if($isDecisionLocked) disabled @else @click="openRejectModal = true" @endif type="button" class="w-full flex items-center justify-center space-x-2 py-3 px-4 {{ $isDecisionLocked ? 'bg-red-200 text-white opacity-60 cursor-not-allowed' : 'bg-red-600 hover:bg-red-700 text-white' }} rounded-xl font-bold text-sm shadow-sm transition">
                            <span>Reject Manuscript</span>
                        </button>

                        @if($isDecisionLocked)
                            <div class="bg-emerald-50 border border-emerald-200 p-4 rounded-xl space-y-2 text-center mt-2">
                                <span class="px-3 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-800 uppercase">
                                    Decision Finalized
                                </span>
                                <p class="text-xs text-emerald-700 mt-2">A final decision has already been recorded for this round or this is a past review round.</p>
                            </div>
                        @endif
                    </div>

                </div>

            </div>
        </div>

        <!-- ================= ACCEPT MODAL (FIXED TOP SPACING) ================= -->
        <div x-show="openAcceptModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-start justify-center pt-20 pb-10 px-4">
            <div @click.away="openAcceptModal = false" class="bg-white rounded-2xl max-w-4xl w-full p-6 shadow-2xl space-y-4 max-h-[85vh] overflow-y-auto relative">
                <div class="flex justify-between items-center border-b pb-3 sticky top-0 bg-white z-10 pt-1">
                    <h3 class="text-lg font-bold text-gray-900">Accept & Proceed to Production</h3>
                    <button @click="openAcceptModal = false" class="text-gray-400 hover:text-gray-600 font-bold text-lg">✕</button>
                </div>

                <form action="{{ route('eic.manuscripts.final-decision', $manuscript) }}" method="POST" class="space-y-5">
                    @csrf
                    <input type="hidden" name="decision" value="accept">

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Decision Letter *</label>
                        <textarea name="remarks" rows="12" required class="w-full border-gray-300 rounded-xl shadow-sm text-sm font-mono leading-relaxed focus:ring-emerald-500 focus:border-emerald-500" ></textarea>
                    </div>

                    <div class="flex items-center space-x-2 bg-gray-50 p-3 rounded-xl border">
                        <input type="checkbox" name="include_annotations" value="1" id="acceptAnnot" class="rounded border-gray-300 text-indigo-600 w-4 h-4 shadow-sm" checked>
                        <label for="acceptAnnot" class="text-xs font-semibold text-gray-700 cursor-pointer">
                            Include reviewer annotations.
                        </label>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-900 mb-2">Select Files for Production *</label>
                        <div class="space-y-2 border border-gray-200 p-3 rounded-xl bg-gray-50 max-h-60 overflow-y-auto">
                            @php
                                $groupedFiles = $manuscript->files->sortByDesc('version')->groupBy('file_type');
                            @endphp

                            @foreach($groupedFiles as $type => $files)
                                <div class="mb-3 last:mb-0">
                                    <span class="text-[10px] font-extrabold text-gray-400 uppercase tracking-widest px-1">{{ str_replace('_', ' ', $type) }}</span>
                                    <div class="space-y-1 mt-1">
                                        @foreach($files as $file)
                                            <label class="flex items-center space-x-3 bg-white p-2.5 rounded-lg border {{ $loop->first ? 'border-emerald-200 shadow-sm' : 'border-gray-200 opacity-60' }} cursor-pointer hover:bg-gray-100 transition">
                                                <input type="checkbox" name="selected_file_ids[]" value="{{ $file->id }}" class="rounded border-gray-300 text-emerald-600 shadow-sm focus:ring-emerald-500 w-4 h-4">
                                                <div class="flex-1">
                                                    <span class="text-xs font-semibold {{ $loop->first ? 'text-gray-900' : 'text-gray-600' }}">{{ $file->original_name ?: basename($file->file_path) }}</span>
                                                    <span class="ml-2 px-1.5 py-0.5 text-[10px] rounded {{ $loop->first ? 'bg-emerald-100 text-emerald-800 font-bold' : 'bg-gray-200 text-gray-600' }}">v{{ $file->version }}</span>
                                                </div>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex justify-end space-x-2 pt-2 border-t sticky bottom-0 bg-white pb-1">
                        <button type="button" @click="openAcceptModal = false" class="px-4 py-2 bg-gray-200 rounded-xl text-xs font-bold hover:bg-gray-300">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-md">Send Decision Letter</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ================= REVISION MODAL (FIXED TOP SPACING) ================= -->
        <div x-show="openRevisionModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-start justify-center pt-20 pb-10 px-4">
            <div @click.away="openRevisionModal = false" x-data="eicRevisionUpload()" class="bg-white rounded-2xl max-w-4xl w-full p-6 shadow-2xl space-y-4 max-h-[85vh] overflow-y-auto relative">
                
                <div class="flex justify-between items-center border-b pb-3 sticky top-0 bg-white z-10 pt-1">
                    <h3 class="text-xl font-bold text-gray-900" x-text="revisionType === 'minor_revision' ? 'Request Minor Revision' : 'Request Major Revision'"></h3>
                    <button @click="openRevisionModal = false" class="text-gray-400 hover:text-gray-600 font-bold text-lg">✕</button>
                </div>

                <form id="revision-form" action="{{ route('eic.manuscripts.final-decision', $manuscript) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <input type="hidden" name="decision" x-model="revisionType">

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Decision Letter *</label>
                        <textarea name="remarks" rows="12" required class="w-full border-gray-300 rounded-xl shadow-sm text-sm font-mono leading-relaxed focus:ring-indigo-500 focus:border-indigo-500"></textarea>
                    </div>

                    <!-- Checkbox para isama ang annotations -->
                    <div class="flex items-center space-x-2 bg-gray-50 p-3 rounded-xl border">
                        <input type="checkbox" name="include_annotations" value="1" id="revAnnot" class="rounded border-gray-300 text-indigo-600 w-4 h-4 shadow-sm" checked>
                        <label for="revAnnot" class="text-xs font-semibold text-gray-700 cursor-pointer">
                            Include reviewer annotations.
                        </label>
                    </div>

                    <!-- File Selection Row -->
                    <div class="p-4 bg-gray-50 rounded-xl border border-gray-200 flex items-end gap-4">
                        <div class="flex-1">
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Attach Files (Optional)</label>
                            <div class="flex space-x-2">
                                <input type="file" x-ref="fileInput" class="w-full text-sm text-gray-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-gray-200 file:text-gray-700 hover:file:bg-gray-300 cursor-pointer">
                                <button type="button" @click="addFile()" class="px-4 py-2 bg-gray-800 text-white rounded-xl text-xs font-bold hover:bg-gray-700 transition">
                                    Add
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Table List -->
                    <div class="overflow-x-auto border border-gray-200 rounded-xl">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                                <tr>
                                    <th class="px-4 py-3 text-left">#</th>
                                    <th class="px-4 py-3 text-left">File Name</th>
                                    <th class="px-4 py-3 text-left">File Format</th>
                                    <th class="px-4 py-3 text-center">Action(s)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                <template x-for="(item, index) in filesList" :key="index">
                                    <tr>
                                        <td class="px-4 py-3 text-gray-500" x-text="index + 1"></td>
                                        <td class="px-4 py-3 font-medium text-gray-900" x-text="item.file.name"></td>
                                        <td class="px-4 py-3 text-gray-500 uppercase text-xs" x-text="item.extension"></td>
                                        <td class="px-4 py-3 text-center">
                                            <button type="button" @click="removeFile(index)" class="text-red-500 hover:text-red-700" title="Delete">
                                                <svg class="w-5 h-5 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                                <template x-if="filesList.length === 0">
                                    <tr>
                                        <td colspan="4" class="px-4 py-6 text-center text-gray-400 text-xs">
                                            No files added to the queue yet.
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-900 mb-1">Revision Deadline *</label>
                        <input type="date" name="deadline" value="{{ optional($latestRevisionFeedback)->deadline ? \Carbon\Carbon::parse($latestRevisionFeedback->deadline)->format('Y-m-d') : '' }}" required class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    </div>

                    <!-- Hidden inputs for form submission -->
                    <div style="display:none;" x-ref="realInputs"></div>

                    <div class="flex justify-end space-x-3 pt-4 border-t sticky bottom-0 bg-white pb-1">
                        <button type="button" @click="openRevisionModal = false" class="px-5 py-2.5 bg-white border border-gray-300 rounded-xl text-gray-700 text-sm font-bold hover:bg-gray-50">
                            CANCEL
                        </button>
                        <button type="submit" class="px-6 py-2.5 bg-indigo-500 hover:bg-indigo-600 text-white rounded-xl text-sm font-bold shadow-md">
                            Send Decision Letter
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ================= REJECT MODAL ================= -->
        <div x-show="openRejectModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-start justify-center pt-20 pb-10 px-4">
            <div @click.away="openRejectModal = false" class="bg-white rounded-2xl max-w-xl w-full p-6 shadow-2xl space-y-4 max-h-[85vh] overflow-y-auto relative">
                <div class="flex justify-between items-center border-b pb-3 sticky top-0 bg-white z-10 pt-1">
                    <h3 class="text-lg font-bold text-red-600">Reject Manuscript</h3>
                    <button @click="openRejectModal = false" class="text-gray-400 hover:text-gray-600 font-bold text-lg">✕</button>
                </div>

                <form action="{{ route('eic.manuscripts.final-decision', $manuscript) }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="decision" value="reject">

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Reason for Rejection *</label>
                        <textarea name="remarks" rows="6" required placeholder="State reason..." class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-red-500 focus:border-red-500"></textarea>
                    </div>

                    <div class="flex justify-end space-x-2 pt-2 border-t sticky bottom-0 bg-white pb-1">
                        <button type="button" @click="openRejectModal = false" class="px-4 py-2 bg-gray-200 rounded-xl text-xs font-bold">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-red-600 text-white rounded-xl text-xs font-bold shadow-md">Confirm Rejection</button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <!-- SCRIPT PARA SA DYNAMIC FILE UPLOAD QUEUE NG EIC -->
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