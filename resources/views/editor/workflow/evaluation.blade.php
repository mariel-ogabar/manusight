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

            <x-round-tabs :manuscript="$manuscript" :stage="$stage" :round="$round" />
            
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
                    
                    <!-- FILES FOR REVIEW (Naka-filter sa round_assigned) -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Files for Review</h3>
                            <p class="text-xs text-gray-500">The specific files evaluated during Review Round {{ $round }}.</p>
                        </div>

                        <div class="space-y-3">
                            @forelse($manuscript->files->where('is_selected', true)->where('round_assigned', $round) as $file)
                                <div class="p-4 border border-gray-200 rounded-xl flex items-center justify-between bg-gray-50/50 hover:bg-gray-50 transition">
                                    <div class="flex items-center space-x-3">
                                        <div class="text-blue-600 bg-blue-50 p-2.5 rounded-lg">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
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
                                    No files found for Review Round {{ $round }}.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- REVIEWER REPORTS (Naka-filter sa round) -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-6">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Reviewer Reports & Assessments</h3>
                            <p class="text-xs text-gray-500">Reviewer evaluations and comments for Review Round {{ $round }}.</p>
                        </div>

                        <div class="space-y-4">
                            @forelse($roundReviews as $review)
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
                                <p class="text-sm text-gray-500 text-center py-6 border border-dashed rounded-xl bg-gray-50">No reviews submitted yet for Review Round {{ $round }}.</p>
                            @endforelse
                        </div>
                    </div>

                </div>

                <!-- RIGHT COLUMN: Recommendation Form -->
                <div class="lg:col-span-1">
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 sticky top-6">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Decision Recommendation</h3>
                            <p class="text-xs text-gray-500">Submit your recommendation to the Editor-in-Chief.</p>
                        </div>
                        
                        <form action="{{ route('editor.manuscripts.recommendation', $manuscript) }}" method="POST" class="space-y-4">
                            @csrf

                            <input type="hidden" name="feedback_stage" value="editor_recommendation">
                            <input type="hidden" name="round" value="{{ $round }}">

                            @if($isAcceptedForProduction)
                                <div class="bg-emerald-50 border border-emerald-200 p-4 rounded-xl space-y-2 text-center mt-2">
                                    <p class="text-xs text-emerald-700">✓ This manuscript has already been accepted for production. Submissions are now closed.</p>
                                </div>
                            @endif

                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-2">Decision *</label>
                                <select name="editor_recommendation" class="w-full rounded-xl border-gray-300 text-sm {{ $isEditorSubmitted ? 'bg-gray-100 text-gray-500 cursor-not-allowed' : '' }}" {{ $isEditorSubmitted ? 'disabled' : 'required' }}>
                                    <option value="">Select Recommendation</option>
                                    <option value="accept" {{ ($isEditorSubmitted && $existingEditorFeedback->recommendation == 'accept') ? 'selected' : '' }}>Accept</option>
                                    <option value="minor_revision" {{ ($isEditorSubmitted && $existingEditorFeedback->recommendation == 'minor_revision') ? 'selected' : '' }}>Minor Revision</option>
                                    <option value="major_revision" {{ ($isEditorSubmitted && $existingEditorFeedback->recommendation == 'major_revision') ? 'selected' : '' }}>Major Revision</option>
                                    <option value="decline" {{ ($isEditorSubmitted && $existingEditorFeedback->recommendation == 'decline') ? 'selected' : '' }}>Decline</option>
                                </select>
                                @if($isEditorSubmitted && $existingEditorFeedback)
                                    <input type="hidden" name="editor_recommendation" value="{{ $existingEditorFeedback->recommendation }}">
                                @endif
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-2">Summary / Notes for EIC *</label>
                                <textarea name="editor_comments" rows="6" class="w-full rounded-xl border-gray-300 text-sm" placeholder="Provide your justification here..." {{ $isEditorSubmitted ? 'disabled' : 'required' }}>{{ $isEditorSubmitted ? $existingEditorFeedback->remarks : '' }}</textarea>
                                @if($isEditorSubmitted && $existingEditorFeedback)
                                    <input type="hidden" name="editor_comments" value="{{ $existingEditorFeedback->remarks }}">
                                @endif
                            </div>


                            <div class="pt-2">
                                @if($isAcceptedForProduction)
                                    <button type="button" disabled class="w-full py-2.5 px-4 bg-gray-200 text-gray-400 rounded-xl font-bold text-sm cursor-not-allowed transition">
                                        Submit Recommendation
                                    </button>
                                @elseif(!$isEditorSubmitted)
                                    <button type="submit" class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-bold text-sm shadow-md transition">
                                        Submit Recommendation
                                    </button>
                                @else
                                    <div class="bg-emerald-50 border border-emerald-200 p-4 rounded-xl space-y-2 text-center mt-2">
                                        <span class="px-3 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-800 uppercase">
                                            Submitted Successfully
                                        </span>
                                        <p class="text-xs text-emerald-700 mt-2">Recommendation successfully submitted for Round {{ $round }}.</p>
                                    </div>
                                @endif
                        
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>
</x-app-layout>