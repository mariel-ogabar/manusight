<x-app-layout>

    @php
        $user = auth()->user();

        $allUserManuscripts = $user->manuscripts();
        $totalCount = $allUserManuscripts->count();
        $underReviewCount = (clone $allUserManuscripts)->whereIn('stage', ['initial_assessment', 'peer_review', 'revision'])->count();
        $productionCount = (clone $allUserManuscripts)->where('stage', 'production')->count();
        $publishedCount = (clone $allUserManuscripts)->where('stage', 'publication')->count();

        // Group the author's manuscripts by journal so different journals'
        // manuscripts never show up mixed together in one list.
        $journalFilter = request('journal_search');

        $journalsQuery = \App\Models\Journal::whereIn('id', $user->manuscripts()->pluck('journal_id')->unique())
            ->withCount([
                'manuscripts as total_manuscripts_count' => function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                },
                'manuscripts as under_review_count' => function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                      ->whereIn('stage', ['initial_assessment', 'peer_review', 'revision']);
                },
                'manuscripts as production_count' => function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                      ->whereIn('stage', ['production', 'twg_endorsement']);
                },
                'manuscripts as published_count' => function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                      ->where('stage', 'publication');
                },
            ]);

        if ($journalFilter) {
            $journalsQuery->where('title', 'like', "%{$journalFilter}%");
        }

        $userJournals = $journalsQuery->orderBy('title')->get();
    @endphp

    <div class="py-6 px-4 sm:px-6 max-w-[1200px] mx-auto w-full font-sans text-sm space-y-5">
        
        <!-- Welcome Banner -->
        <div class="relative bg-[#11244E] rounded-xl p-6 lg:p-8 text-white shadow-sm overflow-hidden">
            <!-- Background shapes -->
            <div class="absolute right-0 top-0 h-full w-1/2 opacity-40 pointer-events-none">
                <div class="absolute right-10 -top-10 w-48 h-48 bg-[#234079] rounded-full mix-blend-screen filter blur-2xl"></div>
                <div class="absolute -right-10 top-10 w-60 h-60 bg-[#1E386B] rounded-full mix-blend-screen"></div>
            </div>

            <div class="relative z-10">
                <p class="text-blue-200/80 text-[10px] font-semibold uppercase tracking-wider mb-1">Author Portal</p>
                <h1 class="text-2xl font-bold">Welcome back, {{ $user->first_name }} {{ $user->last_name }} 👋</h1>
                <p class="mt-1 text-blue-100/80 text-xs max-w-xl font-light">
                    Track your submissions, revisions, and publication progress.
                </p>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mt-5">
            
            <!-- Card 1 -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-blue-50 text-blue-500 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $totalCount }}</h2>
                    <p class="text-gray-500 text-xs font-medium">Total Manuscripts</p>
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
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $underReviewCount }}</h2>
                    <p class="text-gray-500 text-xs font-medium">Under Review</p>
                </div>
            </div>

            <!-- Card 3 -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-purple-50 text-purple-500 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $productionCount }}</h2>
                    <p class="text-gray-500 text-xs font-medium">Production</p>
                </div>
            </div>

            <!-- Card 4 -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-green-50 text-green-500 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $publishedCount }}</h2>
                    <p class="text-gray-500 text-xs font-medium">Published</p>
                </div>
            </div>
        </div>

        <!-- Manuscripts by Journal Section -->
         <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-6 mt-5">
            <div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">My Manuscripts by Journal</h2>
                    <p class="text-gray-500 text-xs">Each journal's manuscripts are kept separate — pick a journal to view its manuscripts.</p>
                </div>
                <a href="{{ route('manuscript.create') }}" class="inline-flex items-center justify-center bg-[#11244E] hover:bg-[#1E386B] text-white font-semibold py-2 px-4 rounded-xl transition duration-150 ease-in-out text-xs shadow-sm whitespace-nowrap">
                    + Submit Manuscript
                </a>
            </div>

            <!-- Search Row -->
            <form method="GET" action="{{ route('dashboard') }}" class="flex flex-col sm:flex-row sm:items-center gap-3 mb-2">
                <div class="relative w-full sm:max-w-xs">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input type="text" name="journal_search" value="{{ request('journal_search') }}" placeholder="Search by journal name..." class="w-full bg-white border border-gray-200 text-gray-900 text-xs rounded-xl pl-9 pr-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm outline-none transition">
                </div>
            </form>

            <!-- Journal Cards Grid -->
            @if($userJournals->isEmpty())
                <div class="border border-dashed border-gray-200 rounded-xl p-10 text-center">
                    <h3 class="text-sm font-semibold text-gray-700">No manuscripts yet</h3>
                    <p class="text-gray-500 text-xs mt-1 mb-4">
                        Once you submit a manuscript, it will show up here grouped under its journal.
                    </p>
                    <a href="{{ route('author.journals.index') }}" class="inline-flex items-center justify-center bg-[#11244E] hover:bg-[#1E386B] text-white font-semibold py-2 px-4 rounded-xl transition text-xs shadow-sm">
                        Browse Journals
                    </a>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($userJournals as $journal)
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
                                    <div class="bg-yellow-50 rounded-lg py-2 text-center">
                                        <div class="text-sm font-bold text-yellow-700">{{ $journal->under_review_count }}</div>
                                        <div class="text-[10px] text-yellow-600 font-medium">In Review</div>
                                    </div>
                                    <div class="bg-green-50 rounded-lg py-2 text-center">
                                        <div class="text-sm font-bold text-green-700">{{ $journal->published_count }}</div>
                                        <div class="text-[10px] text-green-600 font-medium">Published</div>
                                    </div>
                                </div>

                                <a
                                    href="{{ route('author.journals.manuscripts', $journal) }}"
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

    <!-- Success Modal for Submission -->
    @if(session('success'))
        <div class="fixed inset-0 z-[100] flex items-center justify-center bg-white/90 backdrop-blur-sm p-4">
            <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 p-8 max-w-sm w-full text-center animate-fade-in-up">
                
                <div class="w-16 h-16 bg-green-50 rounded-full flex items-center justify-center mx-auto mb-4">
                    <div class="w-11 h-11 bg-green-100 rounded-full flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                </div>

                <h2 class="text-xl font-bold text-[#11244E] mb-1.5">Manuscript Submitted!</h2>
                <p class="text-gray-600 text-xs leading-relaxed mb-6">
                    Your manuscript has been received and is now under initial review. <br>
                    <span class="text-[10px] text-gray-400 mt-1 block">You will be notified by email and in-app as it progresses through each stage.</span>
                </p>

                <a href="{{ route('dashboard') }}" class="inline-block bg-[#11244E] text-white px-6 py-2.5 rounded-xl text-xs font-bold shadow-md hover:bg-[#1E386B] transition w-full">
                    Return to Dashboard
                </a>
            </div>
        </div>
    @endif

</x-app-layout>