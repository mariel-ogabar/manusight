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

<!-- Manuscript Header & Metadata na may Shadow at Walang Accent Border sa Kaliwa -->
<div class="bg-white p-6 shadow sm:rounded-2xl border border-gray-200 mb-6 relative flex flex-col sm:flex-row sm:justify-between sm:items-start gap-4">
    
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

    <!-- Right Side: Timeline Estimation Modal Component (Pulled from Editor Tracker) -->
    <div class="flex-shrink-0">
        <x-timeline-estimation-modal :manuscript="$manuscript" />
    </div>
</div>

<!-- Stepper Navigation -->
<div class="py-2">
    <div class="flex items-center justify-between max-w-3xl mx-auto">
        @foreach($stages as $key => $label)
            @php
                $index = array_search($key, $stagesKeys);
                $isPassedOrCurrent = $index <= $maxAllowedIndex;
                $isCurrent = ($key === $activeCurrentStage);
            @endphp

            @if($isPassedOrCurrent)
                <a href="{{ route('author.manuscripts.stage', [$manuscript, $key]) }}" class="flex flex-col items-center group cursor-pointer">
                    <div class="w-8 h-8 rounded-full border {{ $isCurrent ? 'border-[#11244E] text-[#11244E] bg-white shadow-xs font-semibold' : 'border-emerald-600 bg-emerald-600 text-white font-semibold' }} flex items-center justify-center text-xs transition">
                        {{ $index + 1 }}
                    </div>
                    <span class="text-[11px] {{ $isCurrent ? 'font-bold text-[#11244E]' : 'font-semibold text-emerald-600' }} text-center max-w-[80px] leading-tight mt-1.5">
                        {{ $label }}
                    </span>
                </a>
            @else
                <div class="flex flex-col items-center opacity-60 cursor-not-allowed">
                    <div class="w-8 h-8 rounded-full border border-gray-300 text-gray-400 flex items-center justify-center font-semibold text-xs shadow-xs">
                        {{ $index + 1 }}
                    </div>
                    <span class="text-[11px] font-medium text-gray-400 text-center max-w-[80px] leading-tight mt-1.5">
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