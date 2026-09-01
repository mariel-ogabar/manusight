<x-app-layout>
    @php
        $mainFile = $mainFile ?? null;
        $isFeedback = request()->query('type') === 'feedback';
        $isReviewerAttachment = isset($isReviewerAttachment) ? $isReviewerAttachment : (request()->query('type') === 'reviewer_attachment');

        $fileName = $mainFile ? ($mainFile->original_name ?? basename($mainFile->file_path)) : 'Document Preview';
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if ($isFeedback) {
            $index = request()->query('index', 0);
            $previewPdfUrl = $mainFile ? route('feedback.stream', ['feedback' => $mainFile->id, 'index' => $index, 'filename' => $fileName]) : '';
        } elseif ($isReviewerAttachment) {
            $previewPdfUrl = $mainFile ? route('reviewer.attachment.stream', ['attachment' => $mainFile->id, 'filename' => $fileName]) : '';
        } else {
            $previewPdfUrl = $mainFile ? route('files.stream', ['file' => $mainFile->id, 'filename' => $fileName]) : '';
        }
        
        /*$mainFile = $mainFile ?? null;
        
        $isFeedback = request()->query('type') === 'feedback';
        $isReviewerAttachment = isset($isReviewerAttachment) ? $isReviewerAttachment : (request()->query('type') === 'reviewer_attachment');
        
        $isTwgStage = !$isReviewerAttachment && !$isFeedback && in_array($manuscript->stage ?? '', ['twg_endorsement', 'production']);
        
        $fileName = $mainFile ? ($mainFile->original_name ?? basename($mainFile->file_path)) : 'Document Preview';
        $originalExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if ($isTwgStage) {
            $previewPath = $mainFile ? $mainFile->file_path : '';
            $fileExtension = $originalExtension;
        } else {
            $hasPdfPreview = $mainFile && !empty($mainFile->pdf_preview_path);
            $previewPath = $hasPdfPreview ? $mainFile->pdf_preview_path : ($mainFile->file_path ?? '');
            
            if ($isReviewerAttachment && !$hasPdfPreview) {
                $fileExtension = $originalExtension;
            } else {
                $fileExtension = $hasPdfPreview ? 'pdf' : $originalExtension;
            }
        }

        if ($isFeedback || $isReviewerAttachment) {
            $previewPdfUrl = $previewPath ? Storage::url($previewPath) : '';
        } else {
            if ($isTwgStage) {
                $previewPdfUrl = ($mainFile && !empty($mainFile->file_path)) ? Storage::url($mainFile->file_path) : '';
            } else {
                $hasPdfPreview = $mainFile && !empty($mainFile->pdf_preview_path);
                $previewPdfUrl = $hasPdfPreview ? Storage::url($mainFile->pdf_preview_path) : (($mainFile && !empty($mainFile->file_path)) ? Storage::url($mainFile->file_path) : '');
            }
        }*/
        
        $user = auth()->user();
        $isReviewerInvited = false;

        // Explicit back destination takes priority — several pages (PD's
        // publication-issues views, TWG's layout page) link into this
        // shared preview from more than one place, so a single role-based
        // guess can't get all of them right. Falls back to the old
        // per-role guesses only when no back= param is given.
        $explicitBack = request()->query('back');

        if ($explicitBack) {
            $backUrl = $explicitBack;
        } elseif ($user->hasRole('author')) {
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
        } elseif ($user->hasRole('publication_director')) {
            $backUrl = route('publication-director.manuscripts.publication-details.edit', $manuscript->id);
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
            
            <div class="flex items-center gap-2">
                @if($user->hasRole('reviewer') && !$isReviewerInvited && (!isset($isReviewerAttachment) || !$isReviewerAttachment) && !$isFeedback)
                    <a href="{{ route('manuscripts.annotate', [$manuscript->id, $mainFile->id]) }}" class="px-4 py-1.5 bg-[#11244E] hover:bg-indigo-900 text-white rounded-lg text-xs font-bold transition shadow-sm flex items-center gap-1.5">
                        ✏️ Open Annotate Mode
                    </a>
                @endif
            </div>
        </div>

       <div class="bg-white rounded-b-2xl shadow-xl overflow-hidden p-6 min-h-[80vh] border border-gray-200 flex justify-center">
            @if(in_array($fileExtension, ['docx', 'doc']))
                <div id="app" class="w-full h-[75vh]">
                    <docx-viewer 
                        file-url="{{ $previewPdfUrl }}"
                        save-url="{{ route('files.update', ['file' => $mainFile->id]) }}"
                    />
                </div>
            @else
                <div class="w-full h-[75vh] bg-white rounded-lg overflow-hidden border border-gray-200 relative flex flex-col">
                    <div class="flex items-center justify-end gap-2 px-4 py-2 bg-gray-50 border-b border-gray-200 text-sm z-10">
                        <button type="button" onclick="pdfZoomOut()" class="px-2.5 py-1 bg-white border border-gray-300 rounded shadow-sm hover:bg-gray-100">&minus;</button>
                        <span id="pdf-zoom-level" class="font-medium min-w-[3rem] text-center text-gray-700">100%</span>
                        <button type="button" onclick="pdfZoomIn()" class="px-2.5 py-1 bg-white border border-gray-300 rounded shadow-sm hover:bg-gray-100">+</button>
                        <button type="button" onclick="pdfZoomReset()" class="px-3 py-1 bg-white border border-gray-300 rounded shadow-sm hover:bg-gray-100 text-gray-700 font-medium">Fit</button>
                    </div>
                    
                    <div class="w-full flex-1 overflow-auto relative flex justify-center items-start bg-gray-100 p-4">
                        <iframe 
                            id="pdf-iframe"
                            src="{{ $previewPdfUrl }}#toolbar=0&navpanes=0" 
                            class="border-0 bg-white transition-transform duration-200 origin-top shadow-md"
                            style="transform: scale(1); width: 100%; height: 100%;"
                        ></iframe>
                    </div>
                </div>

                <script>
                    let pdfScale = 1;
                    function updatePdfZoom() {
                        const iframe = document.getElementById('pdf-iframe');
                        const label = document.getElementById('pdf-zoom-level');
                        if (iframe && label) {
                            iframe.style.transform = `scale(${pdfScale})`;
                            iframe.style.width = `${(100 / pdfScale)}%`;
                            iframe.style.height = `${(100 / pdfScale)}%`;
                            label.innerText = `${Math.round(pdfScale * 100)}%`;
                        }
                    }
                    function pdfZoomIn() {
                        if (pdfScale < 2.5) {
                            pdfScale += 0.15;
                            updatePdfZoom();
                        }
                    }
                    function pdfZoomOut() {
                        if (pdfScale > 0.5) {
                            pdfScale -= 0.15;
                            updatePdfZoom();
                        }
                    }
                    function pdfZoomReset() {
                        pdfScale = 1;
                        updatePdfZoom();
                    }
                </script>
            @endif
        </div>

        @vite(['resources/js/app.js'])
    </div>
</x-app-layout>