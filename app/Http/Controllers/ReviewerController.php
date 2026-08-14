<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Manuscript;
use App\Models\Review;
use App\Traits\ConvertsDocumentsToPdf;
use App\Models\ReviewAttachment;

class ReviewerController extends Controller
{
    use ConvertsDocumentsToPdf;
    public function index(Request $request)
    {
        $user = Auth::user();

        // Direktang kunin ang mga manuscripts gamit ang Query Builder kasama ang pivot data
        $query = DB::table('manuscript_reviewer')
            ->join('manuscripts', 'manuscript_reviewer.manuscript_id', '=', 'manuscripts.id')
            ->leftJoin('journals', 'manuscripts.journal_id', '=', 'journals.id')
            ->leftJoin('users as authors', 'manuscripts.user_id', '=', 'authors.id')
            ->where('manuscript_reviewer.reviewer_id', $user->id)
            ->select(
                'manuscripts.*',
                'manuscript_reviewer.status as status',
                'manuscript_reviewer.response_due_date',
                'manuscript_reviewer.review_due_date',
                'manuscripts.id as manuscript_id',
                'journals.title as journal_title',
                'authors.first_name as author_first_name',
                'authors.last_name as author_last_name'
            );

        // Search filter
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function($q) use ($search) {
                $q->where('manuscripts.title', 'like', "%{$search}%")
                  ->orWhere('manuscripts.reference_no', 'like', "%{$search}%");
            });
        }

        // Status filter
        if ($request->filled('status')) {
            $status = $request->input('status');
            if ($status === 'completed') {
                $query->whereIn('manuscript_reviewer.status', ['completed', 'review_submitted']);
            } else {
                $query->where('manuscript_reviewer.status', $status);
            }
        }

        $list = $query->get();

        // Metric counts gamit ang diretsong DB table query para sigurado
        $baseCountQuery = DB::table('manuscript_reviewer')->where('reviewer_id', $user->id);
        
        $totalAssignedCount = (clone $baseCountQuery)->count();
        $pendingInvitationsCount = (clone $baseCountQuery)->where('status', 'invited')->count();
        $inProgressCount = (clone $baseCountQuery)->where('status', 'in_progress')->count();
        $completedReviewsCount = (clone $baseCountQuery)->whereIn('status', ['completed', 'review_submitted'])->count();
        $declinedReviewsCount = (clone $baseCountQuery)->where('status', 'declined')->count();

        return view('reviewer.dashboard', compact(
            'list', 
            'totalAssignedCount', 
            'pendingInvitationsCount', 
            'inProgressCount', 
            'completedReviewsCount',
            'declinedReviewsCount'
        ));
    }

    public function show(Manuscript $manuscript, $stage = null)
    {
        $user = Auth::user();

        $pivotData = DB::table('manuscript_reviewer')
            ->where('reviewer_id', $user->id)
            ->where('manuscript_id', $manuscript->id)
            ->first();

        if (!$pivotData) {
            return redirect()->route('reviewer.dashboard')->with('error', 'You are not assigned to this manuscript.');
        }

        $reviewStatus = $pivotData->status ?? 'invited';

        if (!$stage) {
            $hasReachedReview = session('reached_review_' . $manuscript->id, false) || 
                                Review::where('manuscript_id', $manuscript->id)->where('reviewer_id', $user->id)->exists();

            if (in_array($reviewStatus, ['review_submitted', 'completed']) || ($reviewStatus === 'in_progress' && $hasReachedReview)) {
                $targetStage = 'review'; 
            } elseif ($reviewStatus === 'in_progress') {
                $targetStage = 'guidelines';
            } else {
                $targetStage = 'invitation';
            }
            
            return redirect()->route('reviewer.manuscripts.show', ['manuscript' => $manuscript->id, 'stage' => $targetStage]);
        }

        $manuscript->load([
            'journal',
            'files' => function($query) {
                $query->where('is_selected', true);
            },
            'user'
        ]);

        $review = Review::where('manuscript_id', $manuscript->id)
                                    ->where('reviewer_id', $user->id)
                                    ->first();

        $viewName = "reviewer.workflow.{$stage}";

        if (!view()->exists($viewName)) {
            $viewName = "reviewer.workflow.invitation";
        }

        return view($viewName, compact('manuscript', 'pivotData', 'stage', 'review'));
    }

    public function storeResponse(Request $request, Manuscript $manuscript)
    {
        $request->validate([
            'decision' => 'required|in:accept,decline',
            'message' => 'nullable|string',
        ]);

        $user = Auth::user();
        $status = $request->decision === 'accept' ? 'in_progress' : 'declined';

        $manuscript->reviewers()->updateExistingPivot($user->id, [
            'status' => $status,
            'response_date' => now(),
        ]);

        if ($request->decision === 'accept') {
            return redirect()->route('reviewer.manuscripts.show', [$manuscript, 'guidelines'])
                             ->with('success', 'Review invitation accepted. Please read the review guidelines.');
        }

        return redirect()->route('reviewer.dashboard')
                         ->with('success', 'Review invitation declined successfully.');
    }

    public function storeReview(Request $request, Manuscript $manuscript)
    {
        $request->validate([
            'comments_to_editor' => 'nullable|string',
            'comments_to_author_and_editor' => 'nullable|string',
            'recommendation' => 'required_if:action,submit|nullable|in:accept,minor_revision,major_revision,decline',
            'action' => 'required|in:draft,submit',
        ]);

        $user = Auth::user();
        $isSubmitting = $request->action === 'submit';

        $review = Review::updateOrCreate(
            [
                'manuscript_id' => $manuscript->id,
                'reviewer_id' => $user->id,
            ],
            [
                'comments_to_editor' => $request->comments_to_editor,
                'comments_to_author_and_editor' => $request->comments_to_author_and_editor,
                'recommendation' => $request->recommendation,
                'is_submitted' => $isSubmitting,
            ]
        );

        if ($isSubmitting) {
            DB::table('manuscript_reviewer')
                ->where('reviewer_id', $user->id)
                ->where('manuscript_id', $manuscript->id)
                ->update([
                    'status' => 'review_submitted',
                    'completed_at' => now(),
                ]);
            
            return redirect()->route('reviewer.dashboard')
                            ->with('success', 'Review successfully submitted to the editor.');
        }

        return redirect()->back()->with('success', 'Review draft saved successfully.');
    }

    public function storeAttachment(Request $request, Manuscript $manuscript)
    {
        $request->validate([
            'reviewer_files.*' => 'required|file|max:10240',
        ]);

        $user = Auth::user();

        $review = Review::firstOrCreate(
            [
                'manuscript_id' => $manuscript->id,
                'reviewer_id' => $user->id,
            ],
            [
                'is_submitted' => false,
            ]
        );

       if ($request->hasFile('reviewer_files')) {
            foreach ($request->file('reviewer_files') as $file) {
                $originalName = $file->getClientOriginalName();
                $originalPath = $file->store('reviewer-attachments', 'public');
                
                $pdfPath = $this->convertToPdf($originalPath, 'reviewer-attachments/previews');

                $review->attachments()->create([
                    'file_path' => $originalPath,
                    'pdf_preview_path' => $pdfPath,
                    'original_name' => $originalName,
                ]);
            }
        }

        return response()->json(['success' => true, 'message' => 'Files uploaded successfully.']);
    }

    public function previewAttachment(ReviewAttachment $attachment)
    {
        $manuscript = $attachment->review->manuscript;
        $mainFile = $attachment;
        $isReviewerAttachment = true;

        return view('manuscripts.preview', compact('attachment', 'manuscript', 'mainFile', 'isReviewerAttachment'));
    }

    public function destroyAttachment(ReviewAttachment $attachment)
    {

    if (\Illuminate\Support\Facades\Storage::disk('public')->exists($attachment->file_path)) {
        \Illuminate\Support\Facades\Storage::disk('public')->delete($attachment->file_path);
    }

    if ($attachment->pdf_preview_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($attachment->pdf_preview_path)) {
        \Illuminate\Support\Facades\Storage::disk('public')->delete($attachment->pdf_preview_path);
    }
        $attachment->delete();
        return back()->with('success', 'Attachment removed successfully.');
    }
}