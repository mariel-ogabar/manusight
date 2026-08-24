<x-app-layout>

    @php
        $user = auth()->user();
        $list = $list ?? collect();
    @endphp

    <div class="py-6 px-4 sm:px-6 max-w-4xl mx-auto w-full font-sans text-xs flex flex-col items-center">
        
        <!-- Main Wrapper Centered -->
        <div class="w-full max-w-4xl">
            
            <!-- Back Link -->
            <a href="{{ route('editor.dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
                ← Back to Dashboard
            </a>
            
            <!-- Page Header (Matching Recommendations/Notifications Style) -->
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-[#11244E]">My Manuscripts</h1>
                    <p class="text-gray-500 text-sm mt-1">Review and manage all manuscripts assigned to you for editorial handling.</p>
                </div>
            </div>

            <!-- Search & Filter Controls Bar -->
            <form method="GET" action="{{ route('editor.manuscripts.index') }}" class="flex flex-col sm:flex-row items-center gap-3 mb-6">
                <!-- Search -->
                <div class="relative w-full sm:max-w-xs">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by title, ID, or author..." class="w-full bg-white border border-gray-200 text-gray-900 text-xs rounded-xl pl-9 pr-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm outline-none transition">
                </div>

                <!-- Filter Dropdown -->
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <span class="text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                    </span>
                    <select name="stage" onchange="this.form.submit()" class="bg-white border border-gray-200 text-gray-700 text-xs rounded-xl px-3 py-2 pr-7 focus:ring-2 focus:ring-blue-500 focus:outline-none shadow-sm appearance-none min-w-[140px] cursor-pointer">
                        <option value="">All</option>
                        <option value="submission" @selected(request('stage') == 'submission')>Submission</option>
                        <option value="initial_assessment" @selected(request('stage') == 'initial_assessment')>Initial Assessment</option>
                        <option value="peer_review" @selected(request('stage') == 'peer_review')>Peer Review</option>
                        <option value="revision" @selected(request('stage') == 'revision')>Revision</option>
                        <option value="production" @selected(request('stage') == 'production')>Production</option>
                        <option value="publication" @selected(request('stage') == 'publication')>Publication</option>
                        <option value="rejected" @selected(request('stage') == 'rejected')>Rejected</option>
                    </select>
                </div>
            </form>
        </div>

        <!-- Manuscripts Table Card Container -->
        <div class="w-full max-w-4xl">
            <div class="bg-white rounded-2xl border border-gray-200 shadow-2xs overflow-hidden text-left">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 bg-gray-50/50 text-[11px] font-bold text-gray-400 uppercase tracking-wider">
                                <th class="py-3.5 px-5">ID NO.</th>
                                <th class="py-3.5 px-5">TITLE</th>
                                <th class="py-3.5 px-5">STAGE</th>
                                <th class="py-3.5 px-5">LAST UPDATED</th>
                                <th class="py-3.5 px-5">ACTION</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            @forelse($list as $manuscript)
                                @php
                                    $dbStage = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'peer_review') : ($manuscript->stage ?? 'peer_review');
                                    
                                    $targetWorkflowStage = match($dbStage) {
                                        'initial_assessment' => 'initial-assessment',
                                        'peer_review' => 'reviewer-assignment',
                                        'revision' => 'revision-review',
                                        'production' => 'production-coordination',
                                        'publication' => 'publication-details',
                                        default => 'reviewer-assignment'
                                    };
                                @endphp
                                <tr class="hover:bg-gray-50/60 transition group">
                                    <td class="py-4 px-5 font-mono text-xs text-gray-500 font-medium whitespace-nowrap">
                                        {{ $manuscript->reference_no }}
                                    </td>
                                    <td class="py-4 px-5 max-w-sm">
                                        <div class="font-bold text-gray-900 text-xs truncate" title="{{ $manuscript->title }}">{{ $manuscript->title }}</div>
                                        <div class="text-[11px] text-gray-400 mt-0.5">{{ $manuscript->category->name ?? ($manuscript->journal->title ?? 'General Field') }}</div>
                                    </td>
                                    <td class="py-4 px-5 text-xs text-gray-600 whitespace-nowrap font-medium">
                                        {{ ucwords(str_replace('_', ' ', $dbStage)) }}
                                    </td>
                                    <td class="py-4 px-5 text-xs text-gray-500 whitespace-nowrap">
                                        {{ $manuscript->updated_at ? $manuscript->updated_at->format('M j, Y') : $manuscript->created_at->format('M j, Y') }}
                                    </td>
                                    <td class="py-4 px-5 whitespace-nowrap">
                                        <a href="{{ route('editor.manuscripts.stage', [$manuscript, $targetWorkflowStage]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 hover:text-gray-900 transition shadow-sm">
                                            <svg class="w-3.5 h-3.5 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            Open Workflow
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12 text-center text-gray-400 text-xs italic">
                                        No manuscripts currently assigned to your account.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Footer Counter -->
                @if(isset($list) && count($list) > 0)
                    <div class="px-5 py-3 border-t border-gray-200 bg-gray-50/50 text-xs text-gray-500">
                        {{ count($list) }} manuscripts found
                    </div>
                @endif
            </div>
        </div>

    </div>

</x-app-layout>