<x-app-layout>
@php
    // Safe fallback para maiwasan ang Undefined variable $eicJournalIds error kung sakaling galing sa develop branch
    if (!isset($eicJournalIds)) {
        $user = Auth::user();
        // Kung may relation ang user sa journals bilang EIC, kukunin natin ang mga ID nila, kung wala ay blanko o lahat
        $eicJournalIds = method_exists($user, 'eicJournals') 
            ? $user->eicJournals()->pluck('id')->toArray() 
            : App\Models\Journal::pluck('id')->toArray();
    }

    // Retrieve manuscripts under EIC oversight with relations
    $query = App\Models\Manuscript::with(['journal', 'feedbacks'])->whereIn('journal_id', $eicJournalIds)->latest();
    
    // Handle search filter for title or reference number
    if (request('search')) {
        $search = request('search');
        $query->where(function($q) use ($search) {
            $q->where('title', 'like', "%{$search}%")
              ->orWhere('reference_no', 'like', "%{$search}%");
        });
    }

    // Handle stage filter (kept in backend query just in case, though dropdown filter box is removed)
    if (request('stage')) {
        $query->where('stage', request('stage'));
    }

    $eicManuscripts = $query->get();
    
    // Calculate counts for statistical summary cards
    $totalCount = App\Models\Manuscript::whereIn('journal_id', $eicJournalIds)->count();
    $awaitingAssessmentCount = App\Models\Manuscript::whereIn('journal_id', $eicJournalIds)->where('stage', 'initial_assessment')->count();
    $acceptedThisMonthCount = App\Models\Manuscript::whereIn('journal_id', $eicJournalIds)->where('stage', 'publication')->whereMonth('updated_at', now()->month)->count();
    
    // Group manuscripts by journal to display the "Manuscripts by Journal" grid view
    $eicJournals = $eicManuscripts->groupBy('journal_id');
@endphp

<!-- Inline Style for the Darker Right-to-Center Moving Soft Gradient Animation -->
<style>
    @keyframes slideDarkGradientRightToMiddle {
        0% {
            background-position: 100% 50%;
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
    <div class="relative animated-darker-right-gradient rounded-2xl py-5 px-6 text-white shadow-xs overflow-hidden flex items-center border-b-2 border-blue-900/40">
        
        <!-- Left Content: Welcome Text and Portal Info -->
        <div class="relative z-10">
            <p class="text-blue-200 text-[10px] font-bold uppercase tracking-wider mb-0.5">Editor-in-Chief Portal</p>
            <h1 class="text-xl font-bold">Welcome back, {{ Auth::user()->first_name ?? 'Admin' }} 👋</h1>
            <p class="mt-1 text-blue-100 text-xs max-w-xl font-light">
                Review and manage all manuscripts under your editorial oversight.
            </p>
        </div>
    </div>

    <!-- Needs Attention (role-scoped) -->
    <x-needs-attention />

    <!-- Statistics Cards Section -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        
        <!-- Statistic Card 1: Total Submissions -->
        <div class="bg-white rounded-2xl shadow-xs border border-gray-200 py-3 px-4 flex items-center gap-4">
            <div class="text-blue-600 flex items-center justify-center flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <div>
                <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $totalCount }}</h2>
                <p class="text-gray-500 text-xs font-medium">Total Submissions</p>
            </div>
        </div>

        <!-- Statistic Card 2: Awaiting Assessment -->
        <div class="bg-white rounded-2xl shadow-xs border border-gray-200 py-3 px-4 flex items-center gap-4">
            <div class="text-yellow-600 flex items-center justify-center flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $awaitingAssessmentCount }}</h2>
                <p class="text-gray-500 text-xs font-medium">Awaiting Assessment</p>
            </div>
        </div>

        <!-- Statistic Card 3: Accepted This Month -->
        <div class="bg-white rounded-2xl shadow-xs border border-gray-200 py-3 px-4 flex items-center gap-4">
            <div class="text-green-600 flex items-center justify-center flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $acceptedThisMonthCount }}</h2>
                <p class="text-gray-500 text-xs font-medium">Accepted This Month</p>
            </div>
        </div>

        <!-- Statistic Card 4: Avg. Assessment Time -->
        <div class="bg-white rounded-2xl shadow-xs border border-gray-200 py-3 px-4 flex items-center gap-4">
            <div class="text-purple-600 flex items-center justify-center flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
            </div>
            <div>
                <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">0d</h2>
                <p class="text-gray-500 text-xs font-medium">Avg. Assessment Time</p>
            </div>
        </div>
    </div>

    <!-- Manuscripts by Journal Section -->
    <div class="space-y-4">
        <div class="flex flex-col">
            <h2 class="text-xl font-bold text-[#11244E]">Manuscripts by Journal</h2>
            <p class="text-xs text-gray-600 mt-0.5">Each journal's manuscripts are kept separate — pick a journal to view and manage its manuscripts.</p>
        </div>

        <!-- Search Controls (Extended width, stage filter removed) -->
        <form method="GET" action="{{ route('eic.dashboard') ?? request()->url() }}" class="flex flex-col sm:flex-row sm:items-center gap-3">
            
            <!-- Search Input Field (Extended to sm:w-96 like the Author guide) -->
            <div class="relative w-full sm:w-96">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by journal name..." class="w-full bg-white border border-gray-200 text-gray-900 text-xs rounded-xl pl-9 pr-3 py-2 focus:ring-1 focus:ring-[#11244E] focus:border-[#11244E] shadow-xs outline-none transition">
            </div>

        </form>

        @if($eicManuscripts->isEmpty())
            <div class="bg-white border border-gray-200 rounded-2xl shadow-xs p-10 text-center text-gray-500">
                <p class="text-xs font-semibold text-gray-900">No manuscripts found.</p>
                <p class="text-xs mt-1">Submissions under your editorial oversight will appear here.</p>
            </div>
        @else
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($eicJournals as $journalId => $manuscriptsInJournal)
                    @php 
                        $journal = $manuscriptsInJournal->first()->journal;
                        $totalSubCount = $manuscriptsInJournal->count();
                        $awaitingCnt = $manuscriptsInJournal->where('stage', 'initial_assessment')->count();
                        $publishedCnt = $manuscriptsInJournal->where('stage', 'publication')->count();
                    @endphp

                    <!-- Card container with h-full and flex flex-col to keep sizes and button alignments uniform -->
                    <div class="group flex flex-col h-full border border-gray-200 rounded-2xl bg-white overflow-hidden shadow-xs hover:bg-gray-50 transition cursor-pointer">

                        <div class="relative w-full h-36 bg-gray-50 border-b border-gray-100 overflow-hidden flex items-center justify-center flex-shrink-0">
                            @if($journal && $journal->cover_image_path)
                                <img
                                    src="{{ Storage::url($journal->cover_image_path) }}"
                                    alt="{{ $journal->title ?? 'Journal' }}"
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
                                <div class="bg-blue-50 border border-blue-100 rounded-xl py-2 text-center">
                                    <div class="text-xs font-bold text-blue-700">{{ $totalSubCount }}</div>
                                    <div class="text-[10px] text-blue-600 font-medium">Total</div>
                                </div>
                                <div class="bg-yellow-50 border border-yellow-100 rounded-xl py-2 text-center">
                                    <div class="text-xs font-bold text-yellow-700">{{ $awaitingCnt }}</div>
                                    <div class="text-[10px] text-yellow-600 font-medium">Awaiting</div>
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
                                        href="{{ route('eic.journals.manuscripts', $journal) }}"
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

</x-app-layout>