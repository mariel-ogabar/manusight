@props(['row', 'canManage' => false, 'showInternal' => true, 'showActions' => false])

{{-- One stage in the Scheduled-vs-Actual table. $row is built by timeline-estimation-modal. --}}
@php
    $badge = fn (string $text, string $tone) => '<span class="px-2 py-0.5 rounded-full text-[11px] font-semibold ' . $tone . '">' . e($text) . '</span>';
    $stageKey = $row['key'];
@endphp

<tr class="{{ $row['status'] === 'skipped' ? 'bg-gray-50 text-gray-400' : 'hover:bg-gray-50' }} transition-colors">
    <td class="px-4 py-3 align-top">
        <p class="font-semibold {{ $row['status'] === 'skipped' ? 'text-gray-400' : 'text-gray-900' }}">{{ $row['label'] }}</p>
        <div class="flex flex-wrap gap-1 mt-1">
            @if($row['status'] === 'skipped') {!! $badge('Skipped', 'bg-gray-200 text-gray-600') !!} @endif
            @if($row['adjusted'])             {!! $badge('Adjusted', 'bg-blue-50 text-blue-700 border border-blue-200') !!} @endif
            @if($row['locked'])               {!! $badge('Locked', 'bg-amber-50 text-amber-700 border border-amber-200') !!} @endif
            @if($row['shift'])                {!! $badge('Shifted ' . ($row['shift'] > 0 ? '+' : '') . $row['shift'] . ' d', 'bg-purple-50 text-purple-700 border border-purple-200') !!} @endif
            @if($showInternal && $row['request_pending']) {!! $badge('Change requested: ' . $row['request_pending'] . ' d', 'bg-indigo-50 text-indigo-700 border border-indigo-200') !!} @endif
            @if($showInternal && $row['alert']) {!! $badge($row['alert'], 'bg-red-50 text-red-700 border border-red-200') !!} @endif
        </div>
    </td>
    @if($showInternal)
        <td class="px-4 py-3 text-center align-top text-gray-700">{{ $row['ml'] !== null ? number_format($row['ml'], 1) . ' days' : '—' }}</td>
    @endif
    <td class="px-4 py-3 text-center align-top font-semibold text-gray-900">{{ $row['scheduled'] !== null && $row['status'] !== 'skipped' ? $row['scheduled'] . ' days' : '—' }}</td>
    <td class="px-4 py-3 text-center align-top text-gray-700">
        @if($row['actual'] !== null)
            {{ number_format($row['actual'], 1) }} days
        @elseif($row['status'] === 'in_progress')
            <span class="text-blue-600 font-semibold italic">In Progress</span>
        @else
            <span class="text-gray-400">—</span>
        @endif
    </td>
    <td class="px-4 py-3 text-center align-top font-mono text-gray-600">{{ $row['status'] === 'skipped' ? '—' : $row['dates'] }}</td>
    @if($canManage || $showActions)
        <td class="px-4 py-3 align-top">
            <div class="flex items-center justify-end gap-1">
                @if($canManage && $row['editable'])
                    <button type="button" @click="open('{{ $stageKey }}')" title="Adjust {{ $row['label'] }}" aria-label="Adjust {{ $row['label'] }}" class="p-1.5 rounded-lg text-gray-500 hover:text-[#11244E] hover:bg-blue-50 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536M9 13l6.768-6.768a2 2 0 112.828 2.828L11.828 15.83a4 4 0 01-1.414.94L6 18l1.23-4.414A4 4 0 019 13z"/></svg>
                    </button>
                @endif
                @if($canManage && $row['status'] !== 'completed' && $row['status'] !== 'skipped')
                    <button type="button" @click="lock('{{ $stageKey }}', {{ $row['locked'] ? 'true' : 'false' }})" title="{{ $row['locked'] ? 'Unlock' : 'Lock' }} {{ $row['label'] }}" aria-label="{{ $row['locked'] ? 'Unlock' : 'Lock' }} {{ $row['label'] }}" class="p-1.5 rounded-lg cursor-pointer {{ $row['locked'] ? 'text-amber-600 bg-amber-50' : 'text-gray-400 hover:text-gray-600 hover:bg-gray-100' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $row['locked'] ? 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z' : 'M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z' }}"/></svg>
                    </button>
                @endif
                @if($row['requestable'] && ! $row['request_pending'])
                    <button type="button" @click="openRequest('{{ $stageKey }}')" class="px-2.5 py-1 text-[11px] font-semibold rounded-lg bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 cursor-pointer">Request change</button>
                @endif
            </div>
        </td>
    @endif
</tr>

@if($canManage && $row['ml_pending'])
    <tr class="bg-blue-50/60">
        <td colspan="{{ $showInternal ? 6 : 5 }}" class="px-4 py-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-[#11244E]">
                    <span class="font-semibold">Updated ML estimate available for {{ $row['label'] }}:</span>
                    {{ number_format($row['ml'], 1) }} days{{ $row['previous_ml'] !== null ? ' (was ' . number_format($row['previous_ml'], 1) . ')' : '' }}. Your schedule is {{ $row['scheduled'] }} days and has not changed.
                </p>
                <div class="flex gap-2">
                    <button type="button" @click="mlAction('{{ $stageKey }}', 'apply-ml')" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-[#11244E] text-white hover:bg-[#0c1a3a] cursor-pointer">Apply ML update</button>
                    <button type="button" @click="mlAction('{{ $stageKey }}', 'keep')" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 cursor-pointer">Keep current schedule</button>
                </div>
            </div>
        </td>
    </tr>
@endif
