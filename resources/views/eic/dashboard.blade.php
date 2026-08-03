<x-app-layout>
    <div class="p-6 sm:p-8 max-w-7xl mx-auto space-y-6">
        
        <!-- ========================================== -->
        <!-- VIEW 1: EIC DASHBOARD (Default View)       -->
        <!-- ========================================== -->
        <div id="dashboardView" class="view-section space-y-6">
            
            <!-- Welcome Banner Section -->
            <div class="bg-[#11244E] text-white p-6 sm:p-8 rounded-3xl relative overflow-hidden shadow-sm flex flex-col justify-between">
                <div class="relative z-10 space-y-1">
                    <span class="text-xs font-semibold uppercase tracking-wider text-blue-200">Editor-in-Chief Portal</span>
                    <h1 class="text-2xl sm:text-3xl font-bold">Welcome back, {{ Auth::user()->first_name ?? 'Prof. Robert Williams' }} 👋</h1>
                    <p class="text-blue-100 text-sm opacity-90 pt-1">0 manuscripts awaiting initial assessment today.</p>
                </div>
            </div>

            <!-- Top Metric Cards Grid (Blank / Zero State) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
                    <div>
                        <span class="text-3xl font-extrabold text-gray-900">0</span>
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mt-1">Total Submissions</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
                    <div>
                        <span class="text-3xl font-extrabold text-gray-900">0</span>
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mt-1">Awaiting Assessment</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
                    <div>
                        <span class="text-3xl font-extrabold text-gray-900">0</span>
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mt-1">Accepted This Month</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
                    <div>
                        <span class="text-3xl font-extrabold text-gray-900">0d</span>
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mt-1">Avg. Assessment Time</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-gray-100 text-gray-600 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    </div>
                </div>
            </div>

            <!-- Manuscripts Workflow Table Section -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-6">
                <div>
                    <h2 class="font-bold text-gray-900 text-base">Manuscripts — Workflow Stages</h2>
                    <p class="text-xs text-gray-400 mt-0.5">Review and manage all manuscripts under your editorial oversight.</p>
                </div>

                <!-- Filter Controls Bar matching Figma layout -->
                <div class="flex flex-col sm:flex-row items-center gap-3">
                    <div class="relative w-full sm:w-72">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-gray-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <input type="text" id="manuscriptSearch" placeholder="Search by title or ID..." class="w-full bg-white border border-gray-200 rounded-xl pl-10 pr-4 py-2 text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                    </div>
                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <span class="text-gray-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                        </span>
                        <select id="stageFilter" class="w-full sm:w-44 bg-white border border-gray-200 rounded-xl px-4 py-2 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                            <option value="all">All</option>
                            <option value="submission">Submission</option>
                            <option value="peer review">Peer Review</option>
                        </select>
                    </div>
                </div>

                <!-- Data Table (Pure Database Connection / Blank if Empty) -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-wider">
                                <th class="pb-3 px-2">ID NO.</th>
                                <th class="pb-3 px-2">Title</th>
                                <th class="pb-3 px-2">Stage</th>
                                <th class="pb-3 px-2">Last Updated</th>
                                <th class="pb-3 px-2 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody id="manuscriptTableBody" class="divide-y divide-gray-50 text-sm">
                            @forelse($manuscripts ?? [] as $manuscript)
                                <tr class="hover:bg-gray-50/50 transition">
                                    <td class="py-4 px-2 font-mono text-xs text-gray-500 manuscript-id">
                                        {{ $manuscript->reference_no ?? 'ms-' . $manuscript->id }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        @php
                                            $latestEicFeedback = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
                                            $isApproved = $latestEicFeedback && $latestEicFeedback->recommendation === 'approve';
                                            
                                            $dbStage = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'initial_assessment') : ($manuscript->stage ?? 'initial_assessment');

                                            if ($dbStage === 'initial_assessment') {
                                                $targetStage = $isApproved ? 'agreement_confirmation' : 'initial_assessment';
                                            } elseif ($dbStage === 'peer_review') {
                                                $targetStage = 'editor_assignment';
                                            } else {
                                                $targetStage = $dbStage;
                                            }
                                        @endphp

                                        <a href="{{ route('eic.manuscripts.stage', [$manuscript, $targetStage]) }}" class="text-indigo-600 hover:text-indigo-900 font-semibold">
                                            Assess / View
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-gray-400 text-sm italic">
                                        No manuscripts found in the database.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>


        <!-- ========================================== -->
        <!-- VIEW 2: EDITORIAL REPORTS (Blank / Zero Data) -->
        <!-- ========================================== -->
        <div id="reportsView" class="view-section space-y-6 hidden">
            
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Editorial Reports</h1>
                <p class="text-gray-500 text-sm mt-1">Publication statistics and workflow performance metrics for the current editorial cycle.</p>
            </div>

            <!-- Reports Metric Cards Grid (Blank / Zero State) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
                    <div>
                        <span class="text-3xl font-extrabold text-gray-900">0</span>
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mt-1">Total Submitted</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
                    <div>
                        <span class="text-3xl font-extrabold text-gray-900">0</span>
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mt-1">Accepted & In Prod.</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
                    <div>
                        <span class="text-3xl font-extrabold text-gray-900">0</span>
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mt-1">Under Review</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
                    <div>
                        <span class="text-3xl font-extrabold text-gray-900">0</span>
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mt-1">Rejected</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-red-50 text-red-500 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>
                </div>
            </div>

            <!-- Two Columns Section Matching Figma Layout -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                
                <!-- Manuscripts by Stage (Zero Data State) -->
                <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm space-y-6">
                    <div>
                        <h2 class="font-bold text-gray-900 text-base">Manuscripts by Stage</h2>
                        <p class="text-xs text-gray-400 mt-0.5">Manage all manuscripts under your editorial oversight.</p>
                    </div>

                    <div class="space-y-4">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-600 font-medium">Initial Assessment</span>
                            <div class="flex items-center gap-3 w-1/2">
                                <div class="flex-1 bg-gray-100 h-2.5 rounded-full overflow-hidden">
                                    <div class="bg-amber-400 h-full rounded-full" style="width: 0%"></div>
                                </div>
                                <span class="font-bold text-gray-800 w-4 text-right">0</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-600 font-medium">Agreement & Confirmation</span>
                            <div class="flex items-center gap-3 w-1/2">
                                <div class="flex-1 bg-gray-100 h-2.5 rounded-full overflow-hidden">
                                    <div class="bg-blue-500 h-full rounded-full" style="width: 0%"></div>
                                </div>
                                <span class="font-bold text-gray-800 w-4 text-right">0</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-600 font-medium">Editor Assignment</span>
                            <div class="flex items-center gap-3 w-1/2">
                                <div class="flex-1 bg-gray-100 h-2.5 rounded-full overflow-hidden">
                                    <div class="bg-indigo-500 h-full rounded-full" style="width: 0%"></div>
                                </div>
                                <span class="font-bold text-gray-800 w-4 text-right">0</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-600 font-medium">Final Editorial Decision</span>
                            <div class="flex items-center gap-3 w-1/2">
                                <div class="flex-1 bg-gray-100 h-2.5 rounded-full overflow-hidden">
                                    <div class="bg-purple-500 h-full rounded-full" style="width: 0%"></div>
                                </div>
                                <span class="font-bold text-gray-800 w-4 text-right">0</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-600 font-medium">Publication Workflow</span>
                            <div class="flex items-center gap-3 w-1/2">
                                <div class="flex-1 bg-gray-100 h-2.5 rounded-full overflow-hidden">
                                    <div class="bg-emerald-500 h-full rounded-full" style="width: 0%"></div>
                                </div>
                                <span class="font-bold text-gray-800 w-4 text-right">0</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-600 font-medium">Publication Auth.</span>
                            <div class="flex items-center gap-3 w-1/2">
                                <div class="flex-1 bg-gray-100 h-2.5 rounded-full overflow-hidden">
                                    <div class="bg-emerald-500 h-full rounded-full" style="width: 0%"></div>
                                </div>
                                <span class="font-bold text-gray-800 w-4 text-right">0</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Performance Metrics (Zero Data State) -->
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
                            <span class="font-bold text-gray-500 text-sm">0%</span>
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

    </div>

    <!-- Frontend Interactive Filtering Logic -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const searchInput = document.getElementById('manuscriptSearch');
            const stageFilter = document.getElementById('stageFilter');
            const tableRows = document.querySelectorAll('#manuscriptTableBody tr');

            function filterTable() {
                const searchTerm = searchInput ? searchInput.value.toLowerCase().trim() : '';
                const selectedStage = stageFilter ? stageFilter.value.toLowerCase() : 'all';

                tableRows.forEach(row => {
                    const titleEl = row.querySelector('.manuscript-title');
                    if (!titleEl) return;

                    const titleText = titleEl.textContent.toLowerCase();
                    const idText = row.querySelector('.manuscript-id') ? row.querySelector('.manuscript-id').textContent.toLowerCase() : '';
                    const stageText = row.querySelector('.manuscript-stage') ? row.querySelector('.manuscript-stage').textContent.toLowerCase() : '';

                    const matchesSearch = titleText.includes(searchTerm) || idText.includes(searchTerm);
                    const matchesStage = selectedStage === 'all' || stageText.includes(selectedStage);

                    if (matchesSearch && matchesStage) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            }

            if (searchInput) searchInput.addEventListener('input', filterTable);
            if (stageFilter) stageFilter.addEventListener('change', filterTable);
        });
    </script>
</x-app-layout>