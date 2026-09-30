<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$journal = App\Models\Journal::first();
$subjectArea = App\Models\SubjectArea::first();
$user = App\Models\User::first();

$manuscript = App\Models\Manuscript::create([
  "user_id" => $user->id,
  "primary_author_is_corresponding" => true,
  "journal_id" => $journal->id,
  "reference_no" => "C1BTEST-" . time(),
  "title" => "C1b Manual Verification Manuscript",
  "subtitle" => null,
  "abstract" => "Manual test for baseline fallback verification.",
  "ai_declaration" => "None",
  "acknowledgement" => null,
  "subject_area_id" => $subjectArea->id,
  "page_count" => 12,
  "stage" => "initial_assessment",
]);

$svc = app(App\Services\MlPredictionService::class);

$production = App\Models\MlPrediction::create([
  "manuscript_id" => $manuscript->id, "stage" => "production",
  "model_version" => "rf4_early_v1",
  "input_features" => ["subject_area" => $subjectArea->name, "page_count" => 12],
]);
$svc->predictProductionEarly($production);

$publication = App\Models\MlPrediction::create([
  "manuscript_id" => $manuscript->id, "stage" => "publication",
  "model_version" => "rf5_early_v1",
  "input_features" => ["subject_area" => $subjectArea->name, "page_count" => 12],
]);
$svc->predictPublicationEarly($publication);

$peerReview = App\Models\MlPrediction::create([
  "manuscript_id" => $manuscript->id, "stage" => "peer_review",
  "model_version" => App\Models\MlPrediction::RF2_EARLY_MODEL_VERSION,
  "input_features" => ["subject_area" => $subjectArea->name, "page_count" => 12],
]);
$svc->predictPeerReviewEarly($peerReview);

$revision = App\Models\MlPrediction::create([
  "manuscript_id" => $manuscript->id, "stage" => "revision",
  "model_version" => App\Models\MlPrediction::RF3_EARLY_MODEL_VERSION,
  "input_features" => ["subject_area" => $subjectArea->name, "page_count" => 12],
]);
$svc->predictRevisionEarly($revision);

echo json_encode([
  "manuscript_id" => $manuscript->id,
  "predictions" => App\Models\MlPrediction::where("manuscript_id", $manuscript->id)->get(["stage","model_version","predicted_days"])->toArray(),
], JSON_PRETTY_PRINT);
