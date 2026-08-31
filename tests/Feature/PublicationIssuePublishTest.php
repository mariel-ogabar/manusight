<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\JournalStaff;
use App\Models\Manuscript;
use App\Models\PublicationIssue;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Exercises the five publication-stage checks called out in the manual
 * walkthrough, against data built directly in-test (no demo seeders
 * required, so this doesn't depend on WorkflowDemoSeeder's exact fixture
 * shape and won't break if that seeder changes):
 *
 *   1. License-required gate on publish()
 *   2. Ending-page-before-starting-page validation on publish()
 *   3. Drag-and-drop reorder() persists new ordering
 *   4. Full draft -> layout_in_progress -> ready_to_publish -> published
 *      pipeline (send-to-layout / assign-typesetter / upload-layout /
 *      approve-layout / publish)
 *   5. Citation string composition, including omission of missing pieces
 *      (no co-authors, no DOI, no ending page)
 */
class PublicationIssuePublishTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;
    private User $pd;
    private User $author;
    private User $twgCoordinator;
    private User $twgTypesetter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->pd = $this->makeUser('Patricia', 'Santos', 'publicationdirector@test.local', 'publication_director');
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
            'eic_id' => $this->pd->id, // no separate EIC needed for these checks
            'twg_coordinator_id' => $this->twgCoordinator->id,
        ]);

        // Typesetter must be on the journal's TWG roster or
        // assignTypesetter() rejects the pick as ineligible.
        JournalStaff::create([
            'journal_id' => $this->journal->id,
            'user_id' => $this->twgTypesetter->id,
            'role' => 'twg_member',
        ]);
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

    private function makeReadyManuscript(string $title, array $overrides = []): Manuscript
    {
        static $seq = 0;
        $seq++;

        return Manuscript::create(array_merge([
            'user_id' => $this->author->id,
            'journal_id' => $this->journal->id,
            'reference_no' => "JAC-{$seq}",
            'title' => $title,
            'abstract' => 'Test abstract.',
            'page_count' => 10,
            'stage' => 'production',
            'production_stage' => 'ready_for_publication',
        ], $overrides));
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

    /** Drives an issue from draft all the way to ready_to_publish. */
    private function bringToReadyToPublish(PublicationIssue $issue): void
    {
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
                'combined_file' => \Illuminate\Http\UploadedFile::fake()->create('combined.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $this->actingAs($this->twgCoordinator)
            ->post(route('twg.publication-issues.approve-layout', $issue))
            ->assertRedirect();

        $issue->refresh();
        $this->assertTrue($issue->isReadyToPublish());
    }

    public function test_publish_is_blocked_when_a_manuscript_has_no_license(): void
    {
        $issue = $this->draftIssue();
        $manuscript = $this->makeReadyManuscript('No License Paper');

        $this->actingAs($this->pd)->post(
            route('publication-director.publication-issues.attach', $issue),
            ['manuscript_id' => $manuscript->id] // no license/doi
        )->assertRedirect();

        $this->bringToReadyToPublish($issue);

        $response = $this->actingAs($this->pd)->post(
            route('publication-director.publication-issues.publish', $issue),
            ['manuscript_pages' => [$manuscript->id => 1]]
        );

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertStringContainsString(
            $manuscript->reference_no,
            session('error')
        );
        $this->assertStringContainsString('no license set', session('error'));

        $issue->refresh();
        $this->assertFalse($issue->isPublished());

        // Fix the license and confirm the gate clears (page range still
        // valid, single manuscript, so this should now succeed).
        $manuscript->update(['license' => 'CC BY 4.0']);

        $this->actingAs($this->pd)->post(
            route('publication-director.publication-issues.publish', $issue),
            ['manuscript_pages' => [$manuscript->id => 1]]
        )->assertSessionHas('success');

        $this->assertTrue($issue->refresh()->isPublished());
    }

    public function test_publish_rejects_an_ending_page_earlier_than_starting_page(): void
    {
        $issue = $this->draftIssue();
        $manuscript = $this->makeReadyManuscript('Bad Page Range Paper', ['license' => 'CC BY 4.0']);

        $this->actingAs($this->pd)->post(
            route('publication-director.publication-issues.attach', $issue),
            ['manuscript_id' => $manuscript->id]
        );

        $this->bringToReadyToPublish($issue);

        $response = $this->actingAs($this->pd)->post(
            route('publication-director.publication-issues.publish', $issue),
            [
                'manuscript_pages' => [$manuscript->id => 50],
                'manuscript_pages_end' => [$manuscript->id => 40],
            ]
        );

        $response->assertSessionHas('error');
        $this->assertStringContainsString($manuscript->reference_no, session('error'));
        $this->assertStringContainsString("can't be earlier than its starting page", session('error'));

        // Nothing should have been updated.
        $this->assertNull($manuscript->refresh()->starting_page);
        $this->assertFalse($issue->refresh()->isPublished());

        // Fix and resubmit.
        $this->actingAs($this->pd)->post(
            route('publication-director.publication-issues.publish', $issue),
            [
                'manuscript_pages' => [$manuscript->id => 50],
                'manuscript_pages_end' => [$manuscript->id => 60],
            ]
        )->assertSessionHas('success');

        $manuscript->refresh();
        $this->assertEquals(50, $manuscript->starting_page);
        $this->assertEquals(60, $manuscript->ending_page);
        $this->assertStringContainsString('pp. 50–60', $manuscript->citation);
    }

    public function test_reorder_persists_new_manuscript_ordering(): void
    {
        $issue = $this->draftIssue();
        $first = $this->makeReadyManuscript('First Paper');
        $second = $this->makeReadyManuscript('Second Paper');
        $third = $this->makeReadyManuscript('Third Paper');

        foreach ([$first, $second, $third] as $m) {
            $this->actingAs($this->pd)->post(
                route('publication-director.publication-issues.attach', $issue),
                ['manuscript_id' => $m->id]
            );
        }

        // Attached in order first, second, third -> positions 1, 2, 3.
        $this->assertEquals([1, 2, 3], [
            $first->refresh()->position,
            $second->refresh()->position,
            $third->refresh()->position,
        ]);

        // Drag third to the front.
        $this->actingAs($this->pd)->post(
            route('publication-director.publication-issues.reorder', $issue),
            ['manuscript_ids' => [$third->id, $first->id, $second->id]]
        )->assertRedirect();

        $this->assertEquals(1, $third->refresh()->position);
        $this->assertEquals(2, $first->refresh()->position);
        $this->assertEquals(3, $second->refresh()->position);

        // Order actually persisted (not just a client-side reorder) —
        // reload the issue's manuscripts() relation (orderBy('position'))
        // fresh from the DB.
        $issue->refresh();
        $this->assertEquals(
            [$third->id, $first->id, $second->id],
            $issue->manuscripts()->pluck('id')->all()
        );

        // A reorder that doesn't match the issue's current manuscripts
        // (stale page / tampered request) is rejected.
        $this->actingAs($this->pd)->post(
            route('publication-director.publication-issues.reorder', $issue),
            ['manuscript_ids' => [$first->id, $second->id]] // missing $third
        )->assertSessionHas('error');
    }

    public function test_full_pipeline_reaches_ready_to_publish_and_locks_further_edits(): void
    {
        $issue = $this->draftIssue();
        $manuscript = $this->makeReadyManuscript('Pipeline Paper', ['license' => 'CC BY 4.0']);

        $this->actingAs($this->pd)->post(
            route('publication-director.publication-issues.attach', $issue),
            ['manuscript_id' => $manuscript->id]
        );

        $this->bringToReadyToPublish($issue);

        // Once past draft, attach/detach/reorder should all be locked.
        $another = $this->makeReadyManuscript('Late Arrival Paper', ['license' => 'CC BY 4.0']);

        $this->actingAs($this->pd)->post(
            route('publication-director.publication-issues.attach', $issue),
            ['manuscript_id' => $another->id]
        )->assertSessionHas('error');

        $this->actingAs($this->pd)->post(
            route('publication-director.publication-issues.reorder', $issue),
            ['manuscript_ids' => [$manuscript->id]]
        )->assertSessionHas('error');

        // Now actually publish it.
        $this->actingAs($this->pd)->post(
            route('publication-director.publication-issues.publish', $issue),
            ['manuscript_pages' => [$manuscript->id => 1]]
        )->assertSessionHas('success');

        $this->assertTrue($issue->refresh()->isPublished());

        // A published issue can't be published again.
        $this->actingAs($this->pd)->post(
            route('publication-director.publication-issues.publish', $issue),
            ['manuscript_pages' => [$manuscript->id => 1]]
        )->assertSessionHas('error');
    }

    public function test_citation_string_omits_missing_pieces(): void
    {
        $issue = $this->draftIssue();

        // Full case: co-author + DOI + page range.
        $withCoAuthorAndDoi = $this->makeReadyManuscript('Complete Paper', ['license' => 'CC BY 4.0']);
        $withCoAuthorAndDoi->coAuthors()->create([
            'name' => 'Cristina Fernandez',
            'email' => 'cristina@example.test',
            'affiliation' => 'Test University',
            'role' => 'Co-Author',
        ]);

        // Sparse case: no co-authors, no DOI, no ending page.
        $sparse = $this->makeReadyManuscript('Sparse Paper', ['license' => 'CC BY 4.0']);

        foreach ([$withCoAuthorAndDoi, $sparse] as $m) {
            $this->actingAs($this->pd)->post(
                route('publication-director.publication-issues.attach', $issue),
                array_filter([
                    'manuscript_id' => $m->id,
                    'doi' => $m->is($withCoAuthorAndDoi) ? '10.1234/jac.test.1' : null,
                ])
            );
        }

        $this->bringToReadyToPublish($issue);

        $this->actingAs($this->pd)->post(
            route('publication-director.publication-issues.publish', $issue),
            [
                'manuscript_pages' => [
                    $withCoAuthorAndDoi->id => 1,
                    $sparse->id => 20,
                ],
                'manuscript_pages_end' => [
                    $withCoAuthorAndDoi->id => 10,
                    // $sparse gets no ending page at all.
                ],
            ]
        )->assertSessionHas('success');

        $full = $withCoAuthorAndDoi->refresh()->citation;
        $this->assertStringContainsString('Cristina Fernandez', $full);
        $this->assertStringContainsString('https://doi.org/10.1234/jac.test.1', $full);
        $this->assertStringContainsString('pp. 1–10', $full);

        $sparseCitation = $sparse->refresh()->citation;
        $this->assertStringNotContainsString('null', $sparseCitation);
        $this->assertStringNotContainsString('undefined', $sparseCitation);
        $this->assertStringNotContainsString('doi.org', $sparseCitation); // no DOI set
        // Starting page present without a dash/range since there's no ending page.
        $this->assertStringContainsString('pp. 20.', $sparseCitation);

        // The published-manuscripts listing page should render without
        // per-row N+1s blowing up and should surface both citations.
        $page = $this->actingAs($this->pd)->get(
            route('publication-director.publication-issues.published', $this->journal)
        );
        $page->assertOk();
        $page->assertSee('Cristina Fernandez');
    }
}