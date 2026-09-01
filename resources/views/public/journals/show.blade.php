<x-public-layout :title="$journal->title.' — Manusight'">

    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-10 sm:py-14">

        <a href="{{ route('public.journals.index') }}" class="inline-flex items-center gap-1 text-xs font-medium text-[#56657F] hover:text-[#1F2B4D] transition-colors">&larr; All journals</a>

        <div class="mt-6 flex items-start gap-5 bg-white border border-blue-100 rounded-2xl shadow-[0_10px_30px_rgba(37,99,235,0.06)] p-6">
            @if ($journal->cover_image_path)
                <img src="{{ Storage::url($journal->cover_image_path) }}"
                     class="w-20 h-20 rounded-xl object-cover flex-shrink-0" alt="">
            @else
                <div class="w-20 h-20 rounded-xl bg-[#1F2B4D]/10 flex items-center justify-center flex-shrink-0 text-[#1F2B4D] font-serif font-bold text-lg">
                    {{ $journal->abbreviation ?? substr($journal->title, 0, 2) }}
                </div>
            @endif
            <div class="min-w-0">
                <h1 class="text-2xl font-bold text-[#1F2B4D]">{{ $journal->title }}</h1>
                <p class="text-xs text-[#56657F] mt-1">
                    @if ($journal->online_issn) ISSN {{ $journal->online_issn }} (online) @endif
                    @if ($journal->print_issn) &middot; ISSN {{ $journal->print_issn }} (print) @endif
                </p>
                @if ($journal->description)
                    <p class="mt-3 text-sm text-[#56657F] leading-relaxed">{{ $journal->description }}</p>
                @endif
            </div>
        </div>

        <h2 class="mt-10 mb-4 text-sm font-semibold text-gray-700 uppercase tracking-wide">Published Issues</h2>

        <div class="space-y-3">
            @forelse ($issues as $issue)
                <a href="{{ route('public.issues.show', [$journal, $issue]) }}"
                   class="group flex items-center justify-between bg-white border border-blue-100 rounded-2xl shadow-[0_10px_30px_rgba(37,99,235,0.06)] px-5 py-4 hover:shadow-[0_15px_40px_rgba(37,99,235,0.12)] hover:border-blue-200 transition">
                    <div class="min-w-0">
                        <p class="font-semibold text-[#1F2B4D] group-hover:text-blue-700 transition-colors">{{ $issue->label() }}</p>
                        <p class="text-xs text-[#56657F] mt-0.5">
                            {{ $issue->manuscripts()->count() }} {{ Str::plural('article', $issue->manuscripts()->count()) }}
                        </p>
                    </div>
                    <p class="text-xs text-gray-400 flex-shrink-0 ml-4">
                        {{ $issue->published_at?->format('F j, Y') }}
                    </p>
                </a>
            @empty
                <div class="bg-white border border-blue-100 rounded-2xl shadow-[0_10px_30px_rgba(37,99,235,0.06)] px-6 py-14 text-center">
                    <p class="text-sm font-medium text-[#1F2B4D]">Nothing has been published in this journal yet.</p>
                    <p class="text-xs text-[#56657F] mt-1">Check back soon — new issues will appear here.</p>
                </div>
            @endforelse
        </div>

    </div>

</x-public-layout>