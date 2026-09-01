<x-public-layout :title="$issue->label().' — '.$journal->title">

    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-10 sm:py-14">

        <a href="{{ route('public.journals.show', $journal) }}" class="inline-flex items-center gap-1 text-xs font-medium text-[#56657F] hover:text-[#1F2B4D] transition-colors">
            &larr; {{ $journal->title }}
        </a>

        <div class="mt-6 flex items-start justify-between gap-4 flex-wrap bg-white border border-blue-100 rounded-2xl shadow-[0_10px_30px_rgba(37,99,235,0.06)] p-6">
            <div>
                <h1 class="text-2xl font-bold text-[#1F2B4D]">{{ $issue->label() }}</h1>
                <p class="text-sm text-[#56657F] mt-1">
                    {{ $journal->title }} &middot; Published {{ $issue->published_at?->format('F j, Y') }}
                </p>
            </div>

            @if ($combinedFile)
                <a href="{{ route('public.files.download', $combinedFile) }}" target="_blank"
                   class="inline-flex items-center gap-2 text-sm font-semibold bg-[#1F2B4D] text-white px-4 py-2.5 rounded-xl hover:bg-[#2E4374] transition shadow-sm">
                    Download Full Issue
                </a>
            @endif
        </div>

        <h2 class="mt-10 mb-4 text-sm font-semibold text-gray-700 uppercase tracking-wide">Table of Contents</h2>

        <div class="divide-y divide-blue-100 bg-white border border-blue-100 rounded-2xl shadow-[0_10px_30px_rgba(37,99,235,0.06)] overflow-hidden">
            @forelse ($manuscripts as $manuscript)
                <a href="{{ route('public.manuscripts.show', [$journal, $issue, $manuscript]) }}"
                   class="group block px-5 py-4 hover:bg-blue-50/40 transition">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <p class="font-medium text-gray-900 group-hover:text-blue-700 transition-colors">{{ $manuscript->title }}</p>
                            <p class="text-xs text-[#56657F] mt-1">
                                {{ collect([$manuscript->user?->first_name.' '.$manuscript->user?->last_name])
                                    ->merge($manuscript->coAuthors->pluck('name'))
                                    ->filter()
                                    ->implode(', ') }}
                            </p>
                            @php
                                // TOC rows stay compact — just the lead affiliation
                                // (primary author's, falling back to the first
                                // co-author's) rather than every author's, which
                                // belongs on the manuscript's own page.
                                $leadAffiliation = $manuscript->user?->authorProfile?->affiliation
                                    ?? $manuscript->coAuthors->pluck('affiliation')->filter()->first();
                            @endphp
                            @if ($leadAffiliation)
                                <p class="text-[11px] text-gray-400 mt-0.5">{{ $leadAffiliation }}</p>
                            @endif
                        </div>
                        <p class="text-xs text-gray-400 flex-shrink-0">
                            @if ($manuscript->starting_page)
                                pp. {{ $manuscript->starting_page }}{{ $manuscript->ending_page ? '–'.$manuscript->ending_page : '' }}
                            @endif
                        </p>
                    </div>
                </a>
            @empty
                <p class="px-5 py-14 text-sm text-[#56657F] text-center">No manuscripts are attached to this issue.</p>
            @endforelse
        </div>

    </div>

</x-public-layout>