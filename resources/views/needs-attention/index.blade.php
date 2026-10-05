<x-app-layout>
    @php
        $labels = [
            'overdue' => 'Overdue', 'at_risk' => 'At Risk', 'approaching' => 'Approaching',
            'awaiting_action' => 'Awaiting Action', 'blocked' => 'Blocked',
        ];
        $badge = [
            'overdue' => 'bg-red-100 text-red-700', 'at_risk' => 'bg-orange-100 text-orange-700',
            'approaching_deadline' => 'bg-yellow-100 text-yellow-700', 'awaiting_action' => 'bg-blue-100 text-blue-700',
            'blocked' => 'bg-gray-200 text-gray-700',
        ];
    @endphp

    <div class="max-w-[1200px] mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 font-sans text-xs space-y-5">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-bold text-gray-800">Needs Attention</h1>
            <a href="{{ route('dashboard') }}" class="text-blue-700 font-semibold hover:underline">Back to dashboard</a>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('needs-attention.index') }}"
               class="px-3 py-1 rounded-full border {{ $category === null ? 'bg-blue-700 text-white border-blue-700' : 'bg-white text-gray-700 border-gray-200' }}">
                All ({{ array_sum($counts) }})
            </a>
            @foreach ($labels as $key => $label)
                <a href="{{ route('needs-attention.index', ['category' => $key]) }}"
                   class="px-3 py-1 rounded-full border {{ $category === $key ? 'bg-blue-700 text-white border-blue-700' : 'bg-white text-gray-700 border-gray-200' }}">
                    {{ $label }} ({{ $counts[$key] ?? 0 }})
                </a>
            @endforeach
        </div>

        <div class="bg-white rounded-xl border border-gray-100 shadow-xs overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-gray-50 text-gray-500 uppercase text-[10px]">
                    <tr>
                        <th class="px-4 py-2">Manuscript</th>
                        <th class="px-4 py-2">Stage</th>
                        <th class="px-4 py-2">Status</th>
                        <th class="px-4 py-2">Reason</th>
                        <th class="px-4 py-2">Scheduled end</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($items as $row)
                        <tr>
                            <td class="px-4 py-2">
                                <div class="font-mono text-gray-500">{{ $row->manuscript?->reference_no }}</div>
                                @php $href = $links[$row->manuscript_id] ?? null; @endphp
                                @if ($href)
                                    <a href="{{ $href }}" class="font-semibold text-blue-700 hover:underline">{{ \Illuminate\Support\Str::limit($row->manuscript?->title, 70) }}</a>
                                @else
                                    <div class="font-semibold text-gray-800">{{ \Illuminate\Support\Str::limit($row->manuscript?->title, 70) }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-2">{{ ucwords(str_replace('_', ' ', $row->stage)) }}</td>
                            <td class="px-4 py-2">
                                <span class="px-2 py-0.5 rounded-full font-semibold {{ $badge[$row->status] ?? 'bg-gray-100 text-gray-700' }}">
                                    {{ \App\Enums\StageStatus::tryFrom($row->status)?->label() ?? $row->status }}
                                </span>
                            </td>
                            <td class="px-4 py-2">
                                @php $why = $reasons[$row->id] ?? null; @endphp
                                @if ($why && ($why['lines'] || $why['countdown']))
                                    @if ($why['countdown'])
                                        <div class="{{ $why['tone'] }}">{{ $why['countdown'] }}</div>
                                    @endif
                                    @foreach ($why['lines'] as $line)
                                        <div class="text-gray-600">{{ $line }}</div>
                                    @endforeach
                                    @if ($why['role'])
                                        <div class="text-[11px] italic text-gray-400">Waiting on: {{ $why['role'] }}</div>
                                    @endif
                                @else
                                    <span class="text-gray-400">&mdash;</span>
                                @endif
                            </td>
                            <td class="px-4 py-2">{{ $row->scheduled_end_date?->format('M d, Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">Nothing needs attention right now.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
