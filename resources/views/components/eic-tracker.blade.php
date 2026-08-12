@props(['manuscript', 'viewingStage' => null])

@php
    $currentDbStage = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'initial_assessment') : ($manuscript->stage ?? 'initial_assessment');

    $stages = [
        'initial_assessment' => 'Initial Assessment',
        'agreement_confirmation' => 'Agreement & Confirmation',
        'editor_assignment' => 'Editor Assignment',
        'final_editorial_decision' => 'Final Editorial Decision',
        'twg_endorsement' => 'TWG Endorsement',
        'publication' => 'Publication',
    ];

    $stagesKeys = array_keys($stages);

    // ALAMIN KUNG APRUBADO NA BA NG EIC
    $latestEicFeedback = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
    $isApproved = $latestEicFeedback && $latestEicFeedback->recommendation === 'approve';

    // Kung aprubado na sa initial assessment, itaas ang effective stage para maging unlocked ang Agreement (Index 1)
    $effectiveDbStage = $currentDbStage;
    if ($effectiveDbStage === 'initial_assessment' && $isApproved) {
        $effectiveDbStage = 'agreement_confirmation';
    }

    $dbStageToMaxIndex = [
        'initial_assessment' => 0,
        'agreement_confirmation' => 1,
        'editor_assignment' => 2,
        'peer_review' => 3,
        'final_editorial_decision' => 3,
        'twg_endorsement' => 4,
        'revision' => 3,
        'production' => 4,
        'publication' => 5,
    ];

    $maxAllowedIndex = $dbStageToMaxIndex[$effectiveDbStage] ?? 0;

    $trueCurrentStage = 'initial_assessment';
    if ($currentDbStage === 'initial_assessment') {
        $trueCurrentStage = $isApproved ? 'agreement_confirmation' : 'initial_assessment';
    } elseif ($currentDbStage === 'peer_review') {
        $trueCurrentStage = $manuscript->assigned_editor_id ? 'final_editorial_decision' : 'editor_assignment';
    } else {
        $trueCurrentStage = $currentDbStage;
    }
    
    $activeCurrentStage = $trueCurrentStage;
    $stageVal = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'initial_assessment') : ($manuscript->stage ?? 'initial_assessment');
@endphp

<!-- Top Header & Metadata Info -->
<div class="bg-white p-6 shadow sm:rounded-lg flex justify-between items-center mb-6">
    <div>
        <h3 class="text-xl font-bold text-gray-900">{{ $manuscript->title }}</h3>
        <p class="text-xs text-gray-500 mt-1 flex items-center space-x-3">
            <span>📄 {{ $manuscript->reference_no }}</span>
            <span>📚 {{ $manuscript->journal->title ?? 'Environmental Science' }}</span>
            <span>📅 Submitted: {{ $manuscript->created_at->format('n/j/Y') }}</span>
        </p>
    </div>
    <div>
        <span class="px-3 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800 uppercase">
            {{ ucfirst(str_replace('_', ' ', $stageVal)) }}
        </span>
    </div>
</div>

<div class="bg-white p-6 shadow sm:rounded-lg overflow-x-auto mb-6">
    <div class="flex items-center justify-between min-w-[900px]">
        @foreach($stages as $key => $label)
            @php
                $index = array_search($key, $stagesKeys);
                
                $isPassedOrCurrent = $index <= $maxAllowedIndex;
                if ($key === 'final_editorial_decision' && !$manuscript->assigned_editor_id) {
                    $isPassedOrCurrent = false;
                }

                $isCurrent = ($key === $activeCurrentStage);
            @endphp

            <div class="flex items-center space-x-2">
                @if($isPassedOrCurrent)
                    <a href="{{ route('eic.manuscripts.stage', [$manuscript, $key]) }}" class="flex flex-col items-center group">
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