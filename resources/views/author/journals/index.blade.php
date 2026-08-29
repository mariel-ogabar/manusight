<x-app-layout>
    <div class="py-8 px-6 max-w-7xl mx-auto w-full">

        <div class="mb-8">
            <h1 class="text-2xl font-bold text-[#11244E]">
                Browse Journals
            </h1>

            <p class="text-sm text-gray-500 mt-1">
                Explore available journals and choose where you would like to submit your manuscript.
            </p>
        </div>

        @if($journals->isEmpty())
            <div class="bg-white border border-gray-200 rounded-xl p-10 text-center">
                <h2 class="text-base font-semibold text-gray-800">
                    No journals available
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    There are currently no active journals available for submission.
                </p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

                @foreach($journals as $journal)
                    <div class="bg-white border border-gray-200 rounded-xl overflow-hidden shadow-sm hover:shadow-md transition">

                        <div class="h-40 bg-gray-100 flex items-center justify-center overflow-hidden">
                            @if($journal->cover_image_path)
                                <img
                                    src="{{ Storage::url($journal->cover_image_path) }}"
                                    alt="{{ $journal->title }}"
                                    class="w-full h-full object-cover"
                                >
                            @else
                                <div class="text-center px-6">
                                    <div class="text-3xl font-bold text-[#11244E]">
                                        M
                                    </div>

                                    <p class="text-xs text-gray-400 mt-1">
                                        Journal
                                    </p>
                                </div>
                            @endif
                        </div>

                        <div class="p-5">

                            <div class="mb-3">
                                <h2 class="text-lg font-bold text-[#11244E]">
                                    {{ $journal->title }}
                                </h2>

                                @if($journal->acronym || $journal->abbreviation)
                                    <p class="text-xs text-gray-500 mt-1">
                                        {{ $journal->acronym ?? $journal->abbreviation }}
                                    </p>
                                @endif
                            </div>

                            <p class="text-sm text-gray-600 leading-relaxed line-clamp-3">
                                {{ strip_tags($journal->description ?? 'No description available for this journal.') }}
                            </p>

                            <div class="flex items-center gap-2 mt-5">

                                <a
                                    href="{{ route('author.journals.show', $journal) }}"
                                    class="flex-1 text-center border border-[#11244E] text-[#11244E] px-4 py-2 rounded-lg text-xs font-semibold hover:bg-gray-50 transition"
                                >
                                    View Details
                                </a>

                                <a
                                    href="{{ route('manuscript.create', ['journal' => $journal->id]) }}"
                                    class="flex-1 text-center bg-[#11244E] text-white px-4 py-2 rounded-lg text-xs font-semibold hover:bg-[#1E386B] transition"
                                >
                                    Submit Manuscript
                                </a>

                            </div>

                        </div>
                    </div>
                @endforeach

            </div>
        @endif

    </div>
</x-app-layout>