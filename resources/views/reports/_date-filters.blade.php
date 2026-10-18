{{-- Shared date filters. Expects $filters and $academicYears. --}}
<div>
    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1">Academic Year</label>
    <select name="academic_year" class="w-full border border-gray-200 rounded-xl text-xs py-2 px-3">
        <option value="">All</option>
        @foreach($academicYears as $year)
            <option value="{{ $year }}" @selected(($filters['academic_year'] ?? '') === $year)>{{ $year }}</option>
        @endforeach
    </select>
</div>
<div>
    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1">From</label>
    <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="w-full border border-gray-200 rounded-xl text-xs py-2 px-3">
</div>
<div>
    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1">To</label>
    <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="w-full border border-gray-200 rounded-xl text-xs py-2 px-3">
</div>
