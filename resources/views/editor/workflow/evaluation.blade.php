<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Review Evaluation & Recommendation') }} - {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    @php

        $isAcceptedForProduction = in_array($manuscript->stage, ['production']);

        $existingEditorFeedback = DB::table('editorial_feedbacks')
            ->where('manuscript_id', $manuscript->id)
            ->where('user_id', Auth::id())
            ->where('stage', 'editor_recommendation')
            ->where('round', $round) 
            ->first();
            
        $isEditorSubmitted = $isAcceptedForProduction || !is_null($existingEditorFeedback);

        $roundReviews = $manuscript->reviews->where('round', $round);
    @endphp

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full">
        
        <a href="{{ route('editor.dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>

        <div class="space-y-6">

            <!-- ================= EDITOR TRACKER ================= -->
            <x-editor-tracker :manuscript="$manuscript" :viewingStage="$stage ?? 'editor_recommendation'" />
            <!-- ================= END TRACKER ================= -->

            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-xl text-sm">
                    {{ session('error') }}
                </div>
            @endif

            <!-- TWO-COLUMN LAYOUT -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- LEFT COLUMN: Files for Review & Reviewer Reports (2/3 width) -->
                <div class="lg:col-span-2 space-y-6">
                    
                    <!-- FILES FOR REVIEW -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Files for Review</h3>
                            <p class="text-xs text-gray-500">The specific files evaluated during this peer review round.</p>
                        </div>

<<<<<<< HEAD
                <div class="p-6 overflow-y-auto space-y-6 divide-y divide-gray-100 flex-1">
                    @forelse($manuscript->reviews as $review)
                        <div class="pt-4 first:pt-0 space-y-2">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-full bg-blue-600 text-white font-bold text-[10px]">
                                        {{ $review->reviewer->name ?? (($review->reviewer->first_name ?? '') . ' ' . ($review->reviewer->last_name ?? '')) }} </span>
                                     <!-- BUTTON PARA SA PARTIKULAR NA REVIEWER ANNOTATIONS -->
                                        @if(isset($manuscript->files->first()->id))
                                            <a href="{{ route('manuscripts.annotate', [$manuscript->id, $manuscript->files->first()->id]) }}?reviewer_id={{ $review->reviewer_id }}" class="inline-flex items-center space-x-1 text-xs font-bold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-lg transition">
                                                <span>🔍 View Reviewer's Annotations</span>
                                            </a>
                                        @endif
                                    <span class="text-[11px] text-gray-400">{{ $review->updated_at ? $review->updated_at->format('M j, Y - g:i A') : '' }}</span>
                                </div>
                                @php
                                    $badgeColor = match(strtolower($review->recommendation ?? 'minor')) {
                                        'major', 'major_revision' => 'bg-rose-100 text-rose-700',
                                        'positive', 'accept' => 'bg-emerald-100 text-emerald-700',
                                        default => 'bg-amber-100 text-amber-800'
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider {{ $badgeColor }}">
                                    {{ ucfirst(str_replace('_', ' ', $review->recommendation ?? 'Minor')) }}
                                </span>
                            </div>

                            @if($review->comments_to_editor)
                                <div class="bg-gray-50 p-2.5 rounded-xl border text-xs">
                                    <span class="font-bold text-gray-500 uppercase text-[10px]">Confidential to Editor:</span>
                                    <p class="text-gray-700 mt-0.5">{{ $review->comments_to_editor }}</p>
                                </div>
                            @endif

                            <p class="text-gray-700 text-xs leading-relaxed pl-1">
                                {{ $review->comments_to_author_and_editor ?? $review->comments ?? 'No specific comments provided.' }}
                            </p>

                            @if($review->attachments && $review->attachments->count() > 0)
                                <div class="space-y-1 pt-1">
                                    <span class="font-bold text-gray-400 uppercase text-[10px]">Attachments:</span>
                                    @foreach($review->attachments as $att)
                                        <div class="flex items-center justify-between bg-white p-2 rounded-lg border text-xs">
                                            <span class="font-medium text-gray-800">{{ $att->original_name ?: basename($att->file_path) }}</span>
                                            <a href="{{ Storage::url($att->file_path) }}" target="_blank" class="text-indigo-600 hover:underline font-bold">Download</a>
=======
                        <div class="space-y-3">
                            @forelse($manuscript->files->where('is_selected', true) as $file)
                                <div class="p-4 border border-gray-200 rounded-xl flex items-center justify-between bg-gray-50/50 hover:bg-gray-50 transition">
                                    <div class="flex items-center space-x-3">
                                        <div class="text-blue-600 bg-blue-50 p-2.5 rounded-lg">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
>>>>>>> parent of 9755c40 (Update profile, navigation, and dashboard headers)
                                        </div>
                                        <div>
                                            <div class="flex items-center space-x-2">
                                                <span class="font-semibold text-gray-900 text-sm">{{ $file->original_name ?: basename($file->file_path) }}</span>
                                                <span class="px-2 py-0.5 text-[10px] font-bold bg-blue-100 text-blue-800 rounded uppercase">{{ str_replace('_', ' ', $file->file_type) }}</span>
                                            </div>
                                            <p class="text-xs text-gray-500 mt-0.5">
                                                📅 Uploaded: {{ $file->created_at->format('n/j/Y') }} &nbsp;|&nbsp; v{{ $file->version ?? 1 }}
                                            </p>
                                        </div>
                                    </div>
                                    <div>
                                        <a href="{{ Storage::url($file->file_path) }}" target="_blank" class="inline-flex items-center space-x-1 text-indigo-600 hover:text-indigo-900 font-semibold bg-indigo-50 hover:bg-indigo-100 px-3 py-2 rounded-lg text-xs transition">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            Download
                                        </a>
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed">
                                    No files found for review.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- REVIEWER REPORTS -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-6">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Reviewer Reports & Assessments</h3>
                            <p class="text-xs text-gray-500">Reviewer evaluations and comments.</p>
                        </div>

                        <div class="space-y-4">
                            @forelse($manuscript->reviews as $review)
                                <div class="p-5 border border-gray-200 rounded-xl space-y-4 bg-gray-50/50">
                                    <div class="flex justify-between items-center border-b pb-2">
                                        <span class="font-bold text-gray-900 text-sm">
                                            Reviewer: {{ $review->reviewer->name ?? (($review->reviewer->first_name ?? '') . ' ' . ($review->reviewer->last_name ?? '')) }}
                                        </span>
                                        <span class="px-3 py-1 text-xs font-bold uppercase rounded-md bg-indigo-50 text-indigo-700">
                                            {{ str_replace('_', ' ', $review->recommendation) }}
                                        </span>
                                    </div>

                                    <!-- Comments to Editor (Confidential) -->
                                    <div>
                                        <h4 class="text-xs font-bold text-gray-500 uppercase">Comments to Editor (Confidential)</h4>
                                        <p class="text-sm text-gray-800 bg-white p-3 rounded-xl border mt-1">{{ $review->comments_to_editor ?? 'No confidential comments provided.' }}</p>
                                    </div>

                                    <!-- Comments to Author and Editor -->
                                    <div>
                                        <h4 class="text-xs font-bold text-gray-500 uppercase">Comments to Author and Editor</h4>
                                        <p class="text-sm text-gray-800 bg-white p-3 rounded-xl border mt-1">{{ $review->comments_to_author_and_editor ?? 'No comments provided.' }}</p>
                                    </div>

                                    <!-- Reviewer Attachments -->
                                    @if($review->attachments && $review->attachments->count() > 0)
                                        <div class="space-y-2 pt-2">
                                            <h4 class="text-xs font-bold text-gray-500 uppercase">Reviewer Attachments</h4>
                                            <div class="space-y-2">
                                                @foreach($review->attachments as $att)
                                                    <div class="flex items-center justify-between bg-white p-3 rounded-xl border text-sm shadow-sm">
                                                        <div class="flex items-center space-x-2">
                                                            <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                                            <span class="font-medium text-gray-800 text-xs">{{ $att->original_name ?: basename($att->file_path) }}</span>
                                                        </div>
                                                        <div class="flex items-center space-x-3">
                                                            <a href="{{ route('reviewer.attachment.preview', $att->id) }}" target="_blank" class="text-gray-400 hover:text-indigo-600 font-semibold text-xs" title="Preview">Preview</a>
                                                            <a href="{{ Storage::url($att->file_path) }}" target="_blank" class="text-indigo-600 hover:underline font-bold text-xs">Download</a>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <p class="text-sm text-gray-500 text-center py-6 border border-dashed rounded-xl bg-gray-50">No reviews submitted yet.</p>
                            @endforelse
                        </div>
                    </div>

                </div>

                <!-- RIGHT COLUMN: Recommendation Form (1/3 width) -->
                <div class="lg:col-span-1">
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 sticky top-6">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Decision Recommendation</h3>
                            <p class="text-xs text-gray-500">Submit your recommendation to the Editor-in-Chief.</p>
                        </div>
                        
                        <form action="{{ route('editor.manuscripts.recommendation', $manuscript) }}" method="POST" class="space-y-4">
                            @csrf

                            <input type="hidden" name="feedback_stage" value="editor_recommendation">

                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-2">Decision *</label>
                                <select name="editor_recommendation" class="w-full rounded-xl border-gray-300 text-sm" {{ $isEditorSubmitted ? 'disabled' : 'required' }}>
                                    <option value="">Select Recommendation</option>
                                    <option value="accept" {{ ($isEditorSubmitted && $existingEditorFeedback->recommendation == 'accept') ? 'selected' : '' }}>Accept</option>
                                    <option value="minor_revision" {{ ($isEditorSubmitted && $existingEditorFeedback->recommendation == 'minor_revision') ? 'selected' : '' }}>Minor Revision</option>
                                    <option value="major_revision" {{ ($isEditorSubmitted && $existingEditorFeedback->recommendation == 'major_revision') ? 'selected' : '' }}>Major Revision</option>
                                    <option value="decline" {{ ($isEditorSubmitted && $existingEditorFeedback->recommendation == 'decline') ? 'selected' : '' }}>Decline</option>
                                </select>
                                @if($isEditorSubmitted)
                                    <input type="hidden" name="editor_recommendation" value="{{ $existingEditorFeedback->recommendation }}">
                                @endif
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-2">Summary / Notes for EIC *</label>
                                <textarea name="editor_comments" rows="6" class="w-full rounded-xl border-gray-300 text-sm" placeholder="Provide your justification here..." {{ $isEditorSubmitted ? 'disabled' : 'required' }}>{{ $isEditorSubmitted ? $existingEditorFeedback->remarks : '' }}</textarea>
                                @if($isEditorSubmitted)
                                    <input type="hidden" name="editor_comments" value="{{ $existingEditorFeedback->remarks }}">
                                @endif
                            </div>

                            @if(!$isEditorSubmitted)
                                <div class="pt-2">
                                    <button type="submit" class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-bold text-sm shadow-md transition">
                                        Submit to EIC
                                    </button>
                                </div>
                            @else
                                <div class="p-3 bg-emerald-50 text-emerald-800 border border-emerald-200 rounded-xl text-xs font-semibold text-center mt-2">
                                    ✓ Recommendation successfully submitted.
                                </div>
                            @endif
                        </form>
                    </div>
                </div>

            </div>
        </div>
<<<<<<< HEAD

        <!-- Submit Recommendation Form Section -->
        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 space-y-6">
            <div class="flex items-center gap-2 border-b border-gray-100 pb-3">
                <svg class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                <h2 class="font-bold text-gray-900 text-xs uppercase tracking-wider">Submit Recommendation <span class="text-gray-400 font-mono font-normal ml-1">for {{ $manuscript->reference_no }}</span></h2>
            </div>

            <form action="{{ route('editor.manuscripts.recommendation', $manuscript) }}" method="POST" class="space-y-6">
                @csrf
                <input type="hidden" name="feedback_stage" value="editor_recommendation">

                <!-- Interactive Recommendation Option Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    
                    <!-- Accept Option -->
                    <label class="relative flex flex-col items-center justify-center p-4 bg-white border-2 border-gray-200 rounded-xl cursor-pointer hover:border-blue-500 transition group has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50/30 shadow-sm">
                        <input type="radio" name="editor_recommendation" value="accept" class="peer sr-only" {{ $isEditorSubmitted ? 'disabled' : 'required' }} {{ ($isEditorSubmitted && $existingEditorFeedback?->recommendation == 'accept') ? 'checked' : '' }}>
                        <svg class="w-5 h-5 text-gray-400 group-hover:text-blue-600 peer-checked:text-blue-600 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span class="font-bold text-gray-700 text-xs peer-checked:text-blue-900">Accept</span>
                        <div class="absolute top-3 right-3 w-4 h-4 rounded-full border-2 border-gray-300 peer-checked:border-blue-600 peer-checked:bg-blue-600 flex items-center justify-center">
                            <div class="w-1.5 h-1.5 rounded-full bg-white opacity-0 peer-checked:opacity-100"></div>
                        </div>
                    </label>

                    <!-- Revision Option -->
                    <label class="relative flex flex-col items-center justify-center p-4 bg-white border-2 border-gray-200 rounded-xl cursor-pointer hover:border-blue-500 transition group has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50/30 shadow-sm">
                        <input type="radio" name="editor_recommendation" value="major_revision" class="peer sr-only" {{ $isEditorSubmitted ? 'disabled' : 'required' }} {{ ($isEditorSubmitted && in_array($existingEditorFeedback?->recommendation, ['major_revision', 'minor_revision'])) ? 'checked' : '' }}>
                        <svg class="w-5 h-5 text-gray-400 group-hover:text-blue-600 peer-checked:text-blue-600 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span class="font-bold text-gray-700 text-xs peer-checked:text-blue-900">Revision (Major/Minor)</span>
                        <div class="absolute top-3 right-3 w-4 h-4 rounded-full border-2 border-gray-300 peer-checked:border-blue-600 peer-checked:bg-blue-600 flex items-center justify-center">
                            <div class="w-1.5 h-1.5 rounded-full bg-white opacity-0 peer-checked:opacity-100"></div>
                        </div>
                    </label>

                    <!-- Reject Option -->
                    <label class="relative flex flex-col items-center justify-center p-4 bg-white border-2 border-gray-200 rounded-xl cursor-pointer hover:border-blue-500 transition group has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50/30 shadow-sm">
                        <input type="radio" name="editor_recommendation" value="decline" class="peer sr-only" {{ $isEditorSubmitted ? 'disabled' : 'required' }} {{ ($isEditorSubmitted && $existingEditorFeedback?->recommendation == 'decline') ? 'checked' : '' }}>
                        <svg class="w-5 h-5 text-gray-400 group-hover:text-blue-600 peer-checked:text-blue-600 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span class="font-bold text-gray-700 text-xs peer-checked:text-blue-900">Reject</span>
                        <div class="absolute top-3 right-3 w-4 h-4 rounded-full border-2 border-gray-300 peer-checked:border-blue-600 peer-checked:bg-blue-600 flex items-center justify-center">
                            <div class="w-1.5 h-1.5 rounded-full bg-white opacity-0 peer-checked:opacity-100"></div>
                        </div>
                    </label>

                </div>

                @if($isEditorSubmitted)
                    <input type="hidden" name="editor_recommendation" value="{{ $existingEditorFeedback?->recommendation }}">
                @endif

                <!-- Recommendation Rationale Textarea -->
                <div class="space-y-1.5">
                    <label class="block font-bold text-gray-700 text-xs">Recommendation Rationale <span class="text-rose-500">*</span></label>
                    <textarea name="editor_comments" rows="4" placeholder="Summarize the reviewer feedback for {{ $manuscript->reference_no }} and explain your editorial assessment..." class="w-full bg-white border border-gray-200 text-gray-900 text-xs rounded-xl p-3 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition shadow-sm resize-none" {{ $isEditorSubmitted ? 'disabled' : 'required' }}>{{ $isEditorSubmitted ? $existingEditorFeedback?->remarks : old('editor_comments') }}</textarea>
                    @if($isEditorSubmitted)
                        <input type="hidden" name="editor_comments" value="{{ $existingEditorFeedback?->remarks }}">
                    @endif
                </div>

                <!-- Form Footer Actions -->
                <div class="flex items-center justify-end gap-3 pt-2">
                    <a href="{{ route('editor.manuscripts.index') }}" class="px-5 py-2.5 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition shadow-sm">
                        Back to Manuscripts
                    </a>
                    @if(!$isEditorSubmitted)
                        <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2.5 text-xs font-semibold text-white bg-[#11244E] hover:bg-[#1d356c] rounded-xl transition shadow-sm">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                            Submit Recommendation
                        </button>
                    @else
                        <div class="px-4 py-2 bg-emerald-50 text-emerald-800 border border-emerald-200 rounded-xl text-xs font-semibold">
                            ✓ Recommendation successfully submitted.
                        </div>
                    @endif
                </div>
            </form>
        </div>

=======
>>>>>>> parent of 9755c40 (Update profile, navigation, and dashboard headers)
    </div>
</x-app-layout>