<x-app-layout>
    <!-- Main Container Wrapper -->
    <div class="max-w-[1200px] mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 font-sans text-xs space-y-6">

        <!-- Success Flash Message Banner -->
        @if(session('success'))
            <div id="successNotification" class="p-4 bg-green-50 text-green-600 rounded-xl shadow-xs border border-green-200 transition-opacity duration-300">
                {{ session('success') }}
            </div>
        @endif

        <!-- Error Flash Message Banner -->
        @if(session('error'))
            <div class="rounded-2xl bg-red-50 border border-red-200 text-red-800 px-5 py-4 shadow-xs">
                {{ session('error') }}
            </div>
        @endif

        <!-- Header & Navigation Section -->
        <div>
            <a href="{{ route('publication-director.publication-issues.journal', $journal) }}" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-900 mb-2 transition">
                ← Back to {{ $journal->title }} Issues
            </a>
            <h1 class="text-xl font-bold text-[#11244E]">Published Manuscripts</h1>
            <p class="text-xs text-gray-600 mt-0.5">
                {{ $journal->title }}, grouped by issue.
            </p>
        </div>

        @forelse($issues as $issue)
            <!-- Issues Table Section Wrapper -->
            <div class="space-y-4">
                <div class="border border-gray-200 rounded-2xl bg-white overflow-hidden shadow-xs">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-bold text-gray-900">{{ $issue->label() }}</h2>
                            <p class="text-xs text-gray-500">
                                Published {{ $issue->published_at ? \Carbon\Carbon::parse($issue->published_at)->format('M d, Y') : '—' }}
                                · {{ $issue->manuscripts->count() }} manuscript(s)
                            </p>
                        </div>
                    </div>

                    <table class="w-full divide-y divide-gray-100 border-collapse table-auto">
                        <thead>
                            <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-wider bg-white">
                                <th class="px-6 py-3 text-center border-r border-gray-100">Manuscript</th>
                                <th class="px-6 py-3 text-center border-r border-gray-100">DOI</th>
                                <th class="px-6 py-3 text-center border-r border-gray-100">License</th>
                                <th class="px-6 py-3 text-center border-r border-gray-100">Page</th>
                                <th class="px-6 py-3 text-center border-r border-gray-100">Published</th>
                                <th class="px-6 py-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-100 text-xs">
                            @forelse($issue->manuscripts as $manuscript)
                                @php $finalProofFile = $manuscript->getLatestFile('final_proof'); @endphp
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4 text-center border-r border-gray-100">
                                        <span class="font-semibold text-gray-900 font-mono">{{ $manuscript->reference_no }}</span>
                                        <span class="text-gray-500 block mt-0.5">{{ $manuscript->title }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-gray-500 font-mono text-center border-r border-gray-100">{{ $manuscript->doi ?? '—' }}</td>
                                    <td class="px-6 py-4 text-gray-500 font-mono text-center border-r border-gray-100">{{ $manuscript->license ?? '—' }}</td>
                                    <td class="px-6 py-4 text-gray-500 font-mono text-center border-r border-gray-100">
                                        @if($manuscript->starting_page && $manuscript->ending_page)
                                            {{ $manuscript->starting_page }}–{{ $manuscript->ending_page }}
                                        @else
                                            {{ $manuscript->starting_page ?? '—' }}
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-gray-500 font-mono text-center border-r border-gray-100">
                                        {{ $manuscript->published_at ? \Carbon\Carbon::parse($manuscript->published_at)->format('M d, Y') : '—' }}
                                    </td>
                                    <td class="px-6 py-4 font-medium text-center">
                                        <div class="inline-flex items-center justify-center gap-2">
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
                                            <button type="button" onclick="toggleCitation({{ $manuscript->id }})"
                                                class="border border-gray-200 text-gray-700 hover:bg-gray-100 px-3 py-1.5 rounded-xl font-semibold inline-flex items-center transition cursor-pointer">
                                                Cite
                                            </button>
                                            <a href="{{ route('publication-director.manuscripts.publication-details.edit', $manuscript) }}"
                                                class="border border-blue-200 text-blue-600 hover:bg-blue-50 px-3 py-1.5 rounded-xl font-semibold inline-flex items-center transition">
                                                View Details
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <tr id="citation-row-{{ $manuscript->id }}" class="hidden bg-gray-50">
                                    <td colspan="6" class="px-6 py-4">
                                        <div class="flex items-start justify-between gap-3">
                                            <p id="citation-text-{{ $manuscript->id }}" class="text-xs text-gray-600 leading-relaxed font-sans">
                                                {{ $manuscript->citation }}
                                            </p>
                                            <button type="button" onclick="copyCitation({{ $manuscript->id }}, this)"
                                                class="flex-shrink-0 border border-gray-200 bg-white text-[#11244E] hover:bg-gray-100 px-3 py-1 rounded-lg font-semibold transition cursor-pointer">
                                                Copy
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-xs text-gray-400">
                                        No manuscripts in this issue.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="border border-gray-200 rounded-2xl bg-white p-8 text-center text-xs text-gray-400 shadow-xs">
                No issues have been published under this journal yet.
            </div>
        @endforelse

    </div>

    <!-- JavaScript Functions for Citation and Notification handling -->
    <script>
        function toggleCitation(manuscriptId) {
            document.getElementById(`citation-row-${manuscriptId}`).classList.toggle('hidden');
        }

        function copyCitation(manuscriptId, button) {
            const text = document.getElementById(`citation-text-${manuscriptId}`).innerText;
            navigator.clipboard.writeText(text).then(function() {
                const original = button.innerText;
                button.innerText = 'Copied!';
                setTimeout(function() { button.innerText = original; }, 1200);
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            const notification = document.getElementById('successNotification');
            if (notification) {
                setTimeout(() => {
                    notification.style.opacity = '0';
                    setTimeout(() => { notification.style.display = 'none'; }, 300);
                }, 1500);
            }
        });
    </script>
</x-app-layout>