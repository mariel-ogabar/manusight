<x-public-layout :title="$manuscript->title.' — '.$journal->title">

    <a href="{{ route('public.issues.show', [$journal, $issue]) }}" class="text-xs text-gray-500 hover:text-[#11244E]">
        &larr; {{ $issue->label() }}
    </a>

    <div class="mt-4 bg-white border border-gray-200 rounded-xl p-6">
        <p class="text-xs text-[#11244E] font-medium">{{ $journal->title }} &middot; {{ $issue->label() }}</p>

        <h1 class="mt-2 text-xl font-semibold text-gray-900 leading-snug">{{ $manuscript->title }}</h1>
        @if ($manuscript->subtitle)
            <p class="text-sm text-gray-500 mt-1">{{ $manuscript->subtitle }}</p>
        @endif

        <p class="mt-3 text-sm text-gray-700">
            {{ collect([$manuscript->user?->first_name.' '.$manuscript->user?->last_name])
                ->merge($manuscript->coAuthors->pluck('name'))
                ->filter()
                ->implode(', ') }}
        </p>

        <div class="mt-4 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-500">
            @if ($manuscript->subjectArea)
                <span>{{ $manuscript->subjectArea->name }}</span>
            @endif
            @if ($manuscript->starting_page)
                <span>pp. {{ $manuscript->starting_page }}{{ $manuscript->ending_page ? '–'.$manuscript->ending_page : '' }}</span>
            @endif
            @if ($manuscript->license)
                <span>{{ $manuscript->license }}</span>
            @endif
            @if ($manuscript->doi)
                <a href="https://doi.org/{{ $manuscript->doi }}" target="_blank" class="text-[#11244E] hover:underline">
                    doi.org/{{ $manuscript->doi }}
                </a>
            @endif
        </div>

        @if ($manuscript->abstract)
            <h2 class="mt-6 text-sm font-semibold text-gray-700 uppercase tracking-wide">Abstract</h2>
            <p class="mt-2 text-sm text-gray-700 leading-relaxed">{{ $manuscript->abstract }}</p>
        @endif

        @if ($manuscript->keywords->isNotEmpty())
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach ($manuscript->keywords as $keyword)
                    <span class="text-xs bg-gray-100 text-gray-600 px-2.5 py-1 rounded-full">{{ $keyword->keyword }}</span>
                @endforeach
            </div>
        @endif

        <div class="mt-6 flex flex-wrap items-center gap-3">
            @if ($finalFile)
                <a href="{{ route('public.files.download', $finalFile) }}" target="_blank"
                   class="inline-flex items-center gap-2 text-sm bg-[#11244E] text-white px-4 py-2 rounded-lg hover:bg-[#11244E]/90 transition">
                    Download PDF
                </a>
            @endif
            <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('citation-text').innerText)"
                    class="text-sm text-[#11244E] border border-[#11244E]/30 px-4 py-2 rounded-lg hover:bg-[#11244E]/5 transition">
                Copy Citation
            </button>
        </div>

        <div class="mt-4 bg-gray-50 border border-gray-200 rounded-lg p-4">
            <p id="citation-text" class="text-xs text-gray-600 leading-relaxed">{{ $manuscript->citation }}</p>
        </div>
    </div>

</x-public-layout>
