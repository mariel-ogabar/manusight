<x-app-layout>
    <div class="py-6 px-4 sm:px-6 max-w-6xl mx-auto w-full font-sans text-xs flex flex-col items-center">
        
        <!-- Main Wrapper Centered -->
        <div class="w-full max-w-6xl">
            
            <!-- Back Link -->
            <a href="{{ route('twg.dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
                ← Back to Dashboard
            </a>
            
            <!-- Header Section -->
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-[#11244E]">Manuscripts</h1>
                    <p class="text-gray-500 text-sm mt-1">Select a manuscript to manage its production workflow stages.</p>
                </div>
            </div>

            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs mb-4">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Production Pipeline Table Card Container -->
            <div class="bg-white rounded-2xl border border-gray-200 shadow-2xs overflow-hidden text-left">
                
                <!-- Card Header -->
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-gray-900">Production Pipeline</h2>
                    <span class="text-[11px] text-gray-400 font-medium">
                        {{ isset($list) ? count($list) : 0 }} manuscripts
                    </span>
                </div>

                <!-- Table -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-100 text-[10px] font-bold text-gray-400 uppercase tracking-wider bg-gray-50/50">
                                <th class="py-3 px-6">Manuscript</th>
                                <th class="py-3 px-6">Author</th>
                                <th class="py-3 px-6">Stage</th>
                                <th class="py-3 px-6">Deadline</th>
                                <th class="py-3 px-6">Assigned</th>
                                <th class="py-3 px-6 left-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-xs">
                            @forelse($list ?? [] as $manuscript)
                                @php
                                    $subStage = $manuscript->production_stage ?? 'production_endorsement';
                                    $stagesList = class_exists(\App\Http\Controllers\Twg\TwgController::class) ? (\App\Http\Controllers\Twg\TwgController::STAGES ?? []) : [];
                                    $stageLabel = $stagesList[$subStage] ?? ucwords(str_replace('_', ' ', $subStage));
                                    
                                    // Dynamic badge styling based on stage
                                    $stageBadgeColor = match($subStage) {
                                        'production_endorsement' => 'bg-blue-50 text-blue-700 border border-blue-100',
                                        'copyediting_review'     => 'bg-purple-50 text-purple-700 border border-purple-100',
                                        'typesetting_layout_review' => 'bg-indigo-50 text-indigo-700 border border-indigo-100',
                                        'final_proof_generation' => 'bg-cyan-50 text-cyan-700 border border-cyan-100',
                                        'ready_for_publication'  => 'bg-emerald-50 text-emerald-700 border border-emerald-100',
                                        default                  => 'bg-amber-50 text-amber-700 border border-amber-100',
                                    };

                                    $authorName = optional($manuscript->user)->name ?? ((optional($manuscript->user)->first_name ?? 'Dr.') . ' ' . (optional($manuscript->user)->last_name ?? 'Author'));
                                    $assignedPerson = optional($manuscript->assignedCopyeditor)->name ?? optional($manuscript->assignedTypesetter)->name ?? null;
                                @endphp
                                <tr class="hover:bg-gray-50/50 transition">
                                    
                                    <!-- Manuscript Title & Ref / Category -->
                                    <td class="py-4 px-6">
                                        <div class="font-bold text-gray-900 line-clamp-1">{{ $manuscript->title }}</div>
                                        <div class="text-[10px] text-gray-400 mt-0.5 flex items-center gap-1 font-mono">
                                            <span>{{ $manuscript->reference_no ?? 'MS-000' }}</span>
                                            @if(isset($manuscript->journal->title))
                                                <span>• {{ $manuscript->journal->title }}</span>
                                            @endif
                                        </div>
                                    </td>

                                    <!-- Author -->
                                    <td class="py-4 px-6 text-gray-600 font-medium">
                                        {{ $authorName }}
                                    </td>

                                    <!-- Stage Badge -->
                                    <td class="py-4 px-6">
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold {{ $stageBadgeColor }}">
                                            {{ $stageLabel }}
                                        </span>
                                    </td>

                                    <!-- Deadline -->
                                    <td class="py-4 px-6 text-gray-500 font-medium">
                                        {{ $manuscript->deadline ?? '2026-06-10' }}
                                    </td>

                                    <!-- Assigned Status -->
                                    <td class="py-4 px-6">
                                        @if($assignedPerson)
                                            <span class="px-2.5 py-1 rounded-md text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                {{ $assignedPerson }}
                                            </span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-md text-[10px] font-semibold bg-amber-50 text-amber-600 border border-amber-200">
                                                Unassigned
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Action Button -->
                                    <td class="py-4 px-6 text-right">
                                        <a href="{{ route('twg.manuscripts.stage', $manuscript) }}" class="inline-flex items-center gap-1 px-3 py-1.5 border border-gray-200 hover:border-blue-500 hover:bg-blue-50 text-gray-700 hover:text-blue-600 rounded-lg text-xs font-semibold transition bg-white shadow-2xs">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                            Open
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-12 text-center text-gray-400 text-xs italic">
                                        No manuscripts found in the production pipeline.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>