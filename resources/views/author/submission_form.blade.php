<x-app-layout>
    @if ($errors->any())
    <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-4 text-xs text-red-700">
        <p class="font-bold">There was an error with your submission:</p>
        <ul class="list-disc pl-5 mt-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    @php
        $user = auth()->user();
        $authorProfile = $user ? $user->authorProfile : null;
        $journals = \App\Models\Journal::with('subjectAreas')->where('is_active', true)->get();

        $selectedJournalId = request()->query('journal');
        $selectedJournal = $selectedJournalId ? $journals->firstWhere('id', $selectedJournalId) : null;
        
        $allSubjectAreas = $selectedJournal ? $selectedJournal->subjectAreas : \App\Models\SubjectArea::all();
    @endphp

    <div class="py-6 px-4 sm:px-6 max-w-4xl mx-auto w-full font-sans text-sm">
        
        <div id="formContainer">
            <a href="{{ route('dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Back to Dashboard
            </a>

            <div class="mb-6">
                <h1 class="text-2xl font-bold text-[#11244E]">Submit New Manuscript</h1>
                <p class="text-gray-500 mt-0.5 text-xs">Complete all steps to submit your manuscript for review.</p>
            </div>

            <div class="flex items-center justify-between max-w-3xl mx-auto py-2 mb-8">
                <div class="flex flex-col items-center step-indicator active" data-step="1">
                    <div class="w-8 h-8 rounded-full border border-[#11244E] text-[#11244E] bg-white shadow-xs font-semibold flex items-center justify-center text-xs step-circle transition-colors">1</div>
                    <span class="text-[11px] font-bold text-[#11244E] text-center max-w-[80px] leading-tight mt-1.5 step-text">Guide</span>
                </div>
                
                <div class="flex-1 h-[1px] bg-gray-200 mx-3 -mt-5 step-line"></div>

                <div class="flex flex-col items-center step-indicator" data-step="2">
                    <div class="w-8 h-8 rounded-full border border-gray-300 text-gray-400 bg-white font-semibold flex items-center justify-center text-xs step-circle transition-colors">2</div>
                    <span class="text-[11px] font-medium text-gray-400 text-center max-w-[80px] leading-tight mt-1.5 step-text">Details</span>
                </div>

                <div class="flex-1 h-[1px] bg-gray-200 mx-3 -mt-5 step-line"></div>

                <div class="flex flex-col items-center step-indicator" data-step="3">
                    <div class="w-8 h-8 rounded-full border border-gray-300 text-gray-400 bg-white font-semibold flex items-center justify-center text-xs step-circle transition-colors">3</div>
                    <span class="text-[11px] font-medium text-gray-400 text-center max-w-[80px] leading-tight mt-1.5 step-text">Author</span>
                </div>

                <div class="flex-1 h-[1px] bg-gray-200 mx-3 -mt-5 step-line"></div>

                <div class="flex flex-col items-center step-indicator" data-step="4">
                    <div class="w-8 h-8 rounded-full border border-gray-300 text-gray-400 bg-white font-semibold flex items-center justify-center text-xs step-circle transition-colors">4</div>
                    <span class="text-[11px] font-medium text-gray-400 text-center max-w-[80px] leading-tight mt-1.5 step-text">Co-Authors</span>
                </div>

                <div class="flex-1 h-[1px] bg-gray-200 mx-3 -mt-5 step-line"></div>

                <div class="flex flex-col items-center step-indicator" data-step="5">
                    <div class="w-8 h-8 rounded-full border border-gray-300 text-gray-400 bg-white font-semibold flex items-center justify-center text-xs step-circle transition-colors">5</div>
                    <span class="text-[11px] font-medium text-gray-400 text-center max-w-[80px] leading-tight mt-1.5 step-text">Files</span>
                </div>

                <div class="flex-1 h-[1px] bg-gray-200 mx-3 -mt-5 step-line"></div>

                <div class="flex flex-col items-center step-indicator" data-step="6">
                    <div class="w-8 h-8 rounded-full border border-gray-300 text-gray-400 bg-white font-semibold flex items-center justify-center text-xs step-circle transition-colors">6</div>
                    <span class="text-[11px] font-medium text-gray-400 text-center max-w-[80px] leading-tight mt-1.5 step-text">Agreement</span>
                </div>
            </div>

            <form action="{{ route('manuscripts.store') }}" method="POST" enctype="multipart/form-data" id="submitManuscriptForm">
                @csrf

                <div class="form-step active" id="step-1">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-4">
                        <div class="flex items-center gap-3 pb-3">
                            <div class="text-[#11244E] flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 stroke-[2.25]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-gray-900">Unified Submission Guide</h2>
                                <p class="text-xs text-gray-500">Everything you need to know before submitting.</p>
                            </div>
                        </div>

                        <div class="space-y-4 text-gray-600 text-xs">
                            <div class="flex gap-3">
                                <div class="w-6 h-6 rounded-full bg-[#11244E] text-white flex items-center justify-center font-bold text-[10px] flex-shrink-0 mt-0.5">1</div>
                                <div>
                                    <h4 class="font-bold text-gray-900 mb-0.5">IMRAD Structure</h4>
                                    <p class="leading-relaxed text-gray-600">Your manuscript must follow the IMRAD format: <strong class="text-gray-900">Introduction</strong> (background and objectives), <strong class="text-gray-900">Methods</strong> (study design and procedures), <strong class="text-gray-900">Results</strong> (findings with data), and <strong class="text-gray-900">Discussion</strong> (interpretation and conclusions). Ensure each section is clearly labeled and logically developed.</p>
                                </div>
                            </div>
                            <div class="flex gap-3">
                                <div class="w-6 h-6 rounded-full bg-[#11244E] text-white flex items-center justify-center font-bold text-[10px] flex-shrink-0 mt-0.5">2</div>
                                <div>
                                    <h4 class="font-bold text-gray-900 mb-0.5">Formatting Requirements</h4>
                                    <ul class="list-disc pl-4 space-y-0.5">
                                        <li>Font: Times New Roman, 12pt, double-spaced</li>
                                        <li>Margins: 1 inch on all sides</li>
                                        <li>Abstract: 150–250 words</li>
                                        <li>Keywords: 3–5 terms, comma-separated</li>
                                        <li>Page numbers on all pages (bottom center)</li>
                                    </ul>
                                </div>
                            </div>
                            <div class="flex gap-3">
                                <div class="w-6 h-6 rounded-full bg-[#11244E] text-white flex items-center justify-center font-bold text-[10px] flex-shrink-0 mt-0.5">3</div>
                                <div>
                                    <h4 class="font-bold text-gray-900 mb-0.5">Referencing Style</h4>
                                    <p class="leading-relaxed text-gray-600">Use <strong class="text-gray-900">APA 7th Edition</strong> for all citations and references. In-text citations must match the reference list. Include DOI links where available. Avoid citation of retracted works.</p>
                                </div>
                            </div>
                            <div class="flex gap-3">
                                <div class="w-6 h-6 rounded-full bg-[#11244E] text-white flex items-center justify-center font-bold text-[10px] flex-shrink-0 mt-0.5">4</div>
                                <div>
                                    <h4 class="font-bold text-gray-900 mb-0.5">Required Files</h4>
                                    <ul class="list-disc pl-4 space-y-0.5">
                                        <li><strong class="text-gray-900">Manuscript File</strong> — IMRAD-formatted, .DOC or .DOCX, max 10 MB</li>
                                        <li><strong class="text-gray-900">Cover Letter</strong> (optional) — brief summary and intent, .DOC/.DOCX/.PDF, max 10 MB</li>
                                        <li><strong class="text-gray-900">Supplementary Files</strong> (optional) — raw data, figures, or appendices, max 10 MB</li>
                                    </ul>
                                </div>
                            </div>
                            <div class="flex gap-3">
                                <div class="w-6 h-6 rounded-full bg-[#11244E] text-white flex items-center justify-center font-bold text-[10px] flex-shrink-0 mt-0.5">5</div>
                                <div>
                                    <h4 class="font-bold text-gray-900 mb-0.5">Plagiarism Policy</h4>
                                    <p class="leading-relaxed text-gray-600">All submitted manuscripts are screened for originality. A similarity index of <strong class="text-gray-900">20% or below</strong> is acceptable. Manuscripts exceeding this threshold will be returned to the author before peer review. Self-plagiarism and redundant publication are strictly prohibited.</p>
                                </div>
                            </div>
                            <div class="flex gap-3">
                                <div class="w-6 h-6 rounded-full bg-[#11244E] text-white flex items-center justify-center font-bold text-[10px] flex-shrink-0 mt-0.5">6</div>
                                <div>
                                    <h4 class="font-bold text-gray-900 mb-0.5">Review Process</h4>
                                    <p class="leading-relaxed text-gray-600">Submitted manuscripts undergo a <strong class="text-gray-900">double-blind peer review</strong>. Authors and reviewers remain anonymous throughout. The process includes initial editorial screening, external peer review, and final editorial decision. Expected turnaround is 4–8 weeks from submission.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-between mt-5">
                        <a href="{{ route('dashboard') }}" class="px-5 py-2 border border-gray-300 text-gray-700 rounded-lg text-xs font-medium hover:bg-gray-50 transition">Cancel</a>
                        <button type="button" class="next-btn px-5 py-2 bg-[#11244E] text-white rounded-lg text-xs font-semibold hover:bg-[#1E386B] transition shadow-sm flex items-center gap-1.5">
                            Next Step <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                        </button>
                    </div>
                </div>

                <div class="form-step hidden" id="step-2">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <div class="flex items-center gap-3 pb-3 mb-4">
                            <div class="text-[#11244E] flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 stroke-[2.25]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-gray-900">Manuscript Details</h2>
                                <p class="text-xs text-gray-500">Provide the core information of your manuscript.</p>
                            </div>
                        </div>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Target Journal (optional)</label>
                                <select name="journal_id" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-[#11244E] outline-none bg-white">
                                    <option value="" selected>Select a journal to submit to...</option>
                                    @foreach($journals as $journal)
                                        <option value="{{ $journal->id }}" @selected(old('journal_id', $selectedJournalId) == $journal->id)>
                                            {{ $journal->title }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Title <span class="text-red-500">*</span></label>
                                <input type="text" name="title" placeholder="Enter the full title of your manuscript" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-[#11244E] outline-none transition" required>
                            </div>
                            
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Subtitle (optional)</label>
                                <input type="text" name="subtitle" placeholder="Enter a subtitle if applicable" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-[#11244E] outline-none transition">
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Abstract <span class="text-red-500">*</span></label>
                                <textarea name="abstract" rows="3" placeholder="Provide a concise abstract (150-250 words)" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-[#11244E] outline-none transition resize-none" required></textarea>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">AI Declaration Statement <span class="text-red-500">*</span></label>
                                <textarea name="ai_declaration" rows="3" placeholder="Describe any AI-assisted tools used in preparing this manuscript (e.g. grammar/editing), or state that none were used." class="w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-[#11244E] outline-none transition resize-none" required></textarea>
                                <p class="text-[11px] text-gray-500 mt-1">Required for every submission — describe AI-assisted tools used, or state that none were used.</p>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Acknowledgement <span class="text-gray-400 font-normal">(optional)</span></label>
                                <textarea name="acknowledgement" rows="3" placeholder="Acknowledge funding sources, contributors, or institutional support, if any." class="w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-[#11244E] outline-none transition resize-none"></textarea>
                                <p class="text-[11px] text-gray-500 mt-1">Optional — leave blank if there's nothing to acknowledge.</p>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Subject Area <span class="text-red-500">*</span></label>
                                <select name="subject_area_id" id="subjectAreaSelect" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-[#11244E] outline-none bg-white" required>
                                    <option value="" disabled selected>Select subject area...</option>
                                    @foreach($allSubjectAreas as $area)
                                        <option value="{{ $area->id }}">{{ $area->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Keywords <span class="text-red-500">*</span></label>
                                <div class="flex flex-wrap gap-1.5 mb-2" id="keywordContainer"></div>
                                <div class="flex gap-2">
                                    <input type="text" id="keywordInput" placeholder="Type keyword and press Enter" class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-[#11244E] outline-none">
                                    <button type="button" id="addKeywordBtn" class="border border-dashed border-[#11244E] text-[#11244E] hover:bg-blue-50 px-3 py-2 rounded-lg text-xs font-semibold transition flex items-center gap-1">
                                        + Add Keyword
                                    </button>
                                </div>
                                <p class="text-[11px] text-gray-500 mt-1">Provide 3-5 keywords.</p>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">No. of Pages <span class="text-red-500">*</span></label>
                                <input type="number" name="page_count" placeholder="e.g. 12" min="1" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-[#11244E] outline-none transition" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex justify-between mt-5">
                        <button type="button" class="prev-btn px-5 py-2 border border-gray-300 text-gray-700 rounded-lg text-xs font-medium hover:bg-gray-50 transition">Previous</button>
                        <button type="button" class="next-btn px-5 py-2 bg-[#11244E] text-white rounded-lg text-xs font-semibold hover:bg-[#1E386B] transition shadow-sm flex items-center gap-1.5">
                            Next Step <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                        </button>
                    </div>
                </div>

                <div class="form-step hidden" id="step-3">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <div class="flex items-center gap-3 pb-3 mb-5">
                            <div class="text-[#11244E] flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 stroke-[2.25]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-gray-900">Author Information</h2>
                                <p class="text-xs text-gray-500">Your profile details are pulled automatically from your account settings.</p>
                            </div>
                        </div>
                        
                        <div class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                                <div class="sm:col-span-5">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">First Name</label>
                                    <input type="text" value="{{ optional($user)->first_name }}" class="w-full border border-gray-300 bg-gray-50 text-gray-500 rounded-lg px-3 py-2 text-xs outline-none cursor-not-allowed" readonly>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">M.I.</label>
                                    <input type="text" value="{{ optional($user)->middle_initial }}" class="w-full border border-gray-300 bg-gray-50 text-gray-500 rounded-lg px-3 py-2 text-xs outline-none cursor-not-allowed" readonly>
                                </div>
                                <div class="sm:col-span-5">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Last Name</label>
                                    <input type="text" value="{{ optional($user)->last_name }}" class="w-full border border-gray-300 bg-gray-50 text-gray-500 rounded-lg px-3 py-2 text-xs outline-none cursor-not-allowed" readonly>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Email Address</label>
                                    <input type="email" value="{{ optional($user)->email }}" class="w-full border border-gray-300 bg-gray-50 text-gray-500 rounded-lg px-3 py-2 text-xs outline-none cursor-not-allowed" readonly>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Contact Number</label>
                                    <input type="tel" value="{{ optional($authorProfile)->contact_no ?? '' }}" class="w-full border border-gray-300 bg-gray-50 text-gray-500 rounded-lg px-3 py-2 text-xs outline-none cursor-not-allowed" readonly>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Author Biography</label>
                                <textarea rows="3" class="w-full border border-gray-300 bg-gray-50 text-gray-500 rounded-lg px-3 py-2 text-xs outline-none resize-none cursor-not-allowed" readonly>{{ optional($authorProfile)->biography ?? optional($user)->biography }}</textarea>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">ORCID ID</label>
                                <input type="text" value="{{ optional($authorProfile)->orcid_id ?? '' }}" class="w-full border border-gray-300 bg-gray-50 text-gray-500 rounded-lg px-3 py-2 text-xs outline-none cursor-not-allowed" readonly>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Address</label>
                                <input type="text" value="{{ optional($authorProfile)->address ?? optional($user)->address }}" class="w-full border border-gray-300 bg-gray-50 text-gray-500 rounded-lg px-3 py-2 text-xs outline-none cursor-not-allowed" readonly>
                            </div>

                            <div class="pt-2 border-t border-gray-100">
                                <label class="flex items-start gap-2.5 cursor-pointer">
                                    <input type="radio" name="corresponding_author" value="primary"
                                        class="corresponding-author-radio mt-0.5 w-4 h-4 text-[#11244E] border-gray-300 focus:ring-[#11244E]"
                                        checked>
                                    <span class="text-xs text-gray-700">
                                        <span class="font-semibold">This is the corresponding author.</span>
                                        <span class="block text-[11px] text-gray-500 mt-0.5">Reprint requests and post-publication correspondence go here by default. Uncheck by selecting a co-author instead, in the next step.</span>
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-between mt-5">
                        <button type="button" class="prev-btn px-5 py-2 border border-gray-300 text-gray-700 rounded-lg text-xs font-medium hover:bg-gray-50 transition">Previous</button>
                        <button type="button" class="next-btn px-5 py-2 bg-[#11244E] text-white rounded-lg text-xs font-semibold hover:bg-[#1E386B] transition shadow-sm flex items-center gap-1.5">
                            Next Step <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                        </button>
                    </div>
                </div>

                <div class="form-step hidden" id="step-4">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <div class="flex items-center justify-between pb-3 mb-4">
                            <div class="flex items-center gap-3">
                                <div class="text-[#11244E] flex items-center justify-center">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 stroke-[2.25]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                                </div>
                                <div>
                                    <h2 class="text-base font-bold text-gray-900">Co-Authors</h2>
                                    <p class="text-xs text-gray-500 mt-0.5">Add co-authors in the order they should appear in the publication.</p>
                                </div>
                            </div>
                            <button type="button" id="addCoAuthorBtn" class="text-[#11244E] font-semibold text-xs hover:underline flex items-center gap-1">
                                + Add Co-Author
                            </button>
                        </div>
                        
                        <div id="coAuthorsContainer" class="space-y-4">
                            <div class="co-author-block border border-gray-100 bg-gray-50/50 p-4 rounded-xl relative">
                                <h4 class="text-xs font-bold text-gray-700 mb-3">Co-Author 1</h4>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                                    <input type="text" name="co_authors[0][name]" placeholder="Full name" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-[#11244E] outline-none">
                                    <input type="email" name="co_authors[0][email]" placeholder="Email address (e.g. name@domain.com)" class="coauthor-email-input w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-[#11244E] outline-none">
                                </div>
                                <div class="mb-3">
                                    <input type="text" name="co_authors[0][affiliation]" placeholder="Institutional affiliation" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-[#11244E] outline-none">
                                </div>
                                <div class="mb-3">
                                    <label class="block text-[11px] font-medium text-gray-500 mb-1">Contribution Role (optional)</label>
                                    <select name="co_authors[0][role]" class="role-select w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-[#11244E] outline-none bg-white">
                                        <option value="" disabled selected>Select role...</option>
                                        <option value="Adviser">Adviser</option>
                                        <option value="Not Adviser">Not Adviser</option>
                                    </select>
                                </div>
                                <div class="doi-container hidden mt-3 pt-3 border-t border-gray-200">
                                    <label class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider mb-1">Adviser DOI Link</label>
                                    <input type="text" name="co_authors[0][doi_link]" value="https://doi.org/" placeholder="https://doi.org/10.xxxx/xxxxx" class="coauthor-doi-input w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-[#11244E] outline-none bg-white">
                                </div>
                                <label class="flex items-center gap-2 mt-3 pt-3 border-t border-gray-200 cursor-pointer">
                                    <input type="radio" name="corresponding_author" value="0"
                                        class="corresponding-author-radio w-4 h-4 text-[#11244E] border-gray-300 focus:ring-[#11244E]">
                                    <span class="text-[11px] font-medium text-gray-600">This is the corresponding author</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-between mt-5">
                        <button type="button" class="prev-btn px-5 py-2 border border-gray-300 text-gray-700 rounded-lg text-xs font-medium hover:bg-gray-50 transition">Previous</button>
                        <button type="button" class="next-btn px-5 py-2 bg-[#11244E] text-white rounded-lg text-xs font-semibold hover:bg-[#1E386B] transition shadow-sm flex items-center gap-1.5">
                            Next Step <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                        </button>
                    </div>
                </div>

                <div class="form-step hidden" id="step-5">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <div class="flex items-center gap-3 pb-3 mb-4">
                            <div class="text-[#11244E] flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 stroke-[2.25]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" /></svg>
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-gray-900">File Uploads</h2>
                                <p class="text-xs text-gray-500">Upload your manuscript and supporting files.</p>
                            </div>
                        </div>
                        
                        <div class="space-y-4">
                            <!-- Manuscript File (DOC/DOCX only, 25 MB limit) -->
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1.5">Manuscript File <span class="text-red-500">*</span></label>
                                <div class="file-dropzone border border-dashed border-gray-300 hover:border-black rounded-xl p-5 text-center transition relative overflow-hidden group cursor-pointer" style="border-spacing: 0; border-dasharray: 4 24;" id="dropzone-manuscript">
                                    <input type="file" name="manuscript_file" id="file-manuscript" accept=".doc,.docx" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10 file-input" required>
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-gray-400 group-hover:text-black mx-auto mb-2 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                    </svg>
                                    <p class="text-xs font-medium text-gray-900 mb-0.5 file-name-display">Upload Manuscript File</p>
                                    <p class="text-[11px] text-gray-500 mb-3">DOC or DOCX only &bull; max 25 MB</p>
                                    <span class="bg-[#11244E] text-white px-3 py-1.5 rounded-lg text-xs font-semibold pointer-events-none">Choose File</span>
                                </div>
                                <p id="error-manuscript" class="text-xs text-red-600 font-semibold mt-1.5 hidden"></p>
                            </div>

                            <!-- Cover Letter (DOC, DOCX, PDF — 10 MB limit) -->
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1.5">Cover Letter (optional)</label>
                                <div class="file-dropzone border border-dashed border-gray-300 hover:border-black rounded-xl p-5 text-center transition relative overflow-hidden group cursor-pointer" style="border-spacing: 0; border-dasharray: 4 24;" id="dropzone-cover">
                                    <input type="file" name="cover_letter" id="file-cover" accept=".doc,.docx,.pdf" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10 file-input">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-gray-400 group-hover:text-black mx-auto mb-2 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                    </svg>
                                    <p class="text-xs font-medium text-gray-900 mb-0.5 file-name-display">Upload Cover Letter</p>
                                    <p class="text-[11px] text-gray-500 mb-3">DOC, DOCX, or PDF &bull; max 10 MB</p>
                                    <span class="bg-[#11244E] text-white px-3 py-1.5 rounded-lg text-xs font-semibold pointer-events-none">Choose File</span>
                                </div>
                                <p id="error-cover" class="text-xs text-red-600 font-semibold mt-1.5 hidden"></p>
                            </div>

                            <!-- Supplementary Files (DOC, DOCX, PDF, ZIP — 50 MB limit) -->
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1.5">Supplementary Files (optional)</label>
                                <div class="file-dropzone border border-dashed border-gray-300 hover:border-black rounded-xl p-5 text-center transition relative overflow-hidden group cursor-pointer" style="border-spacing: 0; border-dasharray: 4 24;" id="dropzone-supp">
                                    <input type="file" name="supplementary_file" id="file-supp" accept=".doc,.docx,.pdf,.zip" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10 file-input">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-gray-400 group-hover:text-black mx-auto mb-2 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                    </svg>
                                    <p class="text-xs font-medium text-gray-900 mb-0.5 file-name-display">Upload Supplementary Files</p>
                                    <p class="text-[11px] text-gray-500 mb-3">DOC, DOCX, PDF or ZIP &bull; max 50 MB</p>
                                    <span class="bg-[#11244E] text-white px-3 py-1.5 rounded-lg text-xs font-semibold pointer-events-none">Choose File</span>
                                </div>
                                <p id="error-supp" class="text-xs text-red-600 font-semibold mt-1.5 hidden"></p>
                            </div>

                            <div class="pt-1">
                                <button type="button" id="openGuideModal" class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-800 transition focus:outline-none">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                                    View Complete Submission Guide &gt;
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-between mt-5">
                        <button type="button" class="prev-btn px-5 py-2 border border-gray-300 text-gray-700 rounded-lg text-xs font-medium hover:bg-gray-50 transition">Previous</button>
                        <button type="button" class="next-btn px-5 py-2 bg-[#11244E] text-white rounded-lg text-xs font-semibold hover:bg-[#1E386B] transition shadow-sm flex items-center gap-1.5">
                            Next Step <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                        </button>
                    </div>
                </div>

                <div class="form-step hidden" id="step-6">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <div class="flex items-center gap-3 pb-3 mb-4">
                            <div class="text-[#11244E] flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 stroke-[2.25]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" /></svg>
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-gray-900">Submission Agreement</h2>
                                <p class="text-xs text-gray-500">Please read and accept all agreement items before submitting your manuscript.</p>
                            </div>
                        </div>
                        
                        <div class="border border-gray-200 rounded-xl overflow-hidden mb-4">
                            <div class="divide-y divide-gray-100 text-xs">
                                <label class="flex items-start gap-2.5 p-4 hover:bg-gray-50 cursor-pointer transition">
                                    <input type="checkbox" class="agreement-check mt-0.5 w-4 h-4 text-[#11244E] rounded border-gray-300 focus:ring-[#11244E]">
                                    <span class="text-gray-700 font-medium leading-relaxed">I confirm that all manuscript information provided is accurate and complete.</span>
                                </label>
                                <label class="flex items-start gap-2.5 p-4 hover:bg-gray-50 cursor-pointer transition">
                                    <input type="checkbox" class="agreement-check mt-0.5 w-4 h-4 text-[#11244E] rounded border-gray-300 focus:ring-[#11244E]">
                                    <span class="text-gray-700 font-medium leading-relaxed">I confirm that the manuscript follows the required submission guidelines of this journal.</span>
                                </label>
                                <label class="flex items-start gap-2.5 p-4 hover:bg-gray-50 cursor-pointer transition">
                                    <input type="checkbox" class="agreement-check mt-0.5 w-4 h-4 text-[#11244E] rounded border-gray-300 focus:ring-[#11244E]">
                                    <span class="text-gray-700 font-medium leading-relaxed">I confirm that the uploaded file is the final version of the manuscript.</span>
                                </label>
                                <label class="flex items-start gap-2.5 p-4 hover:bg-gray-50 cursor-pointer transition">
                                    <input type="checkbox" class="agreement-check mt-0.5 w-4 h-4 text-[#11244E] rounded border-gray-300 focus:ring-[#11244E]">
                                    <span class="text-gray-700 font-medium leading-relaxed">I confirm this manuscript is original and unpublished. It is not currently under consideration by any other journal or publication.</span>
                                </label>
                                <label class="flex items-start gap-2.5 p-4 hover:bg-gray-50 cursor-pointer transition">
                                    <input type="checkbox" class="agreement-check mt-0.5 w-4 h-4 text-[#11244E] rounded border-gray-300 focus:ring-[#11244E]">
                                    <span class="text-gray-700 font-medium leading-relaxed">I agree to the copyright terms and conditions. I understand that if accepted, copyright will be transferred to the publisher.</span>
                                </label>
                                <label class="flex items-start gap-2.5 p-4 hover:bg-gray-50 cursor-pointer transition">
                                    <input type="checkbox" class="agreement-check mt-0.5 w-4 h-4 text-[#11244E] rounded border-gray-300 focus:ring-[#11244E]">
                                    <span class="text-gray-700 font-medium leading-relaxed">I consent to the collection and processing of my personal data in accordance with the privacy policy.</span>
                                </label>
                                <label class="flex items-start gap-2.5 p-4 hover:bg-gray-50 cursor-pointer transition">
                                    <input type="checkbox" class="agreement-check mt-0.5 w-4 h-4 text-[#11244E] rounded border-gray-300 focus:ring-[#11244E]">
                                    <span class="text-gray-700 font-medium leading-relaxed">I confirm there are no undisclosed conflicts of interest related to the content of this manuscript.</span>
                                </label>
                                <label class="flex items-start gap-2.5 p-4 hover:bg-gray-50 cursor-pointer transition">
                                    <input type="checkbox" class="agreement-check mt-0.5 w-4 h-4 text-[#11244E] rounded border-gray-300 focus:ring-[#11244E]">
                                    <span class="text-gray-700 font-medium leading-relaxed">I acknowledge the terms and conditions of manuscript submission to this journal.</span>
                                </label>
                                <label class="flex items-start gap-2.5 p-4 hover:bg-gray-50 cursor-pointer transition">
                                    <input type="checkbox" class="agreement-check mt-0.5 w-4 h-4 text-[#11244E] rounded border-gray-300 focus:ring-[#11244E]">
                                    <span class="text-gray-700 font-medium leading-relaxed">I confirm the AI Declaration Statement I provided is accurate and complete.</span>
                                </label>
                            </div>
                        </div>

                        <div class="mt-3 px-1">
                            <label class="inline-flex items-center gap-2.5 cursor-pointer">
                                <input type="checkbox" id="selectAllCheckbox" class="w-4 h-4 text-[#11244E] rounded border-gray-300 focus:ring-[#11244E]">
                                <span class="text-xs font-bold text-[#11244E]">Select All Agreements</span>
                            </label>
                        </div>

                        <div id="agreementStatus" class="bg-yellow-50 border border-yellow-200 text-yellow-700 px-4 py-3 rounded-xl text-xs font-medium flex items-center gap-2.5 mb-4 mt-4 transition-colors">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <span>Please click "Save" to finalize your submission agreement before proceeding.</span>
                        </div>

                        <button type="button" id="saveAgreementBtn" class="w-full py-2.5 bg-[#11244E] text-white rounded-xl text-xs font-bold hover:bg-[#1E386B] transition shadow-sm opacity-50 cursor-not-allowed" disabled>
                            Save
                        </button>
                    </div>

                    <div class="flex justify-between mt-5">
                        <button type="button" class="prev-btn px-5 py-2 border border-gray-300 text-gray-700 rounded-lg text-xs font-medium hover:bg-gray-50 transition">Previous</button>
                        <button type="submit" id="finalSubmitBtn" class="px-5 py-2 bg-[#10B981] text-white rounded-lg text-xs font-bold hover:bg-[#059669] transition shadow-sm flex items-center gap-1.5 opacity-50 cursor-not-allowed" disabled>
                            Submit Manuscript
                        </button>
                    </div>
                </div>

            </form>
        </div>
    </div>

    <!-- UNIFIED SUBMISSION GUIDE MODAL -->
    <div id="guideModal" class="fixed inset-0 z-[99] flex items-center justify-center bg-black/50 backdrop-blur-sm pt-16 pb-4 px-4 overflow-y-auto hidden">
        <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full max-h-[85vh] flex flex-col overflow-hidden animate-fade-in my-auto text-xs">
            
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 flex-shrink-0 bg-white">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-[#11244E] flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                    </div>
                    <div>
                        <h3 class="font-bold text-sm text-[#11244E]">Unified Submission Guide</h3>
                        <p class="text-[10px] text-gray-500">Everything you need to know before submitting</p>
                    </div>
                </div>
                <button type="button" id="closeGuideModal" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg hover:bg-gray-100 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <div class="p-5 overflow-y-auto space-y-4 text-gray-600">
                <div class="flex gap-3">
                    <div class="w-6 h-6 rounded-full bg-[#11244E] text-white flex items-center justify-center font-bold text-[10px] flex-shrink-0 mt-0.5">1</div>
                    <div>
                        <h4 class="font-bold text-gray-900 mb-0.5 text-xs">IMRAD Structure</h4>
                        <p class="leading-relaxed text-[11px]">Your manuscript must follow the IMRAD format: <strong class="text-gray-900">Introduction</strong> (background and objectives), <strong class="text-gray-900">Methods</strong> (study design and procedures), <strong class="text-gray-900">Results</strong> (findings with data), and <strong class="text-gray-900">Discussion</strong> (interpretation and conclusions). Ensure each section is clearly labeled and logically developed.</p>
                    </div>
                </div>
                <div class="flex gap-3">
                    <div class="w-6 h-6 rounded-full bg-[#11244E] text-white flex items-center justify-center font-bold text-[10px] flex-shrink-0 mt-0.5">2</div>
                    <div>
                        <h4 class="font-bold text-gray-900 mb-0.5 text-xs">Formatting Requirements</h4>
                        <ul class="list-disc pl-4 space-y-0.5 text-[11px]">
                            <li>Font: Times New Roman, 12pt, double-spaced</li>
                            <li>Margins: 1 inch on all sides</li>
                            <li>Abstract: 150–250 words</li>
                            <li>Keywords: 3–5 terms, comma-separated</li>
                            <li>Page numbers on all pages (bottom center)</li>
                        </ul>
                    </div>
                </div>
                <div class="flex gap-3">
                    <div class="w-6 h-6 rounded-full bg-[#11244E] text-white flex items-center justify-center font-bold text-[10px] flex-shrink-0 mt-0.5">3</div>
                    <div>
                        <h4 class="font-bold text-gray-900 mb-0.5 text-xs">Referencing Style</h4>
                        <p class="leading-relaxed text-[11px]">Use <strong class="text-gray-900">APA 7th Edition</strong> for all citations and references. In-text citations must match the reference list. Include DOI links where available. Avoid citation of retracted works.</p>
                    </div>
                </div>
                <div class="flex gap-3">
                    <div class="w-6 h-6 rounded-full bg-[#11244E] text-white flex items-center justify-center font-bold text-[10px] flex-shrink-0 mt-0.5">4</div>
                    <div>
                        <h4 class="font-bold text-gray-900 mb-0.5 text-xs">Required Files</h4>
                        <ul class="list-disc pl-4 space-y-0.5 text-[11px]">
                            <li><strong class="text-gray-900">Manuscript File</strong> — IMRAD-formatted, .DOC or .DOCX, max 10 MB</li>
                            <li><strong class="text-gray-900">Cover Letter</strong> (optional) — brief summary and intent, .DOC/.DOCX/.PDF, max 10 MB</li>
                            <li><strong class="text-gray-900">Supplementary Files</strong> (optional) — raw data, figures, or appendices, max 10 MB</li>
                        </ul>
                    </div>
                </div>
                <div class="flex gap-3">
                    <div class="w-6 h-6 rounded-full bg-[#11244E] text-white flex items-center justify-center font-bold text-[10px] flex-shrink-0 mt-0.5">5</div>
                    <div>
                        <h4 class="font-bold text-gray-900 mb-0.5 text-xs">Plagiarism Policy</h4>
                        <p class="leading-relaxed text-[11px]">All submitted manuscripts are screened for originality. A similarity index of <strong class="text-gray-900">20% or below</strong> is acceptable. Manuscripts exceeding this threshold will be returned to the author before peer review. Self-plagiarism and redundant publication are strictly prohibited.</p>
                    </div>
                </div>
                <div class="flex gap-3">
                    <div class="w-6 h-6 rounded-full bg-[#11244E] text-white flex items-center justify-center font-bold text-[10px] flex-shrink-0 mt-0.5">6</div>
                    <div>
                        <h4 class="font-bold text-gray-900 mb-0.5 text-xs">Review Process</h4>
                        <p class="leading-relaxed text-[11px]">Submitted manuscripts undergo a <strong class="text-gray-900">double-blind peer review</strong>. Authors and reviewers remain anonymous throughout. The process includes initial editorial screening, external peer review, and final editorial decision. Expected turnaround is 4–8 weeks from submission.</p>
                    </div>
                </div>
            </div>

            <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 flex justify-end flex-shrink-0">
                <button type="button" id="closeGuideBtn" class="px-5 py-2 bg-[#11244E] text-white rounded-xl text-xs font-bold hover:bg-[#1E386B] transition shadow-sm">
                    Got it
                </button>
            </div>

        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            let currentStep = 1;
            const totalSteps = 6;
            
            // Function to update stepper UI and visibility per step
            function updateStepper() {
                document.querySelectorAll('.step-indicator').forEach((el, index) => {
                    const stepNum = index + 1;
                    const circle = el.querySelector('.step-circle');
                    const text = el.querySelector('.step-text');
                    
                    if (stepNum < currentStep) {
                        circle.innerHTML = `<svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>`;
                        circle.className = "w-8 h-8 rounded-full border border-emerald-600 bg-emerald-600 text-white font-semibold flex items-center justify-center text-xs step-circle transition-colors";
                        text.className = "text-[11px] font-semibold text-emerald-600 text-center max-w-[80px] leading-tight mt-1.5 step-text";
                    } else if (stepNum === currentStep) {
                        circle.innerHTML = stepNum;
                        circle.className = "w-8 h-8 rounded-full border border-[#11244E] text-[#11244E] bg-white shadow-xs font-semibold flex items-center justify-center text-xs step-circle transition-colors";
                        text.className = "text-[11px] font-bold text-[#11244E] text-center max-w-[80px] leading-tight mt-1.5 step-text";
                    } else {
                        circle.innerHTML = stepNum;
                        circle.className = "w-8 h-8 rounded-full border border-gray-300 text-gray-400 bg-white font-semibold flex items-center justify-center text-xs step-circle transition-colors";
                        text.className = "text-[11px] font-medium text-gray-400 text-center max-w-[80px] leading-tight mt-1.5 step-text";
                    }
                });

                // Update connecting lines progress color
                const lines = document.querySelectorAll('.step-line');
                lines.forEach((line, index) => {
                    if (index + 1 < currentStep) {
                        line.className = "flex-1 h-[1px] bg-emerald-600 mx-3 -mt-5 step-line transition-colors";
                    } else {
                        line.className = "flex-1 h-[1px] bg-gray-200 mx-3 -mt-5 step-line transition-colors";
                    }
                });

                // Display active form step container
                document.querySelectorAll('.form-step').forEach((el, index) => {
                    if (index + 1 === currentStep) {
                        el.classList.remove('hidden');
                    } else {
                        el.classList.add('hidden');
                    }
                });
            }

            // Next Button Click Validation Handler
            document.querySelectorAll('.next-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    const currentSection = document.getElementById(`step-${currentStep}`);
                    const requiredInputs = currentSection.querySelectorAll('input[required], select[required], textarea[required]');
                    let isValid = true;
                    
                    if (currentStep === 4) {
                        const emailInputs = currentSection.querySelectorAll('.coauthor-email-input');
                        emailInputs.forEach(input => {
                            const emailVal = input.value.trim();
                            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                            if (emailVal && !emailRegex.test(emailVal)) {
                                input.classList.add('ring-2', 'ring-red-500', 'border-red-500');
                                isValid = false;
                                alert('Please enter a valid email address for all co-authors.');
                            } else {
                                input.classList.remove('ring-2', 'ring-red-500', 'border-red-500');
                            }
                        });

                        const doiInputs = currentSection.querySelectorAll('.coauthor-doi-input');
                        doiInputs.forEach(input => {
                            if (!input.closest('.doi-container').classList.contains('hidden')) {
                                const doiVal = input.value.trim();
                                if (!doiVal.startsWith('https://')) {
                                    input.classList.add('ring-2', 'ring-red-500', 'border-red-500');
                                    isValid = false;
                                    alert('Adviser DOI Link must be a valid https:// URL.');
                                } else {
                                    input.classList.remove('ring-2', 'ring-red-500', 'border-red-500');
                                }
                            }
                        });
                    }
                    
                    requiredInputs.forEach(input => {
                        if (!input.value.trim()) {
                            input.classList.add('ring-2', 'ring-red-500', 'border-red-500');
                            isValid = false;
                        } else {
                            input.classList.remove('ring-2', 'ring-red-500', 'border-red-500');
                        }
                    });

                    if (isValid && currentStep < totalSteps) {
                        currentStep++;
                        updateStepper();
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    } else if (!isValid && currentStep !== 4) {
                        alert('Please fill out all required fields marked with *');
                    }
                });
            });

            // Previous Button Click Handler
            document.querySelectorAll('.prev-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    if (currentStep > 1) {
                        currentStep--;
                        updateStepper();
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                });
            });

            // Keyword Management Controller
            const keywordInput = document.getElementById('keywordInput');
            const addKeywordBtn = document.getElementById('addKeywordBtn');
            const keywordContainer = document.getElementById('keywordContainer');

            function addKeyword() {
                const val = keywordInput.value.trim();
                if (val) {
                    const badge = document.createElement('div');
                    badge.className = "bg-blue-50 text-blue-700 border border-blue-200 px-2.5 py-1 rounded-full text-[11px] font-semibold flex items-center gap-1.5";
                    badge.innerHTML = `
                        ${val}
                        <button type="button" class="hover:text-red-500 transition remove-keyword">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path></svg>
                        </button>
                        <input type="hidden" name="keywords[]" value="${val}">
                    `;
                    keywordContainer.appendChild(badge);
                    keywordInput.value = '';
                }
            }

            if (addKeywordBtn && keywordInput) {
                addKeywordBtn.addEventListener('click', addKeyword);
                keywordInput.addEventListener('keypress', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        addKeyword();
                    }
                });
            }

            if (keywordContainer) {
                keywordContainer.addEventListener('click', (e) => {
                    if (e.target.closest('.remove-keyword')) {
                        e.target.closest('div').remove();
                    }
                });
            }

            // Co-Author Dynamic Row Manager
            const addCoAuthorBtn = document.getElementById('addCoAuthorBtn');
            const coAuthorsContainer = document.getElementById('coAuthorsContainer');
            let coAuthorIndex = 1;

            function attachRoleListener(block) {
                const select = block.querySelector('.role-select');
                const doiContainer = block.querySelector('.doi-container');
                const doiInput = block.querySelector('.coauthor-doi-input');

                if (select && doiContainer) {
                    select.addEventListener('change', function() {
                        if (this.value === 'Adviser') {
                            doiContainer.classList.remove('hidden');
                            if (doiInput && !doiInput.value.startsWith('https://')) {
                                doiInput.value = 'https://doi.org/';
                            }
                        } else {
                            doiContainer.classList.add('hidden');
                            if (doiInput) doiInput.value = 'https://doi.org/';
                        }
                    });
                }

                if (doiInput) {
                    doiInput.addEventListener('input', function() {
                        if (!this.value.startsWith('https://')) {
                            this.value = 'https://' + this.value.replace(/^https?:\/\//, '');
                        }
                    });
                }
            }

            if (coAuthorsContainer && coAuthorsContainer.querySelector('.co-author-block')) {
                attachRoleListener(coAuthorsContainer.querySelector('.co-author-block'));
            }

            if (addCoAuthorBtn && coAuthorsContainer) {
                addCoAuthorBtn.addEventListener('click', () => {
                    const block = document.createElement('div');
                    block.className = "co-author-block border border-gray-100 bg-gray-50/50 p-4 rounded-xl relative mt-3";
                    block.innerHTML = `
                        <button type="button" class="absolute top-3 right-3 text-red-400 hover:text-red-600 remove-coauthor text-xs font-semibold flex items-center gap-1">Remove</button>
                        <h4 class="text-xs font-bold text-gray-700 mb-3">Co-Author ${coAuthorIndex + 1}</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                            <input type="text" name="co_authors[${coAuthorIndex}][name]" placeholder="Full name" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-[#11244E] outline-none">
                            <input type="email" name="co_authors[${coAuthorIndex}][email]" placeholder="Email address (e.g. name@domain.com)" class="coauthor-email-input w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-[#11244E] outline-none">
                        </div>
                        <div class="mb-3">
                            <input type="text" name="co_authors[${coAuthorIndex}][affiliation]" placeholder="Institutional affiliation" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-[#11244E] outline-none">
                        </div>
                        <div class="mb-3">
                            <label class="block text-[11px] font-medium text-gray-500 mb-1">Contribution Role (optional)</label>
                            <select name="co_authors[${coAuthorIndex}][role]" class="role-select w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-[#11244E] outline-none bg-white">
                                <option value="" disabled selected>Select role...</option>
                                <option value="Adviser">Adviser</option>
                                <option value="Not Adviser">Not Adviser</option>
                            </select>
                        </div>
                        <div class="doi-container hidden mt-3 pt-3 border-t border-gray-200">
                            <label class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider mb-1">Adviser DOI Link</label>
                            <input type="text" name="co_authors[${coAuthorIndex}][doi_link]" value="https://doi.org/" placeholder="https://doi.org/10.xxxx/xxxxx" class="coauthor-doi-input w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-[#11244E] outline-none bg-white">
                        </div>
                    `;
                    coAuthorsContainer.appendChild(block);
                    attachRoleListener(block);
                    coAuthorIndex++;
                });

                coAuthorsContainer.addEventListener('click', (e) => {
                    if (e.target.closest('.remove-coauthor')) {
                        e.target.closest('.co-author-block').remove();
                    }
                });
            }

            // File Upload Validation: 10 MB Max Size + DOC/DOCX Format Check
            const MAX_SIZE_MB = 10;
            const MAX_SIZE_BYTES = MAX_SIZE_MB * 1024 * 1024; // 10 MB

            ['manuscript', 'cover', 'supp'].forEach(type => {
                const input = document.getElementById(`file-${type}`);
                const dropzone = document.getElementById(`dropzone-${type}`);
                const display = dropzone.querySelector('.file-name-display');
                const errorBox = document.getElementById(`error-${type}`);

                const defaultLabels = {
                    manuscript: 'Upload Manuscript File',
                    cover: 'Upload Cover Letter',
                    supp: 'Upload Supplementary Files'
                };

                if (input && display) {
                    input.addEventListener('change', (e) => {
                        if (e.target.files.length > 0) {
                            const file = e.target.files[0];
                            const fileExt = file.name.split('.').pop().toLowerCase();

                            // 1. Format check para sa Manuscript: DOC o DOCX lamang
                            if (type === 'manuscript' && !['doc', 'docx'].includes(fileExt)) {
                                if (errorBox) {
                                    errorBox.textContent = 'Invalid format. Only Word documents (.doc, .docx) are allowed for in-browser editing.';
                                    errorBox.classList.remove('hidden');
                                }
                                input.value = '';
                                display.textContent = defaultLabels[type];
                                display.classList.remove('text-[#11244E]', 'font-bold');
                                dropzone.classList.remove('border-solid', 'border-black');
                                dropzone.classList.add('border-dashed', 'border-gray-300');
                                return;
                            }

                            // 2. File size check: Maximum 10 MB
                            if (file.size > MAX_SIZE_BYTES) {
                                if (errorBox) {
                                    errorBox.textContent = `Maximum file size: ${MAX_SIZE_MB} MB. Please select a smaller file.`;
                                    errorBox.classList.remove('hidden');
                                }
                                input.value = '';
                                display.textContent = defaultLabels[type];
                                display.classList.remove('text-[#11244E]', 'font-bold');
                                dropzone.classList.remove('border-solid', 'border-black');
                                dropzone.classList.add('border-dashed', 'border-gray-300');
                                return;
                            }

                            // 3. Kapag Valid ang File
                            if (errorBox) {
                                errorBox.textContent = '';
                                errorBox.classList.add('hidden');
                            }
                            display.textContent = file.name;
                            display.classList.add('text-[#11244E]', 'font-bold');
                            dropzone.classList.remove('border-dashed', 'border-gray-300', 'hover:border-black');
                            dropzone.classList.add('border-solid', 'border-black');
                        } else {
                            if (errorBox) {
                                errorBox.textContent = '';
                                errorBox.classList.add('hidden');
                            }
                            dropzone.classList.remove('border-solid', 'border-black');
                            dropzone.classList.add('border-dashed', 'border-gray-300', 'hover:border-black');
                        }
                    });
                }
            });

            // Guide Modal Toggle Logic
            const guideModal = document.getElementById('guideModal');
            const openGuideModal = document.getElementById('openGuideModal');
            const closeGuideModal = document.getElementById('closeGuideModal');
            const closeGuideBtn = document.getElementById('closeGuideBtn');

            function toggleGuideModal() {
                guideModal.classList.toggle('hidden');
            }

            if (openGuideModal) openGuideModal.addEventListener('click', toggleGuideModal);
            if (closeGuideModal) closeGuideModal.addEventListener('click', toggleGuideModal);
            if (closeGuideBtn) closeGuideBtn.addEventListener('click', toggleGuideModal);
            if (guideModal) {
                guideModal.addEventListener('click', (e) => {
                    if (e.target === guideModal) toggleGuideModal();
                });
            }

            // Agreement Verification and State Locking Mechanism
            const agreementChecks = document.querySelectorAll('.agreement-check');
            const saveAgreementBtn = document.getElementById('saveAgreementBtn');
            const finalSubmitBtn = document.getElementById('finalSubmitBtn');
            const statusBox = document.getElementById('agreementStatus');
            const selectAllCheckbox = document.getElementById('selectAllCheckbox');

            function checkAgreements() {
                let allChecked = true;
                agreementChecks.forEach(cb => { if (!cb.checked) allChecked = false; });
                
                if (saveAgreementBtn) {
                    if (allChecked) {
                        saveAgreementBtn.disabled = false;
                        saveAgreementBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                        if (selectAllCheckbox) selectAllCheckbox.checked = true;
                    } else {
                        saveAgreementBtn.disabled = true;
                        saveAgreementBtn.classList.add('opacity-50', 'cursor-not-allowed');
                        if (selectAllCheckbox) selectAllCheckbox.checked = false;
                    }
                }
            }

            agreementChecks.forEach(cb => cb.addEventListener('change', checkAgreements));

            if (selectAllCheckbox) {
                selectAllCheckbox.addEventListener('change', () => {
                    const isChecked = selectAllCheckbox.checked;
                    agreementChecks.forEach(cb => {
                        cb.checked = isChecked;
                    });
                    checkAgreements();
                });
            }

            if (saveAgreementBtn) {
                saveAgreementBtn.addEventListener('click', () => {
                    agreementChecks.forEach(cb => cb.disabled = true);
                    saveAgreementBtn.style.display = 'none';
                    if (selectAllCheckbox) {
                        selectAllCheckbox.disabled = true;
                        selectAllCheckbox.closest('div').style.display = 'none';
                    }
                    if (statusBox) {
                        statusBox.className = "bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl text-xs font-medium flex items-center gap-2.5 mb-4 transition-colors";
                        statusBox.innerHTML = `
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Agreement saved. Your selections are locked and ready for submission.</span>
                        `;
                    }
                    if (finalSubmitBtn) {
                        finalSubmitBtn.disabled = false;
                        finalSubmitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                    }
                });
            }
        });
    </script>
</x-app-layout>