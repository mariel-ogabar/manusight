<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Review Invitation: ') }} {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full">
        
        <a href="{{ route('reviewer.dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>

        <div class="space-y-6">

            <!-- ================= REVIEWER TRACKER ================= -->
            <x-reviewer-tracker :manuscript="$manuscript" :viewingStage="$stage ?? 'invitation'" />
            <!-- ================= END TRACKER ================= -->

            <!-- Success/Error Message -->
            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm">
                    {{ session('success') }}
                </div>
            @endif

            @php
                $isCancelled = isset($pivotData) && $pivotData->status === 'cancelled';
            @endphp

            @if($isCancelled)
                <!-- 🔒 CONFIDENTIALITY VIEW: Kapag cancelled, tanging ang notice at reason lang ang makikita -->
                <div class="bg-white p-8 shadow sm:rounded-lg border-l-4 border-red-600 space-y-4">
                    <div class="flex items-center space-x-3 text-red-700">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                        </svg>
                        <h3 class="text-lg font-bold uppercase tracking-wider text-red-900">Review Invitation Cancelled</h3>
                    </div>
                    
                    <p class="text-sm text-gray-700 leading-relaxed">
                        This review invitation or assignment has been cancelled by the editor.
                    </p>

                    @if(!empty($pivotData->message))
                        <div class="mt-4 pt-4 border-t border-gray-200">
                            <span class="text-xs font-bold text-gray-500 uppercase tracking-wider block mb-1">Reason / Message from Editor:</span>
                            <div class="p-4 bg-red-50/60 border border-red-100 rounded-xl text-sm text-red-950 whitespace-pre-line leading-relaxed">
                                "{{ $pivotData->message }}"
                            </div>
                        </div>
                    @endif
                </div>
            @else
                <!-- 📄 NORMAL VIEW: Makikita ang details, files, at action buttons kapag hindi pa cancelled -->
                <form action="{{ route('reviewer.response', $manuscript) }}" method="POST" class="space-y-6">
                    @csrf

                    <input type="hidden" name="round" value="{{ $currentReviewRound ?? ($pivotData->round ?? 1) }}">

                    <!-- Main Grid Layout (Left: Details & Files, Right: Decision & Actions) -->
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        
                        <!-- LEFT COLUMN: Details & Files (Span 2) -->
                        <div class="lg:col-span-2 space-y-6">

                            <!-- 🟢 EDITOR'S INVITATION MESSAGE -->
                            @if(!empty($pivotData->message))
                                <div class="bg-indigo-50 border-l-4 border-indigo-600 p-4 rounded-r-xl space-y-1 mb-4 shadow-2xs">
                                    <div class="flex items-center space-x-2 text-xs font-extrabold text-indigo-900 uppercase tracking-wider">
                                        <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                                        </svg>
                                        <span>Message from the Editor</span>
                                    </div>
                                    <p class="text-sm text-indigo-950 leading-relaxed whitespace-pre-line mt-1 bg-white/60 p-3 rounded-lg border border-indigo-100">
                                        "{{ $pivotData->message }}"
                                    </p>
                                </div>
                            @endif
                            
                            <!-- 1. MANUSCRIPT DETAILS & SCHEDULE -->
                            <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                                <div>
                                    <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Journal</span>
                                    <h4 class="text-base font-bold text-gray-900 mt-0.5">{{ $manuscript->journal->title ?? 'N/A' }}</h4>
                                </div>
                                <div>
                                    <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Article Title</span>
                                    <h3 class="text-xl font-bold text-gray-900 mt-0.5">{{ $manuscript->title }}</h3>
                                </div>
                                <div>
                                    <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Abstract</span>
                                    <p class="text-sm text-gray-700 mt-1 leading-relaxed text-justify">
                                        {{ $manuscript->abstract ?? 'No abstract provided for this manuscript.' }}
                                    </p>
                                </div>

                                <div>
                                    <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider block mb-0.5">Review Type</span>
                                    <span class="text-xs font-semibold text-gray-800">
                                        {{ $pivotData->review_type ?? 'Single Blind Review' }}
                                    </span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                    <div>
                                        <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider block mb-0.5">Date Invited</span>
                                        <span class="text-xs font-semibold text-gray-800">
                                            {{ isset($pivotData->date_invited) ? \Carbon\Carbon::parse($pivotData->date_invited)->format('M j, Y') : (isset($pivotData->created_at) ? \Carbon\Carbon::parse($pivotData->created_at)->format('M j, Y') : $manuscript->created_at->format('M j, Y')) }}
                                        </span>
                                    </div>
                                    <div>
                                        <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider block mb-0.5">Response Due Date</span>
                                        <span class="text-xs font-semibold text-gray-800">
                                            {{ isset($pivotData->response_due_date) ? \Carbon\Carbon::parse($pivotData->response_due_date)->format('M j, Y') : 'N/A' }}
                                        </span>
                                    </div>
                                    <div>
                                        <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider block mb-0.5">Review Due Date</span>
                                        <span class="text-xs font-semibold text-gray-800">
                                            {{ isset($pivotData->review_due_date) ? \Carbon\Carbon::parse($pivotData->review_due_date)->format('M j, Y') : 'N/A' }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- 2. REVIEW FILES SECTION -->
                            <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                                <div class="border-b pb-3">
                                    <h3 class="text-lg font-bold text-gray-900">Review Files</h3>
                                    <p class="text-xs text-gray-500">Files to be reviewed.</p>
                                </div>

                                <div class="space-y-3">
                                    @forelse($manuscript->files as $file)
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
                                                        <span class="px-2 py-0.5 text-[10px] font-bold bg-gray-200 text-gray-700 rounded uppercase">
                                                            {{ str_replace('_', ' ', $file->file_type) }}
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="flex items-center space-x-4">
                                                <a href="{{ route('manuscripts.preview', [$manuscript->id, $file->id]) }}" class="text-gray-400 hover:text-indigo-600 transition" title="Preview File">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                </a>
                                                <a href="{{ Storage::url($file->file_path) }}" target="_blank" class="text-gray-400 hover:text-gray-600 transition" title="Download File">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                                </a>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed">
                                            No review files available.
                                        </div>
                                    @endforelse
                                </div>
                            </div>

                        </div>

                        <!-- RIGHT COLUMN: Decision & Actions Buttons -->
                        <div class="space-y-4">
                            <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 sticky top-6">
                                <h3 class="text-lg font-bold text-gray-900 border-b pb-3">Decision & Actions</h3>
                                
                                @php
                                    $isResponded = isset($pivotData) && $pivotData->status !== 'invited';
                                    $isAccepted = $isResponded && $pivotData->status === 'in_progress';
                                @endphp

                                <!-- 1. Accept Button -->
                                <button @if($isResponded) disabled @else type="submit" name="decision" value="accept" @endif class="w-full flex items-center justify-center space-x-2 py-3 px-4 border border-emerald-600 {{ $isResponded ? 'bg-emerald-50 text-emerald-400 border-emerald-300 opacity-60 cursor-not-allowed' : 'text-emerald-700 bg-white hover:bg-emerald-50' }} rounded-xl font-bold text-sm shadow-sm transition">
                                    <svg class="w-5 h-5 {{ $isResponded ? 'text-emerald-400' : 'text-emerald-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>Accept Review</span>
                                </button>

                                <!-- 2. Decline Button -->
                                <button @if($isResponded) disabled @else type="submit" name="decision" value="decline" @endif class="w-full flex items-center justify-center space-x-2 py-3 px-4 {{ $isResponded ? 'bg-red-200 text-white opacity-60 cursor-not-allowed' : 'bg-red-400 hover:bg-red-500 text-white' }} rounded-xl font-bold text-sm shadow-sm transition">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>Decline Request</span>
                                </button>

                                <!-- Response Status Banner -->
                                @if($isResponded)
                                    @if($isAccepted)
                                        <div class="bg-emerald-50 border border-emerald-200 p-4 rounded-xl space-y-2 text-center mt-4">
                                            <span class="px-3 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-800 uppercase">
                                                Invitation Accepted
                                            </span>
                                            <p class="text-xs text-emerald-700 mt-2">You have accepted this review invitation. Please proceed with your evaluation.</p>
                                        </div>
                                    @else
                                        <div class="bg-red-50 border border-red-200 p-4 rounded-xl space-y-2 text-center mt-4">
                                            <span class="px-3 py-1 text-xs font-bold rounded-full bg-red-100 text-red-800 uppercase">
                                                Invitation Declined
                                            </span>
                                            <p class="text-xs text-red-700 mt-2">You have declined this review invitation.</p>
                                        </div>
                                    @endif
                                @endif
                            </div>
                        </div>

                    </div>

                </form>
            @endif

        </div>
    </div>
</x-app-layout>