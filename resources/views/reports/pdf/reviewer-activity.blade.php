@extends('reports.pdf.layout')

@section('content')
    @include('reports.pdf._data-table', ['emptyMessage' => 'No review activity matches these filters.'])

    <table class="totals">
        <tr><td>Total assignments: {{ number_format($totalRows) }} &nbsp;|&nbsp; Reviews completed: {{ number_format($totalCompleted) }}</td></tr>
    </table>
@endsection
