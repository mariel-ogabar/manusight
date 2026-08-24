<x-app-layout>
    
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

    <div class="py-6 px-4 sm:px-6 max-w-[1200px] mx-auto w-full font-sans text-xs space-y-6">
        
        <!-- Top Dark Hero Header Card -->
        <div class="bg-[#0F2557] text-white rounded-2xl p-6 relative overflow-hidden shadow-sm space-y-4">
            
            <!-- Back Button & Title Row -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <a href="{{ route('editor.manuscripts.index') }}" class="mt-1 text-blue-200 hover:text-white transition">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    </a>
                    <div>
                        <h1 class="text-lg font-bold text-white leading-snug">{{ $manuscript->title }}</h1>
                        <div class="flex flex-wrap items-center gap-y-1 gap-x-4 text-[11px] text-blue-200/80 mt-2 font-medium">
                            <span class="font-mono bg-white/10 px-2 py-0.5 rounded text-white">{{ $manuscript->reference_no }}</span>
                            <span>{{ $manuscript->category->name ?? ($manuscript->journal->title ?? 'General Field') }}</span>
                            <span class="flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                {{ ucwords(str_replace('_', ' ', is_object($manuscript->stage) ? $manuscript->stage->value : $manuscript->stage)) }}
                            </span>
                            <span>Submitted: {{ $manuscript->created_at->format('M j, Y') }}</span>
                            <span>Updated: {{ $manuscript->updated_at ? $manuscript->updated_at->format('M j, Y') : $manuscript->created_at->format('M j, Y') }}</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 bg-white/10 px-3 py-1.5 rounded-xl self-start md:self-auto text-xs text-blue-100 font-medium">
                    <svg class="w-4 h-4 text-blue-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    <span>{{ isset($manuscript->reviewers) ? count($manuscript->reviewers) : 2 }} reviewers</span>
                </div>
            </div>

            <!-- Quick Manuscript Switcher Tabs -->
            @if(isset($assignedManuscriptsList) && count($assignedManuscriptsList) > 0)
                <div class="flex items-center gap-2 overflow-x-auto pt-2 pb-1 scrollbar-thin">
                    @foreach($assignedManuscriptsList as $item)
                        <a href="{{ route('editor.manuscripts.stage', [$item->id, 'editor_recommendation']) }}" class="px-3 py-1.5 rounded-lg text-xs font-mono font-semibold transition whitespace-nowrap {{ $item->id == $manuscript->id ? 'bg-white text-[#0F2557] shadow-sm' : 'bg-white/10 text-blue-200 hover:bg-white/20 hover:text-white' }}">
                            {{ $item->reference_no }}
                        </a>
                    @endforeach
                </div>
            @endif

        </div>

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-xl text-xs">
                {{ session('error') }}
            </div>
        @endif

        <!-- Split View: Manuscript Content & Reviewer Comments -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            
            <!-- Left Pane: Manuscript Content -->
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm flex flex-col h-[600px] overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
                    <h2 class="font-bold text-gray-900 text-xs uppercase tracking-wider">Manuscript Content</h2>
                    <span class="text-[11px] text-gray-400 italic">Click section to highlight</span>
                </div>
                
                <div class="p-6 overflow-y-auto space-y-6 text-gray-700 text-xs leading-relaxed select-text flex-1">
                    <div>
                        <h3 class="font-bold text-gray-400 uppercase tracking-wider text-[10px] mb-2">Abstract</h3>
                        <p>{{ $manuscript->abstract ?? 'This study examines the role of digital archiving technologies in preserving endangered indigenous languages across Southeast Asia. Drawing on fieldwork conducted across three communities in the Philippines, we document the effectiveness of multimodal digital repositories in sustaining linguistic heritage and enabling intergenerational transmission among youth populations aged 12–25.' }}</p>
                    </div>

                    <div>
                        <h3 class="font-bold text-gray-900 text-xs mb-2">Attached Files</h3>
                        @forelse($manuscript->files->where('is_selected', true) as $file)
                            <div class="p-3 border border-gray-200 rounded-xl flex items-center justify-between bg-gray-50 mb-2">
                                <div class="flex items-center space-x-2">
                                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                    <span class="font-semibold text-gray-900 text-xs">{{ $file->original_name ?: basename($file->file_path) }}</span>
                                </div>
                                <a href="{{ Storage::url($file->file_path) }}" target="_blank" class="text-indigo-600 hover:underline font-bold text-xs">Download</a>
                            </div>
                        @empty
                            <p class="text-gray-400 italic">No primary files selected for this round.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Right Pane: Reviewer Comments -->
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm flex flex-col h-[600px] overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
                    <h2 class="font-bold text-gray-900 text-xs uppercase tracking-wider">Reviewer Comments</h2>
                    
                    <div class="flex items-center gap-3 text-[11px] text-gray-500 font-medium">
                        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-rose-500"></span>Major</span>
                        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-amber-400"></span>Minor</span>
                        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-500"></span>Positive</span>
                    </div>
                </div>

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
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-12 text-gray-400 italic">No reviews submitted yet.</div>
                    @endforelse
                </div>
            </div>

        </div>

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

    </div>
</x-app-layout>