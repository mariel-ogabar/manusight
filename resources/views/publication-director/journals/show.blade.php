<x-app-layout>
    <div class="py-12">
        <div class="max-w-4xl mx-auto bg-white p-8 rounded shadow">

            @if($journal->cover_image_path)
                <img src="{{ asset('storage/' . $journal->cover_image_path) }}"
                     alt="Cover Image"
                     class="w-full h-64 object-cover mb-6 rounded">
            @endif

            <h1 class="text-3xl font-bold mb-4">
                {{ $journal->title }} ({{ $journal->acronym }})
            </h1>

            <div class="grid grid-cols-2 gap-4 mb-6 text-gray-700">

                <p>
                    <strong>Abbreviation:</strong>
                    {{ $journal->abbreviation }}
                </p>

                <p>
                    <strong>ISSN (Online):</strong>
                    {{ $journal->online_issn }}
                </p>

                {{-- Editor-in-Chief --}}
                <p>
                    <strong>Editor-in-Chief:</strong>
                    {{ $journal->eic->first_name ?? 'Unassigned' }}
                    {{ $journal->eic->last_name ?? '' }}
                </p>

                {{-- TWG Coordinator --}}
                <p>
                    <strong>TWG Coordinator:</strong>
                    {{ $journal->twgCoordinator->first_name ?? 'Unassigned' }}
                    {{ $journal->twgCoordinator->last_name ?? '' }}
                </p>

            </div>

            <div class="prose max-w-none">
                <h3 class="font-bold text-lg">Description</h3>
                {!! $journal->description !!}
            </div>

            <div class="mt-8">
                <a href="{{ route('publication-director.journals.index') }}"
                   class="bg-gray-500 text-white px-4 py-2 rounded">
                    Back
                </a>

                <a href="{{ route('publication-director.journals.staff', $journal) }}"
                   class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700">
                    View Staff
                </a>

                <a href="{{ route('publication-director.journals.staff.manage', $journal) }}"
                   class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                    Manage Roster
                </a>

                {{-- No dedicated per-journal PD issues route exists — reuse the
                     cross-journal queue's existing journal_id filter (see
                     PublicationIssueController::index()) rather than adding one. --}}
                <a href="{{ route('publication-director.issues.index', ['journal_id' => $journal->id]) }}"
                   class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700">
                    View Issues
                </a>
            </div>

        </div>
    </div>
</x-app-layout>