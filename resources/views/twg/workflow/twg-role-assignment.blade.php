<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between font-sans text-xs">
            <div>
                <!-- Main Header Title -->
                <h2 class="text-xl font-bold text-[#11244E] leading-tight">
                    {{ __('Assign TWG Roles: ') }} {{ $manuscript->reference_no }}
                </h2>
            </div>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 space-y-6 font-sans text-xs">
       
        <!-- Back to Dashboard -->
        <a href="{{ auth()->user()->hasRole('twg_coordinator') ? route('twg.journals.manuscripts', $manuscript->journal_id) : route('twg.dashboard') }}"
           class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-2">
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
                <div class="lg:col-span-2 space-y-6">

                    <!-- FILES FORWARDED BY THE EIC -->
                    <div class="bg-white p-6 shadow-xs rounded-2xl border border-gray-200 border-l-4 border-l-[#11244E] space-y-4">
                        <div class="border-b border-gray-100 pb-3">
                            <h3 class="text-lg font-bold text-gray-900">
                                Files Forwarded to Production
                            </h3>
                            <p class="text-xs font-normal text-gray-700 mt-0.5">
                                The exact files the EIC endorsed and forwarded for this manuscript.
                            </p>
                        </div>

                        <!-- EIC NOTE TO TWG -->
                        @if($isCoordinator && $eicNote && $eicNote->remarks)
                            <div class="space-y-1">
                                <span class="text-xs font-bold text-gray-500 uppercase">EIC's Notes:</span>
                                <p class="text-xs text-gray-800 bg-gray-50 p-3 rounded-xl border border-gray-200 whitespace-pre-line">{{ $eicNote->remarks }}</p>
                            </div>
                        @endif

                        <div class="space-y-3">
                            @forelse($productionFiles as $file)
                                <div class="p-4 border border-gray-200 rounded-xl flex items-center justify-between bg-gray-50/50">
                                    <div class="flex items-center space-x-3">
                                        <div class="text-[#11244E] p-1">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        </div>
                                        <div>
                                            <div class="flex items-center space-x-2">
                                                <a href="{{ route('manuscripts.preview', [$manuscript->id, $file->id]) }}" class="font-semibold text-indigo-600 hover:text-indigo-900 text-xs hover:underline">
                                                    {{ $file->original_name ?: basename($file->file_path) }}
                                                </a>
                                                <span class="px-2 py-0.5 text-[10px] font-bold bg-gray-200 text-gray-700 rounded uppercase">{{ str_replace('_', ' ', $file->file_type) }}</span>
                                            </div>
                                            <p class="text-xs text-gray-500 mt-0.5">v{{ $file->version ?? 1 }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-3">
                                        <a href="{{ route('manuscripts.preview', [$manuscript->id, $file->id]) }}" class="text-gray-400 hover:text-[#11244E] transition" title="Preview File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </a>
                                        <a href="{{ Storage::url($file->file_path) }}" target="_blank" class="text-gray-400 hover:text-gray-600 transition" title="Download File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-center text-xs font-normal text-gray-500 bg-gray-50 rounded-xl border border-dashed border-gray-200">
                                    No files were marked for production by the EIC.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <div class="bg-white p-6 shadow-xs rounded-2xl border border-gray-200 border-l-4 border-l-[#11244E] space-y-5">

                        @if($isCoordinator)
                        <div class="border-b border-gray-100 pb-3">
                            <h3 class="text-lg font-bold text-gray-900">
                                Assign TWG Roles
                            </h3>
                            <p class="text-xs font-normal text-gray-700 mt-0.5">
                                Assign the production team members responsible for processing this manuscript.
                            </p>
                        </div>
                        @endif

                        @if($isCoordinator && !$rolesAssigned)
                        <form method="POST"
                              action="{{ route('twg.manuscripts.assign-roles', $manuscript) }}"
                              class="space-y-5">

                            @csrf

                            @if ($errors->any())
                                <div class="p-4 bg-red-50 border border-red-200 rounded-xl text-red-700 text-xs font-medium space-y-1">
                                    <p class="font-bold">Please fix the following errors:</p>
                                    <ul class="list-disc list-inside space-y-0.5">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <p class="text-xs text-gray-500 -mt-1">
                                Select one Copyeditor, one Typesetter, and an optional Proofreader below. A member can be selected for multiple roles.
                            </p>

                            <div class="overflow-x-auto border border-gray-200 rounded-xl">
                                <table class="min-w-full text-xs">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="text-left px-4 py-3 font-bold text-gray-700 uppercase tracking-wide">
                                                TWG Member
                                            </th>
                                            <th class="text-center px-4 py-3 font-bold text-gray-700 uppercase tracking-wide">
                                                Workload
                                            </th>
                                            <th class="text-center px-4 py-3 font-bold text-indigo-900 uppercase tracking-wide">
                                                Copyeditor
                                            </th>
                                            <th class="text-center px-4 py-3 font-bold text-indigo-900 uppercase tracking-wide">
                                                Typesetter
                                            </th>
                                            <th class="text-center px-4 py-3 font-bold text-indigo-900 uppercase tracking-wide">
                                                Proofreader
                                            </th>
                                        </tr>
                                    </thead>

                                    <tbody class="divide-y divide-gray-100">
                                        @forelse($twgMembers as $member)
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-4 py-3">
                                                    <p class="font-semibold text-gray-900">
                                                        {{ $member->first_name }} {{ $member->last_name }}
                                                    </p>
                                                    <p class="text-xs text-gray-500">
                                                        {{ $member->email }}
                                                    </p>
                                                </td>

                                                <td class="px-4 py-3 text-center">
                                                    <span @class([
                                                        'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold',
                                                        'bg-red-100 text-red-700' => $member->active_workload >= 3,
                                                        'bg-yellow-100 text-yellow-700' => $member->active_workload === 1 || $member->active_workload === 2,
                                                        'bg-green-100 text-green-700' => $member->active_workload === 0,
                                                    ])>
                                                        {{ $member->active_workload }} active
                                                    </span>
                                                </td>

                                                <!-- COPYEDITOR RADIO -->
                                                <td class="px-4 py-3 text-center">
                                                    <input
                                                        type="radio"
                                                        name="assigned_copyeditor_id"
                                                        value="{{ $member->id }}"
                                                        required
                                                        class="h-4 w-4 text-[#11244E] border-gray-300 focus:ring-[#11244E] cursor-pointer"
                                                    >
                                                </td>

                                                <!-- TYPESETTER RADIO -->
                                                <td class="px-4 py-3 text-center">
                                                    <input
                                                        type="radio"
                                                        name="assigned_typesetter_id"
                                                        value="{{ $member->id }}"
                                                        required
                                                        class="h-4 w-4 text-[#11244E] border-gray-300 focus:ring-[#11244E] cursor-pointer"
                                                    >
                                                </td>

                                                <!-- PROOFREADER RADIO -->
                                                <td class="px-4 py-3 text-center">
                                                    <input
                                                        type="radio"
                                                        name="assigned_proofreader_id"
                                                        value="{{ $member->id }}"
                                                        class="h-4 w-4 text-[#11244E] border-gray-300 focus:ring-[#11244E] cursor-pointer"
                                                    >
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="px-4 py-6 text-center text-xs text-gray-500">
                                                    No TWG members found.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <!-- COPYEDITING INSTRUCTIONS -->
                            <div class="space-y-1.5">
                                <label for="copyediting_note" class="block text-xs font-bold text-gray-700 uppercase">
                                    Notes / Instructions for Copyeditor
                                </label>
                                <textarea
                                    id="copyediting_note"
                                    name="copyediting_note"
                                    rows="3"
                                    maxlength="2000"
                                    class="w-full border-gray-300 rounded-xl shadow-xs text-xs font-normal text-gray-700 focus:ring-[#11244E] focus:border-[#11244E]"
                                    placeholder="Instructions, priorities, or reminders for copyediting..."
                                ></textarea>
                            </div>

                            <!-- TYPESETTING INSTRUCTIONS -->
                            <div class="space-y-1.5">
                                <label for="typesetting_note" class="block text-xs font-bold text-gray-700 uppercase">
                                    Notes / Instructions for Typesetter
                                </label>
                                <textarea
                                    id="typesetting_note"
                                    name="typesetting_note"
                                    rows="3"
                                    maxlength="2000"
                                    class="w-full border-gray-300 rounded-xl shadow-xs text-xs font-normal text-gray-700 focus:ring-[#11244E] focus:border-[#11244E]"
                                    placeholder="Instructions, priorities, or reminders for typesetting and layout..."
                                ></textarea>
                            </div>

                            <!-- PROOFREADING INSTRUCTIONS -->
                            <div class="space-y-1.5">
                                <label for="proofreading_note" class="block text-xs font-bold text-gray-700 uppercase">
                                    Notes / Instructions for Proofreader (optional)
                                </label>
                                <textarea
                                    id="proofreading_note"
                                    name="proofreading_note"
                                    rows="3"
                                    maxlength="2000"
                                    class="w-full border-gray-300 rounded-xl shadow-xs text-xs font-normal text-gray-700 focus:ring-[#11244E] focus:border-[#11244E]"
                                    placeholder="Instructions or specific focus areas for final proofreading..."
                                ></textarea>
                            </div>

                            <div class="flex justify-end pt-3 border-t border-gray-100">
                                <button
                                    type="submit"
                                    class="py-2.5 px-5 bg-[#11244E] hover:bg-[#1E386B] text-white rounded-xl font-bold text-xs shadow-xs transition">
                                    Confirm Assignment &amp; Proceed
                                </button>
                            </div>

                        </form>
                        @elseif($isCoordinator &&$rolesAssigned)
                            <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-xl text-xs text-emerald-800 mb-4 font-medium">
                                ✓ Roles have been assigned for this manuscript. This step is locked.
                            </div>

                            <div class="overflow-x-auto border border-gray-200 rounded-xl">
                                <table class="min-w-full text-xs">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="text-left px-4 py-3 font-bold text-gray-700 uppercase tracking-wide">Role</th>
                                            <th class="text-left px-4 py-3 font-bold text-gray-700 uppercase tracking-wide">Assigned To</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        <tr>
                                            <td class="px-4 py-3 font-semibold text-gray-700">Copyeditor</td>
                                            <td class="px-4 py-3">
                                                {{ $manuscript->assignedCopyeditor?->first_name }} {{$manuscript->assignedCopyeditor?->last_name }}
                                                <p class="text-[11px] text-gray-500">{{ $manuscript->assignedCopyeditor?->email }}</p>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="px-4 py-3 font-semibold text-gray-700">Typesetter</td>
                                            <td class="px-4 py-3">
                                                {{ $manuscript->assignedTypesetter?->first_name }} {{$manuscript->assignedTypesetter?->last_name }}
                                                <p class="text-[11px] text-gray-500">{{ $manuscript->assignedTypesetter?->email }}</p>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="px-4 py-3 font-semibold text-gray-700">Proofreader</td>
                                            <td class="px-4 py-3">
                                                @if($manuscript->assignedProofreader)
                                                    {{ $manuscript->assignedProofreader->first_name }} {{$manuscript->assignedProofreader->last_name }}
                                                    <p class="text-[11px] text-gray-500">{{ $manuscript->assignedProofreader->email }}</p>
                                                @else
                                                    <span class="text-gray-400 italic">No proofreader assigned</span>
                                                @endif
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            @if($copyeditingNote &&$copyeditingNote->remarks)
                                <div class="mt-4 space-y-1">
                                    <p class="block text-xs font-bold text-gray-700 uppercase">Notes / Instructions for Copyeditor</p>
                                    <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 whitespace-pre-line">{{ $copyeditingNote->remarks }}</div>
                                </div>
                            @endif

                            @if($typesettingNote &&$typesettingNote->remarks)
                                <div class="mt-4 space-y-1">
                                    <p class="block text-xs font-bold text-gray-700 uppercase">Notes / Instructions for Typesetter</p>
                                    <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 whitespace-pre-line">{{ $typesettingNote->remarks }}</div>
                                </div>
                            @endif
                        @else
                            @php
                                $isCopyeditor = $manuscript->assigned_copyeditor_id !== null && (int) Auth::id() === (int) $manuscript->assigned_copyeditor_id;
                                $isTypesetter = $manuscript->assigned_typesetter_id !== null && (int) Auth::id() === (int) $manuscript->assigned_typesetter_id;
                                $isProofreader = $manuscript->assigned_proofreader_id !== null && (int) Auth::id() === (int) $manuscript->assigned_proofreader_id;

                                $myRoleTitle = $isCopyeditor ? 'Copyeditor' : ($isTypesetter ? 'Typesetter' : ($isProofreader ? 'Proofreader' : 'TWG Member'));
                                $myNote = $isCopyeditor ? $copyeditingNote : ($isTypesetter ? $typesettingNote : null);
                            @endphp

                            <div class="p-4 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-600 font-medium">
                                You are assigned to this manuscript as
                                <strong class="text-gray-900 font-bold">
                                    {{ $myRoleTitle }}
                                </strong>.
                            </div>

                            @if($myNote &&$myNote->remarks)
                                <div class="mt-4 space-y-1">
                                    <p class="block text-xs font-bold text-gray-700 uppercase">
                                        Notes / Instructions from TWG Coordinator
                                    </p>
                                    <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 whitespace-pre-line">{{ $myNote->remarks }}</div>
                                </div>
                            @endif
                        @endif

                    </div>

                </div>

                <!-- RIGHT -->
                <div class="space-y-4">

                    <div class="bg-white p-6 shadow-xs rounded-2xl border border-gray-200 space-y-4 sticky top-6">

                        <div class="border-b border-gray-100 pb-3">
                            <h3 class="text-lg font-bold text-gray-900">
                                Assignment Summary
                            </h3>
                            <p class="text-xs font-normal text-gray-700 mt-0.5">
                                Production roles for this manuscript.
                            </p>
                        </div>

                        <!-- MANUSCRIPT SUMMARY -->
                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                            <p class="font-bold text-gray-900 uppercase tracking-wide">
                                Manuscript
                            </p>
                            <p class="font-semibold text-indigo-900 font-mono">
                                {{ $manuscript->reference_no }}
                            </p>
                            <p class="text-gray-500">
                                {{ $manuscript->title ?? 'Untitled Manuscript' }}
                            </p>
                        </div>

                        <!-- EIC NOTE TO TWG -->
                        @if($isCoordinator && $eicNote &&$eicNote->remarks)
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                                <p class="font-bold text-gray-900 uppercase tracking-wide">
                                    Note to TWG
                                </p>
                                <p class="text-gray-700 whitespace-pre-line">{{ $eicNote->remarks }}</p>
                            </div>
                        @endif
                       
                        <!-- TWG COORDINATOR -->
                        @if(!$isCoordinator)
                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                            <p class="font-bold text-gray-900 uppercase tracking-wide">
                                TWG Coordinator
                            </p>
                            @php
                                $twgCoordinator =$manuscript->journal?->twgCoordinator;
                            @endphp
                            @if($twgCoordinator)
                                <p>
                                    👤 {{ $twgCoordinator->first_name ?? $twgCoordinator->name }} {{$twgCoordinator->last_name ?? '' }}
                                </p>
                                <p class="text-gray-500">
                                    TWG Coordinator, {{ $manuscript->journal->title ?? 'this journal' }}
                                </p>
                            @else
                                <p class="text-red-600 font-semibold">
                                    ⚠ No TWG Coordinator assigned to this journal.
                                </p>
                            @endif
                        </div>
                        @endif

                        <!-- EIC -->
                        @if($isCoordinator)
                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                            <p class="font-bold text-gray-900 uppercase tracking-wide">
                                EIC
                            </p>
                            @php
                                $eic =$manuscript->journal?->eic;
                            @endphp
                            @if($eic)
                                <p>
                                    👤 {{ $eic->first_name ?? $eic->name }} {{$eic->last_name ?? '' }}
                                </p>
                                <p class="text-gray-500">
                                    Editor-in-Chief, {{ $manuscript->journal->title ?? 'this journal' }}
                                </p>
                            @else
                                <p class="text-red-600 font-semibold">
                                    ⚠ No EIC assigned to this journal.
                                </p>
                            @endif
                        </div>
                        @endif

                    </div>

                </div>

            </div>

        </div>

    </div>
</x-app-layout>