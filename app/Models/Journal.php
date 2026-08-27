<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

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

    public function issues()
    {
        return $this->hasMany(PublicationIssue::class);
    }

    /**
     * Manuscripts ready to be curated into a Publication Issue: past
     * production and not already attached to another issue. A manuscript
     * attached to one issue is not eligible for a second.
     */
    public function eligibleManuscriptsForIssue()
    {
        return $this->manuscripts()
            ->where('production_stage', 'ready_for_publication')
            ->whereDoesntHave('publicationIssues');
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
     * All roster entries (editors + reviewers) the EIC (or Publication
     * Director, overriding) has made eligible for assignment on this
     * journal's manuscripts. This is the authoritative pool — distinct
     * from activeEditors()/activeReviewers() below, which report who is
     * *currently assigned* to a manuscript right now.
     */
    public function staff()
    {
        return $this->hasMany(JournalStaff::class);
    }

    /**
     * Users on this journal's roster with the given role.
     */
    protected function rosterUsers(string $role)
    {
        return User::whereIn(
            'id',
            $this->staff()->where('role', $role)->pluck('user_id')
        )->get();
    }

    public function editorRoster()
    {
        return $this->rosterUsers('editor');
    }

    public function reviewerRoster()
    {
        return $this->rosterUsers('reviewer');
    }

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

    public function replaceCoverImage(UploadedFile $file): string
    {
        if ($this->cover_image_path) {
            Storage::disk('public')->delete($this->cover_image_path);
        }

        return $file->store('journal_covers', 'public');
    }
}