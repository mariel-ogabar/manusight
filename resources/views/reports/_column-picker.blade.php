{{-- Choose which columns appear on screen and in the PDF. Expects $availableColumns and $selectedKeys. --}}
<div class="mt-4 pt-3 border-t border-gray-100">
    <div class="flex items-center justify-between mb-2">
        <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Information to include</span>
        <span class="text-[11px]">
            <button type="button" class="text-[#11244E] font-bold hover:underline"
                    onclick="this.closest('form').querySelectorAll('input[name=&quot;columns[]&quot;]').forEach(c => c.checked = true)">Select all</button>
            <span class="text-gray-300 mx-1">|</span>
            <button type="button" class="text-[#11244E] font-bold hover:underline"
                    onclick="this.closest('form').querySelectorAll('input[name=&quot;columns[]&quot;]').forEach(c => c.checked = false)">Clear</button>
        </span>
    </div>
    <div class="flex flex-wrap gap-x-5 gap-y-2">
        @foreach($availableColumns as $key => $label)
            <label class="inline-flex items-center gap-1.5 text-xs text-gray-700 cursor-pointer">
                <input type="checkbox" name="columns[]" value="{{ $key }}"
                       class="rounded border-gray-300 text-[#11244E]"
                       @checked(in_array($key, $selectedKeys))>
                {{ $label }}
            </label>
        @endforeach
    </div>
    <p class="text-[11px] text-gray-400 mt-2">If nothing is ticked, all information is shown. The PDF uses the same selection.</p>
</div>
