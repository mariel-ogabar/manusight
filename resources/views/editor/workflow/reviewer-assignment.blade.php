<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Assign Reviewers') }} - {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    @php
        $isAcceptedForProduction = in_array($manuscript->stage, ['production']);
        $isPastRound = $round < ($manuscript->current_round ?? 1);
        $isDisabled = $isAcceptedForProduction || $isPastRound;
    @endphp

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full" x-data="{ openInviteModal: false }">
        
        <a href="{{ route('editor.dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>

        <div class="space-y-6">

            <!-- ================= EDITOR TRACKER ================= -->
            <x-editor-tracker :manuscript="$manuscript" :viewingStage="$stage ?? null" />
            <!-- ================= END TRACKER ================= -->

            <x-round-tabs :manuscript="$manuscript" :stage="$stage" :round="$round" />

            <!-- Success Message -->
            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm">
                    {{ session('success') }}
                </div>
            @endif

            <!-- 1. REVIEW FILES SECTION -->
            <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                <div class="border-b pb-3">
                    <h3 class="text-lg font-bold text-gray-900">Review Files</h3>
                    <p class="text-xs text-gray-500">Files selected and approved by the Editor-in-Chief for peer review</p>
                </div>

                <div class="space-y-3">
                    @forelse($manuscript->files->where('is_selected', true)->where('round_assigned', $round) as $file)
                        <div class="p-4 border border-gray-200 rounded-lg flex items-center justify-between bg-gray-50/50">
                            <div class="flex items-center space-x-3">
                                <div class="text-blue-600">
                                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                            d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center space-x-2">
                                        <span class="font-semibold text-gray-900 text-sm break-all">
                                            {{ $file->original_name ?: basename($file->file_path) }}
                                        </span>
                                        <span class="px-2 py-0.5 text-[10px] font-bold bg-gray-200 text-gray-700 rounded uppercase">
                                            {{ str_replace('_', ' ', $file->file_type) }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-0.5 flex items-center space-x-2">
                                        <span>👤 {{ $manuscript->user->name ?? ($manuscript->user->first_name . ' ' . $manuscript->user->last_name) }}</span>
                                        <span>&bull;</span>
                                        <span>📅 {{ $file->created_at->format('n/j/Y') }}</span>
                                        <span>&bull;</span>
                                        <span>v{{ $file->version ?? 1 }}</span>
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center space-x-3">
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
                        <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed">
                            No review files assigned for Round {{ $round }}.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- 2. REVIEWERS TABLE SECTION -->
            <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                <div class="flex items-center justify-between border-b pb-3">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">Assigned Reviewers</h3>
                        <p class="text-xs text-gray-500">List of reviewers invited or assigned to review this manuscript</p>
                    </div>
                    <!-- DITO ILALAGAY ANG BUTTON NA MAGBUBUKAS NG MODAL -->
                    <button @if(!$isDisabled) @click="openInviteModal = true" @endif 
                        type="button" 
                        {{ $isDisabled ? 'disabled' : '' }} 
                        class="px-4 py-2 rounded-xl text-xs font-bold shadow-md transition flex items-center space-x-1.5 {{ $isDisabled ? 'bg-gray-200 text-gray-400 cursor-not-allowed shadow-none' : 'bg-indigo-600 hover:bg-indigo-700 text-white' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Assign Reviewer</span>
                    </button>
                </div>

                <div class="overflow-x-auto border border-gray-200 rounded-xl">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                            <tr>
                                <th class="px-6 py-3 text-left">Reviewer</th>
                                <th class="px-6 py-3 text-left">Reviewer Status</th>
                                <th class="px-6 py-3 text-left">Review Due</th>
                                <th class="px-6 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($manuscript->reviewers()->wherePivot('round', $round)->get() as $rev)
                                @php
                                    $revStatus = $rev->pivot->status ?? 'invited';
                                    $badgeColor = match($revStatus) {
                                        'in_progress' => 'bg-purple-50 text-purple-700 border-purple-200',
                                        'completed', 'review_submitted' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'declined' => 'bg-red-50 text-red-700 border-red-200',
                                        default => 'bg-yellow-50 text-yellow-700 border-yellow-200'
                                    };
                                    $badgeText = match($revStatus) {
                                        'in_progress' => 'In Progress',
                                        'completed', 'review_submitted' => 'Review Submitted',
                                        'declined' => 'Request Declined',
                                        default => 'Invited'
                                    };
                                @endphp
                                <tr>
                                    <td class="px-6 py-4 font-medium text-gray-900">
                                        {{ $rev->name ?? ($rev->first_name . ' ' . $rev->last_name) }}
                                        <span class="block text-xs text-gray-500">{{ $rev->email }}</span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="px-2.5 py-1 text-xs font-semibold rounded-md border {{ $badgeColor }}">
                                            {{ $badgeText }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-xs text-gray-600 font-medium">
                                        {{ $rev->pivot->review_due_date ? \Carbon\Carbon::parse($rev->pivot->review_due_date)->format('M j, Y') : 'N/A' }}
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <span class="text-xs text-gray-400">No actions</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-12 text-center text-sm text-gray-500">
                                        No reviewers assigned yet
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ================= REVIEW REQUEST MODAL ================= -->
            <div x-show="openInviteModal" class="fixed inset-0 z-50 bg-gray-900 bg-opacity-50 flex items-center justify-center p-4 pt-12 overflow-y-auto" style="display: none;">
                <div @click.away="openInviteModal = false" class="bg-white rounded-2xl max-w-4xl w-full shadow-2xl relative max-h-[85vh] flex flex-col my-auto overflow-hidden">
                    
                    <!-- Modal Header (Nakapirmi sa itaas) -->
                    <div class="p-6 pb-4 border-b border-gray-100 shrink-0 relative">
                        <button @click="openInviteModal = false" class="absolute top-6 right-6 text-gray-400 hover:text-gray-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                        <h3 class="text-lg font-bold text-gray-900">Review Request</h3>
                        <p class="text-xs text-gray-500">Send and manage review requests</p>
                    </div>

                    <!-- Modal Body (Dito lang mag-a-scroll) -->
                    <form id="inviteReviewerForm" action="{{ route('editor.manuscripts.assign-reviewers', $manuscript) }}" method="POST" class="p-6 overflow-y-auto space-y-6 flex-1">
                        @csrf
                        
                        <input type="hidden" name="round" value="{{ $round }}">
                        <!-- Select Reviewers -->
                        <div>
                            <div class="flex justify-between items-center mb-2">
                                <label class="block text-sm font-bold text-gray-800">Select Reviewers * (Recommended based on expertise)</label>
                                <a href="#" onclick="alert('Explore All Reviewers directory view')" class="text-xs text-indigo-600 hover:underline font-semibold">Explore All Reviewers</a>
                            </div>
                            <div class="max-h-60 overflow-y-auto border border-gray-200 rounded-xl p-3 space-y-2 bg-gray-50">
                                @forelse($recommendedReviewers ?? [] as $reviewer)
                                    <div class="p-3 bg-white rounded-xl border border-gray-200 flex items-center justify-between hover:bg-gray-50">
                                        <div class="flex items-center space-x-3">
                                            <input type="checkbox" name="reviewer_ids[]" value="{{ $reviewer->id }}" id="reviewer_{{ $reviewer->id }}"
                                                {{ in_array($reviewer->id, $assignedReviewerIds) ? 'checked' : '' }}
                                                class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                            <div>
                                                <div class="flex items-center space-x-2">
                                                    <label for="reviewer_{{ $reviewer->id }}" class="text-sm font-bold text-gray-900 cursor-pointer">
                                                        {{ $reviewer->name ?? (($reviewer->first_name ?? '') . ' ' . ($reviewer->last_name ?? '')) }}
                                                    </label>
                                                    @if(isset($reviewer->is_recommended) && $reviewer->is_recommended)
                                                        <span class="px-2 py-0.5 text-[10px] font-bold bg-emerald-100 text-emerald-800 rounded-md">
                                                            RECOMMENDED
                                                        </span>
                                                    @endif
                                                </div>
                                                <span class="block text-xs text-gray-500">{{ $reviewer->email ?? '' }}</span>
                                                <span class="block text-[11px] text-gray-500 mt-0.5">
                                                    Active Workload: <span class="font-medium text-gray-700">{{ $reviewer->active_workload ?? 0 }} active</span> 
                                                    &bull; Match Score: <span class="font-medium text-gray-700">{{ $reviewer->match_score ?? 0 }} keyword(s)</span>
                                                </span>
                                            </div>
                                        </div>
                                        <span class="text-xs px-2.5 py-1 bg-emerald-50 text-emerald-700 font-semibold rounded-md border border-emerald-200">
                                            Available
                                        </span>
                                    </div>
                                @empty
                                    <div class="p-6 text-center text-sm text-gray-500">
                                        No recommended reviewers available for this manuscript.
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        <!-- Review Type Selection -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Review Type *</label>
                                <select name="review_type" required class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                    <option value="">Select Review Type</option>
                                    <option value="Single Blind Review">Single Blind Review</option>
                                    <option value="Double Blind Review">Double Blind Review</option>
                                    <option value="Open">Open</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Reviewers Limit *</label>
                                <input type="number" name="reviewers_limit" value="2" min="1" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            </div>
                        </div>

                        <!-- Dates -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Response Due Date *</label>
                                <input type="date" name="response_due_date" required class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Review Due Date *</label>
                                <input type="date" name="review_due_date" required class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            </div>
                        </div>

                        <!-- Message -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Message *</label>
                            <textarea name="message" rows="3" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" placeholder="Enter your message to the reviewer..."></textarea>
                        </div>
                    </form>

                    <!-- Modal Footer (Nakapirmi sa ibaba, hiwalay sa scroll) -->
                    <div class="p-4 px-6 border-t border-gray-100 bg-gray-50 flex justify-end space-x-3 shrink-0">
                        <button @click="openInviteModal = false" type="button" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-xl text-sm font-bold hover:bg-gray-300 transition">
                            Cancel
                        </button>
                        <button type="submit" form="inviteReviewerForm" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-bold shadow-md transition">
                            Assign Reviewer
                        </button>
                    </div>

                </div>
            </div>
            <!-- ================= END MODAL ================= -->

        </div>
    </div>
</x-app-layout>