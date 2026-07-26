<x-app-layout>
    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full font-sans text-sm">
        
        <!-- Editor Portal Banner -->
        <div class="bg-[#11244E] text-white rounded-2xl p-6 sm:p-8 mb-6 relative overflow-hidden shadow-sm flex flex-col justify-between">
            <div class="relative z-10">
                <span class="text-xs font-semibold text-blue-200 uppercase tracking-wider">Editor Portal</span>
                <h1 class="text-xl sm:text-2xl font-bold mt-1">Welcome back, {{ Auth::user()->first_name ?? 'Editor' }} {{ Auth::user()->last_name ?? '' }} 👋</h1>
                <p class="text-xs text-blue-100 mt-1 max-w-xl">Manage assigned manuscripts, coordinate peer review, and submit editorial recommendations.</p>
            </div>
            <div class="absolute right-0 bottom-0 translate-x-10 translate-y-10 w-64 h-64 bg-white/5 rounded-full pointer-events-none"></div>
        </div>

        @php
            $list = $manuscripts ?? $assignedManuscripts ?? collect();
            $totalAssigned = $list->count();
            $underReview = $list->where('status', 'Under Review')->count();
            $needsRec = $list->where('status', 'Needs Recommendation')->count();
            $accepted = $list->where('status', 'Accepted')->count();
        @endphp

        <!-- Metrics Cards Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-gray-500">Total Assigned</p>
                    <h3 class="text-2xl font-bold text-gray-900 mt-1">{{ $totalAssigned }}</h3>
                </div>
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-gray-500">Under Review</p>
                    <h3 class="text-2xl font-bold text-gray-900 mt-1">{{ $underReview }}</h3>
                </div>
                <div class="w-10 h-10 rounded-xl bg-yellow-50 text-yellow-600 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-gray-500">Needs Recommendation</p>
                    <h3 class="text-2xl font-bold text-gray-900 mt-1">{{ $needsRec }}</h3>
                </div>
                <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-gray-500">Accepted</p>
                    <h3 class="text-2xl font-bold text-gray-900 mt-1">{{ $accepted }}</h3>
                </div>
                <div class="w-10 h-10 rounded-xl bg-green-50 text-green-600 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
        </div>

        <!-- Manuscripts Table Section -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 class="font-bold text-gray-900 text-sm">Assigned Manuscripts — Workflow Stages</h2>
                <a href="{{ route('editor.manuscripts.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800 transition">View All &rarr;</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/70 text-[11px] font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100">
                            <th class="py-3 px-6">Title</th>
                            <th class="py-3 px-6">Status</th>
                            <th class="py-3 px-6">Author</th>
                            <th class="py-3 px-6 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs">
                        @forelse($list as $manuscript)
                            <tr class="hover:bg-gray-50/50 transition">
                                <td class="py-4 px-6">
                                    <p class="font-bold text-gray-900 line-clamp-1">{{ $manuscript->title }}</p>
                                    <span class="text-[10px] text-gray-400 font-mono">MS-{{ $manuscript->created_at ? $manuscript->created_at->format('Y') : '2026' }}-{{ $manuscript->id }}</span>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-yellow-50 text-yellow-700 border border-yellow-200">
                                        {{ $manuscript->status ?? 'Under Review' }}
                                    </span>
                                </td>
                                <td class="py-4 px-6 font-medium text-gray-700">
                                    {{ $manuscript->user->first_name ?? 'Author' }} {{ $manuscript->user->last_name ?? '' }}
                                </td>
                                <td class="py-4 px-6 text-right">
                                    <a href="{{ route('reviewer.manuscripts.show', $manuscript->id) }}" class="inline-flex items-center gap-1 font-semibold text-blue-600 hover:text-blue-800 transition">
                                        Review
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 px-6 text-center text-gray-400 text-xs italic">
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