{{--
    Shared records table for the PDF reports.
    Expects: $columns (key => label), $rows, $emptyMessage.
    Column widths are relative weights, normalised to 100% so any column
    selection still fills the page and nothing is squeezed.
--}}
@php
    $meta = [
        'reviewer'       => ['w' => 12],
        'reference_no'   => ['w' => 9,  'cls' => 'nw'],
        'title'          => ['w' => 27, 'cls' => 'ttl'],
        'author'         => ['w' => 12],
        'co_authors'     => ['w' => 13],
        'journal'        => ['w' => 15],
        'volume_issue'   => ['w' => 8,  'cls' => 'nw'],
        'doi'            => ['w' => 14, 'cls' => 'brk'],
        'published_at'   => ['w' => 9,  'cls' => 'c nw', 'th' => 'c'],
        'round'          => ['w' => 4.5, 'cls' => 'c',    'th' => 'c'],
        'review_type'    => ['w' => 8,  'cls' => 'c',     'th' => 'c'],
        'date_invited'   => ['w' => 8.5, 'cls' => 'c nw', 'th' => 'c'],
        'date_responded' => ['w' => 8.5, 'cls' => 'c nw', 'th' => 'c'],
        'due_date'       => ['w' => 8.5, 'cls' => 'c nw', 'th' => 'c'],
        'date_completed' => ['w' => 8.5, 'cls' => 'c nw', 'th' => 'c'],
        'status'         => ['w' => 8,  'cls' => 'c',     'th' => 'c'],
        'recommendation' => ['w' => 11, 'cls' => 'c',     'th' => 'c'],
    ];

    $idxWeight = 3.5;
    $weightSum = $idxWeight;
    foreach ($columns as $key => $label) {
        $weightSum += $meta[$key]['w'] ?? 10;
    }
    $pct = fn ($w) => number_format($w / $weightSum * 100, 2, '.', '') . '%';

    $statusClass = function (string $value): string {
        return match (strtolower($value)) {
            'completed'   => 'st st-done',
            'in progress' => 'st st-prog',
            'invited'     => 'st st-wait',
            'declined', 'cancelled' => 'st st-stop',
            default       => 'st',
        };
    };
@endphp
<table class="data">
    <thead>
        <tr>
            <th class="c" style="width: {{ $pct($idxWeight) }}">No.</th>
            @foreach($columns as $key => $label)
                <th class="{{ $meta[$key]['th'] ?? '' }}" style="width: {{ $pct($meta[$key]['w'] ?? 10) }}">{{ $label }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @forelse($rows as $row)
            <tr>
                <td class="idx">{{ $loop->iteration }}</td>
                @foreach($columns as $key => $label)
                    @php
                        $value = $row[$key] ?? '—';
                        $isNil = $value === '—' || $value === '' || $value === null;
                        $cls = trim(($meta[$key]['cls'] ?? '') . ($isNil ? ' nil c' : ''));
                    @endphp
                    <td class="{{ $cls }}">
                        @if($key === 'status' && ! $isNil)
                            <span class="{{ $statusClass((string) $value) }}">{{ $value }}</span>
                        @else
                            {{ $isNil ? '—' : $value }}
                        @endif
                    </td>
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ count($columns) + 1 }}" class="empty">{{ $emptyMessage }}</td></tr>
        @endforelse
    </tbody>
</table>
