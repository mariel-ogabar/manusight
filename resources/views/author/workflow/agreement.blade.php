<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Manuscript Tracking: ') }} {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    <div class="max-w-7xl mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 space-y-6">

        <a href="{{ route('dashboard') }}"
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
            <x-author-tracker :manuscript="$manuscript" :viewingStage="$stage ?? null" />
            <!-- ================= END TRACKER ================= -->

            <!-- Main Agreement Card -->
            <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-6 text-gray-900 space-y-4 border-l-4 border-l-[#11244E]">

                <div class="border-b pb-3 space-y-1">
                    <h3 class="text-lg font-bold text-gray-900">
                        Terms and Publication Agreement
                    </h3>
                    <p class="text-xs text-gray-500">
                        Review and agree to the publication terms and guidelines.
                    </p>
                </div>

                <p class="text-xs text-gray-600 leading-relaxed">
                    Congratulations! Your manuscript titled
                    <strong class="text-gray-900 font-semibold">"{{ $manuscript->title }}"</strong>
                    has passed the initial assessment. Before we proceed to the next stages,
                    please read and agree to our publication terms and guidelines.
                </p>

                {{-- Journal-specific publication terms --}}
                <div class="bg-gray-50 p-4 rounded-xl border border-gray-200 h-48 overflow-y-auto text-xs text-gray-700 prose max-w-none">
                    {!! $manuscript->journal->terms_and_publication_agreement
                        ?? '<p class="text-gray-500">No publication terms and agreement have been provided for this journal.</p>' !!}
                </div>

                <!-- ================= READ-ONLY LOGIC ================= -->
                @php
                    $stagesOrder = [
                        'initial_assessment' => 1,
                        'agreement_confirmation' => 2,
                        'peer_review' => 3,
                        'editor_assignment' => 3,
                        'final_editorial_decision' => 4,
                        'production' => 5,
                        'publication' => 6,
                    ];

                    $dbStageNormalized = $manuscript->stage === 'editor_assignment'
                        ? 'peer_review'
                        : $manuscript->stage;

                    $dbWeight = $stagesOrder[$dbStageNormalized] ?? 1;
                    $thisStageWeight = $stagesOrder['agreement_confirmation'] ?? 2;

                    $isAlreadyAgreed = $dbWeight > $thisStageWeight;
                @endphp

                @if($isAlreadyAgreed)

                    <div class="bg-emerald-50 border border-emerald-200 p-5 rounded-xl space-y-2">

                        <div class="flex items-center space-x-2 text-emerald-800 font-semibold text-xs">
                            <svg class="w-4 h-4 text-emerald-600 flex-shrink-0"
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

                        @if($manuscript->license)
                            <p class="text-xs text-emerald-700">
                                License on record: <strong>{{ $manuscript->license }}</strong>
                            </p>
                        @endif

                    </div>

                @else

                    <form action="{{ route('author.manuscripts.agreement.store', $manuscript) }}"
                          method="POST"
                          class="space-y-4">
                        @csrf

                        <!-- License Selection / Desisyon UI Field -->
                        <div class="space-y-1.5 pt-1">
                            <label for="license" class="block text-xs font-semibold text-gray-700">
                                Choose Publication License <span class="text-red-500">*</span>
                            </label>
                            <select name="license" id="license" required class="w-full text-xs rounded-xl border-gray-300 shadow-xs focus:ring-[#11244E] focus:border-[#11244E]">
                                <option value="" disabled selected>Select a license type...</option>
                                <option value="CC BY (Creative Commons Attribution)">CC BY (Creative Commons Attribution)</option>
                                <option value="CC BY-NC (Creative Commons Attribution-NonCommercial)">CC BY-NC (Creative Commons Attribution-NonCommercial)</option>
                                <option value="All Rights Reserved">All Rights Reserved</option>
                            </select>
                        </div>

                        <div class="flex items-start space-x-3 pt-2">

                            <input type="checkbox"
                                   name="agree_terms"
                                   id="agree_terms"
                                   value="1"
                                   class="rounded border-gray-300 text-[#11244E] shadow-xs focus:ring-[#11244E] h-4 w-4 mt-0.5"
                                   required>

                            <label for="agree_terms"
                                   class="text-xs text-gray-900 font-medium leading-relaxed">
                                I have read, understood, and agreed to the terms and publication conditions.
                            </label>

                        </div>

                        @error('agree_terms')
                            <p class="text-red-600 text-xs mt-1">
                                {{ $message }}
                            </p>
                        @enderror

                        @error('license')
                            <p class="text-red-600 text-xs mt-1">
                                {{ $message }}
                            </p>
                        @enderror

                        <div class="flex justify-between items-center pt-2">

                            <a href="{{ route('dashboard') }}"
                               class="px-4 py-2 bg-white border border-gray-200 text-gray-700 rounded-xl text-xs font-semibold hover:bg-gray-50/50 hover:text-[#11244E] transition-colors">
                                ← Back to Dashboard
                            </a>

                            <button type="submit"
                                    class="bg-[#11244E] text-white px-5 py-2 rounded-xl text-xs font-semibold hover:bg-opacity-90 transition shadow-xs">
                                Confirm & Proceed
                            </button>

                        </div>

                    </form>

                @endif

            </div>

        </div>
    </div>
</x-app-layout>