<?php

// @formatter:off
// phpcs:ignoreFile
/**
 * A helper file for your Eloquent Models
 * Copy the phpDocs from this file to the correct Model,
 * And remove them from this file, to prevent double declarations.
 *
 * @author Barry vd. Heuvel <barryvdh@gmail.com>
 */


namespace App\Models{
/**
 * @property int $id
 * @property int $user_id
 * @property string|null $contact_no
 * @property string|null $affiliation
 * @property string|null $orcid_id
 * @property string|null $biography
 * @property string|null $address
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuthorProfile newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuthorProfile newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuthorProfile query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuthorProfile whereAddress($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuthorProfile whereAffiliation($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuthorProfile whereBiography($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuthorProfile whereContactNo($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuthorProfile whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuthorProfile whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuthorProfile whereOrcidId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuthorProfile whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuthorProfile whereUserId($value)
 */
	class AuthorProfile extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $manuscript_id
 * @property string $name
 * @property string $email
 * @property string $affiliation
 * @property string|null $role
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CoAuthor newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CoAuthor newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CoAuthor query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CoAuthor whereAffiliation($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CoAuthor whereEmail($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CoAuthor whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CoAuthor whereManuscriptId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CoAuthor whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CoAuthor whereRole($value)
 */
	class CoAuthor extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $manuscript_id
 * @property string|null $stage
 * @property int $round
 * @property int $user_id
 * @property string $role_type
 * @property string|null $remarks
 * @property string|null $file_path
 * @property string|null $recommendation
 * @property string|null $deadline
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Manuscript $manuscript
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EditorialFeedback newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EditorialFeedback newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EditorialFeedback query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EditorialFeedback whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EditorialFeedback whereDeadline($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EditorialFeedback whereFilePath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EditorialFeedback whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EditorialFeedback whereManuscriptId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EditorialFeedback whereRecommendation($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EditorialFeedback whereRemarks($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EditorialFeedback whereRoleType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EditorialFeedback whereRound($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EditorialFeedback whereStage($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EditorialFeedback whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EditorialFeedback whereUserId($value)
 */
	class EditorialFeedback extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $title
 * @property string $abbreviation
 * @property string $acronym
 * @property string|null $online_issn
 * @property string|null $print_issn
 * @property string|null $cover_image_path
 * @property string $description
 * @property int|null $eic_id
 * @property int|null $twg_coordinator_id
 * @property string $ref_prefix
 * @property string $ref_year
 * @property int $ref_digits
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property int $is_active
 * @property-read \App\Models\User|null $eic
 * @property-read \App\Models\User|null $twgCoordinator
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Journal newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Journal newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Journal query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Journal whereAbbreviation($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Journal whereAcronym($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Journal whereCoverImagePath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Journal whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Journal whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Journal whereEicId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Journal whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Journal whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Journal whereOnlineIssn($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Journal wherePrintIssn($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Journal whereRefDigits($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Journal whereRefPrefix($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Journal whereRefYear($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Journal whereTitle($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Journal whereTwgCoordinatorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Journal whereUpdatedAt($value)
 */
	class Journal extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $assigned_editor_id
 * @property int $user_id
 * @property int $journal_id
 * @property string $reference_no
 * @property string $title
 * @property string|null $subtitle
 * @property string $abstract
 * @property int $page_count
 * @property string $stage
 * @property int $current_round
 * @property string|null $production_stage
 * @property int|null $assigned_copyeditor_id
 * @property int|null $assigned_typesetter_id
 * @property int|null $assigned_proofreader_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ManuscriptAnnotation> $annotations
 * @property-read int|null $annotations_count
 * @property-read \App\Models\User|null $assignedCopyeditor
 * @property-read \App\Models\User|null $assignedEditor
 * @property-read \App\Models\User|null $assignedTypesetter
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\CoAuthor> $coAuthors
 * @property-read int|null $co_authors_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\EditorialFeedback> $feedbacks
 * @property-read int|null $feedbacks_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ManuscriptFile> $files
 * @property-read int|null $files_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ManuscriptIssue> $issues
 * @property-read int|null $issues_count
 * @property-read \App\Models\Journal $journal
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ManuscriptKeyword> $keywords
 * @property-read int|null $keywords_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\User> $reviewers
 * @property-read int|null $reviewers_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Review> $reviews
 * @property-read int|null $reviews_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ManuscriptFile> $selectedFiles
 * @property-read int|null $selected_files_count
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Manuscript newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Manuscript newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Manuscript query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Manuscript whereAbstract($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Manuscript whereAssignedCopyeditorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Manuscript whereAssignedEditorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Manuscript whereAssignedProofreaderId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Manuscript whereAssignedTypesetterId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Manuscript whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Manuscript whereCurrentRound($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Manuscript whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Manuscript whereJournalId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Manuscript wherePageCount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Manuscript whereProductionStage($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Manuscript whereReferenceNo($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Manuscript whereStage($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Manuscript whereSubtitle($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Manuscript whereTitle($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Manuscript whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Manuscript whereUserId($value)
 */
	class Manuscript extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $manuscript_id
 * @property int|null $manuscript_file_id
 * @property int $user_id
 * @property string $selected_text
 * @property string $comment
 * @property int $page_number
 * @property array<array-key, mixed>|null $rects
 * @property float $x
 * @property float $y
 * @property float $width
 * @property float $height
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Manuscript $manuscript
 * @property-read \App\Models\ManuscriptFile|null $manuscriptFile
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptAnnotation newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptAnnotation newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptAnnotation query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptAnnotation whereComment($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptAnnotation whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptAnnotation whereHeight($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptAnnotation whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptAnnotation whereManuscriptFileId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptAnnotation whereManuscriptId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptAnnotation wherePageNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptAnnotation whereRects($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptAnnotation whereSelectedText($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptAnnotation whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptAnnotation whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptAnnotation whereWidth($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptAnnotation whereX($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptAnnotation whereY($value)
 */
	class ManuscriptAnnotation extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $manuscript_id
 * @property string $file_path
 * @property string|null $original_name
 * @property string|null $pdf_preview_path
 * @property string $file_type
 * @property int $version
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property int $is_selected
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ManuscriptAnnotation> $annotations
 * @property-read int|null $annotations_count
 * @property-read \App\Models\Manuscript $manuscript
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptFile newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptFile newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptFile query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptFile whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptFile whereFilePath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptFile whereFileType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptFile whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptFile whereIsSelected($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptFile whereManuscriptId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptFile whereOriginalName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptFile wherePdfPreviewPath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptFile whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptFile whereVersion($value)
 */
	class ManuscriptFile extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $manuscript_id
 * @property int $raised_by
 * @property string $stage
 * @property string $title
 * @property string|null $description
 * @property string $priority
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $resolved_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Manuscript $manuscript
 * @property-read \App\Models\User $raisedBy
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptIssue newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptIssue newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptIssue query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptIssue whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptIssue whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptIssue whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptIssue whereManuscriptId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptIssue wherePriority($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptIssue whereRaisedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptIssue whereResolvedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptIssue whereStage($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptIssue whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptIssue whereTitle($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptIssue whereUpdatedAt($value)
 */
	class ManuscriptIssue extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $manuscript_id
 * @property string $keyword
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptKeyword newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptKeyword newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptKeyword query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptKeyword whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptKeyword whereKeyword($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManuscriptKeyword whereManuscriptId($value)
 */
	class ManuscriptKeyword extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $manuscript_id
 * @property int $round
 * @property int $reviewer_id
 * @property string|null $comments_to_editor
 * @property string|null $comments_to_author_and_editor
 * @property string|null $recommendation
 * @property int $is_submitted
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ReviewAttachment> $attachments
 * @property-read int|null $attachments_count
 * @property-read \App\Models\Manuscript $manuscript
 * @property-read \App\Models\User $reviewer
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Review newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Review newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Review query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Review whereCommentsToAuthorAndEditor($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Review whereCommentsToEditor($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Review whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Review whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Review whereIsSubmitted($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Review whereManuscriptId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Review whereRecommendation($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Review whereReviewerId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Review whereRound($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Review whereUpdatedAt($value)
 */
	class Review extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $review_id
 * @property string $file_path
 * @property string|null $pdf_preview_path
 * @property string $original_name
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Review $review
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewAttachment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewAttachment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewAttachment query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewAttachment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewAttachment whereFilePath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewAttachment whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewAttachment whereOriginalName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewAttachment wherePdfPreviewPath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewAttachment whereReviewId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewAttachment whereUpdatedAt($value)
 */
	class ReviewAttachment extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $user_id
 * @property string $keyword
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewerExpertise newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewerExpertise newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewerExpertise query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewerExpertise whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewerExpertise whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewerExpertise whereKeyword($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewerExpertise whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewerExpertise whereUserId($value)
 */
	class ReviewerExpertise extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $user_id
 * @property string|null $contact_number
 * @property string|null $orcid
 * @property string|null $address
 * @property string|null $subject
 * @property int $max_papers
 * @property string $availability
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewerProfile newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewerProfile newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewerProfile query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewerProfile whereAddress($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewerProfile whereAvailability($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewerProfile whereContactNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewerProfile whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewerProfile whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewerProfile whereMaxPapers($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewerProfile whereOrcid($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewerProfile whereSubject($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewerProfile whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReviewerProfile whereUserId($value)
 */
	class ReviewerProfile extends \Eloquent {}
}

namespace App\Models{
/**
 * @property \Illuminate\Notifications\DatabaseNotificationCollection|array<\Illuminate\Notifications\DatabaseNotification> $notifications
 * @property \Illuminate\Notifications\DatabaseNotificationCollection|array<\Illuminate\Notifications\DatabaseNotification> $unreadNotifications
 * @method \Illuminate\Notifications\DatabaseNotificationCollection notifications()
 * @property int $id
 * @property string $first_name
 * @property string $last_name
 * @property string $email
 * @property \Illuminate\Support\Carbon|null $email_verified_at
 * @property string|null $password
 * @property string|null $remember_token
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property string|null $middle_initial
 * @property-read \App\Models\AuthorProfile|null $authorProfile
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Manuscript> $editorAssignedManuscripts
 * @property-read int|null $editor_assigned_manuscripts_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Journal> $journalsAsEic
 * @property-read int|null $journals_as_eic_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Journal> $journalsAsTwgCoordinator
 * @property-read int|null $journals_as_twg_coordinator_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Manuscript> $manuscripts
 * @property-read int|null $manuscripts_count
 * @property-read int|null $notifications_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Spatie\Permission\Models\Permission> $permissions
 * @property-read int|null $permissions_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Manuscript> $reviewedManuscripts
 * @property-read int|null $reviewed_manuscripts_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ReviewerExpertise> $reviewerExpertises
 * @property-read int|null $reviewer_expertises_count
 * @property-read \App\Models\ReviewerProfile|null $reviewerProfile
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Spatie\Permission\Models\Role> $roles
 * @property-read int|null $roles_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Manuscript> $twgAssignedManuscripts
 * @property-read int|null $twg_assigned_manuscripts_count
 * @method static \Database\Factories\UserFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User permission($permissions, $without = false)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User role($roles, $guard = null, $without = false)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereEmail($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereEmailVerifiedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereFirstName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereLastName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereMiddleInitial($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User wherePassword($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereRememberToken($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User withoutPermission($permissions)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User withoutRole($roles, $guard = null)
 */
	class User extends \Eloquent {}
}

