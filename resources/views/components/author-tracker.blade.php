@props(['manuscript', 'viewingStage' => null])

@php
    // Kunin ang stage mula sa database
    $currentDbStage = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'initial_assessment') : ($manuscript->stage ?? 'initial_assessment');

    // MGA MAIN STAGES NA DAPAT LUMITAW SA TRACKER NG AUTHOR (Pinagsamang 5 steps)
    $stages = [
        'initial_assessment'     => 'Initial Assessment',
        'agreement_confirmation' => 'Agreement & Confirmation',
        'peer_review'            => 'Review',
        'production'             => 'Production',
        'publication'            => 'Publication',
    ];

    $stagesKeys = array_keys($stages);

    // ALAMIN KUNG APRUBADO NA BA NG EIC ANG INITIAL ASSESSMENT
    $latestEicFeedback = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
    $isApproved = $latestEicFeedback && 
                  isset($latestEicFeedback->recommendation) && 
                  $latestEicFeedback->recommendation === 'approve';

    // MAPPING NG DATABASE STAGE PATUNGO SA MAX ALLOWED INDEX (Berde / Unlocked)
    $effectiveStage = $currentDbStage;
    if ($effectiveStage === 'initial_assessment' && $isApproved) {
        $effectiveStage = 'agreement_confirmation';
    } elseif (in_array($effectiveStage, ['editor_assignment', 'revision', 'peer_review'])) {
        $effectiveStage = 'peer_review';
    }

    $dbStageToMaxIndex = [
        'initial_assessment'     => 0, 
        'agreement_confirmation' => 1,
        'peer_review'            => 2,
        'editor_assignment'      => 2,
        'revision'               => 2,
        'production'             => 3,
        'publication'            => 4,
    ];

    $maxAllowedIndex = $dbStageToMaxIndex[$effectiveStage] ?? 0;
    
    // Siguraduhing umabot sa index 2 (Review) ang unlocked kapag nasa revision, editor_assignment, o peer_review
    if (in_array($currentDbStage, ['peer_review', 'revision', 'editor_assignment'])) {
        $maxAllowedIndex = 2;
    }

    // Pilitin nating mag-highlight sa Review step dahil pinag-isa na natin ang view para sa review at revision
    $activeCurrentStage = (in_array($currentDbStage, ['revision', 'editor_assignment'])) ? 'peer_review' : $currentDbStage;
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

<div class="bg-white p-6 shadow sm:rounded-lg overflow-x-auto mb-6">
    <div class="flex items-center justify-between min-w-[900px]">
        @foreach($stages as $key => $label)
            @php
                $index = array_search($key, $stagesKeys);
                $isPassedOrCurrent = $index <= $maxAllowedIndex;
                $isCurrent = ($key === $activeCurrentStage);
            @endphp

            <div class="flex items-center space-x-2">
                @if($isPassedOrCurrent)
                    <a href="{{ route('author.manuscripts.stage', [$manuscript, $key]) }}" class="flex flex-col items-center group">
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