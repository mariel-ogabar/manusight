<div class="mt-6 space-y-6">
    <div>
        <x-input-label for="affiliation" value="Institutional Affiliation" />
        <x-text-input id="affiliation" name="affiliation" type="text" class="w-full" :value="old('affiliation', $user->authorProfile->affiliation ?? '')" />
    </div>

    <div class="grid grid-cols-2 gap-4">
        <div><x-input-label for="contact_no" value="Contact Number" />
        <x-text-input id="contact_no" name="contact_no" type="text" class="w-full" :value="old('contact_no', $user->authorProfile->contact_no ?? '')" /></div>
        
        <div><x-input-label for="orcid_id" value="ORCID ID" />
        <x-text-input id="orcid_id" name="orcid_id" type="text" class="w-full" :value="old('orcid_id', $user->authorProfile->orcid_id ?? '')" /></div>
    </div>

    <div><x-input-label for="address" value="Address" />
    <x-text-input id="address" name="address" type="text" class="w-full" :value="old('address', $user->authorProfile->address ?? '')" /></div>

    <div><x-input-label for="biography" value="Biography" />
    <textarea id="biography" name="biography" class="w-full border-gray-300 rounded-md">{{ old('biography', $user->authorProfile->biography ?? '') }}</textarea></div>
</div>