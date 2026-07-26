<x-app-layout>
    @php
        $user = auth()->user();
        $isEic = $user && $user->hasRole('eic');
        $authorProfile = $user->authorProfile;
    @endphp

    <div class="py-10 px-4 sm:px-6 lg:px-8 max-w-4xl mx-auto w-full">
        
        <!-- Header Section -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-[#11244E]">Account Settings</h1>
            <p class="text-gray-500 mt-1 text-sm">Manage your profile and account preferences.</p>
        </div>

        <!-- Tabs Navigation -->
        <div class="border-b border-gray-200 mb-6">
            <nav class="-mb-px flex space-x-8" aria-label="Tabs">
                <button onclick="switchTab('profile')" id="tab-profile" class="border-[#11244E] text-[#11244E] whitespace-nowrap py-4 px-1 border-b-2 font-semibold text-sm flex items-center gap-2 transition-colors cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span class="pointer-events-none">Profile Information</span>
                </button>
                <button onclick="switchTab('password')" id="tab-password" class="border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm flex items-center gap-2 transition-colors cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    <span class="pointer-events-none">Change Password</span>
                </button>
            </nav>
        </div>

        <!-- TAB CONTENT 1: Profile Information -->
        <div id="content-profile" class="block">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 sm:p-8">
                
                <!-- Profile Header Info -->
                <div class="flex items-center gap-4 mb-8">
                    <div class="w-14 h-14 rounded-full bg-[#11244E] text-white flex items-center justify-center font-bold text-xl uppercase shadow-sm">
                        {{ substr($user->first_name, 0, 1) }}
                    </div>
                    <div>
                        <h2 class="font-bold text-lg text-gray-900">{{ $user->first_name }} {{ $user->last_name }}</h2>
                        <p class="text-sm text-gray-500 capitalize">
                            @if($isEic)
                                Editor-in-Chief · {{ $user->email }}
                            @else
                                {{ $user->role->role_name ?? 'Author' }} - {{ $user->email }}
                            @endif
                        </p>
                    </div>
                </div>

                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('patch')
                    
                    <div class="space-y-5">
                        @if($isEic)
                            <!-- EIC Specific Layout Fields matching Figma -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                                    <input type="text" name="name" value="{{ old('name', $user->first_name . ' ' . $user->last_name) }}" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition" required>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                                    <input type="email" name="email" value="{{ old('email', $user->email) }}" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition" required>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Journal / Institution</label>
                                <input type="text" name="institution" value="{{ old('institution', $user->institution ?? '') }}" placeholder="Enter journal or institution name" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Area of Specialization</label>
                                <input type="text" name="specialization" value="{{ old('specialization', $user->specialization ?? '') }}" placeholder="Enter area of specialization" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition">
                            </div>
                        @else
                            <!-- Author Specific Fields -->
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-5">
                                <div class="sm:col-span-5">
                                    <label class="block text-sm font-medium text-gray-700 mb-1">First Name</label>
                                    <input type="text" name="first_name" value="{{ old('first_name', $user->first_name) }}" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition" required>
                                </div>
                                <div class="sm:col-span-5">
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Last Name</label>
                                    <input type="text" name="last_name" value="{{ old('last_name', $user->last_name) }}" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition" required>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 mb-1">M.I.</label>
                                    <input type="text" name="middle_initial" value="{{ old('middle_initial', $user->middle_initial) }}" maxlength="2" placeholder="A." class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition">
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                                <input type="email" name="email" value="{{ old('email', $user->email) }}" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition" required>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Institutional Affiliation</label>
                                <input type="text" name="affiliation" value="{{ old('affiliation', $authorProfile->affiliation ?? '') }}" placeholder="e.g. University of the Philippines Diliman" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Contact Number</label>
                                    <input type="text" name="contact_no" value="{{ old('contact_no', $authorProfile->contact_no ?? $user->contact_number) }}" placeholder="+63 917 123 4567" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">ORCID ID</label>
                                    <input type="text" name="orcid_id" value="{{ old('orcid_id', $authorProfile->orcid_id ?? $user->orcid_id) }}" placeholder="0000-0000-0000-0000" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition">
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                                <input type="text" name="address" value="{{ old('address', $authorProfile->address ?? $user->address) }}" placeholder="Street, City, Province, Country" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Biography</label>
                                <textarea name="biography" rows="4" placeholder="Write a short biography about yourself..." class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition resize-none">{{ old('biography', $authorProfile->biography ?? $user->biography) }}</textarea>
                            </div>
                        @endif
                    </div>

                    <!-- Actions -->
                    <div class="mt-8 flex items-center justify-end gap-3">
                        <button type="button" class="px-5 py-2.5 border border-gray-300 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50 transition cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="px-5 py-2.5 bg-[#11244E] text-white rounded-lg text-sm font-semibold hover:bg-[#1E386B] transition shadow-sm flex items-center gap-2 cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                            </svg>
                            <span class="pointer-events-none">Save Changes</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- TAB CONTENT 2: Change Password -->
        <div id="content-password" class="hidden">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 sm:p-8 max-w-2xl">
                
                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    @method('put')

                    <div class="space-y-5">
                        <!-- Current Password -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Current Password</label>
                            <input type="password" name="current_password" placeholder="Enter current password" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition" required>
                        </div>

                        <!-- New Password -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
                            <input type="password" name="password" placeholder="At least 8 characters" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition" required>
                        </div>

                        <!-- Confirm New Password -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password</label>
                            <input type="password" name="password_confirmation" placeholder="Re-enter new password" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-[#11244E] focus:border-[#11244E] outline-none transition" required>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="mt-8 flex items-center justify-end gap-3">
                        <button type="reset" class="px-5 py-2.5 border border-gray-300 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50 transition cursor-pointer">
                            Clear
                        </button>
                        <button type="submit" class="px-5 py-2.5 bg-[#8792A3] text-white rounded-lg text-sm font-semibold hover:bg-gray-500 transition shadow-sm flex items-center gap-2 cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                            <span class="pointer-events-none">Update Password</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <!-- JavaScript for Tab Switching -->
    <script>
        function switchTab(tabName) {
            const profileTab = document.getElementById('tab-profile');
            const passwordTab = document.getElementById('tab-password');
            const profileContent = document.getElementById('content-profile');
            const passwordContent = document.getElementById('content-password');

            if (tabName === 'profile') {
                // Style Active Tab
                profileTab.classList.add('border-[#11244E]', 'text-[#11244E]', 'font-semibold');
                profileTab.classList.remove('border-transparent', 'text-gray-500', 'font-medium');
                
                // Style Inactive Tab
                passwordTab.classList.remove('border-[#11244E]', 'text-[#11244E]', 'font-semibold');
                passwordTab.classList.add('border-transparent', 'text-gray-500', 'font-medium');
                
                // Toggle Content
                profileContent.classList.remove('hidden');
                passwordContent.classList.add('hidden');
            } else if (tabName === 'password') {
                // Style Active Tab
                passwordTab.classList.add('border-[#11244E]', 'text-[#11244E]', 'font-semibold');
                passwordTab.classList.remove('border-transparent', 'text-gray-500', 'font-medium');
                
                // Style Inactive Tab
                profileTab.classList.remove('border-[#11244E]', 'text-[#11244E]', 'font-semibold');
                profileTab.classList.add('border-transparent', 'text-gray-500', 'font-medium');
                
                // Toggle Content
                passwordContent.classList.remove('hidden');
                profileContent.classList.add('hidden');
            }
        }
    </script>
</x-app-layout>