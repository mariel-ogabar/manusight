<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Editor Assignment') }} - {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full">
        
        <a href="{{ route('eic.journals.manuscripts', $manuscript->journal_id) }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>

        <div class="space-y-6">

            <!-- ================= EIC TRACKER COMPONENT ================= -->
            <x-eic-tracker :manuscript="$manuscript" :stage="$stage" />
            <!-- ================= END TRACKER ================= -->
         
            <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                <div class="border-b pb-3">
                    <h3 class="text-lg font-bold text-gray-900">Assign Section Editor</h3>
                    <p class="text-xs text-gray-500">Select an editor to manage the peer review process for this manuscript</p>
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
                    <div class="bg-emerald-50 border border-emerald-200 p-5 rounded-xl space-y-2">
                        <div class="flex items-center space-x-2 text-emerald-800 font-semibold text-sm">
                            <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span>Section Editor has already been assigned for this manuscript.</span>
                        </div>
                        <p class="text-xs text-emerald-700">Assigned Editor: <strong>{{ $manuscript->assignedEditor->name ?? ($manuscript->assignedEditor->first_name . ' ' . $manuscript->assignedEditor->last_name ?? 'N/A') }}</strong></p>
                    </div>

                    <div class="flex justify-between items-center pt-4">
                        <a href="{{ route('eic.journals.manuscripts', $manuscript->journal_id) }}" class="px-5 py-2.5 bg-gray-200 text-gray-700 rounded-xl text-sm font-bold hover:bg-gray-300 transition">
                            ← Back to Dashboard
                        </a>
                    </div>
                @else
                    @if($editors->isEmpty())
                        <div class="bg-amber-50 border border-amber-200 p-5 rounded-xl space-y-2">
                            <div class="flex items-center space-x-2 text-amber-800 font-semibold text-sm">
                                <svg class="w-5 h-5 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>No editors on this journal's staff roster yet.</span>
                            </div>
                            <p class="text-xs text-amber-700">
                                Add an editor to the roster from the
                                <a href="{{ route('eic.journals.staff.manage', $manuscript->journal) }}" class="underline font-medium">Manage Staff</a>
                                page before assigning one to this manuscript.
                            </p>
                        </div>

                        <div class="flex justify-between items-center pt-4">
                            <a href="{{ route('eic.journals.manuscripts', $manuscript->journal_id) }}" class="px-5 py-2.5 bg-gray-200 text-gray-700 rounded-xl text-sm font-bold hover:bg-gray-300 transition">
                                ← Back to Dashboard
                            </a>
                        </div>
                    @else
                        <form action="{{ route('eic.manuscripts.assign-editor', $manuscript) }}" method="POST" class="space-y-4">
                            @csrf

                            <div>
                                <label for="editor_id" class="block text-sm font-medium text-gray-700 mb-1">Section Editor *</label>
                                <select name="editor_id" id="editor_id" required class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500">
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

                            <div class="flex justify-between items-center pt-4">
                                <a href="{{ route('eic.journals.manuscripts', $manuscript->journal_id) }}" class="px-5 py-2.5 bg-gray-200 text-gray-700 rounded-xl text-sm font-bold hover:bg-gray-300 transition">
                                    ← Back to Dashboard
                                </a>

                                <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-bold shadow-md transition">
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