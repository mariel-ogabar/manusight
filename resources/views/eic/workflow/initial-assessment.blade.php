<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Manuscript Tracking: ') }} {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    @php
        $currentDbStage = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'initial_assessment') : ($manuscript->stage ?? 'initial_assessment');
        $hasInitialFeedback = $manuscript->feedbacks->where('role_type', 'eic')->whereIn('recommendation', ['approve', 'reject'])->isNotEmpty();
        $isInitialCompleted = $hasInitialFeedback || ($currentDbStage !== 'initial_assessment' && $currentDbStage !== 'submission');
    @endphp

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full" x-data="{ openRevisionModal: false, openAcceptModal: false, openDeclineModal: false }">
        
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

            <!-- Main Grid Layout (Left: Files & Discussions, Right: Action Buttons) -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- LEFT COLUMN: Files & History (Span 2) -->
                <div class="lg:col-span-2 space-y-6">
                    
                    <!-- 1. SUBMISSION FILES (Version 1) -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Submission Files</h3>
                            <p class="text-xs text-gray-500">Original manuscript and files submitted by the author (Version 1)</p>
                        </div>

                        <div class="space-y-3">
                            @forelse($manuscript->files->where('version', 1) as $file)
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
                                                👤 {{ $manuscript->user->first_name ?? 'Author' }} {{ $manuscript->user->last_name ?? '' }} 
                                                &nbsp;|&nbsp; 📅 {{ $file->created_at->format('n/j/Y') }} 
                                                &nbsp;|&nbsp; v{{ $file->version }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-3">
                                        <a href="{{ route('manuscripts.preview', [$manuscript->id, $file->id]) }}" class="text-gray-400 hover:text-indigo-600 cursor-pointer" title="Preview & Annotate">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </a>
                                        <a href="{{ Storage::url($file->file_path) }}" class="text-gray-400 hover:text-gray-600" title="Download File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed">
                                    No submission files found.
                                </div>
                            @endforelse
                        </div>
                    </div>

                   <!-- 2. EDITOR FEEDBACK & DISCUSSION -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Editor Feedback & Discussion</h3>
                            <p class="text-xs text-gray-500">Notes, requested changes, and feedback files from editors</p>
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
                                    <div class="flex justify-between items-center text-xs text-gray-500 border-b pb-2">
                                        <span class="font-bold text-gray-800 uppercase">
                                            👤 {{ $feedback->user->name ?? ($feedback->user->first_name . ' ' . $feedback->user->last_name) ?? 'Editorial Team' }} 
                                            <span class="text-indigo-600 font-semibold">({{ strtoupper($feedback->role_type) }})</span>
                                        </span>
                                        <span>📅 {{ $feedback->created_at->format('n/j/Y g:i A') }}</span>
                                    </div>

                                    @if(!empty(trim($feedback->remarks)))
                                        <p class="text-sm text-gray-800 whitespace-pre-line">{{ $feedback->remarks }}</p>
                                    @endif

                                    @if($feedback->deadline)
                                        <p class="text-xs text-red-600 font-semibold flex items-center space-x-1">
                                            <span>⏰ Submission Deadline:</span>
                                            <span>{{ \Carbon\Carbon::parse($feedback->deadline)->format('F d, Y') }}</span>
                                        </p>
                                    @endif

                                    @if($feedback->file_path)
                                        @php
                                            $decodedFiles = json_decode($feedback->file_path, true);
                                            $feedbackFiles = is_array($decodedFiles) ? $decodedFiles : [$feedback->file_path];
                                            
                                            // Piliin ang pdf preview path kung meron, kung wala ay ang original file path
                                            $previewUrl = $feedback->pdf_preview_path 
                                                ? Storage::url($feedback->pdf_preview_path) 
                                                : Storage::url($feedback->file_path);
                                        @endphp
                                        <div class="mt-3 pt-3 border-t border-gray-200 space-y-2">
                                            <span class="text-[11px] font-bold text-gray-700 uppercase block">Attached File/s:</span>
                                            <div class="space-y-2">
                                                @foreach($feedbackFiles as $path)
                                                    <div class="p-3 border border-gray-200 rounded-xl flex items-center justify-between bg-white shadow-2xs">
                                                        <div class="flex items-center space-x-2.5">
                                                            <div class="text-indigo-600 bg-indigo-50 p-2 rounded-lg">
                                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                                            </div>
                                                            <span class="font-semibold text-gray-900 text-xs">{{ basename($path) }}</span>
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
                                <div class="p-8 border-2 border-dashed border-gray-200 rounded-lg text-center">
                                    <svg class="w-8 h-8 mx-auto text-gray-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                                    <p class="text-sm text-gray-500">No editor remarks or discussion notes yet.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- 3. REVISION FILES (Version > 1) -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Revision Files</h3>
                            <p class="text-xs text-gray-500">Revised manuscripts and updated files submitted by the author</p>
                        </div>

                        @php 
                            $initialApproval = DB::table('editorial_feedbacks')
                                ->where('manuscript_id', $manuscript->id)
                                ->where('role_type', 'eic')
                                ->where('recommendation', 'approve')
                                ->orderBy('created_at', 'desc')
                                ->first();

                            $revisionFiles = $manuscript->files->where('version', '>', 1); 
                            
                            if ($initialApproval) {
                                $revisionFiles = $revisionFiles->where('created_at', '<=', $initialApproval->created_at);
                            }
                            
                            $revisionFiles = $revisionFiles->sortByDesc('created_at');

                            // 🟢 Kunin ang mga mensahe ng author mula sa editorial_feedbacks
                            $authorFeedbacks = $manuscript->feedbacks
                                ->where('role_type', 'author')
                                ->sortByDesc('created_at');

                            // I-group ang files base sa oras ng pagka-upload (upload batch)
                            $groupedRevisionFiles = $revisionFiles->groupBy(function($file) {
                                return $file->created_at->format('Y-m-d H:i');
                            });
                        @endphp

                        <div class="space-y-6">
                            @forelse($groupedRevisionFiles as $uploadBatchTime => $filesInBatch)
                                <div class="p-4 border border-gray-200 rounded-xl bg-gray-50/50 space-y-3" x-data="{ showEicMsg: false }">
                                    <div class="space-y-3">
                                        @foreach($filesInBatch as $revFile)
                                            <div class="p-3 border border-gray-200 rounded-lg flex items-center justify-between bg-white shadow-2xs">
                                                <div class="flex items-center space-x-3">
                                                    <div class="text-blue-600">
                                                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                                    </div>
                                                    <div>
                                                        <div class="flex items-center space-x-2">
                                                            <a href="{{ route('manuscripts.preview', [$manuscript->id, $revFile->id]) }}" class="font-semibold text-indigo-600 hover:text-indigo-900 text-sm hover:underline">
                                                                {{ $revFile->original_name ?: basename($revFile->file_path) }}
                                                            </a>
                                                            <span class="px-2 py-0.5 text-[10px] font-bold bg-orange-100 text-orange-800 rounded uppercase">
                                                                {{ str_replace('_', ' ', $revFile->file_type) }} (v{{ $revFile->version }})
                                                            </span>
                                                        </div>
                                                        <p class="text-xs text-gray-500 mt-0.5">
                                                            📅 Uploaded: {{ $revFile->created_at->format('n/j/Y g:i A') }}
                                                        </p>
                                                    </div>
                                                </div>
                                                <div class="flex items-center space-x-3">
                                                    <a href="{{ route('manuscripts.preview', [$manuscript->id, $revFile->id]) }}" target="_blank" class="text-gray-400 hover:text-indigo-600" title="Preview & Annotate">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                    </a>
                                                    <a href="{{ Storage::url($revFile->file_path) }}" target="_blank" class="text-gray-400 hover:text-gray-600" title="Download File">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                                    </a>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    <!-- 🟢 I-match ang mensahe ng author sa upload batch na ito para makita ni EIC -->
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
                </div>

                <!-- RIGHT COLUMN: Decision & Actions Buttons -->
                <div class="space-y-4">
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 sticky top-6">
                        <h3 class="text-lg font-bold text-gray-900 border-b pb-3">Decision & Actions</h3>
                        
                        <!-- 1. Accept Button -->
                        <button @if($isInitialCompleted) disabled @else @click="openAcceptModal = true" @endif type="button" class="w-full flex items-center justify-center space-x-2 py-3 px-4 border border-emerald-600 {{ $isInitialCompleted ? 'bg-emerald-50 text-emerald-400 border-emerald-300 opacity-60 cursor-not-allowed' : 'text-emerald-700 bg-white hover:bg-emerald-50' }} rounded-xl font-bold text-sm shadow-sm transition">
                            <svg class="w-5 h-5 {{ $isInitialCompleted ? 'text-emerald-400' : 'text-emerald-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Accept Submission</span>
                        </button>

                        <!-- 2. Decline Button -->
                        <button @if($isInitialCompleted) disabled @else @click="openDeclineModal = true" @endif type="button" class="w-full flex items-center justify-center space-x-2 py-3 px-4 {{ $isInitialCompleted ? 'bg-red-200 text-white opacity-60 cursor-not-allowed' : 'bg-red-400 hover:bg-red-500 text-white' }} rounded-xl font-bold text-sm shadow-sm transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Decline Submission</span>
                        </button>

                        <!-- 3. Request Revision Button -->
                        <button @if($isInitialCompleted) disabled @else @click="openRevisionModal = true" @endif type="button" class="w-full flex items-center justify-center space-x-2 py-3 px-4 {{ $isInitialCompleted ? 'bg-orange-300 text-white opacity-60 cursor-not-allowed' : 'bg-orange-600 hover:bg-orange-700 text-white' }} rounded-xl font-bold text-sm shadow-sm transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                            <span>Request Revision</span>
                        </button>

                        <!-- Assessment Completed Status Banner -->
                        @if($isInitialCompleted)
                            <div class="bg-emerald-50 border border-emerald-200 p-4 rounded-xl space-y-2 text-center mt-4">
                                <span class="px-3 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-800 uppercase">
                                    Assessment Completed
                                </span>
                                <p class="text-xs text-emerald-700 mt-2">Initial assessment has already been finalized and this submission has moved forward in the workflow.</p>
                            </div>
                        @endif
                    </div>
                </div>

            </div>
        </div>

       <!-- ================= MODAL POP-UP FOR REQUEST REVISION ================= -->
        <div x-show="openRevisionModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4">
            <div @click.away="openRevisionModal = false" x-data="eicRevisionUpload()" class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl space-y-6 relative">
                
                <div class="flex justify-between items-center border-b pb-4">
                    <h3 class="text-xl font-bold text-gray-900">Request Changes</h3>
                    <button @click="openRevisionModal = false" class="text-gray-400 hover:text-gray-600">✕</button>
                </div>

                <form action="{{ route('eic.manuscripts.assess', $manuscript) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <input type="hidden" name="decision" value="revision">

                    <div>
                        <label class="block text-sm font-bold text-gray-900 mb-1">Notes to Author*</label>
                        <textarea name="remarks" rows="4" required class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500" placeholder="Revise the manuscript content arrangement based on the guidelines..."></textarea>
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
                        <input type="date" name="deadline" required class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    </div>

                    <!-- Hidden inputs for form submission -->
                    <div style="display:none;" x-ref="realInputs"></div>

                    <div class="flex justify-end space-x-3 pt-4 border-t">
                        <button type="button" @click="openRevisionModal = false" class="px-5 py-2.5 bg-white border border-gray-300 rounded-xl text-gray-700 text-sm font-bold hover:bg-gray-50">
                            CANCEL
                        </button>
                        <button type="submit" class="px-6 py-2.5 bg-indigo-500 hover:bg-indigo-600 text-white rounded-xl text-sm font-bold shadow-md">
                            SUBMIT
                        </button>
                    </div>
                </form>

            </div>
        </div>

        <!-- ================= MODAL POP-UP FOR ACCEPT SUBMISSION ================= -->
        <div x-show="openAcceptModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4">
            <div @click.away="openAcceptModal = false" class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl space-y-6">
                
                <div class="flex justify-between items-center border-b pb-4">
                    <h3 class="text-xl font-bold text-gray-900">Send to Review</h3>
                    <button @click="openAcceptModal = false" class="text-gray-400 hover:text-gray-600">✕</button>
                </div>

                <form action="{{ route('eic.manuscripts.assess', $manuscript) }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="decision" value="approve">

                    <!-- SEKSIYON NG HIERARCHY NG FILES NA MAY CHECKBOXES -->
                    <div class="space-y-2">
                        <label class="block text-sm font-bold text-gray-900">Select files below to send them for review.*</label>
                        <div class="border border-gray-200 rounded-xl p-4 space-y-4 bg-gray-50/50 max-h-72 overflow-y-auto">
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
                                    <div class="flex items-center justify-between p-2 bg-white rounded-lg border border-gray-200 shadow-sm">
                                        <label class="flex items-center space-x-3 cursor-pointer flex-1">
                                            <input type="checkbox" name="selected_files[]" value="{{ $latestFile->id }}" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500 w-4 h-4">
                                            <span class="text-sm font-bold text-gray-900">
                                                {{ ucfirst(str_replace('_', ' ', $type)) }} - {{ $latestFile->original_name ?: basename($latestFile->file_path) }} 
                                                <span class="text-xs font-semibold text-indigo-600">(v{{ $latestFile->version }})</span>
                                            </span>
                                        </label>
                                        <a href="{{ Storage::url($latestFile->file_path) }}" target="_blank" class="text-gray-400 hover:text-indigo-600 ml-2" title="Download">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                    </div>

                                    <!-- OLDER VERSIONS (Hierarchy style sa ibaba, indented na may linya) -->
                                    @foreach($olderFiles as $oldFile)
                                        <div class="ml-6 pl-4 border-l-2 border-gray-300 flex items-center justify-between py-1">
                                            <label class="flex items-center space-x-2 cursor-pointer flex-1">
                                                <input type="checkbox" name="selected_files[]" value="{{ $oldFile->id }}" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500 w-4 h-4">
                                                <span class="text-xs font-medium text-gray-700">
                                                    {{ $oldFile->original_name ?: basename($oldFile->file_path) }} <span class="text-gray-400">(v{{ $oldFile->version }})</span>
                                                </span>
                                            </label>
                                            <a href="{{ Storage::url($oldFile->file_path) }}" target="_blank" class="text-gray-400 hover:text-indigo-600 ml-2" title="Download">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            </a>
                                        </div>
                                    @endforeach
                                </div>
                            @empty
                                <p class="text-center text-sm text-gray-500 py-4">No files available.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="flex justify-end space-x-3 pt-4 border-t">
                        <button type="button" @click="openAcceptModal = false" class="px-5 py-2.5 bg-white border border-gray-300 rounded-xl text-gray-700 text-sm font-bold hover:bg-gray-50">
                            CANCEL
                        </button>
                        <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-bold shadow-md">
                            SEND TO REVIEW
                        </button>
                    </div>
                </form>

            </div>
        </div>

        <!-- ================= MODAL POP-UP FOR DECLINE SUBMISSION ================= -->
        <div x-show="openDeclineModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4">
            <div @click.away="openDeclineModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-6">
                
                <div class="flex justify-between items-center border-b pb-4">
                    <h3 class="text-xl font-bold text-red-600">Decline Submission</h3>
                    <button @click="openDeclineModal = false" class="text-gray-400 hover:text-gray-600">✕</button>
                </div>

                <form action="{{ route('eic.manuscripts.assess', $manuscript) }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="decision" value="reject">

                    <p class="text-sm text-gray-600">
                        Are you sure you want to reject this manuscript? This action will mark the submission as rejected.
                    </p>

                    <div>
                        <label class="block text-sm font-bold text-gray-900 mb-1">Reason for Rejection *</label>
                        <textarea name="remarks" rows="4" required class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-red-500 focus:border-red-500" placeholder="State the reason for rejection..."></textarea>
                    </div>

                    <div class="flex justify-end space-x-3 pt-4 border-t">
                        <button type="button" @click="openDeclineModal = false" class="px-5 py-2.5 bg-white border border-gray-300 rounded-xl text-gray-700 text-sm font-bold hover:bg-gray-50">
                            CANCEL
                        </button>
                        <button type="submit" class="px-6 py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-xl text-sm font-bold shadow-md">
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
                
                this.filesList.forEach((item, index) => {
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