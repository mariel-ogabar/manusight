@props(['manuscript', 'viewingStage' => null])

@php
    $stages = [
        'reviewer_assignment' => 'Reviewer Assignment',
        'peer_review_progress' => 'Peer Review Progress',
        'editor_recommendation' => 'Editor Recommendation',
    ];

    $stagesKeys = array_keys($stages);

    // Tukuyin ang active stage batay sa URL o sa ipinasang viewingStage
    $currentRouteStage = request()->route('stage') ?? $viewingStage;
    $activeCurrentStage = $currentRouteStage ?? 'reviewer_assignment';

    $hasReviewers = $manuscript->reviewers()->exists();
    
    // Ligtas na pag-check kung may isinumiteng review na gamit ang relasyon o kaya ay query builder
    $hasSubmittedReviews = method_exists($manuscript, 'reviews') 
        ? $manuscript->reviews()->where('is_submitted', true)->exists() 
        : DB::table('reviews')->where('manuscript_id', $manuscript->id)->where('is_submitted', true)->exists();
    
    $maxAllowedIndex = 0;
    if ($hasReviewers) {
        $maxAllowedIndex = 1; // Pwede na sa progress
    }
    if ($hasSubmittedReviews) {
        $maxAllowedIndex = 2; // Pwede na sa recommendation (Stage 3)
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
    <div>
        <span class="px-3 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800 uppercase">
            Section Editor Stage
        </span>
    </div>
</div>

<!-- Tracker Bar -->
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
                    <a href="{{ route('editor.manuscripts.stage', [$manuscript, $key]) }}" class="flex flex-col items-center group">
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