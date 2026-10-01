<x-app-layout>
    <div class="max-w-[1200px] mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 font-sans text-xs space-y-6">
        
        <div>
            <a href="{{ route($backRoute, $journal) }}" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-900 mb-2 transition">
                ← Back
            </a>
            <h1 class="text-xl font-bold text-[#11244E]">Journal Roster</h1>
            <p class="text-xs text-gray-600 mt-0.5">{{ $journal->title }}</p>
        </div>

        <div class="space-y-6">

            <div class="bg-blue-50/60 border border-blue-100 rounded-2xl p-5 text-blue-900 shadow-xs space-y-2">
                <p class="leading-relaxed">
                    The roster is the pool of people you can assign as an editor or TWG member on this
                    journal's manuscripts. Add someone here first, and they'll then show up as an option
                    when assigning an editor, copyeditor, or typesetter. This is separate from
                    <span class="font-semibold">"View Staff"</span>, which only shows who is currently
                    assigned to a manuscript right now. Reviewers aren't managed here — every reviewer
                    in the app is automatically eligible for invitation on any journal, based on
                    keyword/expertise match with the manuscript.
                </p>
            </div>

            @if (session('success'))
                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-5 py-4 shadow-xs">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-2xl bg-red-50 border border-red-200 text-red-800 px-5 py-4 shadow-xs">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- ================= ADD TO ROSTER ================= --}}
            <div class="bg-white rounded-2xl shadow-xs border border-gray-200 p-6 space-y-5">
                <div class="pb-3 border-b border-gray-100">
                    <h3 class="text-sm font-bold text-[#11244E]">
                        Add Someone to the Roster
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Pick someone who already has an account, or invite a brand-new person by email.
                    </p>
                </div>

                <form method="POST" action="{{ route($routePrefix.'.store', $journal) }}" class="space-y-5">
                    @csrf

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">Add as</label>
                        <select name="role" id="role-select" class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]" required
                                onchange="filterUserOptions()">
                            <option value="editor">Editor</option>
                            <option value="twg_member">TWG Member</option>
                        </select>
                    </div>

                    <div class="flex gap-6 text-xs text-gray-700">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="mode" value="existing" checked class="text-[#11244E] focus:ring-[#11244E]"
                                   onchange="document.getElementById('invite-fields').classList.add('hidden'); document.getElementById('existing-fields').classList.remove('hidden');">
                            Someone who already has an account
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="mode" value="invite" class="text-[#11244E] focus:ring-[#11244E]"
                                   onchange="document.getElementById('existing-fields').classList.add('hidden'); document.getElementById('invite-fields').classList.remove('hidden');">
                            Invite a new person by email
                        </label>
                    </div>

                    <div id="existing-fields">
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5">Person</label>
                        <select name="user_id" id="user-select" class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]">
                            <option value="" disabled selected>Select a person…</option>
                            @foreach ($eligibleUsers as $eligible)
                                <option value="{{ $eligible['id'] }}"
                                        data-roles="{{ $eligible['roles']->implode(',') }}">
                                    {{ $eligible['name'] }}{{ $eligible['email'] ? ' — '.$eligible['email'] : '' }}
                                </option>
                            @endforeach
                        </select>
                        @if ($eligibleUsers->isEmpty())
                            <p class="text-xs text-gray-400 mt-1.5">
                                No one currently holds the Editor or TWG Member role. Use "Invite a
                                new person by email" instead.
                            </p>
                        @endif
                    </div>

                    <div id="invite-fields" class="hidden grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">First Name</label>
                            <input type="text" name="first_name" class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Last Name</label>
                            <input type="text" name="last_name" class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Middle Initial</label>
                            <input type="text" name="middle_initial" maxlength="5" class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">Email</label>
                            <input type="email" name="email" class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]">
                        </div>
                        <p class="md:col-span-2 text-xs text-gray-400">
                            They'll receive an email invite to set up their account and password.
                        </p>
                    </div>

                    <div>
                        <button type="submit"
                                class="inline-flex items-center px-4 py-2 bg-[#11244E] hover:bg-[#1E386B] text-white text-xs font-semibold rounded-xl transition shadow-xs">
                            Add to Roster
                        </button>
                    </div>
                </form>
            </div>

            {{-- ================= CURRENT ROSTER ================= --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                {{-- EDITORS --}}
                <div class="bg-white rounded-2xl shadow-xs border border-gray-200 p-6 space-y-4">
                    <div class="pb-3 border-b border-gray-100">
                        <h3 class="text-sm font-bold text-[#11244E]">
                            Editors on the Roster
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Eligible to be assigned as editor on this journal's manuscripts.
                        </p>
                    </div>

                    <div class="divide-y divide-gray-100">
                        @forelse($editorEntries as $entry)
                            <div class="flex items-center justify-between py-3 first:pt-0 last:pb-0">
                                <div>
                                    <p class="font-semibold text-gray-900">
                                        {{ $entry->user->first_name }} {{ $entry->user->last_name }}
                                    </p>

                                    @if($entry->user->email)
                                        <p class="text-xs text-gray-500 font-mono mt-0.5">
                                            {{ $entry->user->email }}
                                        </p>
                                    @endif
                                </div>

                                <form method="POST"
                                      action="{{ route($routePrefix.'.destroy', [$journal, $entry]) }}"
                                      onsubmit="return confirm('Remove this editor from the roster?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white text-xs font-semibold rounded-xl transition shadow-xs">
                                        Remove
                                    </button>
                                </form>
                            </div>
                        @empty
                            <p class="text-xs text-gray-500 py-2">
                                No editors on the roster yet.
                            </p>
                        @endforelse
                    </div>
                </div>

                {{-- TWG MEMBERS --}}
                <div class="bg-white rounded-2xl shadow-xs border border-gray-200 p-6 space-y-4">
                    <div class="pb-3 border-b border-gray-100">
                        <h3 class="text-sm font-bold text-[#11244E]">
                            TWG Members on the Roster
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Eligible to be assigned as Copyeditor or Typesetter on this journal's manuscripts. The journal's own TWG Coordinator doesn't need to be added here — they're already eligible.
                        </p>
                    </div>

                    <div class="divide-y divide-gray-100">
                        @forelse($twgMemberEntries as $entry)
                            <div class="flex items-center justify-between py-3 first:pt-0 last:pb-0">
                                <div>
                                    <p class="font-semibold text-gray-900">
                                        {{ $entry->user->first_name }} {{ $entry->user->last_name }}
                                    </p>

                                    @if($entry->user->email)
                                        <p class="text-xs text-gray-500 font-mono mt-0.5">
                                            {{ $entry->user->email }}
                                        </p>
                                    @endif
                                </div>

                                <form method="POST"
                                      action="{{ route($routePrefix.'.destroy', [$journal, $entry]) }}"
                                      onsubmit="return confirm('Remove this TWG member from the roster?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white text-xs font-semibold rounded-xl transition shadow-xs">
                                        Remove
                                    </button>
                                </form>
                            </div>
                        @empty
                            <p class="text-xs text-gray-500 py-2">
                                No TWG members on the roster yet.
                            </p>
                        @endforelse
                    </div>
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