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

        <!-- Manuscripts Table Section -->
         <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-6 mt-5">
            <div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">My Manuscripts</h2>
                    <p class="text-gray-500 text-xs">Manage and track all your submitted manuscripts.</p>
                </div>
                <a href="{{ route('manuscript.create') }}" class="inline-flex items-center justify-center bg-[#11244E] hover:bg-[#1E386B] text-white font-semibold py-2 px-4 rounded-xl transition duration-150 ease-in-out text-xs shadow-sm whitespace-nowrap">
                    + Submit Manuscript
                </a>
            </div>

            <!-- Search & Filter Row -->
            <form method="GET" action="{{ route('dashboard') }}" class="flex flex-col sm:flex-row sm:items-center gap-3 mb-4">
                <!-- Search -->
                <div class="relative w-full sm:max-w-xs">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by title or ID..." class="w-full bg-white border border-gray-200 text-gray-900 text-xs rounded-xl pl-9 pr-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm outline-none transition">
                </div>

                <!-- Filter -->
                <div class="flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                    <select name="stage" onchange="this.form.submit()" class="bg-white border border-gray-200 text-gray-700 text-xs rounded-xl px-3 py-2 pr-7 focus:ring-2 focus:ring-blue-500 focus:outline-none shadow-sm appearance-none min-w-[140px] cursor-pointer">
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

            <!-- Table -->
            <div class="max-h-[450px] overflow-y-auto overflow-x-auto relative border border-gray-100 rounded-xl">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-wider bg-white sticky top-0 z-10 shadow-sm">
                            <th class="pb-3 pt-3 px-3">Reference No.</th>
                            <th class="pb-3 pt-3 px-3">Title</th>
                            <th class="pb-3 pt-3 px-3">Date Submission</th>
                            <th class="pb-3 pt-3 px-3">Stage</th>
                            <th class="pb-3 pt-3 px-3">Status</th>
                            <th class="pb-3 pt-3 px-3">Last Updated</th>
                            <th class="pb-3 pt-3 px-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50 text-sm">
                            
                            @forelse($userManuscripts as $manuscript)
                                <tr class="hover:bg-gray-50/50 transition">
                                    <td class="py-4 px-3 font-mono text-xs text-gray-500 font-medium">
                                        {{ $manuscript->reference_no }}
                                    </td>
                                    <td class="py-4 px-3">
                                        <div class="font-semibold text-gray-900">{{ $manuscript->title }}</div>
                                        <div class="text-[11px] text-gray-400 mt-0.5">{{ $manuscript->journal->title ?? 'No Journal Assigned' }}</div>
                                    </td>
                                    <td class="py-4 px-3 text-gray-500 text-xs">
                                        {{ $manuscript->created_at->format('m/d/Y') }}
                                    </td>
                                    <td class="py-4 px-3">
                                        @php
                                            $stageVal = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'submission') : ($manuscript->stage ?? 'submission');
                                            
                                            $stageBadgeColors = match($stageVal) {
                                                'rejected' => 'bg-red-100 text-red-800',
                                                'revision' => 'bg-orange-100 text-orange-800',
                                                'initial_assessment' => 'bg-blue-100 text-blue-800',
                                                'peer_review' => 'bg-purple-100 text-purple-800',
                                                'production' => 'bg-indigo-100 text-indigo-800',
                                                'publication' => 'bg-emerald-100 text-emerald-800',
                                                default => 'bg-gray-100 text-gray-800'
                                            };
                                        @endphp
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $stageBadgeColors }}">
                                            {{ ucfirst(str_replace('_', ' ', $stageVal)) }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-3">
                                        @php
                                            $currentRound = $manuscript->current_round ?? 1;
                                            $latestEicFeedbackGlobal = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
                                            $latestEicFeedbackThisRound = $manuscript->feedbacks->where('role_type', 'eic')->where('round', $currentRound)->sortByDesc('created_at')->first();
                                            
                                            $isApproved = $latestEicFeedbackGlobal && $latestEicFeedbackGlobal->recommendation === 'approve' && $stageVal === 'initial_assessment';
                                            
                                            $isInitialAssessmentRevision = $stageVal === 'initial_assessment' && $latestEicFeedbackGlobal && in_array($latestEicFeedbackGlobal->recommendation, ['revision', 'minor_revision', 'major_revision']);
                                            
                                            $isPostReviewRevision = in_array($stageVal, ['revision', 'peer_review']) && 
                                                $latestEicFeedbackThisRound && 
                                                in_array($latestEicFeedbackThisRound->recommendation, ['minor_revision', 'major_revision', 'revision']);

                                            $hasAuthorSubmittedInitialRevision = false;
                                            if ($isInitialAssessmentRevision && $latestEicFeedbackGlobal) {
                                                $hasAuthorSubmittedInitialRevision = $manuscript->files->where('created_at', '>', $latestEicFeedbackGlobal->created_at)->isNotEmpty();
                                            }

                                            $hasAuthorSubmittedPostReviewRevision = false;
                                            if ($isPostReviewRevision && $latestEicFeedbackThisRound) {
                                                $hasAuthorSubmittedPostReviewRevision = $manuscript->files->where('round_assigned', $currentRound)->where('created_at', '>', $latestEicFeedbackThisRound->created_at)->isNotEmpty();
                                            }

                                            if ($stageVal === 'rejected') {
                                                $statusText = 'Rejected';
                                                $statusColor = 'bg-red-100 text-red-800 border border-red-200';
                                                $targetRouteStage = $stageVal;
                                            } elseif ($stageVal === 'publication') {
                                                $statusText = 'Published';
                                                $statusColor = 'bg-emerald-100 text-emerald-800 border border-emerald-200';
                                                $targetRouteStage = $stageVal;
                                            } elseif (in_array($stageVal, ['production', 'twg_endorsement'])) {
                                                $statusText = 'In Production';
                                                $statusColor = 'bg-indigo-100 text-indigo-800 border border-indigo-200';
                                                $targetRouteStage = $stageVal;
                                            } elseif (($isInitialAssessmentRevision && !$hasAuthorSubmittedInitialRevision) || ($isPostReviewRevision && !$hasAuthorSubmittedPostReviewRevision)) {
                                                $statusText = 'Revision Needed';
                                                $statusColor = 'bg-orange-100 text-orange-800 border border-orange-200';
                                                $targetRouteStage = $stageVal;
                                            } elseif (($isInitialAssessmentRevision && $hasAuthorSubmittedInitialRevision) || ($isPostReviewRevision && $hasAuthorSubmittedPostReviewRevision)) {
                                                $statusText = 'Revision Submitted';
                                                $statusColor = 'bg-cyan-100 text-cyan-800 border border-cyan-200';
                                                $targetRouteStage = $stageVal;
                                            } elseif ($isApproved) {
                                                $statusText = 'Agreement Required';
                                                $statusColor = 'bg-amber-100 text-amber-800 border border-amber-200';
                                                $targetRouteStage = 'agreement_confirmation';
                                            } elseif ($stageVal === 'peer_review') {
                                                $statusText = 'Under Review';
                                                $statusColor = 'bg-indigo-50 text-indigo-700 border border-indigo-200';
                                                $targetRouteStage = $stageVal;
                                            } elseif ($stageVal === 'initial_assessment' && !$latestEicFeedbackGlobal) {
                                                $statusText = 'Pending Assessment';
                                                $statusColor = 'bg-blue-100 text-blue-800';
                                                $targetRouteStage = $stageVal;
                                            } else {
                                                $statusText = 'In Progress';
                                                $statusColor = 'bg-gray-100 text-gray-700';
                                                $targetRouteStage = $stageVal;
                                            }
                                        @endphp
                                        <span class="px-2.5 py-1 rounded-md text-xs font-medium {{ $statusColor }}">
                                            {{ $statusText }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-3 text-gray-500 text-xs">
                                        {{ $manuscript->updated_at ? $manuscript->updated_at->format('m/d/Y') : $manuscript->created_at->format('m/d/Y') }}
                                    </td>
                                    <td class="py-4 px-3 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route('author.manuscripts.stage', ['manuscript' => $manuscript->id, 'stage' => $targetRouteStage]) }}" class="border border-blue-200 text-blue-600 hover:bg-blue-50 px-2.5 py-1 rounded-lg text-[11px] font-semibold flex items-center gap-1 transition">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                                View
                                            </a>
                                            {{-- Certificates link disabled until author.certificates.index route is implemented --}}
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-10 text-center text-gray-500">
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