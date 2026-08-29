<x-app-layout>

    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Journal Roster
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    {{ $journal->title }}
                </p>
            </div>

            <a href="{{ route($backRoute, $journal) }}"
               class="text-sm text-blue-600 hover:text-blue-800">
                ← Back to Journal
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-10">

            <div class="bg-blue-50 border border-blue-100 rounded-lg px-4 py-3 text-sm text-blue-900">
                The roster is the pool of people you can assign as an editor or TWG member on this
                journal's manuscripts. Add someone here first, and they'll then show up as an option
                when assigning an editor, copyeditor, or typesetter. This is separate from
                <span class="font-medium">"View Staff"</span>, which only shows who is currently
                assigned to a manuscript right now. Reviewers aren't managed here — every reviewer
                in the app is automatically eligible for invitation on any journal, based on
                keyword/expertise match with the manuscript.
            </div>

            @if (session('success'))
                <div class="rounded-lg bg-green-50 border border-green-200 text-green-800 text-sm px-4 py-3">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm px-4 py-3">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- ================= ADD TO ROSTER ================= --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-1">
                    Add Someone to the Roster
                </h3>
                <p class="text-sm text-gray-500 mb-4">
                    Pick someone who already has an account, or invite a brand-new person by email.
                </p>

                <form method="POST" action="{{ route($routePrefix.'.store', $journal) }}" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Add as</label>
                        <select name="role" id="role-select" class="w-full rounded-lg border-gray-300 text-sm" required
                                onchange="filterUserOptions()">
                            <option value="editor">Editor</option>
                            <option value="twg_member">TWG Member</option>
                        </select>
                    </div>

                    <div class="flex gap-6 text-sm">
                        <label class="inline-flex items-center gap-2">
                            <input type="radio" name="mode" value="existing" checked
                                   onchange="document.getElementById('invite-fields').classList.add('hidden'); document.getElementById('existing-fields').classList.remove('hidden');">
                            Someone who already has an account
                        </label>
                        <label class="inline-flex items-center gap-2">
                            <input type="radio" name="mode" value="invite"
                                   onchange="document.getElementById('existing-fields').classList.add('hidden'); document.getElementById('invite-fields').classList.remove('hidden');">
                            Invite a new person by email
                        </label>
                    </div>

                    <div id="existing-fields">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Person</label>
                        <select name="user_id" id="user-select" class="w-full rounded-lg border-gray-300 text-sm">
                            <option value="" disabled selected>Select a person…</option>
                            @foreach ($eligibleUsers as $eligible)
                                <option value="{{ $eligible['id'] }}"
                                        data-roles="{{ $eligible['roles']->implode(',') }}">
                                    {{ $eligible['name'] }}{{ $eligible['email'] ? ' — '.$eligible['email'] : '' }}
                                </option>
                            @endforeach
                        </select>
                        @if ($eligibleUsers->isEmpty())
                            <p class="text-xs text-gray-400 mt-1">
                                No one currently holds the Editor or TWG Member role. Use "Invite a
                                new person by email" instead.
                            </p>
                        @endif
                    </div>

                    <div id="invite-fields" class="hidden grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">First Name</label>
                            <input type="text" name="first_name" class="w-full rounded-lg border-gray-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Last Name</label>
                            <input type="text" name="last_name" class="w-full rounded-lg border-gray-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Middle Initial</label>
                            <input type="text" name="middle_initial" maxlength="5" class="w-full rounded-lg border-gray-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                            <input type="email" name="email" class="w-full rounded-lg border-gray-300 text-sm">
                        </div>
                        <p class="md:col-span-2 text-xs text-gray-400">
                            They'll receive an email invite to set up their account and password.
                        </p>
                    </div>

                    <button type="submit"
                            class="inline-flex items-center px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700">
                        Add to Roster
                    </button>
                </form>
            </div>

            {{-- ================= CURRENT ROSTER ================= --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                {{-- EDITORS --}}
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-1">
                        Editors on the Roster
                    </h3>
                    <p class="text-xs text-gray-400 mb-4">
                        Eligible to be assigned as editor on this journal's manuscripts.
                    </p>

                    @forelse($editorEntries as $entry)
                        <div class="flex items-center justify-between py-3 border-b border-gray-100 last:border-0">
                            <div>
                                <p class="font-medium text-gray-800">
                                    {{ $entry->user->first_name }} {{ $entry->user->last_name }}
                                </p>

                                @if($entry->user->email)
                                    <p class="text-sm text-gray-500">
                                        {{ $entry->user->email }}
                                    </p>
                                @endif
                            </div>

                            <form method="POST"
                                  action="{{ route($routePrefix.'.destroy', [$journal, $entry]) }}"
                                  onsubmit="return confirm('Remove this editor from the roster?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm text-red-600 hover:text-red-800">
                                    Remove
                                </button>
                            </form>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">
                            No editors on the roster yet.
                        </p>
                    @endforelse
                </div>

                {{-- TWG MEMBERS --}}
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-1">
                        TWG Members on the Roster
                    </h3>
                    <p class="text-xs text-gray-400 mb-4">
                        Eligible to be assigned as Copyeditor or Typesetter on this journal's
                        manuscripts. The journal's own TWG Coordinator doesn't need to be added
                        here — they're already eligible.
                    </p>

                    @forelse($twgMemberEntries as $entry)
                        <div class="flex items-center justify-between py-3 border-b border-gray-100 last:border-0">
                            <div>
                                <p class="font-medium text-gray-800">
                                    {{ $entry->user->first_name }} {{ $entry->user->last_name }}
                                </p>

                                @if($entry->user->email)
                                    <p class="text-sm text-gray-500">
                                        {{ $entry->user->email }}
                                    </p>
                                @endif
                            </div>

                            <form method="POST"
                                  action="{{ route($routePrefix.'.destroy', [$journal, $entry]) }}"
                                  onsubmit="return confirm('Remove this TWG member from the roster?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm text-red-600 hover:text-red-800">
                                    Remove
                                </button>
                            </form>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">
                            No TWG members on the roster yet.
                        </p>
                    @endforelse
                </div>

            </div>

        </div>
    </div>

    <script>
        function filterUserOptions() {
            const role = document.getElementById('role-select').value;
            const select = document.getElementById('user-select');

            [...select.options].forEach(option => {
                if (!option.dataset.roles) return; // skip the placeholder option
                const roles = option.dataset.roles.split(',');
                option.hidden = !roles.includes(role);
            });

            // If the currently selected option no longer matches, reset to placeholder.
            const selected = select.selectedOptions[0];
            if (selected && selected.hidden) {
                select.value = '';
            }
        }

        document.addEventListener('DOMContentLoaded', filterUserOptions);
    </script>

</x-app-layout>
