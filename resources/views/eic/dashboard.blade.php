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
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mt-5">
            
            <!-- Card 1 -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-blue-50 text-blue-500 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ App\Models\Manuscript::count() }}</h2>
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
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ App\Models\Manuscript::where('stage', 'initial_assessment')->count() }}</h2>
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
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ App\Models\Manuscript::where('stage', 'publication')->whereMonth('updated_at', now()->month)->count() }}</h2>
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

        <!-- Manuscripts Workflow Table Section -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-6 mt-5">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Submitted Manuscripts</h2>
                <p class="text-gray-500 text-xs">Track stages, assess submissions, and assign editors.</p>
            </div>

            <!-- Filter Controls Bar -->
            <form method="GET" action="{{ route('eic.dashboard') ?? request()->url() }}" class="flex flex-col sm:flex-row items-center gap-3 mb-4">
                <div class="relative w-full sm:max-w-xs">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </span>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by title or ID..." class="w-full bg-white border border-gray-200 text-gray-900 text-xs rounded-xl pl-9 pr-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm outline-none transition">
                </div>

                <div class="flex items-center gap-2">
                    <span class="text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    </span>
                    <select name="stage" onchange="this.form.submit()" class="bg-white border border-gray-200 text-gray-700 text-xs rounded-xl px-3 py-2 pr-7 focus:ring-2 focus:ring-blue-500 focus:outline-none shadow-sm appearance-none min-w-[140px] cursor-pointer">
                        <option value="">All Stages</option>
                        <option value="submission" {{ request('stage') == 'submission' ? 'selected' : '' }}>Submission</option>
                        <option value="initial_assessment" {{ request('stage') == 'initial_assessment' ? 'selected' : '' }}>Initial Assessment</option>
                        <option value="peer_review" {{ request('stage') == 'peer_review' ? 'selected' : '' }}>Peer Review</option>
                        <option value="revision" {{ request('stage') == 'revision' ? 'selected' : '' }}>Revision</option>
                        <option value="production" {{ request('stage') == 'production' ? 'selected' : '' }}>Production</option>
                        <option value="publication" {{ request('stage') == 'publication' ? 'selected' : '' }}>Publication</option>
                        <option value="rejected" {{ request('stage') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>
            </form>

            <!-- Data Table -->
            <div class="max-h-[450px] overflow-y-auto overflow-x-auto relative border border-gray-100 rounded-xl">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-wider bg-white sticky top-0 z-10 shadow-sm">
                            <th class="pb-3 pt-3 px-2">Reference No.</th>
                            <th class="pb-3 pt-3 px-2">Title</th>
                            <th class="pb-3 pt-3 px-3">Date Submission</th>
                            <th class="pb-3 pt-3 px-2">Stage</th>
                            <th class="pb-3 pt-3 px-2">Status</th>
                            <th class="pb-3 pt-3 px-2 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50 text-sm">
                        @php
                            $query = App\Models\Manuscript::with(['journal', 'feedbacks'])->latest();

                            if(request('stage')) {
                                $query->where('stage', request('stage'));
                            }

                            if(request('search')) {
                                $search = request('search');
                                $query->where(function($q) use ($search) {
                                    $q->where('title', 'like', "%{$search}%")
                                      ->orWhere('reference_no', 'like', "%{$search}%");
                                });
                            }

                            $manuscripts = $query->get();
                        @endphp

                        @forelse($manuscripts as $manuscript)
                            <tr class="hover:bg-gray-50/50 transition">
                                <td class="py-4 px-2 font-mono text-xs text-gray-500">
                                    {{ $manuscript->reference_no ?? 'ms-' . $manuscript->id }}
                                </td>
                                <td class="py-4 px-2">
                                    <p class="font-bold text-gray-900">{{ $manuscript->title }}</p>
                                    <span class="text-xs text-gray-400">{{ $manuscript->journal->title ?? 'No Journal Assigned' }}</span>
                                </td>

                                <td class="py-4 px-3 text-gray-500 text-xs">
                                    {{ $manuscript->created_at->format('m/d/Y') }}
                                </td>
                                
                                <td class="py-4 px-2 text-gray-600">
                                    @php
                                        $dbStage = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'initial_assessment') : ($manuscript->stage ?? 'initial_assessment');
                                        $currentRound = $manuscript->current_round ?? 1;

                                        $stageFormatted = str_replace('_', ' ', $dbStage);
                                        if (in_array($dbStage, ['peer_review', 'revision']) && $currentRound > 0) {
                                            $stageFormatted .= ' - Round ' . $currentRound;
                                        }
                                    @endphp
                                    <span class="capitalize font-medium">{{ $stageFormatted }}</span>
                                </td>
                                <td class="py-4 px-2">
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
                                            // Was hardcoded to 'final_editorial_decision' for all three —
                                            // meaning clicking through on a manuscript already in TWG
                                            // endorsement, production, or even published sent the EIC back
                                            // into the editorial decision screen instead of wherever it
                                            // actually is. EicDashboardController::show()'s own stage
                                            // auto-routing already trusts $dbStage directly for these
                                            // (see the 'production'/'twg_endorsement' branch there) — this
                                            // view just hadn't been updated to match. Route to the real
                                            // current stage instead.
                                            $targetStage = $dbStage;

                                            $statusText = match ($dbStage) {
                                                'twg_endorsement' => 'Awaiting TWG Endorsement',
                                                'production'      => 'In Production',
                                                'publication'     => 'In Publication',
                                            };
                                            $statusColor = 'bg-emerald-50 text-emerald-600';
                                        } elseif ($hasEditorRecommendedThisRound) {
                                            $statusText = 'Awaiting EiC Decision';
                                            $statusColor = 'bg-amber-50 text-amber-600';
                                            $targetStage = 'final_editorial_decision';
                                        } elseif ($dbStage === 'initial_assessment' && !$latestEicFeedbackGlobal) {
                                            $statusText = 'Pending Assessment';
                                            $statusColor = 'bg-blue-50 text-blue-600';
                                            $targetStage = 'initial_assessment';
                                        } elseif ($isInitialAssessmentRevision) {
                                            $statusText = $hasAuthorSubmittedInitialRevision ? 'Revision Submitted' : 'Revision Requested';
                                            $statusColor = $hasAuthorSubmittedInitialRevision ? 'bg-cyan-50 text-cyan-600' : 'bg-orange-50 text-orange-600';
                                            $targetStage = 'initial_assessment';
                                        } elseif ($isApproved && $dbStage === 'initial_assessment') {
                                            $statusText = 'Waiting for Agreement';
                                            $statusColor = 'bg-amber-50 text-amber-600';
                                            $targetStage = 'agreement_confirmation';
                                        } elseif ($isPostReviewRevision && $hasAuthorSubmittedPostReviewRevision) {
                                            $statusText = 'Revision Submitted';
                                            $statusColor = 'bg-cyan-50 text-cyan-600';
                                            $targetStage = 'final_editorial_decision';
                                        } elseif ($isPostReviewRevision && !$hasAuthorSubmittedPostReviewRevision) {
                                            $statusText = 'Revision Requested';
                                            $statusColor = 'bg-orange-50 text-orange-600';
                                            $targetStage = 'final_editorial_decision';
                                        } else {
                                            if ($manuscript->assigned_editor_id) {
                                                $statusText = 'With Editor / In Review';
                                                $statusColor = 'bg-indigo-50 text-indigo-600';
                                                $targetStage = 'final_editorial_decision';
                                            } else {
                                                $statusText = 'Assign Editor';
                                                $statusColor = 'bg-purple-50 text-purple-600';
                                                $targetStage = 'editor_assignment';
                                            }
                                        }
                                    @endphp
                                    <span class="px-2.5 py-1 rounded-lg text-xs font-semibold {{ $statusColor }}">
                                        {{ $statusText }}
                                    </span>
                                </td>

                                <td class="py-4 px-2 text-right">
                                    @php
                                        // Production and publication are read-only for the EIC (see
                                        // eic/workflow/production.blade.php and publication.blade.php) —
                                        // "Assess" implies an action they can't actually take there.
                                        $linkLabel = match ($targetStage) {
                                            'production', 'publication' => 'View',
                                            'twg_endorsement'           => 'Endorse',
                                            default                     => 'Assess',
                                        };
                                    @endphp
                                    <a href="{{ route('eic.manuscripts.stage', [$manuscript, $targetStage]) }}" class="inline-flex items-center gap-1 bg-amber-50 text-amber-600 hover:bg-amber-100 px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                                        {{ $linkLabel }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-gray-400 text-sm italic">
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