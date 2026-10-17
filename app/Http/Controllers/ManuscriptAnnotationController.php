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
    /**
     * Show the annotation page for one specific file.
     */
    public function show(int $manuscriptId, int $fileId, Request $request): View 
    {
        $manuscript = Manuscript::with([
            'files',
            'user',
            'feedbacks',
            'reviews',
            'versions.user'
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

        $isAuthorized = $isAuthor 
            || ($user && $user->hasRole('editor')) 
            || ($user && $user->hasRole('eic')) 
            || ($user && $manuscript->assigned_copyeditor_id === $user->id)
            || ($user && $manuscript->journal && $manuscript->journal->twg_coordinator_id === $user->id)
            || ($user && method_exists($user, 'hasRole') && $user->hasRole('reviewer'));

        abort_unless($isAuthorized, 403, 'Unauthorized: Only the Author, Editor, Copyeditor, or Reviewer can access this page.');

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

            if ($isReviewer) {
                $query->where('user_id', $user->id);
            } elseif ($request->has('reviewer_id')) {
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

        $manuscript = $file->manuscript;
        $user = Auth::user();

        // DYNAMIC XML EXTRACTOR HELPER
        $extractSnippet = function($docxBinary) {
            if (empty($docxBinary) || !class_exists('ZipArchive')) {
                return 'Updated manuscript text via editor';
            }
            $tempFile = tempnam(sys_get_temp_dir(), 'docx_');
            file_put_contents($tempFile, $docxBinary);
        
            $snippet = '';
            $zip = new \ZipArchive();
            if ($zip->open($tempFile) === true) {
                $xml = $zip->getFromName('word/document.xml');
                $zip->close();
                if ($xml) {
                    $dom = new \DOMDocument();
                    @$dom->loadXML($xml, LIBXML_NOENT | LIBXML_XINCLUDE | LIBXML_NOERROR | LIBXML_NOWARNING);
                    $snippet = trim($dom->textContent);
                }
            }
            @unlink($tempFile);

            return !empty($snippet) 
                ? Str::limit(preg_replace('/\s+/', ' ', $snippet), 150) 
                : 'Updated manuscript text via editor';
        };

        $recentFile = ManuscriptFile::where('manuscript_id', $file->manuscript_id)
            ->where('created_at', '>=', now()->subSeconds(3))
            ->latest('id')
            ->first();

        if ($recentFile) {
            Storage::disk('public')->put($recentFile->file_path, $content);
            if ($manuscript) {
                $manuscript->update(['file_path' => $recentFile->file_path]);
            }

            // Record Audit Log for rapid update
            ManuscriptVersion::create([
                'manuscript_id'  => $file->manuscript_id,
                'user_id'        => $user?->id ?? Auth::id(),
                'content'        => $extractSnippet($content),
                'version_label'  => 'v' . ($recentFile->version ?? '1.0'),
                'change_summary' => 'Updated manuscript content via Inline Text Editor (' . $recentFile->original_name . ').',
            ]);

            return response()->json([
                'success'     => true,
                'message'     => 'File updated successfully!',
                'new_file_id' => $recentFile->id,
                'version'     => $recentFile->version,
                'file_name'   => $recentFile->original_name,
            ]);
        }

        $nextVersion = ($file->version ?? 1) + 1;

        $customName = $request->query('custom_name');
        if ($customName) {
            $baseName = pathinfo($customName, PATHINFO_FILENAME);
            $cleanName = preg_replace('/\s*\(v\d+\)$/i', '', $baseName);
            $newOriginalName = $cleanName . ' (v' . $nextVersion . ').docx';
        } else {
            $baseName = pathinfo($file->original_name ?: 'manuscript.docx', PATHINFO_FILENAME);
            $cleanName = preg_replace('/\s*\(v\d+\)$/i', '', $baseName);
            $newOriginalName = $cleanName . ' (v' . $nextVersion . ').docx';
        }

        $newStoragePath = 'manuscripts/' . $file->manuscript_id . '/files/' . uniqid() . '_v' . $nextVersion . '.docx';
        Storage::disk('public')->put($newStoragePath, $content);

        ManuscriptFile::where('manuscript_id', $file->manuscript_id)
            ->where('file_type', $file->file_type ?? 'manuscript')
            ->update(['is_selected' => false]);

        $newFile = ManuscriptFile::create([
            'manuscript_id'  => $file->manuscript_id,
            'file_type'      => $file->file_type ?? 'manuscript',
            'file_path'      => $newStoragePath,
            'original_name'  => $newOriginalName,
            'version'        => $nextVersion,
            'round_assigned' => $file->round_assigned ?? $manuscript?->current_round ?? 1,
            'is_selected'    => true,
            'uploaded_by'    => $user?->id ?? $file->uploaded_by,
        ]);

        if ($manuscript) {
            $manuscript->update([
                'file_path' => $newStoragePath,
            ]);

            $manuscript->feedbacks()->create([
                'user_id'        => $user?->id ?? 1,
                'role_type'      => $user && $user->hasRole('author') ? 'author' : ($user && $user->hasRole('editor') ? 'editor' : 'twg'),
                'stage'          => $manuscript->stage ?? 'revision',
                'remarks'        => 'Updated manuscript content via Inline Text Editor (' . $newOriginalName . ').',
                'recommendation' => 'content_revised',
            ]);

            // Auto-record Audit Version Log with Dynamic Extracted Content
            ManuscriptVersion::create([
                'manuscript_id'  => $manuscript->id,
                'user_id'        => $user?->id ?? Auth::id(),
                'content'        => $extractSnippet($content),
                'version_label'  => 'v' . $nextVersion,
                'change_summary' => 'Revised manuscript document: ' . $newOriginalName,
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

    /**
     * Show a clean preview of the file.
     */
    public function preview(int $manuscriptId, int $fileId, Request $request): View
    {
        $manuscript = Manuscript::with(['files', 'user'])->findOrFail($manuscriptId);
        $type = $request->query('type');
        $isReviewerAttachment = false;
        
        if ($request->query('type') === 'feedback') {
            $index = (int) $request->query('index', 0);
            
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
                'id' => $feedback->id,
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
     * Display the Inline Rich Text Editor for Author, Editor, and Copyeditor.
     */
    public function editor(int $manuscriptId, int $fileId): View
    {
        $manuscript = Manuscript::with(['files', 'user', 'journal', 'versions.user'])->findOrFail($manuscriptId);
        $targetFile = ManuscriptFile::where('manuscript_id', $manuscript->id)->findOrFail($fileId);

        $mainFile = $manuscript->files()
            ->where(function($q) use ($targetFile) {
                $q->where('file_type', $targetFile->file_type)
                  ->orWhere('file_type', 'manuscript')
                  ->orWhere('file_type', 'revision');
            })
            ->orderByDesc('version')
            ->first() ?? $targetFile;

        $manuscriptVersions = $manuscript->versions ?? collect();

        $user = Auth::user();

        $isAuthor = $user && ((method_exists($user, 'hasRole') && $user->hasRole('author')) || $manuscript->user_id === $user->id);
        $isAuthorized = $isAuthor 
            || ($user && $user->hasRole('editor')) 
            || ($user && $user->hasRole('eic')) 
            || ($user && $manuscript->assigned_copyeditor_id === $user->id)
            || ($user && $manuscript->journal && $manuscript->journal->twg_coordinator_id === $user->id);

        abort_unless($isAuthorized, 403, 'Unauthorized: Only the Author, Editor, or Copyeditor can access the text editor.');

        if ($user->hasRole('author')) {
            $backUrl = route('author.manuscripts.stage', [$manuscript->id, $manuscript->stage ?? 'initial_assessment']);
        } elseif ($user->hasAnyRole(['twg_coordinator', 'twg_member'])) {
            $backUrl = route('twg.manuscripts.stage', [$manuscript->id, 'copyediting_review']);
        } elseif ($user->hasRole('editor')) {
            $backUrl = route('editor.manuscripts.stage', [$manuscript->id, $manuscript->stage ?? 'reviewer-assignment']);
        } else {
            $backUrl = route('eic.manuscripts.stage', [$manuscript->id, $manuscript->stage ?? 'initial_assessment']);
        }

        $initialContent = '';
        $path = $mainFile->file_path ? str_replace('\\', '/', $mainFile->file_path) : null;
        $fullDiskPath = $path ? \Illuminate\Support\Facades\Storage::disk('public')->path($path) : null;
        $extension = $fullDiskPath ? strtolower(pathinfo($fullDiskPath, PATHINFO_EXTENSION)) : '';

        if ($fullDiskPath && file_exists($fullDiskPath) && $extension === 'docx' && class_exists('ZipArchive')) {
            $zip = new \ZipArchive();
            if ($zip->open($fullDiskPath) === true) {
                $xml = $zip->getFromName('word/document.xml');
                $zip->close();
                if ($xml) {
                    $dom = new \DOMDocument();
                    @$dom->loadXML($xml, LIBXML_NOENT | LIBXML_XINCLUDE | LIBXML_NOERROR | LIBXML_NOWARNING);
                    $paragraphs = $dom->getElementsByTagName('p');
                    foreach ($paragraphs as $p) {
                        $text = trim($p->textContent);
                        if (!empty($text)) {
                            $initialContent .= '<p>' . htmlspecialchars($text) . '</p>';
                        }
                    }
                }
            }
        }

        if (empty(trim($initialContent))) {
            $initialContent = '<h1>' . htmlspecialchars($manuscript->title ?? 'Manuscript Content') . '</h1><p>Start typing or revising your manuscript content here...</p>';
        }

        return view('manuscripts.editor', compact('manuscript', 'mainFile', 'backUrl', 'initialContent', 'manuscriptVersions'));
    }

    /**
     * Save the edited content as a real .docx file.
     */
    public function saveEditor(Request $request, int $manuscriptId, int $fileId): JsonResponse
    {
        $manuscript = Manuscript::findOrFail($manuscriptId);
        $mainFile = ManuscriptFile::where('manuscript_id', $manuscript->id)->findOrFail($fileId);

        $user = Auth::user();
        $isAuthor = $user && ((method_exists($user, 'hasRole') && $user->hasRole('author')) || $manuscript->user_id === $user->id);
        $isAuthorized = $isAuthor 
            || ($user && $user->hasRole('editor')) 
            || ($user && $user->hasRole('eic')) 
            || ($user && $manuscript->assigned_copyeditor_id === $user->id)
            || ($user && $manuscript->journal && $manuscript->journal->twg_coordinator_id === $user->id);

        abort_unless($isAuthorized, 403, 'Unauthorized.');

        $request->validate([
            'docx_file' => 'required|file|max:30720',
        ]);

        $uploadedFile = $request->file('docx_file');

        // Extract raw text preview directly from the uploaded .docx file
        $extractedSnippet = '';
        $tempPath = $uploadedFile->getRealPath();
        if ($tempPath && class_exists('ZipArchive')) {
            $zip = new \ZipArchive();
            if ($zip->open($tempPath) === true) {
                $xml = $zip->getFromName('word/document.xml');
                $zip->close();
                if ($xml) {
                    $dom = new \DOMDocument();
                    @$dom->loadXML($xml, LIBXML_NOENT | LIBXML_XINCLUDE | LIBXML_NOERROR | LIBXML_NOWARNING);
                    $extractedSnippet = trim($dom->textContent);
                }
            }
        }

        $cleanSnippet = !empty($extractedSnippet) 
            ? Str::limit(preg_replace('/\s+/', ' ', $extractedSnippet), 120) 
            : 'Updated manuscript document text';

        $nextVersion = ($mainFile->version ?? 1) + 1;
        $baseName = pathinfo($mainFile->original_name ?: 'manuscript.docx', PATHINFO_FILENAME);
        $cleanName = preg_replace('/\s*\(v\d+\)$/i', '', $baseName);
        $newOriginalName = $cleanName . ' (v' . $nextVersion . ').docx';

        $storagePath = $uploadedFile->store('manuscripts/edited', 'public');

        $manuscript->files()
            ->where('file_type', $mainFile->file_type ?? 'manuscript')
            ->update(['is_selected' => false]);

        $newFile = $manuscript->files()->create([
            'file_type'      => $mainFile->file_type ?? 'manuscript',
            'file_path'      => $storagePath,
            'original_name'  => $newOriginalName,
            'version'        => $nextVersion,
            'round_assigned' => $mainFile->round_assigned ?? $manuscript->current_round ?? 1,
            'is_selected'    => true,
            'uploaded_by'    => $user->id,
        ]);

        $manuscript->update([
            'file_path' => $storagePath,
        ]);

        $manuscript->feedbacks()->create([
            'user_id'        => $user->id,
            'role_type'      => $user->hasRole('author') ? 'author' : ($user->hasRole('editor') ? 'editor' : 'twg'),
            'stage'          => $manuscript->stage ?? 'production',
            'remarks'        => 'Updated manuscript content via Inline Text Editor (' . $newOriginalName . ').',
            'recommendation' => 'content_revised',
        ]);

        // Auto-record Audit Version Log with extracted text preview
        ManuscriptVersion::create([
            'manuscript_id'  => $manuscript->id,
            'user_id'        => $user->id,
            'content'        => $cleanSnippet,
            'version_label'  => 'v' . $nextVersion,
            'change_summary' => 'Updated document text via editor: ' . $newOriginalName,
        ]);

        return response()->json([
            'success'      => true,
            'message'      => 'Manuscript content saved as .docx successfully!',
            'new_file_id'  => $newFile->id,
            'version'      => $nextVersion,
            'redirect_url' => route('manuscripts.editor', [$manuscript->id, $newFile->id]),
        ]);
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

        // Auto-record Audit Version Log on Annotation Creation
        $currentVersionCount = $manuscript->versions()->count() + 1;
        ManuscriptVersion::create([
            'manuscript_id'  => $manuscript->id,
            'user_id'        => Auth::id(),
            'content'        => $validated['selected_text'],
            'version_label'  => 'v1.' . $currentVersionCount,
            'change_summary' => 'Annotated: "' . substr($validated['comment'], 0, 50) . '..."',
        ]);

        $annotation->load('user');

        return response()->json([
            'success'    => true,
            'annotation' => $annotation,
        ], 201);
    }

    /**
     * Return annotations for one specific file.
     */
    public function index(int $manuscriptId, int $fileId): JsonResponse 
    {
        $manuscript = Manuscript::with('feedbacks')->findOrFail($manuscriptId);
        $file = ManuscriptFile::where('manuscript_id', $manuscriptId)->findOrFail($fileId);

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
        $annotation = ManuscriptAnnotation::findOrFail($id);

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