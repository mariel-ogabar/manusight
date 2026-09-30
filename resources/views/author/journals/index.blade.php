<x-app-layout>
    <div class="max-w-[1200px] mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 font-sans text-xs space-y-6">

        <div class="flex flex-col">
            <h1 class="text-xl font-bold text-[#11244E]">
                Browse Journals
            </h1>
            <p class="text-xs text-gray-600 mt-0.5">
                Explore available journals and choose where you would like to submit your manuscript.
            </p>
        </div>

        @if($journals->isEmpty())
            <div class="bg-white border border-gray-200 rounded-2xl shadow-xs p-10 text-center">
                <h2 class="text-sm font-semibold text-gray-900">
                    No journals available
                </h2>
                <p class="text-xs text-gray-500 mt-1">
                    There are currently no active journals available for submission.
                </p>
            </div>
        @else
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">

                @foreach($journals as $journal)
                    <!-- FIXED: Added h-full here so all cards stretch to match the height of the tallest card in the row -->
                    <div class="group flex flex-col h-full border border-gray-200 rounded-2xl bg-white overflow-hidden shadow-xs hover:bg-gray-50 transition cursor-pointer">

                        <!-- Cover Image / Placeholder banner -->
                        <div class="relative w-full h-36 bg-gray-50 border-b border-gray-100 overflow-hidden flex items-center justify-center flex-shrink-0">
                            @if($journal->cover_image_path)
                                <img
                                    src="{{ Storage::url($journal->cover_image_path) }}"
                                    alt="{{ $journal->title }}"
                                    class="w-full h-full object-cover"
                                >
                            @else
                                <div class="text-center px-6">
                                    <div class="text-2xl font-bold text-[#11244E]">
                                        {{ $journal->abbreviation ?? \Illuminate\Support\Str::of($journal->title)->substr(0, 2)->upper() }}
                                    </div>
                                    <p class="text-xs text-gray-400 mt-0.5">
                                        Journal
                                    </p>
                                </div>
                            @endif
                        </div>

                        <!-- Card Inner Body: flex-1 ensures it fills the equal-height card -->
                        <div class="flex flex-col flex-1 px-6 py-4 space-y-4">

                            <div>
                                <h2 class="font-semibold text-gray-900 group-hover:text-[#11244E] transition-colors">
                                    {{ $journal->title }}
                                </h2>

                                @if($journal->acronym || $journal->abbreviation)
                                    <p class="text-xs text-gray-500 font-mono mt-1">
                                        {{ $journal->acronym ?? $journal->abbreviation }}
                                    </p>
                                @endif
                            </div>

                            <p class="text-xs text-gray-700 leading-relaxed line-clamp-3">
                                {{ strip_tags($journal->description ?? 'No description available for this journal.') }}
                            </p>

                            <!-- Button footer pinned uniformly to the bottom -->
                            <div class="flex items-center gap-2 mt-auto pt-4 border-t border-gray-100">

                                <a
                                    href="{{ route('author.journals.show', $journal) }}"
                                    class="flex-1 text-center border border-[#11244E] text-[#11244E] px-3 py-2 rounded-xl text-xs font-semibold hover:bg-gray-50 transition"
                                >
                                    View Details
                                </a>

                                <a
                                    href="{{ route('manuscript.create', ['journal' => $journal->id]) }}"
                                    class="flex-1 text-center bg-[#11244E] text-white px-3 py-2 rounded-xl text-xs font-semibold hover:bg-[#1E386B] transition shadow-sm"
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