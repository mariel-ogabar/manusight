<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Ready for Publication: ') }} {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full">

        <!-- Back to Dashboard -->
        <a href="{{ auth()->user()->hasRole('twg_coordinator') ? route('twg.journals.manuscripts', $manuscript->journal_id) : route('twg.dashboard') }}"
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

            <!-- TWG TRACKER COMPONENT -->
            <x-twg-tracker
                :manuscript="$manuscript"
                :viewingStage="$stage"
            />

            <div class="flex items-start gap-3 px-4 py-3 rounded-xl border text-sm font-medium bg-emerald-50 border-emerald-200 text-emerald-800">
                <span class="mt-0.5">✅</span>
                <span>
                    Production is complete. The Author approved the final proof, and this manuscript
                    is ready for publication. No further TWG action is needed here.
                </span>
            </div>

            <!-- MAIN CONTENT -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- LEFT -->
                <div class="lg:col-span-2 space-y-6">

                    <!-- FINAL PROOF — the finished camera-ready file the Author approved -->
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 border-l-4 border-emerald-600">
                        <div class="border-b pb-3">
                            <h3 class="text-lg font-bold text-gray-900">Approved Final Proof</h3>
                            <p class="text-xs text-gray-500">
                                The camera-ready file the Author signed off on.
                            </p>
                        </div>

                        @if($finalProofFile)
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
                        @else
                            <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed">
                                No final proof file found for this manuscript.
                            </div>
                        @endif
                    </div>

                    <!-- AUTHOR APPROVAL — the record of the Author's sign-off -->
                    @if($authorProofFeedback)
                        <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                            <div class="border-b pb-3">
                                <h3 class="text-lg font-bold text-gray-900">Author Approval</h3>
                                <p class="text-xs text-gray-500">
                                    The Author's final sign-off on the proof above.
                                </p>
                            </div>

                            <div class="p-4 border rounded-xl bg-emerald-50/40 border-emerald-100 space-y-2">
                                <div class="flex justify-between items-center border-b border-emerald-100 pb-2">
                                    <span class="px-3 py-1 text-[11px] font-extrabold uppercase rounded-md bg-emerald-100 text-emerald-700">
                                        Approved
                                    </span>
                                    <span class="text-xs font-semibold text-gray-500">
                                        {{ \Carbon\Carbon::parse($authorProofFeedback->created_at)->format('M d, Y - h:i A') }}
                                    </span>
                                </div>
                                @if(!empty(trim($authorProofFeedback->remarks ?? '')))
                                    <p class="text-sm text-gray-800 bg-white p-3 rounded-lg border border-gray-200 whitespace-pre-line">{{ $authorProofFeedback->remarks }}</p>
                                @endif
                            </div>
                        </div>
                    @endif

                    <!-- Publication Issue status — wired to the real PublicationIssue relation. -->
                    @php
                        $publicationIssue = $manuscript->publicationIssue;
                    @endphp
                    <div class="bg-white p-6 shadow sm:rounded-lg space-y-2 {{ $publicationIssue ? ($publicationIssue->isPublished() ? 'border-l-4 border-emerald-600' : 'border-l-4 border-amber-400') : 'border border-dashed border-gray-200' }}">
                        <h3 class="text-sm font-bold text-gray-500 uppercase tracking-wide">Publication Issue</h3>
                        @if(!$publicationIssue)
                            <p class="text-sm text-gray-400 italic">
                                Not yet assigned to a publication issue.
                            </p>
                        @elseif($publicationIssue->isDraft())
                            <p class="text-sm text-amber-800">
                                Assigned to <span class="font-semibold">{{ $publicationIssue->label() }}</span>
                                — the Publication Director is still assembling this issue.
                            </p>
                        @elseif($publicationIssue->isLayoutInProgress())
                            <p class="text-sm text-sky-800">
                                Assigned to <span class="font-semibold">{{ $publicationIssue->label() }}</span>
                                — layout in progress on the combined issue file.
                            </p>
                        @elseif($publicationIssue->isReadyToPublish())
                            <p class="text-sm text-violet-800">
                                Assigned to <span class="font-semibold">{{ $publicationIssue->label() }}</span>
                                — layout approved, awaiting publish by the Publication Director.
                            </p>
                        @elseif($publicationIssue->isPublished())
                            <p class="text-sm text-emerald-800">
                                Published in <span class="font-semibold">{{ $publicationIssue->label() }}</span>
                                on {{ $publicationIssue->published_at ? \Carbon\Carbon::parse($publicationIssue->published_at)->format('M d, Y') : '—' }}.
                            </p>
                        @endif
                    </div>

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

                        <!-- FINAL PROOF GENERATION (completed) -->
                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-700 space-y-1">
                            <div class="flex items-center justify-between">
                                <p class="font-bold text-gray-900 uppercase tracking-wide">
                                    Final Proof Generation
                                </p>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800">
                                    Completed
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

                        <!-- READY FOR PUBLICATION (current stage, reached) -->
                        <div class="p-3 bg-gray-50 rounded-xl border border-emerald-200 text-xs text-gray-700 space-y-1">
                            <div class="flex items-center justify-between">
                                <p class="font-bold text-gray-900 uppercase tracking-wide">
                                    Ready for Publication
                                </p>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800">
                                    Reached
                                </span>
                            </div>
                            <p class="text-gray-400 italic">
                                Production is complete for this manuscript.
                            </p>
                        </div>

                    </div>

                </div>
                </div>

            </div>
        </div>

    </div>
</x-app-layout>