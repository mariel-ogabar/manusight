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
            <a href="{{ route('publication-director.dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-2">
                ← Back to Dashboard
            </a>
            <h1 class="text-3xl font-bold text-[#11244E]">Publication Issues</h1>
            <p class="text-gray-500 mt-1 text-sm">
                Assemble ready-for-publication manuscripts into volume/issue batches and publish them together.
            </p>
        </div>

        @forelse($journals as $journal)
            @php
                $journalUnassigned = $unassigned->get($journal->id, collect());
            @endphp

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-8 overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">{{ $journal->title }}</h2>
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

                <div class="p-5 space-y-5">
                    <!-- READY FOR PUBLICATION QUEUE — always visible, independent of
                         whether any issue exists yet. Without this, a journal with zero
                         issues has no way to show the PD who's actually waiting; the
                         attach dropdown only renders inside a draft issue block below. -->
                    <div class="border border-gray-200 rounded-xl overflow-hidden">
                        <div class="px-4 py-3 bg-sky-50 border-b border-sky-100">
                            <h3 class="font-bold text-gray-900 text-sm">Ready for Publication</h3>
                            <p class="text-[11px] text-gray-500">Not yet attached to any issue.</p>
                        </div>
                        <div class="divide-y divide-gray-100">
                            @forelse($journalUnassigned as $candidate)
                                <div class="px-4 py-2.5 text-xs">
                                    <span class="font-semibold text-gray-900">{{ $candidate->reference_no }}</span>
                                    <span class="text-gray-500">— {{ $candidate->title }}</span>
                                </div>
                            @empty
                                <div class="px-4 py-4 text-center text-xs text-gray-400">
                                    Nothing waiting right now.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    @forelse($journal->publicationIssues as $issue)
                        <div class="border border-gray-200 rounded-xl overflow-hidden">
                            <div class="px-4 py-3 bg-gray-50 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-gray-900 text-sm">{{ $issue->label() }}</span>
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
                                @if($issue->isDraft())
                                    <form action="{{ route('publication-director.publication-issues.send-to-layout', $issue) }}" method="POST"
                                        onsubmit="return confirm('Send {{ $issue->label() }} to TWG for layout? You won\'t be able to attach or remove manuscripts once it\'s in layout.');">
                                        @csrf
                                        <button type="submit"
                                            class="px-3 py-1.5 text-xs font-semibold text-white bg-[#11244E] rounded-lg hover:bg-opacity-90 transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                                            @if($issue->manuscripts->isEmpty()) disabled title="Attach at least one manuscript first" @endif>
                                            Send to Layout
                                        </button>
                                    </form>
                                @elseif($issue->isLayoutInProgress())
                                    <span class="text-[11px] text-gray-500 italic">
                                        Waiting on TWG Coordinator to approve the combined issue file.
                                    </span>
                                @elseif($issue->isReadyToPublish())
                                    <form action="{{ route('publication-director.publication-issues.publish', $issue) }}" method="POST"
                                        onsubmit="return confirm('Publish {{ $issue->label() }} with {{ $issue->manuscripts->count() }} manuscript(s)? DOIs and page numbers will be assigned and this cannot be undone.');">
                                        @csrf
                                        <button type="submit"
                                            class="px-3 py-1.5 text-xs font-semibold text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 transition-colors cursor-pointer">
                                            Publish Issue
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[11px] text-gray-500">
                                        Published {{ \Carbon\Carbon::parse($issue->published_at)->format('M d, Y') }}
                                    </span>
                                @endif
                            </div>

                            <div class="divide-y divide-gray-100">
                                @forelse($issue->manuscripts as $manuscript)
                                    <div class="px-4 py-2.5 flex items-center justify-between text-xs">
                                        <div>
                                            <span class="font-semibold text-gray-900">{{ $manuscript->reference_no }}</span>
                                            <span class="text-gray-500">— {{ $manuscript->title }}</span>
                                            @if($issue->isPublished())
                                                <span class="text-gray-400 ml-2">
                                                    DOI: {{ $manuscript->doi ?? '—' }} · p.{{ $manuscript->starting_page ?? '—' }}
                                                </span>
                                            @endif
                                        </div>
                                        @if($issue->isDraft())
                                            <form action="{{ route('publication-director.publication-issues.detach', [$issue, $manuscript]) }}" method="POST"
                                                onsubmit="return confirm('Remove {{ $manuscript->reference_no }} from this issue?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-500 hover:text-red-700 font-semibold cursor-pointer">Remove</button>
                                            </form>
                                        @endif
                                    </div>
                                @empty
                                    <div class="px-4 py-4 text-center text-xs text-gray-400">
                                        No manuscripts attached yet.
                                    </div>
                                @endforelse
                            </div>

                            @if($issue->isDraft())
                                <div class="px-4 py-3 bg-gray-50 border-t border-gray-100">
                                    @if($journalUnassigned->isEmpty())
                                        <p class="text-xs text-gray-400 italic">No manuscripts in this journal are ready for publication right now.</p>
                                    @else
                                        <form action="{{ route('publication-director.publication-issues.attach', $issue) }}" method="POST" class="flex items-center gap-2">
                                            @csrf
                                            <select name="manuscript_id" required class="flex-1 text-xs border border-gray-200 rounded-lg px-2 py-1.5 focus:outline-none focus:ring-1 focus:ring-[#11244E]">
                                                <option value="">Attach a ready manuscript…</option>
                                                @foreach($journalUnassigned as $candidate)
                                                    <option value="{{ $candidate->id }}">{{ $candidate->reference_no }} — {{ $candidate->title }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="px-3 py-1.5 text-xs font-semibold text-white bg-[#11244E] rounded-lg hover:bg-opacity-90 cursor-pointer">
                                                Attach
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-gray-400 italic text-center py-4">No issues created yet for this journal.</p>
                    @endforelse
                </div>
            </div>

            <!-- CREATE ISSUE MODAL (one per journal) -->
            <div id="createModal-{{ $journal->id }}" class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center hidden backdrop-blur-xs">
                <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 w-full max-w-md mx-4 overflow-hidden">
                    <div class="px-6 pt-6 pb-4 border-b border-gray-100">
                        <h3 class="text-xl font-bold text-gray-900">New Draft Issue</h3>
                        <p class="text-xs text-gray-500 mt-0.5" id="createModalJournalName-{{ $journal->id }}">{{ $journal->title }}</p>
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
        @empty
            <p class="text-sm text-gray-400 italic text-center py-8">No journals found.</p>
        @endforelse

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