<x-app-layout>
    <div class="py-4 px-4 sm:px-6 max-w-[1200px] mx-auto w-full font-sans text-xs space-y-4">
        
        <!-- Main Wrapper Centered -->
        <div class="w-full max-w-[1200px] space-y-4">
            
            <!-- Welcome Banner (Gaya ng Coordinator Dashboard) -->
            <div class="bg-[#11244E] text-white rounded-xl py-4 px-6 relative overflow-hidden shadow-sm">
                <div class="absolute right-0 top-0 h-full w-1/2 opacity-40 pointer-events-none">
                    <div class="absolute right-10 -top-10 w-36 h-36 bg-[#234079] rounded-full mix-blend-screen filter blur-xl"></div>
                    <div class="absolute -right-10 top-10 w-48 h-48 bg-[#1E386B] rounded-full mix-blend-screen"></div>
                </div>

                <div class="relative z-10">
                    <span class="text-[10px] uppercase tracking-wider text-blue-200 font-semibold">TWG — Print Portal</span>
                    <h1 class="text-xl font-bold mt-0.5">Welcome back, {{ Auth::user()->name }} 👋</h1>
                    <p class="text-[11px] text-blue-100/80 mt-0.5 max-w-xl font-light">Manage your assigned production tasks and manuscript workflow.</p>
                </div>
            </div>

            <!-- Stats / Metrics Grid (Dynamic) -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <!-- Manuscripts Assigned -->
                <div class="bg-white rounded-xl p-3.5 border border-gray-100 shadow-sm flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-gray-900 leading-none">{{ isset($assignedManuscripts) ? $assignedManuscripts->count() : 0 }}</h2>
                        <p class="text-[11px] text-gray-500 font-medium mt-1">Manuscripts Assigned</p>
                    </div>
                </div>

                <!-- In Progress -->
                <div class="bg-white rounded-xl p-3.5 border border-gray-100 shadow-sm flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-gray-900 leading-none">
                            {{ isset($assignedManuscripts) ? $assignedManuscripts->where('production_stage', '!=', 'ready_for_publication')->count() : 0 }}
                        </h2>
                        <p class="text-[11px] text-gray-500 font-medium mt-1">In Progress</p>
                    </div>
                </div>

                <!-- Completed -->
                <div class="bg-white rounded-xl p-3.5 border border-gray-100 shadow-sm flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-gray-900 leading-none">
                            {{ isset($assignedManuscripts) ? $assignedManuscripts->where('production_stage', 'ready_for_publication')->count() : 0 }}
                        </h2>
                        <p class="text-[11px] text-gray-500 font-medium mt-1">Completed</p>
                    </div>
                </div>
            </div>

            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Main Print Coordination Section -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden text-left">
                
                <!-- Card Header -->
                <div class="px-6 py-4 border-b border-gray-100 flex flex-col gap-0.5">
                    <h2 class="text-sm font-bold text-gray-900">Print Coordination</h2>
                    <p class="text-[11px] text-gray-500">Manage print preparation, proofing, and printing schedules.</p>
                </div>

                <!-- List or Empty State -->
                @if(isset($assignedManuscripts) && count($assignedManuscripts) > 0)
                    <div class="divide-y divide-gray-100">
                        @foreach($assignedManuscripts as $manuscript)
                            @php
                                $subStage = $manuscript->production_stage ?? 'final_proof_generation';
                                $stagesList = class_exists(\App\Http\Controllers\Twg\TwgController::class) ? (\App\Http\Controllers\Twg\TwgController::STAGES ?? []) : [];
                                $stageLabel = $stagesList[$subStage] ?? ucwords(str_replace('_', ' ', $subStage));

                                $badgeColor = match($subStage) {
                                    'ready_for_publication' => 'bg-emerald-50 text-emerald-700 border border-emerald-100',
                                    'final_proof_generation' => 'bg-cyan-50 text-cyan-700 border border-cyan-100',
                                    default => 'bg-amber-50 text-amber-700 border border-amber-100',
                                };
                            @endphp
                            <div class="p-4 px-6 flex items-center justify-between hover:bg-gray-50/50 transition">
                                <div class="space-y-1">
                                    <h3 class="font-bold text-gray-900 text-sm">{{ $manuscript->title }}</h3>
                                    <div class="flex items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold {{ $badgeColor }}">
                                            {{ $stageLabel }}
                                        </span>
                                        <span class="text-[11px] text-gray-400">
                                            Deadline: {{ $manuscript->deadline ?? 'N/A' }}
                                        </span>
                                    </div>
                                </div>
                                <div>
                                    <a href="{{ route('twg.manuscripts.stage', [$manuscript, $subStage]) }}" class="inline-flex items-center gap-1 px-3 py-1.5 border border-gray-200 hover:border-blue-500 hover:bg-blue-50 text-gray-700 hover:text-blue-600 rounded-lg text-xs font-semibold transition bg-white shadow-2xs">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        View
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <!-- Empty State -->
                    <div class="py-20 px-6 text-center">
                        <div class="flex flex-col items-center justify-center space-y-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                            </svg>
                            <p class="text-sm font-semibold text-gray-600 mt-1">No Print Tasks Assigned</p>
                            <p class="text-[11px] text-gray-400">There are no manuscripts currently queued for final print and proof generation.</p>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>