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
        $manuscriptVersions = $manuscriptVersions ?? $manuscript->versions ?? collect();
    @endphp

    <div class="py-4 px-4 sm:px-6 max-w-7xl mx-auto w-full space-y-4">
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

        <!-- MAIN CONTAINER WITH SPLIT LAYOUT (EDITOR + AUDIT HISTORY SIDEBAR) -->
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-4 min-h-[80vh]">
            
            <!-- LEFT SIDE: DOCX VIEWER / INLINE EDITOR (3 COLUMNS) -->
            <div class="lg:col-span-3 bg-white rounded-2xl shadow-xl overflow-hidden p-4 border border-gray-200 flex justify-center">
                <div id="app" class="w-full h-[75vh]">
                    <docx-viewer 
                        id="docxViewerInstance"
                        file-url="{{ $fileStreamUrl }}"
                        save-url="{{ $baseSaveUrl }}"
                    />
                </div>
            </div>

            <!-- RIGHT SIDEBAR: AUDIT & VERSION HISTORY PANEL (1 COLUMN) -->
            <div class="lg:col-span-1 bg-white rounded-2xl shadow-xl border border-gray-200 flex flex-col h-[78vh] overflow-hidden">
                <div class="p-4 border-b border-gray-200 bg-gray-50/50 flex items-center justify-between">
                    <h3 class="text-xs font-bold text-gray-800 flex items-center gap-2">
                        📜 Audit & Version History
                    </h3>
                    <span class="text-[10px] bg-indigo-100 text-indigo-800 font-bold px-2 py-0.5 rounded-full">
                        {{ $manuscriptVersions->count() }} Logs
                    </span>
                </div>

                <div class="flex-1 overflow-y-auto p-3 space-y-3">
                    <div class="bg-indigo-50 border border-indigo-100 p-2.5 rounded-xl text-[11px] text-indigo-900 leading-snug">
                        <strong>🛡️ Document Audit Log:</strong> Tracks manuscript edits, saves, and updates with user attribution.
                    </div>

                    <div id="editorVersionHistoryList" class="space-y-2.5">
                        @forelse($manuscriptVersions as $version)
                            <div class="p-3 bg-white border border-gray-200 rounded-xl shadow-2xs hover:border-indigo-300 transition text-xs space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="bg-indigo-100 text-indigo-800 px-2 py-0.5 rounded font-bold text-[11px]">
                                        {{ $version->version_label ?? 'v1.0' }}
                                    </span>
                                    <span class="text-[10px] text-gray-400">
                                        {{ $version->created_at->format('M d, Y • h:i A') }}
                                    </span>
                                </div>
                                <div class="pt-1 space-y-1">
                                    <p class="font-bold text-gray-800 text-[11px]">
                                        👤 {{ $version->user->first_name ?? ($version->user->name ?? 'User') }} {{ $version->user->last_name ?? '' }}
                                    </p>

                                    <p class="text-indigo-900 font-semibold text-[11px] bg-indigo-50/70 p-1.5 rounded border border-indigo-100">
                                        📝 {{ $version->change_summary ?? 'Modified manuscript text' }}
                                    </p>

                                    <!-- DINAMIKONG TEXT SNIPPET PREVIEW -->
                                    @php
                                        $isStaticFallback = in_array(trim($version->content ?? ''), [
                                            'Saved new manuscript version', 
                                            'Saved edited .docx content', 
                                            'Updated DOCX manuscript content'
                                        ]);
                                    @endphp

                                    @if(!empty($version->content) && !$isStaticFallback)
                                        <div class="bg-gray-50 p-2 rounded border border-gray-200 text-[10px] text-gray-700 font-mono leading-relaxed mt-1">
                                            "{{ Str::limit(strip_tags($version->content), 120) }}"
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-16 text-gray-400 text-xs">
                                No edit history recorded yet.
                            </div>
                        @endforelse
                    </div>
                </div>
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