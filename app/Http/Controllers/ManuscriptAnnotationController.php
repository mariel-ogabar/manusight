<?php

namespace App\Http\Controllers;

use App\Models\Manuscript;
use App\Models\ManuscriptAnnotation;
use App\Models\ManuscriptFile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ManuscriptAnnotationController extends Controller
{
    /**
     * Show the annotation page for one specific file.
     */
    public function show(int $manuscriptId,int $fileId, Request $request): View 
    {
        $manuscript = Manuscript::with([
            'files',
            'user',
            'feedbacks',
            'reviews'
        ])->findOrFail($manuscriptId);

        $mainFile = ManuscriptFile::where(
            'manuscript_id',
            $manuscript->id
        )->findOrFail($fileId);

        $fileNameForUrl = $mainFile->original_name ?: basename($mainFile->file_path);

        $user = Auth::user();
        $isAuthor = $user && (
            (method_exists($user, 'hasRole') && $user->hasRole('author')) || 
            $manuscript->user_id === $user->id
        );

        $hasEicDecision = $manuscript->feedbacks
            ->where('role_type', 'eic')
            ->isNotEmpty();

        if ($isAuthor && !$hasEicDecision) {
            $annotations = collect(); 
        } else {
            $isReviewer = method_exists($user, 'hasRole') && $user->hasRole('reviewer');

            $query = ManuscriptAnnotation::with('user')
                ->where('manuscript_id', $manuscript->id)
                ->where('manuscript_file_id', $mainFile->id);

            // Kung Reviewer ang nag-a-access, sarili lang niyang annotations ang makikita niya
            if ($isReviewer) {
                $query->where('user_id', $user->id);
            } 
            // Kung may tiyak na reviewer_id na ipinasa sa URL (galing sa button ng EIC/Editor/Author)
            elseif ($request->has('reviewer_id')) {
                $query->where('user_id', $request->reviewer_id);
            }

            $annotations = $query->oldest()->get();
        }

        return view('manuscripts.annotate', compact(
            'manuscript',
            'mainFile',
            'annotations',
            'fileNameForUrl'
        ));
        }

    public function update(Request $request, ManuscriptFile $file)
    {
        $content = $request->getContent();
  
        if (empty($content)) {
            return response()->json([
                'message' => 'No document data received.'
            ], 422);
        }

        $extension = strtolower(pathinfo($file->file_path, PATHINFO_EXTENSION));

        if ($extension !== 'docx') {
            return response()->json([
                'message' => 'Only DOCX files can be edited.'
            ], 422);
        }

        Storage::disk('public')->put($file->file_path, $content);

        return response()->json([
            'message' => 'Document saved successfully.'
        ]);
    }

    /**
     * Show a clean, annotation-free preview of the file.
     */
    public function preview(int $manuscriptId, int $fileId, Request $request): View
    {
        $manuscript = Manuscript::with(['files', 'user'])->findOrFail($manuscriptId);
        $type = $request->query('type');
        $isReviewerAttachment = false;
        
        if ($request->query('type') === 'feedback') {
            $index = (int) $request->query('index', 0);
            
            // 🟢 Kunin ang feedback ng manuscript nang hindi umaasa sa maling $fileId
            $feedbacks = \App\Models\EditorialFeedback::where('manuscript_id', $manuscript->id)
                ->whereNotNull('file_path')
                ->get();
            
            $feedback = $feedbacks[$index] ?? $feedbacks->last() ?? \App\Models\EditorialFeedback::where('manuscript_id', $manuscript->id)->first();
            
            if (!$feedback) {
                abort(404, 'Editorial feedback not found.');
            }
            
            $decodedFiles = json_decode($feedback->file_path, true);
            $filePaths = is_array($decodedFiles) ? $decodedFiles : [$feedback->file_path];

            $decodedPreviews = json_decode($feedback->pdf_preview_path ?? '', true);
            $previewPaths = is_array($decodedPreviews) ? $decodedPreviews : [$feedback->pdf_preview_path];

            $selectedPath = $filePaths[$index] ?? $filePaths[0];
            $selectedPreview = $previewPaths[$index] ?? $previewPaths[0] ?? null;

            $mainFile = (object) [
                'id' => $feedback->id, // Ito na ang tamang EditorialFeedback ID para sa stream route
                'file_path' => $selectedPath,
                'pdf_preview_path' => $selectedPreview,
                'original_name' => basename($selectedPath),
            ];
        } 
        elseif ($type === 'reviewer_attachment') {
            $isReviewerAttachment = true;
            $attachment = \App\Models\ReviewAttachment::findOrFail($fileId);

            $mainFile = (object) [
                'id' => $attachment->id,
                'file_path' => $attachment->file_path,
                'pdf_preview_path' => $attachment->pdf_preview_path, 
                'original_name' => $attachment->original_name ?: basename($attachment->file_path),
            ];
        }
        else {
            $mainFile = ManuscriptFile::where('manuscript_id', $manuscript->id)->findOrFail($fileId);
        }

        return view('manuscripts.preview', compact('manuscript', 'mainFile', 'isReviewerAttachment'));
    }

    /**
     * Save an annotation for one specific file.
     */
    public function store(Request $request, int $manuscriptId, int $fileId): JsonResponse 
    {
        $manuscript = Manuscript::findOrFail($manuscriptId);

        $mainFile = ManuscriptFile::where(
            'manuscript_id',
            $manuscript->id
        )->findOrFail($fileId);

        // I-adjust ang validation rules para mas maging maluwag sa data types
        $validated = $request->validate([
            'selected_text' => ['required', 'string'],
            'comment' => ['required', 'string', 'max:1000'],
            'page_number' => ['required', 'integer', 'min:1'],
            'rects' => ['required', 'array', 'min:1'],
            'rects.*.x' => ['required', 'numeric'],
            'rects.*.y' => ['required', 'numeric'],
            'rects.*.width' => ['required', 'numeric'],
            'rects.*.height' => ['required', 'numeric'],
        ]);

        $firstRect = $validated['rects'][0];

        $annotation = ManuscriptAnnotation::create([
            'manuscript_id' => $manuscript->id,
            'manuscript_file_id' => $mainFile->id,
            'user_id' => Auth::id(),
            'selected_text' => $validated['selected_text'],
            'comment' => $validated['comment'],
            'page_number' => $validated['page_number'],
            'rects' => $validated['rects'],
            'x' => $firstRect['x'] ?? 0,
            'y' => $firstRect['y'] ?? 0,
            'width' => $firstRect['width'] ?? 0,
            'height' => $firstRect['height'] ?? 0,
        ]);

        $annotation->load('user');

        return response()->json([
            'success' => true,
            'annotation' => $annotation,
        ], 201);
    }

    /**
     * Return annotations for one specific file.
     */
    public function index(int $manuscriptId,int $fileId): JsonResponse 
    {
        $manuscript = Manuscript::with('feedbacks')->findOrFail($manuscriptId);
        $file = ManuscriptFile::where('manuscript_id',$manuscriptId)->findOrFail($fileId);

        $user = Auth::user();
        $isAuthor = $user && (
            (method_exists($user, 'hasRole') && $user->hasRole('author')) || 
            $manuscript->user_id === $user->id
        );
       
        $hasEicDecision = $manuscript->feedbacks->where('role_type', 'eic')->isNotEmpty();

        if ($isAuthor && !$hasEicDecision) {
            return response()->json([]);
        }
        
        $isReviewer = method_exists($user, 'hasRole') && $user->hasRole('reviewer');
        $requestedReviewerId = request()->query('reviewer_id');
        
        $query = ManuscriptAnnotation::with('user')
            ->where('manuscript_id', $manuscriptId)
            ->where('manuscript_file_id', $file->id);

        if ($isReviewer) {
            $query->where('user_id', $user->id);
        } elseif ($requestedReviewerId) {
            $query->where('user_id', $requestedReviewerId);
        }

        $annotations = $query->oldest()->get();

        return response()->json($annotations);
    }

    /**
     * Delete an annotation owned by the current user.
     */
    public function destroy(int $id): JsonResponse
    {
        $annotation =
            ManuscriptAnnotation::findOrFail($id);

        if ($annotation->user_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot delete this annotation.',
            ], 403);
        }

        $annotation->delete();

        return response()->json([
            'success' => true,
        ]);
    }
}