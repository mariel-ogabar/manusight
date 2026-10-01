<x-app-layout>

<<<<<<< ours
@php
    $user = auth()->user();
    
    // Retrieve manuscripts for the authenticated author with relations
    $query = $user->manuscripts()->with(['journal', 'feedbacks'])->latest();
    
    // Handle search filter for title or reference number
    if (request('search')) {
        $search = request('search');
        $query->where(function($q) use ($search) {
            $q->where('title', 'like', "%{$search}%")
              ->orWhere('reference_no', 'like', "%{$search}%");
        });
    }

    // Handle stage filter
    if (request('stage')) {
        $query->where('stage', request('stage'));
    }

    $userManuscripts = $query->get();
    
    // Calculate counts for statistical summary cards
    $allUserManuscripts = $user->manuscripts();
    $totalCount = $allUserManuscripts->count();
    $underReviewCount = (clone $allUserManuscripts)->whereIn('stage', ['initial_assessment', 'peer_review', 'revision'])->count();
    $productionCount = (clone $allUserManuscripts)->where('stage', 'production')->count();
    $publishedCount = (clone $allUserManuscripts)->where('stage', 'publication')->count();

    // Group manuscripts by journal to display the "My Manuscripts by Journal" grid view
    $authorJournals = $userManuscripts->groupBy('journal_id');
@endphp

<!-- Inline Style for the Darker Right-to-Center Moving Soft Gradient Animation -->
<style>
    @keyframes slideDarkGradientRightToMiddle {
        0% {
            background-position: 100% 50%;
=======
    @php
        $user = auth()->user();

        $allUserManuscripts = $user->manuscripts();
        $totalCount = $allUserManuscripts->count();
        $underReviewCount = (clone $allUserManuscripts)->whereIn('stage', ['initial_assessment', 'peer_review', 'revision'])->count();
        $productionCount = (clone $allUserManuscripts)->where('stage', 'production')->count();
        $publishedCount = (clone $allUserManuscripts)->where('stage', 'publication')->count();

        $publishedManuscripts = (clone $allUserManuscripts)
            ->where('stage', 'publication')
            ->whereNotNull('published_at')
            ->with('journal')
            ->orderByDesc('updated_at')
            ->get();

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
>>>>>>> theirs
        }
        50% {
            background-position: 50% 50%;
        }
        100% {
            background-position: 100% 50%;
        }
    }

    .animated-darker-right-gradient {
        background: linear-gradient(135deg, #071026 40%, #0d1b3e 70%, #152c5c 100%);
        background-size: 250% 250%;
        animation: slideDarkGradientRightToMiddle 8s ease infinite;
    }
</style>

<!-- Main Container -->
<div class="max-w-[1200px] mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 font-sans text-xs space-y-6">
    
    <!-- Welcome Banner Section with Animated Gradient -->
    <div class="relative animated-darker-right-gradient rounded-2xl py-5 px-6 text-white shadow-xs overflow-hidden flex items-center justify-between border-b-2 border-blue-900/40">
        
        <!-- Left Content: Welcome Text and Portal Info -->
        <div class="relative z-10">
            <p class="text-blue-200 text-[10px] font-bold uppercase tracking-wider mb-0.5">Author Portal</p>
            <h1 class="text-xl font-bold">Welcome back, {{ $user->first_name }} {{ $user->last_name }} 👋</h1>
            <p class="mt-1 text-blue-100 text-xs max-w-xl font-light">
                Track your submissions, revisions, and publication progress.
            </p>
        </div>

        <!-- Books Graphic Illustration -->
        <div class="absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none z-10">
            <svg class="w-72 h-24 opacity-95" viewBox="-75 -8 260 115" xmlns="http://www.w3.org/2000/svg">
                <!-- Book 1 -->
                <g transform="translate(-17, 78)">
                    <rect x="0" y="0" width="72" height="22" rx="3" fill="#e2e8f0" />
                    <line x1="16" y1="3" x2="16" y2="19" stroke="#071026" stroke-width="2.5" stroke-linecap="round" />
                    <line x1="52" y1="3" x2="52" y2="19" stroke="#071026" stroke-width="2.5" stroke-linecap="round" />
                </g>
                <!-- Book 2 -->
                <g transform="translate(67, 100) rotate(-18)">
                    <rect x="0" y="-85" width="22" height="85" rx="3" fill="#f8fafc" />
                    <line x1="4" y1="-65" x2="18" y2="-65" stroke="#071026" stroke-width="2.5" stroke-linecap="round" />
                    <line x1="4" y1="-20" x2="18" y2="-20" stroke="#071026" stroke-width="2.5" stroke-linecap="round" />
                </g>
                <!-- Book 3 -->
                <g transform="translate(90, 2)">
                    <rect x="0" y="0" width="26" height="98" rx="3" fill="#e2e8f0" />
                    <line x1="4" y1="18" x2="22" y2="18" stroke="#071026" stroke-width="2.5" stroke-linecap="round" />
                    <line x1="4" y1="82" x2="22" y2="82" stroke="#071026" stroke-width="2.5" stroke-linecap="round" />
                </g>
                <!-- Book 4 -->
                <g transform="translate(119, 14)">
                    <rect x="0" y="0" width="14" height="86" rx="3" fill="#cbd5e1" />
                    <line x1="2" y1="16" x2="12" y2="16" stroke="#071026" stroke-width="2" stroke-linecap="round" />
                    <line x1="2" y1="72" x2="12" y2="72" stroke="#071026" stroke-width="2" stroke-linecap="round" />
                </g>
                <!-- Book 5 -->
                <g transform="translate(136, 6)">
                    <rect x="0" y="0" width="20" height="94" rx="3" fill="#f8fafc" />
                    <line x1="3" y1="18" x2="17" y2="18" stroke="#071026" stroke-width="2.5" stroke-linecap="round" />
                    <line x1="3" y1="78" x2="17" y2="78" stroke="#071026" stroke-width="2.5" stroke-linecap="round" />
                </g>
                <!-- Book 6 -->
                <g transform="translate(159, 18)">
                    <rect x="0" y="0" width="16" height="82" rx="3" fill="#e2e8f0" />
                    <line x1="3" y1="15" x2="13" y2="15" stroke="#071026" stroke-width="2" stroke-linecap="round" />
                    <line x1="3" y1="68" x2="13" y2="68" stroke="#071026" stroke-width="2" stroke-linecap="round" />
                </g>
                <!-- Book 7 -->
                <g transform="translate(178, 4)">
                    <rect x="0" y="0" width="25" height="96" rx="3" fill="#cbd5e1" />
                    <line x1="4" y1="18" x2="21" y2="18" stroke="#071026" stroke-width="2.5" stroke-linecap="round" />
                    <line x1="4" y1="80" x2="21" y2="80" stroke="#071026" stroke-width="2.5" stroke-linecap="round" />
                </g>
            </svg>
        </div>
    </div>

    <!-- Statistics Cards Section -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        
        <!-- Statistic Card 1: Total Manuscripts -->
        <div class="bg-white rounded-2xl shadow-xs border border-gray-200 py-3 px-4 flex items-center gap-4">
            <div class="text-blue-600 flex items-center justify-center flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <div>
                <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $totalCount }}</h2>
                <p class="text-gray-500 text-xs font-medium">Total Manuscripts</p>
            </div>
        </div>

        <!-- Statistic Card 2: Under Review -->
        <div class="bg-white rounded-2xl shadow-xs border border-gray-200 py-3 px-4 flex items-center gap-4">
            <div class="text-yellow-600 flex items-center justify-center flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $underReviewCount }}</h2>
                <p class="text-gray-500 text-xs font-medium">Under Review</p>
            </div>
        </div>

        <!-- Statistic Card 3: Production -->
        <div class="bg-white rounded-2xl shadow-xs border border-gray-200 py-3 px-4 flex items-center gap-4">
            <div class="text-purple-600 flex items-center justify-center flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $productionCount }}</h2>
                <p class="text-gray-500 text-xs font-medium">Production</p>
            </div>
        </div>

        <!-- Statistic Card 4: Published -->
        <div class="bg-white rounded-2xl shadow-xs border border-gray-200 py-3 px-4 flex items-center gap-4">
            <div class="text-green-600 flex items-center justify-center flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z" />
                </svg>
            </div>
            <div>
                <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $publishedCount }}</h2>
                <p class="text-gray-500 text-xs font-medium">Published</p>
            </div>
        </div>
    </div>

    <!-- My Manuscripts by Journal Section -->
    <div class="space-y-4">
        <div class="flex flex-col">
            <h2 class="text-xl font-bold text-[#11244E]">My Manuscripts by Journal</h2>
            <p class="text-xs text-gray-600 mt-0.5">Each journal's manuscripts are kept separate — pick a journal to view its manuscripts.</p>
        </div>

        <!-- Search & Filter Controls -->
        <form method="GET" action="{{ route('dashboard') }}" class="flex flex-col sm:flex-row sm:items-center gap-3">
            
            <!-- Search Input Field (Ginawang mas mahaba gamit ang sm:w-96) -->
            <div class="relative w-full sm:w-96">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by journal name..." class="w-full bg-white border border-gray-200 text-gray-900 text-xs rounded-xl pl-9 pr-3 py-2 focus:ring-1 focus:ring-[#11244E] focus:border-[#11244E] shadow-xs outline-none transition">
            </div>
            
            <!-- (Tinanggal na ang Stage Filter Dropdown UI dito) -->

        </form>

        @if($userManuscripts->isEmpty())
            <div class="bg-white border border-gray-200 rounded-2xl shadow-xs p-10 text-center text-gray-500">
                <p class="text-xs font-semibold text-gray-900">No manuscripts found.</p>
                <p class="text-xs mt-1">Submit a manuscript to a journal to get started.</p>
            </div>
        @else
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($authorJournals as $journalId => $manuscriptsInJournal)
                    @php 
                        $journal = $manuscriptsInJournal->first()->journal;
                        $inReviewCnt = $manuscriptsInJournal->whereIn('stage', ['initial_assessment', 'peer_review', 'revision'])->count();
                        $productionCnt = $manuscriptsInJournal->where('stage', 'production')->count();
                        $publishedCnt = $manuscriptsInJournal->where('stage', 'publication')->count();
                    @endphp

                    <!-- Card container with h-full and flex flex-col to keep sizes and button alignments uniform -->
                    <div class="group flex flex-col h-full border border-gray-200 rounded-2xl bg-white overflow-hidden shadow-xs hover:bg-gray-50 transition cursor-pointer">

                        <div class="relative w-full h-36 bg-gray-50 border-b border-gray-100 overflow-hidden flex items-center justify-center flex-shrink-0">
                            @if($journal && $journal->cover_image_path)
                                <img
                                    src="{{ Storage::url($journal->cover_image_path) }}"
                                    alt="{{ $journal->title }}"
                                    class="w-full h-full object-cover"
                                >
                            @else
                                <div class="text-center px-6">
                                    <div class="text-2xl font-bold text-[#11244E]">
                                        {{ $journal->abbreviation ?? ($journal ? \Illuminate\Support\Str::of($journal->title)->substr(0, 2)->upper() : 'M') }}
                                    </div>
                                    <p class="text-xs text-gray-400 mt-0.5">Journal</p>
                                </div>
                            @endif
                        </div>

                        <!-- Card Inner Body: flex-1 flex flex-col to push buttons to the bottom -->
                        <div class="flex flex-col flex-1 px-6 py-4 space-y-4">
                            <div>
                                <h3 class="font-semibold text-gray-900 group-hover:text-[#11244E] transition-colors line-clamp-1">
                                    {{ $journal->title ?? 'Unassigned Journal' }}
                                </h3>
                                @if($journal && ($journal->acronym || $journal->abbreviation))
                                    <p class="text-xs text-gray-500 font-mono mt-1">
                                        {{ $journal->acronym ?? $journal->abbreviation }}
                                    </p>
                                @endif
                            </div>

                            <!-- Per-journal manuscript status counts -->
                            <div class="grid grid-cols-3 gap-2">
                                <div class="bg-yellow-50 border border-yellow-100 rounded-xl py-2 text-center">
                                    <div class="text-xs font-bold text-yellow-700">{{ $inReviewCnt }}</div>
                                    <div class="text-[10px] text-yellow-600 font-medium">In Review</div>
                                </div>
                                <div class="bg-indigo-50 border border-indigo-100 rounded-xl py-2 text-center">
                                    <div class="text-xs font-bold text-indigo-700">{{ $productionCnt }}</div>
                                    <div class="text-[10px] text-indigo-600 font-medium">Production</div>
                                </div>
                                <div class="bg-green-50 border border-green-100 rounded-xl py-2 text-center">
                                    <div class="text-xs font-bold text-green-700">{{ $publishedCnt }}</div>
                                    <div class="text-[10px] text-green-600 font-medium">Published</div>
                                </div>
                            </div>

                            <!-- Button pinned uniformly to the bottom -->
                            <div class="mt-auto pt-4 border-t border-gray-100">
                                @if($journal)
                                    <a
                                        href="{{ route('author.journals.manuscripts', $journal) }}"
                                        class="block text-center bg-[#11244E] text-white px-4 py-2 rounded-xl text-xs font-semibold hover:bg-[#1E386B] transition shadow-xs"
                                    >
                                        View Manuscripts
                                    </a>
                                @endif
                            </div>

                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

<!-- Success Modal Notification for Submission -->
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

            <a href="{{ route('dashboard') }}" class="inline-block bg-[#11244E] text-white px-6 py-2.5 rounded-xl text-xs font-bold shadow-xs hover:bg-[#1E386B] transition w-full">
                Return to Dashboard
            </a>
        </div>
    </div>
@endif

</x-app-layout>