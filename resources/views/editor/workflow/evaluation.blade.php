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

    <div class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto w-full font-sans text-xs space-y-6">
       
        <div class="space-y-2 text-left">
            <a href="{{ route('editor.dashboard') }}" class="inline-flex items-center text-xs font-semibold text-gray-500 hover:text-[#11244E] transition-colors">
                ← Back to Dashboard
            </a>
        </div>

        <div class="space-y-6">

            <!-- ================= EDITOR TRACKER ================= -->
            <x-editor-tracker :manuscript="$manuscript" :viewingStage="$stage ?? 'editor_recommendation'" />
            <!-- ================= END TRACKER ================= -->

            <x-round-tabs :manuscript="$manuscript" :stage="$stage" :round="$round" />
           
            @if(session('success'))
                <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-2xl flex items-center space-x-3 text-emerald-800 text-xs font-semibold shadow-xs">
                    <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if(session('error'))
                <div class="p-4 bg-red-50 border border-red-200 rounded-2xl flex items-center space-x-3 text-red-800 text-xs font-semibold shadow-xs">
                    <svg class="w-5 h-5 text-red-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            <!-- FORM WRAPPER PARA SA BUONG EVALUATION -->
            <form action="{{ route('editor.manuscripts.recommendation', $manuscript) }}" method="POST" class="space-y-6">
                @csrf
                <input type="hidden" name="feedback_stage" value="editor_recommendation">
                <input type="hidden" name="round" value="{{ $round }}">

                @if ($errors->any())
                    <div class="p-4 bg-red-50 border border-red-200 rounded-2xl text-red-700 text-xs font-medium space-y-1">
                        <p class="font-bold">Please fix the following errors before proceeding:</p>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- EQUAL SPLIT COLUMNS LAYOUT (50/50 Width) -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
                   
                    <!-- LEFT COLUMN: Files for Review & Reference Panel -->
                    <div class="space-y-6 flex flex-col">
                       
                        <!-- FILES FOR REVIEW -->
                        <div class="bg-white p-6 shadow sm:rounded-2xl border border-gray-200 space-y-4 border-l-4 border-l-[#11244E]">
                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Files for Review</h3>
                                <p class="text-xs text-gray-500">The specific files evaluated during Review Round {{ $round }}.</p>
                            </div>

                            <div class="space-y-3 pt-2">
                                @forelse($manuscript->files->where('is_selected', true)->where('round_assigned', $round) as $file)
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
                                                        {{ $file->originalname ?: basename($file->file_path) }}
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
                                        <div class="flex items-center space-x-3 flex-shrink-0">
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
                                    <div class="p-6 text-center text-xs text-gray-400 font-medium bg-gray-50/50 rounded-2xl border border-dashed border-gray-200">
                                        No files found for Review Round {{ $round }}.
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        <!-- Reviewer Reports -->
                        <div class="bg-white p-6 shadow sm:rounded-2xl border border-gray-200 space-y-4 flex-1 flex flex-col border-l-4 border-l-[#11244E]">
                            <div class="border-b pb-3 shrink-0">
                                <h3 class="text-lg font-bold text-gray-900">Reviewer Reports</h3>
                                <p class="text-xs text-gray-500">Reviewers' comments and decision recommendation.</p>
                            </div>

                            <div class="space-y-4 pt-2 overflow-y-auto flex-1 pr-1">
                                @forelse($roundReviews as $review)
                                    @php
                                        $hasAnnotations = false;
                                        if ($targetFile) {
                                            $hasAnnotations = App\Models\ManuscriptAnnotation::where('manuscript_id', $manuscript->id)
                                                ->where('manuscript_file_id', $targetFile->id)
                                                ->where('user_id', $review->reviewer_id)
                                                ->exists();
                                        }

                                        $recStatus = $review->recommendation ?? '';
                                        $recBadgeColor = match(strtolower($recStatus)) {
                                            'accept' => 'bg-emerald-100 text-emerald-800',
                                            'minor_revision' => 'bg-purple-100 text-purple-800',
                                            'major_revision' => 'bg-orange-100 text-orange-800',
                                            'decline' => 'bg-red-100 text-red-800',
                                            default => 'bg-gray-100 text-gray-600'
                                        };
                                    @endphp

                                    <div class="p-4 border border-gray-200/80 rounded-2xl space-y-3 bg-white hover:bg-gray-50/50 transition shadow-xs">
                                        <div class="flex justify-between items-center border-b pb-2">
                                            <span class="font-bold text-gray-900 text-xs">
                                                {{ $review->reviewer->name ?? (($review->reviewer->first_name ?? '') . ' ' . ($review->reviewer->last_name ?? '')) }}
                                            </span>
                                            <span class="px-2.5 py-1 text-[10px] font-semibold rounded-full uppercase {{ $recBadgeColor }}">
                                                {{ str_replace('_', ' ', $review->recommendation) }}
                                            </span>
                                        </div>

                                        @if($targetFile && $hasAnnotations)
                                            <div>
                                                <a href="{{ route('manuscripts.annotate', [$manuscript->id, $targetFile->id]) }}?reviewer_id={{ $review->reviewer_id }}" class="text-xs font-semibold text-[#11244E] hover:underline inline-flex items-center gap-1">
                                                    🔍 View Reviewer's Annotations
                                                </a>
                                            </div>
                                        @endif

                                        <div class="bg-amber-50 p-3 rounded-xl border border-amber-200/60">
                                            <span class="text-[10px] font-bold text-amber-900 uppercase block mb-1">Comments to Editor:</span>
                                            <p class="text-xs text-amber-800 select-all font-medium">{{ $review->comments_to_editor ?: 'None' }}</p>
                                        </div>
                                       
                                        <div class="bg-amber-50 p-3 rounded-xl border border-amber-200/60">
                                            <span class="text-[10px] font-bold text-amber-900 uppercase block mb-1">Comments to Author:</span>
                                            <div class="text-xs text-amber-800 max-h-32 overflow-y-auto select-all font-medium">
                                                {{ $review->comments_to_author_and_editor ?: 'No comments provided.' }}
                                            </div>
                                        </div>

                                        @if(method_exists($review, 'attachments') && $review->attachments->count() > 0)
                                            <div class="mt-3 pt-3 border-t border-gray-100 space-y-2">
                                                <span class="text-[10px] font-bold text-gray-500 uppercase block">Reviewer Attachments:</span>
                                                <div class="space-y-2">
                                                    @foreach($review->attachments as $att)
                                                        <div class="p-3 border border-gray-200/80 rounded-xl flex items-center justify-between bg-white shadow-xs">
                                                            <div class="flex items-center space-x-2.5 min-w-0">
                                                                <div class="text-gray-400 flex-shrink-0">
                                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                                                </div>
                                                                <span class="font-bold text-gray-900 text-xs break-all">{{ $att->originalname ?: basename($att->file_path) }}</span>
                                                            </div>

                                                            <div class="flex items-center space-x-3 flex-shrink-0">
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
                                    <div class="p-6 text-center text-xs text-gray-400 font-medium bg-gray-50/50 rounded-2xl border border-dashed border-gray-200">
                                        No reviewer reports submitted yet.
                                    </div>
                                @endforelse
                            </div>
                        </div>

                    </div>

                    <!-- RIGHT COLUMN: Decision Field & Large Text Editor Box -->
                    <div class="space-y-6">
                        <div class="bg-white p-6 shadow sm:rounded-2xl border border-gray-200 space-y-4 sticky top-6">
                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Decision Recommendation</h3>
                                <p class="text-xs text-gray-500">Submit your decision recommendation. Consolidate reviewers' comments. Draft Decision Letter.</p>
                            </div>

                            @if($isAcceptedForProduction)
                                <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-2xl flex items-center space-x-3 text-emerald-800 text-xs font-semibold shadow-xs">
                                    <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>This manuscript has already been accepted for production.</span>
                                </div>
                            @endif

                            <!-- Decision Field Dropdown -->
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Editorial Recommendation *</label>
                                <select name="editor_recommendation" class="w-full rounded-xl border-gray-200 shadow-xs focus:border-[#11244E] focus:ring-[#11244E] text-xs outline-none bg-white py-2.5 {{ $isEditorSubmitted ? 'bg-gray-100 text-gray-500 cursor-not-allowed' : '' }}" {{ $isEditorSubmitted ? 'disabled' : 'required' }}>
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

                            <!-- Dynamic Height Textarea (Auto-resize without scrollbar) -->
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Decision Letter Recommendation *</label>
                                <textarea name="editor_comments" rows="3" oninput="this.style.height = ''; this.style.height = this.scrollHeight + 'px'" class="w-full rounded-xl border-gray-200 shadow-xs focus:border-[#11244E] focus:ring-[#11244E] text-xs outline-none p-3 bg-white leading-relaxed font-mono resize-none overflow-hidden" {{ $isEditorSubmitted ? 'disabled' : 'required' }}>{{ $isEditorSubmitted ? $existingEditorFeedback->remarks : '' }}</textarea>
                                @if($isEditorSubmitted && $existingEditorFeedback)
                                    <input type="hidden" name="editor_comments" value="{{ $existingEditorFeedback->remarks }}">
                                @endif
                            </div>

                            <!-- Action Button -->
                            <div class="pt-2">
                                @if($isAcceptedForProduction)
                                    <button type="button" disabled class="w-full py-2.5 px-6 bg-gray-200 text-gray-400 rounded-xl text-xs font-bold shadow-none cursor-not-allowed">
                                        Submit Decision Recommendation
                                    </button>
                                @elseif(!$isEditorSubmitted)
                                    <button type="submit" class="w-full py-2.5 px-6 bg-[#11244E] hover:bg-[#1E386B] text-white rounded-xl text-xs font-bold shadow transition flex items-center justify-center gap-1.5 cursor-pointer">
                                        Submit Decision Recommendation
                                    </button>
                                @else
                                    <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-2xl text-center space-y-1">
                                        <span class="inline-block px-2.5 py-1 text-[10px] font-bold rounded-full bg-emerald-100 text-emerald-800 uppercase">
                                            Submitted Successfully
                                        </span>
                                        <p class="text-xs text-emerald-700 font-medium">Recommendation successfully submitted for Round {{ $round }}.</p>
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

<script>
    // Awtomatikong mag-a-adjust ang height ng textarea kapag nag-load o nag-type ang user
    window.addEventListener('DOMContentLoaded', () => {
        const textarea = document.querySelector('textarea[name="editor_comments"]');
        if (textarea) {
            textarea.style.height = 'auto';
            textarea.style.height = textarea.scrollHeight + 'px';
        }
    });
</script>