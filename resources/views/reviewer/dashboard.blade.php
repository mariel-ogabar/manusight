<x-app-layout>
    <div class="py-6 px-4 sm:px-6 max-w-[1200px] mx-auto w-full font-sans text-sm space-y-5">
        
        <!-- Welcome Banner Section -->
        <div class="relative bg-[#11244E] rounded-xl p-6 lg:p-8 text-white shadow-sm overflow-hidden">
            <div class="absolute right-0 top-0 h-full w-1/2 opacity-40 pointer-events-none">
                <div class="absolute right-10 -top-10 w-48 h-48 bg-[#234079] rounded-full mix-blend-screen filter blur-2xl"></div>
                <div class="absolute -right-10 top-10 w-60 h-60 bg-[#1E386B] rounded-full mix-blend-screen"></div>
            </div>

            <div class="relative z-10">
                <p class="text-blue-200/80 text-[10px] font-semibold uppercase tracking-wider mb-1">Reviewer Portal</p>
                <h1 class="text-2xl font-bold">Welcome back, {{ Auth::user()->first_name ?? 'Reviewer' }} {{ Auth::user()->last_name ?? '' }} 👋</h1>
                <p class="mt-1 text-blue-100/80 text-xs max-w-xl font-light">
                    Evaluate assigned manuscripts, track review timelines, and submit professional reviewer assessments.
                </p>
            </div>
        </div>

        <!-- Top Metric Cards Grid (5 Cards) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4 mt-5">
            
            <!-- Card 1: Total Assigned -->
            <!--  <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-blue-50 text-blue-500 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $totalAssignedCount ?? 0 }}</h2>
                    <p class="text-gray-500 text-xs font-medium">Total Assigned</p>
                </div>
            </div>  -->

            <!-- Card 2: Invited / Pending -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-yellow-50 text-yellow-500 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $pendingInvitationsCount ?? 0 }}</h2>
                    <p class="text-gray-500 text-xs font-medium">Invited</p>
                </div>
            </div>

            <!-- Card 3: In Progress -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-purple-50 text-purple-500 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $inProgressCount ?? 0 }}</h2>
                    <p class="text-gray-500 text-xs font-medium">In Progress</p>
                </div>
            </div>

            <!-- Card 4: Completed -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-green-50 text-green-500 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $completedReviewsCount ?? 0 }}</h2>
                    <p class="text-gray-500 text-xs font-medium">Completed</p>
                </div>
            </div>

            <!-- Card 5: Declined -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-red-50 text-red-500 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $declinedReviewsCount ?? 0 }}</h2>
                    <p class="text-gray-500 text-xs font-medium">Declined</p>
                </div>
            </div>

            <!-- Card 6: Cancelled -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-gray-100 text-gray-500 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $cancelledReviewsCount ?? 0 }}</h2>
                    <p class="text-gray-500 text-xs font-medium">Cancelled</p>
                </div>
            </div>
        </div>

        <!-- Manuscripts Workflow Table Section -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-6 mt-5">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Assigned Manuscripts</h2>
                <p class="text-gray-500 text-xs">Manage peer review requests and evaluate assigned manuscripts.</p>
            </div>

            <!-- Filter Controls Bar -->
            <form method="GET" action="{{ route('reviewer.dashboard') }}" class="flex flex-col sm:flex-row items-center gap-3 mb-4">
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
                    <select name="status" onchange="this.form.submit()" class="bg-white border border-gray-200 text-gray-700 text-xs rounded-xl px-3 py-2 pr-7 focus:ring-2 focus:ring-blue-500 focus:outline-none shadow-sm appearance-none min-w-[140px] cursor-pointer">
                        <option value="">All Status</option>
                        <option value="invited" @selected(request('status') == 'invited')>Invited</option>
                        <option value="in_progress" @selected(request('status') == 'in_progress')>In Progress</option>
                        <option value="completed" @selected(request('status') == 'completed')>Completed</option>
                        <option value="declined" @selected(request('status') == 'declined')>Declined</option>
                        <option value="cancelled" @selected(request('status') == 'cancelled')>Cancelled</option>
                    </select>
                </div>
            </form>

            <!-- Data Table -->
            <div class="max-h-[450px] overflow-y-auto overflow-x-auto relative border border-gray-100 rounded-xl">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-wider bg-white sticky top-0 z-10 shadow-sm">
                            <th class="pb-3 pt-3 px-3">Reference No.</th>
                            <th class="pb-3 pt-3 px-3">Title</th>
                            <th class="pb-3 pt-3 px-3">Journal</th>
                            <th class="pb-3 pt-3 px-3">Status</th>
                            <th class="pb-3 pt-3 px-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50 text-sm">
                        @forelse($list ?? [] as $item)
                            <tr class="hover:bg-gray-50/50 transition">
                                <td class="py-4 px-3 font-mono text-xs text-gray-500 font-medium">
                                    {{ $item->manuscript->reference_no ?? $item->reference_no }}
                                </td>
                                <td class="py-4 px-3">
                                    <div class="font-bold text-gray-900 line-clamp-1">{{ $item->manuscript->title ?? $item->title }}</div>
                                </td>
                                <td class="py-4 px-3 text-gray-600 text-xs">
                                    {{ $item->manuscript->journal->title ?? ($item->journal_title ?? 'N/A') }}
                                </td>
                                <td class="py-4 px-3">
                                    @php
                                        $reviewStatus = $item->status ?? 'invited';
                                        $statusBadgeColors = match($reviewStatus) {
                                            'completed', 'review_submitted' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            'in_progress' => 'bg-purple-50 text-purple-700 border-purple-200',
                                            'declined' => 'bg-red-50 text-red-700 border-red-200',
                                            'cancelled' => 'bg-gray-100 text-gray-600 border-gray-200',
                                            default => 'bg-yellow-50 text-yellow-700 border-yellow-200'
                                        };
                                        $statusLabel = match($reviewStatus) {
                                            'completed', 'review_submitted' => 'Review Submitted',
                                            'in_progress' => 'In Progress',
                                            'declined' => 'Declined',
                                            'cancelled' => 'Cancelled',
                                            default => 'Invited'
                                        };
                                    @endphp
                                    <span class="px-2.5 py-1 rounded-md text-xs font-medium border {{ $statusBadgeColors }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                                <td class="py-4 px-3 text-right">
                                    <a href="{{ route('reviewer.manuscripts.show', $item->manuscript_id ?? $item->id) }}" class="inline-flex items-center gap-1 bg-indigo-50 text-indigo-600 hover:bg-indigo-100 px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                                        View
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-gray-400 text-xs italic">
                                    No reviewer invitations or assigned manuscripts found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-app-layout>