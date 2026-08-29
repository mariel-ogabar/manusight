<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Publication Director Dashboard
        </h2>
    </x-slot>

    <div class="py-5 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto w-full">

        <div class="relative overflow-hidden rounded-2xl bg-[#112B5F] px-7 py-6 mb-5">
            <div class="relative z-10">
                <p class="text-xs font-semibold uppercase tracking-wide text-blue-200">
                    Publication Director Portal
                </p>

                <h1 class="text-2xl font-bold text-white mt-1">
                    Welcome back, {{ auth()->user()->first_name }}! 👋
                </h1>

                <p class="text-sm text-blue-100 mt-1">
                    Overseeing {{ \App\Models\Journal::count() }} journals and
                    {{ \App\Models\User::whereHas('roles', function ($query) {
                        $query->whereIn('name', [
                            'eic',
                            'editor',
                            'reviewer',
                            'twg_coordinator',
                            'twg_member'
                        ]);
                    })->count() }} staff members.
                </p>
            </div>

            <div class="absolute -right-8 -top-10 w-28 h-28 rounded-full bg-white/10"></div>
            <div class="absolute right-10 -bottom-12 w-20 h-20 rounded-full bg-white/10"></div>
            <div class="absolute right-2 bottom-2 w-10 h-10 rounded-full bg-white/10"></div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">

            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-blue-50 flex items-center justify-center">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5S19.832 5.477 21 6.253v13C19.832 18.477 18.246 18 16.5 18s-3.332.477-4.5 1.253"/>
                    </svg>
                </div>

                <div>
                    <p class="text-2xl font-bold text-[#11244E]">
                        {{ \App\Models\Journal::count() }}
                    </p>
                    <p class="text-xs text-gray-500">
                        Total Journals
                    </p>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-purple-50 flex items-center justify-center">
                    <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M12 3l7 4v5c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V7l7-4z"/>
                    </svg>
                </div>

                <div>
                    <p class="text-2xl font-bold text-[#11244E]">
                        {{ \App\Models\User::role('eic')->count() }}
                    </p>
                    <p class="text-xs text-gray-500">
                        Editors-in-Chief
                    </p>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-teal-50 flex items-center justify-center">
                    <svg class="w-5 h-5 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M17 20h5v-2a4 4 0 00-4-4h-1M9 20H4v-2a4 4 0 014-4h1m8-5a4 4 0 11-8 0 4 4 0 018 0zm4 1a3 3 0 11-6 0"/>
                    </svg>
                </div>

                <div>
                    <p class="text-2xl font-bold text-[#11244E]">
                        {{ \App\Models\User::whereHas('roles', function ($query) {
                            $query->whereIn('name', [
                                'eic',
                                'editor',
                                'reviewer',
                                'twg_coordinator',
                                'twg_member'
                            ]);
                        })->count() }}
                    </p>
                    <p class="text-xs text-gray-500">
                        Total Staff
                    </p>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-green-50 flex items-center justify-center">
                    <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M9 12l2 2 4-4m5.5 2a8.5 8.5 0 11-17 0 8.5 8.5 0 0117 0z"/>
                    </svg>
                </div>

                <div>
                    <p class="text-2xl font-bold text-[#11244E]">
                        {{ \App\Models\User::whereHas('roles', function ($query) {
                            $query->whereIn('name', [
                                'eic',
                                'editor',
                                'reviewer',
                                'twg_coordinator',
                                'twg_member'
                            ]);
                        })->count() }}
                    </p>
                    <p class="text-xs text-gray-500">
                        Active Staff
                    </p>
                </div>
            </div>

        </div>

        <div class="mb-4">
            <h2 class="text-lg font-bold text-[#11244E]">
                Journals Overview
            </h2>

            <p class="text-sm text-gray-500 mt-1">
                Overview of journals and their assigned editorial leadership.
            </p>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">

            <div class="px-5 py-3 bg-[#112B5F]">
                <h3 class="text-sm font-semibold text-white">
                    Managed Journals
                </h3>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">

                    <thead>
                        <tr class="border-b border-gray-200">

                            <th class="px-5 py-3 text-left text-xs font-semibold text-gray-400 uppercase">
                                Journal
                            </th>

                            <th class="px-5 py-3 text-left text-xs font-semibold text-gray-400 uppercase">
                                Abbreviation
                            </th>

                            <th class="px-5 py-3 text-left text-xs font-semibold text-gray-400 uppercase">
                                Editor-in-Chief
                            </th>

                            <th class="px-5 py-3 text-left text-xs font-semibold text-gray-400 uppercase">
                                TWG Coordinator
                            </th>

                            <th class="px-5 py-3 text-left text-xs font-semibold text-gray-400 uppercase">
                                Status
                            </th>

                            <th class="px-5 py-3 text-left text-xs font-semibold text-gray-400 uppercase">
                                Action
                            </th>

                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">

                        @forelse(\App\Models\Journal::with(['eic', 'twgCoordinator'])->get() as $journal)

                            <tr class="hover:bg-gray-50 transition-colors">

                                <td class="px-5 py-4">
                                    <p class="font-semibold text-gray-900">
                                        {{ $journal->title }}
                                    </p>
                                </td>

                                <td class="px-5 py-4 text-gray-500">
                                    {{ $journal->abbreviation ?? '—' }}
                                </td>

                                <td class="px-5 py-4 text-gray-600">
                                    {{ $journal->eic
                                        ? $journal->eic->first_name . ' ' . $journal->eic->last_name
                                        : 'Unassigned' }}
                                </td>

                                <td class="px-5 py-4 text-gray-600">
                                    {{ $journal->twgCoordinator
                                        ? $journal->twgCoordinator->first_name . ' ' . $journal->twgCoordinator->last_name
                                        : 'Unassigned' }}
                                </td>

                                <td class="px-5 py-4">
                                    @if($journal->is_active)
                                        <span class="px-2.5 py-1 text-xs font-medium rounded-full bg-green-50 text-green-600 border border-green-200">
                                            Active
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 text-xs font-medium rounded-full bg-gray-50 text-gray-500 border border-gray-200">
                                            Inactive
                                        </span>
                                    @endif
                                </td>

                                <td class="px-5 py-4">
                                    <a href="{{ route('publication-director.journals.edit', $journal) }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium text-blue-600 bg-blue-50 border border-blue-200 rounded-lg hover:bg-blue-100 transition">
                                        Edit
                                    </a>
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-gray-500">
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