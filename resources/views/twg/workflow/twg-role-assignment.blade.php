<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Assign TWG Roles: ') }} {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full">
        
        <!-- Back to Dashboard -->
        <a href="{{ route('twg.dashboard') }}"
           class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">

            <svg xmlns="http://www.w3.org/2000/svg"
                 class="w-3.5 h-3.5 mr-1"
                 fill="none"
                 viewBox="0 0 24 24"
                 stroke="currentColor">

                <path stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M10 19l-7-7m0 0l7-7m-7 7h18" />

            </svg>

            Back to Dashboard
        </a>

        <div class="space-y-6">

            <!-- TWG TRACKER COMPONENT -->
            <x-twg-tracker
                :manuscript="$manuscript"
                :viewingStage="$stage"
            />

            <!-- MAIN CONTENT -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- LEFT -->
                <div class="lg:col-span-2">

                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-5">

                        <div class="border-b pb-3">

                            <h3 class="text-lg font-bold text-gray-900">
                                Assign TWG Roles
                            </h3>

                            <p class="text-xs text-gray-500">
                                Assign the production team members responsible for processing this manuscript.
                            </p>

                        </div>

                        <form method="POST"
                              action="{{ route('twg.manuscripts.assign-roles', $manuscript) }}"
                              class="space-y-5">

                            @csrf

                            @foreach([
                                'assigned_copyeditor_id' => 'Copyeditor',
                                'assigned_typesetter_id' => 'Typesetter',
                                'assigned_proofreader_id' => 'Proofreader'
                            ] as $key => $label)

                                <div class="p-4 bg-gray-50 rounded-xl border border-gray-200">

                                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-2">
                                        {{ $label }}
                                    </label>

                                    <select
                                        name="{{ $key }}"
                                        required
                                        class="w-full border-gray-300 rounded-xl shadow-sm text-sm
                                               focus:ring-indigo-500 focus:border-indigo-500">

                                        <option value="">
                                            Select {{ $label }}
                                        </option>

                                        @foreach($twgMembers as $member)

                                            <option value="{{ $member->id }}">
                                                {{ $member->first_name }}
                                                {{ $member->last_name }}
                                            </option>

                                        @endforeach

                                    </select>

                                </div>

                            @endforeach

                            <div class="flex justify-end pt-3 border-t">

                                <button
                                    type="submit"
                                    class="py-3 px-5 bg-indigo-900 hover:bg-indigo-950
                                           text-white rounded-xl font-bold text-sm
                                           shadow-sm transition">

                                    Confirm Assignment &amp; Proceed

                                </button>

                            </div>

                        </form>

                    </div>

                </div>

                <!-- RIGHT -->
                <div>

                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 sticky top-6">

                        <div class="border-b pb-3">

                            <h3 class="text-lg font-bold text-gray-900">
                                Assignment Summary
                            </h3>

                            <p class="text-xs text-gray-500">
                                Production roles for this manuscript.
                            </p>

                        </div>

                        <!-- MANUSCRIPT SUMMARY -->
                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">

                            <p class="font-bold text-gray-900 uppercase tracking-wide">
                                Manuscript
                            </p>

                            <p class="font-semibold text-indigo-900">
                                {{ $manuscript->reference_no }}
                            </p>

                            <p class="text-gray-500">
                                {{ $manuscript->title ?? 'Untitled Manuscript' }}
                            </p>

                        </div>

                        <!-- TWG COORDINATOR -->
                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">

                            <p class="font-bold text-gray-900 uppercase tracking-wide">
                                TWG Coordinator
                            </p>

                            @php
                                $twgCoordinator = $manuscript->journal?->twgCoordinator;
                            @endphp

                            @if($twgCoordinator)

                                <p>
                                    👤
                                    {{ $twgCoordinator->first_name ?? $twgCoordinator->name }}
                                    {{ $twgCoordinator->last_name ?? '' }}
                                </p>

                                <p class="text-gray-500">
                                    TWG Coordinator,
                                    {{ $manuscript->journal->title ?? 'this journal' }}
                                </p>

                            @else

                                <p class="text-red-600 font-semibold">
                                    ⚠ No TWG Coordinator assigned to this journal.
                                </p>

                            @endif

                        </div>

                        <!-- ROLES TO ASSIGN -->
                        <div class="p-3 bg-indigo-50 border border-indigo-200 rounded-xl text-xs text-indigo-800">

                            <p class="font-bold uppercase tracking-wide mb-2">
                                Roles to Assign
                            </p>

                            <ul class="space-y-1">
                                <li>• Copyeditor</li>
                                <li>• Typesetter</li>
                                <li>• Proofreader</li>
                            </ul>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>
</x-app-layout>