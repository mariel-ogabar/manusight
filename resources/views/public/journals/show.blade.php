<x-public-layout :title="$journal->title.' — Manusight'">

    <a href="{{ route('public.journals.index') }}" class="text-xs text-gray-500 hover:text-[#11244E]">&larr; All journals</a>

    <div class="mt-4 flex items-start gap-5">
        @if ($journal->cover_image_path)
            <img src="{{ Storage::url($journal->cover_image_path) }}"
                 class="w-20 h-20 rounded-xl object-cover flex-shrink-0" alt="">
        @else
            <div class="w-20 h-20 rounded-xl bg-[#11244E]/10 flex items-center justify-center flex-shrink-0 text-[#11244E] font-semibold text-lg">
                {{ $journal->abbreviation ?? substr($journal->title, 0, 2) }}
            </div>
        @endif
        <div>
            <h1 class="text-2xl font-semibold text-[#11244E]">{{ $journal->title }}</h1>
            <p class="text-xs text-gray-500 mt-1">
                @if ($journal->online_issn) ISSN {{ $journal->online_issn }} (online) @endif
                @if ($journal->print_issn) &middot; ISSN {{ $journal->print_issn }} (print) @endif
            </p>
            @if ($journal->description)
                <p class="mt-3 text-sm text-gray-600 leading-relaxed">{{ $journal->description }}</p>
            @endif
        </div>
    </div>

    <h2 class="mt-10 text-sm font-semibold text-gray-700 uppercase tracking-wide">Published Issues</h2>

    <div class="mt-4 space-y-3">
        @forelse ($issues as $issue)
            <a href="{{ route('public.issues.show', [$journal, $issue]) }}"
               class="flex items-center justify-between bg-white border border-gray-200 rounded-xl px-5 py-4 hover:border-[#11244E]/40 hover:shadow-sm transition">
                <div>
                    <p class="font-medium text-gray-900">{{ $issue->label() }}</p>
                    <p class="text-xs text-gray-500 mt-0.5">
                        {{ $issue->manuscripts()->count() }} {{ Str::plural('article', $issue->manuscripts()->count()) }}
                    </p>
                </div>
                <p class="text-xs text-gray-400">
                    {{ $issue->published_at?->format('F j, Y') }}
                </p>
            </a>
        @empty
            <p class="text-sm text-gray-500">Nothing has been published in this journal yet.</p>
        @endforelse
    </div>

</x-public-layout>
