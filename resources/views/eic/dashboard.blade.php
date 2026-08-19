<x-app-layout>
    @php
        $user = auth()->user();
        
        $query = App\Models\Manuscript::with(['journal', 'feedbacks'])->latest();
        
        if (request('search')) {
            $search = request('search');
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('reference_no', 'like', "%{$search}%");
            });
        }

        if (request('stage')) {
            $query->where('stage', request('stage'));
        }

        $manuscripts = $query->get();
        
        $allManuscripts = App\Models\Manuscript::query();
        $totalCount = $allManuscripts->count();
        $awaitingCount = (clone $allManuscripts)->where('stage', 'initial_assessment')->count();
        $acceptedMonthCount = (clone $allManuscripts)->where('stage', 'publication')->whereMonth('updated_at', now()->month)->count();
    @endphp

    <div class="py-4 px-4 sm:px-6 max-w-[1200px] mx-auto w-full font-sans text-xs space-y-4">
        
        <!-- Welcome Banner -->
        <div class="bg-[#11244E] text-white rounded-xl py-4 px-6 relative overflow-hidden shadow-sm">
            <div class="absolute right-0 top-0 h-full w-1/2 opacity-40 pointer-events-none">
                <div class="absolute right-10 -top-10 w-36 h-36 bg-[#234079] rounded-full mix-blend-screen filter blur-xl"></div>
                <div class="absolute -right-10 top-10 w-48 h-48 bg-[#1E386B] rounded-full mix-blend-screen"></div>
            </div>

            <div class="relative z-10">
                <span class="text-[10px] uppercase tracking-wider text-blue-200 font-semibold">Editor-in-Chief Portal</span>
                <h1 class="text-xl font-bold mt-0.5">
                    Welcome back, {{ $user->first_name ?? 'Admin' }} 👋
                </h1>
                <p class="text-[11px] text-blue-100/80 mt-0.5 max-w-xl font-light">
                    Review and manage all manuscripts under your editorial oversight.
                </p>
            </div>
        </div>

        <!-- Statistics Cards (Strictly 4 columns in one single line) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            
            <!-- Card 1: Total Submissions -->
            <div class="bg-white rounded-xl p-3.5 border border-gray-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 leading-none">{{ $totalCount }}</h2>
                    <p class="text-[11px] text-gray-500 font-medium mt-1">Total Submissions</p>
                </div>
            </div>

            <!-- Card 2: Awaiting Assessment -->
            <div class="bg-white rounded-xl p-3.5 border border-gray-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 leading-none">{{ $awaitingCount }}</h2>
                    <p class="text-[11px] text-gray-500 font-medium mt-1">Awaiting Assessment</p>
                </div>
            </div>

            <!-- Card 3: Accepted This Month -->
            <div class="bg-white rounded-xl p-3.5 border border-gray-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 leading-none">{{ $acceptedMonthCount }}</h2>
                    <p class="text-[11px] text-gray-500 font-medium mt-1">Accepted This Month</p>
                </div>
            </div>

            <!-- Card 4: Avg. Assessment Time -->
            <div class="bg-white rounded-xl p-3.5 border border-gray-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 leading-none">0d</h2>
                    <p class="text-[11px] text-gray-500 font-medium mt-1">Avg. Assessment Time</p>
                </div>
            </div>
        </div>

        <!-- Manuscripts Section Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pt-1">
            <div>
                <h2 class="text-sm font-bold text-gray-900">Submitted Manuscripts</h2>
                <p class="text-gray-500 text-[11px]">Track stages, assess submissions, and assign editors.</p>
            </div>
        </div>

        <!-- Search & Filter Controls -->
        <form method="GET" action="{{ route('eic.dashboard') ?? request()->url() }}" class="flex flex-col sm:flex-row sm:items-center gap-2">
            <!-- Search -->
            <div class="relative w-full sm:w-72">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </span>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by title or ID..." class="w-full bg-white border border-gray-200 text-gray-900 text-xs rounded-lg pl-8 pr-3 py-1.5 focus:ring-1 focus:ring-[#11244E] outline-none transition shadow-sm">
            </div>

            <!-- Filter -->
            <div class="flex items-center gap-2">
                <span class="text-gray-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                </span>
                <select name="stage" onchange="this.form.submit()" class="bg-white border border-gray-200 text-gray-700 text-xs rounded-lg px-2.5 py-1.5 pr-7 focus:ring-1 focus:ring-[#11244E] outline-none shadow-sm cursor-pointer w-full sm:w-40">
                    <option value="">All Stages</option>
                    <option value="submission" @selected(request('stage') == 'submission')>Submission</option>
                    <option value="initial_assessment" @selected(request('stage') == 'initial_assessment')>Initial Assessment</option>
                    <option value="peer_review" @selected(request('stage') == 'peer_review')>Peer Review</option>
                    <option value="revision" @selected(request('stage') == 'revision')>Revision</option>
                    <option value="production" @selected(request('stage') == 'production')>Production</option>
                    <option value="publication" @selected(request('stage') == 'publication')>Publication</option>
                    <option value="rejected" @selected(request('stage') == 'rejected')>Rejected</option>
                </select>
            </div>
        </form>

        <!-- Manuscripts Table Card -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 text-[10px] font-bold text-gray-400 uppercase tracking-wider bg-white">
                            <th class="py-3 px-4">ID NO.</th>
                            <th class="py-3 px-4">TITLE</th>
                            <th class="py-3 px-4">STAGE</th>
                            <th class="py-3 px-4">LAST UPDATED</th>
                            <th class="py-3 px-4 text-right">ACTION</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs">
                        @forelse($manuscripts as $manuscript)
                            @php
                                $dbStage = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'initial_assessment') : ($manuscript->stage ?? 'initial_assessment');
                                
                                $latestEicFeedback = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
                                $isApproved = $latestEicFeedback && $latestEicFeedback->recommendation === 'approve';
                                $isRevision = $latestEicFeedback && $latestEicFeedback->recommendation === 'revision';

                                if ($dbStage === 'initial_assessment' && !$latestEicFeedback) {
                                    $targetStage = 'initial_assessment';
                                } elseif ($isApproved && $dbStage === 'initial_assessment') {
                                    $targetStage = 'agreement_confirmation';
                                } elseif ($isRevision) {
                                    $targetStage = $dbStage;
                                } elseif ($dbStage === 'peer_review') {
                                    $targetStage = $manuscript->assigned_editor_id ? 'final_editorial_decision' : 'editor_assignment';
                                } else {
                                    $targetStage = $dbStage;
                                }
                            @endphp
                            <tr class="hover:bg-gray-50/50 transition">
                                <td class="py-3 px-4 font-mono text-gray-500 font-medium">
                                    {{ $manuscript->reference_no ?? 'MS-' . str_pad($manuscript->id, 4, '0', STR_PAD_LEFT) }}
                                </td>
                                
                                <td class="py-3 px-4">
                                    <div class="font-bold text-gray-900">{{ $manuscript->title }}</div>
                                    <div class="text-[10px] text-gray-400 mt-0.5">{{ $manuscript->journal->title ?? 'No Journal Assigned' }}</div>
                                </td>

                                <td class="py-3 px-4 text-gray-600 font-medium capitalize">
                                    {{ str_replace('_', ' ', $dbStage) }}
                                </td>

                                <td class="py-3 px-4 text-gray-500">
                                    {{ $manuscript->updated_at ? $manuscript->updated_at->format('m/d/y') : $manuscript->created_at->format('m/d/y') }}
                                </td>

                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <a href="{{ route('eic.manuscripts.stage', [$manuscript, $targetStage]) }}" class="inline-flex items-center gap-1 px-2.5 py-1 border border-amber-200 text-amber-600 hover:bg-amber-50 rounded-lg text-[11px] font-semibold transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        Assess
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-gray-400">
                                    No manuscripts found in the database.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-app-layout>