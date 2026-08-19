<x-app-layout>
    @php
        $currentDbStage = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'initial_assessment') : ($manuscript->stage ?? 'initial_assessment');
        $latestEicFeedback = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
        $hasInitialFeedback = $latestEicFeedback !== null;
        $isInitialCompleted = $hasInitialFeedback || ($currentDbStage !== 'initial_assessment' && $currentDbStage !== 'submission');
        
        $decisionType = $latestEicFeedback->recommendation ?? 'approve';
    @endphp

    <div class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto w-full font-sans text-xs space-y-6" x-data="{ openRevisionModal: false, openAcceptModal: false, openDeclineModal: false, openManuscriptInfo: false, selectedDecision: '' }">
        
        <!-- Header Section -->
        <div class="space-y-2 text-left">
            <a href="{{ route('dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-2">
                ← Back to Dashboard
            </a>

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 tracking-tight">{{ $manuscript->title ?? 'Untitled Manuscript' }}</h1>
                </div>

                <div class="flex items-center gap-2 flex-shrink-0">
                    <button type="button" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-white border border-gray-200 text-gray-700 rounded-lg text-xs font-medium hover:bg-gray-50 shadow-2xs transition cursor-pointer">
                        <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        Timeline Estimation
                    </button>
                    <button @click="openManuscriptInfo = true" type="button" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-white border border-gray-200 text-gray-700 rounded-lg text-xs font-medium hover:bg-gray-50 shadow-2xs transition cursor-pointer">
                        <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Manuscript Info
                    </button>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-y-1.5 gap-x-4 text-gray-500 text-xs pt-1">
                <div class="inline-flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span class="font-mono font-semibold text-gray-700">{{ $manuscript->reference_no }}</span>
                </div>

                <div class="inline-flex items-center gap-1">
                    <span class="text-gray-400">Category:</span>
                    <span class="font-medium text-gray-700">{{ $manuscript->journal->title ?? 'Unassigned' }}</span>
                </div>

                <div class="inline-flex items-center gap-1 text-blue-600 font-medium bg-blue-50 px-2 py-0.5 rounded-md border border-blue-100 capitalize">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    {{ ucfirst(str_replace('_', ' ', $currentDbStage)) }}
                </div>
            </div>

            <div class="flex items-center gap-4 text-gray-400 text-[11px] pt-0.5">
                <span>Submitted: {{ $manuscript->created_at->format('n/j/Y') }}</span>
                <span>•</span>
                <span>Updated: {{ $manuscript->updated_at->format('n/j/Y') }}</span>
            </div>
        </div>

        <div class="space-y-6">

            <!-- ================= EIC TRACKER COMPONENT ================= -->
            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                <div class="flex items-center justify-between max-w-4xl mx-auto">
                    <div class="flex flex-col items-center gap-1.5">
                        <div class="w-8 h-8 rounded-full border border-gray-900 bg-white text-gray-900 flex items-center justify-center font-semibold text-xs shadow-2xs">1</div>
                        <span class="text-[11px] font-semibold text-gray-900 text-center max-w-[80px]">Initial Assessment</span>
                    </div>
                    <div class="flex-1 h-[1px] bg-gray-200 mx-3 -mt-5"></div>
                    <div class="flex flex-col items-center gap-1.5 opacity-60">
                        <div class="w-8 h-8 rounded-full border border-gray-300 bg-white text-gray-400 flex items-center justify-center font-semibold text-xs">2</div>
                        <span class="text-[11px] font-medium text-gray-400 text-center max-w-[90px] leading-tight">Agreement & Confirmation</span>
                    </div>
                    <div class="flex-1 h-[1px] bg-gray-200 mx-3 -mt-5"></div>
                    <div class="flex flex-col items-center gap-1.5 opacity-60">
                        <div class="w-8 h-8 rounded-full border border-gray-300 bg-white text-gray-400 flex items-center justify-center font-semibold text-xs">3</div>
                        <span class="text-[11px] font-medium text-gray-400 text-center max-w-[80px]">Revision</span>
                    </div>
                    <div class="flex-1 h-[1px] bg-gray-200 mx-3 -mt-5"></div>
                    <div class="flex flex-col items-center gap-1.5 opacity-60">
                        <div class="w-8 h-8 rounded-full border border-gray-300 bg-white text-gray-400 flex items-center justify-center font-semibold text-xs">4</div>
                        <span class="text-[11px] font-medium text-gray-400 text-center max-w-[80px]">Final Acceptance</span>
                    </div>
                    <div class="flex-1 h-[1px] bg-gray-200 mx-3 -mt-5"></div>
                    <div class="flex flex-col items-center gap-1.5 opacity-60">
                        <div class="w-8 h-8 rounded-full border border-gray-300 bg-white text-gray-400 flex items-center justify-center font-semibold text-xs">5</div>
                        <span class="text-[11px] font-medium text-gray-400 text-center max-w-[80px]">Production</span>
                    </div>
                    <div class="flex-1 h-[1px] bg-gray-200 mx-3 -mt-5"></div>
                    <div class="flex flex-col items-center gap-1.5 opacity-60">
                        <div class="w-8 h-8 rounded-full border border-gray-300 bg-white text-gray-400 flex items-center justify-center font-semibold text-xs">6</div>
                        <span class="text-[11px] font-medium text-gray-400 text-center max-w-[80px]">Publication</span>
                    </div>
                </div>
            </div>

            <!-- ================= CONDITIONAL STATUS CARD IF COMPLETED (REJECTED / APPROVED / REVISION) ================= -->
            @if($isInitialCompleted && $decisionType === 'reject')
                <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-100 text-center space-y-6">
                    <div class="w-16 h-16 bg-red-50 text-red-600 rounded-full flex items-center justify-center mx-auto text-2xl font-bold border-4 border-red-100">
                        ✕
                    </div>
                    <div class="space-y-1">
                        <h2 class="text-2xl font-bold text-gray-900">Manuscript Rejected</h2>
                        <p class="text-xs text-gray-500">The rejection notification has been sent to the author with feedback.</p>
                        <p class="text-xs font-mono text-gray-400 pt-1">Manuscript ID: {{ $manuscript->reference_no }}</p>
                    </div>

                    <div class="bg-red-50/50 border border-red-100 rounded-xl p-6 text-left max-w-2xl mx-auto space-y-3">
                        <div class="flex items-center space-x-2 font-bold text-gray-900 border-b border-red-100 pb-2">
                            <svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            <span>Status Update</span>
                        </div>
                        <p class="text-xs font-semibold text-gray-800">Rejected During Editorial Assessment</p>
                        <ul class="space-y-1.5 text-xs text-gray-600">
                            <li class="flex items-center space-x-2">
                                <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>Rejection Notification sent to Author</span>
                            </li>
                            <li class="flex items-center space-x-2">
                                <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>Editorial Feedback delivered</span>
                            </li>
                            <li class="flex items-center space-x-2">
                                <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>Workflow Closure processed</span>
                            </li>
                        </ul>
                    </div>
                </div>
            @endif

            <!-- Main Grid Layout -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- LEFT COLUMN: Files & History -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- 1. SUBMISSION FILES -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Submission Files</h3>
                            <p class="text-xs text-gray-500">Original manuscript and files submitted by the author (Version 1)</p>
                        </div>

                        <div class="space-y-3">
                            @forelse($manuscript->files->where('version', 1) as $file)
                                <div class="p-4 border border-gray-200 rounded-lg flex items-center justify-between bg-gray-50/50">
                                    <div class="flex items-center space-x-3">
                                        <div class="text-[#11244E]">
                                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        </div>
                                        <div>
                                            <div class="flex items-center space-x-2">
                                                <a href="{{ route('manuscripts.preview', [$manuscript->id, $file->id]) }}" class="font-semibold text-[#11244E] hover:underline text-sm">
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
                                        <a href="{{ route('manuscripts.preview', [$manuscript->id, $file->id]) }}" class="text-gray-400 hover:text-[#11244E] cursor-pointer" title="Preview & Annotate">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </a>
                                        <a href="{{ Storage::url($file->file_path) }}" target="_blank" class="text-gray-400 hover:text-gray-600" title="Download File">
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
                                            <span class="text-[#11244E] font-semibold">({{ strtoupper($feedback->role_type) }})</span>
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
                                        <div class="pt-1">
                                            <a href="{{ Storage::url($feedback->file_path) }}" target="_blank" class="inline-flex items-center space-x-1.5 text-xs font-semibold text-[#11244E] hover:text-[#1E386B] bg-blue-50 px-3 py-1.5 rounded-md">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                                <span>Download Editor's Feedback File ({{ basename($feedback->file_path) }})</span>
                                            </a>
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

                    <!-- 3. REVISION FILES -->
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
                        @endphp

                        <div class="space-y-3">
                            @forelse($revisionFiles as $revFile)
                                <div class="p-4 border border-gray-200 rounded-lg flex items-center justify-between bg-gray-50/50">
                                    <div class="flex items-center space-x-3">
                                        <div class="text-[#11244E]">
                                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        </div>
                                        <div>
                                            <div class="flex items-center space-x-2">
                                                <a href="{{ route('manuscripts.preview', [$manuscript->id, $revFile->id]) }}" class="font-semibold text-[#11244E] hover:underline text-sm">
                                                    {{ $revFile->original_name ?: basename($revFile->file_path) }}
                                                </a>
                                                <span class="px-2 py-0.5 text-[10px] font-bold bg-amber-100 text-amber-800 rounded uppercase">
                                                    {{ str_replace('_', ' ', $revFile->file_type) }} (v{{ $revFile->version }})
                                                </span>
                                            </div>
                                            <p class="text-xs text-gray-500 mt-0.5">
                                                📅 Uploaded: {{ $revFile->created_at->format('n/j/Y') }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-3">
                                        <a href="{{ route('manuscripts.preview', [$manuscript->id, $revFile->id]) }}" class="text-gray-400 hover:text-[#11244E]" title="Preview & Annotate">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </a>
                                        <a href="{{ Storage::url($revFile->file_path) }}" target="_blank" class="text-gray-400 hover:text-gray-600" title="Download File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                    </div>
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
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-3 sticky top-6">
                        <h3 class="text-lg font-bold text-gray-900 border-b pb-3">Decision & Actions</h3>
                        
                        @if($isInitialCompleted)
                            <div class="bg-emerald-50 border border-emerald-200 p-4 rounded-xl space-y-2 text-center">
                                <span class="px-3 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-800 uppercase">
                                    Assessment Completed
                                </span>
                                <p class="text-xs text-emerald-700 mt-2">Initial assessment has already been finalized.</p>
                            </div>
                        @else
                            <div x-show="selectedDecision !== ''" style="display: none;" class="space-y-2 pb-2">
                                <button @click="if(selectedDecision === 'accept') openAcceptModal = true; if(selectedDecision === 'revision') openRevisionModal = true; if(selectedDecision === 'reject') openDeclineModal = true;" type="button" class="w-full flex items-center justify-center space-x-2 py-3 px-4 bg-white border border-gray-300 hover:bg-gray-50 rounded-xl font-bold text-sm text-gray-700 shadow-sm transition cursor-pointer">
                                    <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
                                    <span>Save Assessment</span>
                                </button>
                                <p class="text-[11px] text-gray-500 text-center px-1">
                                    Click Save Assessment to finalize and apply your selected decision.
                                </p>
                                <hr class="border-gray-200 my-2" />
                            </div>

                            <div class="space-y-2.5">
                                <button @click="selectedDecision = 'accept'" type="button" :class="selectedDecision === 'accept' ? 'ring-2 ring-emerald-600 ring-offset-2 bg-emerald-50' : ''" class="w-full flex items-center justify-center space-x-2 py-3 px-4 border border-emerald-600 text-emerald-700 bg-white hover:bg-emerald-50 rounded-xl font-bold text-sm shadow-sm transition cursor-pointer">
                                    <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>Accept Submission</span>
                                </button>

                                <button @click="selectedDecision = 'revision'" type="button" :class="selectedDecision === 'revision' ? 'ring-2 ring-amber-600 ring-offset-2 opacity-90' : ''" class="w-full flex items-center justify-center space-x-2 py-3 px-4 bg-amber-500 hover:bg-amber-600 text-white rounded-xl font-bold text-sm shadow-sm transition cursor-pointer">
                                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                                    <span>Request Revision</span>
                                </button>

                                <button @click="selectedDecision = 'reject'" type="button" :class="selectedDecision === 'reject' ? 'ring-2 ring-red-700 ring-offset-2 opacity-90' : ''" class="w-full flex items-center justify-center space-x-2 py-3 px-4 bg-red-600 hover:bg-red-700 text-white rounded-xl font-bold text-sm shadow-sm transition cursor-pointer">
                                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>Decline Submission</span>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>

            </div>
        </div>

       <!-- ================= MODAL POP-UP FOR REQUEST REVISION ================= -->
        <div x-show="openRevisionModal" style="display: none;" class="fixed inset-0 z-[99] overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4 pt-16 sm:pt-20">
            <div @click.away="openRevisionModal = false" x-data="eicRevisionUpload()" class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl overflow-hidden font-sans text-xs my-auto max-h-[85vh] overflow-y-auto">
                
                <div class="bg-[#11244E] px-5 py-3.5 flex items-center justify-between sticky top-0 z-10">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                        <h3 class="text-sm font-bold text-white tracking-wide">Request Changes</h3>
                    </div>
                    <button @click="openRevisionModal = false" class="text-gray-300 hover:text-white cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form action="{{ route('eic.manuscripts.assess', $manuscript) }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf
                    <input type="hidden" name="decision" value="revision">

                    <div>
                        <label class="block text-xs font-bold text-gray-900 mb-1">Notes to Author*</label>
                        <textarea name="remarks" rows="4" required class="w-full border-gray-300 rounded-xl shadow-sm text-xs focus:ring-[#11244E] focus:border-[#11244E]" placeholder="Revise the manuscript content arrangement based on the guidelines..."></textarea>
                    </div>

                    <div class="p-4 bg-gray-50 rounded-xl border border-gray-200 flex items-end gap-4">
                        <div class="flex-1">
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Attach Files (Optional)</label>
                            <div class="flex space-x-2">
                                <input type="file" x-ref="fileInput" class="w-full text-xs text-gray-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-gray-200 file:text-gray-700 hover:file:bg-gray-300 cursor-pointer">
                                <button type="button" @click="addFile()" class="px-4 py-2 bg-[#11244E] text-white rounded-xl text-xs font-bold hover:bg-[#1E386B] transition cursor-pointer">
                                    Add
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-x-auto border border-gray-200 rounded-xl">
                        <table class="min-w-full divide-y divide-gray-200 text-xs">
                            <thead class="bg-gray-50 text-[10px] text-gray-500 uppercase font-bold">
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
                                        <td class="px-4 py-3 text-gray-500 uppercase text-[10px]" x-text="item.extension"></td>
                                        <td class="px-4 py-3 text-center">
                                            <button type="button" @click="removeFile(index)" class="text-red-500 hover:text-red-700 cursor-pointer" title="Delete">
                                                <svg class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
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
                        <label class="block text-xs font-bold text-gray-900 mb-1">Revision Deadline *</label>
                        <input type="date" name="deadline" required class="w-full border-gray-300 rounded-xl shadow-sm text-xs focus:ring-[#11244E] focus:border-[#11244E]">
                    </div>

                    <div style="display:none;" x-ref="realInputs"></div>

                    <div class="flex justify-end space-x-2 pt-3 border-t border-gray-100">
                        <button type="button" @click="openRevisionModal = false" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-bold transition cursor-pointer">
                            CANCEL
                        </button>
                        <button type="submit" class="px-4 py-2 bg-[#11244E] hover:bg-[#1E386B] text-white rounded-xl text-xs font-bold shadow-md transition cursor-pointer">
                            SUBMIT
                        </button>
                    </div>
                </form>

            </div>
        </div>

        <!-- ================= MODAL POP-UP FOR ACCEPT SUBMISSION ================= -->
        <div x-show="openAcceptModal" style="display: none;" class="fixed inset-0 z-[99] overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4 pt-16 sm:pt-20">
            <div @click.away="openAcceptModal = false" class="bg-white rounded-2xl max-w-xl w-full shadow-2xl overflow-hidden font-sans text-xs my-auto max-h-[85vh] overflow-y-auto">
                
                <div class="bg-[#11244E] px-5 py-3.5 flex items-center justify-between sticky top-0 z-10">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <h3 class="text-sm font-bold text-white tracking-wide">Send to Review</h3>
                    </div>
                    <button @click="openAcceptModal = false" class="text-gray-300 hover:text-white cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form action="{{ route('eic.manuscripts.assess', $manuscript) }}" method="POST" class="p-6 space-y-4">
                    @csrf
                    <input type="hidden" name="decision" value="approve">

                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-gray-900">Select files below to send them for review.*</label>
                        <div class="space-y-2 max-h-64 overflow-y-auto">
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
                                    <div class="flex items-center justify-between p-2.5 bg-white rounded-lg border border-gray-200 shadow-2xs">
                                        <label class="flex items-center space-x-2.5 cursor-pointer flex-1">
                                            <input type="checkbox" name="selected_files[]" value="{{ $latestFile->id }}" class="rounded border-gray-300 text-[#11244E] shadow-sm focus:ring-[#11244E] w-4 h-4">
                                            <span class="text-xs font-bold text-gray-900">
                                                {{ ucfirst(str_replace('_', ' ', $type)) }} - {{ $latestFile->original_name ?: basename($latestFile->file_path) }} 
                                                <span class="text-[10px] font-semibold text-[#11244E]">(v{{ $latestFile->version }})</span>
                                            </span>
                                        </label>
                                        <a href="{{ Storage::url($latestFile->file_path) }}" target="_blank" class="text-gray-400 hover:text-[#11244E] ml-2" title="Download">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                    </div>

                                    @foreach($olderFiles as $oldFile)
                                        <div class="ml-5 pl-3 border-l-2 border-gray-300 flex items-center justify-between py-1">
                                            <label class="flex items-center space-x-2 cursor-pointer flex-1">
                                                <input type="checkbox" name="selected_files[]" value="{{ $oldFile->id }}" class="rounded border-gray-300 text-[#11244E] shadow-sm focus:ring-[#11244E] w-3.5 h-3.5">
                                                <span class="text-[11px] font-medium text-gray-700">
                                                    {{ $oldFile->original_name ?: basename($oldFile->file_path) }} <span class="text-gray-400">(v{{ $oldFile->version }})</span>
                                                </span>
                                            </label>
                                            <a href="{{ Storage::url($oldFile->file_path) }}" target="_blank" class="text-gray-400 hover:text-[#11244E] ml-2" title="Download">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            </a>
                                        </div>
                                    @endforeach
                                </div>
                            @empty
                                <p class="text-center text-xs text-gray-500 py-4">No files available.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="flex justify-end space-x-2 pt-3 border-t border-gray-100">
                        <button type="button" @click="openAcceptModal = false" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-bold transition cursor-pointer">
                            CANCEL
                        </button>
                        <button type="submit" class="px-4 py-2 bg-[#11244E] hover:bg-[#1E386B] text-white rounded-xl text-xs font-bold shadow-md transition cursor-pointer">
                            SEND TO REVIEW
                        </button>
                    </div>
                </form>

            </div>
        </div>

        <!-- ================= MODAL POP-UP FOR DECLINE SUBMISSION ================= -->
        <div x-show="openDeclineModal" style="display: none;" class="fixed inset-0 z-[99] overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4 pt-16 sm:pt-20">
            <div @click.away="openDeclineModal = false" class="bg-white rounded-2xl max-w-lg w-full shadow-2xl overflow-hidden font-sans text-xs my-auto max-h-[85vh] overflow-y-auto">
                
                <div class="bg-[#11244E] px-5 py-3.5 flex items-center justify-between sticky top-0 z-10">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <h3 class="text-sm font-bold text-white tracking-wide">Decline Submission</h3>
                    </div>
                    <button @click="openDeclineModal = false" class="text-gray-300 hover:text-white cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form action="{{ route('eic.manuscripts.assess', $manuscript) }}" method="POST" class="p-6 space-y-4">
                    @csrf
                    <input type="hidden" name="decision" value="reject">

                    <p class="text-xs text-gray-600">
                        Are you sure you want to reject this manuscript? This action will mark the submission as rejected.
                    </p>

                    <div>
                        <label class="block text-xs font-bold text-gray-900 mb-1">Reason for Rejection *</label>
                        <textarea name="remarks" rows="4" required class="w-full border-gray-300 rounded-xl shadow-sm text-xs focus:ring-[#11244E] focus:border-[#11244E]" placeholder="State the reason for rejection..."></textarea>
                    </div>

                    <div class="flex justify-end space-x-2 pt-3 border-t border-gray-100">
                        <button type="button" @click="openDeclineModal = false" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-bold transition cursor-pointer">
                            CANCEL
                        </button>
                        <button type="submit" class="px-4 py-2 bg-[#11244E] hover:bg-[#1E386B] text-white rounded-xl text-xs font-bold shadow-md transition cursor-pointer">
                            REJECT SUBMISSION
                        </button>
                    </div>
                </form>

            </div>
        </div>

        <!-- ================= MANUSCRIPT INFO MODAL ================= -->
        <div x-show="openManuscriptInfo" class="fixed inset-0 z-[99] overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4 pt-16 sm:pt-20" style="display: none;">
            <div @click.away="openManuscriptInfo = false" class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl space-y-6 relative max-h-[85vh] overflow-y-auto font-sans my-auto">
                
                <button @click="openManuscriptInfo = false" class="absolute top-5 right-5 text-gray-400 hover:text-gray-600 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>

                <div>
                    <h3 class="text-lg font-bold text-gray-900">Manuscript Information</h3>
                </div>

                <hr class="border-gray-100" />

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

                <div class="flex justify-end pt-2">
                    <button @click="openManuscriptInfo = false" type="button" class="px-5 py-2 bg-[#11244E] hover:bg-[#1E386B] text-white rounded-xl text-xs font-bold shadow-md transition cursor-pointer">
                        Close
                    </button>
                </div>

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
                container.innerHTML = '';
                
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