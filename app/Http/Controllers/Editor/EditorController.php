<?php

namespace App\Http\Controllers\Editor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\Manuscript;
use App\Models\User;
use App\Models\EditorialFeedback;
use App\Notifications\ManuscriptNotification;
use Illuminate\Validation\Rule;
use App\Traits\ConvertsDocumentsToPdf;
use App\Models\Journal;
use App\Models\MlPrediction;
use App\Services\ManuscriptDiffService;

class EditorController extends Controller
{
    use ConvertsDocumentsToPdf;
    public function index(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $allAssigned = $user->editorAssignedManuscripts();
        $totalCount = $allAssigned->count();
        $underReviewCount = (clone $allAssigned)->where('stage', 'peer_review')->count();
        $needsRecCount = (clone $allAssigned)->where('stage', 'final_editorial_decision')->count();
        $acceptedCount = (clone $allAssigned)->where('stage', 'publication')->count();

        $journalQuery = \App\Models\Journal::whereHas('manuscripts', function($q) use ($user) {
            $q->where('assigned_editor_id', $user->id);
        })->withCount([
            'manuscripts as total_manuscripts_count' => function($q) use ($user) {
                $q->where('assigned_editor_id', $user->id);
            },
            'manuscripts as under_review_count' => function($q) use ($user) {
                $q->where('assigned_editor_id', $user->id)->where('stage', 'peer_review');
            },
            'manuscripts as accepted_count' => function($q) use ($user) {
                $q->where('assigned_editor_id', $user->id)->where('stage', 'publication');
            }
        ]);

        if ($request->filled('journal_search')) {
            $search = $request->input('journal_search');
            $journalQuery->where('title', 'like', "%{$search}%");
        }

        $editorJournals = $journalQuery->get();

        return view('editor.dashboard', compact(
            'totalCount', 
            'underReviewCount', 
            'needsRecCount', 
            'acceptedCount',
            'editorJournals'
        ));
    }
    public function show(Manuscript $manuscript, $stage = null, $round = null)
    {
        /** @var User $user */
        $user = Auth::user();
        if ($manuscript->assigned_editor_id !== $user->id && !$user->hasRole('eic')) {
            abort(403, 'Unauthorized access to this manuscript workflow.');
        }

        $manuscript->load([
            'journal', 
            'files',
            'feedbacks', 
            'user', 
            'assignedEditor', 
            'reviewers',
            'keywords',
            'reviews.reviewer',
            'reviews.attachments',
            'mlPredictions', 'stageSchedules'
        ]);

        $currentRound = $manuscript->current_round ?? 1;
        $round = $round ? (int)$round : $currentRound;

        $stage = $stage ?? 'reviewer_assignment';

        $isPastRound = $round < $currentRound;
        $isAcceptedForProduction = in_array($manuscript->stage, ['twg_endorsement', 'production', 'publication']);
        
        if (!$isPastRound && !$isAcceptedForProduction) {
            $hasReviewers = $manuscript->reviewers()->wherePivot('round', $round)->exists();
            $hasSubmittedReviews = $manuscript->reviews()->where('round', $round)->where('is_submitted', true)->exists();
            
            $latestEicFeedback = $manuscript->feedbacks
                ->where('role_type', 'eic')
                ->where('round', $round)
                ->sortByDesc('created_at')
                ->first();
            $isEicRequestedRevision = $latestEicFeedback && in_array($latestEicFeedback->recommendation, ['minor_revision', 'major_revision']);

            if ($stage === 'editor_recommendation' && !$hasReviewers && !$hasSubmittedReviews) {
                return redirect()->route('editor.manuscripts.stage', [$manuscript, 'reviewer_assignment', $round])
                               ->with('error', 'This stage is locked until reviewers are assigned or reviews are submitted.');
            }

            if ($stage === 'revision' && !$isEicRequestedRevision && $manuscript->stage !== 'revision' && !$isAcceptedForProduction) {
                return redirect()->route('editor.manuscripts.stage', [$manuscript, 'reviewer_assignment', $round])
                               ->with('error', 'Revision stage is currently locked.');
            }
        } elseif ($isPastRound && !$isAcceptedForProduction) {
            $roundHasReviewers = $manuscript->reviewers()->wherePivot('round', $round)->exists();
            $roundHasReviews = $manuscript->reviews()->where('round', $round)->where('is_submitted', true)->exists();
            $roundHasFeedback = $manuscript->feedbacks->where('role_type', 'eic')->where('round', $round)->isNotEmpty();

            if ($stage === 'revision' && !$roundHasFeedback && !$roundHasReviews) {
                $fallback = $roundHasReviewers ? 'editor_recommendation' : 'reviewer_assignment';
                return redirect()->route('editor.manuscripts.stage', [$manuscript, $fallback, $round])
                               ->with('error', 'This stage was not reached in Round ' . $round);
            }
        }

        $assignedReviewerIdsForRound = $manuscript->reviewers()
            ->wherePivot('round', $round)
            ->pluck('users.id')
            ->toArray();

        $recommendedReviewers = $this->getReviewerRecommendations($manuscript)
            ->filter(function($reviewer) use ($assignedReviewerIdsForRound) {
                return !is_null($reviewer->password) && !in_array($reviewer->id, $assignedReviewerIdsForRound);
            });

        $assignedReviewerIds = $manuscript->reviewers->pluck('id')->toArray();

        if ($stage === 'editor_recommendation') {
            $viewName = "editor.workflow.evaluation";
        } elseif ($stage === 'revision') {
            $viewName = "editor.workflow.revision";
        } elseif ($stage === 'reviewer_assignment') {
            $viewName = "editor.workflow.reviewer-assignment";
        } else {
            $viewName = "editor.workflow.{$stage}";
        }

        if (!view()->exists($viewName)) {
            $viewName = "editor.workflow.reviewer-assignment";
        }

        return view($viewName, compact('manuscript', 'stage', 'round', 'currentRound', 'recommendedReviewers', 'assignedReviewerIds'));
    }

    public function journalManuscripts(Journal $journal)
    {
        /** @var User $user */
        $user = Auth::user();

        $query = Manuscript::where('journal_id', $journal->id)
            ->where('assigned_editor_id', $user->id);

        $manuscripts = (clone $query)->with(['user', 'feedbacks'])->latest()->get();

        $totalCount = (clone $query)->count();
        $underReviewCount = (clone $query)->where('stage', 'peer_review')->count();
        $needsRecCount = (clone $query)->where('stage', 'final_editorial_decision')->count();
        $acceptedCount = (clone $query)->where('stage', 'publication')->count();

        return view('editor.journals.manuscripts', [
            'journal' => $journal,
            'list' => $manuscripts,
            'totalCount' => $totalCount,
            'underReviewCount' => $underReviewCount,
            'needsRecCount' => $needsRecCount,
            'acceptedCount' => $acceptedCount,
        ]);
    }

    private function getReviewerRecommendations(Manuscript $manuscript)
    {
        // 1. Direktang kunin ang keywords ng manuscript mula sa database
        $manuscriptKeywords = DB::table('manuscript_keywords')
            ->where('manuscript_id', $manuscript->id)
            ->get()
            ->map(function ($row) {
                return strtolower(trim($row->keyword ?? $row->name ?? $row->expertise ?? ''));
            })
            ->filter()
            ->values()
            ->toArray();

        $manuscriptSubjectId = $manuscript->subject_area_id;

        $reviewers = User::role('reviewer')->with('reviewerProfile')->get();
        $allReviewersList = [];

        foreach ($reviewers as $reviewer) {
            $profile = $reviewer->reviewerProfile;

            // --- STEP 1: HARD FILTER 1 - Availability ---
            $isAvailable = $profile && strtolower(trim($profile->availability ?? '')) === 'available';

            // --- STEP 1: HARD FILTER 2 - Capacity ---
            $maxPapers = (int) ($profile->max_papers ?? 3);

            $currentWorkload = DB::table('manuscript_reviewer')
                ->where('reviewer_id', $reviewer->id)
                ->whereIn('status', ['invited', 'in_progress'])
                ->count();

            $isCapacityValid = ($maxPapers > 0 && $currentWorkload < $maxPapers);

            // --- STEP 1: HARD FILTER 3 - Subject Area Match ---
            if (!$manuscriptSubjectId) {
                continue;
            }

            $hasSubjectMatch = DB::table('reviewer_subject_area')
                ->where('user_id', $reviewer->id)
                ->where('subject_area_id', $manuscriptSubjectId)
                ->exists();

            // --- STEP 2: WEIGHTED SCORING (Keyword Match & Remaining Workload Capacity) ---
            
            // A. Keyword Match (Jaccard Similarity)
            $reviewerKeywords = DB::table('reviewer_expertises')
                ->where('user_id', $reviewer->id)
                ->get()
                ->map(function ($row) {
                    return strtolower(trim($row->keyword ?? $row->expertise ?? $row->name ?? ''));
                })
                ->filter()
                ->values()
                ->toArray();

            $jaccardScore = 0.0;
            if (!empty($manuscriptKeywords) && !empty($reviewerKeywords)) {
                $intersection = count(array_intersect($manuscriptKeywords, $reviewerKeywords));
                $union = count(array_unique(array_merge($manuscriptKeywords, $reviewerKeywords)));

                if ($union > 0) {
                    $jaccardScore = $intersection / $union;
                }
            }

            // B. Remaining Workload Capacity Ratio
            $workloadScore = 1 - ($currentWorkload / $maxPapers);

            // C. Final Weighted Score Formula (0.65 Keyword Match + 0.35 Remaining Workload Capacity)
            $finalScore = (0.65 * $jaccardScore) + (0.35 * $workloadScore);

            $isRecommended = $isAvailable && $isCapacityValid && $hasSubjectMatch;

            // --- 🟢 ADDITIONAL STATS & METRICS FOR UI ---
            $reviewer->completed_reviews_count = DB::table('manuscript_reviewer')
                ->where('reviewer_id', $reviewer->id)
                ->whereIn('status', ['completed', 'review_submitted'])
                ->count();

            $reviewer->declined_reviews_count = DB::table('manuscript_reviewer')
                ->where('reviewer_id', $reviewer->id)
                ->where('status', 'declined')
                ->count();

            $reviewer->cancelled_reviews_count = DB::table('manuscript_reviewer')
                ->where('reviewer_id', $reviewer->id)
                ->where('status', 'cancelled')
                ->count();

            $lastInvited = DB::table('manuscript_reviewer')
                ->where('reviewer_id', $reviewer->id)
                ->max('date_invited');

            $reviewer->days_since_last_review = $lastInvited 
                ? \Carbon\Carbon::parse($lastInvited)->diffInDays(now()) 
                : 'N/A';

            $reviewer->subject_areas_list = DB::table('reviewer_subject_area')
                ->where('reviewer_subject_area.user_id', $reviewer->id)
                ->join('subject_areas', 'reviewer_subject_area.subject_area_id', '=', 'subject_areas.id')
                ->select('subject_areas.name')
                ->get()
                ->map(fn($row) => $row->name ?? 'Subject Area')
                ->toArray();

            $reviewer->match_score = round($finalScore * 100, 1);
            $reviewer->jaccard_score = round($jaccardScore * 100, 1);
            $reviewer->subject_score = true;
            $reviewer->active_workload = $currentWorkload;
            $reviewer->max_capacity = $maxPapers;
            $reviewer->is_recommended = $isRecommended;
            $reviewer->is_available = $isAvailable;

            $allReviewersList[] = $reviewer;
        }

        usort($allReviewersList, function ($a, $b) {
            if ($a->is_recommended !== $b->is_recommended) {
                return $b->is_recommended <=> $a->is_recommended;
            }

            if ($a->is_available !== $b->is_available) {
                return $b->is_available <=> $a->is_available;
            }

            return $b->match_score <=> $a->match_score;
        });

        return collect($allReviewersList);
    }

    public function assignReviewers(Request $request, Manuscript $manuscript)
    {
        // Reject any reviewer_id that doesn't actually hold the reviewer
        // role app-wide — closes the hole where a tampered request could
        // assign a non-reviewer even though the UI only offers reviewers.
        // No longer scoped to this journal's roster: any reviewer in the
        // app is eligible for invitation on any journal.
        $reviewerIds = User::role('reviewer')->pluck('id')->toArray();

        $request->validate([
            // 'reviewers_limit' => 'required|integer|min:1',
            'reviewer_ids' => ['required', 'array', 'min:1'], /*'max:' . $request->reviewers_limit],*/
            'reviewer_ids.*' => ['exists:users,id', Rule::in($reviewerIds)],
            'review_type' => 'required|string|in:Single Blind Review,Double Blind Review,Open',
            'response_due_date' => 'required|date',
            'review_due_date' => 'required|date|after_or_equal:response_due_date',
            'message' => 'required|string',
        ], [
            'reviewer_ids.required' => 'Select at least one reviewer.',
            'reviewer_ids.max' => 'The number of selected reviewers cannot exceed the reviewers limit (:max).',
            'reviewer_ids.*.in' => 'One or more selected users are not reviewers.',
        ]);

        $targetRound = $request->input('round', $manuscript->current_round ?? 1); 

        // Close out "Time to Reviewer Assignment" — fires once, on the very
        // first reviewer invitation for this manuscript. Later invitations
        // (round 2, re-inviting after a decline, adding a second reviewer to
        // the same round) don't touch this; it specifically measures the gap
        // from Initial Assessment approval to the *first* reviewer being
        // assigned, matching the "Time to Reviewer Assignment" metric.
        //
        // RF-2 recalculation shares this exact guard: reviewer-specific
        // info first becomes available at this same event, so the
        // recalculation must fire once here too — not on every later
        // invitation — same reasoning as reviewer_assigned_at above.
        $isFirstReviewerAssignment = is_null($manuscript->reviewer_assigned_at) && $manuscript->initial_assessment_completed_at;

        if ($isFirstReviewerAssignment) {
            $manuscript->update(['reviewer_assigned_at' => now()]);
        }        

        // RF-2 recalculation feature snapshot — taken HERE, before the
        // insert loop below writes this manuscript's own manuscript_reviewer
        // rows. workload() and responseRate() are reviewer-global queries
        // (not scoped to this manuscript), so computing them after the
        // insert would count this very assignment as part of the reviewer's
        // "pre-existing" workload and as an unanswered entry in their
        // response-rate denominator — leaking the current assignment into
        // its own feature vector. Snapshotting first keeps every reviewer
        // feature a clean "state of the system before this assignment"
        // value, matching reviewer_assigned_at's own before/after timing.
        $reviewerFeatureSnapshot = null;

        if ($isFirstReviewerAssignment) {
            $reviewerFeatures = app(\App\Services\ReviewerFeatureService::class);

            $reviewerFeatureSnapshot = collect($request->reviewer_ids)->map(fn ($reviewerId) => [
                'workload' => $reviewerFeatures->workload($reviewerId),
                'avg_review_duration' => $reviewerFeatures->avgReviewDuration($reviewerId),
                'response_rate' => $reviewerFeatures->responseRate($reviewerId),
                'availability' => $reviewerFeatures->availability($reviewerId),
                'subject_match' => $manuscript->subject_area_id
                    ? $reviewerFeatures->hasSubjectMatch($reviewerId, $manuscript->subject_area_id)
                    : null,
            ]);
        }

        /* $enableLimit = $request->input('enable_limit') === 'yes';
        $reviewersLimit = $enableLimit ? (int) $request->reviewers_limit : 99;

        // 1. Bilangin kung ilan na ang kasalukuyang accepted o invited sa round na ito
        $currentAssignedCount = DB::table('manuscript_reviewer')
            ->where('manuscript_id', $manuscript->id)
            ->where('round', $targetRound)
            ->whereIn('status', ['invited', 'accepted', 'in_progress'])
            ->count();

        $incomingCount = count($request->reviewer_ids);

        // Siguraduhing hindi lalampas sa limit ang kabuuang bilang
        if (($currentAssignedCount + $incomingCount) > $reviewersLimit) {
            return back()->withErrors(['reviewer_ids' => 'The total number of assigned reviewers cannot exceed the limit of ' . $reviewersLimit]);
        }
        */

        foreach ($request->reviewer_ids as $reviewerId) {
            $existing = DB::table('manuscript_reviewer')
                ->where('manuscript_id', $manuscript->id)
                ->where('reviewer_id', $reviewerId)
                ->where('round', $targetRound)
                ->first();

            $payload = [
                'status'            => 'invited',
                'review_type'       => $request->review_type,
                'date_invited'      => now(),
                'response_due_date' => $request->response_due_date,
                'review_due_date'   => $request->review_due_date,
                'message'           => $request->message,
            ];

            if (!$existing) {
                DB::table('manuscript_reviewer')->insert(array_merge([
                    'manuscript_id' => $manuscript->id,
                    'reviewer_id'   => $reviewerId,
                    'round'         => $targetRound,
                ], $payload));
            } else {
                DB::table('manuscript_reviewer')
                    ->where('manuscript_id', $manuscript->id)
                    ->where('reviewer_id', $reviewerId)
                    ->where('round', $targetRound)
                    ->update($payload);
            }

            // Magpadala ng notification sa reviewer
            $reviewer = User::find($reviewerId);
            if ($reviewer) {
                $emailMessage = "You have been invited to review manuscript: {$manuscript->reference_no} ({$manuscript->title}) for Round {$targetRound}.\n\n" .
                                "Review Type: {$request->review_type}\n" .
                                "Response Due Date: {$request->response_due_date}\n" .
                                "Review Due Date: {$request->review_due_date}\n\n" .
                                "Editor's Message:\n\"{$request->message}\"";

                $reviewer->notify(new ManuscriptNotification(
                    $emailMessage,
                    route('reviewer.manuscripts.show', $manuscript->id)
                ));
            }
        }

        // RF-2 recalculation — fires once, right after this manuscript's
        // first-ever reviewer invitations are in the database, but uses the
        // $reviewerFeatureSnapshot captured BEFORE that insert (see above)
        // so the feature vector reflects each reviewer's standing
        // load/history excluding this new assignment. Uses
        // ReviewerFeatureService so RF-2's feature definitions stay in one
        // place rather than drifting from getReviewerRecommendations()'s
        // versions of the same numbers.
        if ($isFirstReviewerAssignment && $reviewerFeatureSnapshot) {
            $peerReviewPrediction = MlPrediction::where('manuscript_id', $manuscript->id)
                ->where('stage', 'peer_review')
                ->first();

            if ($peerReviewPrediction) {
                $perReviewer = $reviewerFeatureSnapshot;

                app(\App\Services\MlPredictionService::class)->predictPeerReviewRecalc($peerReviewPrediction, [
                    'subject_area' => $manuscript->subjectArea->name ?? $manuscript->subject_area,
                    'page_count' => $manuscript->page_count ?? 1,
                    'reviewer_count' => $perReviewer->count(),
                    'reviewer_workload' => round((float) ($perReviewer->avg('workload') ?? 0), 2),
                    // New reviewers have no history yet, so ->avg() on an empty set returns null and
                    // FastAPI rejects it with a 422. Fall back to the training-data means (15 days / 0.77).
                    'reviewer_avg_duration' => (float) ($perReviewer->pluck('avg_review_duration')->filter(fn ($v) => ! is_null($v))->avg() ?? 15.0),
                    'reviewer_response_rate' => (float) ($perReviewer->pluck('response_rate')->filter(fn ($v) => ! is_null($v))->avg() ?? 0.77),
                    'reviewer_subject_match_ratio' => round($perReviewer->pluck('subject_match')->filter()->count() / max($perReviewer->count(), 1), 2),
                ]);
            }
        }

        /* 🟢 AUTO-CANCEL LOGIC (Mag-i-trigger lang kung 'yes' ang pinili sa limit)
        if ($enableLimit) {
            $acceptedCount = DB::table('manuscript_reviewer')
                ->where('manuscript_id', $manuscript->id)
                ->where('round', $targetRound)
                ->where('status', 'accepted')
                ->count();

            if ($acceptedCount >= $reviewersLimit) {
                $pendingReviewers = DB::table('manuscript_reviewer')
                    ->where('manuscript_id', $manuscript->id)
                    ->where('round', $targetRound)
                    ->where('status', 'invited')
                    ->get();

                foreach ($pendingReviewers as $pending) {
                    DB::table('manuscript_reviewer')
                        ->where('manuscript_id', $manuscript->id)
                        ->where('reviewer_id', $pending->reviewer_id)
                        ->where('round', $targetRound)
                        ->update(['status' => 'cancelled']);

                    $revUser = User::find($pending->reviewer_id);
                    if ($revUser) {
                        $revUser->notify(new ManuscriptNotification(
                            "The review invitation for manuscript {$manuscript->reference_no} ({$manuscript->title}) has been cancelled because the required number of reviewers has already been reached.",
                            route('reviewer.dashboard')
                        ));
                    }
                }
            }
        }
            */

        return redirect()->route('editor.manuscripts.stage', [$manuscript, 'peer_review_progress', $targetRound])
                         ->with('success', 'Reviewers successfully invited and notified.');
    }

    public function cancelReviewer(Request $request, Manuscript $manuscript, User $reviewer)
    {
        $request->validate([
            'reason' => 'required|string',
            'round' => 'required|integer',
        ], [
            'reason.required' => 'Please provide a reason for cancelling the reviewer.',
        ]);

        $targetRound = $request->input('round');

        // Kunin ang kasalukuyang status ng reviewer sa pivot table bago i-cancel
        $pivotRecord = DB::table('manuscript_reviewer')
            ->where('manuscript_id', $manuscript->id)
            ->where('reviewer_id', $reviewer->id)
            ->where('round', $targetRound)
            ->first();

        $currentStatus = $pivotRecord->status ?? 'invited';

        // I-update ang status sa pivot table patungong 'cancelled'
        DB::table('manuscript_reviewer')
            ->where('manuscript_id', $manuscript->id)
            ->where('reviewer_id', $reviewer->id)
            ->where('round', $targetRound)
            ->update([
                'status' => 'cancelled',
                'message' => $request->reason,
            ]);

        // Notification message gamit ang iisang reason na nilagay mo
        if ($currentStatus === 'invited') {
            $notificationText = "Your review invitation for manuscript {$manuscript->reference_no} ({$manuscript->title}) (Round {$targetRound}) has been cancelled.\n\nReason: {$request->reason}";
        } else {
            $notificationText = "Your assigned review for manuscript {$manuscript->reference_no} ({$manuscript->title}) (Round {$targetRound}) has been unassigned/cancelled.\n\nReason: {$request->reason}";
        }

        // Magpadala ng email/notification sa reviewer
        $reviewer->notify(new ManuscriptNotification(
            $notificationText,
            route('reviewer.dashboard')
        ));

        return back()->with('success', "Reviewer {$reviewer->name} has been successfully cancelled and notified.");
    }

    public function showEvaluation(Manuscript $manuscript)
    {
        $manuscript->load([
            'reviews.reviewer',
            'reviews.attachments',
            'files'
        ]);

        return view('editor.workflow.evaluation', compact('manuscript'));
    }

    public function storeRecommendation(Request $request, Manuscript $manuscript)
    {
        $request->validate([
            'editor_recommendation' => 'required|in:accept,minor_revision,major_revision,decline',
            'editor_comments' => 'required|string',
        ], [
            'editor_recommendation.required' => 'Please select a recommendation.',
            'editor_comments.required' => 'Please provide a summary or notes for the EIC.',
        ]);

        $stageToSave = $request->input('feedback_stage');

        // I-save sa editorial_feedbacks table gamit ang tamang columns mula sa database mo
        DB::table('editorial_feedbacks')->insert([
            'manuscript_id' => $manuscript->id,
            'user_id' => Auth::id(),
            'role_type' => 'editor',
            'stage'          => $stageToSave, 
            'recommendation' => $request->editor_recommendation,
            'remarks' => $request->editor_comments,
            'round' => $manuscript->current_round,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $redirectRoute = $stageToSave === 'revision_recommendation' ? 'revision' : 'editor_recommendation';

        return redirect()->route('editor.manuscripts.stage', [$manuscript, $redirectRoute])
                         ->with('success', 'Recommendation successfully submitted to the Editor-in-Chief.');
    }

    /**
     * "Send Reminder" for an invited reviewer who has not answered. Rate-limited
     * per (manuscript, reviewer) by timeline.reminder_cooldown_hours.
     */
    public function remindReviewer(Request $request, Manuscript $manuscript, User $reviewer)
    {
        abort_unless(
            $manuscript->assigned_editor_id === Auth::id() || Auth::user()->hasRole('publication_director'),
            403,
            'Only the assigned editor can remind a reviewer.'
        );

        $round = (int) ($request->input('round') ?: ($manuscript->current_round ?? 1));

        $pivot = DB::table('manuscript_reviewer')
            ->where('manuscript_id', $manuscript->id)
            ->where('reviewer_id', $reviewer->id)
            ->where('round', $round)
            ->first();

        if (! $pivot || $pivot->status !== 'invited') {
            return back()->with('error', 'This reviewer has no pending invitation to remind.');
        }

        $hours = max(1, (int) config('timeline.reminder_cooldown_hours', 24));
        $key   = "reviewer-reminder:{$manuscript->id}:{$reviewer->id}:{$round}";

        if (! Cache::add($key, now()->toIso8601String(), now()->addHours($hours))) {
            return back()->with('error', "A reminder was already sent to {$reviewer->name} in the last {$hours} hours.");
        }

        $due = $pivot->response_due_date ? \Carbon\Carbon::parse($pivot->response_due_date)->format('F d, Y') : 'the response due date';

        $reviewer->notify(new ManuscriptNotification(
            "Reminder: please respond to the review invitation for manuscript {$manuscript->reference_no} ({$manuscript->title}). Response was due {$due}.",
            route('reviewer.manuscripts.show', $manuscript->id)
        ));

        return back()->with('success', "Reminder sent to {$reviewer->name}.");
    }

    public function updateReviewerDeadline(Request $request, Manuscript $manuscript, User $reviewer)
    {
        $request->validate([
            'response_due_date' => 'required|date',
            'review_due_date' => 'required|date|after_or_equal:response_due_date',
            'round' => 'required|integer',
        ]);

        $targetRound = $request->input('round');

        // I-update ang mga deadlines sa pivot table para sa partikular na round
        DB::table('manuscript_reviewer')
            ->where('manuscript_id', $manuscript->id)
            ->where('reviewer_id', $reviewer->id)
            ->where('round', $targetRound)
            ->update([
                'response_due_date' => $request->response_due_date,
                'review_due_date' => $request->review_due_date,
            ]);

        // Magpadala ng notification sa reviewer na binago/in-extend ang kanilang deadline
        $reviewer->notify(new ManuscriptNotification(
            "Your review deadlines for manuscript {$manuscript->reference_no} ({$manuscript->title}) (Round {$targetRound}) have been updated.\n\nResponse Due Date: {$request->response_due_date}\nReview Due Date: {$request->review_due_date}",
            route('reviewer.manuscripts.show', $manuscript->id)
        ));

        return back()->with('success', "Review deadlines for {$reviewer->name} have been successfully updated.");
    }

    public function storePostRevisionAction(Request $request, Manuscript $manuscript)
    {
        $request->validate([
            'action_type' => 'required|in:direct_recommendation,second_round_review',
            'editor_comments' => 'nullable|string',
        ]);

        if ($request->action_type === 'second_round_review') {
            
            $request->validate([
                'selected_files' => 'required|array|min:1',
                'selected_files.*' => 'exists:manuscript_files,id'
            ], [
                'selected_files.required' => 'Please select at least one file to proceed with the next review round.',
                'selected_files.min' => 'Please select at least one file to proceed with the next review round.',
            ]);

            // 1. Kunin ang kasalukuyang round at dagdagan ng 1
            $currentRound = $manuscript->current_round ?? 1;
            $nextRound = $currentRound + 1;

            // 2. I-update ang manuscript papunta sa bagong round at ibalik sa reviewer assignment
            $manuscript->update([
                'stage' => 'peer_review',
                'current_round' => $nextRound
            ]);

            // 3. I-unselect muna ang lahat ng lumang selected files para sa bagong round
            // $manuscript->files()->update(['is_selected' => false]);

            // 4. Kopyahin ang row sa database gamit ang replicate() para sa bagong round
            // Ang orihinal na row ay mananatili sa lumang round (kita pa rin sa revision files ng nakaraan),
            // at ang bagong row naman ay magsisilbing "Files for Review" para sa bagong round.
            foreach ($request->selected_files as $fileId) {
                $originalFile = \App\Models\ManuscriptFile::find($fileId);
                if ($originalFile) {
                    $newFileEntry = $originalFile->replicate(); 
                    $newFileEntry->round_assigned = $nextRound; 
                    $newFileEntry->is_selected = true;          
                    
                    if (!empty($originalFile->pdf_preview_path)) {
                        $newFileEntry->pdf_preview_path = $originalFile->pdf_preview_path;
                    } else {
                        $extension = strtolower(pathinfo($originalFile->file_path, PATHINFO_EXTENSION));
                        if ($extension === 'pdf') {
                            $newFileEntry->pdf_preview_path = $originalFile->file_path;
                        } elseif (in_array($extension, ['docx', 'doc'])) {
                            // I-convert sa PDF para sa preview ng reviewers
                            $newFileEntry->pdf_preview_path = $this->convertToPdf($originalFile->file_path, 'manuscripts/previews');
                        }
                    }

                    $newFileEntry->save();
                }
            }

            // 4. I-save ang feedback record para sa bagong round
            DB::table('editorial_feedbacks')->insert([
                'manuscript_id' => $manuscript->id,
                'user_id' => Auth::id(),
                'role_type' => 'editor',
                'stage' => 'reviewer_assignment',
                'recommendation' => 'new_round_started',
                'round' => $nextRound,
                'remarks' => $request->editor_comments ?? 'Editor initiated Review Round ' . $nextRound,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return redirect()->route('editor.manuscripts.stage', [$manuscript, 'reviewer_assignment', $nextRound])
                           ->with('success', "Successfully initiated Round {$nextRound}. Selected files are queued. You may now assign reviewers for this round.");
        }
    }

    public function startNextReviewRound(Request $request, Manuscript $manuscript)
    {
        // 1. Dagdagan ang current round ng manuscript ng 1
        $manuscript->increment('current_round');

        // 2. I-update ang stage ng manuscript pabalik sa Reviewer Assignment para sa bagong round
        $manuscript->update([
            'stage' => 'peer_review'
        ]);

        // 3. Mag-save ng feedback para i-record ang pagsisimula ng bagong round gamit ang bagong round column
        EditorialFeedback::create([
            'manuscript_id' => $manuscript->id,
            'user_id' => Auth::id(),
            'role_type' => 'editor',
            'stage' => 'reviewer_assignment',
            'round' => $manuscript->current_round,
            'recommendation' => 'new_round_started',
            'remarks' => 'Initiated Review Round ' . $manuscript->current_round,
        ]);

        return redirect()->route('editor.manuscripts.stage', [$manuscript, 'reviewer_assignment', $manuscript->current_round])
            ->with('success', 'Successfully initiated Round ' . $manuscript->current_round . '. You can now assign reviewers for this round.');
    }

    /**
     * Compare revised manuscript text against the previous version using sebastian/diff.
     */
    public function compareRevision(Manuscript $manuscript, ManuscriptDiffService $diffService)
    {
        /** @var User $user */
        $user = Auth::user();
        if ($manuscript->assigned_editor_id !== $user->id && !$user->hasRole('eic')) {
            abort(403, 'Unauthorized access to this manuscript workflow.');
        }

        $originalText = $manuscript->original_text ?? '';
        $revisedText  = $manuscript->revised_text ?? '';

        $originalFile = $manuscript->files->where('version', 1)->first();
        $latestRevision = $manuscript->files->where('version', '>', 1)->sortByDesc('version')->first();

        // Helper function para basahin ang plain text mula sa .docx file
        $readDocxText = function($filePath) {
            $fullPath = Storage::disk('public')->path($filePath);
            if (!file_exists($fullPath)) return '';
            
            $zip = new \ZipArchive();
            if ($zip->open($fullPath) === TRUE) {
                $xmlContent = $zip->getFromName('word/document.xml');
                $zip->close();
                if ($xmlContent) {
                    // Alisin ang XML tags at kunin ang plain text
                    return strip_tags(str_replace('</w:p>', "\n", $xmlContent));
                }
            }
            return '';
        };

        if (empty($originalText) && $originalFile && Storage::disk('public')->exists($originalFile->file_path)) {
            $ext = strtolower(pathinfo($originalFile->file_path, PATHINFO_EXTENSION));
            if ($ext === 'docx') {
                $originalText = $readDocxText($originalFile->file_path);
            } else {
                $originalText = Storage::disk('public')->get($originalFile->file_path);
            }
        }

        if (empty($revisedText) && $latestRevision && Storage::disk('public')->exists($latestRevision->file_path)) {
            $ext = strtolower(pathinfo($latestRevision->file_path, PATHINFO_EXTENSION));
            if ($ext === 'docx') {
                $revisedText = $readDocxText($latestRevision->file_path);
            } else {
                $revisedText = Storage::disk('public')->get($latestRevision->file_path);
            }
        }

        $diffHtml = $diffService->compareTexts($originalText, $revisedText);

        return view('editor.workflow.comparison', compact('manuscript', 'diffHtml'));
    }
}