<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between font-sans text-xs">
            <div>
                <!-- Main Header Title -->
                <h2 class="text-xl font-bold text-[#11244E] leading-tight">
                    {{ __('Manuscript Tracking: ') }} {{ $manuscript->reference_no }}
                </h2>
            </div>
        </div>
    </x-slot>

    @php
        // Retrieve the current stage of the manuscript from the database
        $currentDbStage = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'initial_assessment') : ($manuscript->stage ?? 'initial_assessment');
        // Check if the EIC has already provided an initial approve or reject recommendation
        $hasInitialFeedback = $manuscript->feedbacks->where('role_type', 'eic')->whereIn('recommendation', ['approve', 'reject'])->isNotEmpty();
        // Determine if the initial assessment phase is fully completed
        $isInitialCompleted = $hasInitialFeedback || ($currentDbStage !== 'initial_assessment' && $currentDbStage !== 'submission');
    @endphp

    <div class="max-w-7xl mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 space-y-6 font-sans text-xs" x-data="{ 
        openRevisionModal: {{ $errors->has('eic_feedback_file') || $errors->has('remarks') && old('decision') === 'revision' ? 'true' : 'false' }}, 
        openAcceptModal: {{ $errors->has('selected_files') ? 'true' : 'false' }}, 
        openDeclineModal: {{ $errors->has('remarks') && old('decision') === 'reject' ? 'true' : 'false' }} }">
        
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

            <!-- Main Grid Layout (Left: Files & Discussions, Right: Action Buttons) -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- LEFT COLUMN: Files & History (Span 2) -->
                <div class="lg:col-span-2 space-y-6">
                    
                    <!-- 1. SUBMISSION FILES (Version 1) -->
                    <div class="bg-white p-6 shadow-xs rounded-2xl border border-gray-200 border-l-4 border-l-[#11244E] space-y-4">
                        <div class="border-b border-gray-100 pb-3">
                            <!-- Main Section Title -->
                            <h3 class="text-lg font-bold text-gray-900">Submission Files</h3>
                            <p class="text-xs font-normal text-gray-700 mt-0.5">Original manuscript and files submitted by the author (Version 1).</p>
                        </div>

                        <div class="space-y-3">
                            @forelse($manuscript->files->filter(function($file) use ($manuscript) {
                                return $file->version == 1 && $file->created_at->eq($manuscript->created_at);
                            }) as $file)
                                <div class="p-4 border border-gray-200 rounded-xl flex items-center justify-between bg-gray-50/50">
                                    <div class="flex items-center space-x-3">
                                        <!-- Removed background container from icon -->
                                        <div class="text-[#11244E] p-1">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        </div>
                                        <div>
                                            <div class="flex items-center space-x-2">
                                                <a href="{{ route('manuscripts.preview', [$manuscript->id, $file->id]) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-900 hover:underline">
                                                    {{ $file->original_name ?: basename($file->file_path) }}
                                                </a>
                                                <!-- Micro-copy & Badge -->
                                                <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-gray-200 text-gray-700 rounded-md">{{ str_replace('_', ' ', $file->file_type) }}</span>
                                            </div>
                                            <!-- Body Copy -->
                                            <p class="text-xs font-normal text-gray-700 mt-0.5">
                                                👤 {{ $manuscript->user->first_name ?? 'Author' }} {{ $manuscript->user->last_name ?? '' }} 
                                                &nbsp;|&nbsp; 📅 {{ $file->created_at->format('n/j/Y') }} 
                                                &nbsp;|&nbsp; v{{ $file->version }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-3">
                                        <a href="{{ route('manuscripts.preview', [$manuscript->id, $file->id]) }}" class="text-gray-400 hover:text-[#11244E] cursor-pointer transition" title="Preview & Annotate">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </a>
                                        <a href="{{ Storage::url($file->file_path) }}" class="text-gray-400 hover:text-gray-600 transition" title="Download File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-center text-xs font-normal text-gray-700 bg-gray-50 rounded-xl border border-dashed border-gray-200">
                                    No submission files found.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- 2. EDITOR FEEDBACK & DISCUSSION -->
                    <div class="bg-white p-6 shadow-xs rounded-2xl border border-gray-200 border-l-4 border-l-[#11244E] space-y-4">
                        <div class="border-b border-gray-100 pb-3">
                            <!-- Main Section Title -->
                            <h3 class="text-lg font-bold text-gray-900">Editor Feedback & Discussion</h3>
                            <p class="text-xs font-normal text-gray-700 mt-0.5">Notes, requested changes, and feedback files from editors.</p>
                        </div>

                        <div class="space-y-4">
                            @php
                                $validFeedbacks = $manuscript->feedbacks->filter(function($f) {
                                    $fStage = empty($f->stage) ? 'initial_assessment' : $f->stage;
                                    return $fStage === 'initial_assessment' && (!empty(trim($f->remarks)) || !empty($f->file_path));
                                })->sortBy('created_at');
                            @endphp

                            @forelse($validFeedbacks as $feedback)
                                <div class="p-4 border border-gray-200 rounded-xl bg-gray-50/50 space-y-3">
                                    <div class="flex justify-between items-center text-xs font-medium text-gray-700 border-b border-gray-100 pb-2">
                                        <!-- Micro-copy & Badge -->
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-gray-900">
                                            👤 {{ $feedback->user->name ?? ($feedback->user->first_name . ' ' . $feedback->user->last_name) ?? 'Editorial Team' }} 
                                            <span class="text-indigo-600 font-semibold">({{ strtoupper($feedback->role_type) }})</span>
                                        </span>
                                        <span>📅 {{ $feedback->created_at->format('n/j/Y g:i A') }}</span>
                                    </div>

                                    @if(!empty(trim($feedback->remarks)))
                                        <!-- Body Copy -->
                                        <p class="text-xs font-normal text-gray-700 whitespace-pre-line leading-relaxed">{{ $feedback->remarks }}</p>
                                    @endif

                                    @if($feedback->deadline)
                                        <p class="text-xs font-medium text-red-600 flex items-center space-x-1">
                                            <span>⏰ Submission Deadline:</span>
                                            <span>{{ \Carbon\Carbon::parse($feedback->deadline)->format('F d, Y') }}</span>
                                        </p>
                                    @endif

                                    @if($feedback->file_path)
                                        @php
                                            $decodedFiles = json_decode($feedback->file_path, true);
                                            $feedbackFiles = is_array($decodedFiles) ? $decodedFiles : [$feedback->file_path];
                                            
                                            $previewUrl = $feedback->pdf_preview_path 
                                                ? Storage::url($feedback->pdf_preview_path) 
                                                : Storage::url($feedback->file_path);
                                        @endphp
                                        <div class="mt-3 pt-3 border-t border-gray-200 space-y-2">
                                            <!-- Micro-copy & Badge -->
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-gray-700 block">Attached File/s:</span>
                                            <div class="space-y-2">
                                                @foreach($feedbackFiles as $path)
                                                    <div class="p-3 border border-gray-200 rounded-xl flex items-center justify-between bg-white shadow-2xs">
                                                        <div class="flex items-center space-x-2.5">
                                                            <!-- Removed background container from icon -->
                                                            <div class="text-indigo-600 p-1">
                                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                                            </div>
                                                            <!-- Table Copy -->
                                                            <span class="text-xs font-medium text-gray-700">{{ basename($path) }}</span>
                                                        </div>

                                                        <div class="flex items-center space-x-3">
                                                            <a href="{{ route('manuscripts.preview', [$manuscript->id, $feedback->id]) }}?type=feedback" class="text-gray-400 hover:text-indigo-600 transition" title="Preview File">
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
                                </div>
                            @empty
                                <div class="p-8 border-2 border-dashed border-gray-200 rounded-xl text-center">
                                    <svg class="w-8 h-8 mx-auto text-gray-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                                    <p class="text-xs font-normal text-gray-700">No editor remarks or discussion notes yet.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- 3. REVISION FILES (Version > 1) -->
                    <div class="bg-white p-6 shadow-xs rounded-2xl border border-gray-200 border-l-4 border-l-[#11244E] space-y-4">
                        <div class="border-b border-gray-100 pb-3">
                            <!-- Main Section Title -->
                            <h3 class="text-lg font-bold text-gray-900">Revision Files</h3>
                            <p class="text-xs font-normal text-gray-700 mt-0.5">Revised manuscripts and updated files submitted by the author.</p>
                        </div>

                        @php 
                            $initialApproval = DB::table('editorial_feedbacks')
                                ->where('manuscript_id', $manuscript->id)
                                ->where('role_type', 'eic')
                                ->where('recommendation', 'approve')
                                ->orderBy('created_at', 'desc')
                                ->first();

                            $revisionFiles = \App\Models\ManuscriptFile::where('manuscript_id', $manuscript->id)
                                ->where(function($query) use ($manuscript) {
                                    $query->where('version', '>', 1)
                                        ->orWhere('created_at', '>', $manuscript->created_at);
                                }) ->get();
                            
                            if ($initialApproval) {
                                $revisionFiles = $revisionFiles->where('created_at', '<=', $initialApproval->created_at);
                            }  
                            
                            $revisionFiles = $revisionFiles->sortByDesc('created_at');

                            $authorFeedbacks = $manuscript->feedbacks
                                ->where('role_type', 'author')
                                ->sortByDesc('created_at');

                            $groupedRevisionFiles = $revisionFiles->groupBy(function($file) {
                                return $file->created_at->format('Y-m-d H:i');
                            });
                        @endphp

                        <div class="space-y-6">
                            @forelse($groupedRevisionFiles as $uploadBatchTime => $filesInBatch)
                                <div class="p-4 border border-gray-200 rounded-xl bg-gray-50/50 space-y-3" x-data="{ showEicMsg: false }">
                                    <div class="space-y-3">
                                        @foreach($filesInBatch as $revFile)
                                            <div class="p-3 border border-gray-200 rounded-xl flex items-center justify-between bg-white shadow-2xs">
                                                <div class="flex items-center space-x-3">
                                                    <!-- Removed background container from icon -->
                                                    <div class="text-[#11244E] p-1">
                                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                                    </div>
                                                    <div>
                                                        <div class="flex items-center space-x-2">
                                                            <a href="{{ route('manuscripts.preview', [$manuscript->id, $revFile->id]) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-900 hover:underline">
                                                                {{ $revFile->original_name ?: basename($revFile->file_path) }}
                                                            </a>
                                                            <!-- Micro-copy & Badge -->
                                                            <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-orange-100 text-orange-800 rounded-md">
                                                                {{ str_replace('_', ' ', $revFile->file_type) }} (v{{ $revFile->version }})
                                                            </span>
                                                        </div>
                                                        <p class="text-xs font-normal text-gray-700 mt-0.5">
                                                            📅 Uploaded: {{ $revFile->created_at->format('n/j/Y g:i A') }}
                                                        </p>
                                                    </div>
                                                </div>
                                                <div class="flex items-center space-x-3">
                                                    <a href="{{ route('manuscripts.preview', [$manuscript->id, $revFile->id]) }}" target="_blank" class="text-gray-400 hover:text-[#11244E] transition" title="Preview & Annotate">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                    </a>
                                                    <a href="{{ Storage::url($revFile->file_path) }}" target="_blank" class="text-gray-400 hover:text-gray-600 transition" title="Download File">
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

                                            <!-- Body Copy -->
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
                </div>

                <!-- RIGHT COLUMN: Decision & Actions Buttons -->
                <div class="space-y-4">
                    <div class="bg-white p-6 shadow-xs rounded-2xl border border-gray-200 space-y-4 sticky top-6">
                        <!-- Main Section Title with exact sizing and subtitle -->
                        <div class="border-b border-gray-100 pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Decision & Actions</h3>
                            <p class="text-xs font-normal text-gray-700 mt-0.5">Manage submission review outcomes and decisions.</p>
                        </div>
                        
                        <!-- 1. Accept Button (Solid Emerald Dark) -->
                        <button @if($isInitialCompleted) disabled @else @click="openAcceptModal = true" @endif type="button" class="w-full flex items-center justify-center space-x-2 py-2.5 px-4 {{ $isInitialCompleted ? 'bg-emerald-50 text-emerald-400 border border-emerald-300 opacity-60 cursor-not-allowed' : 'bg-emerald-700 hover:bg-emerald-800 text-white' }} rounded-xl font-bold text-xs shadow-xs transition">
                            <svg class="w-4 h-4 {{ $isInitialCompleted ? 'text-emerald-400' : 'text-white' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Accept Submission</span>
                        </button>

                        <!-- 2. Decline Button (Solid Red) -->
                        <button @if($isInitialCompleted) disabled @else @click="openDeclineModal = true" @endif type="button" class="w-full flex items-center justify-center space-x-2 py-2.5 px-4 {{ $isInitialCompleted ? 'bg-red-200 text-white opacity-60 cursor-not-allowed' : 'bg-red-600 hover:bg-red-700 text-white' }} rounded-xl font-bold text-xs shadow-xs transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Decline Submission</span>
                        </button>

                        <!-- 3. Request Revision Button (Solid Orange) -->
                        <button @if($isInitialCompleted) disabled @else @click="openRevisionModal = true" @endif type="button" class="w-full flex items-center justify-center space-x-2 py-2.5 px-4 {{ $isInitialCompleted ? 'bg-orange-300 text-white opacity-60 cursor-not-allowed' : 'bg-orange-600 hover:bg-orange-700 text-white' }} rounded-xl font-bold text-xs shadow-xs transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                            <span>Request Revision</span>
                        </button>

                        <!-- Assessment Completed Status Banner -->
                        @if($isInitialCompleted)
                            <div class="bg-emerald-50 border border-emerald-200 p-4 rounded-xl space-y-2 text-center mt-4">
                                <!-- Micro-copy & Badge -->
                                <span class="px-3 py-1 text-[10px] font-bold uppercase tracking-wider rounded-full bg-emerald-100 text-emerald-800">
                                    Assessment Completed
                                </span>
                                <!-- Body Copy -->
                                <p class="text-xs font-normal text-emerald-700 mt-2">Initial assessment has already been finalized and this submission has moved forward in the workflow.</p>
                            </div>
                        @endif
                    </div>
                </div>

            </div>
        </div>

       <!-- ================= MODAL POP-UP FOR REQUEST REVISION ================= -->
        <div x-show="openRevisionModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/50 backdrop-blur-sm flex items-center justify-center p-4">
            <div @click.away="openRevisionModal = false" x-data="eicRevisionUpload()" class="bg-white rounded-2xl max-w-5xl w-full my-8 shadow-2xl relative border border-gray-200 overflow-hidden max-h-[90vh] flex flex-col">
                
                <div class="flex justify-between items-center px-6 py-4 border-b border-gray-100 flex-shrink-0">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Request Changes</h3>
                        <p class="text-xs font-normal text-gray-700 mt-0.5">Select files below to send them for review.*</p>
                    </div>
                    <button @click="openRevisionModal = false" class="text-gray-400 hover:text-gray-600">✕</button>
                </div>

                <form action="{{ route('eic.manuscripts.assess', $manuscript) }}" method="POST" enctype="multipart/form-data" class="flex flex-col flex-1 overflow-hidden">
                    @csrf
                    <input type="hidden" name="decision" value="revision">

                    @if ($errors->has('eic_feedback_file') || ($errors->has('remarks') && old('decision') === 'revision'))
                        <div class="mx-6 mt-4 p-4 bg-red-50 border border-red-200 rounded-xl text-red-700 text-xs font-medium space-y-1">
                            <ul class="list-disc list-inside space-y-0.5">
                                @if($errors->has('eic_feedback_file'))
                                    <li>{{ $errors->first('eic_feedback_file') }}</li>
                                @endif
                                @if($errors->has('remarks') && old('decision') === 'revision')
                                    <li>{{ $errors->first('remarks') }}</li>
                                @endif
                            </ul>
                        </div>
                    @endif

                    <div class="p-6 grid grid-cols-1 lg:grid-cols-12 gap-6 overflow-y-auto flex-1">
                        <!-- Left Column (Notes & Deadline): 5 cols out of 12 -->
                        <div class="lg:col-span-5 flex flex-col justify-between space-y-4">
                            <div class="flex-1 flex flex-col">
                                <!-- Body Copy / Form Label -->
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Notes to Author*</label>
                                <textarea name="remarks" rows="6" required class="w-full flex-1 border-gray-300 rounded-xl shadow-xs text-xs font-normal text-gray-700 focus:ring-[#11244E] focus:border-[#11244E]" placeholder="Revise the manuscript content arrangement based on the guidelines..."></textarea>
                            </div>

                            <div>
                                <!-- Body Copy / Form Label -->
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Revision Deadline *</label>
                                <input type="date" name="deadline" required class="w-full border-gray-300 rounded-xl shadow-xs text-xs font-normal text-gray-700 focus:ring-[#11244E] focus:border-[#11244E]">
                            </div>
                        </div>

                        <!-- Right Column (File Attachments & Table): 7 cols out of 12 -->
                        <div class="lg:col-span-7 space-y-4">
                            <!-- File Selection Row -->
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

                            <!-- Table List with Dividers and Centered Columns -->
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
                                                <!-- Table Copy -->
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

                        <!-- Hidden inputs for form submission -->
                        <div style="display:none;" x-ref="realInputs"></div>
                    </div>

                    <div class="flex justify-end space-x-3 px-6 py-4 bg-white flex-shrink-0">
                        <button type="button" @click="openRevisionModal = false" class="px-4 py-2 bg-white border border-gray-200 rounded-xl text-gray-700 text-xs font-semibold hover:bg-gray-50 transition">
                            CANCEL
                        </button>
                        <button type="submit" class="px-4 py-2 bg-[#11244E] hover:bg-[#1E386B] text-white rounded-xl text-xs font-semibold shadow-xs transition">
                            SUBMIT
                        </button>
                    </div>
                </form>

            </div>
        </div>

        <!-- ================= MODAL POP-UP FOR ACCEPT SUBMISSION ================= -->
        <div x-show="openAcceptModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/50 backdrop-blur-sm flex items-center justify-center p-4">
            <div @click.away="openAcceptModal = false" class="bg-white rounded-2xl max-w-2xl w-full my-8 shadow-2xl relative border border-gray-200 overflow-hidden max-h-[90vh] flex flex-col">
                
                <div class="flex justify-between items-center px-6 py-4 border-b border-gray-100 flex-shrink-0">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Send to Review</h3>
                        <p class="text-xs font-normal text-gray-700 mt-0.5">Select files below to send them for review.*</p>
                    </div>
                    <button @click="openAcceptModal = false" class="text-gray-400 hover:text-gray-600">✕</button>
                </div>

                <form action="{{ route('eic.manuscripts.assess', $manuscript) }}" method="POST" class="flex flex-col flex-1 overflow-hidden">
                    @csrf
                    <input type="hidden" name="decision" value="approve">

                    @if ($errors->has('remarks') && old('decision') === 'reject')
                        <div class="mx-6 mt-4 p-4 bg-red-50 border border-red-200 rounded-xl text-red-700 text-xs font-medium space-y-1">
                            <ul class="list-disc list-inside space-y-0.5">
                                <li>{{ $errors->first('remarks') }}</li>
                            </ul>
                        </div>
                    @endif

                    @if ($errors->has('selected_files'))
                        <div class="mx-6 mt-4 p-4 bg-red-50 border border-red-200 rounded-xl text-red-700 text-xs font-medium space-y-1">
                            <ul class="list-disc list-inside space-y-0.5">
                                <li>{{ $errors->first('selected_files') }}</li>
                            </ul>
                        </div>
                    @endif

                    <!-- SEKSIYON NG HIERARCHY NG FILES NA WALA NA YUNG DOBLE/PANLABAS NA BOX -->
                    <div class="p-6 overflow-y-auto flex-1 space-y-4">
                        <div class="space-y-4 max-h-72 overflow-y-auto pr-1">
                            @php 
                                $groupedFiles = $manuscript->files->groupBy('file_type');
                            @endphp

                            @forelse($groupedFiles as $type => $fileGroup)
                                @php
                                    $sortedFiles = $fileGroup->sortByDesc('version');
                                    $latestFile = $sortedFiles->first();
                                    $olderFiles = $sortedFiles->skip(1);
                                @endphp

                                <div class="space-y-2">
                                    <div class="flex items-center justify-between p-2.5 bg-white rounded-xl border border-gray-200 shadow-xs">
                                        <label class="flex items-center space-x-3 cursor-pointer flex-1">
                                            <input type="checkbox" name="selected_files[]" value="{{ $latestFile->id }}" class="rounded border-gray-300 text-[#11244E] shadow-xs focus:ring-[#11244E] w-4 h-4">
                                            <span class="text-xs font-bold text-gray-900">
                                                {{ ucfirst(str_replace('_', ' ', $type)) }} - {{ $latestFile->original_name ?: basename($latestFile->file_path) }} 
                                                <span class="text-xs font-semibold text-[#11244E]">(v{{ $latestFile->version }})</span>
                                            </span>
                                        </label>
                                        <a href="{{ Storage::url($latestFile->file_path) }}" target="_blank" class="text-gray-400 hover:text-[#11244E] ml-2 transition" title="Download">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                    </div>

                                    <!-- OLDER VERSIONS -->
                                    @foreach($olderFiles as $oldFile)
                                        <div class="ml-6 pl-4 border-l-2 border-gray-200 flex items-center justify-between py-1">
                                            <label class="flex items-center space-x-2 cursor-pointer flex-1">
                                                <input type="checkbox" name="selected_files[]" value="{{ $oldFile->id }}" class="rounded border-gray-300 text-[#11244E] shadow-xs focus:ring-[#11244E] w-4 h-4">
                                                <span class="text-xs font-normal text-gray-700">
                                                    {{ $oldFile->original_name ?: basename($oldFile->file_path) }} <span class="text-gray-400">(v{{ $oldFile->version }})</span>
                                                </span>
                                            </label>
                                            <a href="{{ Storage::url($oldFile->file_path) }}" target="_blank" class="text-gray-400 hover:text-[#11244E] ml-2 transition" title="Download">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            </a>
                                        </div>
                                    @endforeach
                                </div>
                            @empty
                                <p class="text-center text-xs font-normal text-gray-700 py-4">No files available.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="flex justify-end space-x-3 px-6 py-4 bg-white flex-shrink-0">
                        <button type="button" @click="openAcceptModal = false" class="px-4 py-2 bg-white border border-gray-200 rounded-xl text-gray-700 text-xs font-semibold hover:bg-gray-50 transition">
                            CANCEL
                        </button>
                        <button type="submit" class="px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white rounded-xl text-xs font-semibold shadow-xs transition">
                            SEND TO REVIEW
                        </button>
                    </div>
                </form>

            </div>
        </div>

        <!-- ================= MODAL POP-UP FOR DECLINE SUBMISSION ================= -->
        <div x-show="openDeclineModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/50 backdrop-blur-sm flex items-center justify-center p-4">
            <div @click.away="openDeclineModal = false" class="bg-white rounded-2xl max-w-lg w-full my-8 shadow-2xl relative border border-gray-200 overflow-hidden max-h-[90vh] flex flex-col">
                
                <div class="flex justify-between items-center px-6 py-4 border-b border-gray-100 flex-shrink-0">
                    <div>
                        <h3 class="text-base font-bold text-red-600">Decline Submission</h3>
                        <p class="text-xs font-normal text-gray-700 mt-0.5">Are you sure you want to reject this manuscript?</p>
                    </div>
                    <button @click="openDeclineModal = false" class="text-gray-400 hover:text-gray-600">✕</button>
                </div>

                <form action="{{ route('eic.manuscripts.assess', $manuscript) }}" method="POST" class="flex flex-col flex-1 overflow-hidden">
                    @csrf
                    <input type="hidden" name="decision" value="reject">

                    @if ($errors->has('selected_files'))
                        <div class="mx-6 mt-4 p-4 bg-red-50 border border-red-200 rounded-xl text-red-700 text-xs font-medium space-y-1">
                            <ul class="list-disc list-inside space-y-0.5">
                                <li>{{ $errors->first('selected_files') }}</li>
                            </ul>
                        </div>
                    @endif

                    <div class="p-6 overflow-y-auto flex-1 space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Reason for Rejection *</label>
                            <textarea name="remarks" rows="4" required class="w-full border-gray-300 rounded-xl shadow-xs text-xs font-normal text-gray-700 focus:ring-red-500 focus:border-red-500" placeholder="State the reason for rejection..."></textarea>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-3 px-6 py-4 bg-white flex-shrink-0">
                        <button type="button" @click="openDeclineModal = false" class="px-4 py-2 bg-white border border-gray-200 rounded-xl text-gray-700 text-xs font-semibold hover:bg-gray-50 transition">
                            CANCEL
                        </button>
                        <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-xl text-xs font-semibold shadow-xs transition">
                            REJECT SUBMISSION
                        </button>
                    </div>
                </form>

            </div>
        </div>

    </div>
</x-app-layout>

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

                this.filesList = [{
                    file: file,
                    extension: extension
                }];

                this.syncFilesToForm();
                fileInput.value = '';
            },
            removeFile(index) {
                this.filesList.splice(index, 1);
                this.syncFilesToForm();
            },
            syncFilesToForm() {
                const container = this.$refs.realInputs;
                container.innerHTML = '';
                
                this.filesList.forEach((item) => {
                    const dt = new DataTransfer();
                    dt.items.add(item.file);

                    const input = document.createElement('input');
                    input.type = 'file';
                    input.name = `eic_feedback_file`;
                    input.files = dt.files;
                    container.appendChild(input);
                });
            }
        }
    }
</script>