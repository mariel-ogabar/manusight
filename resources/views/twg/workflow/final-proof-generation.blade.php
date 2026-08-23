<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Final Proof Generation: ') }} {{ $manuscript->reference_no }}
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
            $isComplete = $manuscript->production_stage === 'ready_for_publication' || (bool) $finalProofFile;

            $statusBannerClasses = $isComplete
                ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                : 'bg-cyan-50 border-cyan-200 text-cyan-800';

            $statusMessage = match(true) {
                $isComplete && $isCoordinator =>
                    'You generated the final proof for this manuscript. It has moved on to Ready for Publication.',
                $isComplete =>
                    'The final proof has been generated. This manuscript is ready for publication.',
                $isCoordinator =>
                    'Typesetting is complete. Review the typeset manuscript below, then upload the camera-ready final proof to move this manuscript to Ready for Publication.',
                default =>
                    'This manuscript is with the TWG Coordinator for final proof generation.',
            };
        @endphp

        <div class="space-y-6">
            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl text-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm">
                    {{ $errors->first() }}
                </div>
            @endif

            <!-- TWG TRACKER COMPONENT -->
            <x-twg-tracker
                :manuscript="$manuscript"
                :viewingStage="$stage"
            />

            @if($statusMessage)
                <div class="flex items-start gap-3 px-4 py-3 rounded-xl border text-sm font-medium {{ $statusBannerClasses }}">
                    <span class="mt-0.5">ℹ️</span>
                    <span>{{ $statusMessage }}</span>
                </div>
            @endif

            <!-- MAIN CONTENT -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- LEFT -->
                <div class="lg:col-span-2 space-y-6">

                    <!-- TYPESET FILE — the finished, approved layout this proof is generated from -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Approved Typeset Manuscript</h3>
                            <p class="text-xs text-gray-500">
                                The finished layout from Typesetting &amp; Layout Review. Use this as the source for the camera-ready final proof.
                            </p>
                        </div>

                        @if($typesetFile)
                            <div class="p-4 border border-gray-200 rounded-lg flex items-center justify-between bg-gray-50/50">
                                <div class="flex items-center space-x-3">
                                    <div class="text-indigo-600">
                                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                    </div>
                                    <div>
                                        <div class="flex items-center space-x-2">
                                            <a href="{{ route('manuscripts.preview', [$manuscript->id, $typesetFile->id]) }}" class="font-semibold text-indigo-600 hover:text-indigo-900 text-sm hover:underline">
                                                {{ $typesetFile->original_name ?: basename($typesetFile->file_path) }}
                                            </a>
                                            <span class="px-2 py-0.5 text-[10px] font-bold bg-gray-200 text-gray-700 rounded uppercase">typeset</span>
                                        </div>
                                        <p class="text-xs text-gray-500 mt-0.5">v{{ $typesetFile->version ?? 1 }}</p>
                                    </div>
                                </div>
                                <a href="{{ Storage::url($typesetFile->file_path) }}" target="_blank" class="text-gray-400 hover:text-indigo-600" title="Download File">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                </a>
                            </div>
                        @else
                            <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed">
                                No typeset file found for this manuscript.
                            </div>
                        @endif
                    </div>

                    <!-- FINAL PROOF — the Coordinator's generated camera-ready file, once it exists -->
                    @if($finalProofFile)
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 border-l-4 border-emerald-600">
                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Final Proof</h3>
                                <p class="text-xs text-gray-500">
                                    The camera-ready proof generated for this manuscript.
                                </p>
                            </div>

                            <div class="p-4 border border-gray-200 rounded-lg flex items-center justify-between bg-gray-50/50">
                                <div class="flex items-center space-x-3">
                                    <div class="text-emerald-600">
                                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                    </div>
                                    <div>
                                        <div class="flex items-center space-x-2">
                                            <a href="{{ route('manuscripts.preview', [$manuscript->id, $finalProofFile->id]) }}" class="font-semibold text-indigo-600 hover:text-indigo-900 text-sm hover:underline">
                                                {{ $finalProofFile->original_name ?: basename($finalProofFile->file_path) }}
                                            </a>
                                            <span class="px-2 py-0.5 text-[10px] font-bold bg-emerald-100 text-emerald-700 rounded uppercase">final proof</span>
                                        </div>
                                        <p class="text-xs text-gray-500 mt-0.5">v{{ $finalProofFile->version ?? 1 }}</p>
                                    </div>
                                </div>
                                <a href="{{ Storage::url($finalProofFile->file_path) }}" target="_blank" class="text-gray-400 hover:text-emerald-600" title="Download File">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                </a>
                            </div>

                            @if($finalProofNote && !empty(trim($finalProofNote->remarks ?? '')))
                                <div>
                                    <span class="text-xs font-bold text-gray-500 uppercase">Coordinator's Notes:</span>
                                    <p class="text-sm text-gray-800 mt-1 bg-white p-3 rounded-lg border border-gray-200 whitespace-pre-line">{{ $finalProofNote->remarks }}</p>
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- COORDINATOR: GENERATE FINAL PROOF -->
                    @if($isCoordinator && $manuscript->production_stage === 'final_proof_generation')
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 border-l-4 border-indigo-600">

                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Generate Final Proof</h3>
                                <p class="text-xs text-gray-500">
                                    Upload the PDF. This finalizes the manuscript and moves it to Ready for Publication — this action cannot be undone from here.
                                </p>
                            </div>

                            <form method="POST"
                                  action="{{ route('twg.manuscripts.final-proof', $manuscript) }}"
                                  enctype="multipart/form-data"
                                  class="space-y-4">
                                @csrf

                                <div class="space-y-2">
                                    <label class="block text-xs font-bold text-gray-700 uppercase">
                                        Final Proof PDF <span class="text-red-500">*</span>
                                    </label>
                                    <input type="file" name="proof_file" accept=".pdf" required
                                        class="block w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100" />
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Notes (optional)</label>
                                    <textarea name="remarks" rows="3" maxlength="2000" class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500" placeholder="Any closing notes for the record..."></textarea>
                                </div>

                                <button type="submit"
                                    class="w-full py-3 px-4 bg-indigo-900 hover:bg-indigo-950 text-white rounded-xl font-bold text-sm shadow-sm transition">
                                    Generate Final Proof &amp; Move to Publication
                                </button>
                            </form>

                        </div>
                    @endif

                </div>

                <!-- RIGHT: assignment summary / pipeline status -->
                <div>
                <div class="space-y-6 sticky top-6">

                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">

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

                        <!-- COPYEDITOR (completed) -->
                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                            <div class="flex items-center justify-between">
                                <p class="font-bold text-gray-900 uppercase tracking-wide">
                                    Copyeditor
                                </p>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800">
                                    Completed
                                </span>
                            </div>

                            @if($manuscript->assignedCopyeditor)
                                <p>
                                    👤
                                    {{ $manuscript->assignedCopyeditor->first_name }}
                                    {{ $manuscript->assignedCopyeditor->last_name }}
                                </p>
                            @endif
                        </div>

                        <!-- TYPESETTER (completed) -->
                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                            <div class="flex items-center justify-between">
                                <p class="font-bold text-gray-900 uppercase tracking-wide">
                                    Typesetter
                                </p>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800">
                                    Completed
                                </span>
                            </div>

                            @if($manuscript->assignedTypesetter)
                                <p>
                                    👤
                                    {{ $manuscript->assignedTypesetter->first_name }}
                                    {{ $manuscript->assignedTypesetter->last_name }}
                                </p>
                            @endif
                        </div>

                        <!-- FINAL PROOF GENERATION (current stage) -->
                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                            <div class="flex items-center justify-between">
                                <p class="font-bold text-gray-900 uppercase tracking-wide">
                                    Final Proof Generation
                                </p>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $isComplete ? 'bg-emerald-100 text-emerald-800' : 'bg-cyan-100 text-cyan-800' }}">
                                    {{ $isComplete ? 'Completed' : 'In Progress' }}
                                </span>
                            </div>

                            @if($isCoordinator)
                                @php
                                    $twgCoordinator = $manuscript->journal?->twgCoordinator;
                                @endphp

                                @if($twgCoordinator)
                                    <p>
                                        👤
                                        {{ $twgCoordinator->first_name ?? $twgCoordinator->name }}
                                        {{ $twgCoordinator->last_name ?? '' }}
                                    </p>
                                @endif
                            @endif
                        </div>

                        <!-- READY FOR PUBLICATION (next stage, pending) -->
                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                            <div class="flex items-center justify-between">
                                <p class="font-bold text-gray-900 uppercase tracking-wide">
                                    Ready for Publication
                                </p>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $isComplete ? 'bg-emerald-100 text-emerald-800' : 'bg-yellow-100 text-yellow-800' }}">
                                    {{ $isComplete ? 'Reached' : 'Pending' }}
                                </span>
                            </div>
                            @unless($isComplete)
                                <p class="text-gray-400 italic">
                                    Awaiting final proof generation.
                                </p>
                            @endunless
                        </div>

                    </div>

                </div>
                </div>

            </div>
        </div>

    </div>
</x-app-layout>