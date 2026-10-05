@props(['manuscript'])

@php
    $modalId = 'manuscript-modal-' . $manuscript->id;
    $author = $manuscript->author ?? $manuscript->user;
    $coAuthors = is_array($manuscript->co_authors) ? $manuscript->co_authors : json_decode($manuscript->co_authors ?? '[]', true);
    $issue = $manuscript->publicationIssue ?? $manuscript->issue ?? null;
    $latestFile = $manuscript->getLatestFile('final_proof') ?? $manuscript->getLatestFile('manuscript');
@endphp

<!-- Modal Backdrop -->
<div id="{{ $modalId }}" class="fixed inset-0 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4 overflow-y-auto hidden" style="z-index: 9999;">
    <div class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full max-h-[90vh] flex flex-col overflow-hidden animate-fade-in text-xs text-gray-700">
        
        <!-- Header: Title, Reference No, Status -->
        <div class="flex items-start justify-between px-6 py-4 border-b border-gray-100 bg-[#F8FAFC]">
            <div class="space-y-1 pr-4">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="font-bold text-[#11244E] text-sm">{{ $manuscript->reference_no ?? 'MS-DETAILS' }}</span>
                    
                    <!-- Manuscript Status -->
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full uppercase bg-blue-50 text-[#11244E] border border-blue-200">
                        {{ ucwords(str_replace('_', ' ', $manuscript->status ?? 'Submitted')) }}
                    </span>

                    <!-- DOI, if available -->
                    @if($manuscript->doi)
                        <span class="text-[11px] text-gray-500 font-mono">DOI: {{ $manuscript->doi }}</span>
                    @endif
                </div>

                <!-- Manuscript Title -->
                <h3 class="font-bold text-base text-gray-900 leading-snug">{{ $manuscript->title }}</h3>

                <!-- Subtitle, if available -->
                @if($manuscript->subtitle)
                    <p class="text-xs text-gray-500 italic">{{ $manuscript->subtitle }}</p>
                @endif
            </div>

            <!-- Close Button -->
            <button type="button" onclick="document.getElementById('{{ $modalId }}').classList.add('hidden')"
                    class="text-gray-400 hover:text-gray-600 p-1.5 rounded-lg hover:bg-gray-200 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Body: Scrollable Information Grid -->
        <div class="p-6 overflow-y-auto space-y-5">

            <!-- Publishing & Journal Metadata (Volume, Issue, Page Range, etc.) -->
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 bg-gray-50 p-3.5 rounded-xl border border-gray-100 text-[11px]">
                <div>
                    <span class="text-gray-400 block uppercase font-bold text-[9px]">Target Journal</span>
                    <span class="font-semibold text-gray-800">{{ $manuscript->journal->title ?? 'N/A' }}</span>
                </div>
                <div>
                    <span class="text-gray-400 block uppercase font-bold text-[9px]">Subject Area</span>
                    <span class="font-semibold text-gray-800">{{ $manuscript->subjectArea->name ?? $manuscript->subject_area ?? 'General' }}</span>
                </div>
                <div>
                    <span class="text-gray-400 block uppercase font-bold text-[9px]">Pages</span>
                    <span class="font-semibold text-gray-800">{{ $manuscript->page_count ?? 'N/A' }} pages</span>
                </div>

                <!-- Volume and Issue Number, if applicable -->
                @if($issue)
                    <div>
                        <span class="text-gray-400 block uppercase font-bold text-[9px]">Volume &amp; Issue</span>
                        <span class="font-semibold text-gray-800">
                            Vol. {{ $issue->volume ?? $issue->volume_no ?? '1' }}, Issue {{ $issue->issue ?? $issue->issue_no ?? '1' }}
                        </span>
                    </div>
                @endif

                <!-- Page range, if available -->
                @if($manuscript->starting_page)
                    <div>
                        <span class="text-gray-400 block uppercase font-bold text-[9px]">Page Range</span>
                        <span class="font-semibold text-gray-800">{{ $manuscript->starting_page }} – {{ $manuscript->ending_page ?? '' }}</span>
                    </div>
                @endif

                <!-- Publication date, if applicable -->
                @if($manuscript->published_at)
                    <div>
                        <span class="text-gray-400 block uppercase font-bold text-[9px]">Publication Date</span>
                        <span class="font-semibold text-gray-800">{{ \Carbon\Carbon::parse($manuscript->published_at)->format('M d, Y') }}</span>
                    </div>
                @endif
            </div>

            <!-- Abstract -->
            <div>
                <h4 class="font-bold text-gray-900 text-xs mb-1 uppercase tracking-wide">Abstract</h4>
                <p class="text-xs text-gray-600 leading-relaxed bg-white border border-gray-100 p-3 rounded-xl">
                    {{ $manuscript->abstract ?? 'No abstract provided.' }}
                </p>
            </div>

            <!-- Keywords -->
            <div>
                <h4 class="font-bold text-gray-900 text-xs mb-1.5 uppercase tracking-wide">Keywords</h4>
                <div class="flex flex-wrap gap-1.5">
                    @php
                        $rawKeywords = $manuscript->keywords;
                        $keywordList = [];

                        if ($rawKeywords instanceof \Illuminate\Support\Collection || is_array($rawKeywords)) {
                            foreach ($rawKeywords as $item) {
                                if (is_object($item)) {
                                    $keywordList[] = $item->keyword ?? $item->name ?? (string)$item;
                                } elseif (is_array($item)) {
                                    $keywordList[] = $item['keyword'] ?? $item['name'] ?? '';
                                } else {
                                    $keywordList[] = (string)$item;
                                }
                            }
                        } elseif (is_string($rawKeywords)) {
                            $decoded = json_decode($rawKeywords, true);
                            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                foreach ($decoded as $item) {
                                    $keywordList[] = is_array($item) ? ($item['keyword'] ?? $item['name'] ?? '') : (string)$item;
                                }
                            } else {
                                $keywordList = explode(',', $rawKeywords);
                            }
                        }
                    @endphp

                    @forelse($keywordList as $kw)
                        @if(trim($kw))
                            <span class="bg-blue-50 text-[#11244E] border border-blue-200 px-2.5 py-0.5 rounded-full text-[11px] font-medium">
                                {{ trim($kw) }}
                            </span>
                        @endif
                    @empty
                        <span class="text-gray-400 text-xs italic">No keywords specified.</span>
                    @endforelse
                </div>
            </div>

            <!-- Author & Affiliations -->
            <div class="border-t border-gray-100 pt-4">
                <h4 class="font-bold text-gray-900 text-xs mb-2 uppercase tracking-wide">Author &amp; Affiliations</h4>
                
                <!-- Primary Author -->
                <div class="mb-3 p-3 bg-gray-50 rounded-xl border border-gray-100">
                    <div class="flex items-center justify-between mb-1">
                        <span class="font-bold text-gray-900 text-xs">
                            {{ optional($author)->first_name ? $author->first_name . ' ' . $author->last_name : (optional($author)->name ?? 'Primary Author') }}
                        </span>
                        <span class="text-[10px] bg-[#11244E] text-white px-2 py-0.5 rounded-md font-semibold">Primary Author</span>
                    </div>
                    <p class="text-[11px] text-gray-500">{{ optional($author)->email ?? 'No email available' }}</p>
                    <p class="text-[11px] text-gray-600 mt-0.5 font-medium">
                        Affiliation: {{ optional($author)->institution ?? optional($author->authorProfile)->institution ?? optional($author)->address ?? 'Polytechnic University of the Philippines' }}
                    </p>
                </div>

                <!-- Co-Authors, if available -->
                @if(!empty($coAuthors))
                    <div class="space-y-2 mt-2">
                        <span class="text-[11px] font-bold text-gray-500 uppercase tracking-wide">Co-Authors</span>
                        @foreach($coAuthors as $coAuthor)
                            <div class="p-2.5 bg-white border border-gray-200 rounded-lg flex items-center justify-between">
                                <div>
                                    <span class="font-semibold text-gray-800 text-xs">{{ $coAuthor['name'] ?? 'N/A' }}</span>
                                    <span class="text-gray-400 text-[11px] block">
                                        {{ $coAuthor['email'] ?? '' }}
                                        @if(!empty($coAuthor['affiliation']))
                                            • {{ $coAuthor['affiliation'] }}
                                        @endif
                                    </span>
                                </div>
                                @if(!empty($coAuthor['role']))
                                    <span class="text-[10px] bg-gray-100 text-gray-600 px-2 py-0.5 rounded font-medium">{{ $coAuthor['role'] }}</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>

        <!-- Footer: Appropriate Actions depending on Role & Close -->
        <div class="px-6 py-3.5 bg-gray-50 border-t border-gray-100 flex items-center justify-between flex-wrap gap-2">
            <div>
                <!-- Action: Preview File (Available if file exists) -->
                @if($latestFile)
                    <a href="{{ route('files.stream', $latestFile->id) }}" target="_blank"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-[#11244E] bg-white border border-gray-200 rounded-lg hover:bg-gray-100 transition shadow-xs">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        Preview Manuscript File
                    </a>
                @endif
            </div>

            <button type="button" onclick="document.getElementById('{{ $modalId }}').classList.add('hidden')"
                    class="px-4 py-2 bg-[#11244E] text-white rounded-lg text-xs font-semibold hover:bg-opacity-90 transition">
                Close
            </button>
        </div>

    </div>
</div>

<script>
    (function () {
        var modal = document.getElementById('{{ $modalId }}');
        if (modal && modal.parentNode !== document.body) {
            document.body.appendChild(modal);
        }
    })();
</script>