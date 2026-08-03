<div class="mt-6 space-y-5">
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Institutional Affiliation</label>
        <input type="text" name="affiliation" value="{{ old('affiliation', $user->authorProfile->affiliation ?? '') }}" placeholder="e.g. University of the Philippines Diliman" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition">
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Contact Number</label>
            <input type="text" id="contact_no" name="contact_no" value="{{ old('contact_no', $user->authorProfile->contact_no ?? '') }}" placeholder="+09XXXXXXXXX" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition">
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">ORCID ID</label>
            <input type="text" id="orcid_id" name="orcid_id" value="{{ old('orcid_id', $user->authorProfile->orcid_id ?? '') }}" placeholder="https://orcid.org/" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition">
        </div>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
        <input type="text" name="address" value="{{ old('address', $user->authorProfile->address ?? '') }}" placeholder="Street, City, Province, Country" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition">
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Biography</label>
        <textarea name="biography" rows="4" placeholder="Write a short biography about yourself..." class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition resize-none">{{ old('biography', $user->authorProfile->biography ?? '') }}</textarea>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('form');
        if (form) {
            form.addEventListener('submit', function() {
                const contactInput = document.getElementById('contact_no');
                const orcidInput = document.getElementById('orcid_id');

                if (contactInput && contactInput.value.trim() === '09') {
                    contactInput.value = '';
                }
                if (orcidInput && orcidInput.value.trim() === 'https://orcid.org/') {
                    orcidInput.value = '';
                }
            });
        }
    });
</script>