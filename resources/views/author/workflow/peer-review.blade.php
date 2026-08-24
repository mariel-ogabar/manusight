<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Manuscript Tracking: ') }} {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full" x-data="{ openUploadModal: false }">
    
    <a href="{{ route('dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
        <svg xmlns="[http://www.w3.org/2000/svg](http://www.w3.org/2000/svg)" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
        Back to Dashboard
    </a>

    <div class="space-y-6">

        <!-- ================= AUTHOR TRACKER COMPONENT ================= -->
        <x-author-tracker :manuscript="$manuscript" :viewingStage="$stage ?? null" />
        <!-- ================= END TRACKER ================= -->

        <x-round-tabs :manuscript="$manuscript" :stage="$stage" :round="$round" />

        <!-- Session Alert Message -->
        @if(session('success'))
            <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center space-x-3 text-emerald-800 text-sm font-medium shadow-sm">
                <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @php
            $currentRound = $currentRound ?? ($manuscript->current_round ?? 1);
            $round = $round ?? $currentRound;

            $latestRevisionFeedback = $manuscript->feedbacks
                ->where('role_type', 'eic')
                ->where('round', $round)
                ->whereIn('recommendation', ['minor_revision', 'major_revision', 'accept', 'decline', 'reject']) 
                ->sortByDesc('created_at')
                ->first();

            if (!$latestRevisionFeedback) {
                $latestRevisionFeedback = $manuscript->feedbacks
                    ->where('role_type', 'eic')
                    ->where('round', $round)
                    ->sortByDesc('created_at')
                    ->first();
            }

            $hasSubmittedRevision = isset($revisionFiles) && $revisionFiles->count() > 0;
            $revisionTypeLabel = $latestRevisionFeedback ? str_replace('_', ' ', $latestRevisionFeedback->recommendation) : 'Revision';
            
            $isRevisionStage = ($manuscript->stage === 'revision') || ($latestRevisionFeedback && in_array($latestRevisionFeedback->recommendation, ['minor_revision', 'major_revision']));
            $isAccepted = ($latestRevisionFeedback && $latestRevisionFeedback->recommendation === 'accept');

            // I-filter ang EIC Decisions batay sa round
            $eicDecisions = $manuscript->feedbacks
                ->where('role_type', 'eic')
                ->where('stage', 'final_editorial_decision')
                ->where('round', $round)
                ->sortByDesc('created_at');

            // I-filter ang Reviewer Reports batay sa round
            $roundReviews = $manuscript->reviews->where('round', $round);
        @endphp

        <!-- Status / Notice Banner -->
        @if($isAccepted)
            <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center justify-between text-emerald-800 text-sm font-medium shadow-sm">
                <div class="flex items-center space-x-3">
                    <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Congratulations! Your manuscript has been <strong>ACCEPTED</strong>. Please see the editorial decisions below.</span>
                </div>
            </div>
        @elseif($isRevisionStage)
            <div class="p-4 bg-orange-50 border border-orange-200 rounded-xl flex items-center justify-between text-orange-800 text-sm font-medium shadow-sm">
                <div class="flex items-center space-x-3">
                    <svg class="w-5 h-5 text-orange-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>A <strong class="uppercase">{{ $revisionTypeLabel }}</strong> has been requested for your manuscript. Please review the editorial decision and feedback below, then submit your revised documents.</span>
                </div>
            </div>
        @else
            <div class="p-4 bg-purple-50 border border-purple-200 rounded-xl flex items-center space-x-3 text-purple-800 text-sm font-medium shadow-sm">
                <svg class="w-5 h-5 text-purple-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                <span>Your manuscript is currently undergoing <strong>Review</strong> by our assigned expert reviewers. Please wait for their evaluation feedback.</span>
            </div>
        @endif

        <!-- Main Content Container -->
        <div class="space-y-6">
            
            <!-- 1. FILES FOR REVIEW -->
            <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 border border-gray-100">
                <div class="border-b pb-3">
                    <h3 class="text-lg font-bold text-gray-900">Files for Review</h3>
                    <p class="text-xs text-gray-500">The specific files evaluated during peer review</p>
                </div>

                <div class="space-y-3">
                    @forelse($manuscript->files->where('is_selected', true)->where('round_assigned', $round) as $file)
                        <div class="p-4 border border-gray-200 rounded-xl flex items-center justify-between bg-gray-50/50 hover:bg-gray-50 transition">
                            <div class="flex items-center space-x-3">
                                <div class="text-blue-600 bg-blue-50 p-2.5 rounded-lg">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                </div>
                                <div>
                                    <div class="flex items-center space-x-2">
                                        <span class="font-semibold text-gray-900 text-sm">{{ $file->original_name ?: basename($file->file_path) }}</span>
                                        <span class="px-2 py-0.5 text-[10px] font-bold bg-blue-100 text-blue-800 rounded uppercase">{{ str_replace('_', ' ', $file->file_type) }}</span>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-0.5">
                                        📅 Uploaded: {{ $file->created_at->format('n/j/Y') }} &nbsp;|&nbsp; v{{ $file->version ?? 1 }}
                                    </p>
                                </div>
                            </div>
                            <div>
                                <a href="{{ Storage::url($file->file_path) }}" target="_blank" class="inline-flex items-center space-x-1 text-indigo-600 hover:text-indigo-900 font-semibold bg-indigo-50 hover:bg-indigo-100 px-3 py-2 rounded-lg text-xs transition">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    Download
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-lg border border-dashed">
                            No files found for review.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- 2. REVISION FILES SECTION (Lilitaw na anuman ang stage) -->
            <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 border border-gray-100">
                <div class="border-b pb-3 flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">Revision Files</h3>
                        <p class="text-xs text-gray-500">List of all revised files submitted for this manuscript</p>
                    </div>
                    
                    <!-- Lilitaw lamang ang upload button kung HINDI PA accepted -->
                    @if(!$isAccepted && $manuscript->stage !== 'production')
                        <button @click="openUploadModal = true" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md transition flex items-center space-x-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>Upload New Revision</span>
                        </button>
                    @endif
                </div>

                <div class="space-y-3">
                    @forelse($revisionFiles as $revFile)
                        <div class="p-4 border border-gray-200 rounded-xl flex items-center justify-between bg-gray-50/50 hover:bg-gray-50 transition">
                            <div class="flex items-center space-x-3">
                                <div class="text-orange-600 bg-orange-50 p-2.5 rounded-lg">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                </div>
                                <div>
                                    <div class="flex items-center space-x-2">
                                        <span class="font-semibold text-gray-900 text-sm">{{ $revFile->original_name ?: basename($revFile->file_path) }}</span>
                                        <span class="px-2 py-0.5 text-[10px] font-bold bg-orange-100 text-orange-800 rounded uppercase">
                                            {{ str_replace('_', ' ', $revFile->file_type) }} (v{{ $revFile->version }})
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-0.5">
                                        📅 Uploaded: {{ $revFile->created_at->format('n/j/Y') }}
                                    </p>
                                </div>
                            </div>
                            <div>
                                <a href="{{ Storage::url($revFile->file_path) }}" target="_blank" class="inline-flex items-center space-x-1 text-indigo-600 hover:text-indigo-900 font-semibold bg-indigo-50 hover:bg-indigo-100 px-3 py-2 rounded-lg text-xs transition">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    Download
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-sm text-gray-500 bg-gray-50 rounded-xl border border-dashed border-gray-200">
                            <p class="font-medium text-gray-600">No revision files submitted yet.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- 3. EIC'S DECISION HISTORY -->
            @php
                $eicDecisions = $manuscript->feedbacks
                    ->where('role_type', 'eic')
                    ->where('stage', 'final_editorial_decision')
                    ->where('round', $round)
                    ->sortByDesc('created_at');
            @endphp

            @if($eicDecisions->count() > 0)
                <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 border border-gray-100">
                    <div class="border-b pb-3">
                        <h3 class="text-lg font-bold text-gray-900">EIC's Decision History</h3>
                        <p class="text-xs text-gray-500">History of final editorial decisions and revision requests made for this manuscript.</p>
                    </div>

                    <div class="space-y-4">
                        @forelse($eicDecisions as $eicFeedback)
                            @php
                                $decType = str_replace('_', ' ', $eicFeedback->recommendation);
                            @endphp
                            <div class="p-4 border rounded-xl bg-purple-50/30 border-purple-100 space-y-3">
                                <div class="flex justify-between items-center border-b border-purple-100 pb-2">
                                    <span class="px-3 py-1 text-[11px] font-extrabold uppercase rounded-md bg-purple-100 text-purple-800">
                                        {{ $decType }}
                                    </span>
                                    <span class="text-xs font-semibold text-gray-500 flex items-center">
                                        <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        {{ \Carbon\Carbon::parse($eicFeedback->created_at)->format('M d, Y - h:i A') }}
                                    </span>
                                </div>

                                @if(!empty(trim($eicFeedback->remarks)))
                                    <div>
                                        <span class="text-xs font-bold text-gray-500 uppercase">Notes / Decision Letter:</span>
                                        <p class="text-sm text-gray-800 mt-1 bg-white p-3 rounded-lg border border-gray-200 whitespace-pre-line">{{ $eicFeedback->remarks }}</p>
                                    </div>
                                @endif

                                @if($eicFeedback->deadline)
                                    <div>
                                        <span class="text-xs font-bold text-red-600 uppercase">Deadline:</span>
                                        <span class="text-xs font-semibold text-red-700 ml-1">{{ \Carbon\Carbon::parse($eicFeedback->deadline)->format('F d, Y') }}</span>
                                    </div>
                                @endif

                                @if($eicFeedback->file_path)
                                    @php
                                        $decodedData = json_decode($eicFeedback->file_path, true);
                                        $fileItems = is_array($decodedData) ? $decodedData : [$eicFeedback->file_path];
                                        
                                        // Suriin kung ang laman ay mga ID (numeric) para sa production files
                                        $isIdList = !empty($fileItems) && ctype_digit((string)$fileItems[0]);
                                    @endphp

                                    {{-- Kung hindi ito ID list (ibig sabihin ay tunay na file path mula sa revision), saka lamang ilalabas --}}
                                    @if(!$isIdList)
                                        <div class="pt-2 border-t border-purple-100">
                                            <span class="text-xs font-bold text-gray-500 uppercase block mb-1">Attached Files:</span>
                                            <div class="flex flex-wrap gap-2">
                                                @foreach($fileItems as $path)
                                                    <a href="{{ Storage::url($path) }}" target="_blank" class="inline-flex items-center space-x-1 text-xs font-semibold text-indigo-600 hover:underline bg-white border px-2.5 py-1 rounded-md shadow-sm">
                                                        <span>📄 {{ basename($path) }}</span>
                                                    </a>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="bg-white p-6 shadow sm:rounded-lg space-y-3 border border-gray-100">
                    <div class="border-b pb-3">
                        <h3 class="text-lg font-bold text-gray-900">EIC's Decision History</h3>
                        <p class="text-xs text-gray-500">History of final editorial decisions</p>
                    </div>
                    <div class="p-6 text-center text-sm text-gray-500 bg-gray-50 rounded-xl border border-dashed border-gray-200">
                        ⏳ No final decisions or revision requests issued by EIC yet.
                    </div>
                </div>
            @endif

            <!-- 3. REVIEWER REPORTS -->
            @if($manuscript->reviews && $manuscript->reviews->count() > 0)
                <div class="bg-white p-6 shadow sm:rounded-lg space-y-4 border border-gray-100">
                    <div class="border-b pb-3">
                        <h3 class="text-lg font-bold text-gray-900">Reviewer Reports</h3>
                        <p class="text-xs text-gray-500">Evaluations and feedback submitted by reviewers</p>
                    </div>
                    
                    <div class="space-y-3">
                        @forelse($roundReviews as $index => $review)
                            @php
                                $reviewType = $review->pivot->review_type ?? 'Single Blind Review'; 
                                $reviewerName = in_array($reviewType, ['Single Blind Review', 'Double Blind Review']) ? 'Reviewer ' . ($index + 1) : ($review->reviewer->name ?? 'Reviewer');
                                
                                $targetFile = $manuscript->files->where('round_assigned', $round)->first() ?? $manuscript->files->first();
                            @endphp
                            
                            <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                                <div class="bg-gray-50/80 px-4 py-3 border-b border-gray-200 flex justify-between items-center">
                                    <div class="flex items-center space-x-3">
                                        <span class="font-bold text-gray-900">{{ $reviewerName }}</span>
                                        
                                        <!-- BUTTON PARA SA PARTIKULAR NA REVIEWER ANNOTATIONS -->
                                        @if($targetFile && $manuscript->feedbacks->where('role_type', 'eic')->where('round', $round)->isNotEmpty())
                                            <a href="{{ route('manuscripts.annotate', [$manuscript->id, $targetFile->id]) }}?reviewer_id={{ $review->reviewer_id }}" class="inline-flex items-center space-x-1 text-[11px] font-bold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 px-2.5 py-1 rounded-lg transition">
                                                <span>🔍 View Reviewer's Annotations</span>
                                            </a>
                                        @endif
                                    </div>

                                    <span class="text-[10px] bg-white px-2 py-0.5 rounded border font-semibold text-gray-500 uppercase tracking-wide">{{ $reviewType }}</span>
                                </div>
                                <div class="p-4 space-y-2">
                                    <h5 class="text-[#1E293B] font-bold text-sm">Comments to Author</h5>
                                    <p class="text-sm text-gray-700 whitespace-pre-line leading-relaxed">{{ $review->comments_to_author_and_editor ?: 'No comments provided for the author.' }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- ================= MODAL PARA SA PAG-UPLOAD NG REVISION ================= -->
    <div x-show="openUploadModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900 bg-opacity-50 flex items-center justify-center p-4">
        <div @click.away="openUploadModal = false" x-data="revisionUpload()" class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl space-y-6 relative">
            
            <div class="flex justify-between items-center border-b pb-4">
                <h3 class="text-xl font-bold text-gray-900">Submit Manuscript Revision</h3>
                <button @click="openUploadModal = false" class="text-gray-400 hover:text-gray-600 text-xl font-bold">✕</button>
            </div>

            <form action="{{ route('author.manuscripts.upload-revision', $manuscript) }}" method="POST" enctype="multipart/form-data" class="space-y-4" onsubmit="return confirm('Are you sure you want to submit this revision? This action is final.');">
                @csrf

                <!-- File Type and File Input Row -->
                <div class="p-4 bg-gray-50 rounded-xl border border-gray-200 grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">File Type *</label>
                        <select x-model="selectedType" class="w-full rounded-xl border-gray-300 shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="">-- Select File Type --</option>
                            <option value="manuscript">Manuscript</option>
                            <option value="supplementary">Supplementary File</option>
                            <option value="cover_letter">Cover Letter / Response Letter</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Choose File *</label>
                        <div class="flex space-x-2">
                            <input type="file" x-ref="fileInput" class="w-full text-xs text-gray-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-gray-200 file:text-gray-700 cursor-pointer">
                            <button type="button" @click="addFile()" class="px-4 py-2 bg-gray-800 text-white rounded-xl text-xs font-bold hover:bg-gray-700 transition">
                                Add
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Queue Table -->
                <div class="overflow-x-auto border border-gray-200 rounded-xl">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                            <tr>
                                <th class="px-4 py-3 text-left">#</th>
                                <th class="px-4 py-3 text-left">File Name</th>
                                <th class="px-4 py-3 text-left">Type</th>
                                <th class="px-4 py-3 text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            <template x-for="(item, index) in filesList" :key="index">
                                <tr>
                                    <td class="px-4 py-3 text-gray-500" x-text="index + 1"></td>
                                    <td class="px-4 py-3 font-medium text-gray-900" x-text="item.file.name"></td>
                                    <td class="px-4 py-3 text-gray-600 uppercase text-xs font-bold" x-text="item.file_type"></td>
                                    <td class="px-4 py-3 text-center">
                                        <button type="button" @click="removeFile(index)" class="text-red-500 hover:text-red-700 font-bold">✕</button>
                                    </td>
                                </tr>
                            </template>
                            <template x-if="filesList.length === 0">
                                <tr>
                                    <td colspan="4" class="px-4 py-6 text-center text-gray-400 text-xs">
                                        No files added to the queue yet.
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <!-- Optional Message to Editor -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Message to Editor / Response Letter (Optional)</label>
                    <textarea name="author_message" rows="3" class="w-full rounded-xl border-gray-300 shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500" placeholder="Briefly outline changes made..."></textarea>
                </div>

                <!-- Hidden container for actual form file mapping -->
                <div style="display:none;" x-ref="realInputs"></div>

                <div class="flex justify-end space-x-3 pt-4 border-t">
                    <button type="button" @click="openUploadModal = false" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-xl text-sm font-bold hover:bg-gray-300 transition">Cancel</button>
                    <button type="submit" :disabled="filesList.length === 0" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white rounded-xl text-sm font-bold shadow transition">
                        Submit Revision
                    </button>
                </div>
            </form>

        </div>
    </div>

</div>

    <script>
        function revisionUpload() {
            return {
                selectedType: '',
                filesList: [],
                addFile() {
                    const fileInput = this.$refs.fileInput;
                    if (!this.selectedType) {
                        alert('Please select a file type first.');
                        return;
                    }
                    if (fileInput.files.length === 0) {
                        alert('Please choose a file to upload.');
                        return;
                    }

                    const file = fileInput.files[0];
                    this.filesList.push({
                        file: file,
                        file_type: this.selectedType
                    });

                    this.syncFilesToForm();
                    fileInput.value = '';
                    this.selectedType = '';
                },
                removeFile(index) {
                    this.filesList.splice(index, 1);
                    this.syncFilesToForm();
                },
                syncFilesToForm() {
                    const container = this.$refs.realInputs;
                    container.innerHTML = '';
                    
                    this.filesList.forEach((item, index) => {
                        const dt = new DataTransfer();
                        dt.items.add(item.file);

                        const inputType = document.createElement('input');
                        inputType.type = 'hidden';
                        inputType.name = `files[${index}][file_type]`;
                        inputType.value = item.file_type;
                        container.appendChild(inputType);

                        const inputFile = document.createElement('input');
                        inputFile.type = 'file';
                        inputFile.name = `files[${index}][file]`;
                        inputFile.files = dt.files;
                        container.appendChild(inputFile);
                    });
                }
            }
        }
    </script>
</x-app-layout>