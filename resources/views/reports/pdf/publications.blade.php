@extends('reports.pdf.layout')

@section('content')
    <table>
        <thead>
            <tr>
                @foreach($columns as $label)<th>{{ $label }}</th>@endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    @foreach($columns as $key => $label)
                        <td>{{ $row[$key] }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) }}" class="empty">No published manuscripts match these filters.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="total">Total published: {{ $total }}</div>
@endsection
