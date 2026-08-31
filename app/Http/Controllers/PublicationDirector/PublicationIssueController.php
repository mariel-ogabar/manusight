<?php

namespace App\Http\Controllers\PublicationDirector;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\PublicationIssue;
use App\Notifications\ManuscriptNotification;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PublicationIssueController extends Controller
{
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
     */
    public function attachManuscript(Request $request, PublicationIssue $issue)
    {
        if (!$issue->isDraft()) {
            return back()->with('error', 'This issue has already been sent to layout or published and can no longer be modified.');
        }

        $validated = $request->validate([
            'manuscript_id' => 'required|exists:manuscripts,id',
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
        ]);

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
     * the TWG Coordinator: assign every attached manuscript a sequential
     * starting_page and a unique DOI, set published_at and stage, lock the
     * issue, and notify each manuscript's EIC, TWG coordinator, and author.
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

        $request->validate([
            'published_at'      => 'nullable|date',
            'manuscript_dates'   => 'nullable|array',
            'manuscript_dates.*' => 'nullable|date',
        ]);

        $publishedAt = $request->date('published_at') ?? now()->toDateString();
        // array_filter drops blank rows (an untouched date input submits as
        // an empty string, not an absent key, so a plain isset()/?? check
        // wouldn't fall back to $publishedAt for those rows).
        $manuscriptDateOverrides = array_filter($request->input('manuscript_dates', []));
        $journal = $issue->journal;

        // The doi column has a DB-level unique index specifically to catch
        // a race between two concurrent publish() calls generating the
        // same candidate DOI (see add_unique_index_to_manuscripts
        // migration) — the do-while loop below only guards against
        // duplicates within this single request. Wrapping the transaction
        // lets a genuine collision surface as a normal flash message and
        // an intact, unpublished issue the PD can just retry, instead of
        // an uncaught QueryException reaching the browser as a raw error
        // page while leaving the transaction's rollback state unclear to
        // the user.
        try {
            DB::transaction(function () use ($manuscripts, $journal, $issue, $publishedAt, $manuscriptDateOverrides) {
                $runningPage = 1;

                // Seed the DOI sequence the same way the old TwgController
                // auto-generation did: continue from the highest existing
                // numeric suffix for this journal, or the journal's configured
                // start number if none exist yet.
                $nextDoiNumber = null;
                if ($journal?->doi_prefix) {
                    $latestWithDoi = Manuscript::where('journal_id', $journal->id)
                        ->whereNotNull('doi')
                        ->latest('id')
                        ->first();

                    $nextDoiNumber = ($latestWithDoi && preg_match('/\.(\d+)$/', $latestWithDoi->doi, $matches))
                        ? intval($matches[1]) + 1
                        : ($journal->doi_start_number ?? 1);
                }

                foreach ($manuscripts as $manuscript) {
                    $doi = $manuscript->doi;

                    if (!$doi && $journal?->doi_prefix) {
                        do {
                            $candidateDoi = "{$journal->doi_prefix}.{$journal->doi_year}.{$nextDoiNumber}";
                            $exists = Manuscript::where('doi', $candidateDoi)->exists();
                            if ($exists) {
                                $nextDoiNumber++;
                            }
                        } while ($exists);

                        $doi = $candidateDoi;
                        $nextDoiNumber++;
                    }

                    // Per-manuscript override, if the PD set one for this
                    // row; otherwise every manuscript defaults to the
                    // issue-wide publish date so the common case (no
                    // overrides) behaves exactly as before.
                    $manuscriptPublishedAt = $manuscriptDateOverrides[$manuscript->id] ?? $publishedAt;

                    $manuscript->update([
                        'doi'            => $doi,
                        'starting_page'  => $runningPage,
                        'published_at'   => $manuscriptPublishedAt,
                        'stage'          => 'publication',
                    ]);

                    $runningPage += max((int) ($manuscript->page_count ?? 1), 1);

                    $this->notifyPublished($manuscript, $issue);
                }

                $issue->update([
                    'status'       => 'published',
                    'published_at' => $publishedAt,
                ]);
            });
        } catch (QueryException $e) {
            // Unique constraint violation (SQLSTATE 23000) means the DOI
            // race actually happened — everything above rolled back
            // automatically, so the issue is still intact at
            // ready_to_publish and safe to retry.
            if ((int) $e->getCode() === 23000 || str_contains($e->getMessage(), 'Duplicate entry')) {
                return back()->with('error', 'A DOI conflict occurred while publishing — this can happen if two publish actions ran at the same time. Nothing was changed; please try publishing again.');
            }

            throw $e;
        }

        return back()->with('success', "{$issue->label()} published with {$manuscripts->count()} manuscript(s).");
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