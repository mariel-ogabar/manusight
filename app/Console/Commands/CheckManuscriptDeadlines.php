<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Manuscript;
use App\Models\EditorialFeedback;
use App\Notifications\ManuscriptNotification;
use Carbon\Carbon;

class CheckManuscriptDeadlines extends Command
{
    protected $signature = 'manuscripts:check-deadlines';
    protected $description = 'DEPRECATED (Phase 4): replaced by timeline:monitor, no longer scheduled. Kept for manual use; it re-notifies authors every run.';

    public function handle()
    {
        $feedbacks = EditorialFeedback::where('recommendation', 'revision')
            ->whereNotNull('deadline')
            ->with(['manuscript.user'])
            ->get();

        $today = Carbon::today();

        foreach ($feedbacks as $feedback) {
            $manuscript = $feedback->manuscript;
            if (!$manuscript || !$manuscript->user) continue;

            $deadline = Carbon::parse($feedback->deadline)->startOfDay();
            $author = $manuscript->user;

            if ($today->copy()->addDay()->equalTo($deadline)) {
                $author->notify(new ManuscriptNotification(
                    "Urgent: Your revision deadline for manuscript ({$manuscript->reference_no}) is tomorrow (" . $deadline->format('F d, Y') . "). Please submit your updates soon.",
                    route('author.manuscripts.stage', [$manuscript, 'revision'])
                ));
            }

            elseif ($today->greaterThan($deadline)) {
                $author->notify(new ManuscriptNotification(
                    "Overdue Notice: The submission deadline for your manuscript ({$manuscript->reference_no}) revision was on " . $deadline->format('F d, Y') . ". Please submit immediately.",
                    route('author.manuscripts.stage', [$manuscript, 'revision'])
                ));
            }
        }

        $this->info('Manuscript deadlines checked successfully.');
    }
}