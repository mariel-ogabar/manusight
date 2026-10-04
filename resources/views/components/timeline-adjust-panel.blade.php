{{-- EIC-only. Lives inside the modal's Alpine scope (timelineSchedule()): reads adjust, preview, conflict, error. --}}
<div class="space-y-4">

    <div x-show="error" x-cloak class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-xs text-red-700" role="alert" x-text="error"></div>

    {{-- Locked-stage conflict: nothing is saved until the EIC picks one. --}}
    <div x-show="conflict" x-cloak class="rounded-2xl bg-amber-50 border border-amber-200 px-5 py-4 space-y-3" role="alert">
        <p class="text-xs font-semibold text-amber-900">A locked stage is in the way. Nothing has been saved.</p>
        <template x-if="conflict">
            <ul class="text-xs text-amber-800 space-y-1">
                <template x-for="c in conflict.data.conflicts" :key="c.stage">
                    <li><span class="font-semibold" x-text="cfg.rows[c.stage].label"></span> is locked at <span x-text="fmt(c.locked_start) + ' – ' + fmt(c.locked_end)"></span>, but the earlier change would start it on <span x-text="fmt(c.would_start)"></span>.</li>
                </template>
            </ul>
        </template>
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="choose('unlock_and_shift')" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-amber-600 text-white hover:bg-amber-700 cursor-pointer" x-text="'Unlock ' + conflictLabels() + ' and shift'"></button>
            <button type="button" @click="choose('keep_locked')" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-white border border-amber-300 text-amber-900 hover:bg-amber-100 cursor-pointer" x-text="'Keep ' + conflictLabels() + ' locked'"></button>
            <button type="button" @click="conflict = null" class="px-3 py-1.5 text-xs font-semibold text-gray-600 hover:text-gray-900 cursor-pointer">Cancel</button>
        </div>
    </div>

    <div x-show="adjust" x-cloak class="rounded-2xl border border-gray-200 bg-gray-50 px-5 py-5 space-y-4">
        <p class="text-sm font-bold text-[#11244E]" x-text="'Adjust ' + (adjust ? adjust.label : '')"></p>
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 text-xs">
            <div>
                <label class="block font-semibold text-gray-600 mb-1">ML estimate</label>
                <p class="px-3 py-2 rounded-xl bg-white border border-gray-200 text-gray-500" x-text="adjust && adjust.ml !== null ? adjust.ml + ' days (read only)' : 'None'"></p>
            </div>
            <div>
                <label for="tl-duration" class="block font-semibold text-gray-600 mb-1">Scheduled duration (days)</label>
                <input id="tl-duration" type="number" min="1" max="365" step="1" x-model="adjust.duration" @input="adjust.endDate = ''; queuePreview()" class="w-full px-3 py-2 rounded-xl border border-gray-200 focus:border-[#11244E] focus:ring-[#11244E]">
            </div>
            <div>
                <label class="block font-semibold text-gray-600 mb-1">Or end date</label>
                <input type="date" x-model="adjust.endDate" @input="adjust.duration = ''; queuePreview()" class="w-full px-3 py-2 rounded-xl border border-gray-200 focus:border-[#11244E] focus:ring-[#11244E]">
            </div>
            <div>
                <label class="block font-semibold text-gray-600 mb-1">Reason (optional)</label>
                <input type="text" maxlength="255" x-model="adjust.reason" class="w-full px-3 py-2 rounded-xl border border-gray-200 focus:border-[#11244E] focus:ring-[#11244E]">
            </div>
        </div>

        <div x-show="preview && preview.length" x-cloak class="rounded-xl bg-white border border-gray-200 px-4 py-3">
            <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-2">What changes</p>
            <ul class="text-xs text-gray-700 space-y-1">
                <template x-for="c in (preview || [])" :key="c.stage">
                    <li>
                        <span class="font-semibold" x-text="cfg.rows[c.stage].label"></span>:
                        <span class="font-mono" x-text="fmt(c.previous_start) + ' – ' + fmt(c.previous_end)"></span> to
                        <span class="font-mono font-semibold" x-text="fmt(c.new_start) + ' – ' + fmt(c.new_end)"></span>
                        <span x-show="c.shift_days" class="text-purple-700" x-text="'(' + (c.shift_days > 0 ? '+' : '') + c.shift_days + ' d)'"></span>
                    </li>
                </template>
            </ul>
        </div>

        <div class="flex justify-end gap-2">
            <button type="button" @click="close()" class="px-4 py-2 text-xs font-semibold rounded-xl bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 cursor-pointer">Cancel</button>
            <button type="button" @click="submit()" :disabled="busy" class="px-4 py-2 text-xs font-semibold rounded-xl bg-[#11244E] text-white hover:bg-[#0c1a3a] disabled:opacity-50 cursor-pointer">Save schedule</button>
        </div>
    </div>
</div>
