<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Journal extends Model
{
    protected $fillable = [
        'title',
        'abbreviation',
        'acronym',
        'online_issn',
        'print_issn',
        'cover_image_path',
        'description',
        'ref_prefix',
        'ref_year',
        'ref_start_number',
        'ref_digits',
        'is_active',
        'eic_id',
        'twg_coordinator_id',
        'terms_and_publication_agreement',
        'reviewer_guidelines'
    ];

    public function manuscripts()
    {
        return $this->hasMany(\App\Models\Manuscript::class);
    }
    public function eic()
    {
        return $this->belongsTo(User::class, 'eic_id');
    }
 
    public function twgCoordinator()
    {
        return $this->belongsTo(User::class, 'twg_coordinator_id');
    }

    /**
     * Staff-derivation methods.
     *
     * "Staff" for a journal isn't a direct relationship — editors,
     * copyeditors, typesetters, and reviewers are assigned per-manuscript
     * (see Manuscript::assignedEditor(), etc.), not per-journal. These
     * methods derive "who has worked on this journal's manuscripts" by
     * looking across all of the journal's manuscripts and collecting the
     * distinct users assigned to each role.
     *
     * Moved here from Eic\JournalController::staff() so the query logic
     * lives with the data it describes, and so it's reusable anywhere
     * else a journal's staff list is needed.
     */
    public function activeEditors()
    {
        $manuscriptIds = $this->manuscripts()->pluck('id');

        return User::whereIn(
            'id',
            Manuscript::whereIn('id', $manuscriptIds)
                ->pluck('assigned_editor_id')
                ->filter()
                ->unique()
        )->get();
    }

    public function activeCopyeditors()
    {
        $manuscriptIds = $this->manuscripts()->pluck('id');

        return User::whereIn(
            'id',
            Manuscript::whereIn('id', $manuscriptIds)
                ->pluck('assigned_copyeditor_id')
                ->filter()
                ->unique()
        )->get();
    }

    public function activeTypesetters()
    {
        $manuscriptIds = $this->manuscripts()->pluck('id');

        return User::whereIn(
            'id',
            Manuscript::whereIn('id', $manuscriptIds)
                ->pluck('assigned_typesetter_id')
                ->filter()
                ->unique()
        )->get();
    }

    public function activeReviewers()
    {
        $manuscriptIds = $this->manuscripts()->pluck('id');

        $reviewerIds = \Illuminate\Support\Facades\DB::table('manuscript_reviewer')
            ->whereIn('manuscript_id', $manuscriptIds)
            ->pluck('reviewer_id')
            ->unique();

        return User::whereIn('id', $reviewerIds)->get();
    }
}
