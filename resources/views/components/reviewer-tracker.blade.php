@props(['manuscript', 'viewingStage' => null])

@php
    $steps = [
        'invitation' => 'Invitation',
        'guidelines' => 'Guidelines',
        'review' => 'Review',
    ];

    $stepsKeys = array_keys($steps);
    $currentRouteStage = request()->route('stage') ?? $viewingStage;
    $activeCurrentStage = $currentRouteStage ?? 'invitation';

    // Kunin ang status nang ligtas mula sa relasyon ng manuscript o sa pivot ng kasalukuyang user
    $user = Auth::user();
    $pivotData = $user ? $manuscript->reviewers()->where('reviewer_id', $user->id)->first()?->pivot : null;
    
    $reviewStatus = $pivotData->status ?? 'in_progress'; // Default sa in_progress kung nag-a-access na ng workflow

    $maxAllowedIndex = 0;
    if ($reviewStatus === 'in_progress') {
        $maxAllowedIndex = ($currentRouteStage === 'review') ? 2 : 1; 
    } elseif (in_array($reviewStatus, ['completed', 'review_submitted'])) {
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
            Reviewer Portal Stage
        </span>
    </div>
</div>

<!-- Tracker Bar -->
<div class="bg-white p-6 shadow sm:rounded-lg overflow-x-auto mb-6">
    <div class="flex items-center justify-center max-w-xl mx-auto px-4 w-full">
        @foreach($steps as $key => $label)
            @php
                $index = array_search($key, $stepsKeys);
                $isPassedOrCurrent = $index <= $maxAllowedIndex;
                $isCurrent = ($key === $activeCurrentStage);
            @endphp

            <!-- Step item -->
            <div class="flex flex-col items-center flex-shrink-0">
                @if($isPassedOrCurrent)
                    <a href="{{ route('reviewer.manuscripts.show', [$manuscript, $key]) }}" class="flex flex-col items-center group">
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
            </div>

            @if(!$loop->last)
                <div class="w-16 sm:w-24 mx-4 h-0.5 {{ $index < $maxAllowedIndex ? 'bg-emerald-600' : 'bg-gray-200' }}"></div>
            @endif
        @endforeach
    </div>
</div>