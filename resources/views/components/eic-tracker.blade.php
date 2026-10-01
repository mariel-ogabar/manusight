@props(['manuscript', 'viewingStage' => null, 'stage' => null])

@php
    $currentDbStage = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'initial_assessment') : ($manuscript->stage ?? 'initial_assessment');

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

    $latestEicFeedback = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
    $isApproved = $latestEicFeedback && 
                  isset($latestEicFeedback->recommendation) && 
                  $latestEicFeedback->recommendation === 'approve';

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

    // 'twg_endorsement' (awaiting the EIC's endorse/send-back decision) and
    // 'production' (already endorsed, now tracking through TWG) are both
    // valid $stages keys on their own now — no folding needed. Each gets
    // its own bubble, and the active one is whichever the DB stage says.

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

<!-- Header -->
<div class="bg-white p-6 shadow sm:rounded-lg flex justify-between items-center mb-6">
    <div>
        <h3 class="text-xl font-bold text-gray-900">{{ $manuscript->title }}</h3>
        <p class="text-xs text-gray-500 mt-1">📄 {{ $manuscript->reference_no }}</p>
    </div>
    <div class="flex items-center gap-3">
        <button type="button" 
                onclick="document.getElementById('manuscript-modal-{{ $manuscript->id }}').classList.remove('hidden')"
                class="px-3 py-1.5 text-xs font-semibold text-[#11244E] bg-gray-50 border border-gray-200 rounded-lg hover:bg-gray-100 transition shadow-xs cursor-pointer flex items-center gap-1.5">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            View Details
        </button>
        <x-manuscript-details-modal :manuscript="$manuscript" />
      
        <x-timeline-estimation-modal :manuscript="$manuscript" />
      
        <span class="px-3 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800 uppercase">
            {{ ucfirst(str_replace('_', ' ', $currentDbStage)) }}
        </span>
    </div>
</div>

<!-- TRACKER -->
<div class="bg-white p-6 shadow sm:rounded-lg overflow-x-auto mb-6">
    <div class="flex items-center justify-between min-w-[1000px]">
        @foreach($stages as $key => $label)
            @php
                $index = array_search($key, $stagesKeys);
                $isPassedOrCurrent = $index <= $maxAllowedIndex;
                $isCurrent = ($key === $activeCurrentStage); 
            @endphp

            <div class="flex items-center space-x-2">
                @if($isPassedOrCurrent)
                    <a href="{{ route('eic.manuscripts.stage', [$manuscript->id, $key]) }}" class="flex flex-col items-center group">
                        <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm transition {{ $isCurrent ? 'bg-indigo-900 text-white ring-4 ring-indigo-100' : 'bg-emerald-600 text-white hover:bg-emerald-700' }}">
                            {{ $index + 1 }}
                        </div>
                        <span class="text-xs mt-1 text-center font-semibold {{ $isCurrent ? 'text-indigo-900 font-bold' : 'text-gray-700' }}">{{ $label }}</span>
                    </a>
                @else
                    <div class="flex flex-col items-center opacity-50 cursor-not-allowed">
                        <div class="w-10 h-10 rounded-full bg-gray-200 text-gray-500 flex items-center justify-center font-bold text-sm">
                            {{ $index + 1 }}
                        </div>
                        <span class="text-xs mt-1 text-center text-gray-400">{{ $label }}</span>
                    </div>
                @endif
                @if(!$loop->last)
                    <div class="w-12 h-0.5 {{ $index < $maxAllowedIndex ? 'bg-emerald-600' : 'bg-gray-200' }}"></div>
                @endif
            </div>
        @endforeach
    </div>
</div>