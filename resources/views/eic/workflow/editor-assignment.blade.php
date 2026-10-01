<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between font-sans text-xs">
            <div>
                <!-- Main Header Title -->
                <h2 class="text-xl font-bold text-[#11244E] leading-tight">
                    {{ __('Editor Assignment') }} - {{ $manuscript->reference_no }}
                </h2>
            </div>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 space-y-6 font-sans text-xs">
        
        <a href="{{ route('eic.journals.manuscripts', $manuscript->journal_id) }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>

        <div class="space-y-6">

            <!-- ================= EIC TRACKER COMPONENT ================= -->
            <x-eic-tracker :manuscript="$manuscript" :stage="$stage" />
            <!-- ================= END TRACKER ================= -->
         
            <div class="bg-white p-6 shadow-xs rounded-2xl border border-gray-200 border-l-4 border-l-[#11244E] space-y-4">
                <div class="border-b border-gray-100 pb-3">
                    <h3 class="text-lg font-bold text-gray-900">Assign Section Editor</h3>
                    <!-- Added period to the subtitle -->
                    <p class="text-xs font-normal text-gray-700 mt-0.5">Select an editor to manage the peer review process for this manuscript.</p>
                </div>

                @php
                    // $editors is passed in from EicDashboardController::show(),
                    // scoped to this journal's roster (journal_staff, role =
                    // editor) — no longer queried globally here.

                    $stagesOrder = [
                        'initial_assessment' => 1,
                        'agreement_confirmation' => 2,
                        'editor_assignment' => 3,
                        'final_editorial_decision' => 4,
                        'publication' => 5,
                        'final_publication_authorization' => 6,
                    ];
                    
                    $currentDbStage = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'initial_assessment') : ($manuscript->stage ?? 'initial_assessment');
                    $dbWeight = $stagesOrder[$currentDbStage] ?? 1;
                    $thisWeight = $stagesOrder['editor_assignment'] ?? 3;
                    $isCompleted = $dbWeight > $thisWeight;
                @endphp

                @if($isCompleted)
                    <div class="bg-emerald-50 border border-emerald-200 p-4 rounded-xl space-y-2">
                        <div class="flex items-center space-x-2 text-emerald-800 font-semibold text-xs">
                            <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span>Section Editor has already been assigned for this manuscript.</span>
                        </div>
                        <p class="text-xs font-normal text-emerald-700">Assigned Editor: <strong>{{ $manuscript->assignedEditor->name ?? ($manuscript->assignedEditor->first_name . ' ' . $manuscript->assignedEditor->last_name ?? 'N/A') }}</strong></p>
                    </div>

                    <!-- Removed the Back to Dashboard button container here -->
                @else
                    @if($editors->isEmpty())
                        <div class="bg-amber-50 border border-amber-200 p-4 rounded-xl space-y-2">
                            <div class="flex items-center space-x-2 text-amber-800 font-semibold text-xs">
                                <svg class="w-4 h-4 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>No editors on this journal's staff roster yet.</span>
                            </div>
                            <p class="text-xs font-normal text-amber-700">
                                Add an editor to the roster from the
                                <a href="{{ route('eic.journals.staff.manage', $manuscript->journal) }}" class="underline font-medium">Manage Staff</a>
                                page before assigning one to this manuscript.
                            </p>
                        </div>

                        <!-- Removed the Back to Dashboard button container here -->
                    @else
                        <form action="{{ route('eic.manuscripts.assign-editor', $manuscript) }}" method="POST" class="space-y-4">
                            @csrf

                            <div>
                                <label for="editor_id" class="block text-xs font-semibold text-gray-700 mb-1">Section Editor *</label>
                                <select name="editor_id" id="editor_id" required class="w-full border-gray-300 rounded-xl shadow-xs text-xs font-normal text-gray-700 focus:ring-[#11244E] focus:border-[#11244E]">
                                    <option value="">-- Select Editor --</option>
                                    @foreach($editors as $editor)
                                        <option value="{{ $editor->id }}" {{ $manuscript->assigned_editor_id == $editor->id ? 'selected' : '' }}>
                                            {{ $editor->name ?? ($editor->first_name . ' ' . $editor->last_name) }} ({{ $editor->email }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('editor_id')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex justify-end items-center pt-4">
                                <!-- Removed the Back to Dashboard button and aligned the submit button to the right -->
                                <button type="submit" class="px-4 py-2 bg-[#11244E] hover:bg-[#1E386B] text-white rounded-xl text-xs font-semibold shadow-xs transition">
                                    Assign Editor & Proceed
                                </button>
                            </div>
                        </form>
                    @endif
                @endif
            </div>

        </div>
    </div>
</x-app-layout>