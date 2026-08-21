<x-app-layout>
    <div class="py-6 px-4 sm:px-6 max-w-4xl mx-auto w-full font-sans bg-white min-h-screen">
        
        <!-- Back Link -->
        <a href="{{ route('dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-6">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to My Manuscripts
        </a>

        <!-- Header Section -->
        <div class="flex items-start gap-3 mb-6">
            <!-- Green Academic Cap Icon -->
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-500 flex items-center justify-center flex-shrink-0 shadow-sm border border-emerald-100/50">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path d="M12 14l9-5-9-5-9 5 9 5z" />
                    <path d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222" />
                </svg>
            </div>
            
            <!-- Title & Subtitle (Matched to standard header sizes) -->
            <div class="pt-0.5">
                <h1 class="text-2xl font-bold text-[#11244E] tracking-tight">Certificates and Titles</h1>
                <div class="flex flex-wrap items-center gap-2 mt-1.5">
                    <span class="text-gray-500 text-xs">{{ $manuscript->title }}</span>
                    <span class="text-[10px] font-mono font-bold bg-gray-100 text-gray-400 px-2 py-0.5 rounded tracking-wider">{{ $manuscript->reference_no }}</span>
                </div>
            </div>
        </div>

        <!-- Certificates Table Card -->
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/30">
                            <th class="py-3 px-5 text-[10px] font-bold text-gray-400 uppercase tracking-wider w-[15%] text-left">STAGE</th>
                            <th class="py-3 px-5 text-[10px] font-bold text-gray-400 uppercase tracking-wider w-[40%] text-left">CERTIFICATE NAME</th>
                            <th class="py-3 px-5 text-[10px] font-bold text-gray-400 uppercase tracking-wider w-[20%] text-left">DATE GENERATED</th>
                            <th class="py-3 px-5 text-[10px] font-bold text-gray-400 uppercase tracking-wider w-[25%] text-left">ACTION</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs">
                        
                        @forelse($certificates as $certificate)
                            <tr class="hover:bg-gray-50/50 transition duration-150">
                                <td class="py-3 px-5">
                                    <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-md text-[10px] font-bold bg-blue-50 text-blue-600 border border-blue-100/50 uppercase tracking-wide">
                                        {{ str_replace('_', ' ', $certificate->stage) }}
                                    </span>
                                </td>
                                <td class="py-3 px-5">
                                    <div class="flex items-center gap-2.5">
                                        <div class="text-emerald-500 bg-emerald-50 rounded p-1">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138z" />
                                            </svg>
                                        </div>
                                        <span class="font-bold text-gray-800 text-[12px]">{{ $certificate->name }}</span>
                                    </div>
                                </td>
                                <td class="py-3 px-5 text-gray-500 font-medium">
                                    {{ $certificate->created_at->format('m/d/y') }}
                                </td>
                                <td class="py-3 px-5 flex items-center justify-start gap-1.5">
                                    <a href="{{ $certificate->file_path ? Storage::url($certificate->file_path) : '#' }}" target="_blank" class="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 border border-blue-200 text-blue-600 hover:bg-blue-50 rounded-lg text-[10px] font-bold transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        View
                                    </a>
                                    <a href="{{ $certificate->file_path ? route('certificates.download', $certificate->id) : '#' }}" class="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 border border-gray-200 text-gray-600 hover:bg-gray-50 rounded-lg text-[10px] font-bold transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0L8 8m4-4v12" />
                                        </svg>
                                        Download
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-10 text-center text-gray-400 border-t border-gray-100">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 mx-auto mb-2 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span class="text-xs">No certificates generated yet.</span>
                                </td>
                            </tr>
                        @endforelse

                    </tbody>
                </table>
            </div>
        </div>

        <!-- Dynamic Footer Count -->
        <p class="mt-3 ml-1 text-[10px] text-gray-400 font-medium">
            {{ isset($certificates) ? $certificates->count() : 0 }} certificate{{ (isset($certificates) && $certificates->count() !== 1) ? 's' : '' }} generated
        </p>

    </div>
</x-app-layout>