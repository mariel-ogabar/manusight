@props(['manuscript', 'viewingStage' => null, 'stage' => null])

@php
    // Retrieve the current stage from the database
    $currentDbStage = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'initial_assessment') : ($manuscript->stage ?? 'initial_assessment');

    // Define the main workflow stages for the EIC tracker
    $stages = [
        'initial_assessment'       => 'Initial Assessment',
        'agreement_confirmation'   => 'Agreement & Confirmation',
        'editor_assignment'        => 'Editor Assignment',
        'final_editorial_decision' => 'Final Editorial Decision',
        'twg_endorsement'          => 'TWG Endorsement',
        'production'               => 'Production',
        'publication'              => 'Publication',
    ];

    $stagesKeys = array_keys($stages);

    // Check if the EIC has approved the initial assessment
    $latestEicFeedback = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
    $isApproved = $latestEicFeedback &&
                  isset($latestEicFeedback->recommendation) &&
                  $latestEicFeedback->recommendation === 'approve';

    // Map the database stage to determine the effective stage and maximum progress index
    $effectiveStage = $currentDbStage;
    if ($effectiveStage === 'initial_assessment' && $isApproved) {
        $effectiveStage = 'agreement_confirmation';
    }
   
    if ($effectiveStage === 'peer_review') {
        $effectiveStage = $manuscript->assigned_editor_id ? 'final_editorial_decision' : 'editor_assignment';
    }

    if ($effectiveStage === 'revision' || request()->is('*/workflow/final_editorial_decision') || request()->routeIs('*.final-editorial-decision')) {
        $effectiveStage = 'final_editorial_decision';
    }

    $dbStageToMaxIndex = [
        'initial_assessment'       => 0,
        'agreement_confirmation'   => 1,
        'editor_assignment'        => 2,
        'peer_review'              => 3,
        'revision'                 => 3,
        'final_editorial_decision' => 3,
        'twg_endorsement'          => 4,
        'production'               => 5,
        'publication'              => 6,
    ];

    $maxAllowedIndex = $dbStageToMaxIndex[$effectiveStage] ?? 0;
    if ($manuscript->assigned_editor_id) {
        $maxAllowedIndex = max($maxAllowedIndex, 3);
    }
    if ($currentDbStage === 'twg_endorsement') {
        $maxAllowedIndex = max($maxAllowedIndex, 4);
    }
    if ($currentDbStage === 'production') {
        $maxAllowedIndex = max($maxAllowedIndex, 5);
    }

    $activeCurrentStage = $effectiveStage;
@endphp

<!-- Manuscript Header & Metadata Card with Timeline Estimation Modal -->
<div class="bg-white p-6 shadow sm:rounded-2xl border border-gray-200 mb-6 relative flex flex-col sm:flex-row sm:justify-between sm:items-start gap-4 font-sans text-xs">
   
    <!-- Left Side: Title and Metadata -->
    <div class="space-y-3">
        <div class="space-y-2">
            <h1 class="text-xl font-bold tracking-tight text-gray-900">{{ $manuscript->title ?? 'Untitled Manuscript' }}</h1>

            <div class="flex flex-wrap items-center gap-y-1.5 gap-x-4 text-gray-500 text-xs pt-1">
                <div class="inline-flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-gray-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span class="font-mono font-semibold text-gray-700">{{ $manuscript->reference_no }}</span>
                </div>

                <div class="inline-flex items-center gap-1">
                    <span class="text-gray-400">Category:</span>
                    <span class="font-medium text-gray-700">{{ $manuscript->journal->title ?? 'Unassigned' }}</span>
                </div>

                <div class="inline-flex items-center gap-1 text-blue-600 font-medium bg-blue-50 px-2 py-0.5 rounded-md border border-blue-100 capitalize">
                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    {{ ucfirst(str_replace('_', ' ', $currentDbStage)) }}
                </div>
            </div>

            <div class="flex items-center gap-4 text-gray-400 text-[11px] pt-0.5">
                <span>Submitted: {{ $manuscript->created_at->format('n/j/Y') }}</span>
                <span>•</span>
                <span>Updated: {{ $manuscript->updated_at->format('n/j/Y') }}</span>
            </div>
        </div>
    </div>

    <!-- Right Side: View Details Button, Modal, and Timeline Estimation Modal Component -->
    <div class="flex items-center gap-3 flex-wrap">
        <button type="button"
                onclick="document.getElementById('manuscript-modal-{{ $manuscript->id }}').classList.remove('hidden')"
                class="px-3 py-1.5 text-xs font-semibold text-[#11244E] bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition shadow-xs cursor-pointer inline-flex items-center gap-1.5">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            View Details
        </button>

        <div id="manuscript-modal-{{ $manuscript->id }}" class="fixed inset-0 z-[99] flex items-center justify-center bg-black/50 backdrop-blur-sm pt-16 pb-4 px-4 overflow-y-auto hidden">
            <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full max-h-[85vh] flex flex-col overflow-hidden animate-fade-in my-auto text-xs">
                <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 flex-shrink-0 bg-white">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-blue-50 text-[#11244E] flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        </div>
                        <div>
                            <h3 class="font-bold text-sm text-[#11244E]">Manuscript Information</h3>
                            <p class="text-[10px] text-gray-500">{{ $manuscript->reference_no }}</p>
                        </div>
                    </div>
                    <button type="button" onclick="document.getElementById('manuscript-modal-{{ $manuscript->id }}').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg hover:bg-gray-100 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div class="p-5 overflow-y-auto space-y-4 text-gray-600">
                    <div>
                        <h4 class="font-bold text-gray-900 mb-1">Title & Subtitle</h4>
                        <p class="text-gray-700">{{ $manuscript->title }}</p>
                        @if($manuscript->subtitle)
                            <p class="text-gray-500 text-[11px] mt-0.5">{{ $manuscript->subtitle }}</p>
                        @endif
                    </div>
                    <div>
                        <h4 class="font-bold text-gray-900 mb-1">Abstract</h4>
                        <p class="leading-relaxed text-gray-600">{{ $manuscript->abstract }}</p>
                    </div>
                    <div>
                        <h4 class="font-bold text-gray-900 mb-1">Subject Area</h4>
                        <p class="text-gray-700">{{ $manuscript->subjectArea->name ?? 'N/A' }}</p>
                    </div>
                    <div>
                        <h4 class="font-bold text-gray-900 mb-1">Keywords</h4>
                        <div class="flex flex-wrap gap-1 mt-1">
                            @if(is_array($manuscript->keywords))
                                @foreach($manuscript->keywords as $keyword)
                                    <span class="bg-blue-50 text-blue-700 border border-blue-200 px-2 py-0.5 rounded-full text-[10px] font-semibold">{{ $keyword }}</span>
                                @endforeach
                            @else
                                <span class="text-gray-500">N/A</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 flex justify-end flex-shrink-0">
                    <button type="button" onclick="document.getElementById('manuscript-modal-{{ $manuscript->id }}').classList.add('hidden')" class="px-5 py-2 bg-[#11244E] text-white rounded-xl text-xs font-bold hover:bg-[#1E386B] transition shadow-sm">
                        Close
                    </button>
                </div>
            </div>
        </div>

        <x-timeline-estimation-modal :manuscript="$manuscript" />
    </div>
</div>

<!-- Stepper Navigation -->
<div class="py-2 font-sans text-xs">
    <div class="flex items-center justify-between max-w-6xl mx-auto overflow-x-auto px-4">
        @foreach($stages as $key => $label)
            @php
                $index = array_search($key, $stagesKeys);
                $isPassedOrCurrent = $index <= $maxAllowedIndex;
                $isCurrent = ($key === $activeCurrentStage);
            @endphp

            @if($isPassedOrCurrent)
                <a href="{{ route('eic.manuscripts.stage', [$manuscript->id, $key]) }}" class="flex flex-col items-center group cursor-pointer">
                    <div class="w-8 h-8 rounded-full border {{ $isCurrent ? 'border-[#11244E] text-[#11244E] bg-white shadow-xs font-semibold' : 'border-emerald-600 bg-emerald-600 text-white font-semibold' }} flex items-center justify-center text-xs transition">
                        {{ $index + 1 }}
                    </div>
                    <span class="text-[11px] {{ $isCurrent ? 'font-bold text-[#11244E]' : 'font-semibold text-emerald-600' }} text-center max-w-[100px] leading-tight mt-1.5">
                        {{ $label }}
                    </span>
                </a>
            @else
                <div class="flex flex-col items-center opacity-60 cursor-not-allowed">
                    <div class="w-8 h-8 rounded-full border border-gray-300 text-gray-400 flex items-center justify-center font-semibold text-xs shadow-xs">
                        {{ $index + 1 }}
                    </div>
                    <span class="text-[11px] font-medium text-gray-400 text-center max-w-[100px] leading-tight mt-1.5">
                        {{ $label }}
                    </span>
                </div>
            @endif

            @if(!$loop->last)
                <div class="flex-1 h-[1px] {{ $index < $maxAllowedIndex ? 'bg-emerald-600' : 'bg-gray-200' }} mx-3 -mt-5"></div>
            @endif
        @endforeach
    </div>
</div>