<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Reports') }}</h2>
    </x-slot>

    <div class="max-w-[1200px] mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 font-sans text-xs space-y-4">
        <div>
            <h1 class="text-xl font-bold text-[#11244E]">Reports</h1>
            <p class="text-xs text-gray-600 mt-0.5">Choose a report to view on screen or download as PDF.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($reports as $report)
                <a href="{{ route($report['route']) }}"
                   class="block border border-gray-200 rounded-2xl bg-white p-5 shadow-xs hover:border-[#11244E] hover:shadow-sm transition">
                    <h3 class="text-sm font-bold text-[#11244E]">{{ $report['title'] }}</h3>
                    <p class="text-xs text-gray-600 mt-1">{{ $report['description'] }}</p>
                    <span class="inline-block mt-3 text-xs font-bold text-[#11244E]">Open report →</span>
                </a>
            @endforeach
        </div>
    </div>
</x-app-layout>
