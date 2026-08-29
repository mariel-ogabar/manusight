<x-app-layout>
    <div class="py-8 px-6 max-w-5xl mx-auto w-full">

        <a
            href="{{ route('author.journals.index') }}"
            class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] mb-6 transition"
        >
            ← Back to Journal Directory
        </a>

        <div class="bg-white border border-gray-200 rounded-xl overflow-hidden shadow-sm">

            <div class="h-56 bg-gray-100 flex items-center justify-center overflow-hidden">
                @if($journal->cover_image_path)
                    <img
                        src="{{ Storage::url($journal->cover_image_path) }}"
                        alt="{{ $journal->title }}"
                        class="w-full h-full object-cover"
                    >
                @else
                    <div class="text-center">
                        <div class="text-5xl font-bold text-[#11244E]">
                            M
                        </div>

                        <p class="text-sm text-gray-400 mt-1">
                            Journal
                        </p>
                    </div>
                @endif
            </div>

            <div class="p-8">

                <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-5">

                    <div>
                        <h1 class="text-2xl font-bold text-[#11244E]">
                            {{ $journal->title }}
                        </h1>

                        @if($journal->acronym || $journal->abbreviation)
                            <p class="text-sm text-gray-500 mt-1">
                                {{ $journal->acronym ?? $journal->abbreviation }}
                            </p>
                        @endif
                    </div>

                    <a
                        href="{{ route('manuscript.create', ['journal' => $journal->id]) }}"
                        class="inline-flex items-center justify-center bg-[#11244E] text-white px-5 py-2.5 rounded-lg text-sm font-semibold hover:bg-[#1E386B] transition"
                    >
                        Submit Manuscript
                    </a>

                </div>

                <div class="border-t border-gray-200 mt-7 pt-7">

                    <h2 class="text-base font-bold text-gray-900 mb-3">
                        About this Journal
                    </h2>

                    <div class="text-sm text-gray-600 leading-relaxed">
                        {!! $journal->description ?? '<p>No description available.</p>' !!}
                    </div>

                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-8">

                    @if($journal->online_issn)
                        <div class="bg-gray-50 border border-gray-200 rounded-lg p-4">
                            <p class="text-[11px] uppercase tracking-wide text-gray-400 font-semibold">
                                Online ISSN
                            </p>

                            <p class="text-sm font-medium text-gray-800 mt-1">
                                {{ $journal->online_issn }}
                            </p>
                        </div>
                    @endif

                    @if($journal->print_issn)
                        <div class="bg-gray-50 border border-gray-200 rounded-lg p-4">
                            <p class="text-[11px] uppercase tracking-wide text-gray-400 font-semibold">
                                Print ISSN
                            </p>

                            <p class="text-sm font-medium text-gray-800 mt-1">
                                {{ $journal->print_issn }}
                            </p>
                        </div>
                    @endif

                </div>

            </div>
        </div>

    </div>
</x-app-layout>