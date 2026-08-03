<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Author Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Top Bar / Action Card -->
            <div class="bg-white p-6 shadow sm:rounded-lg flex justify-between items-center">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">My Manuscripts</h3>
                    <p class="text-sm text-gray-600">Manage and track all your submitted manuscripts.</p>
                </div>
                
                <a href="{{ route('manuscript.create') }}" 
                   class="bg-indigo-900 hover:bg-indigo-800 text-white font-bold py-2 px-4 rounded-md transition duration-150 ease-in-out text-sm">
                    + Submit New Manuscript
                </a>
            </div>

            <!-- Manuscripts Table Card -->
            <div class="bg-white shadow sm:rounded-lg overflow-hidden">
                
                <!-- Search & Stage Filter Bar -->
                <div class="p-6 border-b border-gray-200 flex justify-between items-center gap-4">
                    <div class="w-1/3">
                        <input type="text" placeholder="Search by title or ID..." class="w-full border-gray-300 rounded-md text-sm shadow-sm">
                    </div>

                    <!-- Stage Filter Dropdown -->
                    <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                        </svg>
                        <select name="stage" onchange="this.form.submit()" class="border-gray-300 rounded-lg text-sm shadow-sm py-2 pl-3 pr-10 focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="">All Stages</option>
                            <option value="submission" {{ request('stage') == 'submission' ? 'selected' : '' }}>Submission</option>
                            <option value="initial_assessment" {{ request('stage') == 'initial_assessment' ? 'selected' : '' }}>Initial Assessment</option>
                            <option value="agreement_confirmation" {{ request('stage') == 'agreement_confirmation' ? 'selected' : '' }}>Agreement & Confirmation</option>
                            <option value="revision" {{ request('stage') == 'revision' ? 'selected' : '' }}>Revision</option>
                            <option value="rejected" {{ request('stage') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                        </select>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                        <thead class="bg-gray-50 text-gray-500 font-semibold uppercase tracking-wider text-xs">
                            <tr>
                                <th class="px-6 py-3">ID No.</th>
                                <th class="px-6 py-3">Title</th>
                                <th class="px-6 py-3">Date Submission</th>
                                <th class="px-6 py-3">Stage</th>
                                <th class="px-6 py-3">Last Updated</th>
                                <th class="px-6 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @php
                                $query = auth()->user()->manuscripts()->with('journal')->latest();
                                if(request('stage')) {
                                    $query->where('stage', request('stage'));
                                }
                                $manuscripts = $query->get();
                            @endphp

                            @forelse($manuscripts as $manuscript)
                                <tr>
                                    <td class="px-6 py-4 font-medium text-gray-900 font-mono">
                                        {{ $manuscript->reference_no }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="font-medium text-gray-900">{{ $manuscript->title }}</div>
                                        <div class="text-xs text-gray-500">
                                            {{ $manuscript->journal->title ?? 'No Journal Assigned' }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-gray-600">
                                        {{ $manuscript->created_at->format('m/d/Y') }}
                                    </td>
                                    <td class="px-6 py-4">
                                        @php
                                            $stageVal = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'submission') : ($manuscript->stage ?? 'submission');
                                            $badgeColors = match($stageVal) {
                                                'rejected' => 'bg-red-100 text-red-800',
                                                'revision' => 'bg-orange-100 text-orange-800',
                                                'agreement_confirmation', 'initial_assessment' => 'bg-blue-100 text-blue-800',
                                                'publication' => 'bg-emerald-100 text-emerald-800',
                                                default => 'bg-gray-100 text-gray-800'
                                            };
                                        @endphp
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $badgeColors }}">
                                            {{ ucfirst(str_replace('_', ' ', $stageVal)) }}
                                        </span>
                                    <td class="px-6 py-4 text-right space-x-2">
                                        @php
                                            $latestEicFeedback = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
                                            $isApproved = $latestEicFeedback && $latestEicFeedback->recommendation === 'approve' && $manuscript->stage === 'initial_assessment';
                                            
                                            // Kung aprubado na, ang target URL stage ay 'agreement_confirmation', kung hindi ay kung ano ang nasa DB
                                            $targetRouteStage = $isApproved ? 'agreement_confirmation' : $manuscript->stage;
                                        @endphp

                                        <a href="{{ route('author.manuscripts.stage', ['manuscript' => $manuscript->id, 'stage' => $targetRouteStage]) }}" class="text-indigo-600 hover:text-indigo-900 font-semibold">
                                            View Progress
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                        No manuscripts found. Click "Submit New Manuscript" above to get started.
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