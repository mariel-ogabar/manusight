<x-app-layout>
    @php
        $previewPath = $mainFile ? ($mainFile->pdf_preview_path ?? $mainFile->file_path) : '';
        $fileNameForUrl = $mainFile ? ($mainFile->original_name ?? basename($mainFile->file_path)) : 'document.pdf';

        $isFeedback = request()->query('type') === 'feedback';

        if ($isFeedback) {
            $previewPdfUrl = $previewPath ? Storage::url($previewPath) : '';
        } elseif (isset($isReviewerAttachment) && $isReviewerAttachment) {
            $previewPdfUrl = $mainFile ? route('reviewer.attachment.stream', ['attachment' => $mainFile->id, 'filename' => $fileNameForUrl]) : '';
        } else {
            $previewPdfUrl = $mainFile ? route('files.stream', ['file' => $mainFile->id, 'filename' => $fileNameForUrl]) : '';
        }

        $fileName = $mainFile ? ($mainFile->original_name ?? basename($mainFile->file_path)) : 'Document Preview';
        
        $user = auth()->user();
        $isReviewerInvited = false;

        if ($user->hasRole('author')) {
            $backUrl = route('author.manuscripts.stage', [$manuscript->id, $manuscript->stage]);
        } elseif ($user->hasAnyRole(['twg_coordinator', 'twg_member'])) {
            $backUrl = route('twg.manuscripts.stage', $manuscript->id);
        } elseif ($user->hasRole('reviewer')) {
            $backUrl = route('reviewer.manuscripts.show', $manuscript->id);
            
            $pivot = DB::table('manuscript_reviewer')
                ->where('reviewer_id', $user->id)
                ->where('manuscript_id', $manuscript->id)
                ->first();
                
            if ($pivot && $pivot->status === 'invited') {
                $isReviewerInvited = true;
            }
        } elseif ($user->hasRole('editor')) {
            $backUrl = route('editor.manuscripts.stage', [$manuscript->id, $manuscript->stage ?? 'reviewer-assignment']);
        } else {
            $backUrl = route('eic.manuscripts.stage', [$manuscript->id, $manuscript->stage]);
        }
    @endphp

    <div class="py-4 px-4 sm:px-6 max-w-5xl mx-auto w-full">
        <!-- TOP TOOLBAR -->
        <div class="bg-white rounded-t-2xl shadow-sm border border-b-0 border-gray-200 px-4 py-3 flex items-center justify-between">
            <div class="flex items-center gap-3 text-xs font-semibold text-gray-700">
                <a href="{{ $backUrl }}" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg font-bold transition cursor-pointer flex items-center gap-1">
                    &larr; Back
                </a>
                <span class="text-gray-300">|</span>
                <span class="bg-indigo-50 text-indigo-700 px-3 py-1 rounded-lg font-bold truncate max-w-xs" title="{{ $fileName }}">
                    📄 {{ $fileName }}
                </span>
            </div>
            
            <!-- ACTIONS: Ipakita ang Annotate button kung hindi author -->
            <div class="flex items-center gap-2">
                @if($user->hasRole('reviewer') && !$isReviewerInvited && (!isset($isReviewerAttachment) || !$isReviewerAttachment) && !$isFeedback)
                    <a href="{{ route('manuscripts.annotate', [$manuscript->id, $mainFile->id]) }}" class="px-4 py-1.5 bg-[#11244E] hover:bg-indigo-900 text-white rounded-lg text-xs font-bold transition shadow-sm flex items-center gap-1.5">
                        ✏️ Open Annotate Mode
                    </a>
                @endif
            </div>
        </div>

        <!-- PDF VIEWER CONTAINER -->
        <div class="bg-white rounded-b-2xl shadow-xl overflow-hidden p-6 min-h-[80vh] border border-gray-200 flex justify-center">
            <iframe src="{{ $previewPdfUrl }}" class="w-full h-[75vh] rounded-lg border border-gray-200"></iframe>
        </div>
    </div>
</x-app-layout>