<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Review Guidelines: ') }} {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full">
        <a href="{{ route('reviewer.dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>

        <div class="space-y-6">
            <x-reviewer-tracker :manuscript="$manuscript" viewingStage="guidelines" />

            <div class="bg-white p-6 shadow sm:rounded-lg space-y-4">
                <h3 class="text-lg font-bold text-gray-900 border-b pb-3">Peer Review Guidelines & Instructions</h3>
                <div class="prose text-xs text-gray-700 space-y-3 leading-relaxed max-w-none">
                    {!! $manuscript->journal->reviewer_guidelines ?? '<p class="text-gray-500">No reviewer guidelines have been provided for this journal.</p>' !!}
                </div>

                <div class="pt-4 flex justify-end">
                    <a href="{{ route('reviewer.manuscripts.show', [$manuscript->id, 'review']) }}" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md transition">
                        Proceed to Review Form &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>