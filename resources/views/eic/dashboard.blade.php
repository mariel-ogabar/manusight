<x-app-layout>
    <div class="py-6 px-4 sm:px-6 max-w-[1200px] mx-auto w-full font-sans text-sm space-y-5">
        
        <!-- Welcome Banner Section -->
        <div class="relative bg-[#11244E] rounded-xl p-6 lg:p-8 text-white shadow-sm overflow-hidden">
            <!-- Background shapes -->
            <div class="absolute right-0 top-0 h-full w-1/2 opacity-40 pointer-events-none">
                <div class="absolute right-10 -top-10 w-48 h-48 bg-[#234079] rounded-full mix-blend-screen filter blur-2xl"></div>
                <div class="absolute -right-10 top-10 w-60 h-60 bg-[#1E386B] rounded-full mix-blend-screen"></div>
            </div>

            <div class="relative z-10">
                <p class="text-blue-200/80 text-[10px] font-semibold uppercase tracking-wider mb-1">Editor-in-Chief Portal</p>
                <h1 class="text-2xl font-bold">Welcome back, {{ Auth::user()->first_name ?? 'Admin' }} 👋</h1>
                <p class="mt-1 text-blue-100/80 text-xs max-w-xl font-light">
                    Review and manage all manuscripts under your editorial oversight.
                </p>
            </div>
        </div>

        <!-- Top Metric Cards Grid (Consistent with Author Style) -->
        @php
            $eicJournalIds = \App\Models\Journal::where('eic_id', auth()->id())->pluck('id');
        @endphp
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mt-5">
            
            <!-- Card 1 -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-blue-50 text-blue-500 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ App\Models\Manuscript::whereIn('journal_id', $eicJournalIds)->count() }}</h2>
                    <p class="text-gray-500 text-xs font-medium">Total Submissions</p>
                </div>
            </div>

            <!-- Card 2 -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-yellow-50 text-yellow-500 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ App\Models\Manuscript::whereIn('journal_id', $eicJournalIds)->where('stage', 'initial_assessment')->count() }}</h2>
                    <p class="text-gray-500 text-xs font-medium">Awaiting Assessment</p>
                </div>
            </div>

            <!-- Card 3 -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-green-50 text-green-500 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ App\Models\Manuscript::whereIn('journal_id', $eicJournalIds)->where('stage', 'publication')->whereMonth('updated_at', now()->month)->count() }}</h2>
                    <p class="text-gray-500 text-xs font-medium">Accepted This Month</p>
                </div>
            </div>

            <!-- Card 4 -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-purple-50 text-purple-500 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">0d</h2>
                    <p class="text-gray-500 text-xs font-medium">Avg. Assessment Time</p>
                </div>
            </div>
        </div>

        <!-- Manuscripts by Journal Section -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-6 mt-5">
            <div class="mb-4">
                <h2 class="text-lg font-bold text-gray-900">Manuscripts by Journal</h2>
                <p class="text-gray-500 text-xs">Each journal's manuscripts are kept separate — pick a journal to view and manage its manuscripts.</p>
            </div>

            <!-- Search Row -->
            <form method="GET" action="{{ route('eic.dashboard') }}" class="flex flex-col sm:flex-row sm:items-center gap-3 mb-2">
                <div class="relative w-full sm:max-w-xs">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input type="text" name="journal_search" value="{{ request('journal_search') }}" placeholder="Search by journal name..." class="w-full bg-white border border-gray-200 text-gray-900 text-xs rounded-xl pl-9 pr-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm outline-none transition">
                </div>
            </form>

            @php
                $journalFilter = request('journal_search');

                $eicJournalsQuery = \App\Models\Journal::where('eic_id', auth()->id())
                    ->withCount([
                        'manuscripts as total_manuscripts_count',
                        'manuscripts as awaiting_assessment_count' => function ($q) {
                            $q->where('stage', 'initial_assessment');
                        },
                        'manuscripts as published_count' => function ($q) {
                            $q->where('stage', 'publication');
                        },
                    ]);

                if ($journalFilter) {
                    $eicJournalsQuery->where('title', 'like', "%{$journalFilter}%");
                }

                $eicJournals = $eicJournalsQuery->orderBy('title')->get();
            @endphp

            @if($eicJournals->isEmpty())
                <div class="border border-dashed border-gray-200 rounded-xl p-10 text-center">
                    <h3 class="text-sm font-semibold text-gray-700">No journals assigned</h3>
                    <p class="text-gray-500 text-xs mt-1">
                        You are not currently set as Editor-in-Chief for any journal.
                    </p>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($eicJournals as $journal)
                        <div class="bg-white border border-gray-200 rounded-xl overflow-hidden shadow-sm hover:shadow-md transition">

                            <div class="h-32 bg-gray-100 flex items-center justify-center overflow-hidden">
                                @if($journal->cover_image_path)
                                    <img
                                        src="{{ Storage::url($journal->cover_image_path) }}"
                                        alt="{{ $journal->title }}"
                                        class="w-full h-full object-cover"
                                    >
                                @else
                                    <div class="text-center px-6">
                                        <div class="text-3xl font-bold text-[#11244E]">M</div>
                                        <p class="text-xs text-gray-400 mt-1">Journal</p>
                                    </div>
                                @endif
                            </div>

                            <div class="p-5">
                                <div class="mb-3">
                                    <h3 class="text-base font-bold text-[#11244E] line-clamp-1">{{ $journal->title }}</h3>
                                    @if($journal->acronym || $journal->abbreviation)
                                        <p class="text-xs text-gray-500 mt-1">{{ $journal->acronym ?? $journal->abbreviation }}</p>
                                    @endif
                                </div>

                                <!-- Per-journal manuscript stats -->
                                <div class="grid grid-cols-3 gap-2 mb-4">
                                    <div class="bg-gray-50 rounded-lg py-2 text-center">
                                        <div class="text-sm font-bold text-gray-900">{{ $journal->total_manuscripts_count }}</div>
                                        <div class="text-[10px] text-gray-500 font-medium">Total</div>
                                    </div>
                                    <div class="bg-blue-50 rounded-lg py-2 text-center">
                                        <div class="text-sm font-bold text-blue-700">{{ $journal->awaiting_assessment_count }}</div>
                                        <div class="text-[10px] text-blue-600 font-medium">Awaiting</div>
                                    </div>
                                    <div class="bg-green-50 rounded-lg py-2 text-center">
                                        <div class="text-sm font-bold text-green-700">{{ $journal->published_count }}</div>
                                        <div class="text-[10px] text-green-600 font-medium">Published</div>
                                    </div>
                                </div>

                                <a
                                    href="{{ route('eic.journals.manuscripts', $journal) }}"
                                    class="block text-center bg-[#11244E] text-white px-4 py-2 rounded-lg text-xs font-semibold hover:bg-[#1E386B] transition"
                                >
                                    View Manuscripts
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    </div>
</x-app-layout>