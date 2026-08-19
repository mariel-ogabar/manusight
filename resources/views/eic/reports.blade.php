<x-app-layout>
    @php
        // Metric Counts
        $totalSubmissions = \App\Models\Manuscript::count();
        $acceptedCount = \App\Models\Manuscript::where('stage', 'publication')->count();
        $underReviewCount = \App\Models\Manuscript::where('stage', 'peer_review')->count();
        $rejectedCount = \App\Models\Manuscript::where('stage', 'rejected')->count();

        $totalCount = $totalSubmissions > 0 ? $totalSubmissions : 1;
        
        // Stage Counts
        $initCount = \App\Models\Manuscript::where('stage', 'initial_assessment')->count();
        $agreeCount = \App\Models\Manuscript::where('stage', 'agreement_confirmation')->count();
        $editorCount = \App\Models\Manuscript::where('stage', 'editor_assignment')->count();
        $finalCount = \App\Models\Manuscript::where('stage', 'final_editorial_decision')->count();
        $prodCount = \App\Models\Manuscript::where('stage', 'production')->count();
        $authCount = \App\Models\Manuscript::where('stage', 'publication_auth')->count();

        // Stage Percentages for Progress Bars
        $initPercent = round(($initCount / $totalCount) * 100, 1) . '%';
        $agreePercent = round(($agreeCount / $totalCount) * 100, 1) . '%';
        $editorPercent = round(($editorCount / $totalCount) * 100, 1) . '%';
        $finalPercent = round(($finalCount / $totalCount) * 100, 1) . '%';
        $prodPercent = round(($prodCount / $totalCount) * 100, 1) . '%';
        $authPercent = round(($authCount / $totalCount) * 100, 1) . '%';

        // Dynamic Performance Metrics Calculations
        $acceptanceRate = $totalSubmissions > 0 ? round(($acceptedCount / $totalSubmissions) * 100, 1) : 0;

        // Dynamic Average Initial Assessment Time (in days)
        $initialAssessments = \App\Models\Manuscript::whereNotNull('created_at')->get();
        $avgInitDays = 0;
        if ($initialAssessments->count() > 0) {
            $totalDays = $initialAssessments->sum(function($m) {
                $start = $m->created_at;
                $end = $m->updated_at;
                return $start ? $start->diffInDays($end) : 0;
            });
            $avgInitDays = round($totalDays / $initialAssessments->count());
        }

        // Dynamic Overdue Manuscripts (>30 days without update while not published or rejected)
        $overdueCount = \App\Models\Manuscript::whereNotIn('stage', ['publication', 'rejected'])
            ->where('updated_at', '<', now()->subDays(30))
            ->count();
    @endphp

    <div class="py-6 px-4 sm:px-6 lg:px-8 max-w-4xl mx-auto w-full font-sans text-xs flex flex-col items-center">
        
        <!-- Main Wrapper Centered -->
        <div class="w-full max-w-4xl space-y-5">
            
            <!-- Header Section -->
            <div>
                <a href="{{ route('dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
                    ← Back to Dashboard
                </a>
                <div class="text-left">
                    <h1 class="text-3xl font-bold text-[#11244E]">Editorial Reports</h1>
                    <p class="text-gray-500 text-sm mt-1">Publication statistics and workflow performance metrics for the current editorial cycle.</p>
                </div>
            </div>

            <!-- Reports Metric Cards Grid (Slim & Compact height) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                
                <div class="bg-white px-4 py-2.5 rounded-xl border border-gray-200 shadow-2xs flex items-center gap-3 text-left">
                    <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center border border-blue-100 flex-shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                    <div>
                        <span class="text-base font-extrabold text-gray-900 leading-none">{{ $totalSubmissions }}</span>
                        <p class="text-[9px] font-semibold text-gray-400 uppercase tracking-wider mt-0.5">Total Submitted</p>
                    </div>
                </div>

                <div class="bg-white px-4 py-2.5 rounded-xl border border-gray-200 shadow-2xs flex items-center gap-3 text-left">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center border border-emerald-100 flex-shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div>
                        <span class="text-base font-extrabold text-gray-900 leading-none">{{ $acceptedCount }}</span>
                        <p class="text-[9px] font-semibold text-gray-400 uppercase tracking-wider mt-0.5">Accepted & In Prod.</p>
                    </div>
                </div>

                <div class="bg-white px-4 py-2.5 rounded-xl border border-gray-200 shadow-2xs flex items-center gap-3 text-left">
                    <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center border border-amber-100 flex-shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div>
                        <span class="text-base font-extrabold text-gray-900 leading-none">{{ $underReviewCount }}</span>
                        <p class="text-[9px] font-semibold text-gray-400 uppercase tracking-wider mt-0.5">Under Review</p>
                    </div>
                </div>

                <div class="bg-white px-4 py-2.5 rounded-xl border border-gray-200 shadow-2xs flex items-center gap-3 text-left">
                    <div class="w-9 h-9 rounded-xl bg-red-50 text-red-500 flex items-center justify-center border border-red-100 flex-shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>
                    <div>
                        <span class="text-base font-extrabold text-gray-900 leading-none">{{ $rejectedCount }}</span>
                        <p class="text-[9px] font-semibold text-gray-400 uppercase tracking-wider mt-0.5">Rejected</p>
                    </div>
                </div>
            </div>

            <!-- Two Columns Section -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                
                <!-- Manuscripts by Stage -->
                <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-2xs space-y-4 text-left">
                    <div>
                        <h2 class="font-bold text-gray-900 text-xs uppercase tracking-wider">Manuscripts by Stage</h2>
                    </div>

                    <div class="space-y-3.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-gray-600 font-medium">Initial Assessment</span>
                            <div class="flex items-center gap-3 w-1/2">
                                <div class="flex-1 bg-gray-100 h-2 rounded-full overflow-hidden">
                                    <div class="bg-amber-400 h-full rounded-full" style="width: {{ $initPercent }}"></div>
                                </div>
                                <span class="font-bold text-gray-800 w-4 text-right">{{ $initCount }}</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-xs">
                            <span class="text-gray-600 font-medium">Agreement & Confirmation</span>
                            <div class="flex items-center gap-3 w-1/2">
                                <div class="flex-1 bg-gray-100 h-2 rounded-full overflow-hidden">
                                    <div class="bg-blue-500 h-full rounded-full" style="width: {{ $agreePercent }}"></div>
                                </div>
                                <span class="font-bold text-gray-800 w-4 text-right">{{ $agreeCount }}</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-xs">
                            <span class="text-gray-600 font-medium">Editor Assignment</span>
                            <div class="flex items-center gap-3 w-1/2">
                                <div class="flex-1 bg-gray-100 h-2 rounded-full overflow-hidden">
                                    <div class="bg-indigo-500 h-full rounded-full" style="width: {{ $editorPercent }}"></div>
                                </div>
                                <span class="font-bold text-gray-800 w-4 text-right">{{ $editorCount }}</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-xs">
                            <span class="text-gray-600 font-medium">Final Editorial Decision</span>
                            <div class="flex items-center gap-3 w-1/2">
                                <div class="flex-1 bg-gray-100 h-2 rounded-full overflow-hidden">
                                    <div class="bg-purple-500 h-full rounded-full" style="width: {{ $finalPercent }}"></div>
                                </div>
                                <span class="font-bold text-gray-800 w-4 text-right">{{ $finalCount }}</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-xs">
                            <span class="text-gray-600 font-medium">Publication Workflow</span>
                            <div class="flex items-center gap-3 w-1/2">
                                <div class="flex-1 bg-gray-100 h-2 rounded-full overflow-hidden">
                                    <div class="bg-emerald-500 h-full rounded-full" style="width: {{ $prodPercent }}"></div>
                                </div>
                                <span class="font-bold text-gray-800 w-4 text-right">{{ $prodCount }}</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-xs">
                            <span class="text-gray-600 font-medium">Publication Auth.</span>
                            <div class="flex items-center gap-3 w-1/2">
                                <div class="flex-1 bg-gray-100 h-2 rounded-full overflow-hidden">
                                    <div class="bg-emerald-500 h-full rounded-full" style="width: {{ $authPercent }}"></div>
                                </div>
                                <span class="font-bold text-gray-800 w-4 text-right">{{ $authCount }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Performance Metrics -->
                <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-2xs space-y-4 text-left">
                    <div>
                        <h2 class="font-bold text-gray-900 text-xs uppercase tracking-wider">Performance Metrics</h2>
                    </div>

                    <div class="divide-y divide-gray-100 space-y-3 text-xs">
                        <div class="flex items-center justify-between pt-1">
                            <div>
                                <p class="font-semibold text-gray-800">Avg. Initial Assessment Time</p>
                                <p class="text-[10px] text-gray-400 mt-0.5">Target: ≤5 days</p>
                            </div>
                            <span class="font-bold {{ $avgInitDays <= 5 ? 'text-emerald-600' : 'text-amber-600' }}">{{ $avgInitDays }} days</span>
                        </div>

                        <div class="flex items-center justify-between pt-3">
                            <div>
                                <p class="font-semibold text-gray-800">Avg. Peer Review Duration</p>
                                <p class="text-[10px] text-gray-400 mt-0.5">Target: ≤28 days</p>
                            </div>
                            <span class="font-bold text-emerald-600">-- days</span>
                        </div>

                        <div class="flex items-center justify-between pt-3">
                            <div>
                                <p class="font-semibold text-gray-800">Avg. Time to Decision</p>
                                <p class="text-[10px] text-gray-400 mt-0.5">Target: ≤60 days</p>
                            </div>
                            <span class="font-bold text-emerald-600">-- days</span>
                        </div>

                        <div class="flex items-center justify-between pt-3">
                            <div>
                                <p class="font-semibold text-gray-800">Overall Acceptance Rate</p>
                                <p class="text-[10px] text-gray-400 mt-0.5">Submissions accepted</p>
                            </div>
                            <span class="font-bold text-emerald-600">
                                {{ $acceptanceRate }}%
                            </span>
                        </div>

                        <div class="flex items-center justify-between pt-3">
                            <div>
                                <p class="font-semibold text-gray-800">Manuscripts Overdue</p>
                                <p class="text-[10px] text-gray-400 mt-0.5">&gt;30 days without decision</p>
                            </div>
                            <span class="font-bold {{ $overdueCount > 0 ? 'text-red-500' : 'text-gray-800' }}">{{ $overdueCount }}</span>
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </div>
</x-app-layout>