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
        
        $user = auth()->user();
        $isReviewerInvited = false;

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
        } elseif ($user->hasAnyRole(['twg_coordinator', 'twg_member'])) {
            $backUrl = route('twg.manuscripts.stage', $manuscript->id);
        } elseif ($user->hasRole('publication_director')) {
            $backUrl = route('publication-director.manuscripts.publication-details.edit', $manuscript->id);
        } elseif ($user->hasRole('eic')) {
            $backUrl = route('eic.manuscripts.stage', [$manuscript->id, $manuscript->stage]);
        } else {
            $backUrl = route('dashboard');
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
                <!-- INLINE TEXT EDITOR BUTTON (Para sa Author, Editor, TWG/Copyeditor) -->
                @if($user->hasRole('author') || $user->hasRole('editor') || $user->hasRole('eic') || $user->hasAnyRole(['twg_coordinator', 'twg_member']))
                    <a href="{{ route('manuscripts.editor', [$manuscript->id, $mainFile->id]) }}" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold transition shadow-sm flex items-center gap-1.5 cursor-pointer">
                        ✏️ Open Text Editor
                    </a>
                @endif

                <!-- ANNOTATE BUTTON (Para sa Reviewer) -->
                @if($user->hasRole('reviewer') && !$isReviewerInvited && (!isset($isReviewerAttachment) || !$isReviewerAttachment) && !$isFeedback)
                    <a href="{{ route('manuscripts.annotate', [$manuscript->id, $mainFile->id]) }}" class="px-4 py-1.5 bg-[#11244E] hover:bg-indigo-900 text-white rounded-lg text-xs font-bold transition shadow-sm flex items-center gap-1.5">
                        ✏️ Open Annotate Mode
                    </a>
                @endif
            </div>
        </div>

            <!-- CASE 1: DOCX/DOC FILE (STRICTLY READ-ONLY PREVIEW) -->
            @if(in_array($fileExtension, ['docx', 'doc']))
                <div id="app" class="w-full h-[75vh] docx-preview-clean">
                    <docx-viewer 
                        file-url="{{ $previewPdfUrl }}"
                        :read-only="true"
                    />
                </div>

            <!-- CASE 2: EDITED HTML FILE (Mula sa Text Editor) -->
            @elseif(in_array($fileExtension, ['html', 'htm']))
                <div class="w-full h-[75vh] bg-white rounded-xl overflow-auto border border-gray-200 p-8 text-gray-900 leading-relaxed shadow-inner max-w-4xl mx-auto prose prose-indigo">
                    {!! Storage::disk('public')->get($mainFile->file_path) !!}
                </div>

            <!-- CASE 3: PDF AT IBA PANG FORMATS -->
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

<style>
    .docx-editor div[style*="--doc-z-overlay"],
    .docx-editor span[style*="padding: 2px 6px"],
    .docx-editor span[style*="min-width: 0px"],

    .docx-editor .docx-menubar,
    .docx-editor [role="menubar"],
    .docx-editor [class*="toolbar"],
    .docx-editor [class*="menubar"],
    .docx-editor [class*="ruler"],

    .docx-editor [class*="warning"],
    .docx-editor [class*="notice"],
    .docx-editor [class*="banner"] {
        display: none !important;
    }
</style>
</x-app-layout>