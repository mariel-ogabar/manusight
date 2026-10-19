<?php

namespace App\Http\Controllers;

use App\Models\Manuscript;
use App\Models\ManuscriptAnnotation;
use App\Models\ManuscriptFile;
use App\Models\ManuscriptVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ManuscriptAnnotationController extends Controller
{
    private function extractDocxText($docxBinaryOrPath): string
    {
        if (empty($docxBinaryOrPath) || !class_exists('ZipArchive')) {
            return '';
        }

        $tempFile = tempnam(sys_get_temp_dir(), 'docx_');
        if (file_exists($docxBinaryOrPath)) {
            copy($docxBinaryOrPath, $tempFile);
        } else {
            file_put_contents($tempFile, $docxBinaryOrPath);
        }

        $extractedText = '';
        $zip = new \ZipArchive();
        if ($zip->open($tempFile) === true) {
            $xml = $zip->getFromName('word/document.xml');
            $zip->close();
            if ($xml) {
                $dom = new \DOMDocument();
                @$dom->loadXML($xml, LIBXML_NOENT | LIBXML_XINCLUDE | LIBXML_NOERROR | LIBXML_NOWARNING);
                $extractedText = trim($dom->textContent);
            }
        }
        @unlink($tempFile);

        return !empty($extractedText) ? preg_replace('/\s+/', ' ', trim($extractedText)) : '';
    }

    public function show(int $manuscriptId, int $fileId, Request $request): View 
    {
        $manuscript = Manuscript::with(['files', 'user', 'feedbacks', 'reviews', 'versions.user'])->findOrFail($manuscriptId);
        $mainFile = ManuscriptFile::where('manuscript_id', $manuscript->id)->findOrFail($fileId);
        $fileNameForUrl = $mainFile->original_name ?: basename($mainFile->file_path);
        $user = Auth::user();

        $isAuthor = $user && ((method_exists($user, 'hasRole') && $user->hasRole('author')) || $manuscript->user_id === $user->id);
        $isAuthorized = $isAuthor 
            || ($user && $user->hasRole('editor')) 
            || ($user && $user->hasRole('eic')) 
            || ($user && $manuscript->assigned_copyeditor_id === $user->id)
            || ($user && $manuscript->journal && $manuscript->journal->twg_coordinator_id === $user->id)
            || ($user && method_exists($user, 'hasRole') && $user->hasRole('reviewer'));

        abort_unless($isAuthorized, 403, 'Unauthorized.');

        $hasEicDecision = $manuscript->feedbacks->where('role_type', 'eic')->isNotEmpty();

        if ($isAuthor && !$hasEicDecision) {
            $annotations = collect(); 
        } else {
            $isReviewer = method_exists($user, 'hasRole') && $user->hasRole('reviewer');
            $query = ManuscriptAnnotation::with('user')->where('manuscript_id', $manuscript->id)->where('manuscript_file_id', $mainFile->id);
            if ($isReviewer) {
                $query->where('user_id', $user->id);
            } elseif ($request->has('reviewer_id')) {
                $query->where('user_id', $request->reviewer_id);
            }
            $annotations = $query->oldest()->get();
        }

        return view('manuscripts.annotate', compact('manuscript', 'mainFile', 'annotations', 'fileNameForUrl'));
    }

    public function update(Request $request, ManuscriptFile $file)
    {
        $content = $request->getContent();

        if (empty($content)) {
            return response()->json(['message' => 'No document data received.'], 422);
        }

        $user = Auth::user();
        $manuscript = $file->manuscript;

        $cleanText = $this->extractDocxText($content);

        $nextVersion = ManuscriptFile::where('manuscript_id', $file->manuscript_id)->max('version') + 1;
        
        $customName = $request->query('custom_name');
        $baseName = pathinfo($customName ?: ($file->original_name ?: 'manuscript.docx'), PATHINFO_FILENAME);
        $cleanName = preg_replace('/\s*\(v\d+\)$/i', '', $baseName);
        $newOriginalName = $cleanName . ' (v' . $nextVersion . ').docx';

        $newStoragePath = 'manuscripts/' . $file->manuscript_id . '/files/' . uniqid() . '_v' . $nextVersion . '.docx';
        Storage::disk('public')->put($newStoragePath, $content);

        $newFile = ManuscriptFile::create([
            'manuscript_id'    => $file->manuscript_id,
            'file_type'        => $file->file_type ?? 'manuscript',
            'file_path'        => $newStoragePath,
            'original_name'    => $newOriginalName,
            'version'          => $nextVersion,
            'review_round_id'  => $file->review_round_id,
            'round_assigned'   => $file->round_assigned ?? $manuscript?->current_round ?? 1,
            'is_selected'      => true,
            'is_review_file'   => $file->is_review_file ?? true,
            'uploaded_by'      => $user?->id ?? $file->uploaded_by,
        ]);

        if ($manuscript) {
            $manuscript->update(['file_path' => $newStoragePath]);

            ManuscriptVersion::create([
                'manuscript_id'  => $manuscript->id,
                'user_id'        => $user?->id ?? Auth::id(),
                'content'        => $cleanText,
                'version_label'  => 'v' . $nextVersion,
                'change_summary' => 'Inline Edit Revision (' . $newOriginalName . ')',
            ]);
        }

        return response()->json([
            'success'     => true,
            'message'     => 'Document saved successfully as Version ' . $nextVersion . '!',
            'new_file_id' => $newFile->id,
            'version'     => $nextVersion,
            'file_name'   => $newOriginalName,
        ]);
    }

    public function preview(int $manuscriptId, int $fileId, Request $request): View
    {
        $manuscript = Manuscript::with(['files', 'user'])->findOrFail($manuscriptId);
        $type = $request->query('type');
        $isReviewerAttachment = false;
        
        if ($request->query('type') === 'feedback') {
            $index = (int) $request->query('index', 0);
            $feedbacks = \App\Models\EditorialFeedback::where('manuscript_id', $manuscript->id)->whereNotNull('file_path')->get();
            $feedback = $feedbacks[$index] ?? $feedbacks->last() ?? \App\Models\EditorialFeedback::where('manuscript_id', $manuscript->id)->first();
            if (!$feedback) abort(404, 'Editorial feedback not found.');
            
            $decodedFiles = json_decode($feedback->file_path, true);
            $filePaths = is_array($decodedFiles) ? $decodedFiles : [$feedback->file_path];
            $decodedPreviews = json_decode($feedback->pdf_preview_path ?? '', true);
            $previewPaths = is_array($decodedPreviews) ? $decodedPreviews : [$feedback->pdf_preview_path];

            $selectedPath = $filePaths[$index] ?? $filePaths[0];
            $selectedPreview = $previewPaths[$index] ?? $previewPaths[0] ?? null;

            $mainFile = (object) [
                'id' => $feedback->id,
                'file_path' => $selectedPath,
                'pdf_preview_path' => $selectedPreview,
                'original_name' => basename($selectedPath),
            ];
        } elseif ($type === 'reviewer_attachment') {
            $isReviewerAttachment = true;
            $attachment = \App\Models\ReviewAttachment::findOrFail($fileId);
            $mainFile = (object) [
                'id' => $attachment->id,
                'file_path' => $attachment->file_path,
                'pdf_preview_path' => $attachment->pdf_preview_path, 
                'original_name' => $attachment->original_name ?: basename($attachment->file_path),
            ];
        } else {
            $mainFile = ManuscriptFile::where('manuscript_id', $manuscript->id)->findOrFail($fileId);
        }

        // Production-safe eager loading
        $manuscriptVersions = ManuscriptVersion::with(['user'])
            ->where('manuscript_id', $manuscript->id)
            ->latest('id')
            ->get();

        return view('manuscripts.preview', compact('manuscript', 'mainFile', 'isReviewerAttachment', 'manuscriptVersions'));
    }

    public function editor(int $manuscriptId, int $fileId): View
    {
        $manuscript = Manuscript::with(['files', 'user', 'journal'])->findOrFail($manuscriptId);
        $mainFile = ManuscriptFile::where('manuscript_id', $manuscript->id)->findOrFail($fileId);

        $user = Auth::user();

        $isAuthor = $user && ((method_exists($user, 'hasRole') && $user->hasRole('author')) || $manuscript->user_id === $user->id);
        $isAuthorized = $isAuthor 
            || ($user && $user->hasRole('editor')) 
            || ($user && $user->hasRole('eic')) 
            || ($user && $manuscript->assigned_copyeditor_id === $user->id)
            || ($user && $manuscript->journal && $manuscript->journal->twg_coordinator_id === $user->id);

        abort_unless($isAuthorized, 403, 'Unauthorized.');

        if ($user->hasRole('author')) {
            $backUrl = route('author.manuscripts.stage', [$manuscript->id, $manuscript->stage ?? 'initial_assessment']);
        } elseif ($user->hasAnyRole(['twg_coordinator', 'twg_member'])) {
            $backUrl = route('twg.manuscripts.stage', $manuscript->id);
        } elseif ($user->hasRole('editor')) {
            $backUrl = route('editor.manuscripts.stage', [$manuscript->id, $manuscript->stage ?? 'reviewer-assignment']);
        } else {
            $backUrl = route('eic.manuscripts.stage', [$manuscript->id, $manuscript->stage ?? 'initial_assessment']);
        }

        return view('manuscripts.editor', compact('manuscript', 'mainFile', 'backUrl'));
    }

    public function saveEditor(Request $request, int $manuscriptId, int $fileId): JsonResponse
    {
        return $this->update($request, ManuscriptFile::findOrFail($fileId));
    }

    public function store(Request $request, int $manuscriptId, int $fileId): JsonResponse 
    {
        $manuscript = Manuscript::findOrFail($manuscriptId);
        $mainFile = ManuscriptFile::where('manuscript_id', $manuscript->id)->findOrFail($fileId);

        $validated = $request->validate([
            'selected_text' => ['required', 'string'],
            'comment'       => ['required', 'string', 'max:1000'],
            'page_number'   => ['required', 'integer', 'min:1'],
            'rects'         => ['required', 'array', 'min:1'],
            'rects.*.x'     => ['required', 'numeric'],
            'rects.*.y'     => ['required', 'numeric'],
            'rects.*.width' => ['required', 'numeric'],
            'rects.*.height'=> ['required', 'numeric'],
        ]);

        $firstRect = $validated['rects'][0];

        $annotation = ManuscriptAnnotation::create([
            'manuscript_id'      => $manuscript->id,
            'manuscript_file_id' => $mainFile->id,
            'user_id'            => Auth::id(),
            'selected_text'      => $validated['selected_text'],
            'comment'            => $validated['comment'],
            'page_number'        => $validated['page_number'],
            'rects'              => $validated['rects'],
            'x'                  => $firstRect['x'] ?? 0,
            'y'                  => $firstRect['y'] ?? 0,
            'width'              => $firstRect['width'] ?? 0,
            'height'             => $firstRect['height'] ?? 0,
        ]);

        $annotation->load('user');

        return response()->json([
            'success'    => true,
            'annotation' => $annotation,
        ], 201);
    }

    public function index(int $manuscriptId, int $fileId): JsonResponse 
    {
        $manuscript = Manuscript::with('feedbacks')->findOrFail($manuscriptId);
        $file = ManuscriptFile::where('manuscript_id', $manuscriptId)->findOrFail($fileId);

        $user = Auth::user();
        $isAuthor = $user && ((method_exists($user, 'hasRole') && $user->hasRole('author')) || $manuscript->user_id === $user->id);
        $hasEicDecision = $manuscript->feedbacks->where('role_type', 'eic')->isNotEmpty();

        if ($isAuthor && !$hasEicDecision) return response()->json([]);

        $isReviewer = method_exists($user, 'hasRole') && $user->hasRole('reviewer');
        $requestedReviewerId = request()->query('reviewer_id');

        $query = ManuscriptAnnotation::with('user')->where('manuscript_id', $manuscriptId)->where('manuscript_file_id', $file->id);

        if ($isReviewer) {
            $query->where('user_id', $user->id);
        } elseif ($requestedReviewerId) {
            $query->where('user_id', $requestedReviewerId);
        }

        return response()->json($query->oldest()->get());
    }

    public function destroy(int $id): JsonResponse
    {
        $annotation = ManuscriptAnnotation::findOrFail($id);
        if ($annotation->user_id !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }
        $annotation->delete();
        return response()->json(['success' => true]);
    }
}