<x-app-layout>
    <div class="max-w-[1200px] mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 font-sans text-xs space-y-4">
        
        <!-- Back Link & Header Title Section -->
        <div>
            <a href="{{ route($backRoute, $journal) }}" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-900 mb-2 transition">
                ← Back
            </a>
            <h1 class="text-xl font-bold text-[#11244E]">Journal Staff</h1>
            <p class="text-xs text-gray-600 mt-0.5">{{ $journal->title }}</p>
        </div>

        <div class="space-y-6 pt-2">

            {{-- ================= EDITORIAL STAFF ================= --}}
            <div class="space-y-4">
                <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider">
                    Editorial Staff
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                    {{-- EDITORS --}}
                    <div class="bg-white rounded-2xl shadow-xs border border-gray-200 p-6 space-y-3">
                        <div class="pb-2 border-b border-gray-100">
                            <h3 class="text-sm font-bold text-[#11244E]">
                                Editors
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">Assigned managing and section editors for this journal.</p>
                        </div>

                        <div class="space-y-3 pt-1">
                            @forelse($editors as $user)
                                <div>
                                    <p class="font-semibold text-gray-900">
                                        {{ $user->first_name }} {{ $user->last_name }}
                                    </p>

                                    @if($user->email)
                                        <p class="text-xs text-gray-500 font-mono mt-0.5">
                                            {{ $user->email }}
                                        </p>
                                    @endif
                                </div>
                            @empty
                                <p class="text-xs text-gray-500 py-2">
                                    No editors assigned yet.
                                </p>
                            @endforelse
                        </div>
                    </div>

                    {{-- REVIEWERS --}}
                    <div class="bg-white rounded-2xl shadow-xs border border-gray-200 p-6 space-y-3">
                        <div class="pb-2 border-b border-gray-100">
                            <h3 class="text-sm font-bold text-[#11244E]">
                                Reviewers
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">Peer reviewers assigned to evaluate submissions.</p>
                        </div>

                        <div class="space-y-3 pt-1">
                            @forelse($reviewers as $user)
                                <div>
                                    <p class="font-semibold text-gray-900">
                                        {{ $user->first_name }} {{ $user->last_name }}
                                    </p>

                                    @if($user->email)
                                        <p class="text-xs text-gray-500 font-mono mt-0.5">
                                            {{ $user->email }}
                                        </p>
                                    @endif
                                </div>
                            @empty
                                <p class="text-xs text-gray-500 py-2">
                                    No reviewers assigned yet.
                                </p>
                            @endforelse
                        </div>
                    </div>

                </div>
            </div>

            {{-- ================= PRODUCTION STAFF (TWG) ================= --}}
            <div class="space-y-4">
                <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider">
                    Production Staff (TWG)
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                    {{-- TWG COORDINATOR --}}
                    <div class="bg-white rounded-2xl shadow-xs border border-gray-200 p-6 space-y-3">
                        <div class="pb-2 border-b border-gray-100">
                            <h3 class="text-sm font-bold text-[#11244E]">
                                TWG Coordinator
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">Technical Working Group lead coordinator.</p>
                        </div>

                        @if($twgCoordinator)
                            <div class="py-1 pt-1">
                                <p class="font-semibold text-gray-900">
                                    {{ $twgCoordinator->first_name }} {{ $twgCoordinator->last_name }}
                                </p>

                                @if($twgCoordinator->email)
                                    <p class="text-xs text-gray-500 font-mono mt-0.5">
                                        {{ $twgCoordinator->email }}
                                    </p>
                                @endif
                            </div>
                        @else
                            <div class="pt-1">
                                <p class="text-xs text-gray-500 py-2">
                                    No TWG Coordinator assigned yet.
                                </p>
                            </div>
                        @endif
                    </div>

                    {{-- COPYEDITORS --}}
                    <div class="bg-white rounded-2xl shadow-xs border border-gray-200 p-6 space-y-3">
                        <div class="pb-2 border-b border-gray-100">
                            <h3 class="text-sm font-bold text-[#11244E]">
                                Copyeditors
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">Staff handling text cleanup and grammar.</p>
                        </div>

                        <div class="space-y-3 pt-1">
                            @forelse($copyeditors as $user)
                                <div>
                                    <p class="font-semibold text-gray-900">
                                        {{ $user->first_name }} {{ $user->last_name }}
                                    </p>

                                    @if($user->email)
                                        <p class="text-xs text-gray-500 font-mono mt-0.5">
                                            {{ $user->email }}
                                        </p>
                                    @endif
                                </div>
                            @empty
                                <p class="text-xs text-gray-500 py-2">
                                    No copyeditors assigned yet.
                                </p>
                            @endforelse
                        </div>
                    </div>

                    {{-- TYPESETTERS --}}
                    <div class="bg-white rounded-2xl shadow-xs border border-gray-200 p-6 space-y-3">
                        <div class="pb-2 border-b border-gray-100">
                            <h3 class="text-sm font-bold text-[#11244E]">
                                Typesetters
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">Staff handling layout and final formatting.</p>
                        </div>

                        <div class="space-y-3 pt-1">
                            @forelse($typesetters as $user)
                                <div>
                                    <p class="font-semibold text-gray-900">
                                        {{ $user->first_name }} {{ $user->last_name }}
                                    </p>

                                    @if($user->email)
                                        <p class="text-xs text-gray-500 font-mono mt-0.5">
                                            {{ $user->email }}
                                        </p>
                                    @endif
                                </div>
                            @empty
                                <p class="text-xs text-gray-500 py-2">
                                    No typesetters assigned yet.
                                </p>
                            @endforelse
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>
</x-app-layout>