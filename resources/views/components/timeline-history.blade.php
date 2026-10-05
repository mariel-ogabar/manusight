@props(['adjustments', 'labels'])

{{-- Read-only audit trail from schedule_adjustments. Not shown to authors. --}}
<details class="border border-gray-200 rounded-2xl overflow-hidden group">
    <summary class="px-5 py-3 text-xs font-semibold text-gray-700 cursor-pointer select-none bg-gray-50 hover:bg-gray-100">
        Schedule history <span class="text-gray-400 font-normal">({{ $adjustments->count() }})</span>
    </summary>
    @if($adjustments->isEmpty())
        <p class="px-5 py-4 text-xs text-gray-500 italic">No schedule changes yet.</p>
    @else
        <ul class="divide-y divide-gray-100 text-xs">
            @foreach($adjustments as $a)
                <li class="px-5 py-3">
                    <p class="text-gray-900">
                        <span class="font-semibold">{{ $labels[$a->stage] ?? $a->stage }}</span>
                        &middot; {{ str_replace('_', ' ', $a->action) }}
                        @if($a->previous_duration !== null && $a->new_duration !== null && $a->previous_duration !== $a->new_duration)
                            &middot; {{ $a->previous_duration }} &rarr; {{ $a->new_duration }} days
                        @endif
                        @if($a->new_start && $a->new_end)
                            <span class="font-mono text-gray-500">({{ $a->new_start->format('M j') }} &ndash; {{ $a->new_end->format('M j') }})</span>
                        @endif
                    </p>
                    <p class="text-gray-500 mt-0.5">
                        {{ $a->user?->first_name ? $a->user->first_name . ' ' . $a->user->last_name : 'System' }}
                        on {{ $a->created_at?->format('M j, Y g:i A') }}@if($a->reason) &mdash; {{ $a->reason }}@endif
                    </p>
                </li>
            @endforeach
        </ul>
    @endif
</details>
