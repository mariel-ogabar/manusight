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

        <div class="space-y-6">

            <!-- TWG TRACKER COMPONENT -->
            <x-twg-tracker
                :manuscript="$manuscript"
                :viewingStage="$stage"
            />

            <!-- ROLE SWITCHER -->
            @if(count($myRoles) > 1)
                <div class="flex gap-2">
                    @foreach(['coordinator' => 'Coordinator', 'copyeditor' => 'Copyeditor', 'typesetter' => 'Typesetter'] as $key => $label)
                        @if(in_array($key, $myRoles))
                            <a href="{{ route('twg.manuscripts.stage', [$manuscript, $stage]) }}?role={{ $key }}"
                               @class([
                                    'px-4 py-2 rounded-lg text-sm font-semibold transition-colors',
                                    'bg-indigo-900 text-white' => $activeRole === $key,
                                    'bg-gray-100 text-gray-600 hover:bg-gray-200' => $activeRole !== $key,
                               ])>
                                {{ $label }}
                                @if($activeRole === $key)
                                    <span class="opacity-75">(current)</span>
                                @endif
                            </a>
                        @endif
                    @endforeach
                </div>
            @endif

            <!-- MAIN CONTENT -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- LEFT -->
                <div class="lg:col-span-2 space-y-6">

                    <!-- FILES -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">
                                Manuscript Files
                            </h3>
                            <p class="text-xs text-gray-500">
                                Files forwarded for production. Open a file to annotate or review it.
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
                                    <div class="flex items-center space-x-3">
                                        <a href="{{ route('manuscripts.annotate', [$manuscript->id, $file->id]) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-900 hover:underline">
                                            Annotate
                                        </a>
                                        <a href="{{ Storage::url($file->file_path) }}" target="_blank" class="text-gray-400 hover:text-indigo-600" title="Download File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed">
                                    No files were marked for production by the EIC.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- COORDINATOR INSTRUCTIONS (reference info, always visible) -->
                    @if($copyeditingNote && $copyeditingNote->remarks)
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-2">
                            <p class="text-xs font-bold text-gray-700 uppercase">
                                Instructions from TWG Coordinator
                            </p>
                            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-sm text-gray-700 whitespace-pre-line">{{ $copyeditingNote->remarks }}</div>
                        </div>
                    @endif

                    <!-- COPYEDITOR ACTION: SUBMIT REVIEW -->
                    @if($activeRole === 'copyeditor')
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-5">
                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">
                                    Copyediting Recommendation
                                </h3>
                                <p class="text-xs text-gray-500">
                                    Once you're done copyediting, record your recommendation below.
                                </p>
                            </div>

                            @if($myStageSubmission)
                                <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-xl text-sm text-emerald-800 space-y-1">
                                    <p class="font-semibold">
                                        ✓ You already submitted a recommendation for this stage:
                                        <span class="uppercase">{{ $myStageSubmission->recommendation }}</span>
                                    </p>
                                    @if($myStageSubmission->remarks)
                                        <p class="text-emerald-700 whitespace-pre-line">{{ $myStageSubmission->remarks }}</p>
                                    @endif
                                </div>
                            @else
                                <form method="POST"
                                      action="{{ route('twg.manuscripts.copyediting-review', $manuscript) }}"
                                      class="space-y-4">
                                    @csrf

                                    <div class="grid grid-cols-2 gap-3">
                                        <label class="border rounded-xl p-3 flex items-center gap-2 cursor-pointer hover:bg-gray-50 has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50">
                                            <input type="radio" name="recommendation" value="approve" required>
                                            <span class="text-sm font-semibold text-gray-800">Approve — ready for typesetting</span>
                                        </label>
                                        <label class="border rounded-xl p-3 flex items-center gap-2 cursor-pointer hover:bg-gray-50 has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50">
                                            <input type="radio" name="recommendation" value="revision" required>
                                            <span class="text-sm font-semibold text-gray-800">Needs revision</span>
                                        </label>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                                            Remarks (optional)
                                        </label>
                                        <textarea name="remarks" rows="4"
                                            class="w-full border-gray-300 rounded-xl text-sm shadow-sm focus:ring-indigo-500 focus:border-indigo-500"
                                            placeholder="Notes on what was edited, or what still needs revision..."></textarea>
                                    </div>

                                    <button type="submit"
                                        class="px-5 py-2.5 bg-indigo-900 text-white text-sm font-semibold rounded-xl hover:bg-indigo-800 transition-colors">
                                        Submit Copyediting Review
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif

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

                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                            <p class="font-bold text-gray-900 uppercase tracking-wide">Manuscript</p>
                            <p class="font-semibold text-indigo-900">{{ $manuscript->reference_no }}</p>
                            <p class="text-gray-500">{{ $manuscript->title ?? 'Untitled Manuscript' }}</p>
                        </div>

                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                            <p class="font-bold text-gray-900 uppercase tracking-wide">Copyeditor</p>
                            @if($manuscript->assignedCopyeditor)
                                <p>👤 {{ $manuscript->assignedCopyeditor->first_name ?? $manuscript->assignedCopyeditor->name }} {{ $manuscript->assignedCopyeditor->last_name ?? '' }}</p>
                            @else
                                <p class="text-red-600 font-semibold">⚠ Not assigned.</p>
                            @endif
                        </div>

                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                            <p class="font-bold text-gray-900 uppercase tracking-wide">Typesetter</p>
                            @if($manuscript->assignedTypesetter)
                                <p>👤 {{ $manuscript->assignedTypesetter->first_name ?? $manuscript->assignedTypesetter->name }} {{ $manuscript->assignedTypesetter->last_name ?? '' }}</p>
                            @else
                                <p class="text-red-600 font-semibold">⚠ Not assigned.</p>
                            @endif
                        </div>

                        <!-- Coordinator-only shortcut, always visible to coordinators regardless of active tab -->
                        @if($isCoordinator)
                            <a href="{{ route('twg.manuscripts.stage', [$manuscript, 'twg_role_assignment']) }}"
                               class="block text-center px-4 py-2 text-xs font-semibold text-indigo-700 bg-indigo-50 rounded-xl hover:bg-indigo-100 transition-colors">
                                Manage Assignment
                            </a>
                        @endif

                    </div>

                </div>

            </div>

        </div>

    </div>
</x-app-layout>
