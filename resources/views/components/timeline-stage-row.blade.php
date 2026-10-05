@props(['row', 'canManage' => false, 'showInternal' => true, 'showActions' => false])

{{-- One stage in the Scheduled-vs-Actual table. $row is built by timeline-estimation-modal. --}}
@php
    $badge = fn (string $text, string $tone) => '<span class="px-2 py-0.5 rounded-full text-[11px] font-semibold ' . $tone . '">' . e($text) . '</span>';
    $stageKey = $row['key'];
    $monitor  = $row['monitor'] ?? null;
    $columns  = 4 + ($showInternal ? 1 : 0) + (($canManage || $showActions) ? 1 : 0);
    $fmtDate  = fn (?string $d) => $d ? \Carbon\Carbon::parse($d)->format('M j, Y') : '—';
@endphp

<tr class="{{ $row['status'] === 'skipped' ? 'bg-gray-50 text-gray-400' : 'hover:bg-gray-50' }} transition-colors">
    <td class="px-4 py-3 align-top">
        <p class="font-semibold {{ $row['status'] === 'skipped' ? 'text-gray-400' : 'text-gray-900' }}">{{ $row['label'] }}</p>
        <div class="flex flex-wrap gap-1 mt-1">
            @if($monitor && $monitor['show'])  {!! $badge($monitor['label'], $monitor['badge']) !!} @endif
            @if($row['status'] === 'skipped') {!! $badge('Skipped', 'bg-gray-200 text-gray-600') !!} @endif
            @if($row['adjusted'])             {!! $badge('Adjusted', 'bg-blue-50 text-blue-700 border border-blue-200') !!} @endif
            @if($row['locked'])               {!! $badge('Locked', 'bg-amber-50 text-amber-700 border border-amber-200') !!} @endif
            @if($row['shift'])                {!! $badge('Shifted ' . ($row['shift'] > 0 ? '+' : '') . $row['shift'] . ' d', 'bg-purple-50 text-purple-700 border border-purple-200') !!} @endif
            @if($showInternal && $row['request_pending']) {!! $badge('Change requested: ' . $row['request_pending'] . ' d', 'bg-indigo-50 text-indigo-700 border border-indigo-200') !!} @endif
            @if($showInternal && $row['alert'] && ! ($monitor && $monitor['status'] === 'overdue' && str_starts_with($row['alert'], 'Overdue'))) {!! $badge($row['alert'], 'bg-red-50 text-red-700 border border-red-200') !!} @endif
        </div>
        @if($monitor && $monitor['show'])
            @if($monitor['countdown'])
                <p class="mt-1 text-[11px] {{ $monitor['countdown_tone'] }}" data-countdown>{{ $monitor['countdown'] }}@if($monitor['day_label']) <span class="text-gray-400 font-normal">&bull; {{ $monitor['day_label'] }}</span>@endif</p>
            @elseif($monitor['day_label'] && $monitor['status'] !== 'completed')
                <p class="mt-1 text-[11px] text-gray-500">{{ $monitor['day_label'] }}</p>
            @endif
            @if($monitor['blocked_reason'])
                <p class="mt-1 text-[11px] italic text-gray-500" data-blocked-reason>Blocked: {{ $monitor['blocked_reason'] }}</p>
            @endif
            <button type="button" @click="details['{{ $stageKey }}'] = ! details['{{ $stageKey }}']" class="mt-1 text-[11px] font-semibold text-blue-700 hover:underline cursor-pointer" data-view-details>
                <span x-text="details['{{ $stageKey }}'] ? 'Hide details' : 'View details'">View details</span>
            </button>
        @endif
    </td>
    @if($showInternal)
        <td class="px-4 py-3 text-center align-top text-gray-700">{{ $row['ml'] !== null ? number_format($row['ml'], 1) . ' days' : '—' }}</td>
    @endif
    @php $unscheduled = ($row['manual'] ?? false) && ! ($row['dates_set'] ?? true) && ! in_array($row['status'], ['completed', 'skipped'], true); @endphp
    <td class="px-4 py-3 text-center align-top font-semibold text-gray-900">{{ $row['scheduled'] !== null && $row['status'] !== 'skipped' && ! $unscheduled ? $row['scheduled'] . ' days' : '—' }}</td>
    <td class="px-4 py-3 text-center align-top text-gray-700">
        @if($row['actual'] !== null)
            {{ number_format($row['actual'], 1) }} days
        @elseif($row['status'] === 'in_progress')
            <span class="text-blue-600 font-semibold italic">In Progress</span>
        @else
            <span class="text-gray-400">—</span>
        @endif
    </td>
    <td class="px-4 py-3 text-center align-top font-mono text-gray-600">
        @if($unscheduled)
            <span class="font-sans italic text-gray-400">Not scheduled</span>
            @if($canManage && $row['editable'])
                <button type="button" @click="open('{{ $stageKey }}')" class="block mx-auto mt-1 font-sans px-2.5 py-1 text-[11px] font-semibold rounded-lg bg-[#11244E] text-white hover:bg-[#0c1a3a] cursor-pointer" data-set-dates>Set dates</button>
            @endif
        @else
            {{ $row['status'] === 'skipped' ? '—' : $row['dates'] }}
        @endif
    </td>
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

@if($monitor && $monitor['show'])
    <tr x-show="details['{{ $stageKey }}']" style="display: none;" class="bg-gray-50/70" data-details="{{ $stageKey }}">
        <td colspan="{{ $columns }}" class="px-4 py-3">
            <dl class="grid grid-cols-2 sm:grid-cols-4 gap-x-6 gap-y-2 text-[11px]">
                <div><dt class="text-gray-400 uppercase tracking-wide">Status</dt><dd class="font-semibold text-gray-800">{{ $monitor['label'] }}</dd></div>
                <div><dt class="text-gray-400 uppercase tracking-wide">Current deadline</dt><dd class="font-semibold text-gray-800">{{ $fmtDate($monitor['current_end']) }}</dd></div>
                @if($monitor['original_end'] && $monitor['original_end'] !== $monitor['current_end'])
                    <div><dt class="text-gray-400 uppercase tracking-wide">Original deadline</dt><dd class="font-semibold text-gray-800">{{ $fmtDate($monitor['original_end']) }}</dd></div>
                @endif
                @if($monitor['responsible_role'] && $monitor['status'] !== 'completed')
                    <div><dt class="text-gray-400 uppercase tracking-wide">Waiting on</dt><dd class="font-semibold text-gray-800">{{ ucwords(str_replace('_', ' ', $monitor['responsible_role'])) }}</dd></div>
                @endif
            </dl>
            @if($showInternal && count($monitor['reasons']))
                <ul class="mt-2 list-disc list-inside text-[11px] text-gray-600 space-y-0.5">
                    @foreach($monitor['reasons'] as $reason)<li>{{ $reason }}</li>@endforeach
                </ul>
            @endif
        </td>
    </tr>
@endif

@if($canManage && $row['ml_card'])
    @php
        $card   = $row['ml_card'];
        $isRisk = $card['kind'] === 'risk';
    @endphp
    <tr class="{{ $isRisk ? 'bg-red-50/70' : 'bg-blue-50/60' }}" data-ml-card="{{ $card['kind'] }}">
        <td colspan="{{ $columns }}" class="px-4 py-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="text-xs {{ $isRisk ? 'text-red-800' : 'text-[#11244E]' }}">
                    <p class="text-[10px] font-bold tracking-wider">{{ $card['title'] }}</p>
                    <p class="mt-0.5">
                        <span class="font-semibold">{{ $row['label'] }}:</span>
                        @if($card['previous'] !== null) ML estimate changed from {{ number_format($card['previous'], 0) }} to {{ number_format($card['new'], 0) }} days. @else ML now estimates {{ number_format($card['new'], 0) }} days. @endif
                        Current schedule: {{ $card['scheduled'] }} days{{ $isRisk ? ', so this stage may run late' : '' }}. The schedule has not changed.
                    </p>
                </div>
                <div class="flex gap-2">
                    <button type="button" @click="mlAction('{{ $stageKey }}', 'apply-ml')" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-[#11244E] text-white hover:bg-[#0c1a3a] cursor-pointer">Apply ML update</button>
                    <button type="button" @click="mlAction('{{ $stageKey }}', 'keep')" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 cursor-pointer">Keep current schedule</button>
                    @if($row['editable'])
                        <button type="button" @click="open('{{ $stageKey }}')" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 cursor-pointer">Adjust</button>
                    @endif
                </div>
            </div>
        </td>
    </tr>
@endif
