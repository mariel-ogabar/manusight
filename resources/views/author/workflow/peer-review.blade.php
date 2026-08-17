<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Manuscript Tracking: ') }} {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full">
        
        <a href="{{ route('dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>

        <div class="space-y-6">

            <!-- ================= AUTHOR TRACKER COMPONENT ================= -->
            <x-author-tracker :manuscript="$manuscript" :viewingStage="$stage ?? null" />
            <!-- ================= END TRACKER ================= -->

            <!-- Session Alert Message -->
            @if(session('success'))
                <div class="p-4 bg-green-50 border border-green-200 rounded-xl flex items-center space-x-3 text-green-800 text-sm font-medium shadow-sm">
                    <svg class="w-5 h-5 text-green-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <div class="p-4 bg-purple-50 border border-purple-200 rounded-xl flex items-center space-x-3 text-purple-800 text-sm font-medium shadow-sm">
                <svg class="w-5 h-5 text-purple-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                <span>Your manuscript is currently undergoing <strong>Peer Review</strong> by our assigned expert reviewers. Please wait for their evaluation feedback.</span>
            </div>

            <!-- Main Content Container -->
            <div class="space-y-6">
                
                <!-- 1. SUBMISSION & REVISION FILES -->
                <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                    <div class="border-b pb-3">
                        <h3 class="text-lg font-bold text-gray-900">Manuscript Files</h3>
                        <p class="text-xs text-gray-500">All submitted files associated with this manuscript</p>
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
                                            <span class="font-semibold text-gray-900 text-sm">{{ $file->original_name ?: basename($file->file_path) }}</span>
                                            <span class="px-2 py-0.5 text-[10px] font-bold bg-gray-200 text-gray-700 rounded uppercase">{{ $file->file_type }}</span>
                                        </div>
                                        <p class="text-xs text-gray-500 mt-0.5">
                                            📅 Uploaded: {{ $file->created_at->format('n/j/Y') }} &nbsp;|&nbsp; v{{ $file->version }}
                                        </p>
                                    </div>
                                </div>
                                <div>
                                    <a href="{{ Storage::url($file->file_path) }}" target="_blank" class="text-indigo-600 hover:text-indigo-900 font-semibold bg-indigo-50 px-3 py-1.5 rounded-md text-xs">
                                        📥 Download
                                    </a>
                                </div>
                            </div>
                        @empty
                            <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed">
                                No files found.
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- 2. PEER REVIEW FEEDBACK & REMARKS -->
                <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                    <div class="border-b pb-3">
                        <h3 class="text-lg font-bold text-gray-900">Reviewer Evaluation & Feedback</h3>
                        <p class="text-xs text-gray-500">Evaluation remarks and comments from peer reviewers</p>
                    </div>

                    <div class="space-y-4">
                        @forelse($manuscript->feedbacks->where('role_type', 'reviewer') as $feedback)
                            <div class="p-4 border border-gray-200 rounded-xl bg-gray-50/50 space-y-3">
                                <div class="flex justify-between items-center text-xs text-gray-500 border-b pb-2">
                                    <span class="font-bold text-gray-800 uppercase">
                                        👤 Reviewer Evaluation 
                                        <span class="text-purple-600 font-semibold">({{ strtoupper($feedback->recommendation ?? 'Under Review') }})</span>
                                    </span>
                                    <span>📅 {{ $feedback->created_at->format('n/j/Y g:i A') }}</span>
                                </div>

                                <p class="text-sm text-gray-800 whitespace-pre-line">{{ $feedback->remarks }}</p>

                                @if($feedback->file_path)
                                    <div class="pt-1">
                                        <a href="{{ Storage::url($feedback->file_path) }}" target="_blank" class="inline-flex items-center space-x-1.5 text-xs font-semibold text-indigo-600 hover:text-indigo-800 bg-indigo-50 px-3 py-1.5 rounded-md">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            <span>Download Reviewer Attachment ({{ basename($feedback->file_path) }})</span>
                                        </a>
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="p-8 border-2 border-dashed border-gray-200 rounded-lg text-center">
                                <svg class="w-8 h-8 mx-auto text-gray-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                <p class="text-sm text-gray-500">No reviewer feedback submitted yet. Your paper is currently being evaluated.</p>
                            </div>
                        @endforelse
                    </div>
                </div>

            </div>

        </div>
    </div>
</x-app-layout>