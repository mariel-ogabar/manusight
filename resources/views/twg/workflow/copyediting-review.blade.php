<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Copyediting Review: ') }} {{ $manuscript->reference_no }}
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

        @php
            $substageBadgeColors = match($copyeditingSubstage) {
                'awaiting_copyeditor' => 'bg-gray-100 text-gray-700',
                'in_review'           => 'bg-amber-100 text-amber-800',
                'pending_author'      => 'bg-orange-100 text-orange-800',
                'author_responded'    => 'bg-sky-100 text-sky-800',
                'returned_to_twg'     => 'bg-red-100 text-red-700',
                'approved',
                'completed'           => 'bg-emerald-100 text-emerald-800',
                default               => 'bg-gray-100 text-gray-700',
            };
        @endphp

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

                    <!-- STATUS MESSAGE -->
                    <div class="bg-indigo-50 border border-indigo-200 rounded-xl p-4 flex items-start space-x-3">
                        <svg class="w-5 h-5 text-indigo-600 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <p class="text-sm text-indigo-900">
                            This manuscript is currently under <strong>copyediting</strong>.
                            @if($manuscript->assignedCopyeditor)
                                It is assigned to
                                <strong>{{ $manuscript->assignedCopyeditor->first_name }} {{ $manuscript->assignedCopyeditor->last_name }}</strong>
                                as Copyeditor.
                            @endif
                        </p>
                    </div>

                    <!-- MANUSCRIPT FILE(S) -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">
                                Manuscript File
                            </h3>
                            <p class="text-xs text-gray-500">
                                The file forwarded for production. Use this as the working copy for copyediting.
                            </p>
                        </div>

                        <div class="space-y-3">
                            @forelse($productionFiles as $file)
                                <div class="p-4 border border-gray-200 rounded-lg flex items-center justify-between bg-gray-50/50">
                                    <div class="flex items-center space-x-3">
                                        <div class="text-indigo-600">
                                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        </div>
                                        <div>
                                            <div class="flex items-center space-x-2">
                                                <a href="{{ route('manuscripts.preview', [$manuscript->id, $file->id]) }}" class="font-semibold text-indigo-600 hover:text-indigo-900 text-sm hover:underline">
                                                    {{ $file->original_name ?: basename($file->file_path) }}
                                                </a>
                                                <span class="px-2 py-0.5 text-[10px] font-bold bg-gray-200 text-gray-700 rounded uppercase">{{ str_replace('_', ' ', $file->file_type) }}</span>
                                            </div>
                                            <p class="text-xs text-gray-500 mt-0.5">v{{ $file->version ?? 1 }}</p>
                                        </div>
                                    </div>
                                    <a href="{{ Storage::url($file->file_path) }}" target="_blank" class="text-gray-400 hover:text-indigo-600" title="Download File">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    </a>
                                </div>
                            @empty
                                <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed">
                                    No production file found for this manuscript.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- COPYEDITING DETAILS -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-5">

                        <div class="border-b pb-3 flex items-center justify-between">
                            <div>
                                <h3 class="text-lg font-bold text-gray-900">
                                    Copyediting Details
                                </h3>
                                <p class="text-xs text-gray-500">
                                    Current progress of the copyediting sub-stage.
                                </p>
                            </div>

                            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase {{ $substageBadgeColors }}">
                                {{ $copyeditingSubstageLabel }}
                            </span>
                        </div>

                        @if($copyeditingNote && $copyeditingNote->remarks)
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-sm text-gray-700">
                                <p class="text-xs font-bold text-gray-700 uppercase mb-1">Instructions from TWG Coordinator</p>
                                <p class="whitespace-pre-line">{{ $copyeditingNote->remarks }}</p>
                            </div>
                        @endif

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

                        <!-- EIC ASSIGNED -->
                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                            <p class="font-bold text-gray-900 uppercase tracking-wide">
                                EIC Assigned
                            </p>

                            @php
                                $eic = $manuscript->journal?->eic;
                            @endphp

                            @if($eic)
                                <p>
                                    👤
                                    {{ $eic->first_name ?? $eic->name }}
                                    {{ $eic->last_name ?? '' }}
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

                        <!-- COPYEDITOR -->
                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                            <div class="flex items-center justify-between">
                                <p class="font-bold text-gray-900 uppercase tracking-wide">
                                    Copyeditor
                                </p>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $substageBadgeColors }}">
                                    {{ $copyeditingSubstageLabel }}
                                </span>
                            </div>

                            @if($manuscript->assignedCopyeditor)
                                <p>
                                    👤
                                    {{ $manuscript->assignedCopyeditor->first_name }}
                                    {{ $manuscript->assignedCopyeditor->last_name }}
                                </p>
                                <p class="text-gray-500">{{ $manuscript->assignedCopyeditor->email }}</p>
                            @else
                                <p class="text-red-600 font-semibold">⚠ No Copyeditor assigned.</p>
                            @endif
                        </div>

                        <!-- TYPESETTING DETAILS (PENDING SIGN) -->
                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                            <div class="flex items-center justify-between">
                                <p class="font-bold text-gray-900 uppercase tracking-wide">
                                    Typesetting Details
                                </p>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-yellow-100 text-yellow-800">
                                    Pending
                                </span>
                            </div>

                            @if($manuscript->assignedTypesetter)
                                <p>
                                    👤
                                    {{ $manuscript->assignedTypesetter->first_name }}
                                    {{ $manuscript->assignedTypesetter->last_name }}
                                </p>
                                <p class="text-gray-500">{{ $manuscript->assignedTypesetter->email }}</p>
                                <p class="text-gray-400 italic">
                                    Awaiting copyediting completion before typesetting begins.
                                </p>
                            @else
                                <p class="text-red-600 font-semibold">⚠ No Typesetter assigned.</p>
                            @endif

                            @if($typesettingNote && $typesettingNote->remarks)
                                <div class="mt-2 pt-2 border-t border-gray-200">
                                    <p class="text-[10px] font-bold text-gray-700 uppercase mb-1">Instructions for Typesetter</p>
                                    <p class="text-gray-600 whitespace-pre-line">{{ $typesettingNote->remarks }}</p>
                                </div>
                            @endif
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>
</x-app-layout>
