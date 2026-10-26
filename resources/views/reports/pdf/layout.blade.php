<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 28px 30px 48px 30px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #1f2937; }

        /* Letterhead */
        .letterhead { width: 100%; border-collapse: collapse; border-bottom: 2px solid #11244E; }
        .letterhead td { border: 0; padding: 0 0 8px 0; vertical-align: middle; }
        .logo-cell { width: 52px; }
        .logo-cell img { width: 44px; height: 44px; }
        .org { font-size: 17px; font-weight: bold; color: #11244E; letter-spacing: 2px; }
        .org-sub { font-size: 8px; color: #6b7280; margin-top: 1px; }
        .ref-cell { text-align: right; font-size: 8px; color: #374151; line-height: 1.5; }

        .report-title { text-align: center; margin: 12px 0 2px 0; font-size: 14px; font-weight: bold; color: #11244E; text-transform: uppercase; letter-spacing: 1px; }
        .report-sub { text-align: center; font-size: 9px; color: #6b7280; margin-bottom: 10px; }

        /* Report details */
        .details { width: 100%; border-collapse: collapse; margin-bottom: 10px; border: 1px solid #d1d5db; }
        .details td { border: 0; padding: 3px 8px; vertical-align: top; font-size: 8.5px; }
        .details .k { width: 14%; color: #6b7280; font-weight: bold; }
        .details .v { width: 36%; color: #111827; }
        .details tr:nth-child(odd) td { background: #f9fafb; }

        /* Summary cards */
        .summary { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 10px -6px; }
        .summary td { border: 1px solid #d1d5db; background: #f3f4f6; padding: 6px 8px; text-align: center; }
        .summary .num { font-size: 15px; font-weight: bold; color: #11244E; }
        .summary .lbl { font-size: 7.5px; color: #6b7280; text-transform: uppercase; letter-spacing: .5px; margin-top: 1px; }

        .section-title { font-size: 9px; font-weight: bold; color: #11244E; text-transform: uppercase; letter-spacing: .5px; margin: 8px 0 4px 0; }

        /* Data table */
        table.data { width: 100%; border-collapse: collapse; table-layout: fixed; border: 1px solid #cbd5e1; }
        table.data thead { display: table-header-group; }
        table.data th { background: #11244E; color: #ffffff; text-align: left; padding: 6px 5px; font-size: 7.5px; text-transform: uppercase; letter-spacing: .3px; border: 1px solid #11244E; border-right-color: #2b4278; vertical-align: middle; }
        table.data td { border: 1px solid #e2e8f0; padding: 5px; vertical-align: top; font-size: 8px; line-height: 1.35; word-wrap: break-word; }
        table.data tr { page-break-inside: avoid; }
        table.data tbody tr:nth-child(even) td { background: #f6f8fb; }
        table.data .c { text-align: center; }
        table.data .nw { white-space: nowrap; }
        table.data .brk { word-break: break-all; }
        table.data .idx { text-align: center; color: #6b7280; }
        table.data .nil { color: #9ca3af; }
        table.data .ttl { font-weight: bold; color: #11244E; }
        .empty { text-align: center; padding: 22px 10px; color: #6b7280; font-style: italic; background: #f9fafb; }

        .st { font-weight: bold; }
        .st-done { color: #166534; }
        .st-prog { color: #1d4ed8; }
        .st-wait { color: #b45309; }
        .st-stop { color: #b91c1c; }

        /* Breakdown table */
        table.breakdown { width: 50%; border-collapse: collapse; margin-bottom: 10px; border: 1px solid #cbd5e1; }
        table.breakdown th { background: #11244E; color: #ffffff; text-align: left; padding: 5px 8px; font-size: 7.5px; text-transform: uppercase; letter-spacing: .3px; }
        table.breakdown td { border-bottom: 1px solid #e2e8f0; padding: 4px 8px; font-size: 8.5px; }
        table.breakdown tbody tr:nth-child(even) td { background: #f6f8fb; }
        table.breakdown .n { text-align: right; width: 55px; }
        table.breakdown tfoot td { background: #e5e9f2; border-top: 1.5px solid #11244E; border-bottom: 0; font-weight: bold; color: #11244E; }
        table.breakdown th.n { text-align: right; }

        /* Totals line under the data table */
        table.totals { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.totals td { background: #e5e9f2; border-top: 1.5px solid #11244E; padding: 5px 8px; font-size: 9px; font-weight: bold; color: #11244E; text-align: right; }

        /* Signatory */
        .signatory { margin-top: 34px; page-break-inside: avoid; width: 100%; border-collapse: collapse; }
        .signatory td { border: 0; vertical-align: bottom; padding: 0; }
        .sig-box { width: 38%; text-align: center; }
        .sig-label { text-align: left; font-size: 8px; color: #6b7280; margin-bottom: 30px; }
        .sig-line { border-top: 1px solid #111827; padding-top: 3px; }
        .sig-name { font-size: 9.5px; font-weight: bold; color: #111827; }
        .sig-role { font-size: 8px; color: #374151; }
        .sig-date { font-size: 8px; color: #6b7280; margin-top: 2px; }
        .sig-spacer { width: 62%; }
        .end-note { text-align: center; font-size: 7.5px; color: #9ca3af; margin-top: 14px; }
    </style>
</head>
<body>
    {{-- Page footer with page numbers (DomPDF) --}}
    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->getFont('DejaVu Sans', 'normal');
            $w = $pdf->get_width(); $h = $pdf->get_height();
            $pdf->page_text(30, $h - 30, "Manusight · {{ $reportNo }}", $font, 7, [0.61, 0.64, 0.69]);
            $pdf->page_text($w - 90, $h - 30, "Page {PAGE_NUM} of {PAGE_COUNT}", $font, 7, [0.61, 0.64, 0.69]);
        }
    </script>

    {{-- Letterhead / header --}}
    <table class="letterhead">
        <tr>
            @if($logoData)
                <td class="logo-cell"><img src="{{ $logoData }}" alt="Logo"></td>
            @endif
            <td>
                <div class="org">MANUSIGHT</div>
                <div class="org-sub">Manuscript Management and Publication System</div>
            </td>
            <td class="ref-cell">
                <strong>Report No.:</strong> {{ $reportNo }}<br>
                <strong>Date Generated:</strong> {{ $generatedDate }}
            </td>
        </tr>
    </table>

    <div class="report-title">{{ $title }}</div>
    <div class="report-sub">{{ $rangeLabel }}: {{ $rangeDates }}</div>

    {{-- Report details --}}
    <table class="details">
        <tr>
            <td class="k">Date Range</td>
            <td class="v">{{ $rangeDates }} ({{ $rangeLabel }})</td>
            <td class="k">Generated By</td>
            <td class="v">{{ $generatedBy }}</td>
        </tr>
        <tr>
            <td class="k">Based On</td>
            <td class="v">{{ $dateBasis }}</td>
            <td class="k">Position</td>
            <td class="v">{{ $generatedRole }}</td>
        </tr>
        <tr>
            <td class="k">Filters</td>
            <td class="v">
                @php
                    $extra = collect($filterSummary)->except(['Period', 'Academic Year']);
                @endphp
                @forelse($extra as $label => $value){{ $label }}: {{ $value }}@if(! $loop->last); @endif
                @empty None (all records)
                @endforelse
            </td>
            <td class="k">Date Generated</td>
            <td class="v">{{ $generatedAt }}</td>
        </tr>
    </table>

    {{-- Summary figures --}}
    @if(! empty($summary))
        <table class="summary">
            <tr>
                @foreach($summary as $label => $value)
                    <td>
                        <div class="num">{{ $value }}</div>
                        <div class="lbl">{{ $label }}</div>
                    </td>
                @endforeach
            </tr>
        </table>
    @endif

    @if(! empty($breakdown))
        @php
            $breakdownTotal = collect($breakdown)->sum('count');
            $breakdownLabel = $breakdownTitle === 'Published per Journal' ? 'Journal' : 'Status';
        @endphp
        <div class="section-title">{{ $breakdownTitle }}</div>
        <table class="breakdown">
            <thead>
                <tr>
                    <th>{{ $breakdownLabel }}</th>
                    <th class="n">Count</th>
                    <th class="n">Share</th>
                </tr>
            </thead>
            <tbody>
                @foreach($breakdown as $b)
                    <tr>
                        <td>{{ $b['label'] }}</td>
                        <td class="n">{{ number_format($b['count']) }}</td>
                        <td class="n">{{ $breakdownTotal > 0 ? number_format($b['count'] / $breakdownTotal * 100, 1) . '%' : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td>Total</td>
                    <td class="n">{{ number_format($breakdownTotal) }}</td>
                    <td class="n">100%</td>
                </tr>
            </tfoot>
        </table>
    @endif

    <div class="section-title">Detailed Records</div>
    @yield('content')

    {{-- Signatory --}}
    <table class="signatory">
        <tr>
            <td class="sig-spacer"></td>
            <td class="sig-box">
                <div class="sig-label">Prepared by:</div>
                <div class="sig-line">
                    <div class="sig-name">{{ $generatedBy }}</div>
                    <div class="sig-role">{{ $generatedRole }}</div>
                    <div class="sig-date">Date: {{ $generatedDate }}</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="end-note">*** End of report ***</div>
</body>
</html>
