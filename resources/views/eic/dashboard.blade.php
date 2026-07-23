<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Editor-in-Chief Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white p-6 shadow sm:rounded-lg flex justify-between items-center">
                <div>
                    <h3 class="text-lg font-medium text-gray-900">Welcome, EIC!</h3>
                </div>
                <div class="space-x-4">
                    <a href="{{ route('journals.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                        Manage Journals
                    </a>
                    <a href="{{ route('staff.index') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-500">
                        Manage Staff
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>