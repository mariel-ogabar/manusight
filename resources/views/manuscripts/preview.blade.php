<x-app-layout>
    @php
        $previewPath = $mainFile ? ($mainFile->pdf_preview_path ?? $mainFile->file_path) : '';
        $fileNameForUrl = $mainFile ? ($mainFile->original_name ?? basename($mainFile->file_path)) : 'document.pdf';
        $previewPdfUrl = $mainFile ? route('files.stream', ['file' => $mainFile->id, 'filename' => $fileNameForUrl]) : '';;
        $fileName = $mainFile ? ($mainFile->original_name ?? basename($mainFile->file_path)) : 'Document Preview';
        
        $backUrl = auth()->user()->hasRole('author') 
            ? route('author.manuscripts.stage', [$manuscript->id, $manuscript->stage])
            : route('eic.manuscripts.stage', [$manuscript->id, $manuscript->stage]);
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
            
            <!-- ACTIONS: Ipakita ang Annotate button kung hindi author (o kung Editor/EIC) -->
            <div class="flex items-center gap-2">
                @if(!auth()->user()->hasRole('author'))
                    <a href="{{ route('manuscripts.annotate', [$manuscript->id, $mainFile->id]) }}" class="px-4 py-1.5 bg-[#11244E] hover:bg-indigo-900 text-white rounded-lg text-xs font-bold transition shadow-sm flex items-center gap-1.5">
                        ✏️ Open Annotate Mode
                    </a>
                @endif
                <a href="{{ Storage::url($mainFile->file_path) }}" target="_blank" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-xs font-bold transition">
                    Download File
                </a>
            </div>
        </div>

        <!-- PDF VIEWER CONTAINER (Clean, walang annotations) -->
        <div class="bg-white rounded-b-2xl shadow-xl overflow-hidden p-6 min-h-[80vh] border border-gray-200 flex justify-center">
            <iframe src="{{ $previewPdfUrl }}" class="w-full h-[75vh] rounded-lg border border-gray-200"></iframe>
        </div>
    </div>
</x-app-layout>