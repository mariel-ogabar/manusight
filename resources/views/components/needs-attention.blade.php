@php
    use App\Services\Monitoring\NeedsAttentionQuery;

    $naUser = auth()->user();
    $naCounts = $naUser ? app(NeedsAttentionQuery::class)->counts($naUser) : [];
    $naTotal = array_sum($naCounts);

    $naTiles = [
        'overdue'         => ['Overdue',          'bg-red-50 border-red-200 text-red-600'],
        'at_risk'         => ['At Risk',          'bg-orange-50 border-orange-200 text-orange-600'],
        'approaching'     => ['Approaching',      'bg-yellow-50 border-yellow-200 text-yellow-600'],
        'awaiting_action' => ['Awaiting Action',  'bg-blue-50 border-blue-200 text-blue-600'],
        'blocked'         => ['Blocked',          'bg-gray-50 border-gray-200 text-gray-600'],
    ];
@endphp

<section data-needs-attention class="bg-white rounded-2xl border border-gray-200 shadow-xs p-5 mb-4 space-y-4">
    <div class="flex items-start justify-between">
        <div class="flex flex-col">
            <h2 class="text-xl font-bold text-[#11244E]">Needs Attention</h2>
            <p class="text-xs text-gray-600 mt-0.5">Review manuscripts and tasks that require your immediate action or are approaching deadlines.</p>
        </div>
        <a href="{{ route('needs-attention.index') }}" class="text-[11px] font-semibold text-blue-600 hover:text-blue-800 hover:underline transition mt-1">
            View all ({{ $naTotal }})
        </a>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-5 gap-4">
        @foreach ($naTiles as $category => [$label, $classes])
            <a href="{{ route('needs-attention.index', ['category' => $category]) }}"
               data-category="{{ $category }}"
               class="flex flex-col justify-center items-start rounded-xl border py-3 px-4 {{ $classes }} hover:shadow-sm transition">
                <div class="text-xl font-bold leading-none mb-1">{{ $naCounts[$category] ?? 0 }}</div>
                <div class="text-[10px] font-semibold uppercase tracking-wider">{{ $label }}</div>
            </a>
        @endforeach
    </div>
</section>