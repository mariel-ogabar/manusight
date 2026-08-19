<x-app-layout>
    <div class="py-4 px-4 sm:px-6 max-w-[1200px] mx-auto w-full font-sans text-xs space-y-4">
        
        <!-- Welcome Banner (Gaya ng Coordinator Dashboard) -->
        <div class="bg-[#11244E] text-white rounded-xl py-4 px-6 relative overflow-hidden shadow-sm">
            <div class="absolute right-0 top-0 h-full w-1/2 opacity-40 pointer-events-none">
                <div class="absolute right-10 -top-10 w-36 h-36 bg-[#234079] rounded-full mix-blend-screen filter blur-xl"></div>
                <div class="absolute -right-10 top-10 w-48 h-48 bg-[#1E386B] rounded-full mix-blend-screen"></div>
            </div>

            <div class="relative z-10">
                <span class="text-[10px] uppercase tracking-wider text-blue-200 font-semibold">TWG — Layout Artist Portal</span>
                <h1 class="text-xl font-bold mt-0.5">
                    Welcome back, {{ Auth::user()->name }} 👋
                </h1>
                <p class="text-[11px] text-blue-100/80 mt-0.5 max-w-xl font-light">
                    Manage your assigned production tasks and manuscript workflow.
                </p>
            </div>
        </div>

        <!-- Stats / Metrics Grid (Dynamic Data) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <!-- Assigned -->
            <div class="bg-white rounded-xl p-3.5 border border-gray-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 leading-none">{{ $assignedCount ?? 0 }}</h2>
                    <p class="text-[11px] text-gray-500 font-medium mt-1">Assigned</p>
                </div>
            </div>

            <!-- In Progress -->
            <div class="bg-white rounded-xl p-3.5 border border-gray-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 leading-none">{{ $inProgressCount ?? 0 }}</h2>
                    <p class="text-[11px] text-gray-500 font-medium mt-1">In Progress</p>
                </div>
            </div>

            <!-- Submitted -->
            <div class="bg-white rounded-xl p-3.5 border border-gray-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 leading-none">{{ $submittedCount ?? 0 }}</h2>
                    <p class="text-[11px] text-gray-500 font-medium mt-1">Submitted</p>
                </div>
            </div>

            <!-- Pending -->
            <div class="bg-white rounded-xl p-3.5 border border-gray-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 leading-none">{{ $pendingStartCount ?? 0 }}</h2>
                    <p class="text-[11px] text-gray-500 font-medium mt-1">Pending</p>
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs">
                {{ session('success') }}
            </div>
        @endif

        <!-- Main Table Container -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden text-left">
            
            <!-- Card Header -->
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-gray-900">My Typesetting Assignments</h2>
                <span class="text-[11px] text-gray-400 font-medium">
                    {{ isset($assignedManuscripts) ? count($assignedManuscripts) : 0 }} assigned
                </span>
            </div>

            <!-- Table or Dynamic Empty State -->
            @if(isset($assignedManuscripts) && count($assignedManuscripts) > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <tbody class="divide-y divide-gray-100 text-xs">
                            @foreach($assignedManuscripts as $manuscript)
                                @php
                                    $subStage = $manuscript->production_stage ?? 'typesetting_layout_review';
                                @endphp
                                <tr class="hover:bg-gray-50/50 transition">
                                    <td class="py-4 px-6">
                                        <div class="font-bold text-gray-900 line-clamp-1">{{ $manuscript->title }}</div>
                                        <div class="text-[10px] text-gray-400 mt-0.5 font-mono">
                                            <span>{{ $manuscript->reference_no }}</span>
                                        </div>
                                    </td>
                                    <td class="py-4 px-6 text-right">
                                        <a href="{{ route('twg.manuscripts.stage', [$manuscript, $subStage]) }}" class="inline-flex items-center gap-1 px-3 py-1.5 border border-gray-200 hover:border-blue-500 hover:bg-blue-50 text-gray-700 hover:text-blue-600 rounded-lg text-xs font-semibold transition bg-white shadow-2xs">
                                            View Task
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <!-- Empty State -->
                <div class="py-20 px-6 text-center">
                    <div class="flex flex-col items-center justify-center space-y-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <p class="text-sm font-semibold text-gray-600 mt-1">No Assignments Yet</p>
                        <p class="text-[11px] text-gray-400">The coordinator has not assigned any manuscripts for typesetting.</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>