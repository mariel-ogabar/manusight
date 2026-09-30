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
<div class="bg-white p-6 shadow-sm sm:rounded-2xl border border-gray-200 mb-6 flex flex-col sm:flex-row sm:justify-between sm:items-start gap-4">
    <div>
        <h1 class="text-xl font-bold tracking-tight text-gray-900">{{ $manuscript->title }}</h1>
        <div class="flex flex-wrap items-center gap-y-1.5 gap-x-4 text-gray-500 text-xs pt-2">
            <div class="inline-flex items-center gap-1 font-mono font-semibold text-gray-700">
                📄 {{ $manuscript->reference_no }}
            </div>
            <div class="inline-flex items-center gap-1">
                <span class="text-gray-400">Category:</span>
                <span class="font-medium text-gray-700">{{ $manuscript->journal->title ?? 'Environmental Science' }}</span>
            </div>
            <div class="inline-flex items-center gap-1">
                <span>📅 Submitted: {{ $manuscript->created_at->format('n/j/Y') }}</span>
            </div>
        </div>
    </div>
    <div class="flex items-center gap-3">
        <x-timeline-estimation-modal :manuscript="$manuscript" />
        <span class="px-3 py-1 text-xs font-semibold rounded-full bg-blue-50 text-blue-700 border border-blue-100 uppercase">
            Reviewer Portal Stage: {{ ucfirst($activeCurrentStage) }}
        </span>
    </div>
</div>

<!-- Tracker Bar -->
<div class="py-2">
    <div class="flex items-center justify-between max-w-3xl mx-auto">
        @foreach($stages as $key => $label)
            @php
                $index = array_search($key, $stagesKeys);
                $isPassedOrCurrent = $index <= $maxAllowedIndex;
                $isCurrent = ($key === $activeCurrentStage);
            @endphp

            <!-- Step item -->
            @if($isPassedOrCurrent)
                <a href="{{ route('reviewer.manuscripts.show', [$manuscript, $key]) }}" class="flex flex-col items-center group cursor-pointer">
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