@props(['manuscript', 'activeSubStage'])

@php
    // Same 3 Production sub-stages as before, but now navigated the same
    // way Author's production-tabs.blade.php does: real <a href> links,
    // full page reload per tab, active state compared against an actual
    // param — no Alpine/@click/x-show. The EIC has no per-substage route
    // of its own (still one read-only view per the no-split decision), so
    // the "stage" that drives navigation here is a `substage` query string
    // appended onto the same `eic.manuscripts.stage` / production URL,
    // read server-side instead of a dedicated route segment.
    $subStages = [
        'copyediting_review'        => 'Copyediting',
        'typesetting_layout_review' => 'Typesetting & Layout',
        'final_proof_generation'    => 'Final Proof',
    ];
    $subStageKeys = array_keys($subStages);

    // 'ready_for_publication' means every production sub-stage is behind
    // the manuscript — treat that the same as having reached the last one,
    // so all three tabs stay unlocked (mirrors production-tabs.blade.php
    // and the EIC tracker's handling of the same case).
    $effectiveProductionStage = $manuscript->production_stage === 'ready_for_publication'
        ? 'final_proof_generation'
        : ($manuscript->production_stage ?? 'copyediting_review');

    $maxAllowedIndex = array_search($effectiveProductionStage, $subStageKeys);
    $maxAllowedIndex = $maxAllowedIndex === false ? 0 : $maxAllowedIndex;
@endphp

<div class="mb-6 border-b border-gray-200">
    <nav class="-mb-px flex space-x-6">
        @foreach($subStages as $key => $label)
            @php
                $index = array_search($key, $subStageKeys);
                $isUnlocked = $index <= $maxAllowedIndex;
            @endphp

            @if($isUnlocked)
                <a href="{{ route('eic.manuscripts.stage', ['manuscript' => $manuscript->id, 'stage' => 'production', 'substage' => $key]) }}"
                   class="whitespace-nowrap pb-4 px-1 border-b-2 font-bold text-sm transition {{ $activeSubStage === $key ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                    {{ $label }}
                    @if($key === $manuscript->production_stage)
                        <span class="ml-2 px-2 py-0.5 text-[10px] bg-indigo-100 text-indigo-700 rounded-full font-normal">Active</span>
                    @endif
                </a>
            @else
                <span class="whitespace-nowrap pb-4 px-1 border-b-2 border-transparent font-bold text-sm text-gray-300 cursor-not-allowed"
                      title="This stage hasn't been reached yet.">
                    {{ $label }}
                </span>
            @endif
        @endforeach
    </nav>
</div>