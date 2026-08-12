<x-app-layout>
    <div class="py-6 px-4 sm:px-6 max-w-[1100px] mx-auto w-full">
        <x-twg-tracker :manuscript="$manuscript" :viewingStage="$stage" />
 
        <div class="bg-white p-6 shadow sm:rounded-lg">
            <h3 class="font-bold text-gray-900 mb-4">Assign TWG Roles</h3>
            <form method="POST" action="{{ route('twg.manuscripts.assign-roles', $manuscript) }}" class="space-y-4">
                @csrf
                @foreach(['assigned_copyeditor_id' => 'Copyeditor', 'assigned_typesetter_id' => 'Typesetter', 'assigned_proofreader_id' => 'Proofreader'] as $key => $label)
                    <div>
                        <label class="text-sm font-semibold text-gray-700">{{ $label }}</label>
                        <select name="{{ $key }}" required class="w-full border-gray-300 rounded-lg mt-1">
                            <option value="">Select {{ $label }}</option>
                            @foreach($twgMembers as $member)
                                <option value="{{ $member->id }}">{{ $member->first_name }} {{ $member->last_name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <button type="submit" class="bg-indigo-900 text-white px-4 py-2 rounded-lg text-sm font-semibold">
                    Confirm Assignment &amp; Proceed
                </button>
            </form>
        </div>
    </div>
</x-app-layout>

