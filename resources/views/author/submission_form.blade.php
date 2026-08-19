<x-app-layout>
    @if ($errors->any())
    <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-4 text-xs text-red-700">
        <p class="font-bold">May error sa pag-submit:</p>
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
        $journals = \App\Models\Journal::where('is_active', true)->get();
    @endphp

    <div class="py-6 px-4 sm:px-6 max-w-4xl mx-auto w-full font-sans text-sm">
        
        <!-- MAIN FORM CONTAINER -->
        <div id="formContainer">
            <!-- Back Link -->
            <a href="{{ route('dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Back to Dashboard
            </a>

            <!-- Header -->
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-[#11244E]">Submit New Manuscript</h1>
                <p class="text-gray-500 mt-0.5 text-xs">Complete all steps to submit your manuscript for review.</p>
            </div>

            <!-- Stepper Indicator (6 Steps - Centered Line Fix) -->
            <div class="flex items-start justify-between mb-8 relative max-w-3xl mx-auto">
                <!-- Connecting Line (Aligned exactly to the middle of the h-8 circles) -->
                <div class="absolute top-4 left-0 w-full h-[2px] bg-gray-200 -z-10 -translate-y-1/2"></div>
                
                <div class="flex flex-col items-center gap-1.5 relative bg-[#F8FAFC] px-2 step-indicator active" data-step="1">
                    <div class="w-8 h-8 rounded-full border-2 flex items-center justify-center font-bold text-xs bg-white border-[#11244E] text-[#11244E] step-circle transition-colors">1</div>
                    <span class="text-[11px] font-semibold text-[#11244E] text-center max-w-[70px] step-text">Guidelines</span>
                </div>
                <div class="flex flex-col items-center gap-1.5 relative bg-[#F8FAFC] px-2 step-indicator" data-step="2">
                    <div class="w-8 h-8 rounded-full border-2 flex items-center justify-center font-bold text-xs bg-white border-gray-300 text-gray-400 step-circle transition-colors">2</div>
                    <span class="text-[11px] font-medium text-gray-400 text-center max-w-[70px] step-text">Details</span>
                </div>
                <div class="flex flex-col items-center gap-1.5 relative bg-[#F8FAFC] px-2 step-indicator" data-step="3">
                    <div class="w-8 h-8 rounded-full border-2 flex items-center justify-center font-bold text-xs bg-white border-gray-300 text-gray-400 step-circle transition-colors">3</div>
                    <span class="text-[11px] font-medium text-gray-400 text-center max-w-[70px] step-text">Author</span>
                </div>
                <div class="flex flex-col items-center gap-1.5 relative bg-[#F8FAFC] px-2 step-indicator" data-step="4">
                    <div class="w-8 h-8 rounded-full border-2 flex items-center justify-center font-bold text-xs bg-white border-gray-300 text-gray-400 step-circle transition-colors">4</div>
                    <span class="text-[11px] font-medium text-gray-400 text-center max-w-[70px] step-text">Co-Authors</span>
                </div>
                <div class="flex flex-col items-center gap-1.5 relative bg-[#F8FAFC] px-2 step-indicator" data-step="5">
                    <div class="w-8 h-8 rounded-full border-2 flex items-center justify-center font-bold text-xs bg-white border-gray-300 text-gray-400 step-circle transition-colors">5</div>
                    <span class="text-[11px] font-medium text-gray-400 text-center max-w-[70px] step-text">Files</span>
                </div>
                <div class="flex flex-col items-center gap-1.5 relative bg-[#F8FAFC] px-2 step-indicator" data-step="6">
                    <div class="w-8 h-8 rounded-full border-2 flex items-center justify-center font-bold text-xs bg-white border-gray-300 text-gray-400 step-circle transition-colors">6</div>
                    <span class="text-[11px] font-medium text-gray-400 text-center max-w-[70px] step-text">Agreement</span>
                </div>
            </div>

            <!-- Form -->
            <form action="{{ route('manuscripts.store') }}" method="POST" enctype="multipart/form-data" id="submitManuscriptForm">
                @csrf

                <!-- STEP 1: Submission Guidelines -->
                <div class="form-step active" id="step-1">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-4">
                        <div class="flex items-center gap-2.5 pb-3 border-b border-gray-100">
                            <div class="w-8 h-8 rounded-lg bg-blue-50 text-[#11244E] flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-[#11244E]">Submission Guidelines</h2>
                                <p class="text-[11px] text-gray-500">Please review everything you need to know before proceeding</p>
                            </div>
                        </div>

                        <div class="space-y-4 text-gray-600">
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
                                        <li><strong class="text-gray-900">Manuscript File</strong> — IMRAD-formatted, .DOC or .DOCX, max 25 MB</li>
                                        <li><strong class="text-gray-900">Cover Letter</strong> (optional) — brief summary and intent, .DOC/.DOCX/.PDF</li>
                                        <li><strong class="text-gray-900">Supplementary Files</strong> (optional) — raw data, figures, or appendices, max 50 MB</li>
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
                    </div>

                    <div class="flex justify-between mt-5">
                        <a href="{{ route('dashboard') }}" class="px-5 py-2 border border-gray-300 text-gray-700 rounded-lg text-xs font-medium hover:bg-gray-50 transition">Cancel</a>
                        <button type="button" class="next-btn px-5 py-2 bg-[#11244E] text-white rounded-lg text-xs font-semibold hover:bg-[#1E386B] transition shadow-sm flex items-center gap-1.5">
                            Next Step <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                        </button>
                    </div>
                </div>

                <!-- STEP 2: Manuscript Details -->
                <div class="form-step hidden" id="step-2">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h2 class="text-base font-bold text-gray-900 mb-4">Manuscript Details</h2>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Target Journal <span class="text-gray-400 font-normal">(optional)</span></label>
                                <select name="journal_id" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-[#11244E] outline-none bg-white">
                                    <option value="" selected>Select a journal to submit to...</option>
                                    @foreach($journals as $journal)
                                        <option value="{{ $journal->id }}">{{ $journal->title }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Title <span class="text-red-500">*</span></label>
                                <input type="text" name="title" placeholder="Enter the full title of your manuscript" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-[#11244E] outline-none transition" required>
                            </div>
                            
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Subtitle <span class="text-gray-400 font-normal">(optional)</span></label>
                                <input type="text" name="subtitle" placeholder="Enter a subtitle if applicable" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-[#11244E] outline-none transition">
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Abstract <span class="text-red-500">*</span></label>
                                <textarea name="abstract" rows="3" placeholder="Provide a concise abstract (150-250 words)" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-xs focus:ring-2 focus:ring-[#11244E] outline-none transition resize-none" required></textarea>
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

                <!-- STEP 3: Author Information -->
                <div class="form-step hidden" id="step-3">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h2 class="text-base font-bold text-gray-900 mb-1">Author Information</h2>
                        <p class="text-xs text-gray-500 mb-5">Please provide or update your author details below.</p>
                        
                        <div class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                                <div class="sm:col-span-5">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">First Name</label>
                                    <input type="text" name="first_name" value="{{ old('first_name', optional($user)->first_name) }}" class="w-full border border-gray-300 bg-white text-gray-900 rounded-lg px-3 py-2 text-xs outline-none focus:ring-2 focus:ring-[#11244E]" required>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">M.I.</label>
                                    <input type="text" name="middle_initial" value="{{ old('middle_initial', optional($user)->middle_initial) }}" class="w-full border border-gray-300 bg-white text-gray-900 rounded-lg px-3 py-2 text-xs outline-none focus:ring-2 focus:ring-[#11244E]">
                                </div>
                                <div class="sm:col-span-5">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Last Name</label>
                                    <input type="text" name="last_name" value="{{ old('last_name', optional($user)->last_name) }}" class="w-full border border-gray-300 bg-white text-gray-900 rounded-lg px-3 py-2 text-xs outline-none focus:ring-2 focus:ring-[#11244E]" required>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Email Address</label>
                                    <input type="email" name="email" value="{{ old('email', optional($user)->email) }}" class="w-full border border-gray-300 bg-white text-gray-900 rounded-lg px-3 py-2 text-xs outline-none focus:ring-2 focus:ring-[#11244E]" required>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Contact Number</label>
                                    <div class="flex gap-2">
                                        <div class="relative w-[170px] flex-shrink-0">
                                            <input list="countryCodesList" name="country_code" id="countryCodeInput" value="{{ old('country_code', '') }}" class="w-full border border-gray-300 bg-white text-gray-900 rounded-lg px-2.5 py-2 text-xs outline-none focus:ring-2 focus:ring-[#11244E]" placeholder="Search (+63)...">
                                            <datalist id="countryCodesList">
                                                <option value="+63" data-length="10">+63 (Philippines)</option>
                                                <option value="+1" data-length="10">+1 (US / Canada)</option>
                                                <option value="+44" data-length="10">+44 (United Kingdom)</option>
                                                <option value="+61" data-length="9">+61 (Australia)</option>
                                                <option value="+81" data-length="10">+81 (Japan)</option>
                                                <option value="+86" data-length="11">+86 (China)</option>
                                                <option value="+65" data-length="8">+65 (Singapore)</option>
                                                <option value="+93" data-length="9">+93 (Afghanistan)</option>
                                                <option value="+355" data-length="9">+355 (Albania)</option>
                                                <option value="+213" data-length="9">+213 (Algeria)</option>
                                                <option value="+376" data-length="6">+376 (Andorra)</option>
                                                <option value="+244" data-length="9">+244 (Angola)</option>
                                                <option value="+54" data-length="10">+54 (Argentina)</option>
                                                <option value="+374" data-length="8">+374 (Armenia)</option>
                                                <option value="+43" data-length="10">+43 (Austria)</option>
                                                <option value="+994" data-length="9">+994 (Azerbaijan)</option>
                                                <option value="+973" data-length="8">+973 (Bahrain)</option>
                                                <option value="+880" data-length="10">+880 (Bangladesh)</option>
                                                <option value="+375" data-length="9">+375 (Belarus)</option>
                                                <option value="+32" data-length="9">+32 (Belgium)</option>
                                                <option value="+501" data-length="7">+501 (Belize)</option>
                                                <option value="+229" data-length="8">+229 (Benin)</option>
                                                <option value="+975" data-length="8">+975 (Bhutan)</option>
                                                <option value="+591" data-length="8">+591 (Bolivia)</option>
                                                <option value="+387" data-length="8">+387 (Bosnia)</option>
                                                <option value="+267" data-length="8">+267 (Botswana)</option>
                                                <option value="+55" data-length="11">+55 (Brazil)</option>
                                                <option value="+673" data-length="7">+673 (Brunei)</option>
                                                <option value="+359" data-length="9">+359 (Bulgaria)</option>
                                                <option value="+226" data-length="8">+226 (Burkina Faso)</option>
                                                <option value="+257" data-length="8">+257 (Burundi)</option>
                                                <option value="+855" data-length="9">+855 (Cambodia)</option>
                                                <option value="+237" data-length="9">+237 (Cameroon)</option>
                                                <option value="+238" data-length="7">+238 (Cape Verde)</option>
                                                <option value="+236" data-length="8">+236 (Central African Rep)</option>
                                                <option value="+235" data-length="8">+235 (Chad)</option>
                                                <option value="+56" data-length="9">+56 (Chile)</option>
                                                <option value="+57" data-length="10">+57 (Colombia)</option>
                                                <option value="+269" data-length="7">+269 (Comoros)</option>
                                                <option value="+242" data-length="9">+242 (Congo)</option>
                                                <option value="+506" data-length="8">+506 (Costa Rica)</option>
                                                <option value="+385" data-length="9">+385 (Croatia)</option>
                                                <option value="+53" data-length="8">+53 (Cuba)</option>
                                                <option value="+357" data-length="8">+357 (Cyprus)</option>
                                                <option value="+420" data-length="9">+420 (Czech Republic)</option>
                                                <option value="+45" data-length="8">+45 (Denmark)</option>
                                                <option value="+253" data-length="8">+253 (Djibouti)</option>
                                                <option value="+1767" data-length="7">+1767 (Dominica)</option>
                                                <option value="+1809" data-length="7">+1809 (Dominican Rep)</option>
                                                <option value="+593" data-length="9">+593 (Ecuador)</option>
                                                <option value="+20" data-length="10">+20 (Egypt)</option>
                                                <option value="+503" data-length="8">+503 (El Salvador)</option>
                                                <option value="+240" data-length="9">+240 (Equatorial Guinea)</option>
                                                <option value="+291" data-length="7">+291 (Eritrea)</option>
                                                <option value="+372" data-length="7">+372 (Estonia)</option>
                                                <option value="+251" data-length="9">+251 (Ethiopia)</option>
                                                <option value="+679" data-length="7">+679 (Fiji)</option>
                                                <option value="+358" data-length="9">+358 (Finland)</option>
                                                <option value="+33" data-length="9">+33 (France)</option>
                                                <option value="+241" data-length="7">+241 (Gabon)</option>
                                                <option value="+220" data-length="7">+220 (Gambia)</option>
                                                <option value="+995" data-length="9">+995 (Georgia)</option>
                                                <option value="+49" data-length="11">+49 (Germany)</option>
                                                <option value="+233" data-length="9">+233 (Ghana)</option>
                                                <option value="+30" data-length="10">+30 (Greece)</option>
                                                <option value="+502" data-length="8">+502 (Guatemala)</option>
                                                <option value="+224" data-length="9">+224 (Guinea)</option>
                                                <option value="+245" data-length="7">+245 (Guinea-Bissau)</option>
                                                <option value="+592" data-length="7">+592 (Guyana)</option>
                                                <option value="+509" data-length="8">+509 (Haiti)</option>
                                                <option value="+504" data-length="8">+504 (Honduras)</option>
                                                <option value="+852" data-length="8">+852 (Hong Kong)</option>
                                                <option value="+36" data-length="9">+36 (Hungary)</option>
                                                <option value="+354" data-length="7">+354 (Iceland)</option>
                                                <option value="+91" data-length="10">+91 (India)</option>
                                                <option value="+62" data-length="10">+62 (Indonesia)</option>
                                                <option value="+98" data-length="10">+98 (Iran)</option>
                                                <option value="+964" data-length="10">+964 (Iraq)</option>
                                                <option value="+353" data-length="9">+353 (Ireland)</option>
                                                <option value="+972" data-length="9">+972 (Israel)</option>
                                                <option value="+39" data-length="10">+39 (Italy)</option>
                                                <option value="+1876" data-length="7">+1876 (Jamaica)</option>
                                                <option value="+962" data-length="9">+962 (Jordan)</option>
                                                <option value="+7" data-length="10">+7 (Kazakhstan)</option>
                                                <option value="+254" data-length="9">+254 (Kenya)</option>
                                                <option value="+686" data-length="5">+686 (Kiribati)</option>
                                                <option value="+850" data-length="10">+850 (North Korea)</option>
                                                <option value="+82" data-length="10">+82 (South Korea)</option>
                                                <option value="+965" data-length="8">+965 (Kuwait)</option>
                                                <option value="+996" data-length="9">+996 (Kyrgyzstan)</option>
                                                <option value="+856" data-length="10">+856 (Laos)</option>
                                                <option value="+371" data-length="8">+371 (Latvia)</option>
                                                <option value="+961" data-length="8">+961 (Lebanon)</option>
                                                <option value="+266" data-length="8">+266 (Lesotho)</option>
                                                <option value="+231" data-length="8">+231 (Liberia)</option>
                                                <option value="+218" data-length="9">+218 (Libya)</option>
                                                <option value="+423" data-length="7">+423 (Liechtenstein)</option>
                                                <option value="+370" data-length="8">+370 (Lithuania)</option>
                                                <option value="+352" data-length="9">+352 (Luxembourg)</option>
                                                <option value="+853" data-length="8">+853 (Macau)</option>
                                                <option value="+389" data-length="8">+389 (North Macedonia)</option>
                                                <option value="+261" data-length="9">+261 (Madagascar)</option>
                                                <option value="+265" data-length="9">+265 (Malawi)</option>
                                                <option value="+60" data-length="9">+60 (Malaysia)</option>
                                                <option value="+960" data-length="7">+960 (Maldives)</option>
                                                <option value="+223" data-length="8">+223 (Mali)</option>
                                                <option value="+356" data-length="8">+356 (Malta)</option>
                                                <option value="+692" data-length="7">+692 (Marshall Islands)</option>
                                                <option value="+222" data-length="8">+222 (Mauritania)</option>
                                                <option value="+230" data-length="7">+230 (Mauritius)</option>
                                                <option value="+52" data-length="10">+52 (Mexico)</option>
                                                <option value="+691" data-length="7">+691 (Micronesia)</option>
                                                <option value="+373" data-length="8">+373 (Moldova)</option>
                                                <option value="+377" data-length="8">+377 (Monaco)</option>
                                                <option value="+976" data-length="8">+976 (Mongolia)</option>
                                                <option value="+382" data-length="8">+382 (Montenegro)</option>
                                                <option value="+212" data-length="9">+212 (Morocco)</option>
                                                <option value="+258" data-length="9">+258 (Mozambique)</option>
                                                <option value="+95" data-length="9">+95 (Myanmar)</option>
                                                <option value="+264" data-length="9">+264 (Namibia)</option>
                                                <option value="+674" data-length="7">+674 (Nauru)</option>
                                                <option value="+977" data-length="10">+977 (Nepal)</option>
                                                <option value="+31" data-length="9">+31 (Netherlands)</option>
                                                <option value="+64" data-length="9">+64 (New Zealand)</option>
                                                <option value="+505" data-length="8">+505 (Nicaragua)</option>
                                                <option value="+227" data-length="8">+227 (Niger)</option>
                                                <option value="+234" data-length="10">+234 (Nigeria)</option>
                                                <option value="+47" data-length="8">+47 (Norway)</option>
                                                <option value="+968" data-length="8">+968 (Oman)</option>
                                                <option value="+92" data-length="10">+92 (Pakistan)</option>
                                                <option value="+680" data-length="7">+680 (Palau)</option>
                                                <option value="+970" data-length="9">+970 (Palestine)</option>
                                                <option value="+507" data-length="8">+507 (Panama)</option>
                                                <option value="+675" data-length="8">+675 (Papua New Guinea)</option>
                                                <option value="+595" data-length="9">+595 (Paraguay)</option>
                                                <option value="+51" data-length="9">+51 (Peru)</option>
                                                <option value="+48" data-length="9">+48 (Poland)</option>
                                                <option value="+351" data-length="9">+351 (Portugal)</option>
                                                <option value="+974" data-length="8">+974 (Qatar)</option>
                                                <option value="+40" data-length="9">+40 (Romania)</option>
                                                <option value="+250" data-length="9">+250 (Rwanda)</option>
                                                <option value="+966" data-length="9">+966 (Saudi Arabia)</option>
                                                <option value="+221" data-length="9">+221 (Senegal)</option>
                                                <option value="+381" data-length="9">+381 (Serbia)</option>
                                                <option value="+248" data-length="7">+248 (Seychelles)</option>
                                                <option value="+232" data-length="8">+232 (Sierra Leone)</option>
                                                <option value="+421" data-length="9">+421 (Slovakia)</option>
                                                <option value="+386" data-length="8">+386 (Slovenia)</option>
                                                <option value="+677" data-length="5">+677 (Solomon Islands)</option>
                                                <option value="+252" data-length="9">+252 (Somalia)</option>
                                                <option value="+27" data-length="9">+27 (South Africa)</option>
                                                <option value="+34" data-length="9">+34 (Spain)</option>
                                                <option value="+94" data-length="9">+94 (Sri Lanka)</option>
                                                <option value="+249" data-length="9">+249 (Sudan)</option>
                                                <option value="+597" data-length="6">+597 (Suriname)</option>
                                                <option value="+46" data-length="9">+46 (Sweden)</option>
                                                <option value="+41" data-length="9">+41 (Switzerland)</option>
                                                <option value="+963" data-length="9">+963 (Syria)</option>
                                                <option value="+886" data-length="9">+886 (Taiwan)</option>
                                                <option value="+992" data-length="9">+992 (Tajikistan)</option>
                                                <option value="+255" data-length="9">+255 (Tanzania)</option>
                                                <option value="+66" data-length="9">+66 (Thailand)</option>
                                                <option value="+670" data-length="7">+670 (Timor-Leste)</option>
                                                <option value="+228" data-length="8">+228 (Togo)</option>
                                                <option value="+676" data-length="5">+676 (Tonga)</option>
                                                <option value="+1868" data-length="7">+1868 (Trinidad & Tobago)</option>
                                                <option value="+216" data-length="8">+216 (Tunisia)</option>
                                                <option value="+90" data-length="10">+90 (Turkey)</option>
                                                <option value="+993" data-length="8">+993 (Turkmenistan)</option>
                                                <option value="+688" data-length="5">+688 (Tuvalu)</option>
                                                <option value="+256" data-length="9">+256 (Uganda)</option>
                                                <option value="+380" data-length="9">+380 (Ukraine)</option>
                                                <option value="+971" data-length="9">+971 (UAE)</option>
                                                <option value="+598" data-length="8">+598 (Uruguay)</option>
                                                <option value="+998" data-length="9">+998 (Uzbekistan)</option>
                                                <option value="+678" data-length="7">+678 (Vanuatu)</option>
                                                <option value="+379" data-length="10">+379 (Vatican City)</option>
                                                <option value="+58" data-length="10">+58 (Venezuela)</option>
                                                <option value="+84" data-length="9">+84 (Vietnam)</option>
                                                <option value="+967" data-length="9">+967 (Yemen)</option>
                                                <option value="+260" data-length="9">+260 (Zambia)</option>
                                                <option value="+263" data-length="9">+263 (Zimbabwe)</option>
                                            </datalist>
                                        </div>
                                        <input type="tel" name="contact_no" id="contactNoInput" value="{{ old('contact_no', optional($authorProfile)->contact_no ?? '') }}" maxlength="10" placeholder="0000000000" class="w-full border border-gray-300 bg-white text-gray-900 rounded-lg px-3 py-2 text-xs outline-none focus:ring-2 focus:ring-[#11244E]">
                                    </div>
                                    <p class="text-[10px] text-gray-400 mt-1" id="contactHint">Must be exactly digits (without leading 0)</p>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Author Biography</label>
                                <textarea name="biography" rows="3" class="w-full border border-gray-300 bg-white text-gray-900 rounded-lg px-3 py-2 text-xs outline-none resize-none focus:ring-2 focus:ring-[#11244E]">{{ old('biography', optional($authorProfile)->biography ?? optional($user)->biography) }}</textarea>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">ORCID iD <span class="text-gray-400 font-normal">(optional)</span></label>
                                <input type="text" name="orcid_id" value="{{ old('orcid_id', optional($authorProfile)->orcid_id ?? '') }}" placeholder="https://orcid.org/xxxx-xxxx-xxxx-xxxx" class="w-full border border-gray-300 bg-white text-gray-900 rounded-lg px-3 py-2 text-xs outline-none focus:ring-2 focus:ring-[#11244E]">
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Address <span class="text-gray-400 font-normal">(optional)</span></label>
                                <input type="text" name="address" value="{{ old('address', optional($authorProfile)->address ?? optional($user)->address) }}" placeholder="Street, City, Province, Country" class="w-full border border-gray-300 bg-white text-gray-900 rounded-lg px-3 py-2 text-xs outline-none focus:ring-2 focus:ring-[#11244E]">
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

                <!-- STEP 4: Co-Authors -->
                <div class="form-step hidden" id="step-4">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h2 class="text-base font-bold text-gray-900">Co-Authors</h2>
                                <p class="text-xs text-gray-500 mt-0.5">Add co-authors in the order they should appear in the publication.</p>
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

                <!-- STEP 5: File Uploads -->
                <div class="form-step hidden" id="step-5">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h2 class="text-base font-bold text-gray-900 mb-4">File Uploads</h2>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1.5">Manuscript File <span class="text-red-500">*</span></label>
                                <div class="file-dropzone border-2 border-dashed border-gray-300 hover:border-black rounded-xl p-5 text-center transition relative overflow-hidden group cursor-pointer" id="dropzone-manuscript">
                                    <input type="file" name="manuscript_file" id="file-manuscript" accept=".doc,.docx,.pdf" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10 file-input" required>
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-gray-400 group-hover:text-black mx-auto mb-2 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                    </svg>
                                    <p class="text-xs font-medium text-gray-900 mb-0.5 file-name-display">Upload Manuscript File</p>
                                    <p class="text-[11px] text-gray-500 mb-3">DOC, DOCX or PDF — max 25 MB</p>
                                    <span class="bg-[#11244E] text-white px-3 py-1.5 rounded-lg text-xs font-semibold pointer-events-none">Choose File</span>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1.5">Cover Letter <span class="text-gray-400 font-normal">(optional)</span></label>
                                <div class="file-dropzone border-2 border-dashed border-gray-300 hover:border-black rounded-xl p-5 text-center transition relative overflow-hidden group cursor-pointer" id="dropzone-cover">
                                    <input type="file" name="cover_letter" id="file-cover" accept=".doc,.docx,.pdf" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10 file-input">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-gray-400 group-hover:text-black mx-auto mb-2 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                    </svg>
                                    <p class="text-xs font-medium text-gray-900 mb-0.5 file-name-display">Upload Cover Letter</p>
                                    <p class="text-[11px] text-gray-500 mb-3">DOC, DOCX, PDF — max 5 MB</p>
                                    <span class="bg-[#11244E] text-white px-3 py-1.5 rounded-lg text-xs font-semibold pointer-events-none">Choose File</span>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1.5">Supplementary Files <span class="text-gray-400 font-normal">(optional)</span></label>
                                <div class="file-dropzone border-2 border-dashed border-gray-300 hover:border-black rounded-xl p-5 text-center transition relative overflow-hidden group cursor-pointer" id="dropzone-supp">
                                    <input type="file" name="supplementary_file" id="file-supp" accept=".doc,.docx,.pdf,.zip" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10 file-input">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-gray-400 group-hover:text-black mx-auto mb-2 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                    </svg>
                                    <p class="text-xs font-medium text-gray-900 mb-0.5 file-name-display">Upload Supplementary Files</p>
                                    <p class="text-[11px] text-gray-500 mb-3">DOC, DOCX, PDF or ZIP — max 50 MB</p>
                                    <span class="bg-[#11244E] text-white px-3 py-1.5 rounded-lg text-xs font-semibold pointer-events-none">Choose File</span>
                                </div>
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

                <!-- STEP 6: Submission Agreement -->
                <div class="form-step hidden" id="step-6">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h2 class="text-base font-bold text-gray-900 mb-1">Submission Agreement</h2>
                        <p class="text-xs text-gray-500 mb-4">Please read and accept all agreement items before submitting your manuscript.</p>
                        
                        <div class="border border-gray-200 rounded-xl overflow-hidden mb-4">
                            <div class="bg-gray-50 px-4 py-2.5 border-b border-gray-200">
                                <span class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">Submission Agreements</span>
                            </div>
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
                            </div>
                        </div>

                        <!-- Select All Checkbox separated at the bottom in bold -->
                        <div class="mt-4 pt-3 border-t border-gray-100">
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

    <!-- Essential Page Logic (Stepper, Keywords, Co-Authors, Uploads, Modals, Agreements) -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            let currentStep = 1;
            const totalSteps = 6;

            // Searchable Country Code & Length Configuration
            const countryCodeInput = document.getElementById('countryCodeInput');
            const contactInput = document.getElementById('contactNoInput');
            const contactHint = document.getElementById('contactHint');
            const datalistOptions = document.querySelectorAll('#countryCodesList option');

            function updateLengthByCode(codeVal) {
                let matchedLength = 10; // default
                datalistOptions.forEach(opt => {
                    if (opt.value === codeVal || opt.textContent.includes(codeVal)) {
                        matchedLength = parseInt(opt.getAttribute('data-length') || 10);
                    }
                });

                if (contactInput) {
                    contactInput.setAttribute('maxlength', matchedLength);
                    contactInput.placeholder = `0`.repeat(matchedLength);
                    if (contactHint) {
                        contactHint.textContent = `Must be exactly ${matchedLength} digits (without leading 0)`;
                    }
                    if (contactInput.value.length > matchedLength) {
                        contactInput.value = contactInput.value.substring(0, matchedLength);
                    }
                }
            }

            if (countryCodeInput && contactInput) {
                countryCodeInput.addEventListener('input', function() {
                    updateLengthByCode(this.value);
                });
                updateLengthByCode(countryCodeInput.value);

                contactInput.addEventListener('input', function() {
                    let val = this.value.replace(/\D/g, ''); // numbers only
                    if (val.startsWith('0')) {
                        val = val.substring(1);
                    }
                    
                    let activeLength = 10;
                    datalistOptions.forEach(opt => {
                        if (opt.value === countryCodeInput.value || opt.textContent.includes(countryCodeInput.value)) {
                            activeLength = parseInt(opt.getAttribute('data-length') || 10);
                        }
                    });

                    if (val.length > activeLength) {
                        val = val.substring(0, activeLength);
                    }
                    this.value = val;
                });
            }
            
            function updateStepper() {
                document.querySelectorAll('.step-indicator').forEach((el, index) => {
                    const stepNum = index + 1;
                    const circle = el.querySelector('.step-circle');
                    const text = el.querySelector('.step-text');
                    
                    if (stepNum < currentStep) {
                        circle.innerHTML = `<svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>`;
                        circle.className = "w-8 h-8 rounded-full border-2 flex items-center justify-center font-bold text-xs bg-[#11244E] border-[#11244E] text-white step-circle transition-colors";
                        text.className = "text-[11px] font-semibold text-[#11244E] text-center max-w-[70px] step-text";
                    } else if (stepNum === currentStep) {
                        circle.innerHTML = stepNum;
                        circle.className = "w-8 h-8 rounded-full border-2 flex items-center justify-center font-bold text-xs bg-white border-[#11244E] text-[#11244E] step-circle transition-colors shadow-sm";
                        text.className = "text-[11px] font-semibold text-[#11244E] text-center max-w-[70px] step-text";
                    } else {
                        circle.innerHTML = stepNum;
                        circle.className = "w-8 h-8 rounded-full border-2 flex items-center justify-center font-bold text-xs bg-white border-gray-300 text-gray-400 step-circle transition-colors";
                        text.className = "text-[11px] font-medium text-gray-400 text-center max-w-[70px] step-text";
                    }
                });

                document.querySelectorAll('.form-step').forEach((el, index) => {
                    if (index + 1 === currentStep) {
                        el.classList.remove('hidden');
                    } else {
                        el.classList.add('hidden');
                    }
                });
            }

            document.querySelectorAll('.next-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    const currentSection = document.getElementById(`step-${currentStep}`);
                    const requiredInputs = currentSection.querySelectorAll('input[required], select[required], textarea[required]');
                    let isValid = true;
                    
                    if (currentStep === 4) { // Co-Authors step index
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

            document.querySelectorAll('.prev-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    if (currentStep > 1) {
                        currentStep--;
                        updateStepper();
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                });
            });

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

            if(addKeywordBtn) {
                addKeywordBtn.addEventListener('click', addKeyword);
                keywordInput.addEventListener('keypress', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        addKeyword();
                    }
                });
                keywordContainer.addEventListener('click', (e) => {
                    if (e.target.closest('.remove-keyword')) {
                        e.target.closest('div').remove();
                    }
                });
            }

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

            if(coAuthorsContainer) {
                attachRoleListener(coAuthorsContainer.querySelector('.co-author-block'));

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

            // File Upload Permanent Solid Black Line vs Dashed Hover Logic
            ['manuscript', 'cover', 'supp'].forEach(type => {
                const input = document.getElementById(`file-${type}`);
                const dropzone = document.getElementById(`dropzone-${type}`);
                if(dropzone) {
                    const display = dropzone.querySelector('.file-name-display');

                    if (input && display) {
                        input.addEventListener('change', (e) => {
                            if (e.target.files.length > 0) {
                                display.textContent = e.target.files[0].name;
                                display.classList.add('text-[#11244E]', 'font-bold');
                                dropzone.classList.remove('border-dashed', 'border-gray-300', 'hover:border-black');
                                dropzone.classList.add('border-solid', 'border-black');
                            } else {
                                dropzone.classList.remove('border-solid', 'border-black');
                                dropzone.classList.add('border-dashed', 'border-gray-300', 'hover:border-black');
                            }
                        });
                    }
                }
            });

            const agreementChecks = document.querySelectorAll('.agreement-check');
            const saveAgreementBtn = document.getElementById('saveAgreementBtn');
            const finalSubmitBtn = document.getElementById('finalSubmitBtn');
            const statusBox = document.getElementById('agreementStatus');
            const selectAllCheckbox = document.getElementById('selectAllCheckbox');

            function checkAgreements() {
                let allChecked = true;
                agreementChecks.forEach(cb => { if (!cb.checked) allChecked = false; });
                
                if (allChecked) {
                    if(saveAgreementBtn) {
                        saveAgreementBtn.disabled = false;
                        saveAgreementBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                    }
                    if (selectAllCheckbox) selectAllCheckbox.checked = true;
                } else {
                    if(saveAgreementBtn) {
                        saveAgreementBtn.disabled = true;
                        saveAgreementBtn.classList.add('opacity-50', 'cursor-not-allowed');
                    }
                    if (selectAllCheckbox) selectAllCheckbox.checked = false;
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

            if(saveAgreementBtn) {
                saveAgreementBtn.addEventListener('click', () => {
                    agreementChecks.forEach(cb => cb.disabled = true);
                    saveAgreementBtn.style.display = 'none';
                    if (selectAllCheckbox) {
                        selectAllCheckbox.disabled = true;
                        selectAllCheckbox.closest('div').style.display = 'none';
                    }
                    statusBox.className = "bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl text-xs font-medium flex items-center gap-2.5 mb-4 transition-colors";
                    statusBox.innerHTML = `
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Agreement saved. Your selections are locked and ready for submission.</span>
                    `;
                    finalSubmitBtn.disabled = false;
                    finalSubmitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                });
            }
        });
    </script>
</x-app-layout>