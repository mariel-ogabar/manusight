<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Manuscript Tracking: ') }} {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full">

        <a href="{{ route('dashboard') }}"
           class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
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
            <x-author-tracker :manuscript="$manuscript" :viewingStage="$stage ?? null" />
            <!-- ================= END TRACKER ================= -->

            <!-- Main Agreement Card -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 text-gray-900 space-y-4">

                <h3 class="text-lg font-bold mb-2">
                    Terms and Publication Agreement
                </h3>

                <p class="text-sm text-gray-600">
                    Congratulations! Your manuscript titled
                    <strong>"{{ $manuscript->title }}"</strong>
                    has passed the initial assessment. Before we proceed to the next stages,
                    please read and agree to our publication terms and guidelines.
                </p>

                {{-- Journal-specific publication terms --}}
                <div class="bg-gray-50 p-4 rounded-md border border-gray-200 h-48 overflow-y-auto text-sm text-gray-700 prose max-w-none">
                    {!! $manuscript->journal->terms_and_publication_agreement
                        ?? '<p class="text-gray-500">No publication terms and agreement have been provided for this journal.</p>' !!}
                </div>

                <!-- ================= READ-ONLY LOGIC ================= -->
                @php
                    $stagesOrder = [
                        'initial_assessment' => 1,
                        'agreement_confirmation' => 2,
                        'peer_review' => 3,
                        'final_acceptance' => 4,
                        'copyediting_review' => 5,
                        'cover_approval' => 6,
                        'layout_approval' => 7,
                        'final_proof' => 8,
                        'publication' => 9,
                    ];

                    $dbStageNormalized = $manuscript->stage === 'editor_assignment'
                        ? 'peer_review'
                        : $manuscript->stage;

                    $dbWeight = $stagesOrder[$dbStageNormalized] ?? 1;
                    $thisStageWeight = $stagesOrder['agreement_confirmation'] ?? 2;

                    $isAlreadyAgreed = $dbWeight > $thisStageWeight;
                @endphp

                @if($isAlreadyAgreed)

                    <div class="bg-emerald-50 border border-emerald-200 p-5 rounded-xl space-y-3">

                        <div class="flex items-center space-x-2 text-emerald-800 font-semibold text-sm">
                            <svg class="w-5 h-5 text-emerald-600 flex-shrink-0"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">
                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      stroke-width="2"
                                      d="M5 13l4 4L19 7" />
                            </svg>

                            <span>
                                You have successfully confirmed and agreed to the terms and conditions for this manuscript.
                            </span>
                        </div>

                        <p class="text-xs text-emerald-700">
                            This stage is already completed. Your manuscript is currently moving forward in the workflow.
                        </p>

                    </div>

                @else

                    <form action="{{ route('author.manuscripts.agreement.store', $manuscript) }}"
                          method="POST">
                        @csrf

                        <div class="mb-4 flex items-center">

                            <input type="checkbox"
                                   name="agree_terms"
                                   id="agree_terms"
                                   value="1"
                                   class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500 h-4 w-4"
                                   required>

                            <label for="agree_terms"
                                   class="ml-2 block text-sm text-gray-900 font-medium">
                                I have read, understood, and agreed to the terms and publication conditions.
                            </label>

                        </div>

                        @error('agree_terms')
                            <p class="text-red-500 text-xs mt-1 mb-4">
                                {{ $message }}
                            </p>
                        @enderror

                        <div class="flex justify-between items-center">

                            <a href="{{ route('dashboard') }}"
                               class="px-5 py-2.5 bg-gray-200 text-gray-700 rounded-xl text-sm font-bold hover:bg-gray-300 transition">
                                ← Back to Dashboard
                            </a>

                            <button type="submit"
                                    class="bg-indigo-600 text-white px-5 py-2.5 rounded-xl text-sm font-semibold hover:bg-indigo-500 shadow">
                                Confirm & Proceed
                            </button>

                        </div>

                    </form>

                @endif

            </div>

        </div>
    </div>
</x-app-layout>