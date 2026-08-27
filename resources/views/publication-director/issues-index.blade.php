<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Publication Issues
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">

            @if(session('success'))
                <div class="mb-4 p-4 bg-green-100 text-green-700 rounded">
                    {{ session('success') }}
                </div>
            @endif

            <form method="GET" action="{{ route('publication-director.issues.index') }}"
                  class="bg-white shadow-sm sm:rounded-lg p-4 mb-6 flex flex-wrap items-end gap-4">
                <div>
                    <x-input-label for="journal_id" value="Journal" />
                    <select id="journal_id" name="journal_id" onchange="this.form.submit()"
                            class="mt-1 block rounded-md border-gray-300 text-sm">
                        <option value="">All journals</option>
                        @foreach($journals as $j)
                            <option value="{{ $j->id }}" @selected(request('journal_id') == $j->id)>{{ $j->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <x-input-label for="stage" value="Stage" />
                    <select id="stage" name="stage" onchange="this.form.submit()"
                            class="mt-1 block rounded-md border-gray-300 text-sm">
                        <option value="">All stages</option>
                        @foreach(['draft_preparation' => 'Draft Preparation', 'layout_compilation' => 'Layout Compilation', 'issue_proofreading' => 'Issue Proofreading', 'publication' => 'Publication'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('stage') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                @if(request('journal_id') || request('stage'))
                    <a href="{{ route('publication-director.issues.index') }}" class="text-sm text-gray-500 hover:text-gray-800">
                        Clear filters
                    </a>
                @endif
            </form>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Journal</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vol / Issue</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stage</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Publish Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($issues as $issue)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-gray-700">{{ $issue->journal->title }}</td>
                                <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900">
                                    Vol. {{ $issue->volume }}, No. {{ $issue->issue_number }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-[11px] font-semibold rounded-full bg-blue-100 text-blue-800 uppercase">
                                        {{ str_replace('_', ' ', $issue->stage) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-gray-500">
                                    {{ $issue->publish_date?->format('M j, Y') ?? '—' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($issue->is_published)
                                        <span class="text-emerald-700 font-semibold">Live</span>
                                    @elseif($issue->is_locked)
                                        <span class="text-amber-700 font-semibold">Locked</span>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <a href="{{ route('issues.show', $issue) }}" class="text-blue-600 hover:text-blue-900 font-medium">
                                        View
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-gray-400 italic">
                                    No issues match these filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</x-app-layout>