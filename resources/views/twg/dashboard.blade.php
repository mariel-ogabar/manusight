<x-app-layout>
    <div class="py-6 px-4 sm:px-6 max-w-[1200px] mx-auto w-full font-sans text-sm space-y-5">

        <!-- Stat Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-xs font-medium mb-1">Total Manuscripts</p>
                    <h2 class="text-2xl font-bold text-blue-600">{{ $totalCount }}</h2>
                </div>
                <div class="w-11 h-11 rounded-lg bg-blue-50 text-blue-500 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-xs font-medium mb-1">In Progress</p>
                    <h2 class="text-2xl font-bold text-yellow-600">{{ $inProgressCount }}</h2>
                </div>
                <div class="w-11 h-11 rounded-lg bg-yellow-50 text-yellow-500 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-xs font-medium mb-1">Completed</p>
                    <h2 class="text-2xl font-bold text-emerald-600">{{ $completedCount }}</h2>
                </div>
                <div class="w-11 h-11 rounded-lg bg-emerald-50 text-emerald-500 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-xs font-medium mb-1">Stages Active</p>
                    <h2 class="text-2xl font-bold text-purple-600">{{ $activeStagesCount }}</h2>
                </div>
                <div class="w-11 h-11 rounded-lg bg-purple-50 text-purple-500 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 1.343-3 3s1.343 3 3 3 3-1.343 3-3-1.343-3-3-3zm0-6a9 9 0 100 18 9 9 0 000-18z"/></svg>
                </div>
            </div>
        </div>

        <!-- Assigned Manuscripts Table -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-6">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Assigned Manuscripts</h2>
                <p class="text-gray-500 text-xs">Manuscripts in various TWG production stages</p>
            </div>

            <div class="overflow-x-auto border border-gray-100 rounded-xl">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-wider bg-white">
                            <th class="pb-3 pt-3 px-3">Manuscript ID</th>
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
                                $subStage = $manuscript->production_stage ?? 'production_endorsement';
                                $stageLabel = \App\Http\Controllers\Twg\TwgController::STAGES[$subStage]
                                    ?? 'Stage 1: Production Endorsement';

                                $badgeColors = match($subStage) {
                                    'production_endorsement'   => 'bg-blue-100 text-blue-800',
                                    'copyediting'               => 'bg-purple-100 text-purple-800',
                                    'cover_design'               => 'bg-pink-100 text-pink-800',
                                    'typesetting_layout'         => 'bg-indigo-100 text-indigo-800',
                                    'publication_proof'          => 'bg-teal-100 text-teal-800',
                                    'final_production_revision'  => 'bg-orange-100 text-orange-800',
                                    'publication'                 => 'bg-emerald-100 text-emerald-800',
                                    default => 'bg-gray-100 text-gray-800',
                                };

                                $isCompleted = $subStage === 'publication';
                            @endphp
                            <tr class="hover:bg-gray-50/50 transition">
                                <td class="py-4 px-3 font-mono text-xs text-blue-600 font-semibold">
                                    {{ $manuscript->reference_no }}
                                </td>
                                <td class="py-4 px-3 font-bold text-gray-900">
                                    {{ $manuscript->title }}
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
                                    <span class="px-2.5 py-1 rounded-md text-xs font-medium {{ $isCompleted ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-yellow-50 text-yellow-700 border border-yellow-200' }}">
                                        {{ $isCompleted ? 'Completed' : 'In Progress' }}
                                    </span>
                                </td>
                                <td class="py-4 px-3 text-gray-500 text-xs">
                                    {{ $manuscript->updated_at ? $manuscript->updated_at->format('Y-m-d') : $manuscript->created_at->format('Y-m-d') }}
                                </td>
                                <td class="py-4 px-3 text-right">
                                    <a href="{{ route('twg.manuscripts.stage', [$manuscript, $subStage]) }}" class="inline-flex items-center gap-1 bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-lg text-xs font-semibold transition">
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
