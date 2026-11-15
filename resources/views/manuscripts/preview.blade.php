<x-app-layout>
    @php
        $mainFile = $mainFile ?? null;
        $isFeedback = request()->query('type') === 'feedback';
        $isReviewerAttachment = isset($isReviewerAttachment) ? $isReviewerAttachment : (request()->query('type') === 'reviewer_attachment');

        $fileName = $mainFile ? ($mainFile->original_name ?? basename($mainFile->file_path)) : 'Document Preview';
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if ($isFeedback) {
            $index = request()->query('index', 0);
            $previewPdfUrl = $mainFile ? route('feedback.stream', ['feedback' => $mainFile->id, 'index' => $index, 'filename' => $fileName]) : '';
        } elseif ($isReviewerAttachment) {
            $previewPdfUrl = $mainFile ? route('reviewer.attachment.stream', ['attachment' => $mainFile->id, 'filename' => $fileName]) : '';
        } else {
            $previewPdfUrl = $mainFile ? route('files.stream', ['file' => $mainFile->id, 'filename' => $fileName]) : '';
        }
        
        $user = auth()->user();
        $isReviewerInvited = false;

        $explicitBack = request()->query('back');

        if ($explicitBack) {
            $backUrl = $explicitBack;
        } elseif ($user && $user->hasRole('author')) {
            $backUrl = route('author.manuscripts.stage', [$manuscript->id, $manuscript->stage]);
        } elseif ($user && $user->hasAnyRole(['twg_coordinator', 'twg_member'])) {
            $backUrl = route('twg.manuscripts.stage', $manuscript->id);
        } elseif ($user && $user->hasRole('reviewer')) {
            $backUrl = route('reviewer.manuscripts.show', $manuscript->id);
            $pivot = DB::table('manuscript_reviewer')
                ->where('reviewer_id', $user->id)
                ->where('manuscript_id', $manuscript->id)
                ->first();
                
            if ($pivot && $pivot->status === 'invited') {
                $isReviewerInvited = true;
            }
        } elseif ($user && $user->hasRole('editor')) {
            $backUrl = route('editor.manuscripts.stage', [$manuscript->id, $manuscript->stage ?? 'reviewer-assignment']);
        } elseif ($user && $user->hasRole('publication_director')) {
            $backUrl = route('publication-director.manuscripts.publication-details.edit', $manuscript->id);
        } elseif ($user && $user->hasRole('eic')) {
            $backUrl = route('eic.manuscripts.stage', [$manuscript->id, $manuscript->stage]);
        } else {
            $backUrl = route('dashboard');
        }

        $manuscriptVersions = $manuscriptVersions ?? $manuscript->versions ?? collect();
    @endphp

    <style>
        ins, ins.diffins {
            background-color: #d4edda !important;
            color: #155724 !important;
            text-decoration: underline !important;
            padding: 2px 4px !important;
            border-radius: 3px !important;
            font-weight: 600 !important;
        }

        del, del.diffdel {
            background-color: #f8d7da !important;
            color: #721c24 !important;
            text-decoration: line-through !important;
            padding: 2px 4px !important;
            border-radius: 3px !important;
            font-weight: 600 !important;
        }

        .docx-editor div[style*="--doc-z-overlay"],
        .docx-editor span[style*="padding: 2px 6px"],
        .docx-editor span[style*="min-width: 0px"],
        .docx-editor .docx-menubar,
        .docx-editor [role="menubar"],
        .docx-editor [class*="toolbar"],
        .docx-editor [class*="menubar"],
        .docx-editor [class*="ruler"],
        .docx-editor [class*="warning"],
        .docx-editor [class*="notice"],
        .docx-editor [class*="banner"] {
            display: none !important;
        }
    </style>

    <div class="py-4 px-4 sm:px-6 max-w-7xl mx-auto w-full space-y-4">
        <!-- TOP TOOLBAR -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 px-4 py-3 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 text-xs font-semibold text-gray-700">
                <a href="{{ $backUrl }}" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg font-bold transition cursor-pointer flex items-center gap-1">
                    &larr; Back
                </a>
                <span class="text-gray-300">|</span>
                <span class="bg-indigo-50 text-indigo-700 px-3 py-1 rounded-lg font-bold truncate max-w-xs" title="{{ $fileName }}">
                    📄 {{ $fileName }}
                </span>
            </div>
            
            <div class="flex items-center gap-2">
                @if($user && ($user->hasRole('author') || $user->hasRole('editor') || $user->hasRole('eic') || $user->hasAnyRole(['twg_coordinator', 'twg_member'])))
                    <a href="{{ route('manuscripts.editor', [$manuscript->id, $mainFile->id]) }}" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold transition shadow-sm flex items-center gap-1.5 cursor-pointer">
                        ✏️ Open Text Editor
                    </a>
                @endif

                @if($user && $user->hasRole('reviewer') && !$isReviewerInvited && (!isset($isReviewerAttachment) || !$isReviewerAttachment) && !$isFeedback)
                    <a href="{{ route('manuscripts.annotate', [$manuscript->id, $mainFile->id]) }}" class="px-4 py-1.5 bg-[#11244E] hover:bg-indigo-900 text-white rounded-lg text-xs font-bold transition shadow-sm flex items-center gap-1.5">
                        ✏️ Open Annotate Mode
                    </a>
                @endif
            </div>
        </div>

        <!-- MAIN SPLIT LAYOUT -->
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-4 items-start">
            
            <!-- LEFT SIDE: PREVIEW CANVAS -->
            <div class="lg:col-span-3 bg-white rounded-2xl shadow-xl p-4 border border-gray-200 flex flex-col h-[80vh]">
                <div class="w-full flex-1 flex flex-col min-h-0">
                    @if(in_array($fileExtension, ['docx', 'doc']))
                        <div id="app" class="w-full h-full overflow-y-auto docx-preview-clean">
                            <docx-viewer 
                                file-url="{{ $previewPdfUrl }}"
                                :read-only="true"
                            />
                        </div>
                    @elseif(in_array($fileExtension, ['html', 'htm']))
                        <div class="w-full h-full bg-white rounded-xl overflow-y-auto border border-gray-200 p-8 text-gray-900 leading-relaxed shadow-inner max-w-4xl mx-auto prose prose-indigo">
                            {!! Storage::disk('public')->get($mainFile->file_path) !!}
                        </div>
                    @else
                        <div class="w-full h-full bg-white rounded-lg border border-gray-200 relative flex flex-col min-h-0">
                            <!-- Tip Bar -->
                            <div class="flex items-center justify-between px-4 py-2 bg-gray-50 border-b border-gray-200 text-sm z-10 shrink-0">
                                <span class="text-xs text-gray-500 font-medium">📄 PDF Preview</span>
                                <span class="text-[11px] text-indigo-600 font-medium">Mag-scroll kahit saan sa ibabaw ng dokumento</span>
                            </div>
                            
                            <!-- Scrollable container na may JavaScript wheel redirection -->
                            <div id="pdf-scroll-container" class="w-full flex-1 overflow-y-auto relative bg-gray-100 p-4" style="-webkit-overflow-scrolling: touch;">
                                <div class="w-full max-w-4xl mx-auto bg-white shadow-lg min-h-[1400px] relative">
                                    <!-- Transparent Overlay para saluhin ang scroll events sa ibabaw ng iframe -->
                                    <div id="pdf-overlay" class="absolute inset-0 z-20 cursor-pointer" style="background: transparent;" title="Mag-scroll para galawin ang pahina"></div>
                                    
                                    <iframe 
                                        src="{{ $previewPdfUrl }}#toolbar=0&navpanes=0&scrollbar=1" 
                                        class="w-full h-[1400px] border-0 relative z-10"
                                    ></iframe>
                                </div>
                            </div>
                        </div>

                        <script>
                            document.addEventListener('DOMContentLoaded', function () {
                                const overlay = document.getElementById('pdf-overlay');
                                const container = document.getElementById('pdf-scroll-container');

                                if (overlay && container) {
                                    // Kapag nag-scroll ang mouse o trackpad habang nakatutok sa overlay, i-scroll ang container
                                    overlay.addEventListener('wheel', function (e) {
                                        container.scrollTop += e.deltaY;
                                        e.preventDefault();
                                    }, { passive: false });

                                    // Kung sakaling i-click ang overlay, tanggalin muna ito panandalian para makapag-interact sa loob kung kinakailangan
                                    overlay.addEventListener('click', function () {
                                        this.style.pointerEvents = 'none';
                                        setTimeout(() => {
                                            this.style.pointerEvents = 'auto';
                                        }, 3000); // Babalik pagkatapos ng 3 segundo
                                    });
                                }
                            });
                        </script>
                    @endif
                </div>
            </div>

            <!-- RIGHT SIDEBAR: AUDIT TRAIL PANEL -->
            <div class="lg:col-span-1 bg-white rounded-2xl shadow-xl border border-gray-200 flex flex-col h-[80vh] overflow-hidden">
                <div class="p-3.5 border-b border-gray-200 bg-gray-50/80 flex items-center justify-between shrink-0">
                    <div class="flex items-center gap-2">
                        <span class="text-sm">🛡️</span>
                        <h3 class="text-xs font-bold text-gray-900 tracking-tight">
                            Manuscript Audit Trail
                        </h3>
                    </div>
                    <span class="text-[10px] bg-slate-900 text-white font-bold px-2 py-0.5 rounded-md">
                        {{ $manuscriptVersions->count() }} Entries
                    </span>
                </div>

                <div class="flex-1 overflow-y-auto p-3 space-y-3 bg-gray-50/30">
                    <div class="bg-indigo-50/60 border border-indigo-100 p-2.5 rounded-xl text-[10px] text-indigo-950 leading-relaxed font-medium">
                        📌 <strong>Editorial Security Trail:</strong> Records document edits with explicit user attribution, role tags, and timestamp.
                    </div>

                    <div id="editorVersionHistoryList" class="space-y-2.5">
                        @forelse($manuscriptVersions as $index => $version)
                            @php
                                $roleDisplay = 'Contributor';
                                if ($version->user && method_exists($version->user, 'getRoleNames')) {
                                    $roleName = $version->user->getRoleNames()->first();
                                    if ($roleName) {
                                        $roleDisplay = ucwords(str_replace('_', ' ', $roleName));
                                    }
                                }
                            @endphp

                            <div 
                                class="version-card p-3 bg-white border border-gray-200 hover:border-indigo-500 rounded-xl shadow-xs transition cursor-pointer space-y-2"
                                data-version-label="{{ $version->version_label ?? ('v' . ($manuscriptVersions->count() - $index)) }}"
                                data-content="{{ e($version->content) }}"
                                data-index="{{ $index }}"
                            >
                                <div class="flex items-center justify-between gap-1">
                                    <span class="bg-indigo-600 text-white text-[10px] px-2 py-0.5 rounded-md font-bold uppercase tracking-wider">
                                        {{ $version->version_label ?? ('v' . ($manuscriptVersions->count() - $index)) }}
                                    </span>

                                    <span class="text-[10px] text-gray-400 font-mono">
                                        {{ $version->created_at?->format('M d, Y • h:i A') ?? 'N/A' }}
                                    </span>
                                </div>

                                <div class="space-y-1 pt-0.5">
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="font-bold text-gray-900 truncate">
                                            👤 {{ $version->user->first_name ?? ($version->user->name ?? 'User') }} {{ $version->user->last_name ?? '' }}
                                        </span>
                                        <span class="text-[9px] bg-slate-100 text-slate-700 border border-slate-200 px-1.5 py-0.2 rounded font-semibold">
                                            {{ $roleDisplay }}
                                        </span>
                                    </div>

                                    <div class="text-[11px] text-indigo-900 bg-indigo-50/80 p-2 rounded-lg border border-indigo-100 font-medium flex items-center justify-between gap-1">
                                        <span class="truncate">📝 {{ $version->change_summary ?? 'Document Modified' }}</span>
                                        <span class="text-[10px] text-indigo-600 font-bold underline whitespace-nowrap">Diff 🔍</span>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-16 text-gray-400 text-xs font-medium">
                                No audit records logged.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

        </div>

        @vite(['resources/js/app.js'])
    </div>

    <!-- MODAL POPUP FOR VISUAL DIFF COMPARISON -->
    <div id="diffModal" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-3xl w-full p-6 space-y-4 border border-gray-200">
            <div class="flex items-center justify-between border-b pb-3 border-gray-100">
                <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                    🔍 Visual Diff Tracking (<span id="modalVersionLabel" class="text-indigo-600">v1.0</span>)
                </h3>
                <button id="closeDiffModal" class="text-gray-400 hover:text-gray-700 text-lg font-bold cursor-pointer">&times;</button>
            </div>
            
            <div class="text-xs text-gray-500 bg-gray-50 p-2.5 rounded-lg border border-gray-200 flex items-center gap-4">
                <span class="flex items-center gap-1 font-semibold text-emerald-700">
                    <span class="w-3 h-3 bg-emerald-200 border border-emerald-500 inline-block rounded"></span> Green = Added Text
                </span>
                <span class="flex items-center gap-1 font-semibold text-rose-700">
                    <span class="w-3 h-3 bg-rose-200 border border-rose-500 inline-block rounded"></span> Red = Removed Text
                </span>
            </div>

            <div id="diffModalBody" class="max-h-[60vh] overflow-y-auto p-4 bg-white rounded-xl border border-gray-200 font-mono text-xs leading-relaxed whitespace-pre-wrap">
                Select an audit record to view diff...
            </div>

            <div class="flex justify-end pt-2">
                <button id="closeDiffModalBtn" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl text-xs transition cursor-pointer">
                    Close Diff Viewer
                </button>
            </div>
        </div>
    </div>

    <!-- HTMLDIFF CDN -->
    <script src="https://cdn.jsdelivr.net/npm/htmldiff-js@1.0.5/lib/htmldiff.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const diffModal = document.getElementById('diffModal');
            const diffModalBody = document.getElementById('diffModalBody');
            const modalVersionLabel = document.getElementById('modalVersionLabel');
            const closeDiffModal = document.getElementById('closeDiffModal');
            const closeDiffModalBtn = document.getElementById('closeDiffModalBtn');

            function closeModal() {
                diffModal.classList.add('hidden');
                diffModal.classList.remove('flex');
            }

            if(closeDiffModal) closeDiffModal.addEventListener('click', closeModal);
            if(closeDiffModalBtn) closeDiffModalBtn.addEventListener('click', closeModal);

            const versionCards = document.querySelectorAll('.version-card');

            versionCards.forEach((card, index) => {
                card.addEventListener('click', function () {
                    function decodeHtml(html) {
                        if (!html) return '';
                        const txt = document.createElement("textarea");
                        txt.innerHTML = html;
                        return txt.value;
                    }

                    function sanitizeForDiff(text) {
                        if (!text) return '';
                        return text.replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim();
                    }

                    const rawSelected = decodeHtml(this.getAttribute('data-content') || '');
                    const selectedContent = sanitizeForDiff(rawSelected);
                    const versionLabel = this.getAttribute('data-version-label') || 'v1.0';

                    const prevCard = versionCards[index + 1];
                    const rawOlder = prevCard ? decodeHtml(prevCard.getAttribute('data-content') || '') : '';
                    const olderContent = sanitizeForDiff(rawOlder);

                    let outputHtml = '';

                    if (olderContent && selectedContent && window.HtmlDiff) {
                        outputHtml = HtmlDiff.execute(olderContent, selectedContent);
                    } else if (olderContent && !selectedContent) {
                        outputHtml = `<del class="diffdel" style="background-color: #f8d7da !important; color: #721c24 !important; text-decoration: line-through !important; padding: 2px 4px !important; border-radius: 3px !important; font-weight: bold !important;">${olderContent}</del>`;
                    } else if (selectedContent) {
                        outputHtml = `<ins class="diffins" style="background-color: #d4edda !important; color: #155724 !important; text-decoration: underline !important; padding: 2px 4px !important; border-radius: 3px !important; font-weight: bold !important;">${selectedContent}</ins>`;
                    } else {
                        outputHtml = '<span class="text-gray-400 font-sans italic">No text content recorded for this audit entry.</span>';
                    }

                    const styledOutput = outputHtml
                        .replace(/<ins([^>]*)>/gi, '<ins style="background-color: #d4edda !important; color: #155724 !important; text-decoration: underline !important; padding: 2px 4px !important; border-radius: 3px !important; font-weight: bold !important;">')
                        .replace(/<del([^>]*)>/gi, '<del style="background-color: #f8d7da !important; color: #721c24 !important; text-decoration: line-through !important; padding: 2px 4px !important; border-radius: 3px !important; font-weight: bold !important;">');

                    modalVersionLabel.textContent = versionLabel;
                    diffModalBody.innerHTML = styledOutput;

                    diffModal.classList.remove('hidden');
                    diffModal.classList.add('flex');
                });
            });
        });
    </script>
</x-app-layout>