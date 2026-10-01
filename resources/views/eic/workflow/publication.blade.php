<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between font-sans text-xs">
            <div>
                <!-- Main Header Title -->
                <h2 class="text-xl font-bold text-[#11244E] leading-tight">
                    {{ __('Publication') }} - {{ $manuscript->reference_no }}
                </h2>
            </div>
        </div>
    </x-slot>

    @php
        $issue = $manuscript->publicationIssue;
        $finalProofFile = $manuscript->getLatestFile('final_proof');
        // isDraft() / not-draft is NOT a binary — PublicationIssue now has
        // four statuses (draft, layout_in_progress, ready_to_publish,
        // published). Branch on isPublished() explicitly rather than
        // falling through an `@else`, or layout_in_progress and
        // ready_to_publish issues get mislabeled "Published" below.
        $isPublished = $issue && $issue->isPublished();
    @endphp

    <div class="max-w-7xl mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 space-y-6 font-sans text-xs">

        <a href="{{ route('eic.dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>

        <div class="space-y-6">

            <!-- ================= EIC TRACKER COMPONENT ================= -->
            <x-eic-tracker :manuscript="$manuscript" :stage="$stage" />
            <!-- ================= END TRACKER ================= -->

            <!-- ================= PUBLICATION STATUS (READ-ONLY) ================= -->
            <div class="bg-white p-6 shadow-xs rounded-2xl border border-gray-200 border-l-4 border-l-[#11244E] space-y-4">
                <div class="border-b border-gray-100 pb-3">
                    <h3 class="text-lg font-bold text-gray-900">Publication Status</h3>
                    <p class="text-xs font-normal text-gray-700 mt-0.5">
                        Publishing is handled by the Publication Director — this manuscript is assembled into an issue
                        and released from there. Nothing to do here; this panel just shows where it stands.
                    </p>
                </div>

                @if(!$issue)
                    <div class="p-4 rounded-xl border border-gray-200 bg-gray-50/50 text-xs font-normal text-gray-700">
                        <span class="font-semibold text-gray-900">Awaiting issue assignment.</span>
                        This manuscript hasn't been added to a publication issue yet. It will move forward
                        once the Publication Director schedules it into a volume/issue and publishes that issue.
                    </div>
                @elseif($issue->isDraft())
                    <div class="p-4 rounded-xl border border-amber-200 bg-amber-50/50 text-xs font-normal text-amber-900">
                        <span class="font-semibold text-amber-900">Assigned to {{ $issue->label() }} (draft).</span>
                        The Publication Director is still assembling this issue. DOI, starting page, and publish date
                        will be finalized once the whole issue is published.
                    </div>
                @elseif($issue->isLayoutInProgress())
                    <div class="p-4 rounded-xl border border-sky-200 bg-sky-50/50 text-xs font-normal text-sky-900">
                        <span class="font-semibold text-sky-900">Assigned to {{ $issue->label() }} — layout in progress.</span>
                        The issue has been assembled and sent to the TWG Coordinator for the combined issue file
                        (cover, table of contents, merged pagination). DOI, starting page, and publish date
                        will be finalized once the issue is published.
                    </div>
                @elseif($issue->isReadyToPublish())
                    <div class="p-4 rounded-xl border border-violet-200 bg-violet-50/50 text-xs font-normal text-violet-900">
                        <span class="font-semibold text-violet-900">Assigned to {{ $issue->label() }} — ready to publish.</span>
                        Layout has been approved by the TWG Coordinator. The Publication Director can now publish
                        this issue; DOI, starting page, and publish date will appear here once that happens.
                    </div>
                @elseif($isPublished)
                    <div class="p-4 rounded-xl border border-emerald-200 bg-emerald-50/50 text-xs font-normal text-emerald-900 space-y-2">
                        <p><span class="font-semibold text-emerald-950">Published in {{ $issue->label() }}.</span></p>
                        <dl class="grid grid-cols-2 gap-x-6 gap-y-1 text-xs text-emerald-900">
                            <dt class="font-semibold text-emerald-950">DOI</dt>
                            <dd>{{ $manuscript->doi ?? '—' }}</dd>
                            <dt class="font-semibold text-emerald-950">Starting page</dt>
                            <dd>{{ $manuscript->starting_page ?? '—' }}</dd>
                            <dt class="font-semibold text-emerald-950">Published</dt>
                            <dd>{{ $manuscript->published_at ? \Carbon\Carbon::parse($manuscript->published_at)->format('M d, Y') : '—' }}</dd>
                        </dl>
                    </div>
                @endif

                @if($finalProofFile)
                    <div class="p-4 border border-gray-200 rounded-xl flex items-center justify-between bg-gray-50/50">
                        <div class="flex items-center space-x-3">
                            <div class="text-[#11244E] p-1">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            </div>
                            <div>
                                <div class="flex items-center space-x-2">
                                    <a href="{{ route('manuscripts.preview', [$manuscript->id, $finalProofFile->id]) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-900 hover:underline">
                                        {{ $finalProofFile->original_name ?: basename($finalProofFile->file_path) }}
                                    </a>
                                    <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-gray-200 text-gray-700 rounded-md">final proof</span>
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
                @endif
            </div>

        </div>

    </div>
</x-app-layout>