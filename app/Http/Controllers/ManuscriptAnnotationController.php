<?php

namespace App\Http\Controllers;

use App\Models\Manuscript;
use App\Models\ManuscriptAnnotation;
use App\Models\ManuscriptFile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ManuscriptAnnotationController extends Controller
{
    /**
     * Show the annotation page for one specific file.
     */
    public function show(int $manuscriptId,int $fileId): View 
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
            $requestedReviewerId = request()->query('reviewer_id');

            $query = ManuscriptAnnotation::with('user')
                ->where('manuscript_id', $manuscript->id)
                ->where('manuscript_file_id', $mainFile->id);

            if ($isReviewer) {
                // Kung reviewer ang tumitingin, strictly sarili niya lang
                $query->where('user_id', $user->id);
            } elseif ($requestedReviewerId) {
                // Kung EIC o Author ang tumitingin at pinindot ang button ng specific reviewer
                $query->where('user_id', $requestedReviewerId);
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

    /**
     * Show a clean, annotation-free preview of the file.
     */
    public function preview(int $manuscriptId, int $fileId): View
    {
        $manuscript = Manuscript::with(['files', 'user'])->findOrFail($manuscriptId);
        $mainFile = ManuscriptFile::where('manuscript_id', $manuscript->id)->findOrFail($fileId);

        return view('manuscripts.preview', compact('manuscript', 'mainFile'));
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