<section>
    <form id="send-verification" method="post" action="{{ route('verification.send') }}">@csrf</form>

    <form method="post" action="{{ route('profile.update') }}" class="space-y-5">
        @csrf
        @method('patch')

        <!-- PROFILE HEADER SECTION (Two-layer Name & Email with larger font) -->
        <div class="flex items-center gap-4 mb-6 pb-6 border-b border-gray-100">
            <div class="w-16 h-16 rounded-full bg-[#11244E] text-white flex items-center justify-center text-xl font-bold shadow-sm">
                {{ strtoupper(substr($user->name ?? 'U', 0, 1)) }}
            </div>
            <div class="flex flex-col justify-center">
                <span class="text-base font-bold text-gray-900 leading-tight">{{ $user->name ?? 'User Name' }}</span>
                <span class="text-xs text-gray-500 mt-1">{{ $user->email ?? 'email@example.com' }}</span>
            </div>
        </div>

        <!-- Full Name & Email Address (2 Columns) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <x-input-label for="name" value="Full Name" class="text-xs font-semibold text-gray-700 mb-1.5" />
                <x-text-input id="name" name="name" type="text" class="w-full text-sm py-2 px-3 border-gray-200 rounded-lg focus:ring-1 focus:ring-[#11244E]" :value="old('name', ($user->first_name ?? '') . ' ' . ($user->last_name ?? $user->name))" required />
            </div>

            <div>
                <x-input-label for="email" value="Email Address" class="text-xs font-semibold text-gray-700 mb-1.5" />
                <x-text-input id="email" name="email" type="email" class="w-full text-sm py-2 px-3 border-gray-200 rounded-lg focus:ring-1 focus:ring-[#11244E]" :value="old('email', $user->email)" required />
            </div>
        </div>

        <!-- Affiliation & Position (2 Columns) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <x-input-label for="affiliation" value="Affiliation" class="text-xs font-semibold text-gray-700 mb-1.5" />
                <x-text-input id="affiliation" name="affiliation" type="text" class="w-full text-sm py-2 px-3 border-gray-200 rounded-lg focus:ring-1 focus:ring-[#11244E] placeholder:text-gray-400" placeholder="Ex. University of the Philippines" :value="old('affiliation', $user->affiliation ?? '')" />
            </div>

            <div>
                <x-input-label for="position" value="Position" class="text-xs font-semibold text-gray-700 mb-1.5" />
                <x-text-input id="position" name="position" type="text" class="w-full text-sm py-2 px-3 border-gray-200 rounded-lg focus:ring-1 focus:ring-[#11244E] placeholder:text-gray-400" placeholder="Ex. Associate Professor" :value="old('position', $user->position ?? '')" />
            </div>
        </div>

        <!-- Location -->
        <div>
            <x-input-label for="location" value="Location" class="text-xs font-semibold text-gray-700 mb-1.5" />
            <x-text-input id="location" name="location" type="text" class="w-full text-sm py-2 px-3 border-gray-200 rounded-lg focus:ring-1 focus:ring-[#11244E] placeholder:text-gray-400" placeholder="Ex. Quezon City, Philippines" :value="old('location', $user->location ?? '')" />
        </div>

        <!-- Areas of Expertise Tags Manager -->
        <div>
            <x-input-label value="Areas of Expertise" class="text-xs font-semibold text-gray-700 mb-1.5" />
            <div class="flex flex-wrap gap-2 mb-2">
                <span class="inline-flex items-center gap-1.5 bg-blue-50 text-blue-700 px-3 py-1 rounded-full text-xs font-medium border border-blue-100">
                    Machine Learning 
                    <button type="button" class="text-blue-400 hover:text-blue-600 font-bold">&times;</button>
                </span>
                <span class="inline-flex items-center gap-1.5 bg-blue-50 text-blue-700 px-3 py-1 rounded-full text-xs font-medium border border-blue-100">
                    Data Science 
                    <button type="button" class="text-blue-400 hover:text-blue-600 font-bold">&times;</button>
                </span>
                <span class="inline-flex items-center gap-1.5 bg-blue-50 text-blue-700 px-3 py-1 rounded-full text-xs font-medium border border-blue-100">
                    Computer Networks 
                    <button type="button" class="text-blue-400 hover:text-blue-600 font-bold">&times;</button>
                </span>
            </div>
            <div class="flex gap-2">
                <input type="text" placeholder="Ex. Machine Learning, Climate Science" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-xs outline-none focus:ring-1 focus:ring-[#11244E]">
                <button type="button" class="bg-[#11244E] hover:bg-[#1E386B] text-white px-4 py-2 rounded-lg font-bold text-xs transition shadow-2xs whitespace-nowrap cursor-pointer">
                    + Add
                </button>
            </div>
        </div>

        <!-- Professional Biography -->
        <div>
            <x-input-label for="biography" value="Professional Biography" class="text-xs font-semibold text-gray-700 mb-1.5" />
            <textarea id="biography" name="biography" rows="4" class="w-full text-sm py-2 px-3 border border-gray-200 rounded-lg focus:ring-1 focus:ring-[#11244E] placeholder:text-gray-400 outline-none" placeholder="Write a brief professional biography (education, research interests, publications, etc.)">{{ old('biography', $user->biography ?? '') }}</textarea>
        </div>

        <!-- Buttons Footer (Bottom Right) -->
        <div class="flex items-center justify-end gap-3 pt-6 border-t border-gray-100 mt-6">
            <a href="{{ route('reviewer.dashboard') }}" class="px-5 py-2 border border-gray-300 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50 transition-colors">
                Cancel
            </a>
            <button type="submit" class="inline-flex items-center px-5 py-2 bg-[#11244E] text-white rounded-lg text-sm font-medium hover:bg-[#1E386B] transition-colors shadow-sm cursor-pointer">
                <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                </svg>
                Save Changes
            </button>

            @if (session('status') === 'profile-updated')
                <p x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 2000)" class="text-xs text-green-600 font-medium ml-2">Saved.</p>
            @endif
        </div>
    </form>
</section>