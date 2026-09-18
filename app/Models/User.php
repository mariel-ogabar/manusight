<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\HasDatabaseNotifications;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes; 
use Spatie\Permission\Traits\HasRoles;


/**
 * @property \Illuminate\Notifications\DatabaseNotificationCollection|array<\Illuminate\Notifications\DatabaseNotification> $notifications
 * @property \Illuminate\Notifications\DatabaseNotificationCollection|array<\Illuminate\Notifications\DatabaseNotification> $unreadNotifications
 * @method \Illuminate\Notifications\DatabaseNotificationCollection notifications()
 */
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasDatabaseNotifications, HasRoles, SoftDeletes; 
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'middle_initial',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function getDashboardRoute(): string
    {
         return match ($this->getRoleNames()->first()) {
             'publication_director' => 'publication-director.dashboard',
             'eic'                  => 'eic.dashboard',
             'editor'               => 'editor.dashboard',
             'reviewer'             => 'reviewer.dashboard',
             'twg_coordinator',
             'twg_member'           => 'twg.dashboard',
             default                => 'author.dashboard',
         };
    }
    
    public function authorProfile(): HasOne
    {
        return $this->hasOne(AuthorProfile::class);
    }

    public function manuscripts(): HasMany
    {
        return $this->hasMany(Manuscript::class);
    }

    public function subjectAreas()
    {
        return $this->belongsToMany(SubjectArea::class, 'reviewer_subject_area', 'user_id', 'subject_area_id');
    }

    public function reviewerProfile(): HasOne
    {
        return $this->hasOne(ReviewerProfile::class);
    }

    public function reviewerExpertises(): HasMany
    {
        return $this->hasMany(ReviewerExpertise::class);
    }

    public function editorAssignedManuscripts()
    {
        return $this->hasMany(Manuscript::class, 'assigned_editor_id');
    }

    public function reviewedManuscripts(): BelongsToMany
    {
        return $this->belongsToMany(Manuscript::class, 'manuscript_reviewer', 'reviewer_id', 'manuscript_id')
                    ->withPivot('status', 'response_date', 'response_due_date', 'review_due_date', 'completed_at');
    }

    public function twgAssignedManuscripts()
    {
        return $this->hasMany(Manuscript::class, 'assigned_twg_id');
    }

    /**
     * Manuscripts where this user is the assigned Typesetter (per-manuscript
     * typesetting_layout_review stage).
     */
    public function typesetterAssignedManuscripts(): HasMany
    {
        return $this->hasMany(Manuscript::class, 'assigned_typesetter_id');
    }

    /**
     * Manuscripts where this user is the assigned Copyeditor.
     */
    public function copyeditorAssignedManuscripts(): HasMany
    {
        return $this->hasMany(Manuscript::class, 'assigned_copyeditor_id');
    }

    /**
     * Publication issues where this user is the assigned issue-level
     * Typesetter (the combined-file layout stage).
     */
    public function typesetterAssignedIssues(): HasMany
    {
        return $this->hasMany(PublicationIssue::class, 'assigned_issue_typesetter_id');
    }

    /**
     * There's no standalone "Typesetter" role/specialty column — a twg_member
     * qualifies as a Typesetter by having ever been assigned as one, either
     * on a manuscript (assigned_typesetter_id) or on a publication issue
     * (assigned_issue_typesetter_id). A member who has only ever been
     * assigned as Copyeditor does NOT qualify on that basis alone; if they
     * hold both assignments, they qualify via the typesetter side.
     */
    public function isTypesetter(): bool
    {
        return $this->typesetterAssignedManuscripts()->exists()
            || $this->typesetterAssignedIssues()->exists();
    }

    //Assignment of EIC and TWG Coordinator to Journals
    public function journalsAsEic()
    {
        return $this->hasMany(Journal::class, 'eic_id');
    }
    
    public function journalsAsTwgCoordinator()
    {
        return $this->hasMany(Journal::class, 'twg_coordinator_id');
    }
    //

}