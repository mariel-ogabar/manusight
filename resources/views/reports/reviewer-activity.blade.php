<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $title }}</h2>
    </x-slot>

    <div class="max-w-[1200px] mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 font-sans text-xs space-y-4">

        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div>
                @if($isStaffView)
                    <a href="{{ route('reports.index') }}" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-900 mb-2 transition">← Back to Reports</a>
                @endif
                <h1 class="text-xl font-bold text-[#11244E]">{{ $title }}</h1>
                <p class="text-xs text-gray-600 mt-0.5">
                    {{ $isStaffView ? 'Manuscripts reviewed, by reviewer, period or journal.' : 'Manuscripts you were invited to review.' }}
                </p>
            </div>
            <a href="{{ request()->fullUrlWithQuery(['format' => 'pdf', 'page' => null]) }}"
               class="inline-flex items-center justify-center gap-1.5 bg-[#11244E] hover:bg-[#1E386B] text-white px-4 py-2 rounded-xl text-xs font-bold shadow-sm transition">
                Download PDF
            </a>
        </div>

        @if($errors->any())
            <div class="p-4 bg-red-50 text-red-600 rounded-xl border border-red-200">
                @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        {{-- Filters --}}
        <form method="GET" action="{{ route('reports.reviewer-activity') }}"
              class="border border-gray-200 rounded-2xl bg-white p-4 shadow-xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                @if($isStaffView)
                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1">Reviewer</label>
                        <select name="reviewer_id" class="w-full border border-gray-200 rounded-xl text-xs py-2 px-3">
                            <option value="">All</option>
                            @foreach($reviewerOptions as $reviewer)
                                <option value="{{ $reviewer['id'] }}" @selected((int) ($filters['reviewer_id'] ?? 0) === $reviewer['id'])>{{ $reviewer['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @include('reports._date-filters')

                <div>
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1">Journal</label>
                    <select name="journal_id" class="w-full border border-gray-200 rounded-xl text-xs py-2 px-3">
                        <option value="">All</option>
                        @foreach($journalOptions as $journal)
                            <option value="{{ $journal->id }}" @selected((int) ($filters['journal_id'] ?? 0) === $journal->id)>{{ $journal->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1">Status</label>
                    <select name="status" class="w-full border border-gray-200 rounded-xl text-xs py-2 px-3">
                        <option value="">All</option>
                        @foreach(['invited' => 'Invited', 'in_progress' => 'In Progress', 'completed' => 'Completed', 'declined' => 'Declined', 'cancelled' => 'Cancelled'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="bg-[#11244E] hover:bg-[#1E386B] text-white px-4 py-2 rounded-xl text-xs font-bold transition">Apply</button>
                    <a href="{{ route('reports.reviewer-activity') }}" class="px-4 py-2 rounded-xl text-xs font-bold border border-gray-200 text-gray-600 hover:bg-gray-50 transition">Reset</a>
                </div>
            </div>
            <p class="text-[11px] text-gray-400 mt-2">Dates filter by the date the reviewer was invited. If an academic year is selected, it is used instead of the From/To dates.</p>

            @include('reports._column-picker')
        </form>

        {{-- Results --}}
        <div class="border border-gray-200 rounded-2xl bg-white overflow-hidden shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full divide-y divide-gray-100 border-collapse table-auto">
                    <thead>
                        <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-wider bg-white">
                            @foreach($columns as $label)
                                <th class="px-3 py-3 text-left">{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50 text-gray-700">
                        @forelse($rows as $row)
                            <tr class="align-top">
                                @foreach($columns as $key => $label)
                                    <td class="px-3 py-3
                                        {{ $key === 'title' ? 'font-semibold text-[#11244E]' : '' }}
                                        {{ $key === 'status' ? 'font-semibold' : '' }}
                                        {{ $key === 'round' ? 'text-center' : '' }}
                                        {{ in_array($key, ['reference_no', 'date_invited', 'date_responded', 'due_date', 'date_completed', 'status']) ? 'whitespace-nowrap' : '' }}">
                                        {{ $row[$key] }}
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($columns) }}" class="px-4 py-10 text-center text-gray-400">
                                    No review activity matches these filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-gray-100 text-gray-600 font-semibold">
                Total assignments: {{ $totalRows }} &nbsp;|&nbsp; Reviews completed: {{ $totalCompleted }}
            </div>
        </div>

        <div>{{ $rows->links() }}</div>
    </div>
</x-app-layout>
