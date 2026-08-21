<x-app-layout>

    @php
        $user = auth()->user();
        
        $query = $user->manuscripts()->with(['journal', 'feedbacks'])->latest();
        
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

        $userManuscripts = $query->get();
        
        $allUserManuscripts = $user->manuscripts();
        $totalCount = $allUserManuscripts->count();
        $underReviewCount = (clone $allUserManuscripts)->whereIn('stage', ['initial_assessment', 'peer_review', 'revision'])->count();
        $productionCount = (clone $allUserManuscripts)->where('stage', 'production')->count();
        $publishedCount = (clone $allUserManuscripts)->where('stage', 'publication')->count();
    @endphp

    <div class="py-4 px-4 sm:px-6 max-w-[1200px] mx-auto w-full font-sans text-xs space-y-4">
        
        <!-- Welcome Banner -->
        <div class="bg-[#11244E] text-white rounded-xl py-4 px-6 relative overflow-hidden shadow-sm">
            <div class="absolute right-0 top-0 h-full w-1/2 opacity-40 pointer-events-none">
                <div class="absolute right-10 -top-10 w-36 h-36 bg-[#234079] rounded-full mix-blend-screen filter blur-xl"></div>
                <div class="absolute -right-10 top-10 w-48 h-48 bg-[#1E386B] rounded-full mix-blend-screen"></div>
            </div>

            <div class="relative z-10">
                <span class="text-[10px] uppercase tracking-wider text-blue-200 font-semibold">Author Portal</span>
                <h1 class="text-xl font-bold mt-0.5">
                    Welcome back, {{ $user->first_name }} {{ $user->last_name }} 👋
                </h1>
                <p class="text-[11px] text-blue-100/80 mt-0.5 max-w-xl font-light">
                    Track your submissions, revisions, and publication progress.
                </p>
            </div>
        </div>

        <!-- Statistics Cards (Strictly 4 columns in one single line) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            
            <!-- Card 1: Total Manuscripts -->
            <div class="bg-white rounded-xl p-3.5 border border-gray-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 leading-none">{{ $totalCount }}</h2>
                    <p class="text-[11px] text-gray-500 font-medium mt-1">Total Manuscripts</p>
                </div>
            </div>

            <!-- Card 2: Under Review -->
            <div class="bg-white rounded-xl p-3.5 border border-gray-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 leading-none">{{ $underReviewCount }}</h2>
                    <p class="text-[11px] text-gray-500 font-medium mt-1">Under Review</p>
                </div>
            </div>

            <!-- Card 3: Production -->
            <div class="bg-white rounded-xl p-3.5 border border-gray-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 leading-none">{{ $productionCount }}</h2>
                    <p class="text-[11px] text-gray-500 font-medium mt-1">Production</p>
                </div>
            </div>

            <!-- Card 4: Published -->
            <div class="bg-white rounded-xl p-3.5 border border-gray-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 leading-none">{{ $publishedCount }}</h2>
                    <p class="text-[11px] text-gray-500 font-medium mt-1">Published</p>
                </div>
            </div>
        </div>

        <!-- Manuscripts Section Header & Submit Button -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pt-1">
            <div>
                <h2 class="text-sm font-bold text-gray-900">My Manuscripts</h2>
                <p class="text-gray-500 text-[11px]">Manage and track all your submitted manuscripts.</p>
            </div>
            <a href="{{ route('manuscript.create') }}" class="inline-flex items-center justify-center bg-[#11244E] hover:bg-[#1E386B] text-white font-semibold py-1.5 px-3 rounded-lg transition duration-150 ease-in-out text-xs shadow-sm whitespace-nowrap">
                + Submit Manuscript
            </a>
        </div>

        <!-- Search & Filter Controls -->
        <form method="GET" action="{{ route('dashboard') }}" class="flex flex-col sm:flex-row sm:items-center gap-2">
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
                        @forelse($userManuscripts as $manuscript)
                            @php
                                $stageVal = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'submission') : ($manuscript->stage ?? 'submission');
                                
                                $latestEicFeedback = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
                                $isApproved = $latestEicFeedback && $latestEicFeedback->recommendation === 'approve' && $stageVal === 'initial_assessment';
                                $isRevision = $latestEicFeedback && $latestEicFeedback->recommendation === 'revision';

                                if ($isRevision) {
                                    $targetRouteStage = $stageVal;
                                } elseif ($isApproved) {
                                    $targetRouteStage = 'agreement_confirmation';
                                } else {
                                    $targetRouteStage = $stageVal;
                                }
                            @endphp
                            <tr class="hover:bg-gray-50/50 transition">
                                <td class="py-3 px-4 font-mono text-gray-500 font-medium">{{ $manuscript->reference_no }}</td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-gray-900">{{ $manuscript->title }}</div>
                                    <div class="text-[10px] text-gray-400 mt-0.5">{{ $manuscript->journal->title ?? 'No Journal Assigned' }}</div>
                                </td>
                                <td class="py-3 px-4 text-gray-600 font-medium">
                                    {{ ucfirst(str_replace('_', ' ', $stageVal)) }}
                                </td>
                                <td class="py-3 px-4 text-gray-500">
                                    {{ $manuscript->updated_at ? $manuscript->updated_at->format('m/d/y') : $manuscript->created_at->format('m/d/y') }}
                                </td>
                                <td class="py-3 px-4 text-right space-x-1.5 whitespace-nowrap">
                                    <a href="{{ route('author.manuscripts.stage', ['manuscript' => $manuscript->id, 'stage' => $targetRouteStage]) }}" class="inline-flex items-center gap-1 px-2.5 py-1 border border-blue-200 text-blue-600 hover:bg-blue-50 rounded-lg text-[11px] font-semibold transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        View
                                    </a>
                                    <!-- UPDATED CERTIFICATES LINK -->
                                    <a href="{{ route('author.manuscripts.certificates', $manuscript->id) }}" class="inline-flex items-center gap-1 px-2.5 py-1 border border-emerald-200 text-emerald-600 hover:bg-emerald-50 rounded-lg text-[11px] font-semibold transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                        Certificates
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-gray-400">
                                    No manuscripts found. Click "+ Submit Manuscript" to get started.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- Success Modal for Submission -->
    @if(session('success'))
        <div class="fixed inset-0 z-[100] flex items-center justify-center bg-white/90 backdrop-blur-sm p-4">
            <div class="bg-white rounded-xl shadow-2xl border border-gray-100 p-6 max-w-sm w-full text-center animate-fade-in-up">
                
                <div class="w-14 h-14 bg-green-50 rounded-full flex items-center justify-center mx-auto mb-3">
                    <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                </div>

                <h2 class="text-lg font-bold text-[#11244E] mb-1">Manuscript Submitted!</h2>
                <p class="text-gray-600 text-xs leading-relaxed mb-5">
                    Your manuscript has been received and is now under initial review. <br>
                    <span class="text-[10px] text-gray-400 mt-1 block">You will be notified by email and in-app as it progresses through each stage.</span>
                </p>

                <a href="{{ route('dashboard') }}" class="inline-block bg-[#11244E] text-white px-5 py-2 rounded-xl text-xs font-bold shadow-md hover:bg-[#1E386B] transition w-full">
                    Return to Dashboard
                </a>
            </div>
        </div>
    @endif

</x-app-layout>