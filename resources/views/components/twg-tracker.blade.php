@props(['manuscript', 'viewingStage' => null])
 
@php
    $stages = \App\Http\Controllers\Twg\TwgController::STAGES;
    $stagesKeys = array_keys($stages);
 
    $currentRouteStage = request()->route('stage') ?? $viewingStage;
    $activeCurrentStage = $currentRouteStage ?? 'twg_role_assignment';
 
    // Unlock stages up to (and including) wherever production_stage currently is
    $maxAllowedIndex = array_search(
        $manuscript->production_stage ?? 'twg_role_assignment', $stagesKeys
    );
    $maxAllowedIndex = $maxAllowedIndex === false ? 0 : $maxAllowedIndex;
@endphp
 
<div class="bg-white p-6 shadow sm:rounded-lg flex justify-between items-center mb-6">
    <div>
        <h3 class="text-xl font-bold text-gray-900">{{ $manuscript->title }}</h3>
        <p class="text-xs text-gray-500 mt-1 flex items-center space-x-3">
            <span>Ref: {{ $manuscript->reference_no }}</span>
            <span>{{ $manuscript->journal->title ?? '' }}</span>
        </p>
    </div>
    <span class="px-3 py-1 text-xs font-semibold rounded-full bg-indigo-100 text-indigo-800 uppercase">
        TWG Production Stage
    </span>
</div>
 
<div class="bg-white p-6 shadow sm:rounded-lg overflow-x-auto mb-6">
    <div class="flex items-center justify-between min-w-[600px]">
        @foreach($stages as $key => $label)
            @php
                $index = array_search($key, $stagesKeys);
                $isUnlocked = $index <= $maxAllowedIndex;
                $isCurrent = ($key === $activeCurrentStage);
            @endphp
            <div class="flex items-center space-x-2">
                @if($isUnlocked)
                    <a href="{{ route('twg.manuscripts.stage', [$manuscript, $key]) }}" class="flex flex-col items-center group">
                        <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm transition {{ $isCurrent ? 'bg-indigo-900 text-white ring-4 ring-indigo-100' : 'bg-emerald-600 text-white hover:bg-emerald-700' }}">
                            {{ $index + 1 }}
                        </div>
                        <span class="text-xs mt-1 text-center font-semibold {{ $isCurrent ? 'text-indigo-900' : 'text-gray-700' }}">{{ $label }}</span>
                    </a>
                @else
                    <div class="flex flex-col items-center opacity-50 cursor-not-allowed">
                        <div class="w-10 h-10 rounded-full bg-gray-200 text-gray-500 flex items-center justify-center font-bold text-sm">{{ $index + 1 }}</div>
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

