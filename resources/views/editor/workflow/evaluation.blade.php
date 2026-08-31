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
        $targetFile = $manuscript->files->where('round_assigned', $round)->where('file_type', 'manuscript')->first() 
            ?? $manuscript->files->where('file_type', 'manuscript')->first() 
            ?? $manuscript->files->first();
    @endphp

    <div class="py-6 px-4 sm:px-6 max-w-[1400px] mx-auto w-full">
        
        <a href="{{ route('editor.journals.manuscripts', $manuscript->journal_id) }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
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

            <!-- FORM WRAPPER PARA SA BUONG EVALUATION -->
            <form action="{{ route('editor.manuscripts.recommendation', $manuscript) }}" method="POST">
                @csrf
                <input type="hidden" name="feedback_stage" value="editor_recommendation">
                <input type="hidden" name="round" value="{{ $round }}">

                <!-- EQUAL SPLIT COLUMNS LAYOUT (50/50 Width) -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    
                    <!-- LEFT COLUMN: Files for Review & Reference Panel -->
                    <div class="space-y-6">
                        
                        <!-- FILES FOR REVIEW -->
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
                                    <div class="p-6 text-center text-sm tex:t-gray-500 bg-gray-50 rounded-lg border border-dashed">
                                        No files found for Review Round {{ $round }}.
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        <!-- Reviewer Reports -->
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 max-h-[60vh] overflow-y-auto">
                            <div class="border-b pb-3">
                                <h3 class="text-base font-bold text-gray-900">Reviewer Reports</h3>
                                <p class="text-xs text-gray-500">Reviewers' comments and decision recommendation.</p>
                            </div>

                            <div class="space-y-4">
                                @forelse($roundReviews as $review)
                                    @php
                                        // 🟢 SURIIN KUNG MAYROONG KAHIT ISANG ANNOTATION ANG REVIEWER NA ITO
                                        $hasAnnotations = false;
                                        if ($targetFile) {
                                            $hasAnnotations = App\Models\ManuscriptAnnotation::where('manuscript_id', $manuscript->id)
                                                ->where('manuscript_file_id', $targetFile->id)
                                                ->where('user_id', $review->reviewer_id)
                                                ->exists();
                                        }
                                    @endphp

                                    <div class="p-4 border border-gray-200 rounded-xl space-y-3 bg-gray-50">
                                        <div class="flex justify-between items-center border-b pb-2">
                                            <span class="font-bold text-gray-900 text-xs">
                                                {{ $review->reviewer->name ?? (($review->reviewer->first_name ?? '') . ' ' . ($review->reviewer->last_name ?? '')) }}
                                            </span>
                                            <span class="px-2.5 py-0.5 text-[10px] font-extrabold uppercase rounded bg-indigo-100 text-indigo-800">
                                                {{ str_replace('_', ' ', $review->recommendation) }}
                                            </span>
                                        </div>

                                        <!-- 🟢 LALABAS LANG KUNG MAY TARGET FILE AT MAY KAHIT ISANG ANNOTATION ANG REVIEWER -->
                                        @if($targetFile && $hasAnnotations)
                                            <div>
                                                <a href="{{ route('manuscripts.annotate', [$manuscript->id, $targetFile->id]) }}?reviewer_id={{ $review->reviewer_id }}" class="text-[11px] font-bold text-indigo-600 hover:underline inline-flex items-center gap-1">
                                                    🔍 View Reviewer's Annotations
                                                </a>
                                            </div>
                                        @endif

                                        <div class="bg-amber-50 p-2.5 rounded-lg border border-amber-100">
                                            <span class="text-[10px] font-bold text-amber-900 uppercase block">Comments to Editor:</span>
                                            <p class="text-xs text-amber-800 mt-0.5 select-all">{{ $review->comments_to_editor ?: 'None' }}</p>
                                        </div>
                                        
                                        <div>
                                            <span class="text-[10px] font-bold text-gray-400 uppercase">Comments to Author:</span>
                                            <div class="bg-white p-2.5 rounded-lg border text-xs text-gray-700 mt-1 max-h-32 overflow-y-auto select-all">
                                                {{ $review->comments_to_author_and_editor ?: 'No comments provided.' }}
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
                                    <p class="text-xs text-gray-500 text-center py-6">No reviewer reports submitted yet.</p>
                                @endforelse
                            </div>
                        </div>

                    </div>

                    <!-- RIGHT COLUMN: Decision Field & Large Text Editor Box -->
                    <div class="space-y-6">
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-6 sticky top-6">
                            <div class="border-b pb-3">
                                <h3 class="text-base font-bold text-gray-900">Decision Recommendation</h3>
                                <p class="text-xs text-gray-500">Submit your decision recommendation. Consolidate reviewers' comments. Draft Decision Letter.</p>
                            </div>

                            @if($isAcceptedForProduction)
                                <div class="bg-emerald-50 border border-emerald-200 p-4 rounded-xl text-center">
                                    <p class="text-xs text-emerald-700">✓ This manuscript has already been accepted for production.</p>
                                </div>
                            @endif

                            <!-- Decision Field Dropdown -->
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-2">Editorial Recommendation *</label>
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

                            <!-- Central Text Editor Box -->
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-2">Decision Letter Recommendation. *</label>
                                <textarea name="editor_comments" rows="14" class="w-full rounded-xl border-gray-300 text-sm focus:ring-indigo-500 focus:border-indigo-500 leading-relaxed font-mono" {{ $isEditorSubmitted ? 'disabled' : 'required' }}>{{ $isEditorSubmitted ? $existingEditorFeedback->remarks : '' }}</textarea>
                                @if($isEditorSubmitted && $existingEditorFeedback)
                                    <input type="hidden" name="editor_comments" value="{{ $existingEditorFeedback->remarks }}">
                                @endif
                            </div>

                            <!-- Action Button -->
                            <div class="pt-4 border-t">
                                @if($isAcceptedForProduction)
                                    <button type="button" disabled class="w-full py-3 px-4 bg-gray-200 text-gray-400 rounded-xl font-bold text-sm cursor-not-allowed">
                                        Submit Decision Recommendation
                                    </button>
                                @elseif(!$isEditorSubmitted)
                                    <button type="submit" class="w-full py-3 px-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-bold text-sm shadow-md transition cursor-pointer">
                                        Submit Decision Recommendation
                                    </button>
                                @else
                                    <div class="bg-emerald-50 border border-emerald-200 p-4 rounded-xl text-center">
                                        <span class="px-3 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-800 uppercase">
                                            Submitted Successfully
                                        </span>
                                        <p class="text-xs text-emerald-700 mt-2">Recommendation successfully submitted for Round {{ $round }}.</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                </div>
            </form>
        </div>
    </div>
</x-app-layout>