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

    // ---- Dynamic schedule (EIC-controlled) -------------------------------
    // A manuscript with no stage_schedules rows (submitted before the
    // feature) keeps the original ML-only table below, unchanged.
    $manuscript->loadMissing(['stageSchedules', 'journal']);
    $schedules   = $manuscript->stageSchedules->keyBy('stage');
    $useSchedule = $schedules->isNotEmpty();

    $viewer       = auth()->user();
    $staffRoles   = ['eic', 'editor', 'twg_coordinator', 'twg_member', 'publication_director', 'reviewer'];
    $isAuthorView = $viewer && $viewer->hasRole('author') && ! $viewer->hasAnyRole($staffRoles);
    $isJournalEic = $viewer && $viewer->hasRole('eic')
        && $manuscript->journal && (int) $manuscript->journal->eic_id === (int) $viewer->id;
    $canManage    = $useSchedule && $isJournalEic;
    // No schedule rows yet (older manuscript): the journal's EIC can create them to start scheduling.
    $canSetUp     = ! $useSchedule && $isJournalEic && \App\Services\TimelineScheduler::isManual();

    $history = collect(); $firstEnds = collect(); $alertsByStage = collect(); $pendingRequests = collect();
    if ($useSchedule && ! $isAuthorView) {
        $history        = $manuscript->scheduleAdjustments()->with('user')->latest('id')->limit(25)->get();
        $firstEnds      = $manuscript->scheduleAdjustments()->whereNotNull('previous_end')->orderBy('id')->get()->unique('stage')->keyBy('stage');
        $alertsByStage  = $manuscript->scheduleAlerts()->unresolved()->get()->groupBy('stage');
    }
    $pendingByStage = collect();
    if ($useSchedule && ! $isAuthorView) {
        $allPending      = $manuscript->scheduleChangeRequests()->pending()->with('requester')->get();
        $pendingByStage  = $allPending->keyBy('stage');
        $pendingRequests = $canManage ? $allPending : collect();
    }

    // Non-EIC staff may request a change on the stages they work on.
    $requestable = ($useSchedule && $viewer && ! $canManage)
        ? \App\Models\ScheduleChangeRequest::stagesRequestableBy($viewer, $manuscript) : [];
    $canRequest = count($requestable) > 0 && \Illuminate\Support\Facades\Route::has('schedule-requests.store');

    $scheduleRows = collect();
    if ($useSchedule) {
        $today = now()->startOfDay();

        // Status badge, countdown and blocked reason come from the monitoring layer. The live
        // evaluation (the explanation) is only computed when a stage actually needs one.
        $presenter   = app(\App\Services\Monitoring\StageStatusPresenter::class);
        $evaluations = [];
        $needsReason = $schedules->contains(fn ($s) => ! $s->actual_end_date && ! $s->is_skipped
            && in_array($s->status, ['blocked', 'awaiting_action', 'at_risk', 'overdue', 'approaching_deadline'], true));
        if ($needsReason) {
            try {
                $evaluations = app(\App\Services\Monitoring\StageStatusEvaluator::class)->evaluateAll($manuscript);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $scheduleRows = collect($mlStages)->map(function ($label, $key) use ($schedules, $currentDbStage, $alertsByStage, $firstEnds, $today, $requestable, $pendingByStage, $presenter, $evaluations) {
            $s = $schedules->get($key);
            if (! $s) {
                return null;
            }

            $status = $s->is_skipped ? 'skipped'
                : ($s->actual_end_date ? 'completed'
                : (($s->actual_start_date || $key === $currentDbStage) ? 'in_progress' : 'pending'));

            $alertText = null;
            if ($status !== 'completed' && $status !== 'skipped') {
                $alerts = $alertsByStage->get($key, collect());
                if ($alerts->firstWhere('type', 'overdue') && $s->scheduled_end_date) {
                    $alertText = 'Overdue ' . max(1, (int) $s->scheduled_end_date->diffInDays($today, false)) . ' d';
                } elseif ($a = $alerts->first()) {
                    $alertText = ucfirst(str_replace('_', ' ', $a->type));
                }
            }

            // Manual scheduling: the nearest dated stage before/after bounds what the EIC may pick.
            $manualMode = \App\Services\TimelineScheduler::isManual();
            $prevDated  = $schedules->filter(fn ($p) => $p->position < $s->position && ! $p->is_skipped && ($p->actual_end_date ?? $p->scheduled_end_date))
                ->sortByDesc('position')->first();
            $nextDated  = $schedules->filter(fn ($p) => $p->position > $s->position && ! $p->is_skipped && ! $p->actual_end_date && $p->scheduled_start_date)
                ->sortBy('position')->first();
            $minStart   = $prevDated ? ($prevDated->actual_end_date ?? $prevDated->scheduled_end_date)->copy()->addDay()->toDateString() : null;
            $maxEnd     = $nextDated ? $nextDated->scheduled_start_date->copy()->subDay()->toDateString() : null;
            $datesSet   = (bool) ($s->scheduled_start_date && $s->scheduled_end_date);

            $firstEnd = $firstEnds->get($key)?->previous_end;
            $shift    = ($firstEnd && $s->scheduled_end_date && ! $s->is_manually_adjusted && $status !== 'completed')
                ? (int) $firstEnd->diffInDays($s->scheduled_end_date, false) : 0;

            return [
                'key'         => $key,
                'label'       => $label,
                'status'      => $status,
                'ml'          => $s->ml_estimated_duration !== null ? (float) $s->ml_estimated_duration : null,
                'previous_ml' => $s->previous_ml_estimated_duration !== null ? (float) $s->previous_ml_estimated_duration : null,
                'scheduled'   => $s->scheduled_duration,
                'actual'      => $s->actual_duration !== null ? (float) $s->actual_duration : null,
                'dates'       => $datesSet
                    ? $s->scheduled_start_date->format('M j') . ' – ' . $s->scheduled_end_date->format('M j') : '—',
                'dates_set'   => $datesSet,
                'manual'      => $manualMode,
                'start_iso'   => $s->scheduled_start_date?->toDateString(),
                'end_iso'     => $s->scheduled_end_date?->toDateString(),
                'min_start'   => $minStart,
                'max_end'     => $maxEnd,
                'adjusted'    => (bool) $s->is_manually_adjusted,
                'locked'      => (bool) $s->is_locked,
                'shift'       => $shift,
                'alert'       => $alertText,
                'ml_pending'  => (bool) $s->ml_update_pending,
                'ml_card'     => $presenter->mlCard($s),
                'monitor'     => $presenter->present($s, $evaluations[$key] ?? null, $today),
                'requestable' => in_array($key, $requestable, true) && $status !== 'completed' && $status !== 'skipped',
                'request_pending' => $pendingByStage->get($key)?->proposed_duration,
                'editable'    => $status !== 'completed' && $status !== 'skipped' && ! $s->is_locked,
            ];
        })->filter();

        // Stepper + table nodes follow the schedule (skipped revision shows as Skipped).
        $tableRows = collect([$submissionRow])->merge($scheduleRows->map(fn ($r) => $r + ['date' => null])->values());

        $lastRow        = $schedules->filter(fn ($s) => ! $s->is_skipped)->sortByDesc('position')->first();
        $scheduledPubAt = $lastRow?->scheduled_end_date;
        $scheduledSpan  = $scheduledPubAt ? (int) $manuscript->created_at->copy()->startOfDay()->diffInDays($scheduledPubAt, false) + 1 : null;
        $scheduledLeft  = $scheduledPubAt ? max(0, (int) $today->diffInDays($scheduledPubAt, false)) : null;
    }

    $requestCfg = $canRequest ? [
        'csrf' => csrf_token(),
        'url'  => route('schedule-requests.store', $manuscript),
        'rows' => $scheduleRows->only($requestable)->map(fn ($r) => ['label' => $r['label'], 'duration' => $r['scheduled']])->all(),
    ] : null;

    $scheduleCfg = $canManage ? [
        'csrf' => csrf_token(),
        'manual' => \App\Services\TimelineScheduler::isManual(),
        'urls' => collect(['preview', 'adjust', 'dates', 'lock', 'unlock', 'apply-ml', 'keep'])
            ->mapWithKeys(fn ($a) => [$a => route('eic.manuscripts.timeline.' . $a, [$manuscript, '__STAGE__'])])
            ->all() + [
                'approve' => route('eic.manuscripts.timeline.requests.approve', [$manuscript, '__REQ__']),
                'decline' => route('eic.manuscripts.timeline.requests.decline', [$manuscript, '__REQ__']),
            ],
        'rows' => $scheduleRows->map(fn ($r) => [
            'label' => $r['label'], 'ml' => $r['ml'], 'duration' => $r['scheduled'],
            'start' => $r['start_iso'], 'end' => $r['end_iso'], 'min' => $r['min_start'], 'max' => $r['max_end'],
        ])->all(),
    ] : null;
@endphp

@if($canRequest)
@once
<script>
window.timelineRequest = function (cfg) {
    return {
        cfg, req: null, reqError: '', reqBusy: false,
        openRequest(stage) { const r = cfg.rows[stage]; this.req = { stage, label: r.label, current: r.duration, duration: '', reason: '' }; this.reqError = ''; },
        closeRequest() { this.req = null; this.reqError = ''; },
        async submitRequest() {
            const q = this.req; if (!q) return;
            this.reqBusy = true; this.reqError = '';
            try {
                const res = await fetch(cfg.url, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': cfg.csrf, 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({ stage: q.stage, proposed_duration: q.duration ? Number(q.duration) : null, reason: q.reason }),
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok) { window.location.reload(); return; }
                this.reqError = (data.errors ? Object.values(data.errors)[0][0] : null) || data.message || 'Something went wrong.';
            } catch (e) { this.reqError = 'Could not reach the server. Try again.'; }
            finally { this.reqBusy = false; }
        },
    };
};
</script>
@endonce
@endif

@if($canManage)
@once
<script>
window.timelineSchedule = function (cfg) {
    return {
        cfg, adjust: null, preview: null, conflict: null, error: '', busy: false, timer: null,
        fmt(d) { return d ? new Date(d + 'T00:00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) : '—'; },
        url(name, stage) { return cfg.urls[name].replace('__STAGE__', stage).replace('__REQ__', stage); },
        conflictLabels() { return this.conflict ? this.conflict.data.conflicts.map(c => cfg.rows[c.stage].label).join(' and ') : ''; },
        open(stage) {
            const r = cfg.rows[stage];
            this.adjust = { stage, label: r.label, ml: r.ml, duration: r.duration, endDate: '', reason: '', start: r.start || '', end: r.end || '', min: r.min || '', max: r.max || '' };
            this.preview = null; this.conflict = null; this.error = '';
        },
        addDays(iso, n) { const d = new Date(iso + 'T00:00:00Z'); d.setUTCDate(d.getUTCDate() + n); return d.toISOString().slice(0, 10); },
        days() {
            const a = this.adjust; if (!a || !a.start || !a.end) return null;
            const n = Math.round((new Date(a.end + 'T00:00:00Z') - new Date(a.start + 'T00:00:00Z')) / 86400000) + 1;
            return n >= 1 ? n : null;
        },
        onStartChange() { const a = this.adjust; if (a.start && a.end && a.end < a.start) a.end = a.start; },
        useMl() { const a = this.adjust; if (!a || !a.start || !a.ml) return; a.end = this.addDays(a.start, Math.max(1, Math.round(a.ml)) - 1); },
        async submitDates() {
            const a = this.adjust; if (!a) return;
            if (!a.start || !a.end) { this.error = 'Pick both a start date and an end date.'; return; }
            if (a.end < a.start) { this.error = 'The end date cannot be before the start date.'; return; }
            this.handle(await this.call(this.url('dates', a.stage), 'POST', { start_date: a.start, end_date: a.end, reason: a.reason || null }), null);
        },
        close() { this.adjust = null; this.preview = null; this.conflict = null; this.error = ''; },
        async call(url, method, body) {
            this.busy = true; this.error = '';
            try {
                const res = await fetch(url, {
                    method, headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': cfg.csrf, 'X-Requested-With': 'XMLHttpRequest' },
                    body: method === 'GET' ? undefined : JSON.stringify(body || {}),
                });
                const data = await res.json().catch(() => ({}));
                return { status: res.status, ok: res.ok, data };
            } catch (e) { this.error = 'Could not reach the server. Try again.'; return null; }
            finally { this.busy = false; }
        },
        fail(r) {
            const first = r.data.errors ? Object.values(r.data.errors)[0][0] : null;
            this.error = first || r.data.message || 'Something went wrong.';
        },
        queuePreview() {
            clearTimeout(this.timer);
            this.timer = setTimeout(async () => {
                if (!this.adjust || (!this.adjust.duration && !this.adjust.endDate)) { this.preview = null; return; }
                const q = new URLSearchParams();
                if (this.adjust.duration) q.set('duration', this.adjust.duration);
                if (this.adjust.endDate) q.set('end_date', this.adjust.endDate);
                const r = await this.call(this.url('preview', this.adjust.stage) + '?' + q, 'GET');
                if (!r) return;
                if (r.ok) { this.preview = r.data.changes; this.conflict = r.data.needs_resolution ? { data: r.data, retry: (res) => this.submit(res) } : null; }
                else { this.preview = null; this.fail(r); }
            }, 350);
        },
        async handle(r, retry) {
            if (!r) return;
            if (r.ok) { window.location.reload(); return; }
            if (r.status === 409) { this.conflict = { data: r.data, retry }; return; }
            this.fail(r);
        },
        choose(resolution) { const c = this.conflict; this.conflict = null; if (c) c.retry(resolution); },
        async submit(resolution = null) {
            const a = this.adjust; if (!a) return;
            const body = { reason: a.reason || null, resolution };
            if (a.duration) body.duration = Number(a.duration);
            if (a.endDate) body.end_date = a.endDate;
            this.handle(await this.call(this.url('adjust', a.stage), 'POST', body), (res) => this.submit(res));
        },
        async lock(stage, locked) { this.handle(await this.call(this.url(locked ? 'unlock' : 'lock', stage), 'POST', {}), null); },
        async mlAction(stage, kind, resolution = null) {
            this.handle(await this.call(this.url(kind, stage), 'POST', { resolution }), (res) => this.mlAction(stage, kind, res));
        },
        async decide(id, kind, resolution = null) {
            this.handle(await this.call(this.url(kind, id), 'POST', { resolution: kind === 'approve' ? resolution : undefined }), (res) => this.decide(id, kind, res));
        },
    };
};
</script>
@endonce
@endif

<div x-data="{ {{ $modalScope }}: false, details: {} @if($canManage), ...timelineSchedule(@js($scheduleCfg)) @endif @if($canRequest), ...timelineRequest(@js($requestCfg)) @endif }" class="inline-block">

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
                @if($useSchedule)
                <div>
                    <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Scheduled Publication</p>
                    @if($scheduledPubAt)
                        <div class="mt-1 bg-blue-50 border border-blue-200 rounded-xl px-4 py-2 inline-block">
                            <p class="text-sm font-bold text-[#11244E]">{{ $scheduledPubAt->format('F j, Y') }}</p>
                            <p class="text-[11px] text-blue-600 mt-0.5">{{ $scheduledSpan }} days from submission</p>
                        </div>
                    @endif
                    @if(! $isAuthorView && $estimatedPublicationDate)
                        <p class="text-[11px] text-gray-500 mt-2">ML-only projection: <span class="font-semibold text-gray-700">{{ $estimatedPublicationDate->format('M j, Y') }}</span></p>
                    @endif
                </div>
                @else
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
                @endif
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
                                {{ $node['status'] === 'completed' ? 'bg-emerald-600' : ($node['status'] === 'in_progress' ? 'bg-[#11244E] ring-4 ring-blue-50' : ($node['status'] === 'skipped' ? 'bg-gray-100 border-2 border-dashed border-gray-300' : 'bg-gray-200')) }}">
                                @if($node['status'] === 'completed')
                                    <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                @endif
                            </div>
                            
                            <!-- Labels -->
                            <span class="text-xs font-semibold mt-2 transition-colors {{ $node['status'] === 'in_progress' ? 'text-[#11244E]' : 'text-gray-900 group-hover:text-[#11244E]' }}">{{ $node['label'] }}</span>
                            <span class="text-[11px] font-bold uppercase tracking-wider mt-0.5 {{ $node['status'] === 'completed' ? 'text-emerald-600' : ($node['status'] === 'in_progress' ? 'text-blue-600' : 'text-gray-400') }}">
                                {{ match($node['status']) { 'completed' => 'Completed', 'in_progress' => 'In Progress', 'skipped' => 'Skipped', default => 'Pending' } }}
                            </span>
                            @if(!empty($node['date']))
                                <span class="text-[11px] text-gray-500 font-mono mt-1">{{ $node['date'] }}</span>
                            @elseif($useSchedule && ($node['dates'] ?? '—') !== '—' && $node['status'] !== 'skipped')
                                <span class="text-[11px] text-gray-500 font-mono mt-1 text-center">{{ $node['dates'] }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            @if($useSchedule)
            <!-- STAGE TIMELINE TABLE (scheduled vs actual) -->
            <div>
                <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-3">Stage Timeline</p>
                <div class="border border-gray-200 rounded-2xl shadow-xs overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 text-xs">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-[11px] font-bold text-gray-500 uppercase tracking-wider">Stage</th>
                                @unless($isAuthorView)<th class="px-4 py-3 text-center text-[11px] font-bold text-gray-500 uppercase tracking-wider">ML Estimate</th>@endunless
                                <th class="px-4 py-3 text-center text-[11px] font-bold text-gray-500 uppercase tracking-wider">Scheduled</th>
                                <th class="px-4 py-3 text-center text-[11px] font-bold text-gray-500 uppercase tracking-wider">Actual</th>
                                <th class="px-4 py-3 text-center text-[11px] font-bold text-gray-500 uppercase tracking-wider">Scheduled Dates</th>
                                @if($canManage || $canRequest)<th class="px-4 py-3"><span class="sr-only">Actions</span></th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach($scheduleRows as $row)
                                <x-timeline-stage-row :row="$row" :can-manage="$canManage" :show-actions="$canRequest" :show-internal="! $isAuthorView" />
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if($canManage)
                <x-timeline-adjust-panel />

                @if($pendingRequests->isNotEmpty())
                <div class="rounded-2xl border border-gray-200 divide-y divide-gray-100">
                    <p class="px-5 py-3 text-xs font-semibold text-gray-700 bg-gray-50 rounded-t-2xl">Pending change requests</p>
                    @foreach($pendingRequests as $req)
                        <div class="px-5 py-3 flex flex-wrap items-center justify-between gap-3 text-xs">
                            <p class="text-gray-700">
                                <span class="font-semibold text-gray-900">{{ $mlStages[$req->stage] ?? $req->stage }}</span>
                                to {{ $req->proposed_duration }} days, requested by {{ $req->requester?->first_name }} {{ $req->requester?->last_name }}.
                                <span class="block text-gray-500 mt-0.5">{{ $req->reason }}</span>
                            </p>
                            <div class="flex gap-2">
                                <button type="button" @click="decide({{ $req->id }}, 'approve')" class="px-3 py-1.5 font-semibold rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 cursor-pointer">Approve</button>
                                <button type="button" @click="decide({{ $req->id }}, 'decline')" class="px-3 py-1.5 font-semibold rounded-lg bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 cursor-pointer">Decline</button>
                            </div>
                        </div>
                    @endforeach
                </div>
                @endif
            @endif

            @if($canRequest)
                <x-timeline-request-panel />
            @endif

            @unless($isAuthorView)
                <x-timeline-history :adjustments="$history" :labels="$mlStages" />
            @endunless
            @else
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
            @endif

            <!-- OVERALL TIMELINE -->
            <div class="border-t border-gray-100 pt-6 grid grid-cols-2 sm:grid-cols-3 gap-5 text-center">
                <div>
                    <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">{{ $useSchedule ? 'Scheduled Duration' : 'Estimated Duration' }}</p>
                    <p class="text-xs font-bold text-gray-900 mt-1">
                        @if($useSchedule)
                            {{ $scheduledSpan !== null ? $scheduledSpan . ' days' : '—' }}
                        @else
                        {{ $totalEstimatedDays > 0 ? number_format($totalEstimatedDays, 1) . ' days' : '—' }}
                        @endif
                        @if(!$useSchedule && !$hasFullEstimate && $totalEstimatedDays > 0)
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
                    <p class="text-xs font-bold text-[#11244E] mt-1">
                        @if($useSchedule)
                            {{ $scheduledLeft !== null ? $scheduledLeft . ' days' : '—' }}
                        @else
                            {{ $estimatedRemainingDays !== null ? number_format($estimatedRemainingDays, 1) . ' days' : '—' }}
                        @endif
                    </p>
                </div>
            </div>

            @unless($useSchedule && $isAuthorView)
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
                @if($canSetUp)
                    <form method="POST" action="{{ route('eic.manuscripts.timeline.initialize', $manuscript) }}" class="pt-3" data-setup-schedule>
                        @csrf
                        <p class="text-xs text-gray-600 mb-2">This manuscript has no schedule yet. Set one up to choose each stage's start and end date on a calendar.</p>
                        <button type="submit" class="px-4 py-2 text-xs font-semibold rounded-xl bg-[#11244E] text-white hover:bg-[#0c1a3a] cursor-pointer">Set up schedule</button>
                    </form>
                @endif
            </div>
            @endunless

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