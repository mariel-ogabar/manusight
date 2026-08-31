<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Publication') }} - {{ $manuscript->reference_no }}
        </h2>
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

            <!-- ================= PUBLICATION STATUS (READ-ONLY) ================= -->
            <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                <div class="border-b pb-3">
                    <h3 class="text-lg font-bold text-gray-900">Publication Status</h3>
                    <p class="text-xs text-gray-500">
                        Publishing is handled by the Publication Director — this manuscript is assembled into an issue
                        and released from there. Nothing to do here; this panel just shows where it stands.
                    </p>
                </div>

                @if(!$issue)
                    <div class="p-4 rounded-xl border border-gray-200 bg-gray-50 text-sm text-gray-600">
                        <span class="font-semibold text-gray-700">Awaiting issue assignment.</span>
                        This manuscript hasn't been added to a publication issue yet. It will move forward
                        once the Publication Director schedules it into a volume/issue and publishes that issue.
                    </div>
                @elseif($issue->isDraft())
                    <div class="p-4 rounded-xl border border-amber-200 bg-amber-50 text-sm text-amber-800">
                        <span class="font-semibold">Assigned to {{ $issue->label() }} (draft).</span>
                        The Publication Director is still assembling this issue. DOI, starting page, and publish date
                        will be finalized once the whole issue is published.
                    </div>
                @elseif($issue->isLayoutInProgress())
                    <div class="p-4 rounded-xl border border-sky-200 bg-sky-50 text-sm text-sky-800">
                        <span class="font-semibold">Assigned to {{ $issue->label() }} — layout in progress.</span>
                        The issue has been assembled and sent to the TWG Coordinator for the combined issue file
                        (cover, table of contents, merged pagination). DOI, starting page, and publish date
                        will be finalized once the issue is published.
                    </div>
                @elseif($issue->isReadyToPublish())
                    <div class="p-4 rounded-xl border border-violet-200 bg-violet-50 text-sm text-violet-800">
                        <span class="font-semibold">Assigned to {{ $issue->label() }} — ready to publish.</span>
                        Layout has been approved by the TWG Coordinator. The Publication Director can now publish
                        this issue; DOI, starting page, and publish date will appear here once that happens.
                    </div>
                @elseif($isPublished)
                    <div class="p-4 rounded-xl border border-emerald-200 bg-emerald-50 text-sm text-emerald-800 space-y-2">
                        <p><span class="font-semibold">Published in {{ $issue->label() }}.</span></p>
                        <dl class="grid grid-cols-2 gap-x-6 gap-y-1 text-xs text-emerald-900">
                            <dt class="font-semibold">DOI</dt>
                            <dd>{{ $manuscript->doi ?? '—' }}</dd>
                            <dt class="font-semibold">Volume</dt>
                            <dd>{{ $manuscript->volume ?? '—' }}</dd>
                            <dt class="font-semibold">Issue</dt>
                            <dd>{{ $manuscript->issue_number ?? '—' }}</dd>
                            <dt class="font-semibold">Starting page</dt>
                            <dd>{{ $manuscript->starting_page ?? '—' }}</dd>
                            <dt class="font-semibold">Published</dt>
                            <dd>{{ $manuscript->published_at ? \Carbon\Carbon::parse($manuscript->published_at)->format('M d, Y') : '—' }}</dd>
                        </dl>
                    </div>
                @endif

                @if($finalProofFile)
                    <div class="p-4 bg-gray-50 rounded-xl border border-gray-200 text-sm">
                        <a href="{{ route('manuscripts.preview', [$manuscript->id, $finalProofFile->id]) }}" class="font-semibold text-indigo-600 hover:text-indigo-900 hover:underline">
                            📄 {{ $finalProofFile->original_name ?: basename($finalProofFile->file_path) }}
                        </a>
                        <span class="text-xs text-gray-500 ml-1">final proof, v{{ $finalProofFile->version ?? 1 }}</span>
                    </div>
                @endif
            </div>

        </div>

    </div>
</x-app-layout>