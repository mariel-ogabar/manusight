<x-app-layout>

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
<div class="py-6 px-4 sm:px-6 max-w-[1200px] mx-auto w-full font-sans text-xs space-y-5">
    
    <!-- Welcome Banner Section with Animated Gradient -->
    <div class="relative animated-darker-right-gradient rounded-xl py-4 px-6 text-white shadow-sm overflow-hidden flex items-center justify-between border-b-2 border-blue-900/40">
        
        <!-- Left Content: Welcome Text and Portal Info -->
        <div class="relative z-10">
            <p class="text-blue-200 text-[10px] font-semibold uppercase tracking-wider mb-0.5">Author Portal</p>
            <h1 class="text-xl font-bold">Welcome back, {{ $user->first_name }} {{ $user->last_name }} 👋</h1>
            <p class="mt-0.5 text-blue-100 text-xs max-w-xl font-light">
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
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mt-5">
        
        <!-- Statistic Card 1: Total Manuscripts -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 py-3 px-4 flex items-center gap-4">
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
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 py-3 px-4 flex items-center gap-4">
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
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 py-3 px-4 flex items-center gap-4">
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
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 py-3 px-4 flex items-center gap-4">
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

    <!-- Manuscripts Table Section -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-6 mt-5">
        <div class="mb-4">
            <h2 class="text-lg font-bold text-[#1F2B4D]">My Manuscripts</h2>
            <p class="text-xs text-gray-600">Manage and track all your submitted manuscripts.</p>
        </div>

        <!-- Search & Filter Controls -->
        <form method="GET" action="{{ route('dashboard') }}" class="flex flex-col sm:flex-row sm:items-center gap-3 mb-4">
            
            <!-- Search Input Field -->
            <div class="relative w-full sm:w-64">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by title or ID..." class="w-full bg-white border border-gray-200 text-gray-900 text-xs rounded-xl pl-9 pr-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm outline-none transition">
            </div>

            <!-- Stage Filter Dropdown -->
            <div class="relative w-full sm:w-48">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                </div>
                <select name="stage" onchange="this.form.submit()" class="w-full bg-white border border-gray-200 text-gray-700 text-xs rounded-xl pl-9 pr-8 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none shadow-sm appearance-none cursor-pointer">
                    <option value="">All Stages</option>
                    <option value="submission" @selected(request('stage') == 'submission')>Submission</option>
                    <option value="initial_assessment" @selected(request('stage') == 'initial_assessment')>Initial Assessment</option>
                    <option value="peer_review" @selected(request('stage') == 'peer_review')>Peer Review</option>
                    <option value="revision" @selected(request('stage') == 'revision')>Revision</option>
                    <option value="production" @selected(request('stage') == 'production')>Production</option>
                    <option value="publication" @selected(request('stage') == 'publication')>Publication</option>
                    <option value="rejected" @selected(request('stage') == 'rejected')>Rejected</option>
                </select>
                <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none text-gray-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                </div>
            </div>
        </form>

        <!-- Manuscripts Data Table -->
        <div class="overflow-x-auto relative border border-gray-100 rounded-xl">
            <table class="w-full border-collapse min-w-[900px]">
                <thead>
                    <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-wider bg-white sticky top-0 z-10 shadow-sm">
                        <th class="pb-3 pt-3 px-3 w-[15%] text-center whitespace-nowrap border-r border-gray-100">Reference No.</th>
                        <th class="pb-3 pt-3 px-3 w-[35%] text-center border-r border-gray-100">Title</th>
                        <th class="pb-3 pt-3 px-3 w-[12%] text-center whitespace-nowrap border-r border-gray-100">Date Submission</th>
                        <th class="pb-3 pt-3 px-3 w-[12%] text-center whitespace-nowrap border-r border-gray-100">Stage</th>
                        <th class="pb-3 pt-3 px-3 w-[12%] text-center whitespace-nowrap border-r border-gray-100">Status</th>
                        <th class="pb-3 pt-3 px-3 w-[12%] text-center whitespace-nowrap border-r border-gray-100">Last Updated</th>
                        <th class="pb-3 pt-3 px-3 w-[8%] text-center whitespace-nowrap">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 text-xs">
                        
                    @forelse($userManuscripts as $manuscript)
                        <tr class="hover:bg-gray-50/50 transition">
                            <td class="py-4 px-3 font-mono text-gray-500 font-medium text-center whitespace-nowrap border-r border-gray-100">
                                {{ $manuscript->reference_no }}
                            </td>
                            <td class="py-4 px-3 text-left border-r border-gray-100">
                                <div class="font-semibold text-gray-900 text-justify text-xs">{{ $manuscript->title }}</div>
                                <div class="text-[10px] text-gray-400 mt-0.5 text-justify">{{ $manuscript->journal->title ?? 'No Journal Assigned' }}</div>
                            </td>
                            <td class="py-4 px-3 text-gray-500 text-center whitespace-nowrap border-r border-gray-100">
                                {{ $manuscript->created_at->format('m/d/Y') }}
                            </td>
                            <td class="py-4 px-3 text-center whitespace-nowrap border-r border-gray-100">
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
                                <span class="inline-block px-2.5 py-1 rounded-full font-semibold {{ $stageBadgeColors }}">
                                    {{ ucfirst(str_replace('_', ' ', $stageVal)) }}
                                </span>
                            </td>
                            <td class="py-4 px-3 text-center whitespace-nowrap border-r border-gray-100">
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
                                        $statusColor = 'bg-red-100 text-red-800';
                                        $targetRouteStage = $stageVal;
                                    } elseif ($stageVal === 'publication') {
                                        $statusText = 'Published';
                                        $statusColor = 'bg-emerald-100 text-emerald-800';
                                        $targetRouteStage = $stageVal;
                                    } elseif (in_array($stageVal, ['production', 'twg_endorsement'])) {
                                        $statusText = 'In Production';
                                        $statusColor = 'bg-indigo-100 text-indigo-800';
                                        $targetRouteStage = $stageVal;
                                    } elseif (($isInitialAssessmentRevision && !$hasAuthorSubmittedInitialRevision) || ($isPostReviewRevision && !$hasAuthorSubmittedPostReviewRevision)) {
                                        $statusText = 'Revision Needed';
                                        $statusColor = 'bg-orange-100 text-orange-800';
                                        $targetRouteStage = $stageVal;
                                    } elseif (($isInitialAssessmentRevision && $hasAuthorSubmittedInitialRevision) || ($isPostReviewRevision && $hasAuthorSubmittedPostReviewRevision)) {
                                        $statusText = 'Revision Submitted';
                                        $statusColor = 'bg-cyan-100 text-cyan-800';
                                        $targetRouteStage = $stageVal;
                                    } elseif ($isApproved) {
                                        $statusText = 'Agreement Required';
                                        $statusColor = 'bg-amber-100 text-amber-800';
                                        $targetRouteStage = 'agreement_confirmation';
                                    } elseif ($stageVal === 'peer_review') {
                                        $statusText = 'Under Review';
                                        $statusColor = 'bg-purple-100 text-purple-800';
                                        $targetRouteStage = $stageVal;
                                    } elseif ($stageVal === 'initial_assessment' && !$latestEicFeedbackGlobal) {
                                        $statusText = 'Pending Assessment';
                                        $statusColor = 'bg-blue-100 text-blue-800';
                                        $targetRouteStage = $stageVal;
                                    } else {
                                        $statusText = 'In Progress';
                                        $statusColor = 'bg-gray-100 text-gray-800';
                                        $targetRouteStage = $stageVal;
                                    }
                                @endphp
                                <span class="inline-block px-2.5 py-1 rounded-full font-semibold {{ $statusColor }}">
                                    {{ $statusText }}
                                </span>
                            </td>
                            <td class="py-4 px-3 text-gray-500 text-center whitespace-nowrap border-r border-gray-100">
                                {{ $manuscript->updated_at ? $manuscript->updated_at->format('m/d/Y') : $manuscript->created_at->format('m/d/Y') }}
                            </td>
                            <td class="py-4 px-3 text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center">
                                    <a href="{{ route('author.manuscripts.stage', ['manuscript' => $manuscript->id, 'stage' => $targetRouteStage]) }}" class="border border-blue-200 text-blue-600 hover:bg-blue-50 px-2.5 py-1 rounded-lg font-semibold inline-flex items-center gap-1 transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                        View
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-gray-500">
                                No manuscripts found.
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>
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

            <h2 class="text-xl font-oid text-[#11244E] mb-1.5">Manuscript Submitted!</h2>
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