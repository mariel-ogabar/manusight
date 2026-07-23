<div class="border-t border-gray-200 pt-6 mt-6" x-data="{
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
    
    <div class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <x-input-label for="contact_number" value="Contact Number" />
                <x-text-input id="contact_number" name="contact_number" type="text" class="mt-1 block w-full" :value="old('contact_number', $user->reviewerProfile->contact_number ?? '')" />
            </div>
            <div>
                <x-input-label for="orcid" value="ORCID iD" />
                <x-text-input id="orcid" name="orcid" type="text" class="mt-1 block w-full" :value="old('orcid', $user->reviewerProfile->orcid ?? '')" />
            </div>
        </div>

        <div>
            <x-input-label for="address" value="Institutional / Home Address" />
            <x-text-input id="address" name="address" type="text" class="mt-1 block w-full" :value="old('address', $user->reviewerProfile->address ?? '')" />
        </div>

        <div>
            <x-input-label for="subject" value="Primary Academic Subject / Field" />
            <x-text-input id="subject" name="subject" type="text" class="mt-1 block w-full" :value="old('subject', $user->reviewerProfile->subject ?? '')" />
        </div>

        <div>
            <x-input-label value="Areas of Expertise (Keywords) *" />
            <div class="flex gap-2 mt-1">
                <x-text-input x-model="newKeyword" @keydown.enter.prevent="addKeyword()" placeholder="Type a keyword and click Add..." class="w-full" />
                <button type="button" @click="addKeyword()" class="px-4 py-2 bg-indigo-900 text-white rounded-md text-sm font-semibold">Add</button>
            </div>
            
            <div class="flex flex-wrap gap-2 mt-2">
                <template x-for="(kw, index) in keywords" :key="index">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm bg-gray-100 text-gray-800">
                        <span x-text="kw"></span>
                        <input type="hidden" name="expertise[]" :value="kw">
                        <button type="button" @click="removeKeyword(index)" class="ml-2 text-red-500 font-bold">&times;</button>
                    </span>
                </template>
            </div>
        </div>
    </div>
</div>