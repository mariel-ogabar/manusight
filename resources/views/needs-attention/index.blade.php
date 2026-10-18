<x-app-layout>
    @php
        $labels = [
            'overdue' => 'Overdue', 'at_risk' => 'At Risk', 'approaching' => 'Approaching',
            'awaiting_action' => 'Awaiting Action', 'blocked' => 'Blocked',
        ];
        $badge = [
            'overdue' => 'bg-red-50 text-red-700 border border-red-200', 'at_risk' => 'bg-orange-50 text-orange-700 border border-orange-200',
            'approaching_deadline' => 'bg-yellow-50 text-yellow-700 border border-yellow-200', 'awaiting_action' => 'bg-blue-50 text-blue-700 border border-blue-200',
            'blocked' => 'bg-gray-50 text-gray-700 border border-gray-200',
        ];
    @endphp

    <div class="max-w-[1200px] mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 font-sans text-xs space-y-6">
        
        <!-- Header Section -->
        <div class="flex flex-col items-start mb-2">
            <a href="{{ route('dashboard') }}" class="inline-flex items-center text-xs font-semibold text-gray-500 hover:text-[#11244E] transition mb-3">
                <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7"></path>
                </svg>
                Back to Dashboard
            </a>
            <h1 class="text-xl font-bold text-[#11244E]">Needs Attention</h1>
            <p class="text-xs text-gray-600 mt-0.5">Review manuscripts and tasks that require your immediate action or are approaching deadlines.</p>
        </div>

        <!-- Filter Tabs -->
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('needs-attention.index') }}"
               class="px-4 py-1.5 rounded-full border text-[11px] font-semibold transition {{ $category === null ? 'bg-[#11244E] text-white border-[#11244E] shadow-xs' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50 hover:text-[#11244E]' }}">
                All ({{ array_sum($counts) }})
            </a>
            @foreach ($labels as $key => $label)
                <a href="{{ route('needs-attention.index', ['category' => $key]) }}"
                   class="px-4 py-1.5 rounded-full border text-[11px] font-semibold transition {{ $category === $key ? 'bg-[#11244E] text-white border-[#11244E] shadow-xs' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50 hover:text-[#11244E]' }}">
                    {{ $label }} ({{ $counts[$key] ?? 0 }})
                </a>
            @endforeach
        </div>

        <!-- Table Container -->
        <div class="bg-white rounded-2xl border border-gray-200 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-gray-50/50 border-b border-gray-200 text-gray-500 uppercase text-[10px] tracking-wider font-semibold">
                        <tr>
                            <th class="px-6 py-4 text-center">Manuscript</th>
                            <th class="px-6 py-4 text-center">Stage</th>
                            <th class="px-6 py-4 text-center">Status</th>
                            <th class="px-6 py-4 text-center">Reason</th>
                            <th class="px-6 py-4 text-center">Scheduled end</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($items as $row)
                            <tr class="hover:bg-gray-50/50 transition">
                                <td class="px-6 py-4 text-left">
                                    <div class="font-mono text-[10px] text-gray-400 mb-0.5">{{ $row->manuscript?->reference_no }}</div>
                                    @php $href = $links[$row->manuscript_id] ?? null; @endphp
                                    @if ($href)
                                        <a href="{{ $href }}" class="font-semibold text-gray-900 hover:text-[#11244E] transition">
                                            {{ \Illuminate\Support\Str::limit($row->manuscript?->title, 70) }}
                                        </a>
                                    @else
                                        <div class="font-semibold text-gray-900">
                                            {{ \Illuminate\Support\Str::limit($row->manuscript?->title, 70) }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-left font-medium text-gray-600">
                                    {{ ucwords(str_replace('_', ' ', $row->stage)) }}
                                </td>
                                <td class="px-6 py-4 text-left">
                                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider {{ $badge[$row->status] ?? 'bg-gray-100 text-gray-700 border border-gray-200' }}">
                                        {{ \App\Enums\StageStatus::tryFrom($row->status)?->label() ?? $row->status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-left">
                                    @php $why = $reasons[$row->id] ?? null; @endphp
                                    @if ($why && ($why['lines'] || $why['countdown']))
                                        @if ($why['countdown'])
                                            <div class="font-semibold mb-0.5 {{ $why['tone'] }}">{{ $why['countdown'] }}</div>
                                        @endif
                                        @foreach ($why['lines'] as $line)
                                            <div class="text-gray-600">{{ $line }}</div>
                                        @endforeach
                                        @if ($why['role'])
                                            <div class="text-[10px] font-medium text-gray-400 mt-1 uppercase tracking-wide">Waiting on: {{ $why['role'] }}</div>
                                        @endif
                                    @else
                                        <span class="text-gray-300">&mdash;</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-left font-medium text-gray-500">
                                    {{ $row->scheduled_end_date?->format('M d, Y') ?? '--' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-gray-400 font-medium">
                                    Nothing needs attention right now.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>