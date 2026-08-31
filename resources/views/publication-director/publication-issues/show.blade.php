<x-app-layout>
    <div class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto w-full">

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-xl relative shadow-sm mb-6">
                {{ session('success') }}
            </div>
        @endif

        <div class="mb-6 text-left">
            <a href="{{ route('publication-director.publication-issues.journal', $issue->journal) }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-2">
                ← Back to {{ $issue->journal->title }} Issues
            </a>
            <div class="flex items-center gap-3 flex-wrap">
                <h1 class="text-3xl font-bold text-[#11244E]">{{ $issue->label() }}</h1>
                @if($issue->isDraft())
                    <span class="px-2 py-0.5 text-[10px] font-bold bg-amber-100 text-amber-700 rounded-full uppercase">Draft</span>
                @elseif($issue->isLayoutInProgress())
                    <span class="px-2 py-0.5 text-[10px] font-bold bg-sky-100 text-sky-700 rounded-full uppercase">Awaiting Layout</span>
                @elseif($issue->isReadyToPublish())
                    <span class="px-2 py-0.5 text-[10px] font-bold bg-violet-100 text-violet-700 rounded-full uppercase">Ready to Publish</span>
                @else
                    <span class="px-2 py-0.5 text-[10px] font-bold bg-emerald-100 text-emerald-700 rounded-full uppercase">Published</span>
                @endif
            </div>
            <p class="text-gray-500 mt-1 text-sm">
                {{ $issue->journal->title }}
                @if($issue->isPublished())
                    · Published {{ \Carbon\Carbon::parse($issue->published_at)->format('M d, Y') }}
                @endif
            </p>
        </div>

        {{-- Not-published banner + shortcut into the Manage panel on the
             journal page. This is the one place management actions are
             linked to from here — this page itself stays read-only. --}}
        @unless($issue->isPublished())
            <div class="mb-6 px-4 py-3 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-800 flex items-center justify-between gap-3 flex-wrap">
                <span>This issue hasn't been published yet.</span>
                <a href="{{ route('publication-director.publication-issues.journal', $issue->journal) }}?manage={{ $issue->id }}"
                    class="flex-shrink-0 font-semibold text-[#11244E] hover:underline whitespace-nowrap">
                    Manage this issue →
                </a>
            </div>
        @endunless

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden mb-6">
            <div class="px-5 py-4 border-b border-gray-100 bg-gray-50">
                <h2 class="text-sm font-bold text-gray-900">Manuscripts in this issue</h2>
                <p class="text-[11px] text-gray-500">{{ $issue->manuscripts->count() }} manuscript(s)</p>
            </div>

            <table class="min-w-full divide-y divide-gray-100">
                <thead>
                    <tr>
                        <th class="px-5 py-2 text-left text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Manuscript</th>
                        <th class="px-5 py-2 text-left text-[10px] font-semibold text-gray-500 uppercase tracking-wider">DOI</th>
                        <th class="px-5 py-2 text-left text-[10px] font-semibold text-gray-500 uppercase tracking-wider">License</th>
                        <th class="px-5 py-2 text-left text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Page</th>
                        <th class="px-5 py-2 text-left text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Published</th>
                        <th class="px-5 py-2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($issue->manuscripts as $manuscript)
                        @php $finalProofFile = $manuscript->getLatestFile('final_proof'); @endphp
                        <tr class="text-xs">
                            <td class="px-5 py-3">
                                <span class="font-semibold text-gray-900">{{ $manuscript->reference_no }}</span>
                                <span class="text-gray-500 block">{{ $manuscript->title }}</span>
                            </td>
                            <td class="px-5 py-3 text-gray-600">{{ $manuscript->doi ?? '—' }}</td>
                            <td class="px-5 py-3 text-gray-600">{{ $manuscript->license ?? '—' }}</td>
                            <td class="px-5 py-3 text-gray-600">
                                @if($manuscript->starting_page && $manuscript->ending_page)
                                    {{ $manuscript->starting_page }}–{{ $manuscript->ending_page }}
                                @else
                                    {{ $manuscript->starting_page ?? '—' }}
                                @endif
                            </td>
                            <td class="px-5 py-3 text-gray-600">
                                {{ $manuscript->published_at ? \Carbon\Carbon::parse($manuscript->published_at)->format('M d, Y') : '—' }}
                            </td>
                            <td class="px-5 py-3 text-right">
                                <div class="flex items-center justify-end gap-3">
                                    @if($finalProofFile)
                                        <a href="{{ route('manuscripts.preview', [$manuscript->id, $finalProofFile->id]) }}?back={{ urlencode(route('publication-director.publication-issues.show', $issue)) }}" target="_blank"
                                            class="text-gray-400 hover:text-indigo-600 transition" title="Preview File">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </a>
                                        <a href="{{ Storage::url($finalProofFile->file_path) }}" download
                                            class="text-gray-400 hover:text-gray-600 transition" title="Download File">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                    @endif
                                    {{-- Per-manuscript "View Details" — same destination whether
                                         the issue is published or still in progress. --}}
                                    <a href="{{ route('publication-director.manuscripts.publication-details.edit', $manuscript) }}"
                                        class="text-[#11244E] font-semibold hover:underline">
                                        View Details
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-4 text-center text-xs text-gray-400">
                                No manuscripts attached yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>
</x-app-layout>