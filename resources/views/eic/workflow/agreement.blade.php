<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Manuscript Tracking: ') }} {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full">
        
        <a href="{{ route('eic.journals.manuscripts', $manuscript->journal_id) }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>

        <div class="space-y-6">

            <!-- ================= EIC TRACKER COMPONENT ================= -->
            <x-eic-tracker :manuscript="$manuscript" :stage="$stage" />
            <!-- ================= END EIC TRACKER ================= -->

            @php
                $eicStagesOrder = [
                    'submission' => 1,
                    'initial_assessment' => 2,
                    'agreement_confirmation' => 2,
                    'editor_assignment' => 3,
                    'peer_review' => 3,
                    'revision' => 4,
                    'production' => 5,
                    'publication' => 6,
                ];

                $currentDbStage = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'initial_assessment') : ($manuscript->stage ?? 'initial_assessment');
                $dbWeight = $eicStagesOrder[$currentDbStage] ?? 1;
                $thisWeight = $eicStagesOrder['agreement_confirmation'] ?? 2;

                $isAgreementCompleted = $dbWeight > $thisWeight;
            @endphp

            @if($isAgreementCompleted)
                <!-- KUNG TAPOS NA / NAKAPAG-AGREE NA ANG AUTHOR -->
                <div class="bg-white p-8 shadow sm:rounded-lg text-center space-y-4">
                    <div class="w-16 h-16 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900">Author Agreement Completed</h3>
                    <p class="text-sm text-gray-600 max-w-md mx-auto">
                        The author has successfully read, understood, and agreed to the publication terms and conditions. The workflow has moved forward to Editor Assignment.
                    </p>
                    <div>
                        <a href="{{ route('eic.journals.manuscripts', $manuscript->journal_id) }}" class="px-5 py-2.5 bg-gray-200 text-gray-700 rounded-xl text-sm font-bold hover:bg-gray-300 transition">
                            ← Back to Dashboard
                        </a>
                    </div>
                </div>
            @else
                <!-- KUNG NAGHIHINTAY PA RIN SA AUTHOR -->
                <div class="bg-white p-8 shadow sm:rounded-lg text-center space-y-4">
                    <div class="w-16 h-16 bg-yellow-100 text-yellow-600 rounded-full flex items-center justify-center mx-auto">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900">Waiting for Author Agreement</h3>
                    <p class="text-sm text-gray-600 max-w-md mx-auto">
                        The manuscript has passed initial assessment and is currently awaiting the author's confirmation of the publication terms and agreement. Editor assignment will be unlocked once completed.
                    </p>
                    <div>
                        <a href="{{ route('eic.journals.manuscripts', $manuscript->journal_id) }}" class="px-5 py-2.5 bg-gray-200 text-gray-700 rounded-xl text-sm font-bold hover:bg-gray-300 transition">
                            ← Back to Dashboard
                        </a>
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>