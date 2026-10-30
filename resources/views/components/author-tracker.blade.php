@props(['manuscript', 'viewingStage' => null])

@php
    $currentDbStage = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'initial_assessment') : ($manuscript->stage ?? 'initial_assessment');

    $stages = [
        'initial_assessment'     => 'Initial Assessment',
        'agreement_confirmation' => 'Agreement & Confirmation',
        'peer_review'            => 'Review',
        'production'             => 'Production',
        'publication'            => 'Publication',
    ];

    $stagesKeys = array_keys($stages);

    $latestEicFeedback = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
    $isApproved = $latestEicFeedback &&
                  isset($latestEicFeedback->recommendation) &&
                  $latestEicFeedback->recommendation === 'approve';

    $effectiveStage = $currentDbStage;
    if ($effectiveStage === 'initial_assessment' && $isApproved) {
        $effectiveStage = 'agreement_confirmation';
    } elseif (in_array($effectiveStage, ['editor_assignment', 'revision', 'peer_review'])) {
        $effectiveStage = 'peer_review';
    }

    $dbStageToMaxIndex = [
        'initial_assessment'     => 0,
        'agreement_confirmation' => 1,
        'peer_review'            => 2,
        'editor_assignment'      => 2,
        'revision'               => 2,
        'production'             => 3,
        'publication'            => 4,
    ];

    $maxAllowedIndex = $dbStageToMaxIndex[$effectiveStage] ?? 0;
   
    if (in_array($currentDbStage, ['peer_review', 'revision', 'editor_assignment'])) {
        $maxAllowedIndex = 2;
    }

    $activeCurrentStage = (in_array($currentDbStage, ['revision', 'editor_assignment'])) ? 'peer_review' : $currentDbStage;
    $isWithdrawn = $manuscript->isWithdrawn();
    $canWithdraw = !$isWithdrawn && $manuscript->canBeWithdrawn() && auth()->id() === $manuscript->user_id;
@endphp

@if($isWithdrawn)
    <div class="mb-4 rounded-2xl border border-red-200 bg-red-50 p-4 text-xs text-red-800">
        <p class="font-bold">Status: Withdrawn</p>
        <p class="mt-1">
            You withdrew this manuscript on {{ $manuscript->withdrawn_at?->format('F j, Y, g:i A') }}.
            Review and editorial activity has stopped. Your files and history are kept on record.
        </p>
        @if($manuscript->withdrawal_reason)
            <p class="mt-1"><span class="font-semibold">Reason:</span> {{ $manuscript->withdrawal_reason }}</p>
        @endif
    </div>
@endif

<div class="bg-white p-6 shadow sm:rounded-2xl border border-gray-200 mb-6 relative flex flex-col sm:flex-row sm:justify-between sm:items-start gap-4">
   
    <div class="space-y-3">
        <div class="space-y-2">
            <h1 class="text-xl font-bold tracking-tight text-gray-900">{{ $manuscript->title ?? 'Untitled Manuscript' }}</h1>

            <div class="flex flex-wrap items-center gap-y-1.5 gap-x-4 text-gray-500 text-xs pt-1">
                <div class="inline-flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-gray-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span class="font-mono font-semibold text-gray-700">{{ $manuscript->reference_no }}</span>
                </div>

                <div class="inline-flex items-center gap-1">
                    <span class="text-gray-400">Category:</span>
                    <span class="font-medium text-gray-700">{{ $manuscript->journal->title ?? 'Unassigned' }}</span>
                </div>
            </div>

            <div class="flex items-center gap-4 text-gray-400 text-[11px] pt-0.5">
                <span>Submitted: {{ $manuscript->created_at->format('n/j/Y') }}</span>
                <span>•</span>
                <span>Updated: {{ $manuscript->updated_at->format('n/j/Y') }}</span>
            </div>
        </div>
    </div>

    <div class="flex items-center gap-3 flex-wrap">
        @if($canWithdraw)
            <div x-data="{ openWithdraw: {{ ($errors->has('withdrawal_reason') || $errors->has('confirm_withdrawal') || $errors->has('withdrawal')) ? 'true' : 'false' }} }">
                <button type="button" @click="openWithdraw = true"
                        class="px-3 py-1.5 text-xs font-semibold text-red-700 bg-white border border-red-300 rounded-xl hover:bg-red-50 transition shadow-xs cursor-pointer">
                    Withdraw Manuscript
                </button>

                <div x-show="openWithdraw" x-cloak style="display: none;"
                     class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
                     @keydown.escape.window="openWithdraw = false">
                    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl text-xs space-y-4" @click.outside="openWithdraw = false">
                        <h2 class="text-base font-bold text-gray-900">Withdraw this manuscript?</h2>
                        <p class="text-gray-600">
                            Withdrawing stops the review process for <span class="font-semibold">{{ $manuscript->reference_no }}</span>.
                            Pending reviewer invitations will be cancelled and the editorial team will be notified.
                            Your files and history stay on record.
                        </p>

                        @if($errors->has('withdrawal'))
                            <p class="text-red-600">{{ $errors->first('withdrawal') }}</p>
                        @endif

                        <form method="POST" action="{{ route('author.manuscripts.withdraw', $manuscript) }}" class="space-y-3">
                            @csrf
                            <div>
                                <label for="withdrawal_reason_{{ $manuscript->id }}" class="block font-semibold text-gray-700 mb-1">Reason for withdrawal</label>
                                <textarea id="withdrawal_reason_{{ $manuscript->id }}" name="withdrawal_reason" rows="4" maxlength="1000" required
                                          class="w-full rounded-xl border-gray-300 text-xs focus:border-[#11244E] focus:ring-[#11244E]">{{ old('withdrawal_reason') }}</textarea>
                                @error('withdrawal_reason')<p class="mt-1 text-red-600">{{ $message }}</p>@enderror
                            </div>

                            <label class="flex items-start gap-2 text-gray-700">
                                <input type="checkbox" name="confirm_withdrawal" value="1" class="mt-0.5 rounded border-gray-300" required>
                                <span>I understand that this will stop the review process.</span>
                            </label>
                            @error('confirm_withdrawal')<p class="text-red-600">{{ $message }}</p>@enderror

                            <div class="flex justify-end gap-2 pt-1">
                                <button type="button" @click="openWithdraw = false"
                                        class="px-3 py-1.5 font-semibold text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50">
                                    Cancel
                                </button>
                                <button type="submit"
                                        class="px-3 py-1.5 font-semibold text-white bg-red-600 rounded-xl hover:bg-red-700">
                                    Confirm Withdrawal
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif

        <button type="button"
                onclick="document.getElementById('manuscript-modal-{{ $manuscript->id }}').classList.remove('hidden')"
                class="px-3 py-1.5 text-xs font-semibold text-[#11244E] bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition shadow-xs cursor-pointer inline-flex items-center gap-1.5">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            View Details
        </button>

        <x-manuscript-details-modal :manuscript="$manuscript" />

        <x-timeline-estimation-modal :manuscript="$manuscript" />
    </div>
</div>

<div class="py-2">
    <div class="flex items-center justify-between max-w-3xl mx-auto">
        @foreach($stages as $key => $label)
            @php
                $index = array_search($key, $stagesKeys);
                $isPassedOrCurrent = $index <= $maxAllowedIndex;
                $isCurrent = ($key === $activeCurrentStage);
            @endphp

            @if($isPassedOrCurrent)
                <a href="{{ route('author.manuscripts.stage', [$manuscript, $key]) }}" class="flex flex-col items-center group cursor-pointer">
                    <div class="w-8 h-8 rounded-full border {{ $isCurrent ? 'border-[#11244E] text-[#11244E] bg-white shadow-xs font-semibold' : 'border-emerald-600 bg-emerald-600 text-white font-semibold' }} flex items-center justify-center text-xs transition">
                        {{ $index + 1 }}
                    </div>
                    <span class="text-[11px] {{ $isCurrent ? 'font-bold text-[#11244E]' : 'font-semibold text-emerald-600' }} text-center max-w-[80px] leading-tight mt-1.5">
                        {{ $label }}
                    </span>
                </a>
            @else
                <div class="flex flex-col items-center opacity-60 cursor-not-allowed">
                    <div class="w-8 h-8 rounded-full border border-gray-300 text-gray-400 flex items-center justify-center font-semibold text-xs shadow-xs">
                        {{ $index + 1 }}
                    </div>
                    <span class="text-[11px] font-medium text-gray-400 text-center max-w-[80px] leading-tight mt-1.5">
                        {{ $label }}
                    </span>
                </div>
            @endif

            @if(!$loop->last)
                <div class="flex-1 h-[1px] {{ $index < $maxAllowedIndex ? 'bg-emerald-600' : 'bg-gray-200' }} mx-3 -mt-5"></div>
            @endif
        @endforeach
    </div>
</div>