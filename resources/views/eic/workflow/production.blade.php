<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Production') }} - {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    @php
        $productionSubStageKeys = ['copyediting_review', 'typesetting_layout_review', 'final_proof_generation'];

        $effectiveProductionStage = $manuscript->production_stage === 'ready_for_publication'
            ? 'final_proof_generation'
            : ($manuscript->production_stage ?? 'copyediting_review');

        $productionCurrentIndex = array_search($effectiveProductionStage, $productionSubStageKeys);
        $productionCurrentIndex = $productionCurrentIndex === false ? 0 : $productionCurrentIndex;

        // Which sub-stage panel to show — same idea as Author's tabs
        // reading $stage off the URL, except here it's a `substage`
        // query string (see eic-production-tabs.blade.php) since there's
        // no dedicated route segment per sub-stage on the EIC side.
        // Falls back to wherever production actually is if the query
        // string is missing, invalid, or points at a locked (not yet
        // reached) sub-stage.
        $requestedSubStage = request('substage');
        $requestedIndex = $requestedSubStage ? array_search($requestedSubStage, $productionSubStageKeys) : false;
        $activeSubStage = ($requestedIndex !== false && $requestedIndex <= $productionCurrentIndex)
            ? $requestedSubStage
            : $effectiveProductionStage;

        $isReadyForPublication = $manuscript->production_stage === 'ready_for_publication';

        $copyeditedFile = $manuscript->getLatestFile('copyedited');
        $typesetFile    = $manuscript->getLatestFile('typeset');
        $finalProofFile = $manuscript->getLatestFile('final_proof');
    @endphp

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full">

        <a href="{{ route('eic.journals.manuscripts', $manuscript->journal_id) }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>

        <div class="space-y-6">

            <!-- ================= EIC TRACKER COMPONENT ================= -->
            <x-eic-tracker :manuscript="$manuscript" :stage="$stage" />
            <!-- ================= END TRACKER ================= -->

            <!-- ================= PRODUCTION SUB-STAGE TABS ================= -->
            <x-eic-production-tabs :manuscript="$manuscript" :active-sub-stage="$activeSubStage" />
            <!-- ================= END TABS ================= -->

            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm">
                    {{ session('success') }}
                </div>
            @endif

            <!-- ================= PRODUCTION STATUS (READ-ONLY) ================= -->
            <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                <div class="border-b pb-3">
                    <h3 class="text-lg font-bold text-gray-900">Production Status</h3>
                    <p class="text-xs text-gray-500">
                        No action is needed from you here — this manuscript is being handled by the TWG.
                        You'll be notified once it's ready for publication.
                    </p>
                </div>

                @if($activeSubStage === 'copyediting_review')
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <h4 class="font-bold text-gray-900">Copyediting Review</h4>
                            @if($productionCurrentIndex > 0 || $isReadyForPublication)
                                <span class="px-2 py-1 text-[10px] font-bold bg-emerald-100 text-emerald-700 rounded-full uppercase">Done</span>
                            @else
                                <span class="px-2 py-1 text-[10px] font-bold bg-amber-100 text-amber-700 rounded-full uppercase">In Progress</span>
                            @endif
                        </div>
                        <div class="p-4 bg-gray-50 rounded-xl border border-gray-200 text-sm space-y-2">
                            <p class="text-gray-700">
                                <span class="font-semibold">Copyeditor:</span>
                                {{ $manuscript->assignedCopyeditor ? ($manuscript->assignedCopyeditor->first_name ?? $manuscript->assignedCopyeditor->name) . ' ' . ($manuscript->assignedCopyeditor->last_name ?? '') : 'Not yet assigned' }}
                            </p>
                            @if($copyeditedFile)
                                <p>
                                    <a href="{{ route('manuscripts.preview', [$manuscript->id, $copyeditedFile->id]) }}" class="font-semibold text-indigo-600 hover:text-indigo-900 hover:underline">
                                        📄 {{ $copyeditedFile->original_name ?: basename($copyeditedFile->file_path) }}
                                    </a>
                                    <span class="text-xs text-gray-500">v{{ $copyeditedFile->version ?? 1 }}</span>
                                </p>
                            @else
                                <p class="text-gray-400 text-xs">No copyedited file uploaded yet.</p>
                            @endif
                        </div>
                    </div>
                @elseif($activeSubStage === 'typesetting_layout_review')
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <h4 class="font-bold text-gray-900">Typesetting & Layout Review</h4>
                            @if($productionCurrentIndex > 1 || $isReadyForPublication)
                                <span class="px-2 py-1 text-[10px] font-bold bg-emerald-100 text-emerald-700 rounded-full uppercase">Done</span>
                            @else
                                <span class="px-2 py-1 text-[10px] font-bold bg-amber-100 text-amber-700 rounded-full uppercase">In Progress</span>
                            @endif
                        </div>
                        <div class="p-4 bg-gray-50 rounded-xl border border-gray-200 text-sm space-y-2">
                            <p class="text-gray-700">
                                <span class="font-semibold">Typesetter:</span>
                                {{ $manuscript->assignedTypesetter ? ($manuscript->assignedTypesetter->first_name ?? $manuscript->assignedTypesetter->name) . ' ' . ($manuscript->assignedTypesetter->last_name ?? '') : 'Not yet assigned' }}
                            </p>
                            @if($typesetFile)
                                <p>
                                    <a href="{{ route('manuscripts.preview', [$manuscript->id, $typesetFile->id]) }}" class="font-semibold text-indigo-600 hover:text-indigo-900 hover:underline">
                                        📄 {{ $typesetFile->original_name ?: basename($typesetFile->file_path) }}
                                    </a>
                                    <span class="text-xs text-gray-500">v{{ $typesetFile->version ?? 1 }}</span>
                                </p>
                            @else
                                <p class="text-gray-400 text-xs">No typeset file uploaded yet.</p>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <h4 class="font-bold text-gray-900">Final Proof Generation</h4>
                            @if($isReadyForPublication)
                                <span class="px-2 py-1 text-[10px] font-bold bg-emerald-100 text-emerald-700 rounded-full uppercase">Done</span>
                            @else
                                <span class="px-2 py-1 text-[10px] font-bold bg-amber-100 text-amber-700 rounded-full uppercase">In Progress</span>
                            @endif
                        </div>
                        <div class="p-4 bg-gray-50 rounded-xl border border-gray-200 text-sm space-y-2">
                            @if($finalProofFile)
                                <p>
                                    <a href="{{ route('manuscripts.preview', [$manuscript->id, $finalProofFile->id]) }}" class="font-semibold text-indigo-600 hover:text-indigo-900 hover:underline">
                                        📄 {{ $finalProofFile->original_name ?: basename($finalProofFile->file_path) }}
                                    </a>
                                    <span class="text-xs text-gray-500">v{{ $finalProofFile->version ?? 1 }}</span>
                                </p>
                            @else
                                <p class="text-gray-400 text-xs">No final proof generated yet.</p>
                            @endif
                            <p class="text-xs text-gray-500">
                                Author review status:
                                <span class="font-semibold">
                                    {{ match($manuscript->final_proof_substage) {
                                        'pending_author_review' => 'Pending author review',
                                        'needs_correction'      => 'Author requested corrections',
                                        'completed'             => 'Approved by author',
                                        default                 => 'Not yet generated',
                                    } }}
                                </span>
                            </p>
                        </div>
                    </div>
                @endif

                <!-- Status footer -->
                <div class="p-4 rounded-xl border text-sm {{ $isReadyForPublication ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-gray-50 border-gray-200 text-gray-600' }}">
                    @if($isReadyForPublication)
                        ✅ The author has approved the final proof. This manuscript is ready for publication — head to the <strong>Publication</strong> step to finalize it.
                    @else
                        No action is needed from the Editor-in-Chief while this manuscript is in production. This panel will flag it as ready once the author approves the final proof.
                    @endif
                </div>
            </div>

        </div>

    </div>
</x-app-layout>