<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Models\SubjectArea;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Exercises EicDashboardController::assessInitial() to lock in RF-1
 * "closing the loop" behavior: actual_initial_assessment_days on the
 * manuscript and actual_days on its MlPrediction row should only get
 * filled in once the EIC reaches a FINAL decision (approve/reject).
 * 'revision' sends the manuscript back to the author — storeRevision()
 * keeps it on 'initial_assessment' and it comes back through this same
 * method again once resubmitted, so the timer must keep running rather
 * than close out on a revision request.
 */
class EicAssessInitialMlPredictionTest extends TestCase
{
    use RefreshDatabase;

    private SubjectArea $subjectArea;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->subjectArea = SubjectArea::create(['name' => 'Biology']);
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

    private function makeJournal(User $eic): Journal
    {
        return Journal::create([
            'title' => 'Journal of Biology',
            'abbreviation' => 'JOB-' . uniqid(),
            'acronym' => 'JOB',
            'description' => 'Test journal.',
            'ref_prefix' => 'JOB',
            'ref_year' => (string) now()->year,
            'ref_digits' => 4,
            'eic_id' => $eic->id,
            'is_active' => true,
        ]);
    }

    private function makeManuscript(User $author, Journal $journal, Carbon $createdAt): Manuscript
    {
        $manuscript = Manuscript::create([
            'user_id' => $author->id,
            'journal_id' => $journal->id,
            'reference_no' => 'JOB-' . uniqid(),
            'title' => 'A Study on Something Biological',
            'abstract' => 'Test abstract.',
            'subject_area_id' => $this->subjectArea->id,
            'page_count' => 10,
            'stage' => 'initial_assessment',
        ]);

        // 'created_at' isn't mass-assignable on Manuscript, so Eloquent
        // stamps it to "now" on create() regardless of what's passed above.
        // Backdate it directly via the query builder (bypassing Eloquent's
        // automatic updated_at touch) so the actual_initial_assessment_days
        // calculation in assessInitial() has a real elapsed duration to
        // measure against.
        DB::table('manuscripts')->where('id', $manuscript->id)->update([
            'created_at' => $createdAt,
        ]);

        return $manuscript->fresh();
    }

    public function test_approve_decision_records_actual_days_on_manuscript_and_prediction(): void
    {
        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        $submittedAt = now()->subDays(5);
        $manuscript = $this->makeManuscript($author, $journal, $submittedAt);

        $prediction = MlPrediction::create([
            'manuscript_id' => $manuscript->id,
            'stage' => 'initial_assessment',
            'model_version' => MlPrediction::RF1_MODEL_VERSION,
            'input_features' => [
                'subject_area' => 'Biology',
                'eic_workload' => 1,
                'avg_eic_duration' => null,
            ],
        ]);

        $this->actingAs($eic)->post(route('eic.manuscripts.assess', $manuscript), [
            'decision' => 'approve',
        ])->assertSessionHas('success');

        $manuscript->refresh();
        $prediction->refresh();

        $this->assertNotNull($manuscript->actual_initial_assessment_days);
        $this->assertEqualsWithDelta(5.0, (float) $manuscript->actual_initial_assessment_days, 0.1);

        $this->assertNotNull($prediction->actual_days);
        $this->assertEqualsWithDelta(5.0, (float) $prediction->actual_days, 0.1);

        $this->assertNotNull($manuscript->initial_assessment_completed_at);
    }

    public function test_reject_decision_records_actual_days(): void
    {
        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        $submittedAt = now()->subDays(2);
        $manuscript = $this->makeManuscript($author, $journal, $submittedAt);

        $prediction = MlPrediction::create([
            'manuscript_id' => $manuscript->id,
            'stage' => 'initial_assessment',
            'model_version' => MlPrediction::RF1_MODEL_VERSION,
            'input_features' => [
                'subject_area' => 'Biology',
                'eic_workload' => 1,
                'avg_eic_duration' => null,
            ],
        ]);

        $this->actingAs($eic)->post(route('eic.manuscripts.assess', $manuscript), [
            'decision' => 'reject',
        ])->assertSessionHas('success');

        $manuscript->refresh();
        $prediction->refresh();

        $this->assertNotNull($manuscript->actual_initial_assessment_days);
        $this->assertEqualsWithDelta(2.0, (float) $manuscript->actual_initial_assessment_days, 0.1);
        $this->assertNotNull($prediction->actual_days);

        $this->assertNull(
            $manuscript->initial_assessment_completed_at,
            'A revision request should not stamp initial_assessment_completed_at — same reasoning as actual_initial_assessment_days above.'
        );
    }

    public function test_revision_decision_does_not_record_actual_days(): void
    {
        $eic = $this->makeUser('Elena', 'Ilagan', 'eic@manusight.test', 'eic');
        $journal = $this->makeJournal($eic);
        $author = $this->makeUser('Andres', 'Cruz', 'author@manusight.test', 'author');

        $submittedAt = now()->subDays(3);
        $manuscript = $this->makeManuscript($author, $journal, $submittedAt);

        $prediction = MlPrediction::create([
            'manuscript_id' => $manuscript->id,
            'stage' => 'initial_assessment',
            'model_version' => MlPrediction::RF1_MODEL_VERSION,
            'input_features' => [
                'subject_area' => 'Biology',
                'eic_workload' => 1,
                'avg_eic_duration' => null,
            ],
        ]);

        $this->actingAs($eic)->post(route('eic.manuscripts.assess', $manuscript), [
            'decision' => 'revision',
            'deadline' => now()->addDays(14)->toDateString(),
        ])->assertSessionHas('success');

        $manuscript->refresh();
        $prediction->refresh();

        $this->assertNull(
            $manuscript->actual_initial_assessment_days,
            'A revision request should not close out the initial_assessment timer — the manuscript stays at this stage and comes back through assessInitial() again once resubmitted.'
        );
        $this->assertNull($prediction->actual_days);
    }
}