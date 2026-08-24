<x-app-layout>
    <div class="py-6 px-4 sm:px-6 max-w-[1200px] mx-auto w-full">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h2 class="text-lg font-bold text-gray-900 mb-4">Issue Management</h2>
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="text-[11px] uppercase text-gray-400 border-b">
                        <th class="py-2">Manuscript</th><th>Stage</th><th>Issue</th>
                        <th>Priority</th><th>Status</th><th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($issues as $issue)
                        <tr>
                            <td class="py-3">{{ $issue->manuscript->reference_no }}</td>
                            <td>{{ \App\Http\Controllers\Twg\TwgController::STAGES[$issue->stage] ?? $issue->stage }}</td>
                            <td class="font-semibold">{{ $issue->title }}</td>
                            <td class="capitalize">{{ $issue->priority }}</td>
                            <td class="capitalize">{{ str_replace('_',' ',$issue->status) }}</td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('twg.issues.update-status', $issue) }}">
                                    @csrf @method('PATCH')
                                    <select name="status" onchange="this.form.submit()" class="text-xs border-gray-300 rounded">
                                        @foreach(['open','in_progress','resolved'] as $s)
                                            <option value="{{ $s }}" @selected($issue->status === $s)>{{ ucfirst(str_replace('_',' ',$s)) }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-gray-400 italic">No issues logged.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>

