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
            <a href="{{ route('publication-director.publication-issues.journal', $issue->journal) }}" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-900 mb-2 transition">
                ← Back to {{ $issue->journal->title }} Issues
            </a>
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wide mb-0.5">Manage Issue</p>
            <div class="flex items-center gap-3 flex-wrap">
                <h1 class="text-xl font-bold text-[#11244E]">{{ $issue->label() }}</h1>
                @if($issue->isDraft())
                    <span class="px-2.5 py-0.5 inline-flex text-[10px] font-bold bg-amber-100 text-amber-700 rounded-full uppercase">Draft</span>
                @elseif($issue->isLayoutInProgress())
                    <span class="px-2.5 py-0.5 inline-flex text-[10px] font-bold bg-sky-100 text-sky-700 rounded-full uppercase">Awaiting Layout</span>
                @else
                    <span class="px-2.5 py-0.5 inline-flex text-[10px] font-bold bg-violet-100 text-violet-700 rounded-full uppercase">Ready to Publish</span>
                @endif
            </div>
            <p class="text-xs text-gray-600 mt-0.5">{{ $issue->journal->title }}</p>
        </div>

        <!-- STATUS / ACTIONS Card -->
        <div class="bg-white rounded-2xl shadow-xs border border-gray-200 px-6 py-4 flex items-center justify-between flex-wrap gap-3">
            @if($issue->isDraft())
                <p class="text-xs text-gray-500">Attach manuscripts below, then send this issue to TWG for layout.</p>
                <form action="{{ route('publication-director.publication-issues.send-to-layout', $issue) }}" method="POST"
                    onsubmit="return confirm('Send {{ $issue->label() }} to TWG for layout? You won\'t be able to attach or remove manuscripts once it\'s in layout.');">
                    @csrf
                    <button type="submit"
                        class="inline-flex items-center px-4 py-2 bg-[#11244E] hover:bg-[#1E386B] text-white text-xs font-semibold rounded-xl transition shadow-xs cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                        @if($issue->manuscripts->isEmpty()) disabled title="Attach at least one manuscript first" @endif>
                        Send to Layout
                    </button>
                </form>
            @elseif($issue->isLayoutInProgress())
                <div class="flex items-center gap-2">
                    <span class="text-xs text-gray-500 italic">
                        Waiting on TWG Coordinator to approve the combined issue file.
                    </span>
                    @if($combinedFile)
                        <a href="{{ route('files.stream', $combinedFile->id) }}" target="_blank"
                            class="text-gray-400 hover:text-indigo-600 transition flex-shrink-0" title="Preview File">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                        </a>
                        <a href="{{ Storage::url($combinedFile->file_path) }}" download
                            class="text-gray-400 hover:text-gray-600 transition flex-shrink-0" title="Download File">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        </a>
                    @endif
                </div>
            @elseif($issue->isReadyToPublish())
                <div class="flex items-center gap-2 flex-wrap">
                    @if($combinedFile)
                        <a href="{{ route('files.stream', $combinedFile->id) }}" target="_blank"
                            class="inline-flex items-center gap-1.5 px-4 py-2 bg-white border border-gray-200 text-gray-700 hover:bg-gray-100 text-xs font-semibold rounded-xl transition shadow-xs cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            Preview File
                        </a>
                        <a href="{{ Storage::url($combinedFile->file_path) }}" download
                            class="inline-flex items-center px-3 py-2 bg-white border border-gray-200 text-gray-500 hover:bg-gray-100 rounded-xl transition shadow-xs cursor-pointer" title="Download File">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        </a>
                    @endif
                    <button type="button"
                        onclick="document.getElementById('reopen-modal-{{ $issue->id }}').classList.remove('hidden')"
                        class="inline-flex items-center px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 text-xs font-semibold rounded-xl transition shadow-xs cursor-pointer">
                        Reopen for Corrections
                    </button>
                    <button type="button"
                        onclick="document.getElementById('publish-modal-{{ $issue->id }}').classList.remove('hidden')"
                        class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl transition shadow-xs cursor-pointer">
                        Publish Issue
                    </button>
                </div>

                <!-- Reopen for Corrections modal -->
                <div id="reopen-modal-{{ $issue->id }}" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4 backdrop-blur-xs">
                    <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 max-w-md w-full p-6 space-y-4 font-sans text-xs">
                        <h3 class="text-sm font-bold text-gray-900">Reopen {{ $issue->label() }} for corrections?</h3>
                        <p class="text-xs text-gray-500 leading-relaxed">
                            This sends the issue back to the TWG Coordinator for a corrected combined file.
                            The current layout approval will be cleared and must be re-approved before you can publish again.
                        </p>
                        <form action="{{ route('publication-director.publication-issues.reopen-layout', $issue) }}" method="POST" class="space-y-4">
                            @csrf
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Reason</label>
                                <textarea name="reason" rows="3" required placeholder="Describe what needs fixing"
                                    class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]"></textarea>
                            </div>
                            <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
                                <button type="button"
                                    onclick="document.getElementById('reopen-modal-{{ $issue->id }}').classList.add('hidden')"
                                    class="inline-flex items-center px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 text-xs font-semibold rounded-xl transition shadow-xs cursor-pointer">
                                    Cancel
                                </button>
                                <button type="submit"
                                    class="inline-flex items-center px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-xl transition shadow-xs cursor-pointer">
                                    Reopen for Corrections
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Publish Issue modal -->
                <div id="publish-modal-{{ $issue->id }}" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4 backdrop-blur-xs">
                    <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 max-w-md w-full p-6 space-y-4 max-h-[85vh] overflow-y-auto font-sans text-xs">
                        <h3 class="text-sm font-bold text-gray-900">Publish {{ $issue->label() }}?</h3>
                        <p class="text-xs text-gray-500 leading-relaxed">
                            Page numbers will be assigned to all {{ $issue->manuscripts->count() }} manuscript(s) and this cannot be undone.
                        </p>
                        <form action="{{ route('publication-director.publication-issues.publish', $issue) }}" method="POST" class="space-y-4">
                            @csrf
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Publish date</label>
                                <input type="date" name="published_at" value="{{ now()->toDateString() }}"
                                    class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]">
                                <p class="text-[11px] text-gray-400 mt-1">Applied to every manuscript below unless overridden.</p>
                            </div>

                            <div class="space-y-2">
                                <label class="block text-xs font-semibold text-gray-700">Page range <span class="text-red-500">*</span> &amp; date override (optional)</label>
                                @foreach($issue->manuscripts as $manuscript)
                                    <div class="flex items-center gap-2">
                                        <span class="flex-1 text-[11px] text-gray-600 truncate font-mono">{{ $manuscript->reference_no }}</span>
                                        <input type="number" min="1" name="manuscript_pages[{{ $manuscript->id }}]" required
                                            placeholder="Start" value="{{ $manuscript->starting_page }}"
                                            class="w-16 rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]">
                                        <span class="text-[11px] text-gray-400">–</span>
                                        <input type="number" min="1" name="manuscript_pages_end[{{ $manuscript->id }}]"
                                            placeholder="End" value="{{ $manuscript->ending_page }}"
                                            class="w-16 rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]">
                                        <input type="date" name="manuscript_dates[{{ $manuscript->id }}]"
                                            class="rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]">
                                    </div>
                                @endforeach
                            </div>

                            <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
                                <button type="button"
                                    onclick="document.getElementById('publish-modal-{{ $issue->id }}').classList.add('hidden')"
                                    class="inline-flex items-center px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 text-xs font-semibold rounded-xl transition shadow-xs cursor-pointer">
                                    Cancel
                                </button>
                                <button type="submit"
                                    class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl transition shadow-xs cursor-pointer">
                                    Publish Issue
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>

        <!-- MANUSCRIPTS IN THIS ISSUE Card Wrapper -->
        <div class="space-y-4">
            <div class="border border-gray-200 rounded-2xl bg-white overflow-hidden shadow-xs">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-gray-900">Manuscripts in this issue</h2>
                        <p class="text-xs text-gray-500">{{ $issue->manuscripts->count() }} manuscript(s)</p>
                    </div>
                </div>

                @if($issue->isDraft() && $issue->manuscripts->count() > 1)
                    <form id="reorder-form-{{ $issue->id }}" action="{{ route('publication-director.publication-issues.reorder', $issue) }}" method="POST" class="hidden">
                        @csrf
                    </form>
                @endif

                <div id="manuscript-list-{{ $issue->id }}" class="divide-y divide-gray-100">
                    @forelse($issue->manuscripts as $manuscript)
                        @php $finalProofFile = $manuscript->getLatestFile('final_proof'); @endphp
                        <div class="px-6 py-3 flex items-center justify-between text-xs hover:bg-gray-50 transition" data-manuscript-id="{{ $manuscript->id }}">
                            <div class="flex items-center gap-2">
                                @if($issue->isDraft())
                                    <span class="drag-handle cursor-grab text-gray-300 hover:text-gray-500" title="Drag to reorder">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M7 4a1 1 0 11-2 0 1 1 0 012 0zM7 10a1 1 0 11-2 0 1 1 0 012 0zM7 16a1 1 0 11-2 0 1 1 0 012 0zM15 4a1 1 0 11-2 0 1 1 0 012 0zM15 10a1 1 0 11-2 0 1 1 0 012 0zM15 16a1 1 0 11-2 0 1 1 0 012 0z"/></svg>
                                    </span>
                                @endif
                                <div>
                                    <span class="font-semibold text-gray-900 font-mono">{{ $manuscript->reference_no }}</span>
                                    <span class="text-gray-500">— {{ $manuscript->title }}</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                @if($finalProofFile)
                                    <a href="{{ route('manuscripts.preview', [$manuscript->id, $finalProofFile->id]) }}?back={{ urlencode(route('publication-director.publication-issues.manage', $issue)) }}" target="_blank"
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
                                    class="border border-blue-200 text-blue-600 hover:bg-blue-50 px-3 py-1.5 rounded-xl font-semibold inline-flex items-center transition">
                                    View Details
                                </a>
                                @if($issue->isDraft())
                                    <form action="{{ route('publication-director.publication-issues.detach', [$issue, $manuscript]) }}" method="POST"
                                        onsubmit="return confirm('Remove {{ $manuscript->reference_no }} from this issue?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="border border-red-200 text-red-600 hover:bg-red-50 px-3 py-1.5 rounded-xl font-semibold inline-flex items-center transition cursor-pointer">Remove</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="px-6 py-8 text-center text-xs text-gray-400">
                            No manuscripts attached yet.
                        </div>
                    @endforelse
                </div>

                @if($issue->isDraft())
                    <div class="px-6 py-4 bg-gray-50/50 border-t border-gray-100">
                        @if($journalUnassigned->isEmpty())
                            <p class="text-xs text-gray-400 italic">No manuscripts in this journal are ready for publication right now.</p>
                        @else
                            <form action="{{ route('publication-director.publication-issues.attach', $issue) }}" method="POST" class="flex items-center gap-3 flex-wrap">
                                @csrf
                                <select name="manuscript_id" required class="flex-1 rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]">
                                    <option value="">Attach a ready manuscript…</option>
                                    @foreach($journalUnassigned as $candidate)
                                        <option value="{{ $candidate->id }}">{{ $candidate->reference_no }} — {{ $candidate->title }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="doi" placeholder="DOI (optional)"
                                    class="w-40 rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]">
                                <select name="license" class="w-36 rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]">
                                    <option value="">License (optional)</option>
                                    @foreach(\App\Http\Controllers\PublicationDirector\PublicationIssueController::LICENSES as $option)
                                        <option value="{{ $option }}">{{ $option }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="inline-flex items-center px-4 py-2 bg-[#11244E] hover:bg-[#1E386B] text-white text-xs font-semibold rounded-xl transition shadow-xs cursor-pointer">
                                    Attach
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
        </div>

    </div>

    <!-- JavaScript code for notifications and sortable items -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.2/Sortable.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const notification = document.getElementById('successNotification');
            if (notification) {
                setTimeout(() => {
                    notification.style.opacity = '0';
                    setTimeout(() => { notification.style.display = 'none'; }, 300);
                }, 1500);
            }
        });

        // Drag-and-drop reordering — only initialized when a matching
        // reorder-form exists (i.e. isDraft() && more than one manuscript,
        // per the Blade condition above).
        document.addEventListener('DOMContentLoaded', function() {
            const list = document.getElementById('manuscript-list-{{ $issue->id }}');
            const form = document.getElementById('reorder-form-{{ $issue->id }}');
            if (!list || !form) return;

            Sortable.create(list, {
                handle: '.drag-handle',
                animation: 150,
                onEnd: function() {
                    const ids = Array.from(list.querySelectorAll('[data-manuscript-id]'))
                        .map(el => el.dataset.manuscriptId);

                    fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ manuscript_ids: ids }),
                    }).then(function(response) {
                        if (!response.ok) {
                            alert('Could not save the new order — refreshing the page.');
                        }
                        window.location.reload();
                    }).catch(function() {
                        alert('Could not save the new order — refreshing the page.');
                        window.location.reload();
                    });
                }
            });
        });
    </script>
</x-app-layout>