<x-app-layout>
    <div class="max-w-4xl mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 font-sans text-xs space-y-4">
        
        <div>
            <a href="{{ route('eic.journals.index') }}" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-900 mb-2 transition">
                ← Back
            </a>
            <h1 class="text-xl font-bold text-[#11244E]">Journal Details</h1>
            <p class="text-xs text-gray-600 mt-0.5">Comprehensive overview, metadata, and editorial assignments.</p>
        </div>

        <div class="bg-white overflow-hidden shadow-xs rounded-2xl border border-gray-200 p-6 space-y-6">

            @if($journal->cover_image_path)
                <img src="{{ asset('storage/' . $journal->cover_image_path) }}"
                     alt="Cover Image"
                     class="w-full h-64 object-cover rounded-xl border border-gray-100">
            @endif

            <div>
                <h1 class="text-xl font-bold text-[#11244E]">
                    {{ $journal->title }} ({{ $journal->acronym }})
                </h1>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-gray-700 bg-gray-50/50 p-4 rounded-xl border border-gray-100">
                <p>
                    <strong class="text-gray-900">Abbreviation:</strong>
                    <span class="text-gray-600">{{ $journal->abbreviation }}</span>
                </p>

                <p>
                    <strong class="text-gray-900">ISSN (Online):</strong>
                    <span class="font-mono text-gray-600">{{ $journal->online_issn }}</span>
                </p>

                {{-- Editor-in-Chief --}}
                <p>
                    <strong class="text-gray-900">Editor-in-Chief:</strong>
                    <span class="text-gray-600">
                        {{ $journal->eic->first_name ?? 'Unassigned' }}
                        {{ $journal->eic->last_name ?? '' }}
                    </span>
                </p>

                {{-- TWG Coordinator --}}
                <p>
                    <strong class="text-gray-900">TWG Coordinator:</strong>
                    <span class="text-gray-600">
                        {{ $journal->twgCoordinator->first_name ?? 'Unassigned' }}
                        {{ $journal->twgCoordinator->last_name ?? '' }}
                    </span>
                </p>
            </div>

            <div class="prose max-w-none space-y-2">
                <h3 class="font-bold text-sm text-[#11244E]">Description</h3>
                <div class="text-gray-600 leading-relaxed">
                    {!! $journal->description !!}
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 pt-4 border-t border-gray-100">
                <div class="flex items-center gap-3">
                    <a href="{{ route('eic.journals.staff', $journal) }}"
                       class="bg-[#11244E] hover:bg-[#1E386B] text-white px-4 py-2 rounded-xl font-semibold transition shadow-xs">
                        View Staff
                    </a>

                    <a href="{{ route('eic.journals.staff.manage', $journal) }}"
                       class="bg-[#11244E] hover:bg-[#1E386B] text-white px-4 py-2 rounded-xl font-semibold transition shadow-xs">
                        Manage Roster
                    </a>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>