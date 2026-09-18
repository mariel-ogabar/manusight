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

    <button type="button" @click="{{ $modalScope }} = true" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 transition">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        Timeline Estimation
    </button>

    <!-- ================= MODAL: TIMELINE ESTIMATION ================= -->
    <!-- x-teleport moves this node to be a direct child of <body>, so it's no
         longer nested inside the page's header/sidebar stacking contexts and
         a high z-index reliably puts it above the sticky top nav (z-30) and
         sidebar (z-50).
         The overlay itself does NOT scroll (no overflow-y-auto here) — only
         the white card's inner content does. That keeps a guaranteed top/
         bottom margin around the card at all times, and keeps the scrollbar
         contained to the card (rounded, inset) instead of running the full
         height of the browser window. -->
    <template x-teleport="body">
    <div x-show="{{ $modalScope }}" style="display: none;" class="fixed inset-0 z-[100] bg-gray-900 bg-opacity-50 flex items-center justify-center p-4">
        <div @click.away="{{ $modalScope }} = false" class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl max-h-[85vh] flex flex-col overflow-hidden text-left">
            <div class="p-6 space-y-6 overflow-y-auto">

            <div class="flex justify-between items-start border-b pb-4">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Timeline Estimation</h3>
                    <p class="text-xs text-gray-500 mt-1">{{ $manuscript->reference_no }} &bull; {{ $manuscript->title }}</p>
                </div>
                <button type="button" @click="{{ $modalScope }} = false" class="text-gray-400 hover:text-gray-600">✕</button>
            </div>

            <!-- SUBMITTED / ESTIMATED PUBLICATION -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wide">Submitted</p>
                    <p class="text-sm font-semibold text-gray-900 mt-1">{{ $manuscript->created_at->format('F j, Y') }}</p>
                </div>
                <div>
                    <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wide">Estimated Publication</p>
                    @if($estimatedPublicationDate)
                        <div class="mt-1 bg-indigo-50 border border-indigo-100 rounded-lg px-3 py-2">
                            <p class="text-sm font-bold text-indigo-900">{{ $estimatedPublicationDate->format('F j, Y') }}</p>
                            <p class="text-[11px] text-indigo-700">{{ (int) round($totalEstimatedDays) }} days from submission</p>
                        </div>
                    @else
                        <p class="text-xs text-gray-400 italic mt-1">Not yet available &mdash; awaiting predictions for later-stage models</p>
                    @endif
                </div>
            </div>

            <!-- WORKFLOW PROGRESS -->
            <div>
                <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wide mb-3">Workflow Progress</p>
                <div class="flex items-start justify-between overflow-x-auto">
                    @foreach($tableRows as $node)
                        <div class="flex flex-col items-center flex-1 min-w-[90px]">
                            <div class="w-6 h-6 rounded-full flex items-center justify-center
                                {{ $node['status'] === 'completed' ? 'bg-emerald-600' : ($node['status'] === 'in_progress' ? 'bg-indigo-900 ring-4 ring-indigo-100' : 'bg-gray-200') }}">
                                @if($node['status'] === 'completed')
                                    <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                @endif
                            </div>
                            <span class="text-[11px] font-semibold text-gray-700 text-center mt-1.5">{{ $node['label'] }}</span>
                            <span class="text-[10px] mt-0.5 {{ $node['status'] === 'completed' ? 'text-emerald-600' : ($node['status'] === 'in_progress' ? 'text-indigo-700' : 'text-gray-400') }}">
                                {{ match($node['status']) { 'completed' => 'Completed', 'in_progress' => 'In Progress', default => 'Pending' } }}
                            </span>
                            @if(!empty($node['date']))
                                <span class="text-[10px] text-gray-400 mt-0.5">{{ $node['date'] }}</span>
                            @endif
                        </div>
                        @if(!$loop->last)
                            <div class="flex-1 h-0.5 mt-3 {{ $node['status'] === 'completed' ? 'bg-emerald-600' : 'bg-gray-200' }}"></div>
                        @endif
                    @endforeach
                </div>
            </div>

            <!-- STAGE TIMELINE -->
            <div>
                <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wide mb-2">Stage Timeline</p>
                <div class="overflow-x-auto border border-gray-200 rounded-xl">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                            <tr>
                                <th class="px-4 py-2 text-left">Stage</th>
                                <th class="px-4 py-2 text-right">Estimated</th>
                                <th class="px-4 py-2 text-right">Actual</th>
                                <th class="px-4 py-2 text-right">Variance</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @foreach($tableRows as $row)
                                <tr>
                                    <td class="px-4 py-2 font-medium text-gray-900">{{ $row['label'] }}</td>
                                    <td class="px-4 py-2 text-right text-gray-700">{{ $row['estimated'] !== null ? number_format($row['estimated'], 1) . ' days' : '—' }}</td>
                                    <td class="px-4 py-2 text-right text-gray-700">
                                        @if($row['key'] === 'submission')
                                            {{ $row['date'] }}
                                        @else
                                            {{ $row['actual'] !== null ? number_format($row['actual'], 1) . ' days' : ($row['status'] === 'in_progress' ? 'In Progress' : '—') }}
                                        @endif
                                    </td>
                                    <td class="px-4 py-2 text-right font-semibold {{ $row['variance'] === null ? 'text-gray-400' : ($row['variance'] > 0 ? 'text-red-600' : 'text-emerald-600') }}">
                                        {{ $row['variance'] === null ? '—' : (($row['variance'] > 0 ? '+' : '') . number_format($row['variance'], 1) . ' days') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- OVERALL TIMELINE -->
            <div class="border-t pt-4 grid grid-cols-2 sm:grid-cols-3 gap-4 text-center">
                <div>
                    <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wide">Estimated Duration</p>
                    <p class="text-base font-bold text-gray-900 mt-1">
                        {{ $totalEstimatedDays > 0 ? number_format($totalEstimatedDays, 1) . ' days' : '—' }}
                        @if(!$hasFullEstimate && $totalEstimatedDays > 0)
                            <span class="block text-[10px] font-normal text-gray-400">partial &bull; {{ $stagesWithEstimate->count() }}/{{ count($mlStages) }} stages modeled</span>
                        @endif
                    </p>
                </div>
                <div>
                    <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wide">Actual Elapsed</p>
                    <p class="text-base font-bold text-gray-900 mt-1">{{ number_format($actualElapsedDays, 1) }} days</p>
                </div>
                <div class="col-span-2 sm:col-span-1">
                    <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wide">Est. Remaining</p>
                    <p class="text-base font-bold text-gray-900 mt-1">{{ $estimatedRemainingDays !== null ? number_format($estimatedRemainingDays, 1) . ' days' : '—' }}</p>
                </div>
            </div>

            <!-- PREDICTION INFORMATION -->
            <div class="bg-gray-50 border border-gray-200 rounded-xl p-4 space-y-1">
                <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wide mb-1">Prediction Information</p>
                <div class="flex justify-between text-xs text-gray-600">
                    <span>Model</span>
                    <span class="font-semibold text-gray-900">Random Forest Regression</span>
                </div>
                <div class="flex justify-between text-xs text-gray-600">
                    <span>Prediction generated</span>
                    <span class="font-semibold text-gray-900">
                        {{ ($latestPredictionOverall?->predicted_at ?? $latestPredictionOverall?->created_at)?->format('F j, Y') ?? '—' }}
                    </span>
                </div>
                <p class="text-[11px] text-gray-400 italic pt-1">
                    Estimated durations are based on historical workflow data. Actual duration is recorded from the manuscript workflow.
                </p>
            </div>

            <div class="flex justify-end pt-2 border-t">
                <button type="button" @click="{{ $modalScope }} = false" class="px-5 py-2.5 bg-white border border-gray-300 rounded-xl text-gray-700 text-sm font-bold hover:bg-gray-50">
                    Close
                </button>
            </div>

            </div>
        </div>
    </div>
    </template>

</div>