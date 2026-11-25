<?php

namespace App\Http\Controllers;

use App\Models\Manuscript;

class CertificateController extends Controller
{
    public function index(Manuscript $manuscript)
    {
        $stageValue = is_object($manuscript->stage) ? $manuscript->stage->value : $manuscript->stage;

        // STRICT CHECK: Dapat nasa publication stage AT may published_at date
        if ($stageValue !== 'publication' || is_null($manuscript->published_at)) {
            abort(403, 'Certificates are only available for fully published manuscripts.');
        }

        return view('certificates.index', compact('manuscript'));
    }

    public function generateCertificate(Manuscript $manuscript)
    {
        $stageValue = is_object($manuscript->stage) ? $manuscript->stage->value : $manuscript->stage;

        // STRICT CHECK: Dapat nasa publication stage AT may published_at date
        if ($stageValue !== 'publication' || is_null($manuscript->published_at)) {
            abort(403, 'Certificate is only available for fully published manuscripts.');
        }

        $primaryAuthor = $manuscript->user;
        $coAuthors = $manuscript->coAuthors;

        return view('certificates.publication', compact('manuscript', 'primaryAuthor', 'coAuthors'));
    }

    public function generateAchievement(Manuscript $manuscript)
    {
        $stageValue = is_object($manuscript->stage) ? $manuscript->stage->value : $manuscript->stage;

        // STRICT CHECK: Dapat nasa publication stage AT may published_at date
        if ($stageValue !== 'publication' || is_null($manuscript->published_at)) {
            abort(403, 'Certificate is only available for fully published manuscripts.');
        }

        $primaryAuthor = $manuscript->user;
        $coAuthors = $manuscript->coAuthors;

        return view('certificates.achievement', compact('manuscript', 'primaryAuthor', 'coAuthors'));
    }

    public function generateReview(Manuscript $manuscript)
    {
        $stageValue = is_object($manuscript->stage) ? $manuscript->stage->value : $manuscript->stage;

        // STRICT CHECK: Dapat nasa publication stage AT may published_at date
        if ($stageValue !== 'publication' || is_null($manuscript->published_at)) {
            abort(403, 'Certificate is only available for fully published manuscripts.');
        }

        $primaryAuthor = $manuscript->user;
        $coAuthors = $manuscript->coAuthors;

        return view('certificates.review', compact('manuscript', 'primaryAuthor', 'coAuthors'));
    }

}
