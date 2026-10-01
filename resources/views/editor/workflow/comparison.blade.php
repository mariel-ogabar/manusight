<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Manuscript Revision Overview') }} - {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    <div class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto w-full font-sans text-xs space-y-6">
        
        <div class="space-y-2 text-left">
            <a href="{{ route('editor.manuscripts.stage', [$manuscript, 'revision']) }}" class="inline-flex items-center text-xs font-semibold text-gray-500 hover:text-[#11244E] transition-colors">
                ← Back to Revision Stage
            </a>
        </div>

        <div class="bg-white p-6 shadow sm:rounded-2xl border border-gray-200 space-y-4 border-l-4 border-l-[#11244E]">
            <div class="border-b pb-3 flex justify-between items-center">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Manuscript Revision Tracking & Changes</h3>
                    <p class="text-xs text-gray-500">Comprehensive overview of the manuscript content with highlighted modifications.</p>
                </div>
                <span class="px-3 py-1 text-[10px] font-bold uppercase tracking-wider bg-indigo-50 text-indigo-700 rounded-md">
                    Revision View Active
                </span>
            </div>

            <!-- Buong dokumento na may Vertical Scrollbar -->
            <div class="bg-white rounded-xl border border-gray-200 max-h-[650px] overflow-y-auto p-2 divide-y divide-gray-50">
                {!! $diffHtml !!}
            </div>
        </div>

    </div>
</x-app-layout>