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
        'doi_prefix',
        'doi_year',
        'doi_start_number',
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

    public function publicationIssues()
    {
        return $this->hasMany(\App\Models\PublicationIssue::class);
    }
    
    public function subjectAreas()
    {
        return $this->belongsToMany(SubjectArea::class, 'journal_subject_area');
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

    /**
     * The roster manages editors and TWG members. Reviewers are not
     * scoped per journal — any user holding the reviewer role app-wide is
     * eligible for the Reviewer Recommendation module on every journal;
     * see EditorController::getReviewerRecommendations().
     */
    public function editorRoster()
    {
        return $this->rosterUsers('editor');
    }

    /**
     * TWG members (Copyeditor/Typesetter pool) on this journal's roster.
     * Scopes the candidate list in Twg\TwgController::assignRoles() so
     * only members the Coordinator (or PD) has explicitly added here are
     * offered — not every twg_member in the app. The journal's own TWG
     * Coordinator (twg_coordinator_id) isn't roster-managed and is added
     * to the eligible pool separately, since that's already a 1:1 field
     * on this model.
     */
    public function twgMemberRoster()
    {
        return $this->rosterUsers('twg_member');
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