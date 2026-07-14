<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Author Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow sm:rounded-lg">
                <div class="flex justify-between items-center">
                    <p>{{ __("Welcome, Author! You can manage your submissions here.") }}</p>
                    
                    <a href="{{ route('manuscript.create') }}" 
                       class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded transition duration-150 ease-in-out">
                        {{ __('Submit New Manuscript') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>