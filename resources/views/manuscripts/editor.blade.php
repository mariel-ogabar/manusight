<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight flex items-center justify-between">
            <span>{{ __('Inline Document Editor: ') }} {{ $manuscript->reference_no }}</span>
            <span class="text-xs bg-indigo-100 text-indigo-800 px-3 py-1 rounded-full font-bold" id="versionBadge">Version {{ $mainFile->version ?? 1 }}</span>
        </h2>
    </x-slot>

    <!-- QUILL RICH TEXT, MAMMOTH, & HTML-TO-DOCX LIBRARIES -->
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mammoth/1.6.0/mammoth.browser.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/html-docx-js@0.3.1/dist/html-docx.js"></script>

    @php
        $fileStreamUrl = route('files.stream', ['file' => $mainFile->id, 'filename' => $mainFile->original_name ?: 'document.docx']);
    @endphp

    <style>
        .ql-toolbar.ql-snow {
            border-top-left-radius: 1rem;
            border-top-right-radius: 1rem;
            border-color: #e5e7eb !important;
            background-color: #f9fafb;
            padding: 0.75rem 1rem;
        }
        .ql-container.ql-snow {
            border-bottom-left-radius: 1rem;
            border-bottom-right-radius: 1rem;
            border-color: #e5e7eb !important;
            font-family: inherit;
            font-size: 0.95rem;
        }
        .ql-editor {
            min-height: 65vh;
            padding: 1.5rem;
            line-height: 1.7;
        }
        .ql-editor img {
            max-width: 100%;
            height: auto;
            border-radius: 0.5rem;
            margin: 1rem auto;
        }
    </style>

    <div class="py-6 px-4 sm:px-6 max-w-6xl mx-auto w-full space-y-4" id="editorRoot" data-file-url="{{ $fileStreamUrl }}">

        <!-- Top Toolbar -->
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-gray-200 flex items-center justify-between">
            <div class="flex items-center space-x-3 text-sm">
                <a href="{{ $backUrl }}" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl font-bold transition flex items-center gap-1 text-xs">
                    &larr; Back to Workflow
                </a>
                <span class="text-gray-300">|</span>
                <span class="font-semibold text-gray-800 text-xs truncate max-w-md">
                    📄 {{ $mainFile->original_name ?: basename($mainFile->file_path) }}
                </span>
                <span id="loadingIndicator" class="text-xs text-indigo-600 font-medium italic hidden flex items-center gap-1">
                    <span>⏳ Loading document content...</span>
                </span>
            </div>

            <div class="flex items-center space-x-3">
                <span id="saveStatus" class="text-xs text-gray-500 font-medium italic hidden">Generating &amp; Saving DOCX...</span>
                <button type="button" id="saveBtn" onclick="saveContent()" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md transition flex items-center gap-1.5 cursor-pointer">
                    💾 Save Changes (.docx)
                </button>
            </div>
        </div>

        <!-- Notification Banner -->
        <div id="alertSuccess" class="hidden p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-semibold flex items-center justify-between">
            <span>✅ Manuscript revisions saved successfully as a new .docx version!</span>
            <button onclick="this.parentElement.classList.add('hidden')" class="text-emerald-600 font-bold cursor-pointer">✕</button>
        </div>

        <!-- Editor Container Card -->
        <div class="bg-white shadow-xl rounded-2xl border border-gray-200 overflow-hidden">
            <div id="quillEditor">
                {!! $initialContent !!}
            </div>
        </div>

    </div>

    <script>
        // 1. Initialize Quill Rich Text Editor with Default Snow Toolbar
        const quill = new Quill('#quillEditor', {
            theme: 'snow',
            placeholder: 'Type or edit manuscript content here...'
        });

        // 2. Load and Convert DOCX content via Mammoth
        document.addEventListener("DOMContentLoaded", async function () {
            const root = document.getElementById('editorRoot');
            const fileUrl = root ? root.dataset.fileUrl : null;
            const loadingIndicator = document.getElementById('loadingIndicator');

            if (fileUrl) {
                if (loadingIndicator) loadingIndicator.classList.remove('hidden');
                try {
                    const response = await fetch(fileUrl);
                    if (!response.ok) throw new Error('Network response was not ok');
                    const arrayBuffer = await response.arrayBuffer();

                    const result = await mammoth.convertToHtml({ arrayBuffer: arrayBuffer });
                    
                    if (result && result.value && result.value.trim().length > 0) {
                        quill.root.innerHTML = result.value;
                    }
                } catch (error) {
                    console.error("DOCX extraction error:", error);
                } finally {
                    if (loadingIndicator) loadingIndicator.classList.add('hidden');
                }
            }
        });

        // 3. Convert HTML from Editor to DOCX and Save to Server
        async function saveContent() {
            const saveBtn = document.getElementById('saveBtn');
            const saveStatus = document.getElementById('saveStatus');
            const alertSuccess = document.getElementById('alertSuccess');

            const htmlContent = `<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>${quill.root.innerHTML}</body></html>`;

            saveBtn.disabled = true;
            saveBtn.classList.add('opacity-50', 'cursor-not-allowed');
            saveStatus.classList.remove('hidden');

            try {
                // I-convert ang HTML mula sa editor papuntang totoong DOCX Blob
                const convertedDocx = htmlDocx.asBlob(htmlContent);

                const formData = new FormData();
                formData.append('docx_file', convertedDocx, 'manuscript.docx');

                const response = await fetch("{{ route('manuscripts.editor.save', [$manuscript->id, $mainFile->id]) }}", {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    alertSuccess.classList.remove('hidden');
                    alertSuccess.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

                    if (data.version) {
                        const badge = document.getElementById('versionBadge');
                        if (badge) badge.innerText = 'Version ' + data.version;
                    }

                    if (data.new_file_id) {
                        const newUrl = `/manuscripts/{{ $manuscript->id }}/files/${data.new_file_id}/editor`;
                        window.history.replaceState({}, '', newUrl);
                    }

                    setTimeout(() => {
                        alertSuccess.classList.add('hidden');
                    }, 5000);
                } else {
                    alert("Unable to save changes: " + (data.message || 'Please try again.'));
                }
            } catch (error) {
                console.error("SAVE ERROR:", error);
                alert("Server error while saving DOCX.");
            } finally {
                saveBtn.disabled = false;
                saveBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                saveStatus.classList.add('hidden');
            }
        }
    </script>
</x-app-layout>