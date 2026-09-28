<x-app-layout>
    <div class="py-10 px-4 sm:px-6 lg:px-8 max-w-5xl mx-auto w-full space-y-6">
        
        <!-- Header & Back Button -->
        <div>
            <a href="{{ route('author.journals.manuscripts', $manuscript->journal_id) }}"
            class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
                <svg xmlns="http://www.w3.org/2000/svg"
                    class="w-3.5 h-3.5 mr-1"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Back to Dashboard
            </a>
            <h1 class="text-3xl font-bold text-[#11244E]">Available Certificates</h1>
            <p class="text-gray-500 mt-1 text-sm">Official certificates for: <strong class="text-gray-800">"{{ $manuscript->title }}"</strong></p>
        </div>

        <!-- Certificate Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            
            <!-- Certificate of Publication Card -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 flex flex-col justify-between hover:shadow-md transition">
                <div>
                    <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-2">Certificate of Publication</h3>
                    <p class="text-xs text-gray-500 mb-6">Official certification that your research article has been successfully published.</p>
                </div>
                
                <a href="{{ route('manuscripts.certificate', $manuscript->id) }}" target="_blank" class="w-full inline-flex items-center justify-center px-4 py-2.5 bg-[#11244E] hover:bg-[#1E386B] text-white text-xs font-bold rounded-xl transition-colors">
                    View & Download PDF
                </a>
            </div>

        </div>
    </div>
</x-app-layout>