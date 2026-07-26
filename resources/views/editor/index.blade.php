<x-app-layout>
    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full font-sans text-sm">
        
        <!-- Header Section -->
        <div class="mb-6">
            <h1 class="text-xl sm:text-2xl font-bold text-[#11244E]">My Manuscripts</h1>
            <p class="text-xs text-gray-500 mt-0.5">Review and manage all manuscripts assigned to you for editorial handling.</p>
        </div>

        @php
            $list = $manuscripts ?? $assignedManuscripts ?? collect();
        @endphp

        <!-- Search and Filter Bar -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 mb-6">
            <div class="relative w-full sm:w-80">
                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </span>
                <input type="text" placeholder="Search by title, ID, or author..." class="w-full pl-10 pr-4 py-2 bg-white border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-[#11244E] focus:outline-none transition">
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto">
                <div class="flex items-center gap-1.5 bg-white border border-gray-200 rounded-xl px-3 py-2 text-xs text-gray-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                    <select class="bg-transparent border-none focus:outline-none text-xs text-gray-700 cursor-pointer">
                        <option value="all" selected>All</option>
                        <option value="peer-review">Peer Review</option>
                        <option value="revision">Revision</option>
                        <option value="accepted">Accepted</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Manuscripts Table Card -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/70 text-[11px] font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100">
                            <th class="py-3 px-6">ID NO.</th>
                            <th class="py-3 px-6">Title</th>
                            <th class="py-3 px-6">Stage</th>
                            <th class="py-3 px-6">Last Updated</th>
                            <th class="py-3 px-6 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs">
                        @forelse($list as $manuscript)
                            <tr class="hover:bg-gray-50/50 transition">
                                <td class="py-4 px-6 font-mono text-gray-500">
                                    MS-{{ $manuscript->created_at ? $manuscript->created_at->format('Y') : '2026' }}-{{ $manuscript->id }}
                                </td>
                                <td class="py-4 px-6">
                                    <p class="font-bold text-gray-900 line-clamp-1">{{ $manuscript->title }}</p>
                                    <span class="text-[10px] text-gray-400">{{ $manuscript->journal->title ?? 'General' }}</span>
                                </td>
                                <td class="py-4 px-6 text-gray-700 font-medium">
                                    {{ $manuscript->status ?? 'Peer Review' }}
                                </td>
                                <td class="py-4 px-6 text-gray-500">
                                    {{ $manuscript->updated_at ? $manuscript->updated_at->format('M d, Y') : 'N/A' }}
                                </td>
                                <td class="py-4 px-6 text-right space-x-2">
                                    <a href="{{ route('reviewer.manuscripts.show', $manuscript->id) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-blue-200 text-blue-600 hover:bg-blue-50 font-semibold transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        Review
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 px-6 text-center text-gray-400 text-xs italic">
                                    No manuscripts currently assigned to your account.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Footer count -->
            <div class="px-6 py-3 bg-gray-50/50 border-t border-gray-100 text-[11px] text-gray-500">
                {{ $list->count() }} manuscripts found
            </div>
        </div>

    </div>
</x-app-layout>