<!-- Reviewer-Specific Profile Fields -->
<div class="space-y-5" x-data="{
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
    <!-- Custom Max Papers & Assignment Availability -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5" x-data="{ availability: @js(old('availability', $user->reviewerProfile->availability ?? 'Available')) }">
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Custom Max Paper (Simultaneous)</label>
            <input type="number" name="max_papers" min="1" max="10" value="{{ old('max_papers', $user->reviewerProfile->max_papers ?? 3) }}" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm outline-none transition" />
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Assignment Availability</label>
            <select name="availability" 
                    x-model="availability"
                    :class="{
                        'bg-emerald-50 text-emerald-800 border-emerald-300 font-semibold': availability === 'Available',
                        'bg-red-50 text-red-800 border-red-300 font-semibold': availability === 'Not Available'
                    }"
                    class="w-full border border-gray-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm outline-none transition cursor-pointer">
                <option value="Available" class="bg-white text-gray-900">🟢 Available</option>
                <option value="Not Available" class="bg-white text-gray-900">🔴 Not Available</option>
            </select>
        </div>
    </div>

    <!-- Contact Number & ORCID iD -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Contact Number</label>
            <input type="text" id="reviewer_contact_number" name="contact_number" value="{{ old('contact_number', $user->reviewerProfile->contact_number ?? '') }}" placeholder="+09XXXXXXXXX" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm outline-none transition" />
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">ORCID iD</label>
            <input type="text" id="reviewer_orcid" name="orcid" value="{{ old('orcid', $user->reviewerProfile->orcid ?? '') }}" placeholder="https://orcid.org/" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm outline-none transition" />
        </div>
    </div>

    <!-- Institutional / Home Address -->
    <div>
        <label class="block text-xs font-bold text-gray-700 mb-1">Institutional / Home Address</label>
        <input type="text" name="address" value="{{ old('address', $user->reviewerProfile->address ?? '') }}" placeholder="Street, City, Province, Country" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm outline-none transition" />
    </div>

    <!-- Assigned Subject Areas -->
    <div x-data="{
        selectedSubjectId: '',
        subjectAreas: @js(($user->subjectAreas ?? collect())->map(fn($item) => ['id' => $item->id, 'name' => $item->name])->toArray()),
        allSubjects: @js(\App\Models\SubjectArea::all()->map(fn($item) => ['id' => $item->id, 'name' => $item->name])->toArray()),
        
        addSubject() {
            if (this.selectedSubjectId !== '') {
                let found = this.allSubjects.find(s => s.id == this.selectedSubjectId);
                if (found && !this.subjectAreas.some(s => s.id == found.id)) {
                    this.subjectAreas.push(found);
                }
                this.selectedSubjectId = '';
            }
        },
        removeSubject(index) {
            this.subjectAreas.splice(index, 1);
        }
    }">
        <label class="block text-xs font-bold text-gray-700 mb-1">Assigned Subject Areas *</label>
        <div class="flex gap-2 mt-1">
            <select x-model="selectedSubjectId" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm outline-none bg-white transition cursor-pointer">
                <option value="" disabled selected>Select a subject area to add...</option>
                <template x-for="subject in allSubjects" :key="subject.id">
                    <option :value="subject.id" x-text="subject.name"></option>
                </template>
            </select>
            <button type="button" @click="addSubject()" class="px-4 py-2 bg-[#11244E] text-white rounded-xl text-xs font-semibold hover:bg-[#1E386B] transition shadow-sm cursor-pointer">Add</button>
        </div>
        
        <div class="flex flex-wrap gap-2 mt-3">
            <template x-for="(sub, index) in subjectAreas" :key="sub.id">
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                    <span x-text="sub.name"></span>
                    <input type="hidden" name="subject_areas[]" :value="sub.id">
                    <button type="button" @click="removeSubject(index)" class="ml-2 text-red-500 font-bold hover:text-red-700 cursor-pointer">&times;</button>
                </span>
            </template>
        </div>
    </div>

    <!-- Areas of Expertise (Keywords) -->
    <div>
        <label class="block text-xs font-bold text-gray-700 mb-1">Areas of Expertise (Keywords) *</label>
        <div class="flex gap-2 mt-1">
            <input type="text" x-model="newKeyword" @keydown.enter.prevent="addKeyword()" placeholder="Type a keyword and click Add..." class="w-full border border-gray-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm outline-none transition" />
            <button type="button" @click="addKeyword()" class="px-4 py-2 bg-[#11244E] text-white rounded-xl text-xs font-semibold hover:bg-[#1E386B] transition shadow-sm cursor-pointer">Add</button>
        </div>
        
        <div class="flex flex-wrap gap-2 mt-3">
            <template x-for="(kw, index) in keywords" :key="index">
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                    <span x-text="kw"></span>
                    <input type="hidden" name="expertise[]" :value="kw">
                    <button type="button" @click="removeKeyword(index)" class="ml-2 text-red-500 font-bold hover:text-red-700 cursor-pointer">&times;</button>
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