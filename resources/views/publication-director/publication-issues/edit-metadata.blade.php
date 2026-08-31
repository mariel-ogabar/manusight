<x-app-layout>
    @php
        $issue = $manuscript->publicationIssue;
        $isPublished = $issue?->isPublished() ?? false;
    @endphp

    <div class="py-6 px-4 sm:px-6 lg:px-8 max-w-3xl mx-auto w-full">

        @if($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl relative shadow-sm mb-6">
                <ul class="list-disc list-inside text-xs">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mb-6 text-left">
            @if($issue)
                <a href="{{ route('publication-director.publication-issues.published', $issue->journal) }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-2">
                    ← Back to Published Manuscripts
                </a>
            @endif
            <h1 class="text-3xl font-bold text-[#11244E]">Publication Details</h1>
            <p class="text-gray-500 mt-1 text-sm">
                {{ $manuscript->reference_no }} — {{ $manuscript->title }}
            </p>
        </div>

        @if($isPublished)
            <div class="p-4 bg-amber-50 border border-amber-200 rounded-xl text-amber-800 text-xs font-medium shadow-sm mb-6">
                This manuscript is already published in {{ $issue->label() }}. Any change here is a correction to
                live, citable metadata — the author will be notified, and a reason is required.
            </div>
        @endif

        <form action="{{ route('publication-director.manuscripts.publication-details.update', $manuscript) }}" method="POST"
            class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">DOI</label>
                <input type="text" name="doi" value="{{ old('doi', $manuscript->doi) }}"
                    placeholder="e.g., 10.1234/journal.2026.1"
                    class="w-full text-sm rounded-lg border-gray-300 focus:border-[#11244E] focus:ring-[#11244E]">
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">License</label>
                <select name="license" class="w-full text-sm rounded-lg border-gray-300 focus:border-[#11244E] focus:ring-[#11244E]">
                    <option value="">— None —</option>
                    @foreach(['CC BY 4.0', 'CC BY-SA 4.0', 'CC BY-NC 4.0', 'CC BY-NC-ND 4.0', 'All Rights Reserved'] as $option)
                        <option value="{{ $option }}" @selected(old('license', $manuscript->license) === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Volume</label>
                    <input type="text" name="volume" value="{{ old('volume', $manuscript->volume) }}"
                        class="w-full text-sm rounded-lg border-gray-300 focus:border-[#11244E] focus:ring-[#11244E]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Issue Number</label>
                    <input type="text" name="issue_number" value="{{ old('issue_number', $manuscript->issue_number) }}"
                        class="w-full text-sm rounded-lg border-gray-300 focus:border-[#11244E] focus:ring-[#11244E]">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Starting Page</label>
                    <input type="number" min="1" name="starting_page" value="{{ old('starting_page', $manuscript->starting_page) }}"
                        class="w-full text-sm rounded-lg border-gray-300 focus:border-[#11244E] focus:ring-[#11244E]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Published Date</label>
                    <input type="date" name="published_at" value="{{ old('published_at', $manuscript->published_at ? \Carbon\Carbon::parse($manuscript->published_at)->format('Y-m-d') : '') }}"
                        class="w-full text-sm rounded-lg border-gray-300 focus:border-[#11244E] focus:ring-[#11244E]">
                </div>
            </div>

            @if($isPublished)
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Reason for correction <span class="text-red-500">*</span></label>
                    <textarea name="reason" rows="2" required
                        class="w-full text-sm rounded-lg border-gray-300 focus:border-[#11244E] focus:ring-[#11244E]"
                        placeholder="e.g., DOI was mistyped at publish time.">{{ old('reason') }}</textarea>
                </div>
            @endif

            <div class="flex justify-end gap-2 pt-2">
                <button type="submit"
                    class="px-4 py-2 text-xs font-semibold text-white bg-[#11244E] rounded-lg hover:bg-opacity-90 transition-colors cursor-pointer">
                    Save Changes
                </button>
            </div>
        </form>

    </div>
</x-app-layout>