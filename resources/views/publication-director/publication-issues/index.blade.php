<x-app-layout>
    <!-- Main Container Wrapper -->
    <div class="max-w-[1200px] mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 font-sans text-xs space-y-6">

        <!-- Success Flash Message Banner -->
        @if(session('success'))
            <div class="p-4 bg-green-50 text-green-600 rounded-xl shadow-xs border border-green-200">
                {{ session('success') }}
            </div>
        @endif

        <!-- Error Flash Message Banner -->
        @if(session('error'))
            <div class="rounded-2xl bg-red-50 border border-red-200 text-red-800 px-5 py-4 shadow-xs">
                {{ session('error') }}
            </div>
        @endif

        <!-- Warning Flash Message Banner -->
        @if(session('warning'))
            <div class="rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 px-5 py-4 shadow-xs">
                {{ session('warning') }}
            </div>
        @endif

        <!-- Header & Navigation Section -->
        <div>
            <a href="{{ route('publication-director.dashboard') }}" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-900 mb-2 transition">
                ← Back to Dashboard
            </a>
            <h1 class="text-xl font-bold text-[#11244E]">Publication Issues</h1>
            <p class="text-xs text-gray-600 mt-0.5">
                Pick a journal to assemble ready-for-publication manuscripts into volume/issue batches and publish them.
            </p>
        </div>

        <!-- Table Container Section -->
        <div class="space-y-4">
            <div class="border border-gray-200 rounded-2xl bg-white overflow-hidden shadow-xs">
                <table class="w-full divide-y divide-gray-100 border-collapse table-auto">
                    <thead>
                        <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-wider bg-white">
                            <th class="px-6 py-3 text-center border-r border-gray-100">
                                Journal
                            </th>
                            <th class="px-6 py-3 text-center border-r border-gray-100">
                                Issues
                            </th>
                            <th class="px-6 py-3 text-center border-r border-gray-100">
                                Ready for Publication
                            </th>
                            <th class="px-6 py-3 text-center">
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100 text-xs">
                        @forelse($journals as $journal)
                            <tr class="hover:bg-gray-50 transition cursor-pointer" onclick="window.location='{{ route('publication-director.publication-issues.journal', $journal) }}'">
                                <td class="px-6 py-4 font-semibold text-gray-900 text-center border-r border-gray-100">
                                    {{ $journal->title }}
                                </td>
                                <td class="px-6 py-4 text-gray-500 font-mono text-center border-r border-gray-100">
                                    {{ $journal->publication_issues_count }}
                                </td>
                                <td class="px-6 py-4 text-gray-500 font-mono text-center border-r border-gray-100">
                                    {{ $unassignedCounts->get($journal->id, 0) }}
                                </td>
                                <td class="px-6 py-4 font-medium text-center">
                                    <div class="inline-flex items-center justify-center gap-2">
                                        <a href="{{ route('publication-director.publication-issues.journal', $journal) }}" 
                                           class="border border-blue-200 text-blue-600 hover:bg-blue-50 px-3 py-1.5 rounded-xl font-semibold inline-flex items-center transition"
                                           onclick="event.stopPropagation()">
                                            View Issues
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-10 text-center text-gray-500">
                                    No journals found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-app-layout>