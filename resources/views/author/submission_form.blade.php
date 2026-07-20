<x-app-layout>
    <div class="py-12" x-data="{ 
        step: 1, 
        journal_id: @js(old('journal_id', '')),
        keywords: @js(old('keywords', [])), 
        newKeyword: '',
        coAuthors: @js(old('co_authors', [['name' => '', 'email' => '', 'affiliation' => '', 'role' => '']])),
        addKeyword() {
            if(this.newKeyword.trim() !== '') {
                this.keywords.push(this.newKeyword.trim());
                this.newKeyword = '';
            }
        },
        removeKeyword(index) {
            this.keywords.splice(index, 1);
        },
        addCoAuthor() {
            this.coAuthors.push({ name: '', email: '', affiliation: '', role: '' });
        },
        removeCoAuthor(index) {
            this.coAuthors.splice(index, 1);
        }
    }">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            
            <!-- Header -->
            <div class="mb-6">
                <a href="{{ route('dashboard') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Back to Dashboard</a>
                <h2 class="text-2xl font-bold mt-2 text-gray-900">Submit New Manuscript</h2>
                <p class="text-sm text-gray-600">Complete all steps to submit your manuscript for review.</p>
            </div>

            <!-- Main Form wrapping all steps -->
            <form action="{{ route('manuscripts.store') }}" method="POST" enctype="multipart/form-data" class="bg-white shadow rounded-lg p-6">
                @csrf

                <!-- Global Persistent Hidden Input for Journal Selection across all steps -->
                <input type="hidden" name="journal_id" x-model="journal_id">

                <!-- Display Validation Errors from Controller -->
                @if ($errors->any())
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-md text-sm">
                        <p class="font-bold">Please fix the following errors before submitting:</p>
                        <ul class="list-disc pl-5 mt-1 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- STEP 1: Manuscript Details -->
                <div x-show="step === 1" class="space-y-6">
                    <h3 class="text-lg font-medium text-gray-900">Manuscript Details</h3>
                    
                    <div>
                        <x-input-label for="journal_id" value="Target Journal *" />
                        <select id="journal_id" x-model="journal_id" class="w-full border-gray-300 rounded-md shadow-sm mt-1" required>
                            <option value="">Select Journal</option>
                            @foreach(\App\Models\Journal::where('is_active', true)->get() as $journal)
                                <option value="{{ $journal->id }}">
                                    {{ $journal->title }} ({{ $journal->ref_prefix }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-input-label for="title" value="Title *" />
                        <x-text-input id="title" name="title" value="{{ old('title') }}" class="w-full mt-1" placeholder="Enter the full title of your manuscript" />
                    </div>

                    <div>
                        <x-input-label for="subtitle" value="Subtitle (optional)" />
                        <x-text-input id="subtitle" name="subtitle" value="{{ old('subtitle') }}" class="w-full mt-1" placeholder="Enter a subtitle if applicable" />
                    </div>

                    <div>
                        <x-input-label for="abstract" value="Abstract *" />
                        <textarea id="abstract" name="abstract" rows="4" class="w-full border-gray-300 rounded-md shadow-sm mt-1" placeholder="Provide a concise abstract (150–300 words)">{{ old('abstract') }}</textarea>
                    </div>

                    <!-- Keywords Dynamic Inputs -->
                    <div>
                        <x-input-label value="Keywords *" />
                        <div class="flex gap-2 mt-1">
                            <x-text-input x-model="newKeyword" @keydown.enter.prevent="addKeyword()" placeholder="Type a keyword and click Add..." class="w-full" />
                            <button type="button" @click="addKeyword()" class="px-4 py-2 bg-indigo-900 text-white rounded-md text-sm font-semibold">Add</button>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">Make sure to click "Add" for each keyword so it appears as a tag below before proceeding.</p>
                        
                        <div class="flex flex-wrap gap-2 mt-2">
                            <template x-for="(kw, index) in keywords" :key="index">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm bg-gray-100 text-gray-800">
                                    <span x-text="kw"></span>
                                    <input type="hidden" name="keywords[]" :value="kw">
                                    <button type="button" @click="removeKeyword(index)" class="ml-2 text-red-500 font-bold">&times;</button>
                                </span>
                            </template>
                        </div>
                    </div>

                    <div>
                        <x-input-label for="page_count" value="No. of Pages *" />
                        <x-text-input id="page_count" name="page_count" type="number" value="{{ old('page_count') }}" class="w-full mt-1" placeholder="e.g. 12" />
                    </div>
                </div>

                <!-- STEP 2: Author Information -->
                <div x-show="step === 2" class="space-y-6" style="display: none;">
                    <h3 class="text-lg font-medium text-gray-900">Author Information</h3>
                    <p class="text-sm text-gray-600">Your profile details will be pulled automatically from your account settings.</p>
                    
                    <div class="grid grid-cols-3 gap-4">
                        <div>
                            <x-input-label value="First Name" />
                            <x-text-input value="{{ auth()->user()->first_name ?? '' }}" disabled class="w-full mt-1 bg-gray-100" />
                        </div>
                        <div>
                            <x-input-label value="Middle Initial" />
                            <x-text-input value="{{ auth()->user()->middle_initial ?? '' }}" disabled class="w-full mt-1 bg-gray-100" />
                        </div>
                        <div>
                            <x-input-label value="Last Name" />
                            <x-text-input value="{{ auth()->user()->last_name ?? '' }}" disabled class="w-full mt-1 bg-gray-100" />
                        </div>
                    </div>

                    <div>
                        <x-input-label value="Email Address" />
                        <x-text-input value="{{ auth()->user()->email }}" disabled class="w-full mt-1 bg-gray-100" />
                    </div>

                    <div>
                        <x-input-label value="Institutional Affiliation" />
                        <x-text-input value="{{ auth()->user()->authorProfile->affiliation ?? '' }}" disabled class="w-full mt-1 bg-gray-100" />
                    </div>

                    <div>
                        <x-input-label value="Biography" />
                        <textarea disabled rows="3" class="w-full border-gray-300 rounded-md shadow-sm mt-1 bg-gray-100">{{ auth()->user()->authorProfile->biography ?? '' }}</textarea>
                    </div>
                </div>

                <!-- STEP 3: Co-Authors -->
                <div x-show="step === 3" class="space-y-6" style="display: none;">
                    <div class="flex justify-between items-center">
                        <h3 class="text-lg font-medium text-gray-900">Co-Authors</h3>
                        <button type="button" @click="addCoAuthor()" class="text-sm text-indigo-600 font-semibold">+ Add Co-Author</button>
                    </div>

                    <template x-for="(author, index) in coAuthors" :key="index">
                        <div class="p-4 border border-gray-200 rounded-lg space-y-4 relative bg-gray-50">
                            <div class="flex justify-between items-center">
                                <span class="font-medium text-sm text-gray-700" x-text="'Co-Author ' + (index + 1)"></span>
                                <button type="button" @click="removeCoAuthor(index)" x-show="coAuthors.length > 1" class="text-red-500 text-sm">Remove</button>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <input type="text" x-model="author.name" :name="'co_authors[' + index + '][name]'" placeholder="Full Name" class="border-gray-300 rounded-md shadow-sm w-full" />
                                <input type="email" x-model="author.email" :name="'co_authors[' + index + '][email]'" placeholder="Email Address" class="border-gray-300 rounded-md shadow-sm w-full" />
                            </div>
                            <input type="text" x-model="author.affiliation" :name="'co_authors[' + index + '][affiliation]'" placeholder="Institutional Affiliation" class="border-gray-300 rounded-md shadow-sm w-full" />
                        </div>
                    </template>
                </div>

                <!-- STEP 4: File Uploads -->
                <div x-show="step === 4" class="space-y-6" style="display: none;">
                    <h3 class="text-lg font-medium text-gray-900">File Uploads</h3>

                    <div>
                        <x-input-label value="Manuscript File * (PDF, DOCX - max 25MB)" />
                        <input type="file" name="manuscript_file" accept=".pdf,.docx" class="mt-1 block w-full border border-gray-300 rounded-md p-2">
                        @error('manuscript_file')
                            <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <x-input-label value="Cover Letter (optional)" />
                        <input type="file" name="cover_letter" accept=".pdf,.docx" class="mt-1 block w-full border border-gray-300 rounded-md p-2">
                    </div>

                    <div>
                        <x-input-label value="Supplementary File (optional)" />
                        <input type="file" name="supplementary_file" class="mt-1 block w-full border border-gray-300 rounded-md p-2">
                    </div>
                </div>

                <!-- STEP 5: Agreement -->
                <div x-show="step === 5" class="space-y-4" style="display: none;">
                    <h3 class="text-lg font-medium text-gray-900">Submission Agreement</h3>
                    <p class="text-sm text-gray-600">Please review and check all agreement items before submitting your manuscript.</p>

                    <div class="space-y-2 border p-4 rounded-md bg-gray-50">
                        <label class="flex items-center space-x-3 text-sm text-gray-700">
                            <input type="checkbox" class="rounded border-gray-300">
                            <span>I confirm that all manuscript information provided is accurate and complete.</span>
                        </label>
                        <label class="flex items-center space-x-3 text-sm text-gray-700">
                            <input type="checkbox" class="rounded border-gray-300">
                            <span>I confirm that the manuscript follows the required submission guidelines of this journal.</span>
                        </label>
                        <label class="flex items-center space-x-3 text-sm text-gray-700">
                            <input type="checkbox" class="rounded border-gray-300">
                            <span>I confirm that the uploaded file is the final version of the manuscript.</span>
                        </label>
                        <label class="flex items-center space-x-3 text-sm text-gray-700">
                            <input type="checkbox" class="rounded border-gray-300">
                            <span>I confirm this manuscript is original and unpublished. It is not currently under consideration by any other journal or publication.</span>
                        </label>
                        <label class="flex items-center space-x-3 text-sm text-gray-700">
                            <input type="checkbox" class="rounded border-gray-300">
                            <span>I agree to the copyright terms and conditions. I understand that if accepted, copyright will be transferred to the publisher.</span>
                        </label>
                        <label class="flex items-center space-x-3 text-sm text-gray-700">
                            <input type="checkbox" class="rounded border-gray-300">
                            <span>I consent to the collection and processing of my personal data in accordance with the privacy policy.</span>
                        </label>
                        <label class="flex items-center space-x-3 text-sm text-gray-700">
                            <input type="checkbox" class="rounded border-gray-300">
                            <span>I confirm there are no undisclosed conflicts of interest related to the content of this manuscript.</span>
                        </label>
                        <label class="flex items-center space-x-3 text-sm text-gray-700">
                            <input type="checkbox" class="rounded border-gray-300">
                            <span>I acknowledge the terms and conditions of manuscript submission to this journal.</span>
                        </label>
                    </div>
                </div>

                <!-- Wizard Navigation Buttons -->
                <div class="flex justify-between mt-8 pt-4 border-t border-gray-200">
                    <button type="button" x-show="step > 1" @click="step--" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-md text-sm font-semibold">Previous</button>
                    <div></div> <!-- spacer -->
                    <button type="button" x-show="step < 5" @click="step++" class="px-4 py-2 bg-indigo-900 text-white rounded-md text-sm font-semibold">Next Step</button>
                    <button type="submit" x-show="step === 5" class="px-6 py-2 bg-green-600 text-white rounded-md text-sm font-semibold">Submit Manuscript</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>