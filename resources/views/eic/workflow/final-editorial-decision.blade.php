<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Final Editorial Decision') }} - {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    @php
        $isFinalCompleted = in_array($manuscript->stage, ['production', 'revision', 'rejected']);
    @endphp

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full" x-data="{ openAcceptModal: false, openRevisionModal: false, openRejectModal: false, revisionType: 'minor_revision' }">
        
        <a href="{{ route('eic.dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>

        <div class="space-y-6">

            <!-- ================= EIC TRACKER COMPONENT ================= -->
            <x-eic-tracker :manuscript="$manuscript" :viewingStage="$stage ?? null" />
            <!-- ================= END TRACKER ================= -->

            <!-- Success Message Alert -->
            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Main Grid Layout -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- LEFT COLUMN -->
                <div class="lg:col-span-2 space-y-6">
                    
                    <!-- 1. REVIEW FILES SECTION -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Review Files</h3>
                            <p class="text-xs text-gray-500">Files selected and approved for peer review</p>
                        </div>

                        <div class="space-y-3">
                            @forelse($manuscript->files->where('is_selected', true) as $file)
                                <div class="p-4 border border-gray-200 rounded-lg flex items-center justify-between bg-gray-50/50">
                                    <div class="flex items-center space-x-3">
                                        <div class="text-blue-600">
                                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        </div>
                                        <div>
                                            <div class="flex items-center space-x-2">
                                                <a href="{{ route('manuscripts.preview', [$manuscript->id, $file->id]) }}" class="font-semibold text-indigo-600 hover:text-indigo-900 text-sm hover:underline">
                                                    {{ $file->original_name ?: basename($file->file_path) }}
                                                </a>
                                                <span class="px-2 py-0.5 text-[10px] font-bold bg-gray-200 text-gray-700 rounded uppercase">{{ str_replace('_', ' ', $file->file_type) }}</span>
                                            </div>
                                            <p class="text-xs text-gray-500 mt-0.5">
                                                📅 Uploaded: {{ $file->created_at->format('n/j/Y') }} &nbsp;|&nbsp; v{{ $file->version ?? 1 }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed">
                                    No review files found.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- 2. SECTION EDITOR'S RECOMMENDATION -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-3 border-l-4 border-indigo-600">
                        <h3 class="text-lg font-bold text-gray-900">Section Editor's Recommendation</h3>
                        <div class="text-sm text-gray-800 bg-gray-50 p-4 rounded-xl border border-gray-200 space-y-1">
                            <p class="font-bold text-indigo-900">Recommended Action: <span class="uppercase font-extrabold">{{ str_replace('_', ' ', $manuscript->editor_recommendation ?? 'Pending') }}</span></p>
                            <p class="text-gray-700 mt-1"><strong>Editor Notes / Summary:</strong> {{ $manuscript->editor_comments ?? 'No summary notes provided by the editor.' }}</p>
                        </div>
                    </div>

                    <!-- 3. REVIEWER REPORTS SUMMARY -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Reviewer Reports Summary</h3>
                            <p class="text-xs text-gray-500">Evaluations and feedback submitted by assigned reviewers</p>
                        </div>

                        <div class="space-y-3">
                            @forelse($manuscript->reviews as $review)
                                <div class="p-4 bg-gray-50 rounded-xl border border-gray-200 space-y-2">
                                    <div class="flex justify-between items-center font-bold text-sm text-gray-800 border-b pb-2">
                                        <span>{{ $review->reviewer->name ?? (($review->reviewer->first_name ?? '') . ' ' . ($review->reviewer->last_name ?? '')) }}</span>
                                        <span class="px-2.5 py-1 text-xs rounded-md bg-indigo-100 text-indigo-700 uppercase">
                                            {{ str_replace('_', ' ', $review->recommendation) }}
                                        </span>
                                    </div>
                                    <div class="text-xs text-gray-700 space-y-1">
                                        <p><strong>Comments to Author/Editor:</strong> {{ $review->comments_to_author_and_editor ?? 'None' }}</p>
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed">
                                    No reviewer reports found.
                                </div>
                            @endforelse
                        </div>
                    </div>

                </div>

                <!-- RIGHT COLUMN: Actions & Buttons -->
                <div class="space-y-6">
                    
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-3">
                        <h3 class="text-sm font-bold text-gray-900 border-b pb-2">Assignment Details</h3>
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Assigned Editor</span>
                                <p class="text-xs font-bold text-gray-800 mt-0.5">
                                    {{ $manuscript->assignedEditor->name ?? (($manuscript->assignedEditor->first_name ?? '') . ' ' . ($manuscript->assignedEditor->last_name ?? '')) ?: 'None Assigned' }}
                                </p>
                            </div>
                            <div>
                                <span class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Status</span>
                                <p class="text-xs font-bold text-indigo-700 mt-0.5 uppercase">
                                    {{ str_replace('_', ' ', $manuscript->stage) }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons Card -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 sticky top-6">
                        <h3 class="text-lg font-bold text-gray-900 border-b pb-3">Final Decision Actions</h3>
                        
                        <!-- Accept Button -->
                        <button @if($isFinalCompleted) disabled @else @click="openAcceptModal = true" @endif type="button" class="w-full flex items-center justify-center space-x-2 py-3 px-4 border border-emerald-600 {{ $isFinalCompleted ? 'bg-emerald-50 text-emerald-400 opacity-60 cursor-not-allowed' : 'text-emerald-700 bg-white hover:bg-emerald-50' }} rounded-xl font-bold text-sm shadow-sm transition">
                            <span>Accept for Production</span>
                        </button>

                        <!-- Minor Revision Button -->
                        <button @if($isFinalCompleted) disabled @else @click="revisionType = 'minor_revision'; openRevisionModal = true" @endif type="button" class="w-full flex items-center justify-center space-x-2 py-3 px-4 border border-blue-600 {{ $isFinalCompleted ? 'opacity-60 cursor-not-allowed' : 'text-blue-700 bg-white hover:bg-blue-50' }} rounded-xl font-bold text-sm shadow-sm transition">
                            <span>Minor Revision</span>
                        </button>

                        <!-- Major Revision Button -->
                        <button @if($isFinalCompleted) disabled @else @click="revisionType = 'major_revision'; openRevisionModal = true" @endif type="button" class="w-full flex items-center justify-center space-x-2 py-3 px-4 border border-purple-600 {{ $isFinalCompleted ? 'opacity-60 cursor-not-allowed' : 'text-purple-700 bg-white hover:bg-purple-50' }} rounded-xl font-bold text-sm shadow-sm transition">
                            <span>Major Revision</span>
                        </button>

                        <!-- Reject Button -->
                        <button @if($isFinalCompleted) disabled @else @click="openRejectModal = true" @endif type="button" class="w-full flex items-center justify-center space-x-2 py-3 px-4 bg-red-600 hover:bg-red-700 text-white rounded-xl font-bold text-sm shadow-sm transition {{ $isFinalCompleted ? 'opacity-60 cursor-not-allowed' : '' }}">
                            <span>Reject Manuscript</span>
                        </button>
                    </div>

                </div>

            </div>
        </div>

        <!-- ================= ACCEPT MODAL (PROCEED TO PRODUCTION) ================= -->
        <div x-show="openAcceptModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4">
            <div @click.away="openAcceptModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
                <div class="flex justify-between items-center border-b pb-3">
                    <h3 class="text-lg font-bold text-gray-900">Accept & Proceed to Production</h3>
                    <button @click="openAcceptModal = false" class="text-gray-400 hover:text-gray-600">✕</button>
                </div>

                <form action="{{ route('eic.manuscripts.final-decision', $manuscript) }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="decision" value="accept">

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Select Files to Proceed to Production *</label>
                        <div class="space-y-2 border border-gray-200 p-3 rounded-xl bg-gray-50 max-h-48 overflow-y-auto">
                            @foreach($manuscript->files as $file)
                                <label class="flex items-center space-x-2 bg-white p-2.5 rounded-lg border border-gray-200 cursor-pointer hover:bg-gray-100">
                                    <input type="checkbox" name="selected_file_ids[]" value="{{ $file->id }}" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500 w-4 h-4">
                                    <span class="text-xs font-medium text-gray-800 truncate">{{ $file->original_name ?: basename($file->file_path) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex justify-end space-x-2 pt-2 border-t">
                        <button type="button" @click="openAcceptModal = false" class="px-4 py-2 bg-gray-200 rounded-xl text-xs font-bold">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-emerald-600 text-white rounded-xl text-xs font-bold shadow-md">Confirm & Proceed</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ================= REVISION MODAL (MINOR / MAJOR) ================= -->
        <div x-show="openRevisionModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4">
            <div @click.away="openRevisionModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
                <div class="flex justify-between items-center border-b pb-3">
                    <h3 class="text-lg font-bold text-gray-900" x-text="revisionType === 'minor_revision' ? 'Request Minor Revision' : 'Request Major Revision'"></h3>
                    <button @click="openRevisionModal = false" class="text-gray-400 hover:text-gray-600">✕</button>
                </div>

                <form action="{{ route('eic.manuscripts.final-decision', $manuscript) }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="decision" x-model="revisionType">

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Revision Deadline *</label>
                        <input type="date" name="deadline" required class="w-full border-gray-300 rounded-xl shadow-sm text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Editorial Remarks / Feedback *</label>
                        <textarea name="remarks" rows="4" required placeholder="Provide revision instructions..." class="w-full border-gray-300 rounded-xl shadow-sm text-sm"></textarea>
                    </div>

                    <div class="flex justify-end space-x-2 pt-2 border-t">
                        <button type="button" @click="openRevisionModal = false" class="px-4 py-2 bg-gray-200 rounded-xl text-xs font-bold">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-indigo-600 text-white rounded-xl text-xs font-bold shadow-md">Send Revision Request</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ================= REJECT MODAL ================= -->
        <div x-show="openRejectModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4">
            <div @click.away="openRejectModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
                <div class="flex justify-between items-center border-b pb-3">
                    <h3 class="text-lg font-bold text-red-600">Reject Manuscript</h3>
                    <button @click="openRejectModal = false" class="text-gray-400 hover:text-gray-600">✕</button>
                </div>

                <form action="{{ route('eic.manuscripts.final-decision', $manuscript) }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="decision" value="reject">

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Reason for Rejection *</label>
                        <textarea name="remarks" rows="4" required placeholder="State reason..." class="w-full border-gray-300 rounded-xl shadow-sm text-sm"></textarea>
                    </div>

                    <div class="flex justify-end space-x-2 pt-2 border-t">
                        <button type="button" @click="openRejectModal = false" class="px-4 py-2 bg-gray-200 rounded-xl text-xs font-bold">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-red-600 text-white rounded-xl text-xs font-bold shadow-md">Confirm Rejection</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-app-layout>