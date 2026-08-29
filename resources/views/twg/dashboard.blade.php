<x-app-layout>
    <div class="py-6 px-4 sm:px-6 max-w-[1200px] mx-auto w-full font-sans text-sm space-y-5">

        <!-- Welcome Banner Section -->
        <div class="relative bg-[#11244E] rounded-xl p-6 lg:p-8 text-white shadow-sm overflow-hidden">
            <div class="absolute right-0 top-0 h-full w-1/2 opacity-40 pointer-events-none">
                <div class="absolute right-10 -top-10 w-48 h-48 bg-[#234079] rounded-full mix-blend-screen filter blur-2xl"></div>
                <div class="absolute -right-10 top-10 w-60 h-60 bg-[#1E386B] rounded-full mix-blend-screen"></div>
            </div>

            <div class="relative z-10">
                <p class="text-blue-200/80 text-[10px] font-semibold uppercase tracking-wider mb-1">TWG Coordinator Portal</p>
                <h1 class="text-2xl font-bold">Welcome back, {{ Auth::user()->first_name ?? 'Coordinator' }} {{ Auth::user()->last_name ?? '' }} 👋</h1>
                <p class="mt-1 text-blue-100/80 text-xs max-w-xl font-light">
                    Coordinate copyediting, typesetting, and final proof generation for manuscripts in production.
                </p>
            </div>
        </div>

        <!-- Top Metric Cards Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mt-5">

            <!-- Card 1: Total Manuscripts -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-blue-50 text-blue-500 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $totalCount }}</h2>
                    <p class="text-gray-500 text-xs font-medium">Total Manuscripts</p>
                </div>
            </div>

            <!-- Card 2: In Progress -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-yellow-50 text-yellow-500 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $inProgressCount }}</h2>
                    <p class="text-gray-500 text-xs font-medium">In Progress</p>
                </div>
            </div>

            <!-- Card 3: Completed -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-green-50 text-green-500 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $completedCount }}</h2>
                    <p class="text-gray-500 text-xs font-medium">Completed</p>
                </div>
            </div>

            <!-- Card 4: Open Issues -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-red-50 text-red-500 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 1.343-3 3s1.343 3 3 3 3-1.343 3-3-1.343-3-3-3zm0-6a9 9 0 100 18 9 9 0 000-18z"/></svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $openIssuesCount }}</h2>
                    <p class="text-gray-500 text-xs font-medium">Open Issues</p>
                </div>
            </div>
        </div>

        <!-- Manuscripts Workflow Table Section -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-6 mt-5">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Assigned Manuscripts</h2>
                <p class="text-gray-500 text-xs">Manuscripts in various TWG production stages</p>
            </div>

            <!-- Filter Controls Bar -->
            <form method="GET" action="{{ route('twg.dashboard') }}" class="flex flex-col sm:flex-row items-center gap-3 mb-4">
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
                    <select name="production_stage" onchange="this.form.submit()" class="bg-white border border-gray-200 text-gray-700 text-xs rounded-xl px-3 py-2 pr-7 focus:ring-2 focus:ring-blue-500 focus:outline-none shadow-sm appearance-none min-w-[180px] cursor-pointer">
                        <option value="">All Stages</option>
                        @foreach(\App\Http\Controllers\Twg\TwgController::STAGES as $stageKey => $stageName)
                            <option value="{{ $stageKey }}" @selected(request('production_stage') == $stageKey)>{{ $stageName }}</option>
                        @endforeach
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
                            <th class="pb-3 pt-3 px-3">Author</th>
                            <th class="pb-3 pt-3 px-3">Current Stage</th>
                            <th class="pb-3 pt-3 px-3">Status</th>
                            <th class="pb-3 pt-3 px-3">Last Updated</th>
                            <th class="pb-3 pt-3 px-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50 text-sm">
                        @forelse($list as $manuscript)
                            @php
                                $subStage = $manuscript->production_stage ?? 'twg_role_assignment';
                                $stageLabel = \App\Http\Controllers\Twg\TwgController::STAGES[$subStage]
                                    ?? 'TWG Role Assignment';
                                $badgeColors = match($subStage) {
                                    'twg_role_assignment'       => 'bg-blue-100 text-blue-800',
                                    'copyediting_review'        => 'bg-purple-100 text-purple-800',
                                    'typesetting_layout_review' => 'bg-indigo-100 text-indigo-800',
                                    'final_proof_generation'    => 'bg-emerald-100 text-emerald-800',
                                    default => 'bg-gray-100 text-gray-800',
                                };
                                $isCompleted = $subStage === 'final_proof_generation';
                                // Once the PD publishes the issue this manuscript is in,
                                // manuscripts.stage flips to 'publication' — override the
                                // production_stage-derived badge so it reads "Published"
                                // instead of a stale "Ready for Publication / In Progress".
                                $isPublished = $manuscript->stage === 'publication';
                                if ($isPublished) {
                                    $stageLabel = 'Published';
                                    $badgeColors = 'bg-emerald-100 text-emerald-800';
                                }
                            @endphp
                            <tr class="hover:bg-gray-50/50 transition">
                                <td class="py-4 px-3 font-mono text-xs text-gray-500 font-medium">
                                    {{ $manuscript->reference_no }}
                                </td>
                                <td class="py-4 px-3">
                                    <div class="font-bold text-gray-900 line-clamp-1">{{ $manuscript->title }}</div>
                                </td>
                                <td class="py-4 px-3 text-gray-600 text-xs">
                                    {{ $manuscript->user->first_name ?? '' }} {{ $manuscript->user->last_name ?? '' }}
                                </td>
                                <td class="py-4 px-3">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $badgeColors }}">
                                        {{ $stageLabel }}
                                    </span>
                                </td>
                                <td class="py-4 px-3">
                                    <span class="px-2.5 py-1 rounded-md text-xs font-medium {{ $isPublished ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($isCompleted ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-yellow-50 text-yellow-700 border border-yellow-200') }}">
                                        {{ $isPublished ? 'Published' : ($isCompleted ? 'Completed' : 'In Progress') }}
                                    </span>
                                </td>
                                <td class="py-4 px-3 text-gray-500 text-xs">
                                    {{ $manuscript->updated_at ? $manuscript->updated_at->format('Y-m-d') : $manuscript->created_at->format('Y-m-d') }}
                                </td>
                                <td class="py-4 px-3 text-right">
                                    <a href="{{ route('twg.manuscripts.stage', $manuscript) }}"
                                    class="inline-flex items-center gap-1 bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                                        View Workflow
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-10 text-center text-gray-400 text-xs italic">
                                    No manuscripts currently assigned to your account.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>