<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Manuscript;
use App\Models\User;
use Illuminate\Http\Request;
use App\Models\EditorialFeedback;
use Illuminate\Support\Facades\Auth;
use App\Notifications\ManuscriptNotification;

class EicDashboardController extends Controller
{
    public function index()
    {
        $manuscripts = Manuscript::with(['user', 'journal'])->latest()->get();

        return view('eic.dashboard', compact('manuscripts'));
    }

    public function show(Manuscript $manuscript, $stage = null)
    {
        $dbStage = is_object($manuscript->stage) ? ($manuscript->stage->value ?? 'initial_assessment') : ($manuscript->stage ?? 'initial_assessment');

        // Suriin kung aprubado na ba ang initial assessment
        $latestEicFeedback = $manuscript->feedbacks->where('role_type', 'eic')->sortByDesc('created_at')->first();
        $isApproved = $latestEicFeedback && $latestEicFeedback->recommendation === 'approve';

        // Kung walang binigay na stage sa URL, alamin ang tamang target stage para sa EIC
        if (!$stage) {
            if ($dbStage === 'initial_assessment') {
                $targetStage = $isApproved ? 'agreement_confirmation' : 'initial_assessment';
            } elseif ($dbStage === 'peer_review') {
                $targetStage = 'editor_assignment';
            } else {
                $targetStage = $dbStage;
            }

            return redirect()->route('eic.manuscripts.stage', ['manuscript' => $manuscript->id, 'stage' => $targetStage]);
        }

        // Timbang ng mga yugto para sa pag-validate ng request
        $stagesOrder = [
            'submission' => 1,
            'initial_assessment' => 2,
            'agreement_confirmation' => 2, 
            'editor_assignment' => 3,
            'peer_review' => 3,
            'final_editorial_decision' => 3,
            'twg_endorsement' => 4,
            'revision' => 4,
            'production' => 5,
            'publication' => 6,
        ];

        $currentStageWeight = $stagesOrder[$dbStage] ?? 1;
        $requestedStageWeight = $stagesOrder[$stage] ?? 99;

        // Kung lumagpas sa pinapayagang weight ang nirerequest, ibalik sa dbStage
        if ($requestedStageWeight > $currentStageWeight && !($dbStage === 'initial_assessment' && $stage === 'agreement_confirmation' && $isApproved)) {
            $fallbackStage = ($dbStage === 'peer_review') ? 'editor_assignment' : $dbStage;
            return redirect()->route('eic.manuscripts.stage', ['manuscript' => $manuscript->id, 'stage' => $fallbackStage]);
        }

        $manuscript->load(['journal', 'files', 'feedbacks', 'assignedEditor']);

        if ($stage === 'initial_assessment') {
            $viewName = "eic.workflow.initial-assessment";
        } elseif ($stage === 'agreement_confirmation') {
            $viewName = "eic.workflow.agreement";
        } elseif ($stage === 'editor_assignment') {
            $viewName = "eic.workflow.editor-assignment";
        } elseif ($stage === 'final_editorial_decision') {
            $viewName = "eic.workflow.final-editorial-decision";
        } elseif ($stage === 'twg_endorsement') {
            $viewName = "eic.workflow.twg-endorsement";
        } elseif ($stage === 'publication') {
            $viewName = "eic.workflow.publication";
        } else {
            $viewName = "eic.workflow.{$stage}";
        }

        if (!view()->exists($viewName)) {
            $viewName = "eic.workflow.initial-assessment";
        }

        return view($viewName, compact('manuscript', 'stage'));
    }

    public function assessInitial(Request $request, Manuscript $manuscript)
    {
        $request->validate([
            'decision' => 'required|in:approve,revision,reject',
            'remarks' => 'nullable|string|max:1000',
            'deadline' => 'nullable|date',
            'eic_feedback_file' => 'nullable|file|mimes:pdf,docx|max:10240',
        ]);

        $nextStage = match ($request->decision) {
            'approve' => 'initial_assessment',
            'revision' => 'initial_assessment',
            'reject' => 'initial_assessment',
            default => 'initial_assessment',
        };

        // 1. I-save ang feedback gamit ang ating bagong editorial_feedbacks table
        $filePath = null;
        if ($request->hasFile('eic_feedback_file')) {
            $filePath = $request->file('eic_feedback_file')->store("manuscripts/{$manuscript->id}/feedback", 'public');
        }

        EditorialFeedback::create([
            'manuscript_id' => $manuscript->id,
            'user_id' => Auth::id(),
            'role_type' => 'eic',
            'remarks' => $request->remarks,
            'file_path' => $filePath,
            'recommendation' => $request->decision,
            'deadline' => $request->deadline,
        ]);

        // 2. Kung aprubado, i-save/i-sync ang mga napiling files ng EIC para sa susunod na stage
        if ($request->decision === 'approve' && $request->has('selected_files')) {
            $manuscript->files()->update(['is_selected' => false]);
            $manuscript->files()->whereIn('id', $request->input('selected_files'))->update(['is_selected' => true]);
        }

        // 3. I-update ang stage ng manuscript
        $manuscript->update([
            'stage' => $nextStage,
        ]);

        // 4. Magpadala ng notification sa author
       if ($manuscript->user_id) {
            $author = User::find($manuscript->user_id);

            if ($author) {
                $message = match ($request->decision) {
                    'approve' => "Great news! Your manuscript ({$manuscript->reference_no}) has successfully passed the initial assessment and moved to the next stage.",
                    'revision' => "Your manuscript ({$manuscript->reference_no}) has been sent back for revision. Deadline: " . ($request->deadline ? \Carbon\Carbon::parse($request->deadline)->format('F d, Y') : 'None'),
                    'reject' => "We regret to inform you that your manuscript ({$manuscript->reference_no}) has been rejected after initial editorial review.",
                    default => "Your manuscript status has been updated.",
                };

                $author->notify(new ManuscriptNotification(
                    $message,
                    route('author.manuscripts.stage', [$manuscript, $manuscript->stage])
                ));
            }
        }

        // Kung nireject, i-redirect sa EIC dashboard
        if ($request->decision === 'reject') {
            return redirect()->route('eic.dashboard')->with('success', 'Manuscript has been rejected successfully.');
        }

        // Kung aprubado, dalhin ang EIC sa agreement confirmation step view
        $redirectStage = ($request->decision === 'approve') ? 'agreement_confirmation' : $nextStage;

        return redirect()->route('eic.manuscripts.stage', [$manuscript, $redirectStage])->with('success', 'Assessment submitted successfully.');
    }

    public function assignEditor(Request $request, Manuscript $manuscript)
    {
        // 1. I-validate na ang napiling user ay may roleng editor/section editor
        $request->validate([
            'editor_id' => 'required|exists:users,id',
        ]);

        // 2. I-update ang manuscript
        $manuscript->update([
            'assigned_editor_id' => $request->editor_id,
            'stage' => 'peer_review',
        ]);

        // 3. Kunin ang impormasyon ng napiling Editor
        $editor = User::findOrFail($request->editor_id);

        // 4. Magpadala ng Notification sa Editor
        $editor->notify(new ManuscriptNotification(
            "You have been assigned as the Section Editor for manuscript: {$manuscript->reference_no} ({$manuscript->title}).",
            route('editor.manuscripts.stage', [$manuscript->id, 'reviewer-assignment'])
        ));

        return redirect()->route('eic.manuscripts.stage', [$manuscript, 'final_editorial_decision'])
                         ->with('success', 'Editor successfully assigned and notified.');
    }

    public function submitFinalDecision(Request $request, Manuscript $manuscript)
    {
        $request->validate([
            'decision' => 'required|in:approve,revision,reject',
            'remarks' => 'required|string|max:1000',
            'deadline' => 'nullable|date',
            'eic_feedback_file' => 'nullable|file|mimes:pdf,docx|max:10240',
        ]);

        $filePath = null;
        if ($request->hasFile('eic_feedback_file')) {
            $filePath = $request->file('eic_feedback_file')->store("manuscripts/{$manuscript->id}/feedback", 'public');
        }

        EditorialFeedback::create([
            'manuscript_id' => $manuscript->id,
            'user_id' => Auth::id(),
            'role_type' => 'eic',
            'remarks' => $request->remarks,
            'file_path' => $filePath,
            'recommendation' => $request->decision,
            'deadline' => $request->deadline,
        ]);

        $nextStage = match ($request->decision) {
            'accept'           => 'twg_endorsement',
            'minor_revision'   => 'revision',
            'major_revision'   => 'revision',
            'reject'           => 'final_editorial_decision',
            default            => 'final_editorial_decision',
        };

        $manuscript->update(['stage' => $nextStage]);

        if ($request->decision === 'reject') {
            return redirect()->route('eic.dashboard')->with('success', 'Manuscript has been rejected.');
        }

        return redirect()->route('eic.manuscripts.stage', [$manuscript, $nextStage])
            ->with('success', 'Final decision submitted successfully.');
    }

    public function submitEndorsement(Request $request, Manuscript $manuscript)
    {
        $request->validate([
            'decision'      => 'required|in:endorse,endorse_with_comments,not_endorse',
            'justification' => 'required_if:decision,endorse_with_comments,not_endorse|nullable|string|max:2000',
        ]);
    
        EditorialFeedback::create([
            'manuscript_id'  => $manuscript->id,
            'user_id'        => Auth::id(),
            'role_type'      => 'twg',
            'stage'          => 'twg_endorsement',
            'remarks'        => $request->justification,
            'recommendation' => $request->decision,
        ]);
    
        if ($request->decision === 'not_endorse') {
            $manuscript->update(['stage' => 'final_editorial_decision']);
    
            if ($manuscript->assignedEditor) {
                $manuscript->assignedEditor->notify(new ManuscriptNotification(
                    "The EIC did not endorse manuscript {$manuscript->reference_no} " .
                    "({$manuscript->title}) for production. Reason: {$request->justification}",
                    route('editor.manuscripts.stage', [$manuscript, 'final_editorial_decision'])
                ));
            }
    
            return redirect()->route('eic.manuscripts.stage', [$manuscript, 'final_editorial_decision'])
                ->with('success', 'Manuscript was not endorsed and has been sent back 
                    to the Final Editorial Decision stage.');
        }
    
        $manuscript->update(['stage' => 'production']);
    
        $twgCoordinator = $manuscript->journal?->twgCoordinator;
    
        if ($twgCoordinator) {
            $twgCoordinator->notify(new ManuscriptNotification(
                "Manuscript {$manuscript->reference_no} ({$manuscript->title}) has been " .
                "endorsed by the EIC and is ready for TWG production.",
                route('twg.manuscripts.stage', [$manuscript, 'twg_role_assignment'])
            ));
        }
    
        return redirect()->route('eic.dashboard')
            ->with('success', 'TWG endorsement submitted successfully.');
    }
}