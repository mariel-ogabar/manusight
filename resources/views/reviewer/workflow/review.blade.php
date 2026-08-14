<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Review Form: ') }} {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full">
        
        <a href="{{ route('reviewer.dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>

        <!-- Tracker -->
        <x-reviewer-tracker :manuscript="$manuscript" :viewingStage="$stage ?? 'review'" />

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm mb-6">
                {{ session('success') }}
            </div>
        @endif

        @php
            $isSubmitted = isset($review) && $review->is_submitted;
        @endphp

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- LEFT COLUMN: Files & Comments Form -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Review Files Section -->
                <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                    <h3 class="text-lg font-bold text-gray-900 border-b pb-3">Review Files</h3>
                    <p class="text-xs text-gray-500">Examine the manuscript documents and materials provided for your evaluation.</p>
                    
                    <div class="space-y-3">
                        @foreach($manuscript->files as $file)
                            <div class="p-4 border border-gray-200 rounded-lg flex items-center justify-between bg-white hover:bg-gray-50 transition">
                                <div class="flex items-center space-x-3">
                                    <div class="text-indigo-600">
                                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                    </div>
                                    <div>
                                        <div class="flex items-center space-x-2">
                                            <span class="font-bold text-gray-900 text-sm">{{ $file->original_name }}</span>
                                            <span class="px-2 py-0.5 text-[10px] font-bold bg-gray-200 text-gray-700 rounded uppercase tracking-wider">
                                                {{ str_replace('_', ' ', $file->file_type) }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-4">
                                    <a href="{{ route('manuscripts.preview', [$manuscript, $file]) }}" class="text-gray-400 hover:text-indigo-600 transition" title="Preview & Annotate">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </a>
                                    <a href="{{ Storage::url($file->file_path) }}" target="_blank" class="text-gray-400 hover:text-gray-600 transition" title="Download File">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Reviewer Attachments Section (Auto-upload) -->
                <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                    <div class="flex items-center justify-between border-b pb-3">
                        <div>
                            <h3 class="text-lg font-bold text-gray-900">Reviewer Attachments</h3>
                            <p class="text-xs text-gray-500">Attach your review documents to assist the editor's final decision.</p>
                        </div>

                        @if(!$isSubmitted)
                            <div>
                                <input type="file" id="autoUploadInput" multiple class="hidden" onchange="uploadReviewerFiles(this)">
                                <button type="button" onclick="document.getElementById('autoUploadInput').click();" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md cursor-pointer transition space-x-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                    <span>Choose Files</span>
                                </button>
                            </div>
                        @endif
                    </div>

                    <!-- Listahan ng mga nai-upload na files (Same design as Review Files) -->
                    <div class="space-y-3" id="attachmentsList">
                        @if(isset($review) && $review->attachments)
                            @foreach($review->attachments as $att)
                                <div class="p-4 border border-gray-200 rounded-lg flex items-center justify-between bg-white hover:bg-gray-50 transition">
                                    <div class="flex items-center space-x-3">
                                        <div class="text-indigo-600">
                                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        </div>
                                        <div>
                                            <div class="flex items-center space-x-2">
                                                <span class="font-bold text-gray-900 text-sm">{{ $att->original_name }}</span>
                                                <span class="px-2 py-0.5 text-[10px] font-bold bg-indigo-50 text-indigo-700 rounded uppercase tracking-wider">ATTACHMENT</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-4">
                                        <a href="{{ route('reviewer.attachment.preview', $att->id) }}" class="text-gray-400 hover:text-indigo-600 transition" title="Preview">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </a>
                                        <a href="{{ Storage::url($att->file_path) }}" target="_blank" class="text-gray-400 hover:text-gray-600 transition" title="Download File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                        @if(!$isSubmitted)
                                            <form action="{{ route('reviewer.attachment.destroy', $att->id) }}" method="POST" onsubmit="return confirm('Delete this attachment?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-gray-400 hover:text-red-600 transition" title="Remove File">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>

                <!-- Form para sa Comments at Recommendation -->
                <form action="{{ route('reviewer.review', $manuscript) }}" method="POST" id="reviewForm" class="space-y-6">
                    @csrf

                    <!-- Comments to Editor -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-3">
                        <label class="block text-sm font-bold text-gray-900">Comments to Editor (Confidential)</label>
                        <textarea name="comments_to_editor" rows="4" {{ $isSubmitted ? 'disabled' : '' }} class="w-full rounded-xl border-gray-300 text-sm {{ $isSubmitted ? 'bg-gray-100 text-gray-500 cursor-not-allowed' : '' }}" placeholder="Type confidential comments for the editor here...">{{ old('comments_to_editor', $review->comments_to_editor ?? '') }}</textarea>
                    </div>

                    <!-- Comments to Author and Editor -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-3">
                        <label class="block text-sm font-bold text-gray-900">Comments to Author and Editor</label>
                        <textarea name="comments_to_author_and_editor" rows="6" {{ $isSubmitted ? 'disabled' : '' }} class="w-full rounded-xl border-gray-300 text-sm {{ $isSubmitted ? 'bg-gray-100 text-gray-500 cursor-not-allowed' : '' }}" placeholder="Type constructive feedback for the author here...">{{ old('comments_to_author_and_editor', $review->comments_to_author_and_editor ?? '') }}</textarea>
                    </div>

            </div>

            <!-- RIGHT COLUMN: Recommendation & Save/Submit Actions -->
            <div class="space-y-6">
                <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 sticky top-6">
                    <h3 class="text-lg font-bold text-gray-900 border-b pb-3">Recommendation</h3>
                    
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-2">Final Decision *</label>
                        <select name="recommendation" {{ $isSubmitted ? 'disabled' : '' }} class="w-full rounded-xl border-gray-300 text-sm {{ $isSubmitted ? 'bg-gray-100 text-gray-500 cursor-not-allowed' : '' }}">
                            <option value="">Select Recommendation</option>
                            <option value="accept" {{ (old('recommendation', $review->recommendation ?? '') === 'accept') ? 'selected' : '' }}>Accept</option>
                            <option value="minor_revision" {{ (old('recommendation', $review->recommendation ?? '') === 'minor_revision') ? 'selected' : '' }}>Minor Revision</option>
                            <option value="major_revision" {{ (old('recommendation', $review->recommendation ?? '') === 'major_revision') ? 'selected' : '' }}>Major Revision</option>
                            <option value="decline" {{ (old('recommendation', $review->recommendation ?? '') === 'decline') ? 'selected' : '' }}>Decline</option>
                        </select>
                    </div>

                    <div class="pt-4 border-t space-y-3">
                        <!-- Save Draft Button -->
                        <button type="submit" name="action" value="draft" 
                            {{ $isSubmitted ? 'disabled' : '' }} 
                            class="w-full py-2.5 px-4 rounded-xl font-bold text-sm transition {{ $isSubmitted ? 'bg-gray-100 text-gray-400 border border-gray-200 opacity-60 cursor-not-allowed' : 'bg-gray-100 hover:bg-gray-200 text-gray-700 cursor-pointer' }}">
                            Save Draft
                        </button>

                        <!-- Submit Review Button -->
                        <button type="submit" name="action" value="submit" 
                            {{ $isSubmitted ? 'disabled' : '' }} 
                            class="w-full py-2.5 px-4 rounded-xl font-bold text-sm shadow-md transition {{ $isSubmitted ? 'bg-indigo-100 text-indigo-400 border border-indigo-200 opacity-60 cursor-not-allowed shadow-none' : 'bg-indigo-600 hover:bg-indigo-700 text-white cursor-pointer' }}" 
                            {{ $isSubmitted ? '' : "onclick=return confirm('Are you sure you want to submit your final review? This cannot be undone.')" }}>
                            {{ $isSubmitted ? 'Review Submitted' : 'Submit Review' }}
                        </button>

                        <!-- Review Completed Status Banner -->
                        @if($isSubmitted)
                            <div class="bg-emerald-50 border border-emerald-200 p-4 rounded-xl space-y-2 text-center mt-4">
                                <span class="px-3 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-800 uppercase">
                                    Review Submitted
                                </span>
                                <p class="text-xs text-emerald-700 mt-2">Your review has been successfully finalized and submitted to the editor.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

        </form>
    </div>
</x-app-layout>

<script>
    function uploadReviewerFiles(input) {
        if (input.files.length === 0) return;

        let formData = new FormData();
        for (let i = 0; i < input.files.length; i++) {
            formData.append('reviewer_files[]', input.files[i]);
        }
        formData.append('_token', '{{ csrf_token() }}');

        fetch("{{ route('reviewer.attachment.store', $manuscript->id) }}", {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload(); 
            } else {
                alert('Upload failed.');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred during file upload.');
        });
    }
</script>