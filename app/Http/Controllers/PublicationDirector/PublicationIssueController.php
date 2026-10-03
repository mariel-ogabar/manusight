<?php

namespace App\Http\Controllers\PublicationDirector;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\PublicationIssue;
use App\Notifications\ManuscriptNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\MlPrediction;

class PublicationIssueController extends Controller
{
    /**
     * Canonical license option set — shared by attachManuscript(),
     * publish()'s pre-flight check, and updateMetadata() so the three
     * places that touch `license` can't drift out of sync with each
     * other (previously only updateMetadata's inline validation rule
     * enumerated these).
     */
    public const LICENSES = [
        'CC BY 4.0',
        'CC BY-NC 4.0',
        'CC BY-NC-ND 4.0',
        'CC BY-SA 4.0',
        'All Rights Reserved',
    ];

    /**
     * List every journal as a row (title, issue count, etc.) so the PD can
     * pick which journal's issues to work on. Each row links through to
     * showJournal() rather than dumping every journal's issues on one page.
     */
    public function index()
    {
        $journals = Journal::withCount('publicationIssues')->get();

        $unassignedCounts = Manuscript::where('stage', 'production')
            ->where('production_stage', 'ready_for_publication')
            ->whereNull('publication_issue_id')
            ->whereNotNull('journal_id')
            ->selectRaw('journal_id, count(*) as count')
            ->groupBy('journal_id')
            ->pluck('count', 'journal_id');

        return view('publication-director.publication-issues.index', compact('journals', 'unassignedCounts'));
    }

    /**
     * Single journal's issue-management page: its draft/published issues
     * table plus the ready-for-publication queue, scoped to this journal
     * only. Linked to from index()'s "View Issues" action.
     */
    public function showJournal(Journal $journal)
    {
        $journal->load([
            'publicationIssues' => fn ($q) => $q->orderByDesc('created_at'),
            'publicationIssues.manuscripts',
        ]);

        $journalUnassigned = Manuscript::where('journal_id', $journal->id)
            ->where('stage', 'production')
            ->where('production_stage', 'ready_for_publication')
            ->whereNull('publication_issue_id')
            ->get();

        return view('publication-director.publication-issues.journal', compact('journal', 'journalUnassigned'));
    }

    /**
     * Single issue's own page — the per-publication "View" destination.
     * Read-only: status plus the manuscripts attached to this one issue,
     * each with a View Details link through to its publication-details
     * page. Management actions (attach, send to layout, publish, etc.)
     * are NOT here — those stay on showJournal()'s Manage panel, reached
     * via the "Manage this issue" link below when the issue isn't
     * published yet.
     */
    public function show(PublicationIssue $issue)
    {
        $issue->load('journal', 'manuscripts');

        return view('publication-director.publication-issues.show', compact('issue'));
    }

    /**
     * Standalone "Manage Issue" page — everything that changes state:
     * attach/detach/reorder manuscripts, send to layout, reopen for
     * corrections, publish. This used to be a modal overlaid on
     * showJournal(); it's now its own page (linked from the "Manage &
     * Send to Layout" action there and from show()'s "Manage this
     * issue →" banner) so it has room to breathe and is directly
     * linkable/bookmarkable/back-buttonable.
     *
     * Published issues have nothing left to manage, so they're bounced
     * to the read-only show() page instead.
     */
    public function manage(PublicationIssue $issue)
    {
        if ($issue->isPublished()) {
            return redirect()->route('publication-director.publication-issues.show', $issue);
        }

        $issue->load('journal', 'manuscripts');

        $journalUnassigned = Manuscript::where('journal_id', $issue->journal_id)
            ->where('stage', 'production')
            ->where('production_stage', 'ready_for_publication')
            ->whereNull('publication_issue_id')
            ->get();

        $combinedFile = $issue->combinedFile();

        return view('publication-director.publication-issues.manage', compact('issue', 'journalUnassigned', 'combinedFile'));
    }

    /**
     * Create a new draft issue for a journal.
     *
     * The volume/issue_number uniqueness check is done here via a scoped
     * Rule::unique(), matching the DB-level unique(['journal_id', 'volume',
     * 'issue_number']) index from the create_publication_issues_table
     * migration — that index is still the source of truth (protects
     * against races), but validating it here first means a duplicate
     * submission fails with a normal validation error instead of an
     * uncaught QueryException / raw 500 page.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'journal_id'   => 'required|exists:journals,id',
            'volume'       => 'required|string|max:50',
            'issue_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('publication_issues')->where(
                    fn ($query) => $query
                        ->where('journal_id', $request->input('journal_id'))
                        ->where('volume', $request->input('volume'))
                ),
            ],
        ], [
            'issue_number.unique' => 'This journal already has an issue with that volume and issue number.',
        ]);

        $journal = Journal::find($validated['journal_id']);

        // DOI config is optional by design — a journal without doi_prefix
        // simply publishes without DOIs (see publish()'s `if
        // ($journal?->doi_prefix)` guard). Flagging it here just makes
        // that a visible, deliberate choice for the PD rather than a
        // silent gap discovered only after the issue is published.
        $warning = !$journal?->doi_prefix
            ? "Heads up: {$journal->title} has no DOI prefix configured, so articles in this issue will publish without a DOI."
            : null;

        PublicationIssue::create([
            'journal_id'   => $validated['journal_id'],
            'volume'       => $validated['volume'],
            'issue_number' => $validated['issue_number'],
            'status'       => 'draft',
            'created_by'   => $request->user()->id,
        ]);

        if ($warning) {
            return back()->with('success', 'Draft issue created.')->with('warning', $warning);
        }

        return back()->with('success', 'Draft issue created.');
    }

    /**
     * Attach a ready_for_publication manuscript to a draft issue, placing
     * it at the end of that issue's current ordering. Only meaningful for
     * draft issues — a published issue is locked (see publish()).
     *
     * DOI and license are both entered manually here rather than at
     * publish time: they're permanent, citable attributes that don't
     * depend on the issue's final page ordering, so setting them (and
     * catching mistakes) before the combined layout file is built is
     * safer than fixing them after TWG has already typeset the issue.
     * Neither is required here, though — publish() enforces license is
     * set by the time the issue actually goes out (see its pre-flight
     * check below); a PD who forgets can still fix it via the
     * publication-details edit screen before publishing.
     */
    public function attachManuscript(Request $request, PublicationIssue $issue)
    {
        if (!$issue->isDraft()) {
            return back()->with('error', 'This issue has already been sent to layout or published and can no longer be modified.');
        }

        $validated = $request->validate([
            'manuscript_id' => 'required|exists:manuscripts,id',
            'doi'           => ['nullable', 'string', 'max:255', Rule::unique('manuscripts', 'doi')],
            'license'       => ['nullable', Rule::in(self::LICENSES)],
        ], [
            'doi.unique' => 'That DOI is already assigned to another manuscript.',
        ]);

        $manuscript = Manuscript::findOrFail($validated['manuscript_id']);

        if ($manuscript->journal_id !== $issue->journal_id) {
            return back()->with('error', 'That manuscript belongs to a different journal than this issue.');
        }

        if ($manuscript->stage !== 'production' || $manuscript->production_stage !== 'ready_for_publication') {
            return back()->with('error', 'Only manuscripts that are ready for publication can be attached to an issue.');
        }

        $nextPosition = (int) ($issue->manuscripts()->max('position') ?? 0) + 1;

        $manuscript->update([
            'publication_issue_id' => $issue->id,
            'position'             => $nextPosition,
            // Denormalized copy kept in sync so anything already reading
            // $manuscript->volume / issue_number doesn't break — see the
            // note on the publication_issue_id migration.
            'volume'                => $issue->volume,
            'issue_number'          => $issue->issue_number,
            'doi'                   => $validated['doi'] ?? $manuscript->doi,
            'license'               => $validated['license'] ?? $manuscript->license,
        ]);

        try {
            $issueBacklog = $issue->manuscripts()->count();
            $staffWorkload = Manuscript::where('stage', 'production')
                ->where('production_stage', 'ready_for_publication')
                ->whereNull('publication_issue_id')
                ->count();

            $publicationPrediction = MlPrediction::where('manuscript_id', $manuscript->id)
                ->where('stage', 'publication')
                ->first();

            if ($publicationPrediction) {
                // Tawagin ang bagong recalculation method gamit ang recirculation/active features
                app(\App\Services\MlPredictionService::class)->predictPublicationRecalc(
                    $publicationPrediction,
                    [
                        'subject_area' => $manuscript->subjectArea->name ?? $manuscript->subject_area,
                        'page_count' => $manuscript->page_count ?? 1,
                        'issue_volume_backlog' => $issueBacklog,
                        'editorial_indexing_staff_workload' => $staffWorkload,
                    ]
                );
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Failed to generate publication prediction: ' . $e->getMessage());
        }

        return back()->with('success', "Manuscript {$manuscript->reference_no} attached to {$issue->label()}.");
    }

    /**
     * Detach a manuscript from a draft issue, returning it to the
     * unassigned queue.
     */
    public function detachManuscript(PublicationIssue $issue, Manuscript $manuscript)
    {
        if (!$issue->isDraft()) {
            return back()->with('error', 'This issue has already been sent to layout or published and can no longer be modified.');
        }

        if ($manuscript->publication_issue_id !== $issue->id) {
            return back()->with('error', 'That manuscript is not attached to this issue.');
        }

        $manuscript->update([
            'publication_issue_id' => null,
            'position'             => null,
            'volume'               => null,
            'issue_number'         => null,
        ]);

        return back()->with('success', "Manuscript {$manuscript->reference_no} removed from {$issue->label()}.");
    }

    /**
     * Reorder the manuscripts attached to a draft issue. The PD's drag-and-
     * drop list posts the full manuscript_ids array in its new order; each
     * position is written as its 1-based index in that array. Only draft
     * issues can be reordered — attach/detach share the same isDraft()
     * guard, and reordering after layout has started would silently
     * invalidate the combined file's already-typeset page order.
     */
    public function reorder(Request $request, PublicationIssue $issue)
    {
        if (!$issue->isDraft()) {
            return back()->with('error', 'This issue has already been sent to layout or published and can no longer be modified.');
        }

        $validated = $request->validate([
            'manuscript_ids'   => 'required|array',
            'manuscript_ids.*' => 'integer|exists:manuscripts,id',
        ]);

        $issueManuscriptIds = $issue->manuscripts()->pluck('manuscripts.id');

        // Every manuscript currently in the issue must appear exactly once
        // in the posted order — guards against a stale page (someone else
        // detached a manuscript in another tab) silently dropping it from
        // the ordering, or a tampered request sneaking in an id that was
        // never attached to this issue.
        if (
            $issueManuscriptIds->count() !== count($validated['manuscript_ids'])
            || $issueManuscriptIds->diff($validated['manuscript_ids'])->isNotEmpty()
        ) {
            return back()->with('error', 'That reorder didn\'t match this issue\'s current manuscripts — refresh and try again.');
        }

        DB::transaction(function () use ($validated) {
            foreach ($validated['manuscript_ids'] as $index => $manuscriptId) {
                Manuscript::where('id', $manuscriptId)->update(['position' => $index + 1]);
            }
        });

        return back()->with('success', "{$issue->label()} reordered.");
    }

    /**
     * Hand a fully-assembled draft issue off to the TWG Coordinator to
     * produce the combined issue file (cover, TOC, merged pagination).
     * PD can no longer attach/detach/reorder manuscripts once this runs —
     * see attachManuscript()/detachManuscript()'s isDraft() guards, which
     * now correctly block on layout_in_progress too since they only
     * proceed when isDraft() is true.
     */
    public function sendToLayout(PublicationIssue $issue)
    {
        if (!$issue->isDraft()) {
            return back()->with('error', 'Only a draft issue can be sent to layout.');
        }

        if ($issue->manuscripts()->count() === 0) {
            return back()->with('error', 'Attach at least one manuscript before sending this issue to layout.');
        }

        $issue->update(['status' => 'layout_in_progress']);

        if ($coordinator = $issue->journal?->twgCoordinator) {
            $coordinator->notify(new ManuscriptNotification(
                "{$issue->label()} has been assembled and is ready for layout.",
                route('twg.publication-issues.index'),
                'View Issue'
            ));
        }

        return back()->with('success', "{$issue->label()} sent to TWG for layout.");
    }

    /**
     * Send an approved-but-not-yet-published issue back to the TWG
     * Coordinator for corrections. Fills the gap where, before this
     * method existed, an issue that reached ready_to_publish had no way
     * back to layout_in_progress — the PD's only options were to publish
     * an issue they'd spotted a problem in, or leave it stuck. Clears the
     * approval so approveLayout() must be re-run on the corrected file;
     * keeps the same assigned Typesetter rather than forcing a
     * reassignment for what's usually a small fix.
     */
    public function reopenLayout(Request $request, PublicationIssue $issue)
    {
        if (!$issue->isReadyToPublish()) {
            return back()->with('error', 'Only an issue that is ready to publish can be reopened for corrections.');
        }

        $request->validate([
            'reason' => 'required|string|max:2000',
        ]);

        $issue->update([
            'status'             => 'layout_in_progress',
            'layout_approved_at' => null,
            'layout_approved_by' => null,
        ]);

        $message = "{$issue->label()} was sent back for corrections: {$request->reason}";

        if ($coordinator = $issue->journal?->twgCoordinator) {
            $coordinator->notify(new ManuscriptNotification(
                $message,
                route('twg.publication-issues.index'),
                'View Issue'
            ));
        }

        // Every attached manuscript's author gets a heads-up too — an
        // issue being sent back means their "final" layout is changing
        // again before it actually goes live, and they shouldn't find
        // out only once it's republished.
        foreach ($issue->manuscripts as $manuscript) {
            if ($manuscript->user) {
                $manuscript->user->notify(new ManuscriptNotification(
                    "Manuscript {$manuscript->reference_no}: {$message}",
                    route('author.manuscripts.stage', [$manuscript, 'ready_for_publication'])
                ));
            }
        }

        return back()->with('success', "{$issue->label()} reopened for corrections.");
    }

    /**
     * Publish an issue whose combined layout file has been approved by
     * the TWG Coordinator: lock in the PD-entered starting_page and
     * published_at for every attached manuscript, set stage, lock the
     * issue, and notify each manuscript's EIC, TWG coordinator, and author.
     *
     * DOI is NOT touched here — it's entered manually by the PD back at
     * attachManuscript() time, since it doesn't depend on the issue's
     * final page ordering. Starting page IS entered here, per manuscript,
     * because it genuinely can't be known until the issue's manuscript
     * list is final (adding/removing a manuscript earlier would shift
     * every page number after it).
     *
     * License is also NOT touched here — same as DOI, it's set earlier
     * (at attachManuscript() or via the publication-details edit screen)
     * — but unlike DOI it's a hard requirement: every manuscript going
     * out under this issue must have a license on record before publish
     * is allowed to run, checked below alongside the starting-page gate.
     */
    public function publish(Request $request, PublicationIssue $issue)
    {
        if ($issue->isPublished()) {
            return back()->with('error', 'This issue has already been published.');
        }

        if (!$issue->isReadyToPublish()) {
            return back()->with('error', 'This issue can\'t be published until its combined layout file has been approved by the TWG Coordinator.');
        }

        $manuscripts = $issue->manuscripts()->get();

        if ($manuscripts->isEmpty()) {
            return back()->with('error', 'Attach at least one manuscript before publishing this issue.');
        }

        // License gate — checked before the request even validates the
        // page-number fields below, so a PD who forgot to set a license
        // finds out immediately rather than after filling in every page
        // number. Points them at the fix (the publication-details edit
        // screen) rather than just naming the problem.
        foreach ($manuscripts as $manuscript) {
            if (empty($manuscript->license)) {
                return back()->with(
                    'error',
                    "Manuscript {$manuscript->reference_no} has no license set. " .
                    "Add one from its publication details page before publishing this issue."
                );
            }
        }

        $request->validate([
            'published_at'          => 'nullable|date',
            'manuscript_dates'      => 'nullable|array',
            'manuscript_dates.*'    => 'nullable|date',
            'manuscript_pages'      => 'required|array',
            'manuscript_pages.*'    => 'required|integer|min:1',
            'manuscript_pages_end'   => 'nullable|array',
            'manuscript_pages_end.*' => 'nullable|integer|min:1',
        ], [
            'manuscript_pages.required'   => 'A starting page is required for every manuscript before publishing.',
            'manuscript_pages.*.required' => 'A starting page is required for every manuscript before publishing.',
            'manuscript_pages_end.*.integer' => 'The ending page must be a whole number.',
        ]);

        $publishedAt = $request->date('published_at') ?? now()->toDateString();
        // array_filter drops blank rows (an untouched date input submits as
        // an empty string, not an absent key, so a plain isset()/?? check
        // wouldn't fall back to $publishedAt for those rows).
        $manuscriptDateOverrides = array_filter($request->input('manuscript_dates', []));
        $manuscriptPages = $request->input('manuscript_pages', []);
        // Ending page is optional per-manuscript — a manuscript published
        // without one simply has no recorded page range end (e.g. legacy
        // issues published before this field existed).
        $manuscriptPagesEnd = array_filter($request->input('manuscript_pages_end', []));

        // Every manuscript in the issue needs a page entry — checked here
        // (rather than relying only on the 'required' rule above, which
        // only guarantees the array isn't empty) so a manuscript added to
        // the issue after the form was rendered can't silently publish
        // with no starting_page.
        foreach ($manuscripts as $manuscript) {
            if (empty($manuscriptPages[$manuscript->id])) {
                return back()->with('error', "Missing a starting page for {$manuscript->reference_no}.")->withInput();
            }

            if (
                !empty($manuscriptPagesEnd[$manuscript->id])
                && (int) $manuscriptPagesEnd[$manuscript->id] < (int) $manuscriptPages[$manuscript->id]
            ) {
                return back()->with('error', "The ending page for {$manuscript->reference_no} can't be earlier than its starting page.")->withInput();
            }
        }

        DB::transaction(function () use ($manuscripts, $issue, $publishedAt, $manuscriptDateOverrides, $manuscriptPages, $manuscriptPagesEnd) {
            foreach ($manuscripts as $manuscript) {
                // Per-manuscript override, if the PD set one for this
                // row; otherwise every manuscript defaults to the
                // issue-wide publish date.
                $manuscriptPublishedAt = $manuscriptDateOverrides[$manuscript->id] ?? $publishedAt;

                $manuscript->update([
                    'starting_page' => (int) $manuscriptPages[$manuscript->id],
                    'ending_page'   => isset($manuscriptPagesEnd[$manuscript->id])
                        ? (int) $manuscriptPagesEnd[$manuscript->id]
                        : null,
                    'published_at'  => $manuscriptPublishedAt,
                    'stage'         => 'publication',
                ]);
                //  Isara ang RF-5 publication timer at i-save ang actual days para sa ML dataset
                // Publication runs from final-proof approval (publication_started_at) to
                // publish. Manuscripts without that column set keep the old updated_at
                // measurement.
                $publicationStart = $manuscript->publication_started_at ?? $manuscript->updated_at;
                $actualDays = round($publicationStart->diffInDays(now(), true), 2);

                $manuscript->update(['publication_completed_at' => now()]);

                \App\Models\MlPrediction::where('manuscript_id', $manuscript->id)
                    ->where('stage', 'publication')
                    ->latest()
                    ->first()
                    ?->update(['actual_days' => $actualDays]);

                rescue(fn () => app(\App\Services\TimelineScheduler::class)
                    ->markCompleted($manuscript, 'publication', now(), (float) $actualDays));

                $this->notifyPublished($manuscript, $issue);
            }

            $issue->update([
                'status'       => 'published',
                'published_at' => $publishedAt,
            ]);
        });

        return back()->with('success', "{$issue->label()} published with {$manuscripts->count()} manuscript(s).");
    }

    /**
     * Journal-scoped list of every manuscript that has been published
     * under this journal, across all of its issues. Distinct from
     * showJournal(), which is about assembling/publishing issues — this
     * is the browsable "what's actually live" view, since nothing else
     * lists a journal's published output as a set.
     */
    public function publishedManuscripts(Journal $journal)
    {
        $issues = $journal->publicationIssues()
            ->where('status', 'published')
            // manuscripts.user/coAuthors/journal are eager-loaded because
            // the view calls $manuscript->citation per row, and that
            // accessor touches all three — without this, each row fires
            // 3 extra lazy queries (real N+1 across issues x manuscripts).
            ->with(['manuscripts.user', 'manuscripts.coAuthors', 'manuscripts.journal'])
            ->orderByDesc('published_at')
            ->get();

        return view('publication-director.publication-issues.published', compact('journal', 'issues'));
    }

    /**
     * Consolidated publication-details form for a single manuscript: DOI,
     * license, volume, issue number, starting page, and publish date.
     * These previously only existed scattered across read-only views (the
     * author/EIC publication tabs, the PD's issue-journal list) with no
     * single place to see or correct them.
     */
    public function editMetadata(Manuscript $manuscript)
    {
        $manuscript->load('publicationIssue.journal');

        return view('publication-director.publication-issues.edit-metadata', compact('manuscript'));
    }

    /**
     * Update a manuscript's publication metadata: DOI, license, page
     * range, and publish date. Volume/issue number are deliberately not
     * accepted here — they're a denormalized copy of the manuscript's
     * assigned PublicationIssue, kept in sync by attachManuscript() /
     * detachManuscript() only, so editing them on this form could desync
     * a manuscript from the issue it actually belongs to.
     *
     * Before publish, this is a free edit — nothing is live yet. Once the
     * manuscript's issue is published, the same fields are still
     * editable (a wrong DOI or license shouldn't require a database
     * console to fix), but a reason is required and the author is
     * notified, mirroring the reopenLayout() precedent for corrections
     * made after the point of no return.
     */
    public function updateMetadata(Request $request, Manuscript $manuscript)
    {
        $isPublished = $manuscript->publicationIssue?->isPublished() ?? false;

        $rules = [
            'doi'            => ['nullable', 'string', 'max:255', Rule::unique('manuscripts', 'doi')->ignore($manuscript->id)],
            'license'        => ['nullable', Rule::in(self::LICENSES)],
            'starting_page'  => 'nullable|integer|min:1',
            'ending_page'    => 'nullable|integer|min:1|gte:starting_page',
            'published_at'   => 'nullable|date',
        ];

        if ($isPublished) {
            $rules['reason'] = 'required|string|max:2000';
        }

        $validated = $request->validate($rules, [
            'doi.unique'      => 'That DOI is already assigned to another manuscript.',
            'reason.required' => 'A reason is required when correcting details on an already-published manuscript.',
        ]);

        $manuscript->update([
            'doi'           => $validated['doi'] ?? null,
            'license'       => $validated['license'] ?? null,
            'starting_page' => $validated['starting_page'] ?? null,
            'ending_page'   => $validated['ending_page'] ?? null,
            'published_at'  => $validated['published_at'] ?? null,
        ]);

        if ($isPublished && $manuscript->user) {
            $manuscript->user->notify(new ManuscriptNotification(
                "The publication details for manuscript {$manuscript->reference_no} were corrected: {$validated['reason']}",
                route('author.manuscripts.stage', [$manuscript, 'publication'])
            ));
        }

        return back()->with('success', 'Publication details updated.');
    }

    /**
     * Notify the manuscript's EIC, TWG coordinator, and author that it's
     * been published.
     */
    private function notifyPublished(Manuscript $manuscript, PublicationIssue $issue): void
    {
        $message = "Manuscript {$manuscript->reference_no} has been published in {$issue->label()}.";

        if ($eic = $manuscript->journal?->eic) {
            $eic->notify(new ManuscriptNotification(
                $message,
                route('eic.manuscripts.stage', [$manuscript, 'publication'])
            ));
        }

        if ($coordinator = $manuscript->journal?->twgCoordinator) {
            $coordinator->notify(new ManuscriptNotification(
                $message,
                route('twg.manuscripts.stage', [$manuscript, 'ready_for_publication'])
            ));
        }

        if ($manuscript->user) {
            $manuscript->user->notify(new ManuscriptNotification(
                "Congratulations! Your manuscript {$manuscript->reference_no} has been published.",
                route('author.manuscripts.stage', [$manuscript, 'publication'])
            ));
        }
    }
}