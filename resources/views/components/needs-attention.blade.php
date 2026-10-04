@php
    use App\Services\Monitoring\NeedsAttentionQuery;

    $naUser = auth()->user();
    $naCounts = $naUser ? app(NeedsAttentionQuery::class)->counts($naUser) : [];
    $naTotal = array_sum($naCounts);

    $naTiles = [
        'overdue'         => ['Overdue',          'bg-red-50 text-red-700 border-red-200'],
        'at_risk'         => ['At Risk',          'bg-orange-50 text-orange-700 border-orange-200'],
        'approaching'     => ['Approaching',      'bg-yellow-50 text-yellow-700 border-yellow-200'],
        'awaiting_action' => ['Awaiting Action',  'bg-blue-50 text-blue-700 border-blue-200'],
        'blocked'         => ['Blocked',          'bg-gray-50 text-gray-700 border-gray-200'],
    ];
@endphp

<section data-needs-attention class="bg-white rounded-xl border border-gray-100 shadow-xs p-4">
    <div class="flex items-center justify-between mb-3">
        <h2 class="text-sm font-bold text-gray-800">Needs Attention</h2>
        <a href="{{ route('needs-attention.index') }}" class="text-[11px] font-semibold text-blue-700 hover:underline">
            View all ({{ $naTotal }})
        </a>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        @foreach ($naTiles as $category => [$label, $classes])
            <a href="{{ route('needs-attention.index', ['category' => $category]) }}"
               data-category="{{ $category }}"
               class="block rounded-lg border px-3 py-2 {{ $classes }} hover:shadow-sm transition">
                <div class="text-xl font-bold leading-none">{{ $naCounts[$category] ?? 0 }}</div>
                <div class="mt-1 text-[10px] font-semibold uppercase tracking-wide">{{ $label }}</div>
            </a>
        @endforeach
    </div>
</section>
