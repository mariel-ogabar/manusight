<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Create New Journal') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-6xl mx-auto bg-white p-8 rounded shadow">
            <h2 class="text-2xl font-bold mb-6">Create New Journal</h2>
            
            <form action="{{ route('publication-director.journals.store') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-3 gap-8">
                @csrf
                
                <div class="col-span-2 space-y-4">
                    <div>
                        <label class="block font-medium text-gray-700 mb-1">Journal Title *</label>
                        <input type="text" name="title" value="{{ old('title') }}" class="w-full border p-2 rounded" required>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block font-medium text-gray-700 mb-1">Abbreviation *</label>
                            <input type="text" name="abbreviation" value="{{ old('abbreviation') }}" class="w-full border p-2 rounded" required>
                        </div>
                        <div>
                            <label class="block font-medium text-gray-700 mb-1">Acronym *</label>
                            <input type="text" name="acronym" value="{{ old('acronym') }}" class="w-full border p-2 rounded" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block font-medium text-gray-700 mb-1">Online ISSN</label>
                            <input type="text" name="online_issn" value="{{ old('online_issn') }}" class="w-full border p-2 rounded">
                        </div>
                        <div>
                            <label class="block font-medium text-gray-700 mb-1">Print ISSN</label>
                            <input type="text" name="print_issn" value="{{ old('print_issn') }}" class="w-full border p-2 rounded">
                        </div>
                    </div>

                    <div class="border-t pt-4 mt-4">
                        <h3 class="font-bold text-lg mb-2">Article Configuration</h3>
                        <div class="grid grid-cols-3 gap-4">
                            <div>
                                <label class="block font-medium text-gray-700 mb-1">Prefix</label>
                                <input type="text" name="ref_prefix" value="{{ old('ref_prefix') }}" class="w-full border p-2 rounded" required>
                            </div>
                            <div>
                                <label class="block font-medium text-gray-700 mb-1">Year</label>
                                <input type="text" name="ref_year" value="{{ old('ref_year') }}" class="w-full border p-2 rounded" required>
                            </div>
                            <div>
                                <label class="block font-medium text-gray-700 mb-1">Digits</label>
                                <input type="number" name="ref_digits" value="{{ old('ref_digits') }}" class="w-full border p-2 rounded" required>
                            </div>
                        </div>
                    </div>

                    <div class="border-t pt-4 mt-4">
                        <h3 class="font-bold text-lg mb-2">Associated Subject Areas</h3>
                        <p class="text-xs text-gray-500 mb-3">Select the fields and disciplines covered by this journal.</p>
                        
                        <div class="border border-gray-200 rounded p-4 bg-gray-50 max-h-56 overflow-y-auto space-y-2">
                            @forelse($subjectAreas as $area)
                                <label class="flex items-center space-x-2 text-xs text-gray-700 cursor-pointer">
                                    <input type="checkbox" name="subject_areas[]" value="{{ $area->id }}" 
                                        {{ (is_array(old('subject_areas')) && in_array($area->id, old('subject_areas'))) ? 'checked' : '' }}
                                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    <span class="font-medium">{{ $area->name }}</span>
                                </label>
                            @empty
                                <p class="text-xs text-gray-400">No subject areas found. Please add in master list first.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="col-span-1">
                    <label class="block text-center font-bold mb-2">Journal Cover Image</label>
                    <div id="preview-container" class="border-2 border-dashed border-gray-300 rounded p-4 text-center h-64 flex flex-col items-center justify-center relative overflow-hidden">
                        <img id="image-preview" src="#" class="h-full object-cover hidden">
                        <span id="placeholder-text" class="text-xs text-gray-400">Click to upload or drag image</span>
                        <input type="file" name="cover_image" id="file-input" class="absolute inset-0 opacity-0 cursor-pointer" accept="image/*">
                    </div>

                    <div class="mt-4 p-4 bg-gray-50 rounded border">
                        <label class="flex items-center space-x-3">
                            <input type="checkbox" name="is_active" value="1" 
                                {{ old('is_active', $journal->is_active ?? false) ? 'checked' : '' }}
                                class="form-checkbox h-5 w-5 text-blue-600">
                            <span class="font-bold text-gray-700">Open Journal for Submissions</span>
                        </label>
                        <p class="text-xs text-gray-500 mt-1">If checked, authors will be able to see this journal and submit manuscripts.</p>
                    </div>

                     
                    <div class="mt-4 p-4 bg-gray-50 rounded border space-y-4">
                        <h3 class="font-bold text-gray-700">Journal Settings</h3>
                    
                        <div>
                            <label class="block font-medium text-gray-700 mb-1">Editor-in-Chief</label>
                            <select name="eic_id" class="w-full border p-2 rounded">
                                <option value="">— Unassigned —</option>
                                @foreach($eicUsers as $user)
                                    <option value="{{ $user->id }}" {{ old('eic_id') == $user->id ? 'selected' : '' }}>
                                        {{ $user->first_name }} {{ $user->last_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    
                        <div>
                            <label class="block font-medium text-gray-700 mb-1">TWG Coordinator</label>
                            <select name="twg_coordinator_id" class="w-full border p-2 rounded">
                                <option value="">— Unassigned —</option>
                                @foreach($twgUsers as $user)
                                    <option value="{{ $user->id }}" {{ old('twg_coordinator_id') == $user->id ? 'selected' : '' }}>
                                        {{ $user->first_name }} {{ $user->last_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="col-span-3 space-y-4 mt-4">
                    <label class="block font-semibold">Description *</label>
                    <textarea name="description" rows="8" class="w-full border p-2 rounded trumbowyg-editor" required>{{ old('description') }}</textarea>
                </div>

                <div class="col-span-3 flex justify-end gap-4 mt-6">
                    <a href="{{ route('publication-director.journals.index') }}" class="bg-gray-300 px-6 py-2 rounded">Cancel</a>
                    <button type="submit" class="bg-blue-600 text-white px-8 py-2 rounded">Save Journal</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>

<script>
    document.getElementById('file-input').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(event) {
                const img = document.getElementById('image-preview');
                img.src = event.target.result;
                img.classList.remove('hidden');
                document.getElementById('placeholder-text').classList.add('hidden');
            }
            reader.readAsDataURL(file);
        }
    });
</script>