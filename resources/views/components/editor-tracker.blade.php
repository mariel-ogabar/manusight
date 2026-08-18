@props(['manuscript', 'viewingStage' => null])

@php
    $stages = [
        'reviewer_assignment'   => 'Reviewer Assignment',
        'editor_recommendation' => 'Editor Recommendation',
        'revision'              => 'Revision',
    ];

    $stagesKeys = array_keys($stages);

    // Tukuyin ang active stage batay sa URL o sa ipinasang viewingStage
    $currentRouteStage = request()->route('stage') ?? $viewingStage;
    $activeCurrentStage = $currentRouteStage ?? 'reviewer_assignment';

    // CHECKS PARA SA UNLOCKING NG STAGES
    $hasReviewers = $manuscript->reviewers()->exists();
    
    // Ligtas na pag-check kung may isinumiteng review na gamit ang relasyon o kaya ay query builder
    $hasSubmittedReviews = method_exists($manuscript, 'reviews') 
        ? $manuscript->reviews()->where('is_submitted', true)->exists() 
        : DB::table('reviews')->where('manuscript_id', $manuscript->id)->where('is_submitted', true)->exists();
    
    // Suriin kung humingi na ba ng revision si EIC (Minor o Major Revision ang huling feedback)
    $latestEicFeedback = $manuscript->feedbacks
        ->where('role_type', 'eic')
        ->sortByDesc('created_at')
        ->first();

    $isEicRequestedRevision = $latestEicFeedback && in_array($latestEicFeedback->recommendation, ['minor_revision', 'major_revision']);

    // 🟢 FIX: Gawing accessible ang Revision stage kapag tapos na ang peer review (kahit diretso Accept pa yan)
    $stagesAccessibleAfterReview = ['final_editorial_decision', 'production', 'revision'];
    
    $isRevisionStageUnlocked = in_array($manuscript->stage, $stagesAccessibleAfterReview) 
                                || $isEicRequestedRevision 
                                || ($manuscript->current_round > 1);

    // SET MAX ALLOWED INDEX (0-based)
    $maxAllowedIndex = 0; // Default: Reviewer Assignment
    
    if ($hasReviewers || $hasSubmittedReviews) {
        $maxAllowedIndex = 1; // Pwede na sa Editor Recommendation (Stage 2)
    }
    
    // 🟢 FIX: Kapag tapos na ang review at unlocked na ang stage, i-unlock ang Stage 3 (Revision)
    if ($maxAllowedIndex >= 1 && $isRevisionStageUnlocked) {
        $maxAllowedIndex = 2; 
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