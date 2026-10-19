<x-app-layout>

    @php
        $isAcceptedForProduction = in_array($manuscript->stage, ['production']);
        $isPastRound = $round < ($manuscript->current_round ?? 1);
        $isDisabled = $isAcceptedForProduction || $isPastRound;
    @endphp

    <div class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto w-full font-sans text-xs space-y-6" x-data="{ 
        openInviteModal: {{ $errors->has('reviewer_ids') || $errors->has('review_type') || $errors->has('response_due_date') || $errors->has('review_due_date') || $errors->has('message') ? 'true' : 'false' }}, 
        openEditDeadlineModal: false, 
        openCancelReviewerModal: false, 
        selectedReviewer: { id: null, name: '', response_due: '', review_due: '' } 
    }">
        
        <!-- Back Link -->
        <div class="space-y-2 text-left">
            <a href="{{ route('editor.dashboard') }}" class="inline-flex items-center text-xs font-semibold text-gray-500 hover:text-[#11244E] transition-colors">
                ← Back to Dashboard
            </a>
        </div>

        <div class="space-y-6">

            <!-- ================= EDITOR TRACKER ================= -->
            <x-editor-tracker :manuscript="$manuscript" :viewingStage="$stage ?? null" />
            <!-- ================= END TRACKER ================= -->

            <x-round-tabs :manuscript="$manuscript" :stage="$stage" :round="$round" />

            <!-- Success Message -->
            @if(session('success'))
                <div class="p-4 bg-green-50 border border-green-200 rounded-2xl flex items-center space-x-3 text-green-800 text-xs font-semibold shadow-xs">
                    <svg class="w-5 h-5 text-green-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <!-- 1. REVIEW FILES SECTION -->
            <div class="bg-white p-6 shadow sm:rounded-2xl border border-gray-200 space-y-4 border-l-4 border-l-[#11244E]">
                <div class="border-b pb-3">
                    <h3 class="text-lg font-bold text-gray-900">Review Files</h3>
                    <p class="text-xs text-gray-500">Files selected and approved by the Editor-in-Chief for peer review.</p>
                </div>

                <div class="space-y-3 pt-2">
                    @forelse($manuscript->files->where('is_selected', true)->where('round_assigned', $round) as $file)
                        <div class="p-4 border border-gray-200/80 rounded-2xl flex items-center justify-between bg-white hover:bg-gray-50/50 transition">
                            <div class="flex items-center space-x-3">
                                <div class="text-gray-400 flex-shrink-0">
                                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                            d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center space-x-2">
                                        <span class="font-bold text-gray-900 text-xs break-all">
                                            {{ $file->original_name ?: basename($file->file_path) }}
                                        </span>
                                        <span class="px-2.5 py-0.5 text-[10px] font-bold bg-gray-100 text-gray-600 rounded-full uppercase">
                                            {{ str_replace('_', ' ', $file->file_type) }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-gray-400 font-medium mt-0.5 flex items-center space-x-2">
                                        <span>👤 {{ $manuscript->user->name ?? ($manuscript->user->first_name . ' ' . $manuscript->user->last_name) }}</span>
                                        <span>&bull;</span>
                                        <span>📅 Uploaded: {{ $file->created_at->format('n/j/Y') }}</span>
                                        <span>&bull;</span>
                                        <span>v{{ $file->version ?? 1 }}</span>
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center space-x-3 flex-shrink-0">
                                <a href="{{ route('manuscripts.preview', [$manuscript->id, $file->id]) }}" class="text-gray-400 hover:text-indigo-600 transition" title="Preview File">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </a>
                                
                                <a href="{{ Storage::url($file->file_path) }}" class="text-gray-400 hover:text-gray-600 transition" title="Download File">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                    </svg>
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-gray-400 font-medium bg-gray-50/50 rounded-2xl border border-dashed border-gray-200">
                            No review files assigned for Round {{ $round }}.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- 2. REVIEWERS TABLE SECTION -->
            <div class="bg-white p-6 shadow sm:rounded-2xl border border-gray-200 space-y-4 border-l-4 border-l-[#11244E] overflow-visible">
                <div class="flex items-center justify-between border-b pb-3">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">Assigned Reviewers</h3>
                        <p class="text-xs text-gray-500">List of reviewers invited or assigned to review this manuscript.</p>
                    </div>
                    <button @if(!$isDisabled) @click="openInviteModal = true" @endif 
                        type="button" 
                        {{ $isDisabled ? 'disabled' : '' }} 
                        class="px-6 py-2.5 bg-[#11244E] hover:bg-[#1E386B] text-white rounded-xl text-xs font-bold shadow transition flex items-center gap-1.5 cursor-pointer {{ $isDisabled ? 'opacity-50 cursor-not-allowed shadow-none' : '' }}">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Assign Reviewer</span>
                    </button>
                </div>

                <div class="overflow-visible relative border border-gray-200/80 rounded-2xl">
                    <table class="w-full border-collapse table-auto">
                        <thead>
                            <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-wider bg-white sticky top-0 z-10 shadow-sm">
                                <th class="pb-3 pt-3 px-4 text-center border-r border-gray-100 w-1/4">Reviewer</th>
                                <th class="pb-3 pt-3 px-4 text-center border-r border-gray-100 w-1/5">Response Due Date</th>
                                <th class="pb-3 pt-3 px-4 text-center border-r border-gray-100 w-1/5">Review Due Date</th>
                                <th class="pb-3 pt-3 px-4 text-center border-r border-gray-100 w-1/5">Status</th>
                                <th class="pb-3 pt-3 px-4 text-center w-28">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50 text-xs">
                            @forelse($manuscript->reviewers()->wherePivot('round', $round)->get() as $rev)
                                @php
                                    $revStatus = $rev->pivot->status ?? 'invited';
                                    $badgeColor = match($revStatus) {
                                        'in_progress' => 'bg-purple-100 text-purple-800',
                                        'completed', 'review_submitted' => 'bg-emerald-100 text-emerald-800',
                                        'declined' => 'bg-red-100 text-red-800',
                                        'cancelled' => 'bg-gray-100 text-gray-600',
                                        default => 'bg-orange-100 text-orange-800'
                                    };
                                    $badgeText = match($revStatus) {
                                        'in_progress' => 'In Progress',
                                        'completed', 'review_submitted' => 'Review Submitted',
                                        'declined' => 'Request Declined',
                                        'cancelled' => 'Cancelled',
                                        default => 'Invited'
                                    };
                                @endphp
                                <tr class="hover:bg-gray-50/50 transition">
                                    <td class="py-4 px-4 font-semibold text-gray-900 text-center border-r border-gray-100">
                                        {{ $rev->name ?? ($rev->first_name . ' ' . $rev->last_name) }}
                                        <span class="block text-[10px] text-gray-400 font-normal mt-0.5">{{ $rev->email }}</span>
                                    </td>
                                    
                                    <td class="py-4 px-4 text-gray-500 text-center border-r border-gray-100 font-medium">
                                        {{ $rev->pivot->response_due_date ? \Carbon\Carbon::parse($rev->pivot->response_due_date)->format('M j, Y') : 'N/A' }}
                                    </td>

                                    <td class="py-4 px-4 text-gray-500 text-center border-r border-gray-100 font-medium">
                                        {{ $rev->pivot->review_due_date ? \Carbon\Carbon::parse($rev->pivot->review_due_date)->format('M j, Y') : 'N/A' }}
                                    </td>

                                    <td class="py-4 px-4 text-center border-r border-gray-100">
                                        <span class="inline-block px-2.5 py-1 rounded-full font-semibold {{ $badgeColor }}">
                                            {{ $badgeText }}
                                        </span>
                                    </td>

                                    <td class="py-4 px-4 text-center relative" x-data="{ openMenu: false }">
                                        @if($revStatus !== 'cancelled')
                                            <button @click="openMenu = !openMenu" type="button" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg focus:outline-none cursor-pointer mx-auto">
                                                <svg class="w-5 h-5 mx-auto" fill="currentColor" viewBox="0 0 24 24"><path d="M12 8c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm0 2c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm0 6c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z"/></svg>
                                            </button>

                                            <div x-show="openMenu" @click.away="openMenu = false" style="display: none;" class="absolute right-0 top-10 w-44 bg-white rounded-2xl shadow-xl border border-gray-100 py-2 z-50 text-left">
                                                <button @click="openMenu = false; selectedReviewer = { id: {{ $rev->id }}, name: '{{ addslashes($rev->name ?? $rev->first_name . ' ' . $rev->last_name) }}', status: '{{ $revStatus }}', response_due: '{{ $rev->pivot->response_due_date }}', review_due: '{{ $rev->pivot->review_due_date }}' }; openEditDeadlineModal = true;" type="button" class="w-full text-left px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition cursor-pointer">
                                                    Edit Deadline
                                                </button>

                                                <button @click="openMenu = false; selectedReviewer = { id: {{ $rev->id }}, name: '{{ addslashes($rev->name ?? $rev->first_name . ' ' . $rev->last_name) }}', status: '{{ $revStatus }}' }; openCancelReviewerModal = true;" type="button" class="w-full text-left px-4 py-2 text-xs font-semibold text-red-600 hover:bg-red-50 transition cursor-pointer">
                                                    Cancel Reviewer
                                                </button>
                                            </div>
                                        @else
                                            <span class="text-xs text-gray-400 italic">Cancelled</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                        No reviewers assigned yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ================= REVIEW REQUEST MODAL ================= -->
            <div x-show="openInviteModal" class="fixed inset-0 z-50 bg-gray-900 bg-opacity-50 flex items-center justify-center p-4 pt-12 overflow-y-auto" style="display: none;" x-data="{ autoCancel: 'yes', searchReviewer: '', reviewerFilter: 'recommended' }">
                <div @click.away="openInviteModal = false" class="bg-white rounded-2xl max-w-7xl w-full shadow-2xl relative max-h-[92vh] flex flex-col my-auto overflow-hidden">
                    
                    <!-- Modal Header -->
                    <div class="px-6 py-3 border-b border-gray-100 shrink-0 relative">
                        <button @click="openInviteModal = false" class="absolute top-4 right-6 text-gray-400 hover:text-gray-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                        <h3 class="text-base font-bold text-gray-900">Review Request</h3>
                        <p class="text-[11px] text-gray-500">Send and manage review requests</p>
                    </div>

                    <!-- Modal Body -->
                    <form id="inviteReviewerForm" action="{{ route('editor.manuscripts.assign-reviewers', $manuscript) }}" method="POST" class="p-6 overflow-y-auto grid grid-cols-1 lg:grid-cols-2 gap-4 flex-1">
                        @csrf
                        <input type="hidden" name="round" value="{{ $round }}">

                        @if ($errors->any())
                            <div class="col-span-full p-4 bg-red-50 border border-red-200 rounded-xl text-red-700 text-xs font-medium space-y-1">
                                <p class="font-bold">Please fix the following errors before submitting:</p>
                                <ul class="list-disc list-inside space-y-0.5">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <!-- LEFT COLUMN: Select Reviewers List with Search Bar -->
                        <div class="flex flex-col space-y-2">
                            <div class="flex justify-between items-center">
                                <label class="block text-xs font-bold text-gray-800">Select Reviewers*</label>
                            </div>

                            <!-- FILTER DROPDOWN AT SEARCH BAR CONTAINER -->
                            <div class="flex items-center space-x-2">
                                <!-- Dropdown Filter sa Kaliwa -->
                                <div class="w-1/4">
                                    <select x-model="reviewerFilter" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-xs py-2 font-semibold text-gray-700 bg-white cursor-pointer">
                                        <option value="recommended">Recommended</option>
                                        <option value="all">All</option>
                                        <option value="available">Available</option>
                                    </select>
                                </div>

                                <!-- Search Bar sa Kanan ng Dropdown -->
                                <div class="relative w-3/4">
                                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                    </span>
                                    <input type="text" x-model="searchReviewer" placeholder="Search by name or email..." class="w-full pl-9 pr-4 py-2 rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-xs">
                                </div>
                            </div>

                            <!-- Listahan ng Reviewers -->
                            <div class="flex-1 min-h-[330px] max-h-[450px] overflow-y-auto border border-gray-200 rounded-xl p-2.5 space-y-2 bg-gray-50">
                                @forelse($recommendedReviewers ?? [] as $reviewer)
                                    @php
                                        $revName = strtolower($reviewer->name ?? (($reviewer->first_name ?? '') . ' ' . ($reviewer->last_name ?? '')));
                                        $revEmail = strtolower($reviewer->email ?? '');
                                    @endphp
                                    <!-- Kung recommended, may kulay at mas litaw ang border ng card -->
                                    <div class="p-4 bg-white rounded-xl border {{ $reviewer->is_recommended ? 'border-indigo-400 ring-2 ring-indigo-50 shadow-sm' : 'border-gray-200' }} flex flex-col space-y-3 hover:bg-gray-50 transition"
                                        x-show="(
                                            (reviewerFilter === 'recommended' && {{ $reviewer->is_recommended ? 'true' : 'false' }}) ||
                                            (reviewerFilter === 'all') ||
                                            (reviewerFilter === 'available' && {{ $reviewer->is_available ? 'true' : 'false' }})
                                        ) && (
                                            searchReviewer === '' || '{{ $revName }}'.includes(searchReviewer.toLowerCase()) || '{{ $revEmail }}'.includes(searchReviewer.toLowerCase())
                                        )">
                                        
                                        <div class="flex items-start justify-between">
                                            <div class="flex items-start space-x-3">
                                                <input type="checkbox" name="reviewer_ids[]" value="{{ $reviewer->id }}" id="reviewer_{{ $reviewer->id }}"
                                                    {{ in_array($reviewer->id, $assignedReviewerIds) ? 'checked' : '' }}
                                                    class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500 mt-1">
                                                <div>
                                                    <!-- Name & Email Address -->
                                                    <label for="reviewer_{{ $reviewer->id }}" class="text-sm font-bold text-gray-900 cursor-pointer block">
                                                        {{ $reviewer->name ?? (($reviewer->first_name ?? '') . ' ' . ($reviewer->last_name ?? '')) }}
                                                    </label>
                                                    <span class="block text-xs text-gray-500">{{ $reviewer->email ?? '' }}</span>

                                                    <!-- Subject Areas (Separate Pills) -->
                                                    <div class="flex flex-wrap gap-1.5 mt-2">
                                                        @forelse($reviewer->subject_areas_list ?? [] as $subj)
                                                            <span class="px-2 py-0.5 text-[10px] font-medium bg-gray-100 text-gray-700 rounded-md border border-gray-200">
                                                                {{ $subj }}
                                                            </span>
                                                        @empty
                                                            <span class="text-[10px] text-gray-400 italic">No subject areas listed</span>
                                                        @endforelse
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="flex flex-col items-end space-y-1.5">
                                                <div class="flex items-center space-x-1.5">
                                                    @if($reviewer->is_recommended)
                                                        <span class="text-[11px] px-2 py-0.5 bg-indigo-50 text-indigo-700 font-bold rounded-md border border-indigo-200">
                                                            Recommended
                                                        </span>
                                                    @endif

                                                    @if($reviewer->is_available)
                                                        <span class="text-xs px-2.5 py-1 bg-emerald-50 text-emerald-700 font-semibold rounded-md border border-emerald-200">
                                                            Available
                                                        </span>
                                                    @else
                                                        <span class="text-xs px-2.5 py-1 bg-amber-50 text-amber-700 font-semibold rounded-md border border-amber-200">
                                                            Not Available
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Metrics Row -->
                                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-3 border-t border-gray-100 text-center">
                                            <div class="bg-gray-50 p-2 rounded-lg">
                                                <div class="text-xs font-bold text-gray-900">{{ $reviewer->active_workload ?? 0 }} / {{ $reviewer->max_capacity ?? 3 }}</div>
                                                <div class="text-[10px] text-gray-500 font-medium">Active / Workload</div>
                                            </div>
                                            <div class="bg-gray-50 p-2 rounded-lg">
                                                <div class="text-xs font-bold text-emerald-600">{{ $reviewer->completed_reviews_count ?? 0 }}</div>
                                                <div class="text-[10px] text-gray-500 font-medium">Reviews Completed</div>
                                            </div>
                                            <div class="bg-gray-50 p-2 rounded-lg">
                                                <div class="text-xs font-bold text-red-600">{{ $reviewer->declined_reviews_count ?? 0 }}</div>
                                                <div class="text-[10px] text-gray-500 font-medium">Requests Declined</div>
                                            </div>
                                            <div class="bg-gray-50 p-2 rounded-lg">
                                                <div class="text-xs font-bold text-gray-600">{{ $reviewer->cancelled_reviews_count ?? 0 }}</div>
                                                <div class="text-[10px] text-gray-500 font-medium">Requests Cancelled</div>
                                            </div>
                                        </div>

                                    </div>
                                @empty
                                    <div class="p-6 text-center text-sm text-gray-500">
                                        No reviewers registered in the system.
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        <!-- RIGHT COLUMN: Review Type, Dates, and Message -->
                        <div class="space-y-3 flex flex-col justify-between">
                            <div class="space-y-3">
                                
                                <!-- 🟢 REVIEWER LIMIT QUESTION -->
                                <!--
                                <div class="bg-gray-50 p-4 rounded-xl border border-gray-200 space-y-3">
                                    <label class="block text-xs font-bold text-gray-800">
                                        Do you want to impose a reviewer limit and ensure that any additional requests are automatically canceled?
                                    </label>
                                    <div class="flex items-center space-x-6">
                                        <label class="flex items-center space-x-2 cursor-pointer text-xs font-semibold text-gray-700">
                                            <input type="radio" name="enable_limit" value="yes" x-model="autoCancel" class="text-indigo-600 focus:ring-indigo-500">
                                            <span>Yes</span>
                                        </label>
                                        <label class="flex items-center space-x-2 cursor-pointer text-xs font-semibold text-gray-700">
                                            <input type="radio" name="enable_limit" value="no" x-model="autoCancel" class="text-indigo-600 focus:ring-indigo-500">
                                            <span>No</span>
                                        </label>
                                    </div>
                                </div>
                                -->

                                <!-- Review Type Selection -->
                                <div>
                                    <label class="block text-[11px] font-bold text-gray-700 uppercase mb-1">Review Type *</label>
                                    <select name="review_type" required class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-xs py-2">
                                        <option value="">Select Review Type</option>
                                        <option value="Single Blind Review">Single Blind Review</option>
                                        <option value="Double Blind Review">Double Blind Review</option>
                                        <option value="Open">Open</option>
                                    </select>
                                </div>

                                <!-- 🟢 REVIEWERS LIMIT INPUT -->
                                <!--
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Reviewers Limit *</label>
                                    <input type="number" name="reviewers_limit" min="1" value="2"
                                        :disabled="autoCancel === 'no'"
                                        :class="autoCancel === 'no' ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'bg-white text-gray-900'"
                                        class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                </div>
                                -->

                                <!-- Dates Grid -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-bold text-gray-700 uppercase mb-1">Response Due Date *</label>
                                        <input type="date" name="response_due_date" required class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-xs py-2">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-gray-700 uppercase mb-1">Review Due Date *</label>
                                        <input type="date" name="review_due_date" required class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-xs py-2">
                                    </div>
                                </div>

                                <!-- Message -->
                                <div>
                                    <label class="block text-[11px] font-bold text-gray-700 uppercase mb-1">Message *</label>
                                    <textarea name="message" rows="15" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-xs" placeholder="Enter your message to the reviewer..."></textarea>
                                </div>
                            </div>
                        </div>
                    </form>

                    <!-- Modal Footer -->
                    <div class="px-6 py-3 border-t border-gray-100 bg-gray-50 flex justify-end space-x-3 shrink-0">
                        <button @click="openInviteModal = false" type="button" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-300 transition">
                            Cancel
                        </button>
                        <button type="submit" form="inviteReviewerForm" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md transition">
                            Assign Reviewer
                        </button>
                    </div>

                </div>
            </div>
            <!-- ================= END MODAL ================= -->

            <!-- ================= EDIT DEADLINE MODAL ================= -->
            <div x-show="openEditDeadlineModal" class="fixed inset-0 z-50 bg-gray-900 bg-opacity-50 flex items-center justify-center p-4 pt-12 overflow-y-auto backdrop-blur-sm" style="display: none;">
                <div @click.away="openEditDeadlineModal = false" class="bg-white rounded-2xl max-w-md w-full shadow-2xl relative flex flex-col my-auto overflow-hidden">
                    <div class="px-6 pt-4 pb-3 mx-6 border-b border-gray-100 shrink-0 relative flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-gray-900">Edit Review Deadline</h3>
                            <p class="text-[11px] text-gray-500 mt-0.5" x-text="'Update timeline for ' + selectedReviewer.name"></p>
                        </div>
                        <button @click="openEditDeadlineModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <form :action="'{{ url('editor/manuscripts/' . $manuscript->id . '/reviewers') }}/' + selectedReviewer.id + '/deadline'" method="POST" class="px-6 py-3 space-y-2">
                        @csrf
                        <input type="hidden" name="round" value="{{ $round }}">

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Response Due Date *</label>
                            <input type="date" name="response_due_date" x-model="selectedReviewer.response_due" required class="w-full rounded-xl border-gray-200 shadow-xs focus:border-[#11244E] focus:ring-[#11244E] text-xs outline-none bg-white py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Review Due Date *</label>
                            <input type="date" name="review_due_date" x-model="selectedReviewer.review_due" required class="w-full rounded-xl border-gray-200 shadow-xs focus:border-[#11244E] focus:ring-[#11244E] text-xs outline-none bg-white py-2">
                        </div>

                        <div class="px-6 pb-3 pt-1 mx-[-1.5rem] bg-white flex justify-end space-x-2 shrink-0">
                            <button @click="openEditDeadlineModal = false" type="button" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 transition cursor-pointer">
                                Cancel
                            </button>
                            <button type="submit" class="px-5 py-2 bg-[#11244E] hover:bg-[#1E386B] text-white rounded-xl text-xs font-bold shadow transition flex items-center gap-1.5 cursor-pointer">
                                Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <!-- ================= END EDIT DEADLINE MODAL ================= -->

            <!-- ================= CANCEL REVIEWER MODAL ================= -->
            <div x-show="openCancelReviewerModal" class="fixed inset-0 z-50 bg-gray-900 bg-opacity-50 flex items-center justify-center p-4 pt-12 overflow-y-auto backdrop-blur-sm" style="display: none;">
                <div @click.away="openCancelReviewerModal = false" class="bg-white rounded-2xl max-w-lg w-full shadow-2xl relative flex flex-col my-auto overflow-hidden">
                    <div class="p-5 pb-3 mx-6 border-b border-gray-100 shrink-0 relative flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-gray-900">Cancel Reviewer</h3>
                        </div>
                        <button @click="openCancelReviewerModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <form :action="'{{ url('editor/manuscripts/' . $manuscript->id . '/reviewers') }}/' + selectedReviewer.id . '/cancel'" method="POST" class="p-6 space-y-3">
                        @csrf
                        <input type="hidden" name="round" value="{{ $round }}">

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Reason for Canceling Reviewer *</label>
                            <textarea name="reason" rows="5" required class="w-full rounded-xl border-gray-200 shadow-xs focus:border-[#11244E] focus:ring-[#11244E] text-xs outline-none p-3 bg-white resize-none" placeholder="Enter Reason for Unassign Review..."></textarea>
                        </div>

                        <div class="flex justify-end space-x-2 pt-2">
                            <button @click="openCancelReviewerModal = false" type="button" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-50 transition cursor-pointer">
                                Cancel
                            </button>
                            <button type="submit" class="px-5 py-2 bg-red-600 hover:bg-red-700 text-white rounded-xl text-xs font-bold shadow transition flex items-center gap-1.5 cursor-pointer">
                                Cancel Reviewer
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <!-- ================= END CANCEL REVIEWER MODAL ================= -->
        </div>
    </div>
</x-app-layout>