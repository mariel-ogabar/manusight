@props(['manuscript', 'viewingStage' => null])

@php
    $stages = [
        'reviewer_assignment'   => 'Reviewer Assignment',
        'editor_recommendation' => 'Editor Recommendation',
        'revision'              => 'Revision',
    ];

    $stagesKeys = array_keys($stages);

    $currentRouteStage = request()->route('stage') ?? $viewingStage;
    $activeCurrentStage = $currentRouteStage ?? 'reviewer_assignment';

    $viewingRound = (int)(request()->route('round') ?? $manuscript->current_round ?? 1);
    $currentActiveRound = (int)($manuscript->current_round ?? 1);

    $isCompletedPastRound = $viewingRound < $currentActiveRound;
    $isAcceptedForProduction = in_array($manuscript->stage, ['twg_endorsement', 'production', 'publication']);

    // 🟢 KUNG NA-ACCEPT NA PARA SA PRODUCTION: I-unlock nang buo ang lahat ng steps
    if ($isAcceptedForProduction) {
        $maxAllowedIndex = 2; 
    } 
    // 🟢 KUNG PAST ROUND NA: Suriin ang narating ng round na iyon
    elseif ($isCompletedPastRound) {
        $roundHasReviewers = $manuscript->reviewers()->wherePivot('round', $viewingRound)->exists();
        $roundHasReviews = DB::table('reviews')->where('manuscript_id', $manuscript->id)->where('round', $viewingRound)->where('is_submitted', true)->exists();
        $roundHasFeedback = $manuscript->feedbacks->where('role_type', 'eic')->where('round', $viewingRound)->isNotEmpty();

        if ($roundHasFeedback || $roundHasReviews) {
            $maxAllowedIndex = 2; 
        } elseif ($roundHasReviewers) {
            $maxAllowedIndex = 1;
        } else {
            $maxAllowedIndex = 0; 
        }
    } 
    // 🟢 KUNG KASALUKUYANG ACTIVE ROUND: Normal strict rules
    else {
        $hasReviewers = $manuscript->reviewers()->wherePivot('round', $currentActiveRound)->exists();
        
        $hasSubmittedReviews = method_exists($manuscript, 'reviews') 
            ? $manuscript->reviews()->where('round', $currentActiveRound)->where('is_submitted', true)->exists() 
            : DB::table('reviews')->where('manuscript_id', $manuscript->id)->where('round', $currentActiveRound)->where('is_submitted', true)->exists();
        
        $latestEicFeedback = $manuscript->feedbacks
            ->where('role_type', 'eic')
            ->where('round', $currentActiveRound)
            ->sortByDesc('created_at')
            ->first();

        $isEicRequestedRevision = $latestEicFeedback && in_array($latestEicFeedback->recommendation, ['minor_revision', 'major_revision']);

        $maxAllowedIndex = 0; 
        
        if ($hasReviewers || $hasSubmittedReviews) {
            $maxAllowedIndex = 1; 
        }
        
        if ($isEicRequestedRevision || $manuscript->stage === 'revision') {
            $maxAllowedIndex = 2; 
        }
    }
@endphp

<!-- Top Header & Metadata Info -->
<div class="bg-white p-6 shadow sm:rounded-lg flex justify-between items-center mb-6">
    <div>
        <h3 class="text-xl font-bold text-gray-900">{{ $manuscript->title }}</h3>
        <p class="text-xs text-gray-500 mt-1 flex items-center space-x-3">
            <span>📄 {{ $manuscript->reference_no }}</span>
            <span>📚 {{ $manuscript->journal->title ?? 'Research Journal' }}</span>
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
            Peer Review Stage (Round {{ $viewingRound }})
        </span>
    </div>
</div>

<!-- Tracker Bar (Steps inside Peer Review) -->
<div class="bg-white p-6 shadow sm:rounded-lg overflow-x-auto mb-6">
    <div class="flex items-center justify-between min-w-[700px]">
        @foreach($stages as $key => $label)
            @php
                $index = array_search($key, $stagesKeys);
                $isPassedOrCurrent = $index <= $maxAllowedIndex;
                $isCurrent = ($key === $activeCurrentStage);
            @endphp

            <div class="flex items-center space-x-2">
                @if($isPassedOrCurrent)
                    <a href="{{ route('editor.manuscripts.stage', [$manuscript, $key, $viewingRound]) }}" class="flex flex-col items-center group">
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
                    <div class="w-16 h-0.5 {{ $index < $maxAllowedIndex ? 'bg-emerald-600' : 'bg-gray-200' }}"></div>
                @endif
            </div>
        @endforeach
    </div>
</div>