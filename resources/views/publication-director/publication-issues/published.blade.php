<x-app-layout>
    <div class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto w-full">

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-xl relative shadow-sm mb-6">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl relative shadow-sm mb-6">
                {{ session('error') }}
            </div>
        @endif

        <div class="mb-6 text-left">
            <a href="{{ route('publication-director.publication-issues.journal', $journal) }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-2">
                ← Back to {{ $journal->title }} Issues
            </a>
            <h1 class="text-3xl font-bold text-[#11244E]">Published Manuscripts</h1>
            <p class="text-gray-500 mt-1 text-sm">
                {{ $journal->title }}, grouped by issue.
            </p>
        </div>

        @forelse($issues as $issue)
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden mb-6">
                <div class="px-5 py-4 border-b border-gray-100 bg-gray-50 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-gray-900">{{ $issue->label() }}</h2>
                        <p class="text-[11px] text-gray-500">
                            Published {{ $issue->published_at ? \Carbon\Carbon::parse($issue->published_at)->format('M d, Y') : '—' }}
                            · {{ $issue->manuscripts->count() }} manuscript(s)
                        </p>
                    </div>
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
                                <td class="px-5 py-3 text-gray-600">{{ $manuscript->starting_page ?? '—' }}</td>
                                <td class="px-5 py-3 text-gray-600">
                                    {{ $manuscript->published_at ? \Carbon\Carbon::parse($manuscript->published_at)->format('M d, Y') : '—' }}
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <div class="flex items-center justify-end gap-3">
                                        @if($finalProofFile)
                                            <a href="{{ route('manuscripts.preview', [$manuscript->id, $finalProofFile->id]) }}?back={{ urlencode(url()->current()) }}" target="_blank"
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
                                    No manuscripts in this issue.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @empty
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8 text-center text-sm text-gray-400">
                No issues have been published under this journal yet.
            </div>
        @endforelse

    </div>
</x-app-layout>