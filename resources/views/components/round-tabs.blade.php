@props(['manuscript', 'stage', 'round'])

@php
    // Kunin ang kasalukuyang route name (halimbawa: 'editor.manuscripts.stage' o 'eic.manuscripts.stage')
    $currentRouteName = Route::currentRouteName();
@endphp

<div class="mb-6 border-b border-gray-200">
    <nav class="-mb-px flex space-x-6">
        @for($r = 1; $r <= $manuscript->current_round; $r++)
            <a href="{{ route($currentRouteName, [$manuscript, $stage, $r]) }}" 
               class="whitespace-nowrap pb-4 px-1 border-b-2 font-bold text-sm transition {{ $round == $r ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                Review Round {{ $r }}
                @if($r == $manuscript->current_round)
                    <span class="ml-2 px-2 py-0.5 text-[10px] bg-indigo-100 text-indigo-700 rounded-full font-normal">Active</span>
                @endif
            </a>
        @endfor
    </nav>
</div>