<x-public-layout :title="$manuscript->title.' — '.$journal->title">

    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-10 sm:py-14">

    <a href="{{ route('public.issues.show', [$journal, $issue]) }}" class="inline-flex items-center gap-1 text-xs font-medium text-[#56657F] hover:text-[#1F2B4D] transition-colors">
        &larr; {{ $issue->label() }}
    </a>

    <div class="mt-6 bg-white border border-blue-100 rounded-2xl shadow-[0_10px_30px_rgba(37,99,235,0.06)] p-6 sm:p-8">
        <p class="text-xs text-[#1F2B4D] font-semibold">{{ $journal->title }} &middot; {{ $issue->label() }}</p>

        <h1 class="mt-2 text-xl font-semibold text-gray-900 leading-snug">{{ $manuscript->title }}</h1>
        @if ($manuscript->subtitle)
            <p class="text-sm text-gray-500 mt-1">{{ $manuscript->subtitle }}</p>
        @endif

        @php
            // Primary author (User) + co-authors, each paired with its own
            // affiliation — authorProfile->affiliation for the primary
            // author, co_authors.affiliation for the rest. Built as a list
            // of ['name', 'affiliation'] pairs rather than two separate
            // implode()s so each author's affiliation renders directly
            // next to their own name, not lumped at the end.
            $authors = collect([
                $manuscript->user ? [
                    'name' => trim("{$manuscript->user->first_name} {$manuscript->user->last_name}"),
                    'affiliation' => $manuscript->user->authorProfile?->affiliation,
                    'email' => $manuscript->user->email,
                    'is_corresponding' => $manuscript->primary_author_is_corresponding,
                ] : null,
            ])
                ->merge($manuscript->coAuthors->map(fn ($co) => [
                    'name' => $co->name,
                    'affiliation' => $co->affiliation,
                    'email' => $co->email,
                    'is_corresponding' => $co->is_corresponding,
                ]))
                ->filter(fn ($author) => filled($author['name'] ?? null))
                ->values();

            $correspondingAuthor = $authors->firstWhere('is_corresponding', true);

            // Built as plain HTML strings here (rather than chained inline
            // @if/@endif in the markup below) so nothing sits jammed
            // together with no whitespace between directives — that
            // pattern previously produced a Blade compile error.
            $authorHtml = $authors->map(function ($author, $index) use ($authors) {
                $html = '<span class="font-medium text-gray-900">'.e($author['name']).'</span>';

                if ($author['is_corresponding']) {
                    $html .= '<sup class="text-[#1F2B4D]" title="Corresponding author">*</sup>';
                }

                if ($author['affiliation']) {
                    $html .= '<span class="text-gray-500">, '.e($author['affiliation']).'</span>';
                }

                if ($index < $authors->count() - 1) {
                    $html .= '<span class="text-gray-400">; </span>';
                }

                return $html;
            })->implode('');
        @endphp
        <p class="mt-3 text-sm text-gray-700 leading-relaxed">{!! $authorHtml !!}</p>
        @if ($correspondingAuthor && $correspondingAuthor['email'])
            <p class="mt-1 text-xs text-gray-500">
                <sup class="text-[#1F2B4D]">*</sup> Corresponding author:
                <a href="mailto:{{ $correspondingAuthor['email'] }}" class="text-[#1F2B4D] hover:underline">{{ $correspondingAuthor['email'] }}</a>
            </p>
        @endif

        @php
            // Explicit middot separators (matching the "Journal · Vol X"
            // pattern used in the header line above) rather than relying
            // solely on a flex gap for spacing — keeps this row visually
            // correct even before a fresh asset build picks up new
            // Tailwind utility combinations.
            $metaParts = collect([
                $manuscript->subjectArea?->name,
                $manuscript->starting_page
                    ? 'pp. '.$manuscript->starting_page.($manuscript->ending_page ? '–'.$manuscript->ending_page : '')
                    : null,
                $manuscript->license,
            ])->filter();
        @endphp
        <div class="mt-4 flex flex-wrap items-center gap-y-1 text-xs text-gray-500">
            @foreach ($metaParts as $index => $part)
                <span>{{ $part }}</span>
                @if (!$loop->last || $manuscript->doi)
                    <span class="mx-2 text-gray-300">&middot;</span>
                @endif
            @endforeach
            @if ($manuscript->doi)
                <a href="https://doi.org/{{ $manuscript->doi }}" target="_blank" class="text-[#1F2B4D] hover:underline">
                    doi.org/{{ $manuscript->doi }}
                </a>
            @endif
        </div>

        @if ($manuscript->abstract)
            <h2 class="mt-6 text-sm font-semibold text-gray-700 uppercase tracking-wide">Abstract</h2>
            <p class="mt-2 text-sm text-gray-700 leading-relaxed">{{ $manuscript->abstract }}</p>
        @endif

        @if ($manuscript->ai_declaration)
            <h2 class="mt-6 text-sm font-semibold text-gray-700 uppercase tracking-wide">AI Declaration Statement</h2>
            <p class="mt-2 text-sm text-gray-700 leading-relaxed">{{ $manuscript->ai_declaration }}</p>
        @endif

        @if ($manuscript->acknowledgement)
            <h2 class="mt-6 text-sm font-semibold text-gray-700 uppercase tracking-wide">Acknowledgement</h2>
            <p class="mt-2 text-sm text-gray-700 leading-relaxed">{{ $manuscript->acknowledgement }}</p>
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
                   class="inline-flex items-center gap-2 text-sm bg-[#1F2B4D] text-white px-4 py-2 rounded-lg hover:bg-[#2E4374] transition">
                    Download PDF
                </a>
            @endif
            <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('citation-text').innerText)"
                    class="text-sm text-[#1F2B4D] border border-[#1F2B4D]/30 px-4 py-2 rounded-lg hover:bg-[#1F2B4D]/5 transition">
                Copy Citation
            </button>
        </div>

        <div class="mt-4 bg-gray-50 border border-gray-200 rounded-lg p-4">
            <p id="citation-text" class="text-xs text-gray-600 leading-relaxed">{{ $manuscript->citation }}</p>
        </div>
    </div>

    </div>

</x-public-layout>