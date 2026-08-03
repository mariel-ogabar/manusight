<x-app-layout>
    <div class="p-6 sm:p-8 max-w-7xl mx-auto space-y-6">
        
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Editorial Reports</h1>
            <p class="text-gray-500 text-sm mt-1">Publication statistics and workflow performance metrics for the current editorial cycle.</p>
        </div>

        <!-- Reports Metric Cards Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-3xl font-extrabold text-gray-900">{{ App\Models\Manuscript::count() }}</span>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mt-1">Total Submissions</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-3xl font-extrabold text-gray-900">{{ App\Models\Manuscript::where('stage', 'publication')->count() }}</span>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mt-1">Accepted & In Prod.</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-3xl font-extrabold text-gray-900">{{ App\Models\Manuscript::where('stage', 'peer_review')->count() }}</span>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mt-1">Under Review</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-3xl font-extrabold text-gray-900">{{ App\Models\Manuscript::where('stage', 'rejected')->count() }}</span>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mt-1">Rejected</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-red-50 text-red-500 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
            </div>
        </div>

        <!-- Two Columns Section -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            
            <!-- Manuscripts by Stage -->
            <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm space-y-6">
                <div>
                    <h2 class="font-bold text-gray-900 text-base">Manuscripts by Stage</h2>
                    <p class="text-xs text-gray-400 mt-0.5">Manage all manuscripts under your editorial oversight.</p>
                </div>

                <div class="space-y-4">
                    @php
                        $totalCount = App\Models\Manuscript::count() > 0 ? App\Models\Manuscript::count() : 1;
                        $initCount = App\Models\Manuscript::where('stage', 'initial_assessment')->count();
                        $agreeCount = App\Models\Manuscript::where('stage', 'agreement_confirmation')->count();
                        $editorCount = App\Models\Manuscript::where('stage', 'editor_assignment')->count();
                        $revCount = App\Models\Manuscript::where('stage', 'revision')->count();
                        $prodCount = App\Models\Manuscript::where('stage', 'production')->count();
                        $pubCount = App\Models\Manuscript::where('stage', 'publication')->count();

                        $initPercent = round(($initCount / $totalCount) * 100, 1) . '%';
                        $agreePercent = round(($agreeCount / $totalCount) * 100, 1) . '%';
                        $editorPercent = round(($editorCount / $totalCount) * 100, 1) . '%';
                        $revPercent = round(($revCount / $totalCount) * 100, 1) . '%';
                        $prodPercent = round(($prodCount / $totalCount) * 100, 1) . '%';
                        $pubPercent = round(($pubCount / $totalCount) * 100, 1) . '%';
                    @endphp

                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-600 font-medium">Initial Assessment</span>
                        <div class="flex items-center gap-3 w-1/2">
                            <div class="flex-1 bg-gray-100 h-2.5 rounded-full overflow-hidden">
                                <div class="bg-amber-400 h-full rounded-full" style="width: {{ $initPercent }}"></div>
                            </div>
                            <span class="font-bold text-gray-800 w-4 text-right">{{ $initCount }}</span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-600 font-medium">Agreement & Confirmation</span>
                        <div class="flex items-center gap-3 w-1/2">
                            <div class="flex-1 bg-gray-100 h-2.5 rounded-full overflow-hidden">
                                <div class="bg-blue-500 h-full rounded-full" style="width: {{ $agreePercent }}"></div>
                            </div>
                            <span class="font-bold text-gray-800 w-4 text-right">{{ $agreeCount }}</span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-600 font-medium">Editor Assignment</span>
                        <div class="flex items-center gap-3 w-1/2">
                            <div class="flex-1 bg-gray-100 h-2.5 rounded-full overflow-hidden">
                                <div class="bg-indigo-500 h-full rounded-full" style="width: {{ $editorPercent }}"></div>
                            </div>
                            <span class="font-bold text-gray-800 w-4 text-right">{{ $editorCount }}</span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-600 font-medium">Revision Workflow</span>
                        <div class="flex items-center gap-3 w-1/2">
                            <div class="flex-1 bg-gray-100 h-2.5 rounded-full overflow-hidden">
                                <div class="bg-purple-500 h-full rounded-full" style="width: {{ $revPercent }}"></div>
                            </div>
                            <span class="font-bold text-gray-800 w-4 text-right">{{ $revCount }}</span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-600 font-medium">Production Workflow</span>
                        <div class="flex items-center gap-3 w-1/2">
                            <div class="flex-1 bg-gray-100 h-2.5 rounded-full overflow-hidden">
                                <div class="bg-emerald-500 h-full rounded-full" style="width: {{ $prodPercent }}"></div>
                            </div>
                            <span class="font-bold text-gray-800 w-4 text-right">{{ $prodCount }}</span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-600 font-medium">Publication Workflow</span>
                        <div class="flex items-center gap-3 w-1/2">
                            <div class="flex-1 bg-gray-100 h-2.5 rounded-full overflow-hidden">
                                <div class="bg-emerald-500 h-full rounded-full" style="width: {{ $pubPercent }}"></div>
                            </div>
                            <span class="font-bold text-gray-800 w-4 text-right">{{ $pubCount }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Performance Metrics -->
            <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm space-y-6">
                <div>
                    <h2 class="font-bold text-gray-900 text-base">Performance Metrics</h2>
                </div>

                <div class="divide-y divide-gray-100 space-y-4">
                    <div class="flex items-center justify-between pt-3">
                        <div>
                            <p class="font-semibold text-gray-800 text-sm">Avg. Initial Assessment Time</p>
                            <p class="text-xs text-gray-400 mt-0.5">Target: ≤5 days</p>
                        </div>
                        <span class="font-bold text-gray-500 text-sm">0 days</span>
                    </div>

                    <div class="flex items-center justify-between pt-4">
                        <div>
                            <p class="font-semibold text-gray-800 text-sm">Avg. Peer Review Duration</p>
                            <p class="text-xs text-gray-400 mt-0.5">Target: ≤28 days</p>
                        </div>
                        <span class="font-bold text-gray-500 text-sm">0 days</span>
                    </div>

                    <div class="flex items-center justify-between pt-4">
                        <div>
                            <p class="font-semibold text-gray-800 text-sm">Avg. Time to Decision</p>
                            <p class="text-xs text-gray-400 mt-0.5">Target: ≤60 days</p>
                        </div>
                        <span class="font-bold text-gray-500 text-sm">0 days</span>
                    </div>

                    <div class="flex items-center justify-between pt-4">
                        <div>
                            <p class="font-semibold text-gray-800 text-sm">Overall Acceptance Rate</p>
                            <p class="text-xs text-gray-400 mt-0.5">Submissions accepted</p>
                        </div>
                        <span class="font-bold text-gray-500 text-sm">
                            {{ App\Models\Manuscript::count() > 0 ? round((App\Models\Manuscript::where('stage', 'publication')->count() / App\Models\Manuscript::count()) * 100, 1) : 0 }}%
                        </span>
                    </div>

                    <div class="flex items-center justify-between pt-4">
                        <div>
                            <p class="font-semibold text-gray-800 text-sm">Manuscripts Overdue</p>
                            <p class="text-xs text-gray-400 mt-0.5">>30 days without decision</p>
                        </div>
                        <span class="font-bold text-gray-500 text-sm">0</span>
                    </div>
                </div>
            </div>

        </div>

    </div>
</x-app-layout>