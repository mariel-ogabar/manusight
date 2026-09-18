<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * RF-2 Section 7 groundwork: read-only derivations of reviewer-side
 * features from EXISTING tables. No new columns. Nothing here calls any
 * ML endpoint — these are just the feature computations RF-2's
 * recalculation point (and, later, its model) will consume.
 *
 * Every method takes a bare reviewer user id rather than a User model,
 * matching how manuscript_reviewer/reviewer_profiles/reviewer_expertises
 * are already queried elsewhere in the codebase (see
 * EditorController::getReviewerRecommendations()).
 */
class ReviewerFeatureService
{
    /**
     * How many manuscripts this reviewer currently has open, across every
     * journal — invited or actively reviewing. Same query
     * EditorController::getReviewerRecommendations() already uses for its
     * capacity check; extracted here so RF-2 and the reviewer-recommendation
     * feature don't drift into two different definitions of "workload"
     * over time.
     */
    public function workload(int $reviewerId): int
    {
        return DB::table('manuscript_reviewer')
            ->where('reviewer_id', $reviewerId)
            ->whereIn('status', ['invited', 'in_progress'])
            ->count();
    }

    /**
     * Average turnaround, in days, from invitation to submitted review,
     * across this reviewer's history. Uses date_invited -> completed_at
     * on manuscript_reviewer (both already populated: date_invited at
     * EditorController::assignReviewers(), completed_at at
     * ReviewerController::storeReview()'s submit action).
     *
     * Null when the reviewer has no completed reviews yet — callers must
     * handle that (e.g. fall back to a cohort-wide average), same as
     * avg_eic_duration already does for RF-1 in ManuscriptController::store().
     */
    public function avgReviewDuration(int $reviewerId): ?float
    {
        $rows = DB::table('manuscript_reviewer')
            ->where('reviewer_id', $reviewerId)
            ->whereIn('status', ['completed', 'review_submitted'])
            ->whereNotNull('date_invited')
            ->whereNotNull('completed_at')
            ->select('date_invited', 'completed_at')
            ->get();

        if ($rows->isEmpty()) {
            return null;
        }

        $totalDays = $rows->sum(fn ($row) => \Carbon\Carbon::parse($row->date_invited)
            ->diffInDays(\Carbon\Carbon::parse($row->completed_at), true));

        return round($totalDays / $rows->count(), 2);
    }

    /**
     * Share of invitations this reviewer actually responded to (accepted
     * or declined) rather than left hanging. Cancelled invitations
     * (editor-cancelled, not a reviewer action — see
     * EditorController::cancelReviewer()) are excluded from the
     * denominator since the reviewer never had a chance to respond.
     *
     * Null when the reviewer has no non-cancelled invitations yet.
     */
    public function responseRate(int $reviewerId): ?float
    {
        $nonCancelled = DB::table('manuscript_reviewer')
            ->where('reviewer_id', $reviewerId)
            ->where('status', '!=', 'cancelled')
            ->count();

        if ($nonCancelled === 0) {
            return null;
        }

        $responded = DB::table('manuscript_reviewer')
            ->where('reviewer_id', $reviewerId)
            ->whereIn('status', ['in_progress', 'declined', 'review_submitted', 'completed'])
            ->count();

        return round($responded / $nonCancelled, 2);
    }

    /**
     * Raw availability string from reviewer_profiles (e.g. "Available" /
     * "Not Available"), null if the reviewer has no profile row yet.
     * Same column EditorController::getReviewerRecommendations() already
     * gates on.
     */
    public function availability(int $reviewerId): ?string
    {
        return DB::table('reviewer_profiles')
            ->where('user_id', $reviewerId)
            ->value('availability');
    }

    /**
     * Whether this reviewer is registered against the manuscript's subject
     * area, via reviewer_subject_area. Same exists() check
     * getReviewerRecommendations() already runs as a hard filter.
     */
    public function hasSubjectMatch(int $reviewerId, int $subjectAreaId): bool
    {
        return DB::table('reviewer_subject_area')
            ->where('user_id', $reviewerId)
            ->where('subject_area_id', $subjectAreaId)
            ->exists();
    }

    /**
     * This reviewer's declared expertise keywords, lowercased/trimmed —
     * same normalization getReviewerRecommendations() applies before its
     * Jaccard comparison against manuscript_keywords.
     *
     * @return array<string>
     */
    public function expertiseKeywords(int $reviewerId): array
    {
        return DB::table('reviewer_expertises')
            ->where('user_id', $reviewerId)
            ->pluck('keyword')
            ->map(fn ($keyword) => strtolower(trim($keyword ?? '')))
            ->filter()
            ->values()
            ->toArray();
    }
}