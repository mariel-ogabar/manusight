@extends('reports.pdf.layout')

@section('content')
    @include('reports.pdf._data-table', ['emptyMessage' => 'No published manuscripts match these filters.'])

    <table class="totals">
        <tr><td>Total published: {{ number_format($total) }}</td></tr>
    </table>
@endsection
