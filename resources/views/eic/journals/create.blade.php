<x-app-layout>
    <div class="py-12">
        <div class="max-w-6xl mx-auto bg-white p-8 rounded shadow">
            <h2 class="text-2xl font-bold mb-6">Create New Journal</h2>

            <form action="{{ route('journals.store') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-3 gap-8">
                @csrf
                
                <div class="col-span-2 space-y-4">
                    <input type="text" name="title" placeholder="Journal Title *" class="w-full border p-2 rounded" required>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <input type="text" name="abbreviation" placeholder="Abbreviation *" class="border p-2 rounded" required>
                        <input type="text" name="acronym" placeholder="Acronym *" class="border p-2 rounded" required>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <input type="text" name="online_issn" placeholder="Online ISSN" class="border p-2 rounded">
                        <input type="text" name="print_issn" placeholder="Print ISSN" class="border p-2 rounded">
                    </div>

                    <div class="border-t pt-4 mt-4">
                        <h3 class="font-bold text-lg mb-2">Article Configuration</h3>
                        <div class="grid grid-cols-3 gap-4">
                            <input type="text" name="ref_prefix" placeholder="Prefix (e.g. JOLIT)" class="border p-2 rounded" required>
                            <input type="text" name="ref_year" placeholder="Year (e.g. 2026)" class="border p-2 rounded" required>
                            <input type="number" name="ref_digits" placeholder="Digits (e.g. 3)" class="border p-2 rounded" required>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">Final Format: PREFIX-YEAR-SEQUENCE (e.g., JOLIT-2026-001)</p>
                    </div>
                </div>

                <div class="col-span-1">
                    <label class="block text-center font-bold mb-2">Journal Cover Image</label>
                    <div class="border-2 border-dashed border-gray-300 rounded p-4 text-center h-64 flex flex-col items-center justify-center">
                        <input type="file" name="cover_image" class="w-full">
                        <p class="text-xs text-gray-400 mt-2">jpg, jpeg, or png (200 * 300)</p>
                    </div>
                </div>

                <div class="col-span-3 space-y-4 mt-4">
                    <label class="block font-semibold">Description *</label>
                    <textarea name="description" rows="8" class="w-full border p-2 rounded trumbowyg-editor" required></textarea>
                </div>

                <div class="col-span-3 flex justify-end gap-4 mt-6">
                    <a href="{{ route('journals.index') }}" class="bg-gray-300 px-6 py-2 rounded">Cancel</a>
                    <button type="submit" class="bg-blue-600 text-white px-8 py-2 rounded">Save Journal</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>