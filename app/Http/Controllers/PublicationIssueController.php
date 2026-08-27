<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\PublicationIssue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use ZipArchive;

/**
 * Shared controller for the Publication Issue feature.
 *
 * Mounted under three different route groups (see routes/web.php):
 *   - eic.journals.issues.*            EIC's per-journal issue list + create
 *   - twg.journals.issues.*            TWG Coordinator's per-journal issue list
 *   - publication-director.issues.*    PD's cross-journal queue
 *
 * The detail page (issues.show) and every stage action are NOT
 * role-prefixed — all three roles land on the same route, and
 * PublicationIssuePolicy decides which action panel is actually live
 * for the current user at the issue's current stage.
 */
class PublicationIssueController extends Controller
{
    /**
     * Per-journal list (EIC/TWG routes pass $journal) or PD's cross-journal
     * queue (publication-director.issues.index has no {journal} segment,
     * so $journal is null here).
     */
    public function index(?Journal $journal = null)
    {
        if ($journal) {
            abort_unless(
                $journal->eic_id === auth()->id() || $journal->twg_coordinator_id === auth()->id(),
                403
            );

            $issues = $journal->issues()->latest('volume')->latest('issue_number')->get();

            $rolePrefix = str(request()->route()->getName())->before('.')->toString();

            return view('journals.issues-index', [
                'journal' => $journal,
                'issues' => $issues,
                'rolePrefix' => $rolePrefix,
            ]);
        }

        // PD cross-journal queue, filterable by journal/stage.
        $query = PublicationIssue::query()->with('journal')->latest('volume')->latest('issue_number');

        if (request()->filled('journal_id')) {
            $query->where('journal_id', request('journal_id'));
        }

        if (request()->filled('stage')) {
            $query->where('stage', request('stage'));
        }

        return view('publication-director.issues-index', [
            'issues' => $query->get(),
            'journals' => Journal::orderBy('title')->get(['id', 'title']),
        ]);
    }

    /**
     * New-issue form. EIC only — TWG and PD are view-only on Draft Prep.
     */
    public function create(Journal $journal)
    {
        $this->authorize('create', [PublicationIssue::class, $journal]);

        return view('journals.issues-create', [
            'journal' => $journal,
            'eligibleManuscripts' => $journal->eligibleManuscriptsForIssue()->get(),
        ]);
    }

    public function store(Request $request, Journal $journal)
    {
        $this->authorize('create', [PublicationIssue::class, $journal]);

        $data = $request->validate([
            'volume' => ['required', 'integer', 'min:1'],
            'issue_number' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('publication_issues')->where(fn ($q) => $q
                    ->where('journal_id', $journal->id)
                    ->where('volume', $request->input('volume'))),
            ],
            'title' => ['nullable', 'string', 'max:255'],
        ]);

        $issue = $journal->issues()->create([
            ...$data,
            'stage' => 'draft_preparation',
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('issues.show', $issue)->with('success', 'Issue created.');
    }

    /**
     * The shared 4-stage detail page.
     */
    public function show(PublicationIssue $issue)
    {
        $this->authorize('view', $issue);

        $issue->load(['journal', 'manuscripts', 'createdBy']);

        return view('issues.show', [
            'issue' => $issue,
            'eligibleManuscripts' => $issue->stage === 'draft_preparation'
                ? $issue->journal->eligibleManuscriptsForIssue()->get()
                : collect(),
        ]);
    }

    /**
     * Draft Preparation: set which ready_for_publication manuscripts are
     * curated into the issue's table of contents, in order.
     */
    public function syncManuscripts(Request $request, PublicationIssue $issue)
    {
        $this->authorize('manageDraft', $issue);

        $data = $request->validate([
            'manuscript_ids' => ['present', 'array'],
            'manuscript_ids.*' => [
                'integer',
                Rule::exists('manuscripts', 'id')->where('journal_id', $issue->journal_id),
            ],
        ]);

        $sync = [];
        foreach (array_values($data['manuscript_ids']) as $order => $manuscriptId) {
            $sync[$manuscriptId] = ['order' => $order];
        }

        $issue->manuscripts()->sync($sync);

        return redirect()->back()->with('success', 'Issue contents updated.');
    }

    /**
     * Draft Preparation: zip every curated manuscript's final-proof file
     * for the EIC to download as a batch.
     */
    public function downloadAll(PublicationIssue $issue)
    {
        $this->authorize('manageDraft', $issue);

        $manuscripts = $issue->manuscripts()->get();

        $tmpDir = storage_path('app/tmp');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $zipPath = $tmpDir.'/issue-'.$issue->id.'-'.now()->timestamp.'.zip';

        $zip = new ZipArchive();
        abort_unless($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true, 500, 'Could not create zip archive.');

        foreach ($manuscripts as $manuscript) {
            $file = $manuscript->getLatestFile('final_proof');

            if (!$file || !Storage::disk('public')->exists($file->file_path)) {
                continue;
            }

            $fullPath = Storage::disk('public')->path($file->file_path);
            $entryName = $file->original_name ?: basename($file->file_path);

            $zip->addFile($fullPath, $manuscript->reference_no.'-'.$entryName);
        }

        $zip->close();

        $downloadName = 'Vol'.$issue->volume.'-Issue'.$issue->issue_number.'.zip';

        return response()->download($zipPath, $downloadName)->deleteFileAfterSend(true);
    }

    /**
     * Layout Compilation: TWG Coordinator uploads the compiled file
     * produced by the external layout app.
     */
    public function uploadLayout(Request $request, PublicationIssue $issue)
    {
        $this->authorize('manageLayout', $issue);

        $request->validate([
            'compiled_file' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:51200'],
        ]);

        $path = $request->file('compiled_file')->store('publication-issues/'.$issue->id, 'public');

        $issue->update(['compiled_file_path' => $path]);

        return redirect()->back()->with('success', 'Compiled file uploaded.');
    }

    /**
     * Issue Proofreading: EIC uploads/approves the final proof.
     */
    public function uploadProof(Request $request, PublicationIssue $issue)
    {
        $this->authorize('manageProofing', $issue);

        $request->validate([
            'final_proof' => ['required', 'file', 'mimes:pdf', 'max:51200'],
        ]);

        $path = $request->file('final_proof')->store('publication-issues/'.$issue->id, 'public');

        $issue->update(['final_proof_path' => $path]);

        return redirect()->back()->with('success', 'Final proof uploaded.');
    }

    /**
     * Advances the issue to its next stage. Authorization and the
     * required-file guard both depend on which stage the issue is
     * currently in.
     */
    public function advance(PublicationIssue $issue)
    {
        $next = match ($issue->stage) {
            'draft_preparation' => 'layout_compilation',
            'layout_compilation' => 'issue_proofreading',
            'issue_proofreading' => 'publication',
            default => null,
        };

        abort_if($next === null, 422, 'This issue has no further stage to advance to.');

        match ($issue->stage) {
            'draft_preparation' => $this->authorize('manageDraft', $issue),
            'layout_compilation' => $this->authorize('manageLayout', $issue),
            'issue_proofreading' => $this->authorize('manageProofing', $issue),
        };

        if ($issue->stage === 'layout_compilation') {
            abort_unless((bool) $issue->compiled_file_path, 422, 'Upload the compiled file before advancing.');
        }

        if ($issue->stage === 'issue_proofreading') {
            abort_unless((bool) $issue->final_proof_path, 422, 'Upload the final proof before advancing.');
        }

        $issue->update(['stage' => $next]);

        return redirect()->back()->with('success', 'Issue advanced to '.str($next)->replace('_', ' ').'.');
    }

    /**
     * Publication stage — Pending sub-state: PD may set/edit the publish
     * date at any time, independent of the lock state.
     */
    public function setPublishDate(Request $request, PublicationIssue $issue)
    {
        $this->authorize('managePublication', $issue);

        $data = $request->validate([
            'publish_date' => ['required', 'date'],
        ]);

        $issue->update($data);

        return redirect()->back()->with('success', 'Publish date updated.');
    }

    /**
     * Publication stage: PD toggles is_locked on/off freely while the
     * issue isn't live yet. Freezes EIC/TWG from touching files once on.
     */
    public function toggleLock(PublicationIssue $issue)
    {
        $this->authorize('managePublication', $issue);

        abort_if($issue->is_published, 422, 'This issue is already live and can no longer be locked or unlocked.');

        $issue->update(['is_locked' => !$issue->is_locked]);

        return redirect()->back()->with('success', $issue->is_locked ? 'Issue locked.' : 'Issue unlocked.');
    }

    /**
     * Publication stage — terminal action: PD publishes the issue.
     * Requires the issue to already be locked. One-directional for now;
     * no unpublish() in this pass.
     */
    public function goLive(PublicationIssue $issue)
    {
        $this->authorize('managePublication', $issue);

        abort_unless($issue->is_locked, 422, 'Lock the issue before publishing it.');
        abort_if($issue->is_published, 422, 'This issue is already live.');

        $issue->update(['is_published' => true]);

        return redirect()->back()->with('success', 'Issue is now live.');
    }
}