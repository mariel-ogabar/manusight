<x-public-layout :title="$issue->label().' — '.$journal->title">

    <a href="{{ route('public.journals.show', $journal) }}" class="text-xs text-gray-500 hover:text-[#11244E]">
        &larr; {{ $journal->title }}
    </a>

    <div class="mt-4 flex items-start justify-between gap-4 flex-wrap">
        <div>
            <h1 class="text-2xl font-semibold text-[#11244E]">{{ $issue->label() }}</h1>
            <p class="text-sm text-gray-500 mt-1">
                {{ $journal->title }} &middot; Published {{ $issue->published_at?->format('F j, Y') }}
            </p>
        </div>

        @if ($combinedFile)
            <a href="{{ route('public.files.download', $combinedFile) }}" target="_blank"
               class="inline-flex items-center gap-2 text-sm bg-[#11244E] text-white px-4 py-2 rounded-lg hover:bg-[#11244E]/90 transition">
                Download Full Issue
            </a>
        @endif
    </div>

    <h2 class="mt-10 text-sm font-semibold text-gray-700 uppercase tracking-wide">Table of Contents</h2>

    <div class="mt-4 divide-y divide-gray-200 bg-white border border-gray-200 rounded-xl overflow-hidden">
        @forelse ($manuscripts as $manuscript)
            <a href="{{ route('public.manuscripts.show', [$journal, $issue, $manuscript]) }}"
               class="block px-5 py-4 hover:bg-gray-50 transition">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <p class="font-medium text-gray-900">{{ $manuscript->title }}</p>
                        <p class="text-xs text-gray-500 mt-1">
                            {{ collect([$manuscript->user?->first_name.' '.$manuscript->user?->last_name])
                                ->merge($manuscript->coAuthors->pluck('name'))
                                ->filter()
                                ->implode(', ') }}
                        </p>
                    </div>
                    <p class="text-xs text-gray-400 flex-shrink-0">
                        @if ($manuscript->starting_page)
                            pp. {{ $manuscript->starting_page }}{{ $manuscript->ending_page ? '–'.$manuscript->ending_page : '' }}
                        @endif
                    </p>
                </div>
            </a>
        @empty
            <p class="px-5 py-4 text-sm text-gray-500">No manuscripts are attached to this issue.</p>
        @endforelse
    </div>

</x-public-layout>
