{{-- Editor / TWG coordinator / publication director. Lives inside the modal's timelineRequest() Alpine scope. --}}
<div x-show="req" x-cloak class="rounded-2xl border border-gray-200 bg-gray-50 px-5 py-5 space-y-4">
    <div>
        <p class="text-sm font-bold text-[#11244E]" x-text="'Request a change to ' + (req ? req.label : '')"></p>
        <p class="text-xs text-gray-500 mt-0.5">Nothing changes until the Editor-in-Chief approves.</p>
    </div>
    <div x-show="reqError" x-cloak class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-xs text-red-700" role="alert" x-text="reqError"></div>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
        <div>
            <label class="block font-semibold text-gray-600 mb-1">Scheduled now</label>
            <p class="px-3 py-2 rounded-xl bg-white border border-gray-200 text-gray-500" x-text="req ? req.current + ' days' : ''"></p>
        </div>
        <div>
            <label for="tl-req-duration" class="block font-semibold text-gray-600 mb-1">Proposed duration (days)</label>
            <input id="tl-req-duration" type="number" min="1" max="365" step="1" x-model="req.duration" class="w-full px-3 py-2 rounded-xl border border-gray-200 focus:border-[#11244E] focus:ring-[#11244E]">
        </div>
        <div>
            <label for="tl-req-reason" class="block font-semibold text-gray-600 mb-1">Reason (required)</label>
            <input id="tl-req-reason" type="text" maxlength="255" x-model="req.reason" class="w-full px-3 py-2 rounded-xl border border-gray-200 focus:border-[#11244E] focus:ring-[#11244E]">
        </div>
    </div>
    <div class="flex justify-end gap-2">
        <button type="button" @click="closeRequest()" class="px-4 py-2 text-xs font-semibold rounded-xl bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 cursor-pointer">Cancel</button>
        <button type="button" @click="submitRequest()" :disabled="reqBusy" class="px-4 py-2 text-xs font-semibold rounded-xl bg-[#11244E] text-white hover:bg-[#0c1a3a] disabled:opacity-50 cursor-pointer">Send request</button>
    </div>
</div>
