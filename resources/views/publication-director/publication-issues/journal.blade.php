<x-app-layout>
    <div class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto w-full relative">

        @if(session('success'))
            <div id="successNotification" class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-xl relative shadow-sm mb-6 transition-opacity duration-300">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl relative shadow-sm mb-6">
                {{ session('error') }}
            </div>
        @endif

        @if(session('warning'))
            <div class="bg-amber-100 border border-amber-400 text-amber-800 px-4 py-3 rounded-xl relative shadow-sm mb-6">
                {{ session('warning') }}
            </div>
        @endif

        @if($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl relative shadow-sm mb-6">
                <ul class="list-disc list-inside text-xs">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Header -->
        <div class="mb-6 text-left">
            <a href="{{ route('publication-director.publication-issues.index') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-2">
                ← Back to Publication Issues
            </a>
            <h1 class="text-3xl font-bold text-[#11244E]">{{ $journal->title }}</h1>
            <p class="text-gray-500 mt-1 text-sm">
                Assemble ready-for-publication manuscripts into volume/issue batches and publish them together.
            </p>
        </div>

        <!-- FLOW GUIDE — purely informational, shows the 4 statuses an issue
             moves through and what to click at each one. Colors match the
             status badges below so it's easy to map a row to its stage. -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-6 px-5 py-4">
            <h3 class="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-3">How an issue moves from draft to published</h3>
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 sm:gap-3">
                <div class="flex items-start gap-2">
                    <span class="flex-shrink-0 w-5 h-5 rounded-full bg-amber-100 text-amber-700 text-[10px] font-bold flex items-center justify-center">1</span>
                    <div>
                        <p class="text-xs font-bold text-gray-900">Draft</p>
                        <p class="text-[11px] text-gray-500 leading-snug">Attach manuscripts below, then open the issue and click <span class="font-semibold text-gray-700">Send to Layout</span>.</p>
                    </div>
                </div>
                <div class="flex items-start gap-2">
                    <span class="flex-shrink-0 w-5 h-5 rounded-full bg-sky-100 text-sky-700 text-[10px] font-bold flex items-center justify-center">2</span>
                    <div>
                        <p class="text-xs font-bold text-gray-900">Awaiting Layout</p>
                        <p class="text-[11px] text-gray-500 leading-snug">TWG combines &amp; approves the issue file. Nothing to click here yet.</p>
                    </div>
                </div>
                <div class="flex items-start gap-2">
                    <span class="flex-shrink-0 w-5 h-5 rounded-full bg-violet-100 text-violet-700 text-[10px] font-bold flex items-center justify-center">3</span>
                    <div>
                        <p class="text-xs font-bold text-gray-900">Ready to Publish</p>
                        <p class="text-[11px] text-gray-500 leading-snug">Open the issue and click <span class="font-semibold text-gray-700">Publish Issue</span>, or <span class="font-semibold text-gray-700">Reopen for Corrections</span> to send it back.</p>
                    </div>
                </div>
                <div class="flex items-start gap-2">
                    <span class="flex-shrink-0 w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-bold flex items-center justify-center">4</span>
                    <div>
                        <p class="text-xs font-bold text-gray-900">Published</p>
                        <p class="text-[11px] text-gray-500 leading-snug">Live with page numbers &amp; DOIs assigned. Nothing more to do.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-8 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Issues</h2>
                    <p class="text-xs text-gray-500">
                        {{ $journalUnassigned->count() }} manuscript(s) ready for publication, not yet in an issue
                    </p>
                </div>
                <button type="button" onclick="openCreateModal({{ $journal->id }}, '{{ addslashes($journal->title) }}')"
                    class="inline-flex items-center px-3 py-2 bg-[#11244E] text-white rounded-lg text-xs font-semibold hover:bg-opacity-90 transition-colors shadow-sm cursor-pointer">
                    <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                    </svg>
                    New Issue
                </button>
            </div>

            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Issue</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Manuscripts</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Published</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($journal->publicationIssues as $issue)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900">{{ $issue->label() }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($issue->isDraft())
                                    <span class="px-2 py-0.5 text-[10px] font-bold bg-amber-100 text-amber-700 rounded-full uppercase">Draft</span>
                                @elseif($issue->isLayoutInProgress())
                                    <span class="px-2 py-0.5 text-[10px] font-bold bg-sky-100 text-sky-700 rounded-full uppercase">Awaiting Layout</span>
                                @elseif($issue->isReadyToPublish())
                                    <span class="px-2 py-0.5 text-[10px] font-bold bg-violet-100 text-violet-700 rounded-full uppercase">Ready to Publish</span>
                                @else
                                    <span class="px-2 py-0.5 text-[10px] font-bold bg-emerald-100 text-emerald-700 rounded-full uppercase">Published</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $issue->manuscripts->count() }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $issue->published_at ? \Carbon\Carbon::parse($issue->published_at)->format('M d, Y') : '—' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex items-center gap-2">
                                    {{-- Always available, on every issue regardless of status:
                                         navigates to the issue's own read-only page. --}}
                                    <a href="{{ route('publication-director.publication-issues.show', $issue) }}"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
                                        View
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </a>

                                    {{-- Only shown while the issue still needs work — hidden once
                                         it's published, since there's nothing left to manage. --}}
                                    @if(!$issue->isPublished())
                                        <a href="{{ route('publication-director.publication-issues.manage', $issue) }}"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-white bg-[#11244E] hover:bg-opacity-90 rounded-lg transition-colors">
                                            Manage &amp; Send to Layout
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-4 text-center text-gray-500">No issues created yet for this journal.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <!-- READY FOR PUBLICATION QUEUE — always visible, independent of
                 whether any issue exists yet, so the PD can see who's waiting
                 even before an issue table has any rows. -->
            <div class="border-t border-gray-100 px-5 py-4">
                <h3 class="font-bold text-gray-900 text-sm">Ready for Publication</h3>
                <p class="text-[11px] text-gray-500 mb-2">Not yet attached to any issue.</p>
                <div class="border border-gray-200 rounded-xl overflow-hidden divide-y divide-gray-100">
                    @forelse($journalUnassigned as $candidate)
                        @php $candidateFile = $candidate->getLatestFile('final_proof'); @endphp
                        <div class="px-4 py-2.5 text-xs flex items-center justify-between">
                            <div>
                                <span class="font-semibold text-gray-900">{{ $candidate->reference_no }}</span>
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
                                    class="text-[#11244E] font-semibold hover:underline">
                                    View Details
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="px-4 py-4 text-center text-xs text-gray-400">
                            Nothing waiting right now.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- CREATE ISSUE MODAL -->
        <div id="createModal-{{ $journal->id }}" class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center hidden backdrop-blur-xs">
            <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 w-full max-w-md mx-4 overflow-hidden">
                <div class="px-6 pt-6 pb-4 border-b border-gray-100">
                    <h3 class="text-xl font-bold text-gray-900">New Draft Issue</h3>
                    <p class="text-xs text-gray-500 mt-0.5">{{ $journal->title }}</p>
                </div>
                <form action="{{ route('publication-director.publication-issues.store') }}" method="POST" class="p-6 space-y-4">
                    @csrf
                    <input type="hidden" name="journal_id" value="{{ $journal->id }}">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Volume</label>
                        <input type="text" name="volume" required placeholder="e.g., 12" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-1 focus:ring-[#11244E]">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Issue Number</label>
                        <input type="text" name="issue_number" required placeholder="e.g., 3" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-1 focus:ring-[#11244E]">
                    </div>
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 mt-6">
                        <button type="button" onclick="closeCreateModal({{ $journal->id }})" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50 cursor-pointer">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-[#11244E] text-white rounded-lg text-sm font-medium hover:bg-opacity-90 shadow-sm cursor-pointer">Create Draft Issue</button>
                    </div>
                </form>
            </div>
        </div>

    </div>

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