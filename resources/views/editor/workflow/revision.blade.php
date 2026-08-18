<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Review Author Revisions') }} - {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    @php
        $reviewFiles = $manuscript->files->where('is_selected', true);
        
        $initialApproval = DB::table('editorial_feedbacks')
            ->where('manuscript_id', $manuscript->id)
            ->where('role_type', 'eic')
            ->where('recommendation', 'approve')
            ->orderBy('created_at', 'desc')
            ->first();

        $revisionFiles = $manuscript->files->where('version', '>', 1);
        
        if ($initialApproval) {
            $revisionFiles = $revisionFiles->where('created_at', '>', $initialApproval->created_at);
        }
        
        // Check for existing feedback submitted by the editor in this stage
        $existingRevisionFeedback = DB::table('editorial_feedbacks')
            ->where('manuscript_id', $manuscript->id)
            ->where('user_id', Auth::id())
            ->where('stage', 'revision_recommendation')
            ->first();
            
        $isRevisionSubmitted = !is_null($existingRevisionFeedback);
    @endphp

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full" x-data="{ openRoundModal: false }">
        
        <a href="{{ route('editor.dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>

        <div class="space-y-6">

            <!-- ================= EDITOR TRACKER ================= -->
            <x-editor-tracker :manuscript="$manuscript" :viewingStage="$stage ?? 'revision'" />
            <!-- ================= END TRACKER ================= -->

            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm">
                    {{ session('success') }}
                </div>
            @endif

            <!-- TWO-COLUMN LAYOUT -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- LEFT COLUMN: Review Files & Submitted Revisions (2/3 width) -->
                <div class="lg:col-span-2 space-y-6">
                    
                    <!-- 1. FILES FOR REVIEW -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Files for Review</h3>
                            <p class="text-xs text-gray-500">The specific files evaluated during this peer review round.</p>
                        </div>

                        <div class="space-y-3">
                            @forelse($reviewFiles as $file)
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
                                    No files found for review.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- 2. SUBMITTED AUTHOR REVISIONS -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Submitted Author Revisions</h3>
                            <p class="text-xs text-gray-500">Carefully review the revised documents submitted by the author before making a decision.</p>
                        </div>
                        
                        @if($revisionFiles->count() > 0)
                            <div class="space-y-3 mt-2">
                                @foreach($revisionFiles as $revFile)
                                    <div class="p-4 border border-gray-200 rounded-xl flex justify-between items-center bg-gray-50/50 hover:bg-gray-50 transition border-l-4 border-l-orange-500">
                                        <div>
                                            <div class="flex items-center space-x-2">
                                                <span class="font-bold text-sm text-gray-900">{{ $revFile->original_name ?: basename($revFile->file_path) }}</span>
                                                <span class="text-[10px] bg-orange-100 text-orange-800 px-2 py-0.5 rounded font-extrabold uppercase tracking-wide">
                                                    {{ str_replace('_', ' ', $revFile->file_type) }} v{{ $revFile->version }}
                                                </span>
                                            </div>
                                            <p class="text-xs text-gray-500 mt-1">📅 Uploaded: {{ $revFile->created_at->format('M j, Y') }}</p>
                                        </div>
                                        <a href="{{ Storage::url($revFile->file_path) }}" target="_blank" class="flex items-center space-x-1 text-indigo-600 hover:text-indigo-800 font-bold px-3 py-2 bg-indigo-50 rounded-lg text-xs transition">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            <span>Download</span>
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="p-8 text-center bg-gray-50 border border-dashed rounded-xl">
                                <p class="text-sm text-gray-500">The author has not yet uploaded any revision files.</p>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- RIGHT COLUMN: Next Round Button & Final Recommendation (1/3 width) -->
                <div class="lg:col-span-1 space-y-6">
                    
                    @if(!$isRevisionSubmitted && $revisionFiles->count() > 0)
                        <!-- CREATE NEW REVIEW ROUND BOX (Custom Design based on Screenshot) -->
                        <div class="bg-[#F4F8FF] border border-blue-100 p-6 rounded-2xl space-y-4 shadow-sm">
                            <div>
                                <h3 class="text-lg font-bold text-[#1E3A8A]">Require Another Review?</h3>
                                <p class="text-sm text-[#2563EB] mt-1 leading-relaxed">If these revisions need further scrutiny from peer reviewers, initiate a new evaluation round.</p>
                            </div>
                            <button @click="openRoundModal = true" class="w-full py-3 bg-[#2563EB] hover:bg-blue-700 text-white rounded-[14px] text-sm font-semibold shadow transition flex justify-center items-center space-x-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                <span>Create New Review Round</span>
                            </button>
                        </div>
                    @endif

                    <!-- FINAL EDITORIAL RECOMMENDATION BOX -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 sticky top-6">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Decision Recommendation</h3>
                            <p class="text-xs text-gray-500">Submit your recommendation to the EIC based on these revisions.</p>
                        </div>
                        
                        <form action="{{ route('editor.manuscripts.recommendation', $manuscript) }}" method="POST" class="space-y-4">
                            @csrf

                            <input type="hidden" name="feedback_stage" value="revision_recommendation">

                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-2">Decision *</label>
                                <select name="editor_recommendation" class="w-full rounded-xl border-gray-300 text-sm" {{ $isRevisionSubmitted ? 'disabled' : 'required' }}>
                                    <option value="">Select Recommendation</option>
                                    <option value="accept" {{ ($isRevisionSubmitted && $existingRevisionFeedback->recommendation == 'accept') ? 'selected' : '' }}>Accept</option>
                                    <option value="minor_revision" {{ ($isRevisionSubmitted && $existingRevisionFeedback->recommendation == 'minor_revision') ? 'selected' : '' }}>Minor Revision</option>
                                    <option value="major_revision" {{ ($isRevisionSubmitted && $existingRevisionFeedback->recommendation == 'major_revision') ? 'selected' : '' }}>Major Revision</option>
                                    <option value="decline" {{ ($isRevisionSubmitted && $existingRevisionFeedback->recommendation == 'decline') ? 'selected' : '' }}>Decline</option>
                                </select>
                                @if($isRevisionSubmitted)
                                    <input type="hidden" name="editor_recommendation" value="{{ $existingRevisionFeedback->recommendation }}">
                                @endif
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-2">Summary / Notes for EIC *</label>
                                <textarea name="editor_comments" rows="5" class="w-full rounded-xl border-gray-300 text-sm" placeholder="Provide your justification here..." {{ $isRevisionSubmitted ? 'disabled' : 'required' }}>{{ $isRevisionSubmitted ? $existingRevisionFeedback->remarks : '' }}</textarea>
                                @if($isRevisionSubmitted)
                                    <input type="hidden" name="editor_comments" value="{{ $existingRevisionFeedback->remarks }}">
                                @endif
                            </div>

                            @if(!$isRevisionSubmitted)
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

        <!-- ================= MODAL: SELECT FILES FOR NEXT ROUND (Hierarchical Design) ================= -->
        <div x-show="openRoundModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4">
            <div @click.away="openRoundModal = false" class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl space-y-6 relative">
                
                <div class="flex justify-between items-center border-b pb-4">
                    <div>
                        <h3 class="text-xl font-bold text-gray-900">Initiate New Review Round</h3>
                        <p class="text-xs text-gray-500 mt-1">Select the revised files that should be forwarded to the reviewers.</p>
                    </div>
                    <button @click="openRoundModal = false" class="text-gray-400 hover:text-gray-600 text-xl font-bold">✕</button>
                </div>

                <form action="{{ route('editor.manuscripts.post-revision', $manuscript) }}" method="POST" class="space-y-5">
                    @csrf
                    <input type="hidden" name="action_type" value="second_round_review">

                    <!-- SEKSIYON NG HIERARCHY NG FILES NA MAY CHECKBOXES -->
                    <div class="space-y-2">
                        <label class="block text-sm font-bold text-gray-900">Select files below to send them for the next round of review.*</label>
                        <div class="border border-gray-200 rounded-xl p-4 space-y-4 bg-gray-50/50 max-h-72 overflow-y-auto">
                            @php 
                                // Grupos LAMANG ang mga REVISION files (version > 1) para hindi lumitaw ang orihinal na submissions
                                $groupedFiles = $revisionFiles->groupBy('file_type');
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
                                <p class="text-center text-sm text-gray-500 py-4">No revisions available to select.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="flex justify-end space-x-3 pt-4 border-t border-gray-100">
                        <button type="button" @click="openRoundModal = false" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-xl text-sm font-bold hover:bg-gray-300 transition">Cancel</button>
                        <button type="submit" class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-sm font-bold shadow-md transition">
                            Confirm & Start Next Round
                        </button>
                    </div>
                </form>

            </div>
        </div>
        <!-- ================= END MODAL ================= -->

    </div>
</x-app-layout>