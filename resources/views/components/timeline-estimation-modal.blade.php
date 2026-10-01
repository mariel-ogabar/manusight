@props(['manuscript'])

@php
    // Alpine x-data scope key. Must be unique per manuscript so multiple
    // instances of this component on the same page (e.g. a tracker table
    // rendering one modal per row) don't share/clobber the same boolean.
    $modalScope = 'timelineModal' . $manuscript->id;

    $currentDbStage = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'initial_assessment') : ($manuscript->stage ?? 'initial_assessment');

    // The RF timeline models are per-stage (see ml_predictions migration):
    // RF-1 = initial_assessment (wired up), RF-2..RF-5 = peer_review,
    // revision, production, publication (not trained yet). We read
    // whatever ml_predictions rows already exist rather than guessing —
    // stages without a model yet simply show as "Pending" below instead
    // of a fabricated number.
    $mlStages = [
        'initial_assessment' => 'Initial Assessment',
        'peer_review'        => 'Peer Review',
        'revision'           => 'Revision',
        'production'         => 'Production',
        'publication'        => 'Publication',
    ];

    // Latest prediction row per stage (a stage can be re-predicted, e.g. on resubmission).
    $latestPredictionByStage = $manuscript->mlPredictions
        ->sortByDesc(fn ($p) => $p->predicted_at ?? $p->created_at)
        ->unique('stage')
        ->keyBy('stage');

    $timelineRows = collect($mlStages)->map(function ($label, $key) use ($latestPredictionByStage, $currentDbStage) {
        $prediction = $latestPredictionByStage->get($key);

        $estimated = $prediction->predicted_days ?? null;
        $actual    = $prediction->actual_days ?? null;
        $variance  = ($estimated !== null && $actual !== null) ? round($actual - $estimated, 2) : null;

        return [
            'key'       => $key,
            'label'     => $label,
            'estimated' => $estimated,
            'actual'    => $actual,
            'variance'  => $variance,
            'status'    => $actual !== null ? 'completed' : ($key === $currentDbStage ? 'in_progress' : 'pending'),
        ];
    });

    $stagesWithEstimate = $timelineRows->whereNotNull('estimated');
    $totalEstimatedDays = $stagesWithEstimate->sum('estimated');
    $hasFullEstimate = $stagesWithEstimate->count() === count($mlStages);

    $actualElapsedDays = round($manuscript->created_at->diffInDays(now(), true), 1);
    $estimatedPublicationDate = $hasFullEstimate ? $manuscript->created_at->copy()->addDays((float) $totalEstimatedDays) : null;
    $estimatedRemainingDays = $hasFullEstimate ? max(0, round($totalEstimatedDays - $actualElapsedDays, 1)) : null;

    $latestPredictionOverall = $manuscript->mlPredictions->sortByDesc(fn ($p) => $p->predicted_at ?? $p->created_at)->first();

    // Submission is an instantaneous event (a single date), not an
    // ML-modeled duration stage, so it isn't part of $timelineRows above.
    // Built once and reused both in the progress bar and as the first row
    // of the Stage Timeline table.
    $submissionRow = [
        'key'       => 'submission',
        'label'     => 'Submission',
        'estimated' => null,
        'actual'    => null,
        'variance'  => null,
        'status'    => 'completed',
        'date'      => $manuscript->created_at->format('M j, Y'),
    ];

    // Not an ML stage — no row in $mlStages/$timelineRows for this. It's the
    // same recorded-not-predicted duration described in the peer-review-stage
    // design notes: author agreement + section editor assignment + reviewer
    // invitation, lumped into one composite gap on purpose.
    // Commented out — "Time to Reviewer Assignment" row hidden from the
    // Timeline Estimation modal (progress bar + Stage Timeline table).
    // $coordinationRow = [
    //     'key'       => 'editor_reviewer_coordination',
    //     'label'     => 'Time to Reviewer Assignment',
    //     'estimated' => null,
    //     'actual'    => $manuscript->editor_reviewer_coordination_days,
    //     'variance'  => null,
    //     'status'    => $manuscript->reviewer_assigned_at
    //         ? 'completed'
    //         : ($manuscript->initial_assessment_completed_at ? 'in_progress' : 'pending'),
    // ];

    $tableRows = collect([$submissionRow])
        ->push($timelineRows->get('initial_assessment'))
        // ->push($coordinationRow)
        ->merge($timelineRows->except('initial_assessment')->values());
@endphp

<div x-data="{ {{ $modalScope }}: false }" class="inline-block">

    <button type="button" @click="{{ $modalScope }} = true" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-xl bg-blue-50 text-blue-600 border border-blue-200 hover:bg-blue-100 transition shadow-xs group cursor-pointer">
        <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        Timeline Estimation
    </button>

    <template x-teleport="body">
    <div x-show="{{ $modalScope }}" style="display: none;" class="fixed inset-0 z-[100] bg-gray-900 bg-opacity-50 flex items-center justify-center p-4">
        
        <!-- Pinalapad ang modal: max-w-2xl -> max-w-4xl -->
        <div @click.away="{{ $modalScope }} = false" class="bg-white rounded-2xl max-w-4xl w-full shadow-2xl max-h-[90vh] flex flex-col overflow-hidden text-left font-sans">
            <div class="p-6 sm:p-8 space-y-8 overflow-y-auto">

            <!-- HEADER -->
            <div class="flex justify-between items-start border-b border-gray-100 pb-5">
                <div>
                    <h3 class="text-xl font-bold text-[#11244E]">Timeline Estimation</h3>
                    <p class="text-xs text-gray-600 mt-0.5">
                        <span class="font-mono text-gray-500">{{ $manuscript->reference_no }}</span> &bull; {{ $manuscript->title }}
                    </p>
                </div>
                <button type="button" @click="{{ $modalScope }} = false" class="text-gray-400 hover:text-gray-600 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- SUBMITTED / ESTIMATED PUBLICATION -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Submitted</p>
                    <p class="text-xs font-semibold text-gray-900 mt-1">{{ $manuscript->created_at->format('F j, Y') }}</p>
                </div>
                <div>
                    <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Estimated Publication</p>
                    @if($estimatedPublicationDate)
                        <div class="mt-1 bg-blue-50 border border-blue-200 rounded-xl px-4 py-2 inline-block">
                            <p class="text-xs font-bold text-[#11244E]">{{ $estimatedPublicationDate->format('F j, Y') }}</p>
                            <p class="text-[11px] text-blue-600 mt-0.5">{{ (int) round($totalEstimatedDays) }} days from submission</p>
                        </div>
                    @else
                        <p class="text-xs text-gray-400 italic mt-1 leading-relaxed">Not yet available &mdash; awaiting predictions for later-stage models</p>
                    @endif
                </div>
            </div>

            <!-- WORKFLOW PROGRESS -->
            <div>
                <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-5">Workflow Progress</p>
                <!-- Tinanggal ang overflow-x-auto -->
                <div class="flex items-start justify-between w-full px-2 relative">
                    @foreach($tableRows as $node)
                        <div class="flex flex-col items-center flex-1 min-w-[90px] relative group">
                            
                            <!-- Connecting Line -->
                            @if(!$loop->last)
                                <div class="absolute top-3 left-[calc(50%+20px)] w-[calc(100%-40px)] h-[2px] {{ $node['status'] === 'completed' ? 'bg-emerald-600' : 'bg-gray-200' }}"></div>
                            @endif

                            <!-- Stepper Circle -->
                            <div class="w-6 h-6 rounded-full flex items-center justify-center relative z-10 transition-colors
                                {{ $node['status'] === 'completed' ? 'bg-emerald-600' : ($node['status'] === 'in_progress' ? 'bg-[#11244E] ring-4 ring-blue-50' : 'bg-gray-200') }}">
                                @if($node['status'] === 'completed')
                                    <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                @endif
                            </div>
                            
                            <!-- Labels -->
                            <span class="text-xs font-semibold mt-2 transition-colors {{ $node['status'] === 'in_progress' ? 'text-[#11244E]' : 'text-gray-900 group-hover:text-[#11244E]' }}">{{ $node['label'] }}</span>
                            <span class="text-[11px] font-bold uppercase tracking-wider mt-0.5 {{ $node['status'] === 'completed' ? 'text-emerald-600' : ($node['status'] === 'in_progress' ? 'text-blue-600' : 'text-gray-400') }}">
                                {{ match($node['status']) { 'completed' => 'Completed', 'in_progress' => 'In Progress', default => 'Pending' } }}
                            </span>
                            @if(!empty($node['date']))
                                <span class="text-[11px] text-gray-500 font-mono mt-1">{{ $node['date'] }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- STAGE TIMELINE TABLE -->
            <div>
                <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-3">Stage Timeline</p>
                <div class="border border-gray-200 rounded-2xl shadow-xs overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-100 text-xs">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-4 text-left text-[11px] font-bold text-gray-500 uppercase tracking-wider">Stage</th>
                                <th class="px-6 py-4 text-center text-[11px] font-bold text-gray-500 uppercase tracking-wider">Estimated</th>
                                <th class="px-6 py-4 text-center text-[11px] font-bold text-gray-500 uppercase tracking-wider">Actual</th>
                                <th class="px-6 py-4 text-center text-[11px] font-bold text-gray-500 uppercase tracking-wider">Variance</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach($tableRows as $row)
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-4 font-semibold text-gray-900">{{ $row['label'] }}</td>
                                    <td class="px-6 py-4 text-center text-gray-700">{{ $row['estimated'] !== null ? number_format($row['estimated'], 1) . ' days' : '—' }}</td>
                                    <td class="px-6 py-4 text-center text-gray-700">
                                        @if($row['key'] === 'submission')
                                            {{ $row['date'] }}
                                        @else
                                            @if($row['actual'] !== null)
                                                {{ number_format($row['actual'], 1) . ' days' }}
                                            @elseif($row['status'] === 'in_progress')
                                                <span class="text-blue-600 font-semibold italic">In Progress</span>
                                            @else
                                                <span class="text-gray-400">—</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-center font-semibold {{ $row['variance'] === null ? 'text-gray-400' : ($row['variance'] > 0 ? 'text-red-600' : 'text-emerald-600') }}">
                                        {{ $row['variance'] === null ? '—' : (($row['variance'] > 0 ? '+' : '') . number_format($row['variance'], 1) . ' days') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- OVERALL TIMELINE -->
            <div class="border-t border-gray-100 pt-6 grid grid-cols-2 sm:grid-cols-3 gap-5 text-center">
                <div>
                    <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Estimated Duration</p>
                    <p class="text-xs font-bold text-gray-900 mt-1">
                        {{ $totalEstimatedDays > 0 ? number_format($totalEstimatedDays, 1) . ' days' : '—' }}
                        @if(!$hasFullEstimate && $totalEstimatedDays > 0)
                            <span class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mt-1">partial &bull; {{ $stagesWithEstimate->count() }}/{{ count($mlStages) }} stages modeled</span>
                        @endif
                    </p>
                </div>
                <div>
                    <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Actual Elapsed</p>
                    <p class="text-xs font-bold text-gray-900 mt-1">{{ number_format($actualElapsedDays, 1) }} days</p>
                </div>
                <div class="col-span-2 sm:col-span-1">
                    <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Est. Remaining</p>
                    <p class="text-xs font-bold text-[#11244E] mt-1">{{ $estimatedRemainingDays !== null ? number_format($estimatedRemainingDays, 1) . ' days' : '—' }}</p>
                </div>
            </div>

            <!-- PREDICTION INFORMATION -->
            <div class="bg-gray-50 border border-gray-200 rounded-2xl shadow-xs px-6 py-4 space-y-2">
                <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Prediction Information</p>
                <div class="flex justify-between text-xs text-gray-700">
                    <span>Model</span>
                    <span class="font-semibold text-gray-900">Random Forest Regression</span>
                </div>
                <div class="flex justify-between text-xs text-gray-700">
                    <span>Prediction generated</span>
                    <span class="font-semibold text-gray-900">
                        {{ ($latestPredictionOverall?->predicted_at ?? $latestPredictionOverall?->created_at)?->format('F j, Y') ?? '—' }}
                    </span>
                </div>
                <p class="text-xs text-gray-500 italic pt-1 leading-relaxed">
                    Estimated durations are based on historical workflow data. Actual duration is recorded from the manuscript workflow.
                </p>
            </div>

            <div class="flex justify-end pt-2">
                <button type="button" @click="{{ $modalScope }} = false" class="px-5 py-2.5 bg-white border border-gray-200 rounded-xl text-gray-700 text-xs font-semibold hover:bg-gray-50 shadow-xs transition-colors cursor-pointer">
                    Close
                </button>
            </div>

            </div>
        </div>
    </div>
    </template>

</div>