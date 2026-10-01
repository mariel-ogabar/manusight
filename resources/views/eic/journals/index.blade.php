<x-app-layout>
    <div class="max-w-[1200px] mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 font-sans text-xs space-y-4">
        
        <!-- Back Link & Header Title Section -->
        <div>
            <a href="{{ route('eic.dashboard') }}" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-900 mb-2 transition">
                ← Back to Dashboard
            </a>
            <h1 class="text-xl font-bold text-[#11244E]">Journal Management</h1>
            <p class="text-xs text-gray-600 mt-0.5">Manage and view all available journals and editorial assignments.</p>
        </div>

        @if(session('success'))
            <div class="p-4 bg-green-50 text-green-600 rounded-xl shadow-xs border border-green-200">
                {{ session('success') }}
            </div>
        @endif

        <div class="space-y-4">
            <div class="border border-gray-200 rounded-2xl bg-white overflow-hidden shadow-xs">
                <table class="w-full divide-y divide-gray-100 border-collapse table-auto">
                    <thead>
                        <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-wider bg-white">
                            <th class="px-6 py-3 text-center border-r border-gray-100">
                                Title
                            </th>

                            <th class="px-6 py-3 text-center border-r border-gray-100">
                                Acronym
                            </th>

                            <th class="px-6 py-3 text-center border-r border-gray-100">
                                ISSN (Online)
                            </th>

                            <th class="px-6 py-3 text-center border-r border-gray-100">
                                Editor-in-Chief
                            </th>

                            <th class="px-6 py-3 text-center border-r border-gray-100">
                                TWG Coordinator
                            </th>

                            <th class="px-6 py-3 text-center">
                                Actions
                            </th>
                        </tr>
                    </thead>

                    <tbody class="bg-white divide-y divide-gray-100 text-xs">
                        @forelse($journals as $journal)
                            <tr class="hover:bg-gray-50 transition cursor-pointer">
                                <td class="px-6 py-4 font-semibold text-gray-900 text-center border-r border-gray-100">
                                    {{ $journal->title }}
                                </td>

                                <td class="px-6 py-4 text-gray-500 font-mono text-center border-r border-gray-100">
                                    {{ $journal->acronym }}
                                </td>

                                <td class="px-6 py-4 text-gray-500 font-mono text-center border-r border-gray-100">
                                    {{ $journal->online_issn }}
                                </td>

                                <td class="px-6 py-4 text-gray-700 text-center border-r border-gray-100">
                                    {{ $journal->eic->first_name ?? 'Unassigned' }}
                                    {{ $journal->eic->last_name ?? '' }}
                                </td>

                                <td class="px-6 py-4 text-gray-700 text-center border-r border-gray-100">
                                    {{ $journal->twgCoordinator->first_name ?? 'Unassigned' }}
                                    {{ $journal->twgCoordinator->last_name ?? '' }}
                                </td>

                                <td class="px-6 py-4 font-medium text-center">
                                    <div class="inline-flex items-center justify-center gap-2">
                                        <a
                                            href="{{ route('eic.journals.show', $journal) }}"
                                            class="border border-blue-200 text-blue-600 hover:bg-blue-50 px-3 py-1.5 rounded-xl font-semibold inline-flex items-center transition"
                                        >
                                            View
                                        </a>

                                        <a
                                            href="{{ route('eic.journals.edit', $journal) }}"
                                            class="border border-gray-200 text-gray-700 hover:bg-gray-100 px-3 py-1.5 rounded-xl font-semibold inline-flex items-center transition"
                                        >
                                            Edit
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-gray-500">
                                    No journals configured yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>