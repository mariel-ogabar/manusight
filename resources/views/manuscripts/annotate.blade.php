<x-app-layout>
    @php
        $hasPdfPreview = $mainFile && !empty($mainFile->pdf_preview_path);
        
        $previewPdfUrl = $hasPdfPreview 
            ? asset('storage/' . $mainFile->pdf_preview_path) 
            : ($mainFile ? route('files.stream', ['file' => $mainFile->id, 'filename' => $fileNameForUrl]) : '');

        $fileName = $mainFile ? ($mainFile->original_name ?? basename($mainFile->file_path)) : 'Document Preview';
        
        $user = auth()->user();
        if ($user->hasRole('reviewer')) {
            $backUrl = route('reviewer.manuscripts.show', $manuscript->id);
        } elseif ($user->hasRole('editor')) {
            $backUrl = route('editor.manuscripts.stage', [$manuscript->id, $manuscript->stage ?? 'reviewer-assignment']);
        } elseif ($user->hasRole('author')) {
            $backUrl = route('author.manuscripts.stage', [$manuscript->id, $manuscript->stage]);
        } elseif ($user->hasAnyRole(['twg_coordinator', 'twg_member'])) {
            $backUrl = route('twg.manuscripts.stage', $manuscript->id);
        } elseif ($user->hasRole('publication_director')) {
            $backUrl = route('publication-director.manuscripts.publication-details.edit', $manuscript->id);
        } elseif ($user->hasRole('eic')) {
            $backUrl = route('eic.manuscripts.stage', [$manuscript->id, $manuscript->stage]);
        } else {
            $backUrl = route('dashboard');
        }
        
        $fileAnnotations = $annotations ?? collect();
    @endphp

    <div class="py-4 px-4 sm:px-6 max-w-[98%] mx-auto w-full" id="pdfViewerRoot" data-annotations='@json($fileAnnotations)' data-file-id="{{ $mainFile->id ?? '' }}" data-pdf-url="{{ $previewPdfUrl }}">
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
                <span class="text-gray-400">|</span>
                <span id="pageInfoIndicator">Loading pages...</span>
            </div>
            
            <!-- Zoom Controls -->
            <div class="flex items-center gap-2">
                <button type="button" onclick="zoomOut()" class="px-3 py-1 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-xs font-bold transition cursor-pointer">- Zoom Out</button>
                <span id="zoomLevelIndicator" class="text-xs font-bold text-gray-600 w-12 text-center">100%</span>
                <button type="button" onclick="zoomIn()" class="px-3 py-1 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-xs font-bold transition cursor-pointer">+ Zoom In</button>
            </div>

            <div class="flex items-center gap-2 text-xs text-gray-500 font-medium">
                <span>Total Comments: <strong class="text-gray-800" id="commentCount">{{ $fileAnnotations->count() }}</strong></span>
            </div>
        </div>

        <!-- MAIN LAYOUT -->
        <div class="bg-white rounded-b-2xl shadow-xl overflow-hidden grid grid-cols-1 md:grid-cols-12 h-[82vh] border border-gray-200">
            
            <!-- PDF VIEWER AREA (9 Columns) -->
            <div class="md:col-span-9 bg-gray-100 p-6 overflow-auto relative h-full" id="viewerWrapper">
                <div id="documentRenderArea" class="bg-gray-100 shadow-inner rounded-xl relative border border-gray-200 min-h-[700px] p-6 flex flex-col items-center mx-auto">
                    <p class="text-gray-400 text-sm py-20 text-center">Loading document...</p>
                </div>

                <!-- FLOATING "+ ADD COMMENT" POPUP BUTTON -->
                <div id="addCommentPopup" class="hidden absolute z-50 bg-[#11244E] text-white px-3 py-1.5 rounded-lg shadow-lg text-xs font-bold cursor-pointer hover:bg-indigo-900 transition" onclick="openCommentBox()">
                    + Add Comment
                </div>

                <!-- FLOATING COMMENT BOX -->
                <div id="highlightCommentBox" class="hidden absolute z-50 bg-white rounded-2xl shadow-2xl border border-gray-200 p-4 w-80 space-y-3">
                    <div class="flex items-center justify-between border-b pb-2">
                        <span class="text-xs font-bold text-indigo-600 uppercase">Leave a Comment</span>
                        <button type="button" onclick="closeHighlightBox()" class="text-gray-400 hover:text-gray-600 font-bold text-sm cursor-pointer">✕</button>
                    </div>
                    <div>
                        <p id="selectedHighlightText" class="text-xs text-gray-500 italic bg-yellow-50 p-2 rounded-lg border-l-2 border-yellow-400 mb-2 max-h-20 overflow-y-auto"></p>
                        <textarea id="highlightCommentInput" rows="3" class="w-full border-gray-200 rounded-xl text-xs focus:ring-indigo-500 focus:border-indigo-500" placeholder="Type your comment here..."></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" onclick="closeHighlightBox()" class="px-3 py-1.5 bg-gray-100 text-gray-600 rounded-xl text-xs font-semibold cursor-pointer">Cancel</button>
                        <button type="button" id="saveAnnotationBtn" onclick="saveHighlightAnnotation()" class="px-3 py-1.5 bg-[#11244E] text-white rounded-xl text-xs font-bold cursor-pointer">Save</button>
                    </div>
                </div>
            </div>

            <!-- ANNOTATION FEED (3 Columns) -->
            <div class="md:col-span-3 bg-white flex flex-col h-full overflow-y-auto p-4 relative border-l border-gray-200" id="annotationFeedContainer">
                <div class="sticky top-0 bg-white/95 backdrop-blur-sm pb-3 pt-1 mb-3 border-b border-gray-100 flex items-center justify-between z-20">
                    <span class="font-bold text-gray-900 text-sm">Annotation Feed</span>
                    <span class="text-xs bg-indigo-50 text-indigo-700 px-2.5 py-0.5 rounded-full font-bold shadow-2xs" id="feedCountBadge">{{ $fileAnnotations->count() }}</span>
                </div>

                <div id="alignedAnnotationList" class="relative w-full min-h-full">
                    @forelse($fileAnnotations as $annotation)
                        @php
                            $isLong = Str::length($annotation->selected_text) > 100;
                        @endphp
                        <div
                            id="annotation-{{ $annotation->id }}"
                            class="annotation-card mb-3 p-3 bg-gray-50 rounded-2xl border border-gray-200 space-y-2 text-xs shadow-sm cursor-pointer transition-all duration-200 relative group"
                            onclick="activateAnnotation('{{ $annotation->id }}')"
                        >
                            <div class="flex justify-between items-center text-gray-500 border-b pb-1.5">
                                <span class="font-bold text-gray-800">{{ $annotation->user->first_name ?? 'Admin' }} {{ $annotation->user->last_name ?? '' }}</span>
                                <div class="flex items-center gap-2">
                                    <span class="text-[10px]">{{ $annotation->created_at->diffForHumans() }}</span>
                                    <button type="button" onclick="deleteAnnotation(event, '{{ $annotation->id }}')" class="text-gray-400 hover:text-red-600 font-bold px-1.5 py-0.5 rounded hover:bg-red-50 transition cursor-pointer" title="Delete annotation">
                                        🗑
                                    </button>
                                </div>
                            </div>
                            <div class="bg-yellow-50 border-l-2 border-yellow-400 p-2 rounded text-gray-700 italic">
                                <p class="{{ $isLong ? 'line-clamp-3' : '' }} text-xs" id="text-snippet-{{ $annotation->id }}">"{{ $annotation->selected_text }}"</p>
                                @if($isLong)
                                    <button type="button" onclick="toggleFullText(event, '{{ $annotation->id }}')" class="text-[10px] text-indigo-600 font-bold mt-1 hover:underline focus:outline-none" id="btn-toggle-{{ $annotation->id }}">Show more</button>
                                @endif
                            </div>
                            <p class="text-gray-800 font-medium pt-1">{{ $annotation->comment }}</p>
                        </div>
                    @empty
                        <div id="emptyAnnotationState" class="text-center py-20 text-gray-400 text-xs">
                            No annotations yet. Highlight text on the left to add notes.
                        </div>
                    @endforelse
                </div>
            </div>

        </div>
    </div>

    <!-- CUSTOM DELETE CONFIRMATION MODAL -->
    <div id="deleteConfirmModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs">
        <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 p-6 w-full max-w-sm space-y-4 animate-in fade-in zoom-in duration-150">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-red-50 flex items-center justify-center text-red-600 font-bold text-lg">
                    !
                </div>
                <div>
                    <h4 class="font-bold text-gray-900 text-sm">Delete Annotation</h4>
                    <p class="text-xs text-gray-500">Are you sure you want to delete this comment? This action cannot be undone.</p>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeDeleteModal()" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-semibold transition cursor-pointer">
                    Cancel
                </button>
                <button type="button" id="confirmDeleteBtn" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-xl text-xs font-bold transition shadow-sm cursor-pointer">
                    Delete
                </button>
            </div>
        </div>
    </div>

    <!-- PDF.JS OFFICIAL STYLES & SCRIPTS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf_viewer.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>

    <style>
        .pdf-page-wrapper {
            position: relative;
            margin: 0 auto 24px auto;
            background: white;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            border-radius: 8px;
            overflow: hidden;
            flex-shrink: 0;
        }
        .pdf-page-wrapper canvas {
            display: block;
            position: relative;
            z-index: 1;
        }

        .textLayer {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            line-height: 1;
            z-index: 3;
            user-select: text;
            -webkit-user-select: text;
            pointer-events: none;
        }
        .textLayer span {
            color: transparent !important;
            position: absolute;
            white-space: pre;
            cursor: text;
            transform-origin: 0% 0%;
            pointer-events: auto;
        }
        
        .textLayer span::selection {
            background-color: #3482e0 !important;
            color: transparent !important;
        }

        #documentRenderArea {
            width: max-content;
            min-width: 100%;
            transform: none !important;
        }

        #viewerWrapper {
            overflow-anchor: none;
            scroll-behavior: auto;
        }

        .line-clamp-3 {
            display: -webkit-box;
            -webkit-line-clamp: 3;
            line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .pdf-highlight-overlay {
            position: absolute;
            background-color: rgba(250, 204, 21, 0.45) !important;
            mix-blend-mode: multiply;
            border: none !important;
            outline: none !important;
            box-shadow: none !important;
            border-radius: 2px;
            z-index: 4;
            pointer-events: auto !important;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }
        .pdf-highlight-overlay:hover {
            background-color: rgba(250, 204, 21, 0.65) !important;
        }
        .pdf-highlight-overlay.active {
            background-color: rgba(250, 204, 21, 0.75) !important;
            mix-blend-mode: normal !important;
            border: none !important;
            outline: none !important;
            box-shadow: none !important;
        }

        .annotation-card {
            transition: all 0.25s ease;
        }
        .annotation-card.active {
            background: #eef2ff !important;
            border-color: #6366f1 !important;
            box-shadow: 0 4px 6px -1px rgba(99, 102, 241, 0.1);
        }
    </style>

    <script>
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

        const rootElement = document.getElementById('pdfViewerRoot');
        let annotations = [];
        try {
            annotations = JSON.parse(rootElement.dataset.annotations) || [];
        } catch (e) {
            annotations = [];
        }

        let fileId = rootElement.dataset.fileId;
        let fileUrl = rootElement.dataset.pdfUrl;

        let pdfDocInstance = null;
        let currentZoom = 1.0;

        let activeSelectedText = '';
        let currentPage = 1;
        let annotationRects = [];
        let annotationToDeleteId = null;
        let savedRange = null;

        document.addEventListener("DOMContentLoaded", function () {
            if (!fileUrl) {
                document.getElementById("documentRenderArea").innerHTML =
                    "<p class='text-red-500 text-center py-20'>No preview found.</p>";
                return;
            }
            loadPDF();
        });

        async function loadPDF() {
            const renderArea = document.getElementById("documentRenderArea");
            renderArea.innerHTML = "<p class='text-gray-400 text-center py-20'>Loading PDF...</p>";
            renderArea.style.zoom = currentZoom;

            try {
                if (!pdfDocInstance) {
                    pdfDocInstance = await pdfjsLib.getDocument({ url: fileUrl }).promise;
                }

                document.getElementById("pageInfoIndicator").innerText = "Total Pages: " + pdfDocInstance.numPages;
                document.getElementById("zoomLevelIndicator").innerText = Math.round(currentZoom * 100) + "%";

                renderArea.innerHTML = "";

                for (let pageNumber = 1; pageNumber <= pdfDocInstance.numPages; pageNumber++) {
                    await renderPage(pageNumber, renderArea);
                }

                drawHighlights();

            } catch (error) {
                console.error("PDF ERROR:", error);
                renderArea.innerHTML = `
                    <div class="p-10 text-center">
                        <p class='text-red-500 font-bold'>Unable to render PDF.</p>
                        <p class='text-xs text-gray-500 mt-2'>${error.message || error}</p>
                    </div>
                `;
            }
        }

        async function renderPage(pageNumber, renderArea) {
            const page = await pdfDocInstance.getPage(pageNumber);
            const viewport = page.getViewport({ scale: 1.0 });

            const pageWrapper = document.createElement("div");
            pageWrapper.className = "pdf-page-wrapper";
            pageWrapper.dataset.page = pageNumber;

            pageWrapper.style.width = viewport.width + "px";
            pageWrapper.style.height = viewport.height + "px";
            pageWrapper.style.setProperty("--scale-factor", viewport.scale);

            renderArea.appendChild(pageWrapper);

            const canvas = document.createElement("canvas");
            const ctx = canvas.getContext("2d");
            const outputScale = window.devicePixelRatio || 1;

            canvas.width = Math.floor(viewport.width * outputScale);
            canvas.height = Math.floor(viewport.height * outputScale);
            canvas.style.width = viewport.width + "px";
            canvas.style.height = viewport.height + "px";

            pageWrapper.appendChild(canvas);

            await page.render({
                canvasContext: ctx,
                viewport: viewport,
                transform: outputScale !== 1 ? [outputScale, 0, 0, outputScale, 0, 0] : null
            }).promise;

            const textLayer = document.createElement("div");
            textLayer.className = "textLayer";
            textLayer.style.setProperty("--scale-factor", viewport.scale);
            pageWrapper.appendChild(textLayer);

            const textContent = await page.getTextContent();
            await pdfjsLib.renderTextLayer({
                textContentSource: textContent,
                container: textLayer,
                viewport: viewport,
                textDivs: []
            }).promise;
        }

        const MIN_ZOOM = 0.6;
        const MAX_ZOOM = 2;
        const ZOOM_STEP = 0.1;

        function zoomIn() {
            setZoom(currentZoom + ZOOM_STEP);
        }

        function zoomOut() {
            setZoom(currentZoom - ZOOM_STEP);
        }

        function setZoom(requestedZoom, focalClientX = null, focalClientY = null) {
            const nextZoom = Math.min(
                MAX_ZOOM,
                Math.max(MIN_ZOOM, Math.round(requestedZoom * 10) / 10)
            );

            if (nextZoom === currentZoom) return;

            const viewer = document.getElementById("viewerWrapper");
            const renderArea = document.getElementById("documentRenderArea");
            const viewerRect = viewer.getBoundingClientRect();

            const focalX = focalClientX ?? viewerRect.left + viewer.clientWidth / 2;
            const focalY = focalClientY ?? viewerRect.top + viewer.clientHeight / 2;

            const offsetX = focalX - viewerRect.left;
            const offsetY = focalY - viewerRect.top;

            const documentX = (viewer.scrollLeft + offsetX) / currentZoom;
            const documentY = (viewer.scrollTop + offsetY) / currentZoom;

            currentZoom = nextZoom;
            renderArea.style.zoom = currentZoom;

            document.getElementById("zoomLevelIndicator").innerText = Math.round(currentZoom * 100) + "%";

            requestAnimationFrame(() => {
                viewer.scrollTo({
                    left: Math.max(0, documentX * currentZoom - offsetX),
                    top: Math.max(0, documentY * currentZoom - offsetY),
                    behavior: "auto"
                });
            });
        }

        document.addEventListener("mouseup", function (e) {
            const selection = window.getSelection();
            if (!selection || selection.rangeCount === 0) return;

            const text = selection.toString().trim();
            if (text.length < 2) {
                document.getElementById("addCommentPopup").classList.add("hidden");
                return;
            }

            savedRange = selection.getRangeAt(0);

            const range = selection.getRangeAt(0);
            const startElement = range.startContainer.nodeType === Node.TEXT_NODE
                ? range.startContainer.parentElement
                : range.startContainer;

            const page = startElement.closest(".pdf-page-wrapper");
            if (!page) return;

            activeSelectedText = text;
            currentPage = parseInt(page.dataset.page);

            const pageRect = page.getBoundingClientRect();
            const clientRects = range.getClientRects();

            if (clientRects.length === 0) return;

            let rawRects = [];
            for (let i = 0; i < clientRects.length; i++) {
                const rect = clientRects[i];
                const x = (rect.left - pageRect.left) / currentZoom;
                const y = (rect.top - pageRect.top) / currentZoom;
                const width = rect.width / currentZoom;
                let height = rect.height / currentZoom;

                if (height > 25) height = 16;
                if (width > 0 && height > 0) {
                    rawRects.push({ x, y, width, height });
                }
            }

            annotationRects = [];
            rawRects.forEach(r => {
                let existing = annotationRects.find(ar => Math.abs(ar.y - r.y) < 4);
                if (existing) {
                    let rightEnd = Math.max(existing.x + existing.width, r.x + r.width);
                    existing.x = Math.min(existing.x, r.x);
                    existing.width = rightEnd - existing.x;
                } else {
                    annotationRects.push(r);
                }
            });

            if (annotationRects.length === 0) return;

            const firstRect = clientRects[0];
            const viewer = document.getElementById("viewerWrapper");
            const viewerRect = viewer.getBoundingClientRect();

            const popup = document.getElementById("addCommentPopup");
            popup.style.left = Math.min(firstRect.left - viewerRect.left, viewer.clientWidth - 120) + "px";
            popup.style.top = (firstRect.bottom - viewerRect.top + viewer.scrollTop + 8) + "px";
            popup.classList.remove("hidden");
        });

        document.addEventListener("click", function (e) {
            if (!e.target.closest(".annotation-card") && !e.target.closest(".pdf-highlight-overlay")) {
                document.querySelectorAll(".annotation-card").forEach(card => {
                    card.classList.remove("active", "ring-2", "ring-indigo-500");
                });
                document.querySelectorAll(".pdf-highlight-overlay").forEach(el => {
                    el.classList.remove("active");
                });
            }
        });

        function openCommentBox() {
            document.getElementById("addCommentPopup").classList.add("hidden");
            const box = document.getElementById("highlightCommentBox");
            const popup = document.getElementById("addCommentPopup");
            
            box.style.left = popup.style.left;
            box.style.top = popup.style.top;

            document.getElementById("selectedHighlightText").textContent = `"${activeSelectedText}"`;
            box.classList.remove("hidden");

            const commentInput = document.getElementById("highlightCommentInput");
            commentInput.focus();

            if (savedRange) {
                const sel = window.getSelection();
                sel.removeAllRanges();
                sel.addRange(savedRange);
            }
        }

        function closeHighlightBox() {
            document.getElementById("highlightCommentInput").value = "";
            document.getElementById("highlightCommentBox").classList.add("hidden");
            document.getElementById("addCommentPopup").classList.add("hidden");
            savedRange = null;
            window.getSelection().removeAllRanges();
            activeSelectedText = "";
            annotationRects = [];
        }

        async function saveHighlightAnnotation() {
            const comment = document.getElementById("highlightCommentInput").value.trim();
            if (!comment) {
                alert("Please enter a comment.");
                return;
            }

            try {
                const response = await fetch("/manuscripts/{{ $manuscript->id }}/files/{{ $mainFile->id }}/annotations", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json",
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        manuscript_file_id: fileId,
                        selected_text: activeSelectedText,
                        comment: comment,
                        page_number: currentPage,
                        rects: annotationRects,
                        x: annotationRects[0]?.x || 0,
                        y: annotationRects[0]?.y || 0,
                        width: annotationRects[0]?.width || 0,
                        height: annotationRects[0]?.height || 0
                    })
                });

                const data = await response.json();
                if (!data.success) {
                    alert("Unable to save annotation.");
                    return;
                }

                if (!Array.isArray(annotations)) annotations = [];
                annotations.push(data.annotation);
                appendAnnotationCard(data.annotation);
                drawHighlights();
                closeHighlightBox();
                activateAnnotation(data.annotation.id);

            } catch (error) {
                console.error("SAVE ERROR:", error);
                alert("Server error.");
            }
        }

        function deleteAnnotation(event, id) {
            event.stopPropagation();
            annotationToDeleteId = id;
            document.getElementById("deleteConfirmModal").classList.remove("hidden");
        }

        function closeDeleteModal() {
            annotationToDeleteId = null;
            document.getElementById("deleteConfirmModal").classList.add("hidden");
        }

        document.getElementById("confirmDeleteBtn").addEventListener("click", async function () {
            if (!annotationToDeleteId) return;

            const id = annotationToDeleteId;
            closeDeleteModal();

            try {
                const response = await fetch(`/annotations/${id}`, {
                    method: "DELETE",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json",
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
                    }
                });

                const data = await response.json();
                if (!data.success) {
                    alert("Unable to delete annotation.");
                    return;
                }

                if (Array.isArray(annotations)) {
                    annotations = annotations.filter(a => String(a.id) !== String(id));
                } else {
                    annotations = [];
                }

                const card = document.getElementById("annotation-" + id);
                if (card) card.remove();

                const total = Array.isArray(annotations) ? annotations.length : 0;
                document.getElementById("commentCount").innerText = total;
                document.getElementById("feedCountBadge").innerText = total;

                if (total === 0) {
                    document.getElementById("alignedAnnotationList").innerHTML = `
                        <div id="emptyAnnotationState" class="text-center py-20 text-gray-400 text-xs">
                            No annotations yet. Highlight text on the left to add notes.
                        </div>
                    `;
                }

                document.querySelectorAll(`.pdf-highlight-overlay[data-id="${id}"]`).forEach(el => el.remove());

            } catch (error) {
                console.error("DELETE ERROR:", error);
                alert("Server error during deletion.");
            }
        });

        function toggleFullText(event, id) {
            event.stopPropagation();
            const snippet = document.getElementById(`text-snippet-${id}`);
            const btn = document.getElementById(`btn-toggle-${id}`);

            if (snippet.classList.contains("line-clamp-3")) {
                snippet.classList.remove("line-clamp-3");
                btn.textContent = "Show less";
            } else {
                snippet.classList.add("line-clamp-3");
                btn.textContent = "Show more";
            }
        }

        function appendAnnotationCard(annotation) {
            const container = document.getElementById("alignedAnnotationList");
            const emptyState = document.getElementById("emptyAnnotationState");
            if (emptyState) emptyState.remove();

            const div = document.createElement("div");
            div.id = "annotation-" + annotation.id;
            div.className = "annotation-card mb-3 p-3 bg-gray-50 rounded-2xl border border-gray-200 space-y-2 text-xs shadow-sm cursor-pointer transition-all duration-200 relative group";
            div.onclick = () => activateAnnotation(annotation.id);

            const firstName = annotation.user?.first_name ?? "Admin";
            const lastName = annotation.user?.last_name ?? "";
            const isLongText = annotation.selected_text && annotation.selected_text.length > 100;

            div.innerHTML = `
                <div class="flex justify-between items-center text-gray-500 border-b pb-1.5">
                    <span class="font-bold text-gray-800">${firstName} ${lastName}</span>
                    <div class="flex items-center gap-2">
                        <span class="text-[10px]">Just now</span>
                        <button type="button" onclick="deleteAnnotation(event, '${annotation.id}')" class="text-gray-400 hover:text-red-600 font-bold px-1.5 py-0.5 rounded hover:bg-red-50 transition cursor-pointer" title="Delete annotation">
                            🗑
                        </button>
                    </div>
                </div>
                <div class="bg-yellow-50 border-l-2 border-yellow-400 p-2 rounded text-gray-700 italic">
                    <p class="${isLongText ? 'line-clamp-3' : ''} text-xs" id="text-snippet-${annotation.id}">"${escapeHtml(annotation.selected_text)}"</p>
                    ${isLongText ? `<button type="button" onclick="toggleFullText(event, '${annotation.id}')" class="text-[10px] text-indigo-600 font-bold mt-1 hover:underline focus:outline-none" id="btn-toggle-${annotation.id}">Show more</button>` : ''}
                </div>
                <p class="text-gray-800 font-medium pt-1">
                    ${escapeHtml(annotation.comment)}
                </p>
            `;

            container.append(div);
            const total = Array.isArray(annotations) ? annotations.length : 0;
            document.getElementById("commentCount").innerText = total;
            document.getElementById("feedCountBadge").innerText = total;
        }

        function escapeHtml(text) {
            const div = document.createElement("div");
            div.textContent = text ?? "";
            return div.innerHTML;
        }

        function activateAnnotation(id) {
            document.querySelectorAll(".annotation-card").forEach(card => {
                card.classList.remove("active", "ring-2", "ring-indigo-500");
            });
            document.querySelectorAll(".pdf-highlight-overlay").forEach(el => {
                el.classList.remove("active");
            });

            const card = document.getElementById("annotation-" + id);
            if (card) {
                card.classList.add("active", "ring-2", "ring-indigo-500");
                card.scrollIntoView({ behavior: "smooth", block: "nearest" });
            }

            const targets = document.querySelectorAll(`.pdf-highlight-overlay[data-id="${id}"]`);
            targets.forEach((t, index) => {
                t.classList.add("active");
                if (index === 0) {
                    t.scrollIntoView({ behavior: "smooth", block: "center" });
                }
            });
        }

        function drawHighlights() {
            document.querySelectorAll(".pdf-highlight-overlay").forEach(el => el.remove());

            if (!Array.isArray(annotations)) return;

            annotations.forEach(annotation => {
                const page = document.querySelector(`.pdf-page-wrapper[data-page="${annotation.page_number}"]`);
                if (!page) return;

                let rects = annotation.rects;
                if (typeof rects === 'string') {
                    try { rects = JSON.parse(rects); } catch (e) { rects = []; }
                }

                if (!rects || rects.length === 0) {
                    rects = [{
                        x: annotation.x,
                        y: annotation.y,
                        width: annotation.width,
                        height: annotation.height
                    }];
                }

                rects.forEach(rect => {
                    const highlightEl = document.createElement("div");
                    highlightEl.className = "pdf-highlight-overlay";
                    highlightEl.dataset.id = annotation.id;

                    highlightEl.style.left = (rect.x) + "px";
                    highlightEl.style.top = (rect.y) + "px";
                    highlightEl.style.width = (rect.width) + "px";
                    highlightEl.style.height = (rect.height) + "px";

                    highlightEl.addEventListener("click", (e) => {
                        e.stopPropagation();
                        activateAnnotation(annotation.id);
                    });

                    page.appendChild(highlightEl);
                });
            });
        }
    </script>
</x-app-layout>