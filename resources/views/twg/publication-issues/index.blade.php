<x-app-layout>
    <!-- Main content container adhering to the layout design guide -->
    <div class="py-6 px-4 sm:px-6 max-w-[1200px] mx-auto w-full font-sans text-xs space-y-4">

        <!-- Success Notification Banner -->
        @if(session('success'))
            <div id="successNotification" class="p-4 bg-green-50 text-green-600 rounded-xl shadow-xs border border-green-200 relative mb-6 transition-opacity duration-300">
                {{ session('success') }}
            </div>
        @endif

        <!-- Error Notification Banner -->
        @if(session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl relative shadow-sm mb-6">
                {{ session('error') }}
            </div>
        @endif

        <!-- Validation Errors Banner -->
        @if($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl relative shadow-sm mb-6">
                <ul class="list-disc list-inside text-xs">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Header and Action Bar Section -->
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div>
                <a href="{{ route('twg.dashboard') }}" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-900 mb-2 transition">
                    ← Back to Dashboard
                </a>
                <h1 class="text-xl font-bold text-[#11244E]">Publication Issue Layout</h1>
                <p class="text-xs text-gray-600 mt-0.5">
                    Build the combined issue file — cover, table of contents, and merged pagination —
                    for issues the Publication Director has assembled and sent to layout.
                </p>
            </div>
        </div>

        @php
            $isCoordinator = auth()->user()->hasRole('twg_coordinator');
        @endphp

        <!-- Data Table Container & Structure -->
        <div class="border border-gray-200 rounded-2xl bg-white overflow-hidden shadow-xs">
            <table class="w-full divide-y divide-gray-100 border-collapse table-auto">
                <thead class="border-b border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-wider bg-white">
                    <tr>
                        <th class="px-6 py-3 text-center border-r border-gray-100">Journal</th>
                        <th class="px-6 py-3 text-center border-r border-gray-100">Issue</th>
                        <th class="px-6 py-3 text-center border-r border-gray-100">Status</th>
                        <th class="px-6 py-3 text-center border-r border-gray-100">Manuscripts</th>
                        <th class="px-6 py-3 text-center border-r border-gray-100">Typesetter</th>
                        <th class="px-6 py-3 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100 text-xs">
                    @forelse($issues as $issue)
                        <tr class="hover:bg-gray-50 transition cursor-pointer">
                            <td class="px-6 py-4 text-center border-r border-gray-100 text-gray-700">{{ $issue->journal?->title }}</td>
                            <td class="px-6 py-4 text-center border-r border-gray-100 font-semibold text-gray-900">{{ $issue->label() }}</td>
                            <td class="px-6 py-4 text-center border-r border-gray-100">
                                @if($issue->isReadyToPublish())
                                    <span class="px-2 py-0.5 text-[10px] font-bold bg-violet-100 text-violet-700 rounded-full uppercase">Ready to Publish</span>
                                @else
                                    <span class="px-2 py-0.5 text-[10px] font-bold bg-sky-100 text-sky-700 rounded-full uppercase">Awaiting Layout</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center border-r border-gray-100 text-gray-500 font-mono">{{ $issue->manuscripts->count() }}</td>
                            <td class="px-6 py-4 text-center border-r border-gray-100 text-gray-700">
                                @if($issue->issueTypesetter)
                                    {{ $issue->issueTypesetter->first_name }} {{ $issue->issueTypesetter->last_name }}
                                @else
                                    <span class="text-gray-400 italic">Unassigned</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                <button type="button" onclick="openIssueModal({{ $issue->id }})" class="border border-blue-200 text-blue-600 hover:bg-blue-50 px-3 py-1.5 rounded-xl font-semibold inline-flex items-center transition cursor-pointer">View</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-gray-500">
                                @if($isCoordinator)
                                    No issues currently awaiting layout for your journal.
                                @else
                                    You're not currently assigned to lay out any issue.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Issue Detail Modals -->
        @foreach($issues as $issue)
            @php
                $combinedFile = $issue->combinedFile();
                $isAssignedTypesetter = auth()->id() === $issue->assigned_issue_typesetter_id;
            @endphp
            <div id="issueModal-{{ $issue->id }}" class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center hidden backdrop-blur-xs">
                <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 w-full max-w-lg mx-4 overflow-hidden max-h-[85vh] flex flex-col">
                    <div class="px-6 pt-6 pb-4 border-b border-gray-100 flex items-center justify-between">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-xl font-bold text-gray-900">{{ $issue->label() }}</h3>
                                @if($issue->isReadyToPublish())
                                    <span class="px-2 py-0.5 text-[10px] font-bold bg-violet-100 text-violet-700 rounded-full uppercase">Ready to Publish</span>
                                @else
                                    <span class="px-2 py-0.5 text-[10px] font-bold bg-sky-100 text-sky-700 rounded-full uppercase">Awaiting Layout</span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-500 mt-0.5">{{ $issue->journal?->title }}</p>
                        </div>
                        <button type="button" onclick="closeIssueModal({{ $issue->id }})" class="text-gray-400 hover:text-gray-600 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="px-6 py-4 space-y-5 overflow-y-auto">
                        <!-- Manuscripts List -->
                        <div class="border border-gray-200 rounded-xl overflow-hidden">
                            <div class="divide-y divide-gray-100">
                                @foreach($issue->manuscripts as $manuscript)
                                    <div class="px-4 py-2.5 text-xs">
                                        <span class="font-semibold text-gray-900">{{ $manuscript->reference_no }}</span>
                                        <span class="text-gray-500">— {{ $manuscript->title }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Typesetter Assignment Section -->
                        <div class="border border-gray-200 rounded-xl p-4">
                            <h3 class="font-bold text-gray-900 text-sm mb-2">Typesetter</h3>

                            @if($issue->issueTypesetter)
                                <p class="text-xs text-gray-600">
                                    Assigned to <span class="font-semibold text-gray-900">{{ $issue->issueTypesetter->first_name }} {{ $issue->issueTypesetter->last_name }}</span>
                                </p>
                            @elseif($isCoordinator && $issue->isLayoutInProgress())
                                <form action="{{ route('twg.publication-issues.assign-typesetter', $issue) }}" method="POST" class="flex items-center gap-2">
                                    @csrf
                                    <select name="assigned_issue_typesetter_id" required class="flex-1 text-xs border border-gray-200 rounded-lg px-2 py-1.5 focus:outline-none focus:ring-1 focus:ring-[#11244E]">
                                        <option value="">Select a Typesetter…</option>
                                        @foreach($twgMembersByJournal[$issue->journal_id] ?? [] as $member)
                                            <option value="{{ $member->id }}">{{ $member->first_name }} {{ $member->last_name }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="px-3 py-1.5 text-xs font-semibold text-white bg-[#11244E] rounded-lg hover:bg-opacity-90 cursor-pointer">
                                        Assign
                                    </button>
                                </form>
                            @else
                                <p class="text-xs text-gray-400 italic">Not yet assigned.</p>
                            @endif
                        </div>

                        <!-- Combined Issue File Section -->
                        <div class="border border-gray-200 rounded-xl p-4">
                            <h3 class="font-bold text-gray-900 text-sm mb-2">Combined Issue File</h3>

                            @if($combinedFile)
                                <p class="text-xs text-gray-600 mb-3 flex items-center gap-2">
                                    <span class="font-semibold text-gray-900">{{ $combinedFile->original_name }}</span>
                                    <span class="text-gray-400">(v{{ $combinedFile->version }})</span>
                                    <a href="{{ route('files.stream', $combinedFile->id) }}" target="_blank"
                                        class="text-gray-400 hover:text-indigo-600 transition" title="Preview File">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                    </a>
                                    <a href="{{ Storage::url($combinedFile->file_path) }}" download
                                        class="text-gray-400 hover:text-gray-600 transition" title="Download File">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    </a>
                                </p>
                            @else
                                <p class="text-xs text-gray-400 italic mb-3">No file uploaded yet.</p>
                            @endif

                            @if($isAssignedTypesetter && $issue->isLayoutInProgress())
                                <form action="{{ route('twg.publication-issues.upload-layout', $issue) }}" method="POST" enctype="multipart/form-data" class="flex items-center gap-2">
                                    @csrf
                                    <input type="file" name="combined_file" accept="application/pdf" required
                                        class="flex-1 text-xs border border-gray-200 rounded-lg px-2 py-1.5 file:mr-3 file:py-1 file:px-2 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-gray-100 file:text-gray-700">
                                    <button type="submit" class="px-3 py-1.5 text-xs font-semibold text-white bg-[#11244E] rounded-lg hover:bg-opacity-90 cursor-pointer">
                                        Upload
                                    </button>
                                </form>
                            @endif

                            @if($isCoordinator && $issue->isLayoutInProgress())
                                <form action="{{ route('twg.publication-issues.approve-layout', $issue) }}" method="POST"
                                    class="mt-3"
                                    onsubmit="return confirm('Approve this layout? The Publication Director will be able to publish {{ $issue->label() }} once approved.');">
                                    @csrf
                                    <button type="submit"
                                        class="px-3 py-1.5 text-xs font-semibold text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                                        @if(!$combinedFile) disabled title="Upload the combined issue file first" @endif>
                                        Approve Layout
                                    </button>
                                </form>
                            @endif

                            @if($issue->isReadyToPublish())
                                <p class="text-xs text-emerald-700 mt-2">
                                    Approved {{ $issue->layout_approved_at?->format('M d, Y') }}
                                    by {{ $issue->layoutApprovedBy?->first_name }} {{ $issue->layoutApprovedBy?->last_name }}.
                                    Waiting on the Publication Director to publish.
                                </p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

    </div>

    <!-- Script handlers for modals and notifications -->
    <script>
        function openIssueModal(issueId) {
            document.getElementById(`issueModal-${issueId}`).classList.remove('hidden');
        }
        function closeIssueModal(issueId) {
            document.getElementById(`issueModal-${issueId}`).classList.add('hidden');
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