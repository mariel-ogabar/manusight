<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Review Author Revisions') }} - {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    @php
        $reviewFiles = $manuscript->files->where('is_selected', true);
        
        $initialApproval = DB::table('editorial_feedbacks')
            ->where('manuscript_id', $manuscript->id)
            ->where('role_type', 'eic')
            ->where('recommendation', 'approve')
            ->orderBy('created_at', 'desc')
            ->first();

        // 🟢 I-filter ang revision files base64_decode sa round_assigned para hiwalay kada tab
        $revisionFiles = $manuscript->files
            ->where('version', '>', 1)
            ->where('round_assigned', $round)
            ->where('is_selected', false);
        
        
        // 🟢 I-filter ang Editor Recommendations base sa tinitingnan na round ($round)
        $editorRecommendations = $manuscript->feedbacks
            ->where('role_type', 'editor')
            ->where('round', $round)
            ->where('stage', 'revision_recommendation')
            ->sortByDesc('created_at');

        $latestEditorFeedback = $editorRecommendations->first();

        // 🟢 I-filter ang EIC Feedbacks base sa tinitingnan na round ($round)
        $eicFeedbacks = $manuscript->feedbacks
            ->where('role_type', 'eic')
            ->where('round', $round)
            ->where('stage', 'final_editorial_decision')
            ->sortByDesc('created_at');

        $latestEicFeedback = $eicFeedbacks->first();

        // 🟢 Lock logic base sa current round
        $isAcceptedForProduction = in_array($manuscript->stage, ['production']);
        
        $isRevisionSubmitted = false;
        
        if ($isAcceptedForProduction) {
            $isRevisionSubmitted = true;
        } elseif ($latestEditorFeedback) {
            if ($latestEicFeedback && in_array($latestEicFeedback->recommendation, ['minor_revision', 'major_revision'])) {
                if (\Carbon\Carbon::parse($latestEicFeedback->created_at) > \Carbon\Carbon::parse($latestEditorFeedback->created_at)) {
                    $isRevisionSubmitted = false; 
                } else {
                    $isRevisionSubmitted = true; 
                }
            } else {
                $isRevisionSubmitted = true;
            }
        }
    @endphp

    <div class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto w-full font-sans text-xs space-y-6" x-data="{ openRoundModal: false }">
        
        <div class="space-y-2 text-left">
            <a href="{{ route('editor.dashboard') }}" class="inline-flex items-center text-xs font-semibold text-gray-500 hover:text-[#11244E] transition-colors">
                ← Back to Dashboard
            </a>
        </div>

        <div class="space-y-6">

            <!-- ================= EDITOR TRACKER ================= -->
            <x-editor-tracker :manuscript="$manuscript" :viewingStage="$stage ?? 'revision'" />
            <!-- ================= END TRACKER ================= -->

            <x-round-tabs :manuscript="$manuscript" :stage="$stage" :round="$round" />

            @if(session('success'))
                <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-2xl flex items-center space-x-3 text-emerald-800 text-xs font-semibold shadow-xs">
                    <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <!-- TWO-COLUMN LAYOUT -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- LEFT COLUMN (2/3 width) -->
                <div class="lg:col-span-2 space-y-6">

                    @if ($errors->any())
                        <div class="p-4 bg-red-50 border border-red-200 rounded-2xl text-red-700 text-xs font-medium space-y-1">
                            <p class="font-bold">Please fix the following errors:</p>
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                            
                    <!-- 1. FILES FOR REVIEW -->
                    <div class="bg-white p-6 shadow sm:rounded-2xl border border-gray-200 space-y-4 border-l-4 border-l-[#11244E]">
                        <div class="border-b pb-3 flex justify-between items-center">
                            <div>
                                <h3 class="text-lg font-bold text-gray-900">Files for Review</h3>
                                <p class="text-xs text-gray-500">The specific files evaluated during this peer review round.</p>
                            </div>
                            <!-- 🟢 TEXT COMPARISON BUTTON -->
                            <div>
                                <a href="{{ route('editor.manuscripts.compare', $manuscript->id) }}" class="inline-flex items-center px-3.5 py-2 bg-[#11244E] hover:bg-[#1E386B] text-white rounded-xl text-xs font-bold shadow transition space-x-1.5 cursor-pointer">
                                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                    <span>See Text Changes</span>
                                </a>
                            </div>
                        </div>

                        <div class="space-y-3 pt-2">
                            @forelse($reviewFiles->where('round_assigned', $round) as $file)
                                <div class="p-4 border border-gray-200/80 rounded-2xl flex items-center justify-between bg-white hover:bg-gray-50/50 transition">
                                    <div class="flex items-center space-x-3">
                                        <div class="text-gray-400 flex-shrink-0">
                                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                                    d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center space-x-2">
                                                <span class="font-bold text-gray-900 text-xs break-all">
                                                    {{ $file->original_name ?: basename($file->file_path) }}
                                                </span>
                                                <span class="px-2.5 py-0.5 text-[10px] font-bold bg-gray-100 text-gray-600 rounded-full uppercase">
                                                    {{ str_replace('_', ' ', $file->file_type) }}
                                                </span>
                                            </div>
                                            <p class="text-[11px] text-gray-400 font-medium mt-0.5 flex items-center space-x-2">
                                                <span>📅 Uploaded: {{ $file->created_at->format('n/j/Y') }}</span>
                                                <span>&bull;</span>
                                                <span>v{{ $file->version ?? 1 }}</span>
                                            </p>
                                        </div>
                                    </div>
                                    <!-- 🟢 PREVIEW & DOWNLOAD BUTTONS -->
                                    <div class="flex items-center space-x-3 flex-shrink-0">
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
                                <div class="p-6 text-center text-xs text-gray-400 font-medium bg-gray-50/50 rounded-2xl border border-dashed border-gray-200">
                                    No files found for review.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- 2. EIC'S DECISION HISTORY -->
                    <div class="bg-white p-6 shadow sm:rounded-2xl border border-gray-200 space-y-4 border-l-4 border-l-[#11244E]">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">EIC's Decision History</h3>
                            <p class="text-xs text-gray-500">Latest decisions and notes issued by the Editor-in-Chief.</p>
                        </div>

                        <div class="space-y-4 pt-2">
                            @forelse($eicFeedbacks as $eicFeedback)
                                @php
                                    $eicRecStatus = strtolower($eicFeedback->recommendation ?? '');
                                    $eicBadgeColor = match($eicRecStatus) {
                                        'accept', 'approve' => 'bg-emerald-100 text-emerald-800',
                                        'minor_revision' => 'bg-purple-100 text-purple-800',
                                        'major_revision' => 'bg-orange-100 text-orange-800',
                                        'decline' => 'bg-red-100 text-red-800',
                                        default => 'bg-gray-100 text-gray-600'
                                    };
                                @endphp
                                <div class="p-4 border border-gray-200/80 rounded-2xl bg-white space-y-3 shadow-xs">
                                    <div class="flex justify-between items-center border-b border-gray-100 pb-2">
                                        <span class="px-2.5 py-1 text-[10px] font-semibold uppercase rounded-full {{ $eicBadgeColor }}">
                                            {{ str_replace('_', ' ', $eicFeedback->recommendation) }}
                                        </span>
                                        <span class="text-xs font-semibold text-gray-400">
                                            {{ \Carbon\Carbon::parse($eicFeedback->created_at)->format('M d, Y - h:i A') }}
                                        </span>
                                    </div>
                                    @if(!empty(trim($eicFeedback->remarks)))
                                        <div>
                                            <span class="text-[10px] font-bold text-gray-400 uppercase block mb-1">Notes / Decision Letter:</span>
                                            <p class="text-xs text-gray-700 bg-gray-50/50 p-3 rounded-xl border border-gray-200/80 whitespace-pre-line font-medium">{{ $eicFeedback->remarks }}</p>
                                        </div>
                                    @endif

                                    @if($eicFeedback->file_path)
                                        @php
                                            $decodedData = json_decode($eicFeedback->file_path, true);
                                            $fileItems = is_array($decodedData) ? $decodedData : [$eicFeedback->file_path];
                                            $isIdList = !empty($fileItems) && ctype_digit((string)$fileItems[0]);
                                        @endphp

                                        @if(!$isIdList)
                                            <div class="mt-3 pt-3 border-t border-gray-100 space-y-2">
                                                <span class="text-[10px] font-bold text-gray-500 uppercase block">Attached File/s:</span>
                                                <div class="space-y-2">
                                                    @foreach($fileItems as $index => $path)
                                                        @php
                                                            $fileDisplayName = basename($path);
                                                            if (strpos($fileDisplayName, '_') !== false) {
                                                                $fileDisplayName = substr($fileDisplayName, strpos($fileDisplayName, '_') + 1);
                                                            }
                                                        @endphp
                                                        <div class="p-3 border border-gray-200/80 rounded-xl flex items-center justify-between bg-white shadow-xs">
                                                            <div class="flex items-center space-x-2.5 min-w-0">
                                                                <div class="text-gray-400 flex-shrink-0">
                                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                                                </div>
                                                                <span class="font-bold text-gray-900 text-xs break-all">{{ $fileDisplayName }}</span>
                                                            </div>

                                                            <div class="flex items-center space-x-3 flex-shrink-0">
                                                                <a href="{{ route('manuscripts.preview', [$manuscript->id, $eicFeedback->id]) }}?type=feedback&index={{ $index }}" class="text-gray-400 hover:text-indigo-600 transition" title="Preview File">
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
                                <div class="p-6 text-center text-xs text-gray-400 font-medium bg-gray-50/50 rounded-2xl border border-dashed border-gray-200">
                                    No EIC decisions recorded for this stage yet.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- 3. SUBMITTED AUTHOR REVISIONS -->
                    <div class="bg-white p-6 shadow sm:rounded-2xl border border-gray-200 space-y-4 border-l-4 border-l-[#11244E]">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Submitted Author Revisions</h3>
                            <p class="text-xs text-gray-500">Carefully review the revised documents submitted by the author before making a decision.</p>
                        </div>
                        
                        @if($revisionFiles->count() > 0)
                            @php
                                $authorFeedbacks = $manuscript->feedbacks
                                    ->where('role_type', 'author')
                                    ->sortByDesc('created_at');

                                $groupedRevisionFiles = $revisionFiles->groupBy(function($file) {
                                    return $file->created_at->format('Y-m-d H:i');
                                });
                            @endphp

                            <div class="space-y-6 pt-2">
                                @foreach($groupedRevisionFiles as $uploadBatchTime => $filesInBatch)
                                    <div class="p-4 border border-gray-200/80 rounded-2xl bg-gray-50/50 space-y-3" x-data="{ showAuthorMsg: false }">
                                        <div class="space-y-3">
                                            @foreach($filesInBatch as $revFile)
                                                <div class="p-3 border border-gray-200/80 rounded-xl flex justify-between items-center bg-white shadow-xs">
                                                    <div class="flex items-center space-x-3 min-w-0">
                                                        <div class="text-gray-400 flex-shrink-0">
                                                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                                                    d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                                        </div>
                                                        <div class="min-w-0">
                                                            <div class="flex items-center space-x-2">
                                                                <span class="font-bold text-gray-900 text-xs break-all">
                                                                    {{ $revFile->original_name ?: basename($revFile->file_path) }}
                                                                </span>
                                                                <span class="px-2.5 py-0.5 text-[10px] font-bold bg-gray-100 text-gray-600 rounded-full uppercase">
                                                                    {{ str_replace('_', ' ', $revFile->file_type) }} v{{ $revFile->version }}
                                                                </span>
                                                            </div>
                                                            <p class="text-[11px] text-gray-400 font-medium mt-0.5">📅 Uploaded: {{ $revFile->created_at->format('M j, Y - g:i A') }}</p>
                                                        </div>
                                                    </div>

                                                    <div class="flex items-center space-x-3 flex-shrink-0">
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
                                            <div class="mt-3 pt-3 border-t border-gray-200/80">
                                                <button @click="showAuthorMsg = !showAuthorMsg" type="button" class="w-full flex items-center justify-between text-xs font-bold text-[#11244E] hover:text-[#1E386B] focus:outline-none bg-white p-3 rounded-xl border border-gray-200/80 transition cursor-pointer">
                                                    <span class="flex items-center space-x-1.5">
                                                        <span>💬 See Author Message</span>
                                                    </span>
                                                    <svg class="w-4 h-4 transform transition-transform duration-200" :class="{ 'rotate-180': showAuthorMsg }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                                    </svg>
                                                </button>

                                                <div x-show="showAuthorMsg" x-transition class="mt-2 p-3 bg-white border border-gray-200/80 rounded-xl text-xs text-gray-700 whitespace-pre-line leading-relaxed shadow-xs font-medium">
                                                    {{ $batchFeedback->remarks }}
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="p-6 text-center text-xs text-gray-400 font-medium bg-gray-50/50 rounded-2xl border border-dashed border-gray-200">
                                The author has not yet uploaded any revision files.
                            </div>
                        @endif
                    </div>
                </div>

                <!-- RIGHT COLUMN (1/3 width) -->
                <div class="lg:col-span-1 space-y-6">
                    
                    @if(!$isRevisionSubmitted && $revisionFiles->count() > 0 && $round == $manuscript->current_round)
                        <div class="bg-white p-6 shadow sm:rounded-2xl border border-gray-200 space-y-4 border-l-4 border-l-[#11244E]">
                            <div>
                                <h3 class="text-base font-bold text-gray-900">Require Another Review?</h3>
                                <p class="text-xs text-gray-500 mt-1 leading-relaxed">If these revisions need further scrutiny from peer reviewers, initiate a new evaluation round.</p>
                            </div>
                            <button @click="openRoundModal = true" class="w-full py-2.5 px-6 bg-[#11244E] hover:bg-[#1E386B] text-white rounded-xl text-xs font-bold shadow transition flex justify-center items-center gap-1.5 cursor-pointer">
                                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                <span>Create New Review Round</span>
                            </button>
                        </div>
                    @endif

                    <!-- DECISION RECOMMENDATION BOX -->
                    <div class="bg-white p-6 shadow sm:rounded-2xl border border-gray-200 space-y-4 sticky top-6 border-l-4 border-l-[#11244E]">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Decision Recommendation</h3>
                            <p class="text-xs text-gray-500">Submit your recommendation to the EIC based on these revisions. Draft Decision Letter.</p>
                        </div>

                        @if($isAcceptedForProduction)
                            <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-2xl flex items-center space-x-3 text-emerald-800 text-xs font-semibold shadow-xs">
                                <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>This manuscript has already been accepted for production for this round. Submissions are now closed.</span>
                            </div>
                        @endif
                        
                        <form action="{{ route('editor.manuscripts.recommendation', $manuscript) }}" method="POST" class="space-y-4">
                            @csrf

                            <input type="hidden" name="feedback_stage" value="revision_recommendation">
                            <input type="hidden" name="round" value="{{ $manuscript->current_round }}">
                            
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Decision *</label>
                                <select name="editor_recommendation" 
                                    class="w-full rounded-xl border-gray-200 shadow-xs focus:border-[#11244E] focus:ring-[#11244E] text-xs outline-none bg-white py-2.5 {{ ($isRevisionSubmitted || $round != $manuscript->current_round) ? 'bg-gray-100 text-gray-500 cursor-not-allowed' : '' }}" 
                                    {{ ($isRevisionSubmitted || $round != $manuscript->current_round) ? 'disabled' : 'required' }}>
                                    <option value="">Select Recommendation</option>
                                    <option value="accept">Accept</option>
                                    <option value="minor_revision">Minor Revision</option>
                                    <option value="major_revision">Major Revision</option>
                                    <option value="decline">Decline</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Summary / Notes for EIC *</label>
                                <textarea name="editor_comments" rows="5" 
                                    class="w-full rounded-xl border-gray-200 shadow-xs focus:border-[#11244E] focus:ring-[#11244E] text-xs outline-none p-3 bg-white leading-relaxed resize-none {{ ($isRevisionSubmitted || $round != $manuscript->current_round) ? 'bg-gray-100 text-gray-500 cursor-not-allowed' : '' }}" 
                                    placeholder="Provide your justification here..." 
                                    {{ ($isRevisionSubmitted || $round != $manuscript->current_round) ? 'disabled' : 'required' }}>{{ optional($latestEditorFeedback)->remarks }}</textarea>
                            </div>

                            <div class="pt-2">
                                @if($isAcceptedForProduction)
                                    <button type="button" disabled class="w-full py-2.5 px-6 bg-gray-200 text-gray-400 rounded-xl text-xs font-bold shadow-none cursor-not-allowed">
                                        Submit Recommendation
                                    </button>
                                @elseif(!$isRevisionSubmitted && $round == $manuscript->current_round)
                                    <button type="submit" class="w-full py-2.5 px-6 bg-[#11244E] hover:bg-[#1E386B] text-white rounded-xl text-xs font-bold shadow transition flex items-center justify-center gap-1.5 cursor-pointer">
                                        Submit Recommendation
                                    </button>
                                @else
                                    <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-2xl text-center space-y-1">
                                        <span class="inline-block px-2.5 py-1 text-[10px] font-bold rounded-full bg-emerald-100 text-emerald-800 uppercase">
                                            Submitted Successfully
                                        </span>
                                        <p class="text-xs text-emerald-700 font-medium">Recommendation successfully submitted.</p>
                                    </div>
                                @endif
                            </div>
                        </form>

                        @if($editorRecommendations->count() > 0)
                            <div class="pt-4 border-t border-gray-100 mt-4 space-y-3">
                                <h4 class="text-xs font-bold text-gray-700 uppercase">Your Recommendation History (Round {{ $manuscript->current_round }})</h4>
                                @foreach($editorRecommendations as $history)
                                    <div class="p-3 bg-gray-50/50 rounded-xl border border-gray-200/80 text-xs space-y-1">
                                        <div class="flex justify-between font-bold">
                                            <span class="uppercase text-[#11244E]">{{ str_replace('_', ' ', $history->recommendation) }}</span>
                                            <span class="text-gray-400 font-normal">{{ \Carbon\Carbon::parse($history->created_at)->format('M d, Y - h:i A') }}</span>
                                        </div>
                                        <p class="text-gray-600 whitespace-pre-line font-medium">{{ $history->remarks }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                </div>
            </div>
        </div>

        <!-- ================= MODAL: SELECT FILES FOR NEXT ROUND ================= -->
        <div x-show="openRoundModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4 backdrop-blur-sm">
            <div @click.away="openRoundModal = false" class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl space-y-6 relative">
                
                <div class="flex justify-between items-center border-b border-gray-100 pb-3">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">Initiate New Review Round</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Select the revised files that should be forwarded to the reviewers.</p>
                    </div>
                    <button @click="openRoundModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form action="{{ route('editor.manuscripts.post-revision', $manuscript) }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="action_type" value="second_round_review">

                    @if ($errors->has('selected_files'))
                        <div class="p-3 bg-red-50 border border-red-200 rounded-xl text-red-700 text-xs font-medium">
                            {{ $errors->first('selected_files') }}
                        </div>
                    @endif

                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-gray-700">Select files below to send them for the next round of review *</label>
                        <div class="border border-gray-200/80 rounded-2xl p-4 space-y-4 bg-gray-50/50 max-h-72 overflow-y-auto">
                            @php 
                                $groupedFiles = $revisionFiles->groupBy('file_type');
                            @endphp

                            @forelse($groupedFiles as $type => $fileGroup)
                                @php
                                    $sortedFiles = $fileGroup->sortByDesc('version');
                                    $latestFile = $sortedFiles->first();
                                    $olderFiles = $sortedFiles->skip(1);
                                @endphp

                                <div class="space-y-2">
                                    <div class="flex items-center justify-between p-3 bg-white rounded-xl border border-gray-200/80 shadow-xs">
                                        <label class="flex items-center space-x-3 cursor-pointer flex-1 min-w-0">
                                            <input type="checkbox" name="selected_files[]" value="{{ $latestFile->id }}" class="rounded border-gray-300 text-[#11244E] shadow-sm focus:ring-[#11244E]">
                                            <span class="text-xs font-bold text-gray-900 break-all">
                                                {{ ucfirst(str_replace('_', ' ', $type)) }} - {{ $latestFile->original_name ?: basename($latestFile->file_path) }} 
                                                <span class="text-[10px] font-semibold text-[#11244E]">(v{{ $latestFile->version }})</span>
                                            </span>
                                        </label>
                                        <a href="{{ Storage::url($latestFile->file_path) }}" class="text-gray-400 hover:text-gray-600 ml-2 flex-shrink-0 transition" title="Download">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                    </div>

                                    @foreach($olderFiles as $oldFile)
                                        <div class="ml-6 pl-4 border-l-2 border-gray-200 flex items-center justify-between py-1">
                                            <label class="flex items-center space-x-2 cursor-pointer flex-1 min-w-0">
                                                <input type="checkbox" name="selected_files[]" value="{{ $oldFile->id }}" class="rounded border-gray-300 text-[#11244E] shadow-sm focus:ring-[#11244E]">
                                                <span class="text-xs font-medium text-gray-700 break-all">
                                                    {{ $oldFile->original_name ?: basename($oldFile->file_path) }} <span class="text-gray-400">(v{{ $oldFile->version }})</span>
                                                </span>
                                            </label>
                                            <a href="{{ Storage::url($oldFile->file_path) }}" class="text-gray-400 hover:text-gray-600 ml-2 flex-shrink-0 transition" title="Download">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            </a>
                                        </div>
                                    @endforeach
                                </div>
                            @empty
                                <p class="text-center text-xs text-gray-500 py-4">No revisions available to select.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="flex justify-end space-x-2 pt-2">
                        <button type="button" @click="openRoundModal = false" class="px-5 py-2.5 border border-gray-300 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 transition cursor-pointer">Cancel</button>
                        <button type="submit" class="px-6 py-2.5 bg-[#11244E] hover:bg-[#1E386B] text-white rounded-xl text-xs font-bold shadow transition cursor-pointer">
                            Confirm & Start Next Round
                        </button>
                    </div>
                </form>

            </div>
        </div>
        <!-- ================= END MODAL ================= -->

    </div>
</x-app-layout>