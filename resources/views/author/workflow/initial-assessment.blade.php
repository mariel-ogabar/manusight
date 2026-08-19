<x-app-layout>
    @php
        $user = auth()->user();
    @endphp

    <div class="py-6 px-4 sm:px-6 max-w-4xl mx-auto w-full font-sans text-sm" x-data="{ openManuscriptInfo: false }">
        
        <!-- Back link to return to dashboard -->
        <a href="{{ route('dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>

        <!-- Manuscript title and metadata header -->
        <div class="mb-6 flex flex-col md:flex-row md:items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#11244E] tracking-tight">{{ $manuscript->title ?? 'Untitled Manuscript' }}</h1>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mt-2 text-[11px] text-gray-500 font-medium">
                    <span class="flex items-center gap-1 text-gray-700">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg> 
                        {{ $manuscript->reference_no }}
                    </span>
                    <span>Category: {{ $manuscript->journal->title ?? 'Unassigned' }}</span>
                    <span class="flex items-center gap-1 text-blue-600">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> 
                        Initial assessment
                    </span>
                    <span>Submitted: {{ $manuscript->created_at->format('n/j/Y') }}</span>
                    <span>Updated: {{ $manuscript->updated_at->format('n/j/Y') }}</span>
                </div>
            </div>

            <!-- Header Action Buttons -->
            <div class="flex items-center gap-2 flex-shrink-0">
                <button class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-gray-50 border border-gray-200 text-gray-600 rounded-lg hover:bg-gray-100 text-[11px] font-medium transition shadow-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                    Timeline Estimation
                </button>
                <button @click="openManuscriptInfo = true" type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-gray-50 border border-gray-200 text-gray-600 rounded-lg hover:bg-gray-100 text-[11px] font-medium transition shadow-sm cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    Manuscript Info
                </button>
            </div>
        </div>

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

        <!-- Workflow Stepper Indicator -->
        <div class="flex items-center justify-between mb-8 max-w-3xl mx-auto">
            <div class="flex flex-col items-center gap-1.5">
                <div class="w-8 h-8 rounded-full border-2 flex items-center justify-center font-bold text-xs bg-white border-[#11244E] text-[#11244E] shadow-sm">1</div>
                <span class="text-[11px] font-semibold text-[#11244E] text-center max-w-[80px]">Initial Assessment</span>
            </div>
            
            <div class="flex-1 h-[2px] bg-gray-200 mx-3 -mt-5"></div>

            <div class="flex flex-col items-center gap-1.5 opacity-60">
                <div class="w-8 h-8 rounded-full border-2 flex items-center justify-center font-bold text-xs bg-white border-gray-300 text-gray-400">2</div>
                <span class="text-[11px] font-medium text-gray-400 text-center max-w-[80px] leading-tight">Agreement & Confirmation</span>
            </div>

            <div class="flex-1 h-[2px] bg-gray-200 mx-3 -mt-5"></div>

            <div class="flex flex-col items-center gap-1.5 opacity-60">
                <div class="w-8 h-8 rounded-full border-2 flex items-center justify-center font-bold text-xs bg-white border-gray-300 text-gray-400">3</div>
                <span class="text-[11px] font-medium text-gray-400 text-center max-w-[80px]">Revision</span>
            </div>

            <div class="flex-1 h-[2px] bg-gray-200 mx-3 -mt-5"></div>

            <div class="flex flex-col items-center gap-1.5 opacity-60">
                <div class="w-8 h-8 rounded-full border-2 flex items-center justify-center font-bold text-xs bg-white border-gray-300 text-gray-400">4</div>
                <span class="text-[11px] font-medium text-gray-400 text-center max-w-[80px]">Final Acceptance</span>
            </div>

            <div class="flex-1 h-[2px] bg-gray-200 mx-3 -mt-5"></div>

            <div class="flex flex-col items-center gap-1.5 opacity-60">
                <div class="w-8 h-8 rounded-full border-2 flex items-center justify-center font-bold text-xs bg-white border-gray-300 text-gray-400">5</div>
                <span class="text-[11px] font-medium text-gray-400 text-center max-w-[80px]">Production</span>
            </div>

            <div class="flex-1 h-[2px] bg-gray-200 mx-3 -mt-5"></div>

            <div class="flex flex-col items-center gap-1.5 opacity-60">
                <div class="w-8 h-8 rounded-full border-2 flex items-center justify-center font-bold text-xs bg-white border-gray-300 text-gray-400">6</div>
                <span class="text-[11px] font-medium text-gray-400 text-center max-w-[80px]">Publication</span>
            </div>
        </div>

        <hr class="border-gray-100 mb-8" />

        <!-- Main content area -->
        <div class="space-y-6">

            <!-- Flash success message if available -->
            @if(session('success'))
                <div class="p-4 bg-green-50 border border-green-200 rounded-xl flex items-center space-x-3 text-green-800 text-sm font-medium shadow-sm">
                    <svg class="w-5 h-5 text-green-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <!-- Overdue or revision warning banners -->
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

            <!-- Standard notice when waiting for initial assessment -->
            @if($currentViewing === 'initial_assessment' && !$latestEicFeedback)
                <div class="py-3 px-4 bg-blue-50 border border-blue-200 rounded-xl flex items-center space-x-3 text-blue-800 text-sm font-medium shadow-sm">
                    <svg class="w-5 h-5 text-blue-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Your paper is currently undergoing initial assessment by the Editor-in-Chief.</span>
                </div>
            @endif

            <div>
                <h2 class="text-xl font-bold text-gray-900">Initial Assessment</h2>
                <p class="text-gray-500 text-xs mt-0.5">Review the editorial assessment of your manuscript before proceeding.</p>
            </div>

            <!-- Editor feedback section card -->
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                <div class="bg-[#11244E] px-5 py-3.5 flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" /></svg>
                    <h3 class="text-sm font-bold text-white tracking-wide">Editor-in-Chief Feedback</h3>
                </div>

                <div class="p-5 sm:p-6 space-y-6">
                    @php
                        $visibleFeedbacks = $manuscript->feedbacks->filter(function($fb) {
                            $fbStage = empty($fb->stage) ? 'initial_assessment' : $fb->stage;
                            return ($fb->role_type === 'eic' && $fbStage === 'initial_assessment') || 
                                   ($fb->role_type === 'author' && $fbStage === 'initial_assessment');
                        })->sortByDesc('created_at');
                    @endphp

                    @forelse($visibleFeedbacks as $feedback)
                        <div class="{{ $loop->last ? '' : 'border-b border-gray-100 pb-6' }}">
                            <div class="flex justify-between items-start mb-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-[#11244E] text-white flex items-center justify-center font-bold text-xs flex-shrink-0">
                                        {{ strtoupper(substr($feedback->role_type, 0, 3)) }}
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-gray-900 text-sm">{{ $feedback->user->name ?? ($feedback->user->first_name . ' ' . $feedback->user->last_name) ?? 'Editorial Team' }}</h4>
                                        <p class="text-[10px] text-gray-500">{{ $feedback->role_type === 'eic' ? 'Editor-in-Chief' : 'Author' }}</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    @if($feedback->recommendation === 'revision')
                                        <span class="text-amber-600 font-bold text-xs bg-amber-50 px-2.5 py-1 rounded-md">Revision Required</span>
                                    @elseif($feedback->recommendation === 'approve')
                                        <span class="text-emerald-600 font-bold text-xs bg-emerald-50 px-2.5 py-1 rounded-md">Approved</span>
                                    @endif
                                    <p class="text-[10px] text-gray-400 mt-1.5">{{ $feedback->created_at->format('M d, Y') }}</p>
                                </div>
                            </div>

                            <div class="text-gray-700 text-[11px] sm:text-xs leading-relaxed space-y-4">
                                @if($feedback->role_type === 'eic')
                                    <p>Dear Author,</p>
                                    <p>Following a thorough initial assessment by the editorial board, please review the notes provided below regarding your manuscript.</p>
                                    
                                    @if(!empty(trim($feedback->remarks)))
                                        <div class="bg-amber-50/50 border border-amber-200 rounded-xl p-4 my-2">
                                            <h5 class="text-[10px] font-bold text-amber-600 uppercase tracking-wider mb-2">Editorial Notes</h5>
                                            <p class="text-amber-900 whitespace-pre-line">{{ $feedback->remarks }}</p>
                                        </div>
                                    @endif
                                @else
                                    <p class="whitespace-pre-line">{{ $feedback->remarks }}</p>
                                @endif

                                @if($feedback->deadline)
                                    <p class="text-xs text-red-600 font-semibold flex items-center space-x-1 mt-2">
                                        <span>⏰ Revision Deadline:</span>
                                        <span>{{ \Carbon\Carbon::parse($feedback->deadline)->format('F d, Y') }}</span>
                                    </p>
                                @endif

                                @if($feedback->file_path)
                                    <div class="pt-2">
                                        <a href="{{ Storage::url($feedback->file_path) }}" target="_blank" class="inline-flex items-center space-x-1.5 text-[11px] font-semibold text-indigo-600 hover:text-indigo-800 bg-indigo-50 px-3 py-1.5 rounded-lg transition">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            <span>Download Attachment ({{ basename($feedback->file_path) }})</span>
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="p-8 border-2 border-dashed border-gray-200 rounded-xl text-center">
                            <svg class="w-8 h-8 mx-auto text-gray-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                            <p class="text-sm text-gray-500">No editor remarks or discussion notes yet.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Revision files history and upload trigger -->
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden" x-data="revisionUpload()">
                <div class="bg-[#11244E] px-5 py-3.5 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" /></svg>
                        <h3 class="text-sm font-bold text-white tracking-wide">Revision Files</h3>
                    </div>

                    @php
                        $latestFeedback = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
                        $needsRevision = $latestFeedback && $latestFeedback->recommendation === 'revision';
                    @endphp

                    @if($needsRevision)
                        <button @click="openUploadModal = true" type="button" class="px-3 py-1.5 bg-white text-[#11244E] hover:bg-gray-100 rounded-lg text-[11px] font-bold shadow-sm transition flex items-center space-x-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                            <span>Upload Revision</span>
                        </button>
                    @endif
                </div>

                <div class="p-5 sm:p-6 space-y-4">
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
                    @endphp

                    <div class="space-y-3">
                        @forelse($revisionFiles as $revFile)
                            <div class="p-4 border border-gray-200 rounded-lg flex items-center justify-between bg-gray-50/50">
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
                                            📅 Uploaded: {{ $revFile->created_at->format('n/j/Y') }}
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-3">
                                    <a href="{{ Storage::url($revFile->file_path) }}" target="_blank" class="text-indigo-600 hover:text-indigo-900 font-semibold bg-indigo-50 px-3 py-1.5 rounded-md text-xs transition">
                                        📥 Download
                                    </a>
                                </div>
                            </div>
                        @empty
                            <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-xl border border-dashed border-gray-200">
                                No revision files submitted yet.
                            </div>
                        @endforelse
                    </div>

                    <!-- Popup modal for uploading revised files -->
                    <div x-show="openUploadModal" class="fixed inset-0 z-[99] overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4" style="display: none;">
                        <div @click.away="openUploadModal = false" class="bg-white rounded-2xl max-w-3xl w-full p-6 shadow-2xl space-y-4 relative">
                            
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
                                        <select x-model="selectedType" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm outline-none">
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
                                            <button type="button" @click="addFile()" class="px-4 py-2 bg-[#11244E] text-white rounded-xl text-xs font-bold hover:bg-[#1E386B] transition">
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
                                                <th class="px-4 py-3 text-left">Format</th>
                                                <th class="px-4 py-3 text-center">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-200 bg-white">
                                            <template x-for="(item, index) in filesList" :key="index">
                                                <tr>
                                                    <td class="px-4 py-3 text-gray-500" x-text="index + 1"></td>
                                                    <td class="px-4 py-3 font-medium text-gray-900" x-text="item.file.name"></td>
                                                    <td class="px-4 py-3 text-gray-600 uppercase text-[10px] font-bold" x-text="item.file_type"></td>
                                                    <td class="px-4 py-3 text-gray-500 uppercase text-[10px]" x-text="item.extension"></td>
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
                                                    <td colspan="5" class="px-4 py-6 text-center text-gray-400 text-xs border-dashed border-t">
                                                        No files added to the queue yet. Select a file type and click Add.
                                                    </td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Message to Editor (Optional)</label>
                                    <textarea name="author_message" rows="3" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-[#11244E] focus:ring-[#11244E] outline-none text-sm" placeholder="Briefly explain the changes you made or address the editor's comments..."></textarea>
                                </div>

                                <div style="display:none;" x-ref="realInputs"></div>

                                <div class="flex justify-end space-x-3 pt-2">
                                    <button @click="openUploadModal = false" type="button" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-xl text-sm font-bold hover:bg-gray-300 transition">
                                        Cancel
                                    </button>
                                    <button type="submit" :disabled="filesList.length === 0" class="px-5 py-2 bg-[#11244E] hover:bg-[#1E386B] disabled:opacity-50 text-white rounded-xl text-sm font-bold shadow-md transition">
                                        Submit Revision
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Original submission files section -->
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden mt-6">
                <div class="bg-gray-50 px-5 py-3.5 border-b border-gray-200">
                    <h3 class="text-sm font-bold text-gray-700 tracking-wide">Original Submission Files (Version 1)</h3>
                </div>

                <div class="p-5 sm:p-6 space-y-3">
                    @forelse($manuscript->files->where('version', 1) as $file)
                        <div class="p-4 border border-gray-200 rounded-lg flex items-center justify-between bg-white hover:bg-gray-50 transition">
                            <div class="flex items-center space-x-3">
                                <div class="text-gray-400">
                                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center space-x-2">
                                        <span class="font-semibold text-gray-700 text-sm break-all">
                                            {{ $file->original_name ?: basename($file->file_path) }}
                                        </span>
                                        <span class="px-2 py-0.5 text-[10px] font-bold bg-gray-200 text-gray-600 rounded uppercase">
                                            {{ str_replace('_', ' ', $file->file_type) }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-400 mt-0.5">
                                        📅 Uploaded: {{ $file->created_at->format('n/j/Y') }}
                                    </p>
                                </div>
                            </div>
                            <div>
                                <a href="{{ Storage::url($file->file_path) }}" target="_blank" class="text-gray-500 hover:text-gray-800 font-semibold bg-gray-100 px-3 py-1.5 rounded-md text-xs transition">
                                    📥 Download
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-sm text-gray-400 bg-gray-50 rounded-xl border border-dashed border-gray-200">
                            No original submission files found.
                        </div>
                    @endforelse
                </div>
            </div>

        </div>

        <!-- Manuscript Info Modal Component (Fixed with proper z-[99] positioning & top padding) -->
        <div x-show="openManuscriptInfo" class="fixed inset-0 z-[99] overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4 pt-16 sm:pt-20" style="display: none;">
            <div @click.away="openManuscriptInfo = false" class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl space-y-6 relative max-h-[85vh] overflow-y-auto font-sans my-auto">
                
                <!-- Close Button -->
                <button @click="openManuscriptInfo = false" class="absolute top-5 right-5 text-gray-400 hover:text-gray-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>

                <!-- Modal Header -->
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Manuscript Information</h3>
                </div>

                <hr class="border-gray-100" />

                <!-- 1. Basic Information -->
                <div class="space-y-3">
                    <h4 class="text-xs font-bold text-gray-900 uppercase tracking-wider">Basic Information</h4>
                    <div class="grid grid-cols-2 gap-4 text-xs">
                        <div>
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Manuscript ID</span>
                            <span class="font-medium text-gray-800">{{ $manuscript->reference_no }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Category</span>
                            <span class="font-medium text-gray-800">{{ $manuscript->journal->title ?? 'N/A' }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Status</span>
                            <span class="font-medium text-gray-800">{{ ucfirst(str_replace('_', ' ', $manuscript->stage)) }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Version</span>
                            <span class="font-medium text-gray-800">v1</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Submitted</span>
                            <span class="font-medium text-gray-800">{{ $manuscript->created_at->format('n/j/Y') }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Last Updated</span>
                            <span class="font-medium text-gray-800">{{ $manuscript->updated_at->format('n/j/Y') }}</span>
                        </div>
                    </div>
                </div>

                <hr class="border-gray-100" />

                <!-- 2. Title & Abstract -->
                <div class="space-y-3">
                    <h4 class="text-xs font-bold text-gray-900 uppercase tracking-wider">Title & Abstract</h4>
                    <div class="space-y-2 text-xs">
                        <div>
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Title</span>
                            <span class="font-bold text-gray-900">{{ $manuscript->title }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Abstract</span>
                            <p class="text-gray-600 leading-relaxed mt-0.5">{{ $manuscript->abstract }}</p>
                        </div>
                    </div>
                </div>

                <hr class="border-gray-100" />

                <!-- 3. Author Information -->
                <div class="space-y-3">
                    <h4 class="text-xs font-bold text-gray-900 uppercase tracking-wider">Author Information</h4>
                    <div class="grid grid-cols-2 gap-4 text-xs">
                        <div>
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Author Name</span>
                            <span class="font-medium text-gray-800">{{ $manuscript->user->first_name ?? '' }} {{ $manuscript->user->last_name ?? '' }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Email</span>
                            <span class="font-medium text-gray-800">{{ $manuscript->user->email ?? 'N/A' }}</span>
                        </div>
                    </div>
                </div>

                <hr class="border-gray-100" />

                <!-- 4. Uploaded Files -->
                <div class="space-y-3">
                    <h4 class="text-xs font-bold text-gray-900 uppercase tracking-wider">Uploaded Files</h4>
                    <div class="space-y-2">
                        @foreach($manuscript->files as $file)
                            <div class="p-3 border border-gray-200 rounded-xl flex items-center justify-between bg-gray-50/50 text-xs">
                                <div class="flex items-center space-x-2.5">
                                    <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                    <div>
                                        <p class="font-semibold text-gray-800">{{ $file->original_name ?: basename($file->file_path) }}</p>
                                        <p class="text-[10px] text-gray-400 uppercase">{{ str_replace('_', ' ', $file->file_type) }}</p>
                                    </div>
                                </div>
                                <span class="text-[11px] text-gray-500">{{ $file->created_at->format('n/j/Y') }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="flex justify-end pt-2">
                    <button @click="openManuscriptInfo = false" type="button" class="px-5 py-2 bg-[#11244E] hover:bg-[#1E386B] text-white rounded-xl text-xs font-bold shadow-md transition">
                        Close
                    </button>
                </div>

            </div>
        </div>

    </div>

    <!-- Script for handling file queue and modal interactions -->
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