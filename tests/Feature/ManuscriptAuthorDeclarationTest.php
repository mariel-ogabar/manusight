<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\JournalStaff;
use App\Models\Manuscript;
use App\Models\PublicationIssue;
use App\Models\SubjectArea;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Covers the Part 4 wrap-up checks called out in the AI Declaration /
 * corresponding-author implementation plan:
 *
 *   1. A manuscript can be submitted with an AI declaration and a
 *      corresponding-author flag (via the real store() endpoint, not a
 *      direct model write, so form wiring is exercised too).
 *   2. Both display correctly on the public manuscript page once
 *      published.
 *   3. An existing manuscript created before these fields existed
 *      (nullable, no co-authors, no declaration) still renders on the
 *      public page without error.
 */
class ManuscriptAuthorDeclarationTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;
    private User $pd;
    private User $author;
    private User $twgCoordinator;
    private User $twgTypesetter;
    private SubjectArea $subjectArea;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->pd = $this->makeUser('Patricia', 'Santos', 'pd@test.local', 'publication_director');
        $this->author = $this->makeUser('Andres', 'Cruz', 'author@test.local', 'author');
        $this->twgCoordinator = $this->makeUser('Trisha', 'Manalo', 'twgcoordinator@test.local', 'twg_coordinator');
        $this->twgTypesetter = $this->makeUser('Tina', 'Bautista', 'twgtypesetter@test.local', 'twg_member');

        $this->journal = Journal::create([
            'title' => 'Journal of Applied Computing (Test)',
            'abbreviation' => 'JAC-TEST',
            'acronym' => 'JAC',
            'description' => 'Test journal.',
            'ref_prefix' => 'JAC',
            'ref_year' => (string) now()->year,
            'ref_digits' => 4,
            'eic_id' => $this->pd->id,
            'twg_coordinator_id' => $this->twgCoordinator->id,
            'is_active' => true,
        ]);

        JournalStaff::create([
            'journal_id' => $this->journal->id,
            'user_id' => $this->twgTypesetter->id,
            'role' => 'twg_member',
        ]);

        $this->subjectArea = SubjectArea::create(['name' => 'Software Engineering']);
    }

    private function makeUser(string $first, string $last, string $email, string $role): User
    {
        $user = User::create([
            'first_name' => $first,
            'last_name' => $last,
            'email' => $email,
            'password' => Hash::make('Demo1234!'),
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function draftIssue(): PublicationIssue
    {
        return PublicationIssue::create([
            'journal_id' => $this->journal->id,
            'volume' => '1',
            'issue_number' => (string) random_int(1000, 9999),
            'status' => 'draft',
            'created_by' => $this->pd->id,
        ]);
    }

    /** Drives an issue from draft all the way to published, matching PublicationIssuePublishTest's helper. */
    private function publish(PublicationIssue $issue, Manuscript $manuscript): void
    {
        $this->actingAs($this->pd)->post(
            route('publication-director.publication-issues.attach', $issue),
            ['manuscript_id' => $manuscript->id]
        )->assertSessionHas('success');

        $manuscript->update(['license' => 'CC BY 4.0']);

        $this->actingAs($this->pd)
            ->post(route('publication-director.publication-issues.send-to-layout', $issue))
            ->assertRedirect();

        $this->actingAs($this->twgCoordinator)
            ->post(route('twg.publication-issues.assign-typesetter', $issue), [
                'assigned_issue_typesetter_id' => $this->twgTypesetter->id,
            ])
            ->assertRedirect();

        Storage::fake('public');

        $this->actingAs($this->twgTypesetter)
            ->post(route('twg.publication-issues.upload-layout', $issue), [
                'combined_file' => UploadedFile::fake()->create('combined.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $this->actingAs($this->twgCoordinator)
            ->post(route('twg.publication-issues.approve-layout', $issue))
            ->assertRedirect();

        $this->actingAs($this->pd)->post(
            route('publication-director.publication-issues.publish', $issue),
            ['manuscript_pages' => [$manuscript->id => 1]]
        )->assertSessionHas('success');

        $this->assertTrue($issue->refresh()->isPublished());
    }

    public function test_manuscript_can_be_submitted_with_ai_declaration_and_corresponding_coauthor(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->author)->post(route('manuscripts.store'), [
            'journal_id' => $this->journal->id,
            'title' => 'AI-Assisted Research Paper',
            'abstract' => 'Test abstract covering the study.',
            'ai_declaration' => 'ChatGPT was used to check grammar; all analysis and writing is the authors\' own.',
            'subject_area_id' => $this->subjectArea->id,
            'page_count' => 10,
            'keywords' => ['testing', 'ai'],
            'co_authors' => [
                0 => [
                    'name' => 'Maria Santos',
                    'email' => 'maria@example.test',
                    'affiliation' => 'Test University',
                    'role' => 'Co-Author',
                ],
            ],
            // Radio group covers primary ("primary") + co-author rows
            // (keyed by their co_authors[] index) — "0" designates the
            // one co-author above as corresponding instead of the
            // primary author.
            'corresponding_author' => '0',
            'manuscript_file' => UploadedFile::fake()->create('manuscript.pdf', 500, 'application/pdf'),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $manuscript = Manuscript::where('title', 'AI-Assisted Research Paper')->firstOrFail();

        $this->assertEquals(
            'ChatGPT was used to check grammar; all analysis and writing is the authors\' own.',
            $manuscript->ai_declaration
        );
        $this->assertFalse($manuscript->primary_author_is_corresponding);

        $coAuthor = $manuscript->coAuthors()->first();
        $this->assertNotNull($coAuthor);
        $this->assertTrue($coAuthor->is_corresponding);
        $this->assertEquals('maria@example.test', $coAuthor->email);

        // A freshly-submitted manuscript starts at stage=initial_assessment
        // and has to actually move through editorial/production review
        // before it's attachable to an issue (attachManuscript() requires
        // stage=production + production_stage=ready_for_publication). This
        // test isn't exercising that review pipeline — it's already
        // covered by PublicationIssuePublishTest — so advance those two
        // fields directly, same as makeReadyManuscript() does there.
        $manuscript->update([
            'stage' => 'production',
            'production_stage' => 'ready_for_publication',
        ]);

        // --- Part (b): both fields display correctly on the public page ---
        $issue = $this->draftIssue();
        $this->publish($issue, $manuscript);

        $page = $this->get(route('public.manuscripts.show', [$this->journal, $issue, $manuscript]));

        $page->assertOk();
        $page->assertSee('AI Declaration Statement');
        $page->assertSee('ChatGPT was used to check grammar');
        $page->assertSee('Maria Santos');
        // The corresponding co-author's email is what should be published,
        // not the primary author's.
        $page->assertSee('maria@example.test');
        $page->assertDontSee($this->author->email);
    }

    public function test_manuscript_without_ai_declaration_or_coauthors_renders_public_page_without_error(): void
    {
        // Simulates a manuscript created before ai_declaration existed:
        // written directly, skipping the nullable field and any
        // co-authors, same as pre-migration production data would have.
        $manuscript = Manuscript::create([
            'user_id' => $this->author->id,
            'journal_id' => $this->journal->id,
            'reference_no' => 'JAC-LEGACY-1',
            'title' => 'Pre-Existing Paper',
            'abstract' => 'Written before the AI declaration field existed.',
            'page_count' => 8,
            'stage' => 'production',
            'production_stage' => 'ready_for_publication',
            'license' => 'CC BY 4.0',
        ]);

        // Eloquent doesn't back-fill DB-level column defaults onto the
        // in-memory model after create() — only attributes explicitly
        // passed in are set locally. primary_author_is_corresponding's
        // default(true) lives at the schema level, so a fresh read from
        // the DB is needed to see it, same as it would be for any other
        // unset column on a real legacy row.
        $manuscript->refresh();

        $this->assertNull($manuscript->ai_declaration);
        $this->assertTrue($manuscript->primary_author_is_corresponding);

        $issue = $this->draftIssue();
        $this->publish($issue, $manuscript);

        $page = $this->get(route('public.manuscripts.show', [$this->journal, $issue, $manuscript]));

        $page->assertOk();
        $page->assertDontSee('AI Declaration Statement');
        // Primary author still renders as corresponding with no crash
        // from a missing co-author list.
        $page->assertSee('Andres Cruz');
        $page->assertSee($this->author->email);
    }
}