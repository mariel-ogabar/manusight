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

    <div class="py-6 px-4 sm:px-6 max-w-[1200px] mx-auto w-full font-sans text-xs space-y-5">
        
        <!-- Back link -->
        <a href="{{ route('eic.dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 hover:text-[#11244E] transition">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
            Back to Dashboard
        </a>

        <!-- Journal header banner with Animated Gradient (thinner vertical padding py-4, without bottom accent border) -->
        <div class="relative animated-darker-right-gradient rounded-2xl py-4 px-6 text-white shadow-xs overflow-hidden">
            <div class="absolute right-0 top-0 h-full w-1/2 opacity-40 pointer-events-none">
                <div class="absolute right-10 -top-10 w-48 h-48 bg-[#234079] rounded-full mix-blend-screen filter blur-2xl"></div>
                <div class="absolute -right-10 top-10 w-60 h-60 bg-[#1E386B] rounded-full mix-blend-screen"></div>
            </div>
            <div class="relative z-10">
                <p class="text-blue-200 text-[10px] font-semibold uppercase tracking-wider mb-0.5">Journal</p>
                <h1 class="text-xl font-bold">{{ $journal->title }}</h1>
                @if($journal->acronym || $journal->abbreviation)
                    <p class="mt-0.5 text-blue-100 text-xs font-light">{{ $journal->acronym ?? $journal->abbreviation }}</p>
                @endif
            </div>
        </div>

        <!-- Journal Stat Counters -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mt-5">

            <!-- Total -->
            <div class="bg-white rounded-2xl shadow-xs border border-gray-100 py-3 px-4 flex items-center gap-4">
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

            <!-- Awaiting Assessment -->
            <div class="bg-white rounded-2xl shadow-xs border border-gray-100 py-3 px-4 flex items-center gap-4">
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

            <!-- Production -->
            <div class="bg-white rounded-2xl shadow-xs border border-gray-100 py-3 px-4 flex items-center gap-4">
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
            <div class="bg-white rounded-2xl shadow-xs border border-gray-100 py-3 px-4 flex items-center gap-4">
                <div class="text-green-600 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $publishedCount }}</h2>
                    <p class="text-gray-500 text-xs font-medium">Published</p>
                </div>
            </div>
        </div>

        <!-- Manuscripts Table Section (Left blue accent border removed) -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-6 mt-5">
            <div class="mb-4">
                <h2 class="text-lg font-bold text-[#11244E]">Submitted Manuscripts</h2>
                <p class="text-xs text-gray-600">Track stages, assess submissions, and assign editors for {{ $journal->title }}.</p>
            </div>

            <!-- Filter Controls Bar -->
            <form method="GET" action="{{ route('eic.journals.manuscripts', $journal) }}" class="flex flex-col sm:flex-row sm:items-center gap-3 mb-4">
                <div class="relative w-full sm:w-64">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by title or ID..." class="w-full bg-white border border-gray-200 text-gray-900 text-xs rounded-xl pl-9 pr-3 py-2 focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] shadow-xs outline-none transition">
                </div>

                <div class="relative w-full sm:w-48">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                    </div>
                    <select name="stage" onchange="this.form.submit()" class="w-full bg-white border border-gray-200 text-gray-700 text-xs rounded-xl pl-9 pr-8 py-2 focus:ring-2 focus:ring-[#11244E] focus:outline-none shadow-xs appearance-none cursor-pointer">
                        <option value="">All Stages</option>
                        <option value="submission" {{ request('stage') == 'submission' ? 'selected' : '' }}>Submission</option>
                        <option value="initial_assessment" {{ request('stage') == 'initial_assessment' ? 'selected' : '' }}>Initial Assessment</option>
                        <option value="peer_review" {{ request('stage') == 'peer_review' ? 'selected' : '' }}>Peer Review</option>
                        <option value="revision" {{ request('stage') == 'revision' ? 'selected' : '' }}>Revision</option>
                        <option value="production" {{ request('stage') == 'production' ? 'selected' : '' }}>Production</option>
                        <option value="publication" {{ request('stage') == 'publication' ? 'selected' : '' }}>Publication</option>
                        <option value="rejected" {{ request('stage') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </div>
                </div>
            </form>

            <!-- Data Table -->
            <div class="overflow-x-auto relative border border-gray-100 rounded-xl">
                <table class="w-full border-collapse min-w-[900px]">
                    <thead>
                        <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-wider bg-white sticky top-0 z-10 shadow-sm">
                            <th class="pb-3 pt-3 px-3 w-[15%] text-center whitespace-nowrap border-r border-gray-100">Reference No.</th>
                            <th class="pb-3 pt-3 px-3 w-[35%] text-center border-r border-gray-100">Title</th>
                            <th class="pb-3 pt-3 px-3 w-[12%] text-center whitespace-nowrap border-r border-gray-100">Date Submission</th>
                            <th class="pb-3 pt-3 px-3 w-[12%] text-center whitespace-nowrap border-r border-gray-100">Stage</th>
                            <th class="pb-3 pt-3 px-3 w-[12%] text-center whitespace-nowrap border-r border-gray-100">Status</th>
                            <th class="pb-3 pt-3 px-3 w-[8%] text-center whitespace-nowrap">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50 text-xs">
                        @forelse($manuscripts as $manuscript)
                            <tr class="hover:bg-gray-50/50 transition">
                                <td class="py-4 px-3 font-mono text-gray-500 font-medium text-center whitespace-nowrap border-r border-gray-100">
                                    {{ $manuscript->reference_no ?? 'ms-' . $manuscript->id }}
                                </td>
                                <td class="py-4 px-3 text-left border-r border-gray-100">
                                    <div class="font-semibold text-gray-900 text-justify text-xs">{{ $manuscript->title }}</div>
                                    <div class="text-[10px] text-gray-400 mt-0.5 text-justify">{{ $journal->title }}</div>
                                </td>

                                <td class="py-4 px-3 text-gray-500 text-center whitespace-nowrap border-r border-gray-100">
                                    {{ $manuscript->created_at->format('m/d/Y') }}
                                </td>
                                
                                <td class="py-4 px-3 text-center whitespace-nowrap border-r border-gray-100">
                                    @php
                                        $dbStage = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'initial_assessment') : ($manuscript->stage ?? 'initial_assessment');
                                        $currentRound = $manuscript->current_round ?? 1;

                                        $stageFormatted = str_replace('_', ' ', $dbStage);
                                        if (in_array($dbStage, ['peer_review', 'revision']) && $currentRound > 0) {
                                            $stageFormatted .= ' - Round ' . $currentRound;
                                        }

                                        $stageBadgeColors = match($dbStage) {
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
                                        {{ ucfirst($stageFormatted) }}
                                    </span>
                                </td>
                                <td class="py-4 px-3 text-center whitespace-nowrap border-r border-gray-100">
                                    @php
                                        $currentRound = $manuscript->current_round ?? 1;
                                        
                                        $latestEicFeedbackGlobal = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
                                        $latestEicFeedbackThisRound = $manuscript->feedbacks->where('role_type', 'eic')->where('round', $currentRound)->sortByDesc('created_at')->first();
                                        $currentRoundEditorFeedback = $manuscript->feedbacks->where('role_type', 'editor')->where('round', $currentRound)->sortByDesc('created_at')->first();
                                        
                                        $isApproved = $latestEicFeedbackGlobal && $latestEicFeedbackGlobal->recommendation === 'approve';
                                        $isInitialAssessmentRevision = $dbStage === 'initial_assessment' && $latestEicFeedbackGlobal && $latestEicFeedbackGlobal->recommendation === 'revision';
                                        
                                        $isPostReviewRevision = ($dbStage === 'revision' || $dbStage === 'peer_review') && 
                                            $latestEicFeedbackThisRound && 
                                            in_array($latestEicFeedbackThisRound->recommendation, ['minor_revision', 'major_revision', 'revision']);

                                        $hasEditorRecommendedThisRound = $currentRoundEditorFeedback && in_array($currentRoundEditorFeedback->recommendation, ['accept', 'minor_revision', 'major_revision', 'decline']);

                                        $hasAuthorSubmittedInitialRevision = false;
                                        if ($isInitialAssessmentRevision && $latestEicFeedbackGlobal) {
                                            $hasAuthorSubmittedInitialRevision = $manuscript->files->where('created_at', '>', $latestEicFeedbackGlobal->created_at)->isNotEmpty();
                                        }

                                        $hasAuthorSubmittedPostReviewRevision = false;
                                        if ($isPostReviewRevision && $latestEicFeedbackThisRound) {
                                            $hasAuthorSubmittedPostReviewRevision = $manuscript->files->where('round_assigned', $currentRound)->where('created_at', '>', $latestEicFeedbackThisRound->created_at)->isNotEmpty();
                                        }

                                        if (in_array($dbStage, ['twg_endorsement', 'production', 'publication'])) {
                                            $targetStage = $dbStage;
                                            $statusText = match ($dbStage) {
                                                'twg_endorsement' => 'Awaiting TWG Endorsement',
                                                'production'      => 'In Production',
                                                'publication'     => 'In Publication',
                                            };
                                            $statusColor = 'bg-emerald-100 text-emerald-800';
                                        } elseif ($hasEditorRecommendedThisRound) {
                                            $statusText = 'Awaiting EiC Decision';
                                            $statusColor = 'bg-amber-100 text-amber-800';
                                            $targetStage = 'final_editorial_decision';
                                        } elseif ($dbStage === 'initial_assessment' && !$latestEicFeedbackGlobal) {
                                            $statusText = 'Pending Assessment';
                                            $statusColor = 'bg-blue-100 text-blue-800';
                                            $targetStage = 'initial_assessment';
                                        } elseif ($isInitialAssessmentRevision) {
                                            $statusText = $hasAuthorSubmittedInitialRevision ? 'Revision Submitted' : 'Revision Requested';
                                            $statusColor = $hasAuthorSubmittedInitialRevision ? 'bg-cyan-100 text-cyan-800' : 'bg-orange-100 text-orange-800';
                                            $targetStage = 'initial_assessment';
                                        } elseif ($isApproved && $dbStage === 'initial_assessment') {
                                            $statusText = 'Waiting for Agreement';
                                            $statusColor = 'bg-amber-100 text-amber-800';
                                            $targetStage = 'agreement_confirmation';
                                        } elseif ($isPostReviewRevision && $hasAuthorSubmittedPostReviewRevision) {
                                            $statusText = 'Revision Submitted';
                                            $statusColor = 'bg-cyan-100 text-cyan-800';
                                            $targetStage = 'final_editorial_decision';
                                        } elseif ($isPostReviewRevision && !$hasAuthorSubmittedPostReviewRevision) {
                                            $statusText = 'Revision Requested';
                                            $statusColor = 'bg-orange-100 text-orange-800';
                                            $targetStage = 'final_editorial_decision';
                                        } else {
                                            if ($manuscript->assigned_editor_id) {
                                                $statusText = 'With Editor / In Review';
                                                $statusColor = 'bg-indigo-100 text-indigo-800';
                                                $targetStage = 'final_editorial_decision';
                                            } else {
                                                $statusText = 'Assign Editor';
                                                $statusColor = 'bg-purple-100 text-purple-800';
                                                $targetStage = 'editor_assignment';
                                            }
                                        }
                                    @endphp
                                    <span class="inline-block px-2.5 py-1 rounded-full font-semibold {{ $statusColor }}">
                                        {{ $statusText }}
                                    </span>
                                </td>

                                <td class="py-4 px-3 text-center whitespace-nowrap">
                                    @php
                                        $linkLabel = match ($targetStage) {
                                            'production', 'publication' => 'View',
                                            'twg_endorsement'           => 'Endorse',
                                            default                     => 'Assess',
                                        };
                                    @endphp
                                    <div class="inline-flex items-center justify-center">
                                        <a href="{{ route('eic.manuscripts.stage', [$manuscript, $targetStage]) }}" class="border border-blue-200 text-blue-600 hover:bg-blue-50 px-2.5 py-1 rounded-lg font-semibold inline-flex items-center gap-1 transition">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                            {{ $linkLabel }}
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-gray-500">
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