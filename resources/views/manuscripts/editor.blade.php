<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight flex items-center justify-between">
            <span>{{ __('Inline Document Editor: ') }} {{ $manuscript->reference_no }}</span>
            <span class="text-xs bg-indigo-100 text-indigo-800 px-3 py-1 rounded-full font-bold" id="versionBadge">
                Version {{ $mainFile->version ?? 1 }}
            </span>
        </h2>
    </x-slot>

    @php
        $rawFileName = $mainFile ? ($mainFile->original_name ?? basename($mainFile->file_path)) : 'document.docx';
        $fileStreamUrl = route('files.stream', ['file' => $mainFile->id, 'filename' => $rawFileName]);
        $baseSaveUrl = route('files.update', ['file' => $mainFile->id]);
    @endphp

    <div class="py-4 px-4 sm:px-6 max-w-5xl mx-auto w-full space-y-4">
        <!-- TOP TOOLBAR WITH EDITABLE FILE NAME -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3 text-xs font-semibold text-gray-700">
                <a href="{{ $backUrl }}" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg font-bold transition flex items-center gap-1 cursor-pointer">
                    &larr; Back to Workflow
                </a>
                <span class="text-gray-300">|</span>
                
                <!-- EDITABLE FILE NAME INPUT -->
                <div class="flex items-center gap-1.5 bg-indigo-50 border border-indigo-200 px-2.5 py-1 rounded-lg">
                    <span class="text-indigo-700 font-bold">📄</span>
                    <input 
                        type="text" 
                        id="customFileNameInput" 
                        value="{{ $rawFileName }}" 
                        class="bg-transparent border-0 p-0 text-xs font-bold text-indigo-900 focus:ring-0 w-64 sm:w-80"
                        title="Click to rename file"
                        placeholder="Enter file name..."
                    />
                    <span class="text-[10px] text-indigo-500 italic">(Editable)</span>
                </div>
            </div>
            
            <div class="flex items-center gap-2 text-xs">
                <span id="saveStatusIndicator" class="text-emerald-600 font-bold hidden flex items-center gap-1">
                    <span>✅ Saved as new revision (v{{ ($mainFile->version ?? 1) + 1 }})!</span>
                </span>
                <span class="text-gray-500 italic">
                    💡 Click <strong>File &rarr; Save</strong> in the editor to create <strong>v{{ ($mainFile->version ?? 1) + 1 }}</strong>
                </span>
            </div>
        </div>

        <!-- DOCX VIEWER / INLINE EDITOR CARD -->
        <div class="bg-white rounded-b-2xl shadow-xl overflow-hidden p-6 min-h-[80vh] border border-gray-200 flex justify-center">
            <div id="app" class="w-full h-[75vh]">
                <docx-viewer 
                    id="docxViewerInstance"
                    file-url="{{ $fileStreamUrl }}"
                    save-url="{{ $baseSaveUrl }}"
                />
            </div>
        </div>

        @vite(['resources/js/app.js'])
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const fileNameInput = document.getElementById('customFileNameInput');
            const docxViewer = document.querySelector('docx-viewer');
            const baseSaveUrl = "{{ $baseSaveUrl }}";

            if (fileNameInput && docxViewer) {
                fileNameInput.addEventListener('input', function () {
                    const customName = encodeURIComponent(this.value.trim());
                    docxViewer.setAttribute('save-url', baseSaveUrl + '?custom_name=' + customName);
                });
            }
        });
    </script>
</x-app-layout>