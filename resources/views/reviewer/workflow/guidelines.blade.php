<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Review Guidelines: ') }} {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    <div class="max-w-7xl mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 space-y-6">

        <a href="{{ route('reviewer.dashboard') }}"
           class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-2">
            <svg xmlns="http://www.w3.org/2000/svg"
                 class="w-3.5 h-3.5 mr-1"
                 fill="none"
                 viewBox="0 0 24 24"
                 stroke="currentColor">
                <path stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>

        <div class="space-y-6">

            <!-- ================= INTERACTIVE WORKFLOW TRACKER COMPONENT ================= -->
            <x-reviewer-tracker :manuscript="$manuscript" viewingStage="guidelines" />
            <!-- ================= END TRACKER ================= -->

            <!-- Main Guidelines Card -->
            <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-6 text-gray-900 space-y-4 border-l-4 border-l-[#11244E]">

                <div class="border-b pb-3 space-y-1">
                    <h3 class="text-lg font-bold text-gray-900">
                        Peer Review Guidelines & Instructions
                    </h3>
                    <p class="text-xs text-gray-500">
                        Please review the guidelines below carefully before proceeding to evaluate the manuscript.
                    </p>
                </div>

                <div class="prose text-xs text-gray-700 space-y-3 leading-relaxed max-w-none bg-gray-50 p-4 rounded-xl border border-gray-200">
                    {!! $manuscript->journal->reviewer_guidelines ?? '<p class="text-gray-500">No reviewer guidelines have been provided for this journal.</p>' !!}
                </div>

                <div class="flex justify-between items-center pt-2">
                    <a href="{{ route('reviewer.dashboard') }}"
                       class="px-4 py-2 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-semibold hover:bg-gray-50/50 hover:text-[#11244E] transition-colors">
                        ← Back to Dashboard
                    </a>

                    <a href="{{ route('reviewer.manuscripts.show', [$manuscript->id, 'review']) }}"
                       class="bg-[#11244E] text-white px-5 py-2 rounded-xl text-xs font-semibold hover:bg-opacity-90 transition shadow-xs">
                        Proceed to Review Form &rarr;
                    </a>
                </div>

            </div>

        </div>
    </div>
</x-app-layout>