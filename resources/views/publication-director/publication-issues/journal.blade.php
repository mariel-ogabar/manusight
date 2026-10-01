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

        <!-- Warning Flash Message Banner -->
        @if(session('warning'))
            <div class="rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 px-5 py-4 shadow-xs">
                {{ session('warning') }}
            </div>
        @endif

        <!-- Validation Errors Banner -->
        @if($errors->any())
            <div class="rounded-2xl bg-red-50 border border-red-200 text-red-800 px-5 py-4 shadow-xs">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Header & Navigation Section -->
        <div>
            <a href="{{ route('publication-director.publication-issues.index') }}" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-900 mb-2 transition">
                ← Back to Publication Issues
            </a>
            <h1 class="text-xl font-bold text-[#11244E]">{{ $journal->title }}</h1>
            <p class="text-xs text-gray-600 mt-0.5">
                Assemble ready-for-publication manuscripts into volume/issue batches and publish them together.
            </p>
        </div>

        <!-- Flow Guide Banner Card with Dividers -->
        <div class="bg-white rounded-2xl shadow-xs border border-gray-200 p-6 space-y-4">
            <h3 class="text-[11px] font-bold text-gray-400 uppercase tracking-wider pb-3 border-b border-gray-100">How an issue moves from draft to published</h3>
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 sm:gap-6 divide-y sm:divide-y-0 sm:divide-x divide-gray-100">
                <div class="flex items-start gap-2 pt-3 sm:pt-0 sm:px-3 first:sm:pl-0 last:sm:pr-0">
                    <span class="flex-shrink-0 w-5 h-5 rounded-full bg-amber-100 text-amber-700 text-[10px] font-bold flex items-center justify-center">1</span>
                    <div>
                        <p class="text-xs font-bold text-gray-900">Draft</p>
                        <p class="text-[11px] text-gray-500 leading-snug">Attach manuscripts below, then open the issue and click <span class="font-semibold text-gray-700">Send to Layout</span>.</p>
                    </div>
                </div>
                <div class="flex items-start gap-2 pt-3 sm:pt-0 sm:px-3 first:sm:pl-0 last:sm:pr-0">
                    <span class="flex-shrink-0 w-5 h-5 rounded-full bg-sky-100 text-sky-700 text-[10px] font-bold flex items-center justify-center">2</span>
                    <div>
                        <p class="text-xs font-bold text-gray-900">Awaiting Layout</p>
                        <p class="text-[11px] text-gray-500 leading-snug">TWG combines &amp; approves the issue file. Nothing to click here yet.</p>
                    </div>
                </div>
                <div class="flex items-start gap-2 pt-3 sm:pt-0 sm:px-3 first:sm:pl-0 last:sm:pr-0">
                    <span class="flex-shrink-0 w-5 h-5 rounded-full bg-violet-100 text-violet-700 text-[10px] font-bold flex items-center justify-center">3</span>
                    <div>
                        <p class="text-xs font-bold text-gray-900">Ready to Publish</p>
                        <p class="text-[11px] text-gray-500 leading-snug">Open the issue and click <span class="font-semibold text-gray-700">Publish Issue</span>, or <span class="font-semibold text-gray-700">Reopen for Corrections</span> to send it back.</p>
                    </div>
                </div>
                <div class="flex items-start gap-2 pt-3 sm:pt-0 sm:px-3 first:sm:pl-0 last:sm:pr-0">
                    <span class="flex-shrink-0 w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-bold flex items-center justify-center">4</span>
                    <div>
                        <p class="text-xs font-bold text-gray-900">Published</p>
                        <p class="text-[11px] text-gray-500 leading-snug">Live with page numbers &amp; DOIs assigned. Nothing more to do.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Issues Table Section Wrapper -->
        <div class="space-y-4">
            <div class="border border-gray-200 rounded-2xl bg-white overflow-hidden shadow-xs">
                <!-- Header with Title, Subtitle, and Right-Aligned New Issue Button -->
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-gray-900">Issues</h2>
                        <p class="text-xs text-gray-500">
                            {{ $journalUnassigned->count() }} manuscript(s) ready for publication, not yet in an issue
                        </p>
                    </div>
                    <div class="flex items-center">
                        <button type="button" onclick="openCreateModal({{ $journal->id }}, '{{ addslashes($journal->title) }}')" class="inline-flex items-center justify-center gap-1.5 bg-[#11244E] hover:bg-[#1E386B] text-white px-4 py-2 rounded-xl text-xs font-bold shadow-md transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                            </svg>
                            New Issue
                        </button>
                    </div>
                </div>

                <table class="w-full divide-y divide-gray-100 border-collapse table-auto">
                    <thead>
                        <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-wider bg-white">
                            <th class="px-6 py-3 text-center border-r border-gray-100">Issue</th>
                            <th class="px-6 py-3 text-center border-r border-gray-100">Status</th>
                            <th class="px-6 py-3 text-center border-r border-gray-100">Manuscripts</th>
                            <th class="px-6 py-3 text-center border-r border-gray-100">Published</th>
                            <th class="px-6 py-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100 text-xs">
                        @forelse($journal->publicationIssues as $issue)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4 font-semibold text-gray-900 text-center border-r border-gray-100">{{ $issue->label() }}</td>
                                <td class="px-6 py-4 text-center border-r border-gray-100">
                                    @if($issue->isDraft())
                                        <span class="px-2.5 py-0.5 inline-flex text-[10px] font-bold bg-amber-100 text-amber-700 rounded-full uppercase">Draft</span>
                                    @elseif($issue->isLayoutInProgress())
                                        <span class="px-2.5 py-0.5 inline-flex text-[10px] font-bold bg-sky-100 text-sky-700 rounded-full uppercase">Awaiting Layout</span>
                                    @elseif($issue->isReadyToPublish())
                                        <span class="px-2.5 py-0.5 inline-flex text-[10px] font-bold bg-violet-100 text-violet-700 rounded-full uppercase">Ready to Publish</span>
                                    @else
                                        <span class="px-2.5 py-0.5 inline-flex text-[10px] font-bold bg-emerald-100 text-emerald-700 rounded-full uppercase">Published</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-gray-500 font-mono text-center border-r border-gray-100">{{ $issue->manuscripts->count() }}</td>
                                <td class="px-6 py-4 text-gray-500 font-mono text-center border-r border-gray-100">
                                    {{ $issue->published_at ? \Carbon\Carbon::parse($issue->published_at)->format('M d, Y') : '—' }}
                                </td>
                                <td class="px-6 py-4 font-medium text-center">
                                    <div class="inline-flex items-center justify-center gap-2">
                                        <a href="{{ route('publication-director.publication-issues.show', $issue) }}"
                                            class="border border-gray-200 text-gray-700 hover:bg-gray-100 px-3 py-1.5 rounded-xl font-semibold inline-flex items-center transition">
                                            View
                                        </a>

                                        @if(!$issue->isPublished())
                                            <a href="{{ route('publication-director.publication-issues.manage', $issue) }}"
                                                class="border border-blue-200 text-blue-600 hover:bg-blue-50 px-3 py-1.5 rounded-xl font-semibold inline-flex items-center transition">
                                                Manage &amp; Send to Layout
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-gray-500">No issues created yet for this journal.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <!-- Ready for Publication Queue Section -->
                <div class="border-t border-gray-100 p-6 space-y-3 bg-gray-50/50">
                    <div>
                        <h3 class="font-bold text-gray-900 text-sm">Ready for Publication</h3>
                        <p class="text-xs text-gray-500">Not yet attached to any issue.</p>
                    </div>
                    <div class="border border-gray-200 rounded-2xl bg-white overflow-hidden divide-y divide-gray-100 shadow-xs">
                        @forelse($journalUnassigned as $candidate)
                            @php $candidateFile = $candidate->getLatestFile('final_proof'); @endphp
                            <div class="px-6 py-3 text-xs flex items-center justify-between hover:bg-gray-50 transition">
                                <div>
                                    <span class="font-semibold text-gray-900 font-mono">{{ $candidate->reference_no }}</span>
                                    <span class="text-gray-500">— {{ $candidate->title }}</span>
                                </div>
                                <div class="flex items-center gap-3">
                                    @if($candidateFile)
                                        <a href="{{ route('manuscripts.preview', [$candidate->id, $candidateFile->id]) }}?back={{ urlencode(route('publication-director.publication-issues.journal', $journal)) }}" target="_blank"
                                            class="text-gray-400 hover:text-indigo-600 transition" title="Preview File">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </a>
                                        <a href="{{ Storage::url($candidateFile->file_path) }}" download
                                            class="text-gray-400 hover:text-gray-600 transition" title="Download File">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        </a>
                                    @endif
                                    <a href="{{ route('publication-director.manuscripts.publication-details.edit', $candidate) }}"
                                        class="border border-blue-200 text-blue-600 hover:bg-blue-50 px-3 py-1.5 rounded-xl font-semibold inline-flex items-center transition">
                                        View Details
                                    </a>
                                </div>
                            </div>
                        @empty
                            <div class="px-6 py-8 text-center text-xs text-gray-400">
                                Nothing waiting right now.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- Create Issue Modal -->
        <div id="createModal-{{ $journal->id }}" class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center hidden backdrop-blur-xs">
            <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 w-full max-w-sm mx-4 overflow-hidden transform transition-all font-sans text-xs">
                <form action="{{ route('publication-director.publication-issues.store') }}" method="POST" class="p-4 space-y-2">
                    @csrf
                    <input type="hidden" name="journal_id" value="{{ $journal->id }}">
                    <div class="pb-2 border-b border-gray-100">
                        <h3 class="text-sm font-bold text-[#11244E]">New Draft Issue</h3>
                        <p class="text-[11px] text-gray-500 truncate mt-0.5">{{ $journal->title }}</p>
                    </div>
                    <div class="pt-1">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Volume</label>
                        <input type="text" name="volume" required placeholder="e.g., 12" class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Issue Number</label>
                        <input type="text" name="issue_number" required placeholder="e.g., 3" class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]">
                    </div>
                    <div class="flex items-center justify-end gap-2.5 pt-2.5 border-t border-gray-100 mt-3">
                        <button type="button" onclick="closeCreateModal({{ $journal->id }})" class="inline-flex items-center px-3.5 py-1.5 bg-gray-200 hover:bg-gray-300 text-gray-700 text-xs font-semibold rounded-xl transition shadow-xs cursor-pointer">Cancel</button>
                        <button type="submit" class="inline-flex items-center px-3.5 py-1.5 bg-[#11244E] hover:bg-[#1E386B] text-white text-xs font-semibold rounded-xl transition shadow-xs cursor-pointer">Create Draft Issue</button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <!-- JavaScript Functions for Modal and Notification handling -->
    <script>
        function openCreateModal(journalId) {
            document.getElementById(`createModal-${journalId}`).classList.remove('hidden');
        }
        function closeCreateModal(journalId) {
            document.getElementById(`createModal-${journalId}`).classList.add('hidden');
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