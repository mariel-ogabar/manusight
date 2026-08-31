<x-public-layout :title="'Journals — Manusight'">

    <h1 class="text-2xl font-semibold text-[#11244E]">Journals</h1>
    <p class="mt-1 text-sm text-gray-500">Browse published issues and manuscripts.</p>

    <div class="mt-8 grid gap-4 sm:grid-cols-2">
        @forelse ($journals as $journal)
            <a href="{{ route('public.journals.show', $journal) }}"
               class="block bg-white border border-gray-200 rounded-xl p-5 hover:border-[#11244E]/40 hover:shadow-sm transition">
                <div class="flex items-start gap-4">
                    @if ($journal->cover_image_path)
                        <img src="{{ Storage::url($journal->cover_image_path) }}"
                             class="w-14 h-14 rounded-lg object-cover flex-shrink-0" alt="">
                    @else
                        <div class="w-14 h-14 rounded-lg bg-[#11244E]/10 flex items-center justify-center flex-shrink-0 text-[#11244E] font-semibold">
                            {{ $journal->abbreviation ?? substr($journal->title, 0, 2) }}
                        </div>
                    @endif
                    <div class="min-w-0">
                        <h2 class="font-medium text-gray-900">{{ $journal->title }}</h2>
                        @if ($journal->online_issn)
                            <p class="text-xs text-gray-500 mt-0.5">ISSN {{ $journal->online_issn }}</p>
                        @endif
                        <p class="text-xs text-gray-500 mt-2">
                            {{ $journal->published_issues_count }}
                            {{ Str::plural('issue', $journal->published_issues_count) }} published
                        </p>
                    </div>
                </div>
            </a>
        @empty
            <p class="text-sm text-gray-500 col-span-2">No journals are available yet.</p>
        @endforelse
    </div>

</x-public-layout>
