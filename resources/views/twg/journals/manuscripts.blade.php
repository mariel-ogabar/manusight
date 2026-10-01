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

<!-- Main Container -->
<div class="py-6 px-4 sm:px-6 max-w-[1200px] mx-auto w-full font-sans text-xs space-y-5">

    <!-- Back Link -->
    <div>
        <a href="{{ route('twg.dashboard') }}" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-900 mb-2 transition">
            ← Back to Dashboard
        </a>
    </div>

    <!-- Journal Header Banner Section with Animated Gradient and Books Graphic Illustration -->
    <div class="relative animated-darker-right-gradient rounded-xl py-4 px-6 text-white shadow-sm overflow-hidden flex items-center justify-between border-b-2 border-blue-900/40">
        
        <!-- Left Content: Journal Title and Acronym Info -->
        <div class="relative z-10">
            <p class="text-blue-200 text-[10px] font-semibold uppercase tracking-wider mb-0.5">Journal</p>
            <h1 class="text-xl font-bold">{{ $journal->title }}</h1>
            @if($journal->acronym || $journal->abbreviation)
                <p class="mt-0.5 text-blue-100 text-xs max-w-xl font-light">
                    {{ $journal->acronym ?? $journal->abbreviation }}
                </p>
            @endif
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

    <!-- Top Metric Cards Grid (4 Cards) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mt-5">

        <!-- Card 1: Total Manuscripts -->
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

        <!-- Card 2: In Progress -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 py-3 px-4 flex items-center gap-4">
            <div class="text-yellow-600 flex items-center justify-center flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $inProgressCount }}</h2>
                <p class="text-gray-500 text-xs font-medium">In Progress</p>
            </div>
        </div>

        <!-- Card 3: Completed -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 py-3 px-4 flex items-center gap-4">
            <div class="text-green-600 flex items-center justify-center flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $completedCount }}</h2>
                <p class="text-gray-500 text-xs font-medium">Completed</p>
            </div>
        </div>

        <!-- Card 4: Open Issues -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 py-3 px-4 flex items-center gap-4">
            <div class="text-red-600 flex items-center justify-center flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8c-1.657 0-3 1.343-3 3s1.343 3 3 3 3-1.343 3-3-1.343-3-3-3zm0-6a9 9 0 100 18 9 9 0 000-18z" />
                </svg>
            </div>
            <div>
                <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $openIssuesCount }}</h2>
                <p class="text-gray-500 text-xs font-medium">Open Issues</p>
            </div>
        </div>
    </div>

    <!-- Manuscripts Section Wrapper -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-6 mt-5">
        <div class="mb-4">
            <h2 class="text-lg font-bold text-[#1F2B4D]">Manuscripts</h2>
            <p class="text-xs text-gray-600">Manuscripts in various TWG production stages for {{ $journal->title }}.</p>
        </div>

        <!-- Search & Filter Controls -->
        <form method="GET" action="{{ route('twg.journals.manuscripts', $journal) }}" class="flex flex-col sm:flex-row sm:items-center gap-3 mb-4">
            <div class="relative w-full sm:w-64">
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
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                </div>
                <select name="production_stage" onchange="this.form.submit()" class="w-full bg-white border border-gray-200 text-gray-900 text-xs rounded-xl pl-9 pr-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm outline-none transition appearance-none cursor-pointer">
                    <option value="">All Stages</option>
                    @foreach(\App\Http\Controllers\Twg\TwgController::STAGES as $stageKey => $stageName)
                        <option value="{{ $stageKey }}" @selected(request('production_stage') == $stageKey)>{{ $stageName }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        <!-- Table Layout -->
        <div class="overflow-x-auto relative border border-gray-100 rounded-xl">
            <table class="w-full border-collapse min-w-[900px]">
                <thead>
                    <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-wider bg-white sticky top-0 z-10 shadow-sm">
                        <th class="py-3 px-3 border-r border-gray-100 text-center">Reference No.</th>
                        <th class="py-3 px-3 border-r border-gray-100 text-center">Title</th>
                        <th class="py-3 px-3 border-r border-gray-100 text-center">Author</th>
                        <th class="py-3 px-3 border-r border-gray-100 text-center">Current Stage</th>
                        <th class="py-3 px-3 border-r border-gray-100 text-center">Status</th>
                        <th class="py-3 px-3 border-r border-gray-100 text-center">Last Updated</th>
                        <th class="py-3 px-3 text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 text-xs">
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
                        @endphp
                        <tr class="hover:bg-gray-50/50 transition">
                            <td class="py-4 px-3 font-mono text-xs text-gray-500 font-medium border-r border-gray-100 text-center">
                                {{ $manuscript->reference_no }}
                            </td>
                            <td class="py-4 px-3 border-r border-gray-100 text-center">
                                <div class="font-bold text-gray-900 line-clamp-1 flex justify-center">{{ $manuscript->title }}</div>
                            </td>
                            <td class="py-4 px-3 text-gray-600 text-xs border-r border-gray-100 text-center">
                                {{ $manuscript->user->first_name ?? '' }} {{ $manuscript->user->last_name ?? '' }}
                            </td>
                            <td class="py-4 px-3 border-r border-gray-100 text-center">
                                <span class="inline-block px-2.5 py-1 rounded-full font-semibold {{ $badgeColors }}">
                                    {{ $stageLabel }}
                                </span>
                            </td>
                            <td class="py-4 px-3 border-r border-gray-100 text-center">
                                <span class="inline-block px-2.5 py-1 rounded-full font-semibold {{ $isCompleted ? 'bg-emerald-100 text-emerald-800' : 'bg-yellow-100 text-yellow-800' }}">
                                    {{ $isCompleted ? 'Completed' : 'In Progress' }}
                                </span>
                            </td>
                            <td class="py-4 px-3 text-gray-500 text-xs border-r border-gray-100 text-center">
                                {{ $manuscript->updated_at ? $manuscript->updated_at->format('Y-m-d') : $manuscript->created_at->format('Y-m-d') }}
                            </td>
                            <td class="py-4 px-3 text-center">
                                <div class="flex justify-center">
                                    <a href="{{ route('twg.manuscripts.stage', $manuscript) }}"
                                    class="border border-blue-200 text-blue-600 hover:bg-blue-50 px-2.5 py-1 rounded-lg font-semibold inline-flex items-center gap-1 transition">
                                        View Workflow
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-gray-400 text-xs italic">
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