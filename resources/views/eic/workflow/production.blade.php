<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between font-sans text-xs">
            <div>
                <!-- Main Header Title -->
                <h2 class="text-xl font-bold text-[#11244E] leading-tight">
                    {{ __('Production') }} - {{ $manuscript->reference_no }}
                </h2>
            </div>
        </div>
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

    <div class="max-w-7xl mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 space-y-6 font-sans text-xs">

        <a href="{{ route('eic.journals.manuscripts', $manuscript->journal_id) }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-2">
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
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs">
                    {{ session('success') }}
                </div>
            @endif

            <!-- ================= PRODUCTION STATUS (READ-ONLY) ================= -->
            <div class="bg-white p-6 shadow-xs rounded-2xl border border-gray-200 border-l-4 border-l-[#11244E] space-y-4">
                <div class="border-b border-gray-100 pb-3">
                    <h3 class="text-lg font-bold text-gray-900">Production Status</h3>
                    <p class="text-xs font-normal text-gray-700 mt-0.5">
                        No action is needed from you here — this manuscript is being handled by the TWG.
                        You'll be notified once it's ready for publication.
                    </p>
                </div>

                @if($activeSubStage === 'copyediting_review')
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <h4 class="text-sm font-bold text-gray-900">Copyediting Review</h4>
                            @if($productionCurrentIndex > 0 || $isReadyForPublication)
                                <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-emerald-100 text-emerald-800 rounded-md">Done</span>
                            @else
                                <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-amber-100 text-amber-800 rounded-md">In Progress</span>
                            @endif
                        </div>
                        <div class="p-4 bg-gray-50/50 rounded-xl border border-gray-200 text-xs font-normal text-gray-700 space-y-2">
                            <p class="text-gray-700">
                                <span class="font-semibold text-gray-900">Copyeditor:</span>
                                {{ $manuscript->assignedCopyeditor ? ($manuscript->assignedCopyeditor->first_name ?? $manuscript->assignedCopyeditor->name) . ' ' . ($manuscript->assignedCopyeditor->last_name ?? '') : 'Not yet assigned' }}
                            </p>
                            @if($copyeditedFile)
                                <div class="p-3 border border-gray-200 rounded-xl flex items-center justify-between bg-white shadow-2xs">
                                    <div class="flex items-center space-x-3">
                                        <div class="text-[#11244E] p-1">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        </div>
                                        <div>
                                            <div class="flex items-center space-x-2">
                                                <a href="{{ route('manuscripts.preview', [$manuscript->id, $copyeditedFile->id]) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-900 hover:underline">
                                                    {{ $copyeditedFile->original_name ?: basename($copyeditedFile->file_path) }}
                                                </a>
                                                <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-gray-200 text-gray-700 rounded-md">{{ str_replace('_', ' ', $copyeditedFile->file_type) }}</span>
                                            </div>
                                            <p class="text-xs font-normal text-gray-700 mt-0.5">v{{ $copyeditedFile->version ?? 1 }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-3">
                                        <a href="{{ route('manuscripts.preview', [$manuscript->id, $copyeditedFile->id]) }}" class="text-gray-400 hover:text-indigo-600 transition" title="Preview File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </a>
                                        <a href="{{ Storage::url($copyeditedFile->file_path) }}" target="_blank" class="text-gray-400 hover:text-gray-600 transition" title="Download File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                    </div>
                                </div>
                            @else
                                <p class="text-gray-400 text-xs italic">No copyedited file uploaded yet.</p>
                            @endif
                        </div>
                    </div>
                @elseif($activeSubStage === 'typesetting_layout_review')
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <h4 class="text-sm font-bold text-gray-900">Typesetting & Layout Review</h4>
                            @if($productionCurrentIndex > 1 || $isReadyForPublication)
                                <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-emerald-100 text-emerald-800 rounded-md">Done</span>
                            @else
                                <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-amber-100 text-amber-800 rounded-md">In Progress</span>
                            @endif
                        </div>
                        <div class="p-4 bg-gray-50/50 rounded-xl border border-gray-200 text-xs font-normal text-gray-700 space-y-2">
                            <p class="text-gray-700">
                                <span class="font-semibold text-gray-900">Typesetter:</span>
                                {{ $manuscript->assignedTypesetter ? ($manuscript->assignedTypesetter->first_name ?? $manuscript->assignedTypesetter->name) . ' ' . ($manuscript->assignedTypesetter->last_name ?? '') : 'Not yet assigned' }}
                            </p>
                            @if($typesetFile)
                                <div class="p-3 border border-gray-200 rounded-xl flex items-center justify-between bg-white shadow-2xs">
                                    <div class="flex items-center space-x-3">
                                        <div class="text-[#11244E] p-1">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        </div>
                                        <div>
                                            <div class="flex items-center space-x-2">
                                                <a href="{{ route('manuscripts.preview', [$manuscript->id, $typesetFile->id]) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-900 hover:underline">
                                                    {{ $typesetFile->original_name ?: basename($typesetFile->file_path) }}
                                                </a>
                                                <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-gray-200 text-gray-700 rounded-md">{{ str_replace('_', ' ', $typesetFile->file_type) }}</span>
                                            </div>
                                            <p class="text-xs font-normal text-gray-700 mt-0.5">v{{ $typesetFile->version ?? 1 }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-3">
                                        <a href="{{ route('manuscripts.preview', [$manuscript->id, $typesetFile->id]) }}" class="text-gray-400 hover:text-indigo-600 transition" title="Preview File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </a>
                                        <a href="{{ Storage::url($typesetFile->file_path) }}" target="_blank" class="text-gray-400 hover:text-gray-600 transition" title="Download File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                    </div>
                                </div>
                            @else
                                <p class="text-gray-400 text-xs italic">No typeset file uploaded yet.</p>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <h4 class="text-sm font-bold text-gray-900">Final Proof Generation</h4>
                            @if($isReadyForPublication)
                                <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-emerald-100 text-emerald-800 rounded-md">Done</span>
                            @else
                                <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-amber-100 text-amber-800 rounded-md">In Progress</span>
                            @endif
                        </div>
                        <div class="p-4 bg-gray-50/50 rounded-xl border border-gray-200 text-xs font-normal text-gray-700 space-y-3">
                            @if($finalProofFile)
                                <div class="p-3 border border-gray-200 rounded-xl flex items-center justify-between bg-white shadow-2xs">
                                    <div class="flex items-center space-x-3">
                                        <div class="text-[#11244E] p-1">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        </div>
                                        <div>
                                            <div class="flex items-center space-x-2">
                                                <a href="{{ route('manuscripts.preview', [$manuscript->id, $finalProofFile->id]) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-900 hover:underline">
                                                    {{ $finalProofFile->original_name ?: basename($finalProofFile->file_path) }}
                                                </a>
                                                <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-gray-200 text-gray-700 rounded-md">{{ str_replace('_', ' ', $finalProofFile->file_type) }}</span>
                                            </div>
                                            <p class="text-xs font-normal text-gray-700 mt-0.5">v{{ $finalProofFile->version ?? 1 }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-3">
                                        <a href="{{ route('manuscripts.preview', [$manuscript->id, $finalProofFile->id]) }}" class="text-gray-400 hover:text-indigo-600 transition" title="Preview File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </a>
                                        <a href="{{ Storage::url($finalProofFile->file_path) }}" target="_blank" class="text-gray-400 hover:text-gray-600 transition" title="Download File">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                    </div>
                                </div>
                            @else
                                <p class="text-gray-400 text-xs italic">No final proof generated yet.</p>
                            @endif
                            <p class="text-xs text-gray-600 pt-1">
                                Author review status:
                                <span class="font-bold text-gray-900">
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
                <div class="p-4 rounded-xl border text-xs font-normal {{ $isReadyForPublication ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-gray-50/50 border-gray-200 text-gray-700' }}">
                    @if($isReadyForPublication)
                        ✅ The author has approved the final proof. This manuscript is ready for publication — head to the <strong class="font-semibold text-emerald-900">Publication</strong> step to finalize it.
                    @else
                        No action is needed from the Editor-in-Chief while this manuscript is in production. This panel will flag it as ready once the author approves the final proof.
                    @endif
                </div>
            </div>

        </div>

    </div>
</x-app-layout>