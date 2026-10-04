<x-app-layout>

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

<div class="py-6 px-4 sm:px-6 max-w-[1200px] mx-auto w-full font-sans text-xs space-y-6">

    <!-- Back link -->
    <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 hover:text-[#11244E] transition">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
        </svg>
        Back to Dashboard
    </a>

    <!-- Journal header banner -->
    <div class="relative animated-darker-right-gradient rounded-2xl py-5 px-6 lg:px-8 text-white shadow-xs overflow-hidden border-b-2 border-blue-900/40">
        <div class="relative z-10">
            <p class="text-blue-200 text-[10px] font-semibold uppercase tracking-wider mb-1">Journal</p>
            <h1 class="text-xl font-bold">{{ $journal->title }}</h1>
            @if($journal->acronym || $journal->abbreviation)
                <p class="mt-1 text-blue-100/80 text-xs font-light">{{ $journal->acronym ?? $journal->abbreviation }}</p>
            @endif
        </div>
        
        <!-- Books Graphic Illustration -->
        <div class="absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none z-10 hidden sm:block">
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

    <!-- Journal Stat Counters -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        <!-- Total -->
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

        <!-- Under Review -->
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

        <!-- Production -->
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

        <!-- Published -->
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
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-[#1F2B4D]">Manuscripts</h2>
                <p class="text-gray-600 text-xs mt-0.5">Manuscripts in various stages within {{ $journal->title }}.</p>
            </div>
        </div>

        <!-- Search & Filter Row -->
        <form method="GET" action="{{ route('author.journals.manuscripts', $journal) }}" class="flex flex-col sm:flex-row sm:items-center gap-3">
            <div class="relative w-full sm:max-w-xs">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by title or ID..." class="w-full bg-white border border-gray-200 text-gray-900 text-xs rounded-xl pl-9 pr-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm outline-none transition">
            </div>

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

        <!-- Table -->
        <div class="overflow-x-auto relative border border-gray-100 rounded-xl">
            <table class="w-full border-collapse min-w-[900px] text-left">
                <thead>
                    <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-wider bg-white sticky top-0 z-10 shadow-sm">
                        <th class="py-3 px-4 border-r border-gray-100 whitespace-nowrap">Reference No.</th>
                        <th class="py-3 px-4 border-r border-gray-100">Title</th>
                        <th class="py-3 px-4 border-r border-gray-100 whitespace-nowrap">Author</th>
                        <th class="py-3 px-4 border-r border-gray-100 whitespace-nowrap">Current Stage</th>
                        <th class="py-3 px-4 border-r border-gray-100 whitespace-nowrap">Status</th>
                        <th class="py-3 px-4 border-r border-gray-100 whitespace-nowrap text-center">Last Updated</th>
                        <th class="py-3 px-4 whitespace-nowrap text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 text-xs">

                    @forelse($manuscripts as $manuscript)
                        @php
                            $stageVal = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'submission') : ($manuscript->stage ?? 'submission');

                            // Human-readable "Current Stage" label — falls back to the
                            // TWG production sub-stage labels while in production, and
                            // to "Published" once the issue goes live.
                            if ($stageVal === 'rejected') {
                                $currentStageLabel = 'Rejected';
                                $stageBadgeColors = 'bg-red-100 text-red-800';
                            } elseif ($stageVal === 'publication') {
                                $currentStageLabel = 'Published';
                                $stageBadgeColors = 'bg-emerald-100 text-emerald-800';
                            } elseif (in_array($stageVal, ['production', 'twg_endorsement'])) {
                                $productionStage = $manuscript->production_stage ?? 'twg_role_assignment';
                                $currentStageLabel = \App\Http\Controllers\Twg\TwgController::STAGES[$productionStage]
                                    ?? 'TWG Role Assignment';
                                $stageBadgeColors = match($productionStage) {
                                    'copyediting_review'        => 'bg-purple-100 text-purple-800',
                                    'typesetting_layout_review' => 'bg-indigo-100 text-indigo-800',
                                    'final_proof_generation'    => 'bg-emerald-100 text-emerald-800',
                                    'ready_for_publication'     => 'bg-emerald-100 text-emerald-800',
                                    default => 'bg-blue-100 text-blue-800',
                                };
                            } else {
                                $currentStageLabel = ucfirst(str_replace('_', ' ', $stageVal));
                                $stageBadgeColors = match($stageVal) {
                                    'revision' => 'bg-orange-100 text-orange-800',
                                    'initial_assessment' => 'bg-blue-100 text-blue-800',
                                    'peer_review' => 'bg-purple-100 text-purple-800',
                                    default => 'bg-gray-100 text-gray-800'
                                };
                            }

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
                                $statusText = 'In Progress';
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

                            // Certificates are only available once the manuscript is fully published
                            $isFullyPublished = ($stageVal === 'publication' && !is_null($manuscript->published_at));
                        @endphp
                        <tr class="hover:bg-gray-50/50 transition">
                            <td class="py-4 px-4 font-mono text-gray-500 font-medium whitespace-nowrap border-r border-gray-100">
                                {{ $manuscript->reference_no }}
                            </td>
                            <td class="py-4 px-4 border-r border-gray-100">
                                <div class="font-semibold text-gray-900 line-clamp-1">{{ $manuscript->title }}</div>
                            </td>
                            <td class="py-4 px-4 text-gray-600 border-r border-gray-100 whitespace-nowrap">
                                {{ $manuscript->user->first_name ?? '' }} {{ $manuscript->user->last_name ?? '' }}
                            </td>
                            <td class="py-4 px-4 border-r border-gray-100 whitespace-nowrap">
                                <span class="inline-block px-2.5 py-1 rounded-full font-semibold {{ $stageBadgeColors }}">
                                    {{ $currentStageLabel }}
                                </span>
                            </td>
                            <td class="py-4 px-4 border-r border-gray-100 whitespace-nowrap">
                                <span class="inline-block px-2.5 py-1 rounded-full font-semibold {{ $statusColor }}">
                                    {{ $statusText }}
                                </span>
                            </td>
                            <td class="py-4 px-4 text-gray-500 text-center border-r border-gray-100 whitespace-nowrap">
                                {{ $manuscript->updated_at ? $manuscript->updated_at->format('Y-m-d') : $manuscript->created_at->format('Y-m-d') }}
                            </td>
                            <td class="py-4 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-2">
                                    <a href="{{ route('author.manuscripts.stage', ['manuscript' => $manuscript->id, 'stage' => $targetRouteStage]) }}"
                                       class="border border-blue-200 text-blue-600 hover:bg-blue-50 px-2.5 py-1 rounded-lg font-semibold inline-flex items-center gap-1 transition">
                                       <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                        View Workflow
                                    </a>

                                    @if($isFullyPublished)
                                        <a href="{{ route('manuscripts.certificates.index', $manuscript->id) }}"
                                           class="inline-flex items-center px-2.5 py-1 bg-amber-500 hover:bg-amber-600 text-white font-semibold rounded-lg transition-colors">
                                            Certificates
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-gray-500">
                                No manuscripts found for this journal.
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>
    </div>
</div>
</x-app-layout>