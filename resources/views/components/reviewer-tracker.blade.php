@props(['manuscript', 'viewingStage' => null, 'stage' => null])

@php
    $stages = [
        'invitation' => 'Invitation',
        'guidelines' => 'Guidelines',
        'review'     => 'Review',
    ];

    $stagesKeys = array_keys($stages);

    $currentRound = request()->route('round') ?? 
                    DB::table('manuscript_reviewer')
                        ->where('reviewer_id', auth()->id())
                        ->where('manuscript_id', $manuscript->id)
                        ->max('round') ?? 1;

    $pivotData = DB::table('manuscript_reviewer')
        ->where('reviewer_id', auth()->id())
        ->where('manuscript_id', $manuscript->id)
        ->where('round', $currentRound)
        ->first();

    $reviewStatus = $pivotData->status ?? 'invited';
    $urlStage = $stage ?? $viewingStage ?? request()->route('stage');

    if ($urlStage === 'review') {
        session()->put('reached_review_' . $manuscript->id . '_round_' . $currentRound, true);
    }

    $hasDraft = \App\Models\Review::where('manuscript_id', $manuscript->id)
                                  ->where('reviewer_id', auth()->id())
                                  ->where('round', $currentRound)
                                  ->exists();
                                  
    $hasReachedReview = session('reached_review_' . $manuscript->id . '_round_' . $currentRound, false) || $hasDraft;

    $maxAllowedIndex = 0;
    if (in_array($reviewStatus, ['review_submitted', 'completed'])) {
        $maxAllowedIndex = 2;
    } elseif ($reviewStatus === 'in_progress') {
        if ($hasReachedReview) {
            $maxAllowedIndex = 2; 
        } else {
            $maxAllowedIndex = 1;
        }
    }

    if (in_array($reviewStatus, ['review_submitted', 'completed']) || ($reviewStatus === 'in_progress' && $hasReachedReview)) {
        $activeCurrentStage = 'review';
    } elseif ($reviewStatus === 'in_progress' && !$hasReachedReview) {
        $activeCurrentStage = 'guidelines';
    } else {
        $activeCurrentStage = 'invitation';
    }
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
        <x-timeline-estimation-modal :manuscript="$manuscript" />
        <span class="px-3 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800 uppercase">
            Reviewer Portal Stage: {{ ucfirst($activeCurrentStage) }}
        </span>
    </div>
</div>

<!-- Tracker Bar -->
<div class="bg-white p-6 shadow sm:rounded-lg overflow-x-auto mb-6">
    <div class="flex items-center justify-center max-w-xl mx-auto px-4 w-full">
        @foreach($stages as $key => $label)
            @php
                $index = array_search($key, $stagesKeys);
                $isPassedOrCurrent = $index <= $maxAllowedIndex;
                
                // Gagamitin natin ang activeCurrentStage para sa permanenteng asul na highlight
                $isTrueActiveStep = ($key === $activeCurrentStage);
            @endphp

            <!-- Step item -->
            <div class="flex flex-col items-center flex-shrink-0">
                @if($isPassedOrCurrent)
                    <a href="{{ route('reviewer.manuscripts.show', [$manuscript, $key]) }}" class="flex flex-col items-center group">
                        <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm transition 
                            {{ $isTrueActiveStep ? 'bg-indigo-900 text-white ring-4 ring-indigo-100' : 'bg-emerald-600 text-white hover:bg-emerald-700' }}">
                            {{ $index + 1 }}
                        </div>
                        <span class="text-xs mt-1 text-center font-semibold {{ $isTrueActiveStep ? 'text-indigo-900 font-bold' : 'text-gray-700' }}">{{ $label }}</span>
                    </a>
                @else
                    <div class="flex flex-col items-center opacity-50 cursor-not-allowed">
                        <div class="w-10 h-10 rounded-full bg-gray-200 text-gray-500 flex items-center justify-center font-bold text-sm">
                            {{ $index + 1 }}
                        </div>
                        <span class="text-xs mt-1 text-center text-gray-400">{{ $label }}</span>
                    </div>
                @endif
            </div>

            @if(!$loop->last)
                <div class="w-16 sm:w-24 mx-4 h-0.5 {{ $index < $maxAllowedIndex ? 'bg-emerald-600' : 'bg-gray-200' }}"></div>
            @endif
        @endforeach
    </div>
</div>