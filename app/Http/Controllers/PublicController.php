<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\ManuscriptFile;
use App\Models\Manuscript;
use App\Models\PublicationIssue;
use Illuminate\Support\Facades\Storage;

/**
 * Public, unauthenticated read-only access to whatever the journals have
 * actually published. Everything the editorial/production pipeline builds
 * (issue assembly, layout, page ranges, citations) is worthless to a reader
 * if it's locked behind a login — this is the "front door" the rest of the
 * app has been producing content for.
 *
 * Every method here is a hard gate on publication status: an active
 * journal can still have draft issues and in-production manuscripts, and
 * none of that is reachable through these routes. A 404 is used rather
 * than a 403 for anything not yet published, so an unpublished issue's
 * existence isn't leaked to an anonymous visitor.
 */
class PublicController extends Controller
{
    /**
     * Landing page: every active journal that has at least one published
     * issue. A journal with zero published issues yet isn't hidden, but
     * the list makes clear whether there's anything to read.
     */
    public function journals()
    {
        $journals = Journal::where('is_active', true)
            ->withCount(['publicationIssues as published_issues_count' => function ($query) {
                $query->where('status', 'published');
            }])
            ->orderBy('title')
            ->get();

        return view('public.journals.index', compact('journals'));
    }

    /**
     * A single journal's public page: its metadata plus every published
     * issue, most recent first.
     */
    public function journal(Journal $journal)
    {
        abort_unless($journal->is_active, 404);

        $issues = $journal->publicationIssues()
            ->where('status', 'published')
            ->orderByDesc('published_at')
            ->get();

        return view('public.journals.show', compact('journal', 'issues'));
    }

    /**
     * A single published issue's table of contents: every attached
     * manuscript in PD-set reading order, plus a link to the combined
     * issue file (cover/TOC/merged pagination) if the Coordinator
     * uploaded one.
     */
    public function issue(Journal $journal, PublicationIssue $issue)
    {
        abort_unless($journal->is_active, 404);
        abort_unless($issue->journal_id === $journal->id, 404);
        abort_unless($issue->isPublished(), 404);

        $manuscripts = $issue->manuscripts()
            ->with(['user.authorProfile', 'coAuthors'])
            ->get();

        $combinedFile = $issue->combinedFile();

        return view('public.issues.show', compact('journal', 'issue', 'manuscripts', 'combinedFile'));
    }

    /**
     * A single published manuscript's public record: abstract, authors,
     * keywords, subject area, license, citation string, and a download
     * link for its final approved proof — the same file TWG generated
     * and the author signed off on in Final Proof Review, not any
     * intermediate copyediting/typesetting draft.
     */
    public function manuscript(Journal $journal, PublicationIssue $issue, Manuscript $manuscript)
    {
        abort_unless($journal->is_active, 404);
        abort_unless($issue->journal_id === $journal->id, 404);
        abort_unless($issue->isPublished(), 404);
        abort_unless($manuscript->publication_issue_id === $issue->id, 404);

        $manuscript->load(['user.authorProfile', 'coAuthors', 'keywords', 'subjectArea', 'journal']);

        $finalFile = $manuscript->getLatestFile('final_proof');

        return view('public.manuscripts.show', compact('journal', 'issue', 'manuscript', 'finalFile'));
    }

    /**
     * Stream a manuscript's final proof or an issue's combined file to an
     * anonymous visitor. Deliberately its own route (not a re-use of the
     * authenticated files.stream route) so publication status is checked
     * here rather than relying on that route's auth middleware to have
     * kept unpublished files unreachable — a manuscript's copyediting or
     * typesetting drafts are never exposed through this endpoint even if
     * someone guesses their file id.
     */
    public function download(ManuscriptFile $file)
    {
        if ($file->manuscript_id) {
            $manuscript = Manuscript::find($file->manuscript_id);

            abort_unless(
                $manuscript
                    && $file->file_type === 'final_proof'
                    && $manuscript->publicationIssue
                    && $manuscript->publicationIssue->isPublished(),
                404
            );
        } elseif ($file->publication_issue_id) {
            $issue = PublicationIssue::find($file->publication_issue_id);

            abort_unless(
                $issue
                    && $file->file_type === 'combined_issue'
                    && $issue->isPublished(),
                404
            );
        } else {
            abort(404);
        }

        abort_unless(Storage::disk('public')->exists($file->file_path), 404);

        $filename = $file->original_name ?: basename($file->file_path);

        return response()->file(Storage::disk('public')->path($file->file_path), [
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }
}
