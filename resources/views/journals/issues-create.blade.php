<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            New Issue — {{ $journal->title }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">

            @if($errors->any())
                <div class="mb-4 p-4 bg-red-100 text-red-700 rounded">
                    <ul class="list-disc list-inside text-sm">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('eic.journals.issues.store', $journal) }}" class="space-y-4">
                    @csrf

                    <div>
                        <x-input-label for="volume" value="Volume" />
                        <x-text-input id="volume" name="volume" type="number" min="1" class="mt-1 block w-full"
                                      value="{{ old('volume') }}" required />
                    </div>

                    <div>
                        <x-input-label for="issue_number" value="Issue Number" />
                        <x-text-input id="issue_number" name="issue_number" type="number" min="1" class="mt-1 block w-full"
                                      value="{{ old('issue_number') }}" required />
                    </div>

                    <div>
                        <x-input-label for="title" value="Title (optional)" />
                        <x-text-input id="title" name="title" type="text" class="mt-1 block w-full"
                                      value="{{ old('title') }}" />
                    </div>

                    <p class="text-xs text-gray-500">
                        {{ $eligibleManuscripts->count() }} manuscript{{ $eligibleManuscripts->count() === 1 ? '' : 's' }}
                        currently ready for publication and not yet attached to an issue. You'll curate which ones
                        go into this issue from the issue's Draft Preparation page after it's created.
                    </p>

                    <div class="flex items-center gap-3 pt-2">
                        <x-primary-button>Create Issue</x-primary-button>
                        <a href="{{ route('eic.journals.issues.index', $journal) }}" class="text-sm text-gray-600 hover:text-gray-900">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>