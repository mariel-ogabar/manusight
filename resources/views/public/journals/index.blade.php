<x-public-layout :title="'Journals — Manusight'">

    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-10 sm:py-14">

        <div class="mb-8 sm:mb-10">
            <h1 class="text-3xl font-bold text-[#1F2B4D]">Journals</h1>
            <p class="mt-1.5 text-sm text-[#56657F]">Browse published issues and manuscripts.</p>
        </div>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($journals as $journal)
                <a href="{{ route('public.journals.show', $journal) }}"
                   class="group flex flex-col bg-white border border-blue-100 rounded-2xl shadow-[0_10px_30px_rgba(37,99,235,0.06)] hover:shadow-[0_15px_40px_rgba(37,99,235,0.12)] hover:border-blue-200 transition overflow-hidden">

                    <!-- Cover — fixed-aspect banner so every card lines up
                         regardless of the source image's own dimensions.
                         onerror falls back to the initials tile rather than
                         showing a broken-image icon if cover_image_path
                         points at a missing/invalid file. -->
                    <div class="relative w-full h-36 bg-[#1F2B4D]/5 overflow-hidden">
                        @if ($journal->cover_image_path)
                            <img src="{{ Storage::url($journal->cover_image_path) }}"
                                 alt="{{ $journal->title }} cover"
                                 loading="lazy"
                                 class="w-full h-full object-cover"
                                 onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
                        @endif
                        <div class="{{ $journal->cover_image_path ? 'hidden' : 'flex' }} w-full h-full items-center justify-center text-3xl font-serif font-bold text-[#1F2B4D]/50">
                            {{ $journal->abbreviation ?? \Illuminate\Support\Str::of($journal->title)->substr(0, 2)->upper() }}
                        </div>
                    </div>

                    <div class="flex flex-col flex-1 p-5">
                        <h2 class="font-semibold text-[#1F2B4D] group-hover:text-blue-700 transition-colors">
                            {{ $journal->title }}
                        </h2>

                        @if ($journal->online_issn)
                            <p class="text-xs text-[#56657F] mt-1">ISSN {{ $journal->online_issn }}</p>
                        @endif

                        @if ($journal->description)
                            <p class="text-xs text-[#56657F] mt-2.5 leading-relaxed line-clamp-2">
                                {{ $journal->description }}
                            </p>
                        @endif

                        <div class="mt-auto pt-4 flex items-center justify-between">
                            <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-bold rounded-full uppercase
                                {{ $journal->published_issues_count > 0 ? 'bg-blue-50 text-blue-700' : 'bg-gray-100 text-gray-500' }}">
                                {{ $journal->published_issues_count }}
                                {{ Str::plural('issue', $journal->published_issues_count) }} published
                            </span>
                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600">
                                Browse
                                <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </span>
                        </div>
                    </div>
                </a>
            @empty
                <div class="col-span-full bg-white border border-blue-100 rounded-2xl shadow-[0_10px_30px_rgba(37,99,235,0.06)] px-6 py-14 text-center">
                    <p class="text-sm font-medium text-[#1F2B4D]">No journals are available yet.</p>
                    <p class="text-xs text-[#56657F] mt-1">Check back soon — published journals will appear here.</p>
                </div>
            @endforelse
        </div>

    </div>

</x-public-layout>