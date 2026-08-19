<x-app-layout>

    @php
        $user = auth()->user();
        
        // Siguraduhing ang mga variables na ito ay ipinapasa mula sa TwgController o kinakalkula nang dynamic dito kung wala pa.
        $totalCount = $totalCount ?? (\App\Models\Manuscript::count());
        $inProgressCount = $inProgressCount ?? (\App\Models\Manuscript::where('production_stage', '!=', 'final_proof_generation')->count());
        $completedCount = $completedCount ?? (\App\Models\Manuscript::where('production_stage', 'final_proof_generation')->count());
        $activeStagesCount = $activeStagesCount ?? count(\App\Http\Controllers\Twg\TwgController::STAGES ?? []);
        
        $list = $list ?? collect();
    @endphp

    <div class="py-4 px-4 sm:px-6 max-w-[1200px] mx-auto w-full font-sans text-xs space-y-4">
        
        <!-- Welcome Banner -->
        <div class="bg-[#11244E] text-white rounded-xl py-4 px-6 relative overflow-hidden shadow-sm">
            <div class="absolute right-0 top-0 h-full w-1/2 opacity-40 pointer-events-none">
                <div class="absolute right-10 -top-10 w-36 h-36 bg-[#234079] rounded-full mix-blend-screen filter blur-xl"></div>
                <div class="absolute -right-10 top-10 w-48 h-48 bg-[#1E386B] rounded-full mix-blend-screen"></div>
            </div>

            <div class="relative z-10">
                <span class="text-[10px] uppercase tracking-wider text-blue-200 font-semibold">TWG Coordinator Portal</span>
                <h1 class="text-xl font-bold mt-0.5">
                    Welcome back, {{ $user->first_name ?? 'Coordinator' }} {{ $user->last_name ?? '' }} 👋
                </h1>
                <p class="text-[11px] text-blue-100/80 mt-0.5 max-w-xl font-light">
                    Coordinate copyediting, typesetting, and final proof generation for manuscripts in production.
                </p>
            </div>
        </div>

        <!-- Statistics Cards (Dynamic Data) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            
            <!-- Card 1: Total Manuscripts -->
            <div class="bg-white rounded-xl p-3.5 border border-gray-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 leading-none">{{ $totalCount }}</h2>
                    <p class="text-[11px] text-gray-500 font-medium mt-1">Total Manuscripts</p>
                </div>
            </div>

            <!-- Card 2: In Progress -->
            <div class="bg-white rounded-xl p-3.5 border border-gray-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 leading-none">{{ $inProgressCount }}</h2>
                    <p class="text-[11px] text-gray-500 font-medium mt-1">In Progress</p>
                </div>
            </div>

            <!-- Card 3: Completed -->
            <div class="bg-white rounded-xl p-3.5 border border-gray-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 leading-none">{{ $completedCount }}</h2>
                    <p class="text-[11px] text-gray-500 font-medium mt-1">Completed</p>
                </div>
            </div>

            <!-- Card 4: Active Stages -->
            <div class="bg-white rounded-xl p-3.5 border border-gray-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 leading-none">{{ $activeStagesCount }}</h2>
                    <p class="text-[11px] text-gray-500 font-medium mt-1">Active Stages</p>
                </div>
            </div>
        </div>

        <!-- Section Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pt-1">
            <div>
                <h2 class="text-sm font-bold text-gray-900">Production Pipeline</h2>
                <p class="text-gray-500 text-[11px]">Manuscripts in various TWG production stages</p>
            </div>
        </div>

        <!-- Search & Filter Controls -->
        <form method="GET" action="{{ route('twg.dashboard') }}" class="flex flex-col sm:flex-row sm:items-center gap-2">
            <!-- Search -->
            <div class="relative w-full sm:w-72">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </span>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by title or ID..." class="w-full bg-white border border-gray-200 text-gray-900 text-xs rounded-lg pl-8 pr-3 py-1.5 focus:ring-1 focus:ring-[#11244E] outline-none transition shadow-sm">
            </div>

            <!-- Filter -->
            <div class="flex items-center gap-2">
                <span class="text-gray-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                </span>
                <select name="production_stage" onchange="this.form.submit()" class="bg-white border border-gray-200 text-gray-700 text-xs rounded-lg px-2.5 py-1.5 pr-7 focus:ring-1 focus:ring-[#11244E] outline-none shadow-sm cursor-pointer w-full sm:w-48">
                    <option value="">All Stages</option>
                    @if(class_exists(\App\Http\Controllers\Twg\TwgController::class) && defined('\App\Http\Controllers\Twg\TwgController::STAGES'))
                        @foreach(\App\Http\Controllers\Twg\TwgController::STAGES as $stageKey => $stageName)
                            <option value="{{ $stageKey }}" @selected(request('production_stage') == $stageKey)>{{ $stageName }}</option>
                        @endforeach
                    @endif
                </select>
            </div>
        </form>

        <!-- Manuscripts Table Card (Fully Dynamic Loop) -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 text-[10px] font-bold text-gray-400 uppercase tracking-wider bg-white">
                            <th class="py-3 px-4">ID NO.</th>
                            <th class="py-3 px-4">TITLE</th>
                            <th class="py-3 px-4">AUTHOR</th>
                            <th class="py-3 px-4">STAGE</th>
                            <th class="py-3 px-4">STATUS</th>
                            <th class="py-3 px-4">LAST UPDATED</th>
                            <th class="py-3 px-4 text-left">ACTION</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs">
                        @forelse($list as $manuscript)
                            @php
                                $subStage = $manuscript->production_stage ?? 'twg_role_assignment';
                                $stagesList = class_exists(\App\Http\Controllers\Twg\TwgController::class) ? (\App\Http\Controllers\Twg\TwgController::STAGES ?? []) : [];
                                $stageLabel = $stagesList[$subStage] ?? ucwords(str_replace('_', ' ', $subStage));
                                $isCompleted = $subStage === 'final_proof_generation';
                            @endphp
                            <tr class="hover:bg-gray-50/50 transition">
                                <td class="py-3 px-4 font-mono text-gray-500 font-medium">{{ $manuscript->reference_no ?? 'MS-000' }}</td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-gray-900 line-clamp-1">{{ $manuscript->title }}</div>
                                </td>
                                <td class="py-3 px-4 text-gray-600">
                                    {{ $manuscript->user->first_name ?? 'Unknown' }} {{ $manuscript->user->last_name ?? 'Author' }}
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-100">
                                        {{ $stageLabel }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-medium {{ $isCompleted ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                        {{ $isCompleted ? 'Completed' : 'In Progress' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-gray-500">
                                    {{ $manuscript->updated_at ? $manuscript->updated_at->format('m/d/y') : $manuscript->created_at->format('m/d/y') }}
                                </td>
                                <td class="py-3 px-4 text-right space-x-1.5 whitespace-nowrap">
                                    <a href="{{ route('twg.manuscripts.stage', $manuscript) }}" class="inline-flex items-center gap-1 px-2.5 py-1 border border-blue-200 text-blue-600 hover:bg-blue-50 rounded-lg text-[11px] font-semibold transition">
                                        View Workflow
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-gray-400">
                                    No manuscripts currently assigned to your production pipeline.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-app-layout>