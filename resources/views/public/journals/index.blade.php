<x-public-layout :title="'Journals — Manusight'">

    <div class="max-w-[1200px] w-full mx-auto py-6 px-4 sm:px-6 lg:px-8 space-y-4 font-sans text-xs text-gray-900">

        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div class="flex flex-col">
                <h1 class="text-xl font-bold text-[#11244E]">Journals</h1>
                <p class="text-xs text-gray-600 mt-0.5">Browse published issues and manuscripts.</p>
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 items-stretch">
            @forelse ($journals as $journal)
                <a href="{{ route('public.journals.show', $journal) }}"
                   class="group flex flex-col h-full border border-gray-200 rounded-2xl bg-white overflow-hidden shadow-xs hover:bg-gray-50 transition cursor-pointer">

                    <!-- Cover — fixed-aspect banner so every card lines up
                         regardless of the source image's own dimensions.
                         onerror falls back to the initials tile rather than
                         showing a broken-image icon if cover_image_path
                         points at a missing/invalid file. -->
                    <div class="relative w-full h-36 bg-gray-50 border-b border-gray-100 overflow-hidden shrink-0">
                        @if ($journal->cover_image_path)
                            <img src="{{ Storage::url($journal->cover_image_path) }}"
                                 alt="{{ $journal->title }} cover"
                                 loading="lazy"
                                 class="w-full h-full object-cover"
                                 onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
                        @endif
                        <div class="{{ $journal->cover_image_path ? 'hidden' : 'flex' }} w-full h-full items-center justify-center text-xl font-bold text-gray-400 tracking-wider">
                            {{ $journal->abbreviation ?? \Illuminate\Support\Str::of($journal->title)->substr(0, 2)->upper() }}
                        </div>
                    </div>

                    <div class="flex flex-col flex-1 px-6 py-4 space-y-4 justify-between">
                        <div class="space-y-2">
                            <div>
                                <h2 class="font-semibold text-gray-900 group-hover:text-[#11244E] transition-colors">
                                    {{ $journal->title }}
                                </h2>
    
                                @if ($journal->online_issn)
                                    <p class="font-mono text-xs text-gray-500 mt-1">ISSN {{ $journal->online_issn }}</p>
                                @endif
                            </div>

                            @if ($journal->description)
                                <div class="text-xs text-gray-700 leading-relaxed line-clamp-2">
                                    {!! $journal->description !!}
                                </div>
                            @endif
                        </div>

                        <div class="pt-4 flex items-center justify-between border-t border-gray-100 mt-auto">
                            <span class="inline-flex items-center px-2 py-0.5 text-[11px] font-bold uppercase tracking-wider rounded-xl {{ $journal->published_issues_count > 0 ? 'bg-blue-50 text-blue-600 border border-blue-200' : 'bg-gray-100 text-gray-500 border border-gray-200' }}">
                                {{ $journal->published_issues_count }}
                                {{ Str::plural('issue', $journal->published_issues_count) }} published
                            </span>
                            <span class="inline-flex items-center gap-1 border border-blue-200 text-blue-600 group-hover:bg-blue-50 px-3 py-1.5 rounded-xl font-semibold transition">
                                Browse
                                <svg class="w-4 h-4 transition-transform group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </span>
                        </div>
                    </div>
                </a>
            @empty
                <div class="col-span-full border border-gray-200 rounded-2xl bg-white overflow-hidden shadow-xs px-6 py-10 text-center text-gray-500">
                    <p class="text-xs font-semibold text-gray-900">No journals are available yet.</p>
                    <p class="text-xs mt-1">Check back soon — published journals will appear here.</p>
                </div>
            @endforelse
        </div>

    </div>

</x-public-layout>