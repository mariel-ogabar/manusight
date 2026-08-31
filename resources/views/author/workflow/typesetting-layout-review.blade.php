<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Manuscript Tracking: ') }} {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full">

        <a href="{{ route('author.journals.manuscripts', $manuscript->journal_id) }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>

        <div class="space-y-6">

            <!-- ================= AUTHOR TRACKER COMPONENT ================= -->
            <x-author-tracker :manuscript="$manuscript" :viewingStage="$stage ?? null" />
            <!-- ================= END TRACKER ================= -->

            <!-- ================= PRODUCTION SUB-STAGE TABS ================= -->
            <x-production-tabs :manuscript="$manuscript" :stage="$stage ?? null" />
            <!-- ================= END TABS ================= -->

            <!-- Session Alert Messages -->
            @if(session('success'))
                <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center space-x-3 text-emerald-800 text-sm font-medium shadow-sm">
                    <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 bg-red-50 border border-red-200 rounded-xl flex items-center space-x-3 text-red-700 text-sm font-medium shadow-sm">
                    <svg class="w-5 h-5 text-red-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/></svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            <!-- Status / Notice Banner -->
            @if(in_array($typesettingSubstage, ['completed'], true) || $manuscript->production_stage === 'final_proof_generation' || $manuscript->production_stage === 'ready_for_publication')
                <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center space-x-3 text-emerald-800 text-sm font-medium shadow-sm">
                    <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Typesetting & layout for your manuscript has been <strong>completed</strong>. It's now moving forward to the final proof.</span>
                </div>
            @elseif($typesettingSubstage === 'in_review')
                <div class="p-4 bg-amber-50 border border-amber-200 rounded-xl flex items-center space-x-3 text-amber-800 text-sm font-medium shadow-sm">
                    <svg class="w-5 h-5 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Your manuscript's typeset layout is <strong>with the TWG Coordinator for review</strong>. No action is needed from you at this stage.</span>
                </div>
            @else
                <div class="p-4 bg-gray-50 border border-gray-200 rounded-xl flex items-center space-x-3 text-gray-700 text-sm font-medium shadow-sm">
                    <svg class="w-5 h-5 text-gray-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Your manuscript is currently being <strong>typeset and laid out</strong> by our production team. This step covers formatting and layout, not content — we'll notify you once it's ready for the final proof.</span>
                </div>
            @endif

            <!-- TYPESET FILE -->
            <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 border border-gray-100">
                <div class="border-b pb-3">
                    <h3 class="text-lg font-bold text-gray-900">Typeset File</h3>
                    <p class="text-xs text-gray-500">The laid-out version of your manuscript, once available.</p>
                </div>

                @if($typesetFile)
                    <div class="p-4 border border-gray-200 rounded-xl flex items-center justify-between bg-gray-50/50 hover:bg-gray-50 transition">
                        <div class="flex items-center space-x-3">
                            <div class="text-blue-600 bg-blue-50 p-2.5 rounded-lg">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            </div>
                            <div>
                                <div class="flex items-center space-x-2">
                                    <span class="font-semibold text-gray-900 text-sm">{{ $typesetFile->original_name ?: basename($typesetFile->file_path) }}</span>
                                    <span class="px-2 py-0.5 text-[10px] font-bold bg-blue-100 text-blue-800 rounded uppercase">Typeset</span>
                                </div>
                                <p class="text-xs text-gray-500 mt-0.5">v{{ $typesetFile->version ?? 1 }}</p>
                            </div>
                        </div>
                        <a href="{{ Storage::url($typesetFile->file_path) }}" target="_blank" class="inline-flex items-center space-x-1 text-indigo-600 hover:text-indigo-900 font-semibold bg-indigo-50 hover:bg-indigo-100 px-3 py-2 rounded-lg text-xs transition">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            Download
                        </a>
                    </div>
                @else
                    <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed">
                        No typeset file has been uploaded yet.
                    </div>
                @endif

                @if($typesettingApprovalNote && $typesettingApprovalNote->remarks)
                    <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-sm text-gray-700">
                        <p class="text-xs font-bold text-gray-700 uppercase mb-1">Note from TWG Coordinator</p>
                        <p class="whitespace-pre-line">{{ $typesettingApprovalNote->remarks }}</p>
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>