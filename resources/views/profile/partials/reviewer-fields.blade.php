<div class="border-t border-gray-200 pt-6 mt-6 space-y-5" x-data="{
    keywords: @js($user->reviewerExpertises?->pluck('keyword')->toArray() ?? []),
    newKeyword: '',
    addKeyword() {
        if(this.newKeyword.trim() !== '') {
            let cleaned = this.newKeyword.trim();
            if(!this.keywords.includes(cleaned)) {
                this.keywords.push(cleaned);
            }
            this.newKeyword = '';
        }
    },
    removeKeyword(index) {
        this.keywords.splice(index, 1);
    }
}">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5" x-data="{ availability: @js(old('availability', $user->reviewerProfile->availability ?? 'Available')) }">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Custom Max Paper (Simultaneous)</label>
            <input type="number" name="max_papers" min="1" max="10" value="{{ old('max_papers', $user->reviewerProfile->max_papers ?? 3) }}" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition" />
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Assignment Availability</label>
            <select name="availability" 
                    x-model="availability"
                    :class="{
                        'bg-emerald-50 text-emerald-800 border-emerald-300 font-semibold': availability === 'Available',
                        'bg-red-50 text-red-800 border-red-300 font-semibold': availability === 'Not Available'
                    }"
                    class="w-full border rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] outline-none transition cursor-pointer">
                <option value="Available" class="bg-white text-gray-900">🟢 Available</option>
                <option value="Not Available" class="bg-white text-gray-900">🔴 Not Available</option>
            </select>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Contact Number</label>
            <input type="text" id="reviewer_contact_number" name="contact_number" value="{{ old('contact_number', $user->reviewerProfile->contact_number ?? '') }}" placeholder="+09XXXXXXXXX" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition" />
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">ORCID iD</label>
            <input type="text" id="reviewer_orcid" name="orcid" value="{{ old('orcid', $user->reviewerProfile->orcid ?? '') }}" placeholder="https://orcid.org/" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition" />
        </div>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Institutional / Home Address</label>
        <input type="text" name="address" value="{{ old('address', $user->reviewerProfile->address ?? '') }}" placeholder="Street, City, Province, Country" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition" />
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Primary Academic Subject / Field</label>
        <input type="text" name="subject" value="{{ old('subject', $user->reviewerProfile->subject ?? '') }}" placeholder="e.g. Information Technology" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition" />
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Areas of Expertise (Keywords) *</label>
        <div class="flex gap-2 mt-1">
            <input type="text" x-model="newKeyword" @keydown.enter.prevent="addKeyword()" placeholder="Type a keyword and click Add..." class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition" />
            <button type="button" @click="addKeyword()" class="px-5 py-2.5 bg-[#11244E] text-white rounded-lg text-sm font-semibold hover:bg-[#1E386B] transition shadow-sm cursor-pointer">Add</button>
        </div>
        
        <div class="flex flex-wrap gap-2 mt-3">
            <template x-for="(kw, index) in keywords" :key="index">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                    <span x-text="kw"></span>
                    <input type="hidden" name="expertise[]" :value="kw">
                    <button type="button" @click="removeKeyword(index)" class="ml-2 text-red-500 font-bold hover:text-red-700">&times;</button>
                </span>
            </template>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('form');
        if (form) {
            form.addEventListener('submit', function() {
                const contactInput = document.getElementById('reviewer_contact_number');
                const orcidInput = document.getElementById('reviewer_orcid');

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