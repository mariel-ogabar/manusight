<x-app-layout>

    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Journal Staff
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    {{ $journal->title }}
                </p>
            </div>

            <a href="{{ route('eic.journals.show', $journal) }}"
               class="text-sm text-blue-600 hover:text-blue-800">
                ← Back to Journal
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-10">

            {{-- ================= EDITORIAL STAFF ================= --}}
            <div>
                <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-4">
                    Editorial Staff
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                    {{-- EDITORS --}}
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">
                            Editors
                        </h3>

                        @forelse($editors as $user)
                            <div class="py-3 border-b border-gray-100 last:border-0">
                                <p class="font-medium text-gray-800">
                                    {{ $user->first_name }} {{ $user->last_name }}
                                </p>

                                @if($user->email)
                                    <p class="text-sm text-gray-500">
                                        {{ $user->email }}
                                    </p>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">
                                No editors assigned yet.
                            </p>
                        @endforelse
                    </div>

                    {{-- REVIEWERS --}}
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">
                            Reviewers
                        </h3>

                        @forelse($reviewers as $user)
                            <div class="py-3 border-b border-gray-100 last:border-0">
                                <p class="font-medium text-gray-800">
                                    {{ $user->first_name }} {{ $user->last_name }}
                                </p>

                                @if($user->email)
                                    <p class="text-sm text-gray-500">
                                        {{ $user->email }}
                                    </p>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">
                                No reviewers assigned yet.
                            </p>
                        @endforelse
                    </div>

                </div>
            </div>

            {{-- ================= PRODUCTION STAFF (TWG) ================= --}}
            <div>
                <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-4">
                    Production Staff (TWG)
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                    {{-- TWG COORDINATOR --}}
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">
                            TWG Coordinator
                        </h3>

                        @if($twgCoordinator)
                            <div class="py-3">
                                <p class="font-medium text-gray-800">
                                    {{ $twgCoordinator->first_name }} {{ $twgCoordinator->last_name }}
                                </p>

                                @if($twgCoordinator->email)
                                    <p class="text-sm text-gray-500">
                                        {{ $twgCoordinator->email }}
                                    </p>
                                @endif
                            </div>
                        @else
                            <p class="text-sm text-gray-500">
                                No TWG Coordinator assigned yet.
                            </p>
                        @endif
                    </div>

                    {{-- COPYEDITORS --}}
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">
                            Copyeditors
                        </h3>

                        @forelse($copyeditors as $user)
                            <div class="py-3 border-b border-gray-100 last:border-0">
                                <p class="font-medium text-gray-800">
                                    {{ $user->first_name }} {{ $user->last_name }}
                                </p>

                                @if($user->email)
                                    <p class="text-sm text-gray-500">
                                        {{ $user->email }}
                                    </p>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">
                                No copyeditors assigned yet.
                            </p>
                        @endforelse
                    </div>

                    {{-- TYPESETTERS --}}
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">
                            Typesetters
                        </h3>

                        @forelse($typesetters as $user)
                            <div class="py-3 border-b border-gray-100 last:border-0">
                                <p class="font-medium text-gray-800">
                                    {{ $user->first_name }} {{ $user->last_name }}
                                </p>

                                @if($user->email)
                                    <p class="text-sm text-gray-500">
                                        {{ $user->email }}
                                    </p>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">
                                No typesetters assigned yet.
                            </p>
                        @endforelse
                    </div>

                </div>
            </div>

        </div>
    </div>

</x-app-layout>
