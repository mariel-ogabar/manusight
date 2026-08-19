<x-app-layout>
    <div class="py-6 px-4 sm:px-6 max-w-4xl mx-auto w-full font-sans text-xs flex flex-col items-center">
        
        <!-- Main Wrapper Centered -->
        <div class="w-full max-w-4xl">
            
            <!-- Back Link -->
            <a href="{{ route('editor.dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
                ← Back to Dashboard
            </a>
            
            <!-- Header Section -->
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-[#11244E]">Review Panel</h1>
                    <p class="text-gray-500 text-sm mt-1">Evaluate and manage editorial recommendations for assigned manuscripts.</p>
                </div>
            </div>

            <!-- Empty State Card Container -->
            <div class="bg-white rounded-2xl border border-gray-200 shadow-2xs p-12 text-center space-y-3">
                <div class="w-12 h-12 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-2 text-gray-400 border border-gray-100">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <h3 class="text-xs font-bold text-gray-900">No Manuscripts Assigned Yet</h3>
                <p class="text-[11px] text-gray-500 max-w-sm mx-auto">
                    You currently don't have any manuscripts assigned for review. Once an Editor-in-Chief assigns a manuscript to you, it will appear here automatically.
                </p>
            </div>

        </div>
    </div>
</x-app-layout>