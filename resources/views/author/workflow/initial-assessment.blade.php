<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Manuscript Tracking: ') }} {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full">
        
        <a href="{{ route('author.journals.manuscripts', $manuscript->journal_id) }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>

        <div class="space-y-6">

            <!-- ================= INTERACTIVE WORKFLOW TRACKER COMPONENT ================= -->
            <x-author-tracker :manuscript="$manuscript" :viewingStage="$stage ?? null" />
            <!-- ================= END TRACKER ================= -->

            
            <!-- Session Alert Message -->
            @if(session('success'))
                <div class="p-4 bg-green-50 border border-green-200 rounded-xl flex items-center space-x-3 text-green-800 text-sm font-medium shadow-sm">
                    <svg class="w-5 h-5 text-green-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @php
                $stageVal = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'initial_assessment') : ($manuscript->stage ?? 'initial_assessment');
                $currentViewing = $stage ?? $stageVal;

                $latestEicFeedback = $manuscript->feedbacks->where('role_type', 'eic')->whereNotNull('deadline')->sortByDesc('created_at')->first();
                
                $hasSubmittedRevision = $manuscript->files->where('version', '>', 1)->count() > 0;

                $isOverdue = false;
                if ($latestEicFeedback && $latestEicFeedback->deadline && !$hasSubmittedRevision) {
                    $deadlineDate = \Carbon\Carbon::parse($latestEicFeedback->deadline)->endOfDay();
                    $isOverdue = \Carbon\Carbon::now()->isAfter($deadlineDate);
                }
                
            @endphp

            <!-- 1. MGA REVISION / OVERDUE MESSAGES -->
            @if($currentViewing === 'initial_assessment' && !$hasSubmittedRevision && $latestEicFeedback)
                @if($isOverdue)
                    <div class="p-4 bg-red-50 border border-red-200 rounded-xl flex items-center space-x-3 text-red-800 text-sm font-medium shadow-sm">
                        <svg class="w-5 h-5 text-red-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span><strong>OVERDUE:</strong> The deadline for your manuscript revision was on {{ \Carbon\Carbon::parse($latestEicFeedback->deadline)->format('F d, Y') }}. Please submit your revised file immediately.</span>
                    </div>
                @else
                    <div class="p-4 bg-orange-50 border border-orange-200 rounded-xl flex items-center space-x-3 text-orange-800 text-sm font-medium shadow-sm">
                        <svg class="w-5 h-5 text-orange-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span>The Editor-in-Chief has requested revisions for your manuscript. Please submit your revised file below before {{ \Carbon\Carbon::parse($latestEicFeedback->deadline)->format('F d, Y') }}.</span>
                    </div>
                @endif
            @endif

            <!-- 2. STANDARD INITIAL ASSESSMENT MESSAGE -->
            @if($currentViewing === 'initial_assessment')
                <div class="p-4 bg-blue-50 border border-blue-200 rounded-xl flex items-center space-x-3 text-blue-800 text-sm font-medium shadow-sm">
                    <svg class="w-5 h-5 text-blue-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Your paper is currently undergoing initial assessment by the Editor-in-Chief.</span>
                </div>
            @endif

            <!-- Main Content Container -->
            <div class="space-y-6" x-data="revisionUpload()">
                
                <!-- 1. SUBMISSION FILES (Version 1) -->
                <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                    <div class="border-b pb-3">
                        <h3 class="text-lg font-bold text-gray-900">Submission Files</h3>
                        <p class="text-xs text-gray-500">Original files you submitted (Version 1)</p>
                    </div>

                    <div class="space-y-3">
                        @forelse($manuscript->files->where('version', 1) as $file)
                            <div class="p-4 border border-gray-200 rounded-lg flex items-center justify-between bg-gray-50/50">
                                <div class="flex items-center space-x-3">
                                    <div class="text-blue-600">
                                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                                d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center space-x-2">
                                            <span class="font-semibold text-gray-900 text-sm break-all">
                                                {{ $file->original_name ?: basename($file->file_path) }}
                                            </span>
                                            <span class="px-2 py-0.5 text-[10px] font-bold bg-gray-200 text-gray-700 rounded uppercase">{{ str_replace('_', ' ', $file->file_type) }}</span>
                                        </div>
                                        <p class="text-xs text-gray-500 mt-0.5">
                                            📅 Uploaded: {{ $file->created_at->format('n/j/Y') }} &nbsp;|&nbsp; v{{ $file->version }}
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
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                        </svg>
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
                            $visibleFeedbacks = $manuscript->feedbacks->filter(function($fb) {
                                $fbStage = empty($fb->stage) ? 'initial_assessment' : $fb->stage;
                                return ($fb->role_type === 'eic' && $fbStage === 'initial_assessment') || 
                                       ($fb->role_type === 'author' && $fbStage === 'initial_assessment');
                            })->sortBy('created_at');
                        @endphp

                        @forelse($visibleFeedbacks as $feedback)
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

                                <!-- 🟢 IDINAGDAG: Pagdedeklara ng $feedbackFiles bago i-loop -->
                                @if($feedback->file_path)
                                    @php
                                        $decodedFiles = json_decode($feedback->file_path, true);
                                        $feedbackFiles = is_array($decodedFiles) ? $decodedFiles : [$feedback->file_path];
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

                <!-- 3. REVISION FILES SECTION -->
            <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                <div class="border-b pb-3 flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">Revision Files</h3>
                        <p class="text-xs text-gray-500">Revised manuscripts and updated files submitted by you</p>
                    </div>

                    @php
                        $latestFeedback = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
                        $needsRevision = $latestFeedback && $latestFeedback->recommendation === 'revision';
                    @endphp

                    @if($needsRevision)
                        <button @click="openUploadModal = true" type="button" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md transition flex items-center space-x-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                            <span>Upload Revision</span>
                        </button>
                    @endif
                </div>

                <!-- Listahan ng mga na-upload na revision files naka-group per upload batch -->
                <div class="space-y-6">
                    @forelse($groupedRevisionFiles as $uploadBatchTime => $filesInBatch)
                        <div class="p-4 border border-gray-200 rounded-xl bg-gray-50/50 space-y-3" x-data="{ showMsg: false }">
                            <div class="space-y-3">
                                @foreach($filesInBatch as $revFile)
                                    <div class="p-3 border border-gray-200 rounded-lg flex items-center justify-between bg-white shadow-2xs">
                                        <div class="flex items-center space-x-3">
                                            <div class="text-blue-600">
                                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                            </div>
                                            <div>
                                                <div class="flex items-center space-x-2">
                                                    <span class="font-semibold text-gray-900 text-sm break-all">
                                                        {{ $revFile->original_name ?: basename($revFile->file_path) }}
                                                    </span>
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
                                            <a href="{{ route('manuscripts.preview', [$manuscript->id, $revFile->id]) }}" class="text-gray-400 hover:text-indigo-600 transition" title="Preview File">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                            </a>
                                            <a href="{{ Storage::url($revFile->file_path) }}" class="text-gray-400 hover:text-gray-600 transition" title="Download File">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                                </svg>
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- I-match ang mensahe ng author sa batch na ito -->
                            @php
                                $batchFeedback = $authorFeedbacks->first(function($fb) use ($uploadBatchTime) {
                                    return $fb->created_at->format('Y-m-d H:i') === $uploadBatchTime;
                                });
                            @endphp

                            @if($batchFeedback && !empty(trim($batchFeedback->remarks)))
                                <div class="mt-3 pt-3 border-t border-gray-200">
                                    <button @click="showMsg = !showMsg" type="button" class="w-full flex items-center justify-between text-xs font-bold text-indigo-700 hover:text-indigo-900 focus:outline-none bg-indigo-50/70 p-2.5 rounded-lg transition">
                                        <span class="flex items-center space-x-1.5">
                                            <span>💬 See Author Message</span>
                                        </span>
                                        <svg class="w-4 h-4 transform transition-transform duration-200" :class="{ 'rotate-180': showMsg }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>

                                    <!-- Expandable Message Content -->
                                    <div x-show="showMsg" x-transition class="mt-2 p-3 bg-white border border-indigo-100 rounded-lg text-xs text-gray-700 whitespace-pre-line leading-relaxed shadow-2xs">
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

                    <!-- ================= MODAL NA MAY MULTIPLE FILES LIST AT DELETE ================= -->
                    <div x-show="openUploadModal" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4" style="display: none;">
                        <div @click.away="openUploadModal = false" class="bg-white rounded-2xl max-w-3xl w-full p-6 shadow-2xl space-y-4 relative">
                            
                            <!-- Close Button -->
                            <button @click="openUploadModal = false" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>

                            <div class="text-center">
                                <h3 class="text-lg font-bold text-gray-900">Upload Requested Changes</h3>
                                <p class="text-xs text-gray-500 mt-1">Select file type, choose files, and add them to the queue before uploading.</p>
                            </div>

                            <form action="{{ route('author.manuscripts.upload-revision', $manuscript) }}" method="POST" enctype="multipart/form-data" class="space-y-4" onsubmit="return confirm('Are you sure you want to submit this revision? This action is final and you cannot make further changes once submitted.');">
                                @csrf

                                <div class="p-4 bg-gray-50 rounded-xl border border-gray-200 grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Select File Type *</label>
                                        <select x-model="selectedType" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                            <option value="">-- Select File Type --</option>
                                            <option value="manuscript">Manuscript</option>
                                            <option value="supplementary">Supplementary File</option>
                                            <option value="cover_letter">Cover Letter</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Upload File *</label>
                                        <div class="flex space-x-2">
                                            <input type="file" x-ref="fileInput" class="w-full text-sm text-gray-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-gray-200 file:text-gray-700 hover:file:bg-gray-300 cursor-pointer">
                                            <button type="button" @click="addFile()" class="px-4 py-2 bg-gray-800 text-white rounded-xl text-xs font-bold hover:bg-gray-700 transition">
                                                Add
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="overflow-x-auto border border-gray-200 rounded-xl">
                                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                                        <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                                            <tr>
                                                <th class="px-4 py-3 text-left">#</th>
                                                <th class="px-4 py-3 text-left">File Name</th>
                                                <th class="px-4 py-3 text-left">File Type</th>
                                                <th class="px-4 py-3 text-left">File Format</th>
                                                <th class="px-4 py-3 text-center">Action(s)</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-200 bg-white">
                                            <template x-for="(item, index) in filesList" :key="index">
                                                <tr>
                                                    <td class="px-4 py-3 text-gray-500" x-text="index + 1"></td>
                                                    <td class="px-4 py-3 font-medium text-gray-900" x-text="item.file.name"></td>
                                                    <td class="px-4 py-3 text-gray-600 uppercase text-xs font-bold" x-text="item.file_type"></td>
                                                    <td class="px-4 py-3 text-gray-500 uppercase text-xs" x-text="item.extension"></td>
                                                    <td class="px-4 py-3 text-center">
                                                        <button type="button" @click="removeFile(index)" class="text-red-500 hover:text-red-700" title="Delete">
                                                            <svg class="w-5 h-5 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                        </button>
                                                        <input type="hidden" :name="`files[${index}][file_type]`" :value="item.file_type">
                                                    </td>
                                                </tr>
                                            </template>
                                            <template x-if="filesList.length === 0">
                                                <tr>
                                                    <td colspan="5" class="px-4 py-6 text-center text-gray-400 text-xs">
                                                        No files added to the queue yet. Select a file type and click Add.
                                                    </td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Message to Editor (Optional)</label>
                                    <textarea name="author_message" rows="3" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" placeholder="Briefly explain the changes you made or address the editor's comments..."></textarea>
                                </div>

                                <div style="display:none;" x-ref="realInputs"></div>

                                <div class="flex justify-end space-x-3 pt-2">
                                    <button @click="openUploadModal = false" type="button" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-xl text-sm font-bold hover:bg-gray-300 transition">
                                        Cancel
                                    </button>
                                    <button type="submit" :disabled="filesList.length === 0" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white rounded-xl text-sm font-bold shadow-md transition">
                                        Submit Revision
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <!-- ================= END MODAL ================= -->

                </div>
            </div>

        </div>
    </div>

    <script>
        function revisionUpload() {
            return {
                openUploadModal: false,
                selectedType: '',
                filesList: [],
                addFile() {
                    const fileInput = this.$refs.fileInput;
                    if (!this.selectedType) {
                        alert('Please select a file type first.');
                        return;
                    }
                    if (fileInput.files.length === 0) {
                        alert('Please choose a file to upload.');
                        return;
                    }

                    const file = fileInput.files[0];
                    const extension = file.name.split('.').pop();

                    this.filesList.push({
                        file: file,
                        file_type: this.selectedType,
                        extension: extension
                    });

                    this.syncFilesToForm();

                    fileInput.value = '';
                    this.selectedType = '';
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
                        input.name = `files[${index}][file]`;
                        input.files = dt.files;
                        container.appendChild(input);
                    });
                }
            }
        }
    </script>
</x-app-layout>