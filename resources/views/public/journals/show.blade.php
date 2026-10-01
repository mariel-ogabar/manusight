<x-public-layout :title="$journal->title.' — Manusight'">

    <div class="max-w-[1200px] mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 space-y-6 font-sans text-xs">

        <a href="{{ route('public.journals.index') }}" class="inline-flex items-center gap-1 text-xs font-medium text-gray-500 hover:text-gray-900 transition-colors">&larr; All journals</a>

        <div class="mt-4 flex items-start gap-5 bg-white border border-gray-200 rounded-2xl shadow-xs p-6">
            @if ($journal->cover_image_path)
                <img src="{{ Storage::url($journal->cover_image_path) }}"
                     class="w-20 h-20 rounded-xl object-cover flex-shrink-0" alt="">
            @else
                <div class="w-20 h-20 rounded-xl bg-gray-100 flex items-center justify-center flex-shrink-0 text-[#11244E] font-serif font-bold text-lg border border-gray-200">
                    {{ $journal->abbreviation ?? substr($journal->title, 0, 2) }}
                </div>
            @endif
            <div class="min-w-0 space-y-1">
                <h1 class="text-xl font-bold text-[#11244E]">{{ $journal->title }}</h1>
                <p class="text-xs text-gray-500 font-mono">
                    @if ($journal->online_issn) ISSN {{ $journal->online_issn }} (online) @endif
                    @if ($journal->print_issn) &middot; ISSN {{ $journal->print_issn }} (print) @endif
                </p>
                @if ($journal->description)
                    <div class="mt-3 text-xs text-gray-700 leading-relaxed">
                        {!! $journal->description !!}
                    </div>
                @endif
            </div>
        </div>

        <h2 class="mt-8 mb-4 text-[11px] font-bold text-gray-400 uppercase tracking-wider">Published Issues</h2>

        <div class="space-y-3">
            @forelse ($issues as $issue)
                <a href="{{ route('public.issues.show', [$journal, $issue]) }}"
                   class="group flex items-center justify-between bg-white border border-gray-200 rounded-2xl shadow-xs px-6 py-4 hover:bg-gray-50 hover:border-gray-300 transition">
                    <div class="min-w-0">
                        <p class="font-semibold text-gray-900 group-hover:text-[#11244E] transition-colors">{{ $issue->label() }}</p>
                        <p class="text-xs text-gray-600 mt-0.5">
                            {{ $issue->manuscripts()->count() }} {{ Str::plural('article', $issue->manuscripts()->count()) }}
                        </p>
                    </div>
                    <p class="text-xs text-gray-400 flex-shrink-0 ml-4 font-mono">
                        {{ $issue->published_at?->format('F j, Y') }}
                    </p>
                </a>
            @empty
                <div class="bg-white border border-gray-200 rounded-2xl shadow-xs px-6 py-10 text-center text-gray-500">
                    <p class="text-xs font-semibold text-gray-900">Nothing has been published in this journal yet.</p>
                    <p class="text-xs mt-1">Check back soon — new issues will appear here.</p>
                </div>
            @endforelse
        </div>

    </div>

</x-public-layout>