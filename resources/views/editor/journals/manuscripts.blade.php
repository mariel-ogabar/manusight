<x-app-layout>
    <div class="py-6 px-4 sm:px-6 max-w-[1200px] mx-auto w-full font-sans text-sm space-y-5">

        <!-- Back link -->
        <a href="{{ route('editor.dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 hover:text-[#11244E] transition">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
            Back to Dashboard
        </a>

        <!-- Journal header banner -->
        <div class="relative bg-[#11244E] rounded-xl p-6 lg:p-8 text-white shadow-sm overflow-hidden">
            <div class="absolute right-0 top-0 h-full w-1/2 opacity-40 pointer-events-none">
                <div class="absolute right-10 -top-10 w-48 h-48 bg-[#234079] rounded-full mix-blend-screen filter blur-2xl"></div>
                <div class="absolute -right-10 top-10 w-60 h-60 bg-[#1E386B] rounded-full mix-blend-screen"></div>
            </div>
            <div class="relative z-10">
                <p class="text-blue-200/80 text-[10px] font-semibold uppercase tracking-wider mb-1">Journal</p>
                <h1 class="text-2xl font-bold">{{ $journal->title }}</h1>
                @if($journal->acronym || $journal->abbreviation)
                    <p class="mt-1 text-blue-100/80 text-xs">{{ $journal->acronym ?? $journal->abbreviation }}</p>
                @endif
            </div>
        </div>

        <!-- Journal Stat Counters -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mt-5">

            <!-- Total -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-blue-50 text-blue-500 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $totalCount }}</h2>
                    <p class="text-gray-500 text-xs font-medium">Total Assigned</p>
                </div>
            </div>

            <!-- Under Review -->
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

            <!-- Needs Recommendation -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-purple-50 text-purple-500 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $needsRecCount }}</h2>
                    <p class="text-gray-500 text-xs font-medium">Needs Recommendation</p>
                </div>
            </div>

            <!-- Accepted / Published -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-green-50 text-green-500 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $acceptedCount }}</h2>
                    <p class="text-gray-500 text-xs font-medium">Accepted / Published</p>
                </div>
            </div>
        </div>

        <!-- Manuscripts Table Section -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-6 mt-5">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Assigned Manuscripts</h2>
                <p class="text-gray-500 text-xs">Track stages, coordinate peer review, and manage assigned manuscripts for {{ $journal->title }}.</p>
            </div>

            <!-- Filter Controls Bar -->
            <form method="GET" action="{{ route('editor.journals.manuscripts', $journal) }}" class="flex flex-col sm:flex-row items-center gap-3 mb-4">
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

            <!-- Data Table -->
            <div class="max-h-[550px] overflow-y-auto overflow-x-auto relative border border-gray-100 rounded-xl">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-wider bg-white sticky top-0 z-10 shadow-sm">
                            <th class="pb-3 pt-3 px-3">Reference No.</th>
                            <th class="pb-3 pt-3 px-3">Title</th>
                            <th class="pb-3 pt-3 px-3">Date Submission</th>
                            <th class="pb-3 pt-3 px-3">Round</th>
                            <th class="pb-3 pt-3 px-3">Status</th>
                            <th class="pb-3 pt-3 px-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50 text-sm">
                        @forelse($list as $manuscript)
                            <tr class="hover:bg-gray-50/50 transition">
                                <td class="py-4 px-3 font-mono text-xs text-gray-500 font-medium">
                                    {{ $manuscript->reference_no }}
                                </td>
                                <td class="py-4 px-3">
                                    <div class="font-bold text-gray-900 line-clamp-1">{{ $manuscript->title }}</div>
                                    <div class="text-[11px] text-gray-400 mt-0.5">Author: {{ $manuscript->user->first_name ?? 'N/A' }} {{ $manuscript->user->last_name ?? '' }}</div>
                                </td>
                                <td class="py-4 px-3 text-gray-500 text-xs">
                                    {{ $manuscript->created_at->format('m/d/Y') }}
                                </td>
                                <td class="py-4 px-3 font-semibold text-gray-700 text-xs">
                                    Round {{ $manuscript->current_round ?? 1 }}
                                </td>
                                <td class="py-4 px-3">
                                    @php
                                        $currentRound = $manuscript->current_round ?? 1;

                                        $latestEicFeedback = $manuscript->feedbacks()
                                            ->where('role_type', 'eic')
                                            ->where('round', $currentRound)
                                            ->latest()
                                            ->first();

                                        $isEicRevisionRequested = $latestEicFeedback && in_array($latestEicFeedback->recommendation, ['minor_revision', 'major_revision', 'revision']);

                                        $hasAuthorSubmittedRevision = false;
                                        if ($isEicRevisionRequested && $latestEicFeedback) {
                                            $hasAuthorSubmittedRevision = $manuscript->files
                                                ->where('round_assigned', $currentRound)
                                                ->where('created_at', '>', $latestEicFeedback->created_at)
                                                ->isNotEmpty();
                                        }

                                        $hasEditorSentRec = $manuscript->feedbacks()
                                            ->where('role_type', 'editor')
                                            ->where('round', $currentRound)
                                            ->whereIn('recommendation', ['accept', 'minor_revision', 'major_revision', 'decline'])
                                            ->exists();

                                        $acceptedReviewers = $manuscript->reviewers()
                                            ->wherePivot('round', $currentRound)
                                            ->wherePivotIn('status', ['in_progress', 'completed', 'review_submitted'])
                                            ->get();

                                        $acceptedReviewersCount = $acceptedReviewers->count();

                                        $submittedReviewsCount = $manuscript->reviews()
                                            ->where('round', $currentRound)
                                            ->where('is_submitted', true)
                                            ->whereIn('reviewer_id', $acceptedReviewers->pluck('id'))
                                            ->count();

                                        if (in_array($manuscript->stage, ['twg_endorsement', 'production', 'publication'])) {
                                            $statusText = 'Accepted';
                                            $statusColor = 'bg-emerald-50 text-emerald-600';
                                        } elseif ($hasEditorSentRec) {
                                            $statusText = 'Recommendation Sent';
                                            $statusColor = 'bg-purple-50 text-purple-600';
                                        } elseif ($isEicRevisionRequested && $hasAuthorSubmittedRevision) {
                                            $statusText = 'Needs Recommendation';
                                            $statusColor = 'bg-amber-50 text-amber-600';
                                        } elseif ($isEicRevisionRequested && !$hasAuthorSubmittedRevision) {
                                            $statusText = 'Revision Requested';
                                            $statusColor = 'bg-orange-50 text-orange-600';
                                        } elseif ($acceptedReviewersCount > 0 && $submittedReviewsCount >= $acceptedReviewersCount) {
                                            $statusText = 'Needs Recommendation';
                                            $statusColor = 'bg-amber-50 text-amber-600';
                                        } elseif ($acceptedReviewersCount > 0) {
                                            $statusText = 'Under Review';
                                            $statusColor = 'bg-indigo-50 text-indigo-600';
                                        } else {
                                            $statusText = 'Assign Reviewers';
                                            $statusColor = 'bg-purple-50 text-purple-600';
                                        }
                                    @endphp
                                    <span class="px-2.5 py-1 rounded-lg text-xs font-semibold {{ $statusColor }}">
                                        {{ $statusText }}
                                    </span>
                                </td>
                                <td class="py-4 px-3 text-right">
                                    <a href="{{ route('editor.manuscripts.stage', [$manuscript, 'reviewer-assignment']) }}" class="inline-flex items-center gap-1 bg-indigo-50 text-indigo-600 hover:bg-indigo-100 px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                                        View
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-gray-400 text-xs italic">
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