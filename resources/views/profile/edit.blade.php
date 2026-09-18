<x-app-layout>
    @php
        $user = auth()->user();
        $isEic = $user && $user->hasRole('eic');
    @endphp

    <!-- Main Container Wrapper -->
    <div class="max-w-[1200px] mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 font-sans text-xs space-y-6">
        
        <!-- Header & Navigation Section -->
        <div>
            <a href="{{ route('dashboard') }}" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-900 mb-2 transition">
                ← Back to Dashboard
            </a>
            <h1 class="text-xl font-bold text-[#11244E]">Account Settings</h1>
            <p class="text-xs text-gray-600 mt-0.5">Manage your profile and account preferences.</p>
        </div>

        <!-- Tabbed Container Card & Navigation -->
        <div class="bg-white rounded-2xl shadow-xs border border-gray-200 p-6 space-y-5">
            <div class="border-b border-gray-200 pb-3">
                <nav class="flex gap-8" aria-label="Journal Details">
                    <button onclick="switchTab('profile')" id="tab-profile" class="journal-tab py-2 border-b-2 border-[#11244E] text-[#11244E] text-xs font-semibold transition cursor-pointer flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        <span class="pointer-events-none">Profile Information</span>
                    </button>
                    <button onclick="switchTab('password')" id="tab-password" class="journal-tab py-2 border-b-2 border-transparent text-gray-500 hover:text-gray-700 text-xs font-semibold transition cursor-pointer flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <span class="pointer-events-none">Change Password</span>
                    </button>
                </nav>
            </div>

            <!-- TAB CONTENT 1: Profile Information -->
            <div id="content-profile" class="block space-y-6">
                <!-- Profile Header Info -->
                <div class="flex items-center gap-4 mb-6">
                    <div class="w-12 h-12 rounded-full bg-[#11244E] text-white flex items-center justify-center font-bold text-base uppercase shadow-xs">
                        {{ substr($user->first_name, 0, 1) }}
                    </div>
                    <div>
                        <h2 class="font-bold text-sm text-gray-900">{{ $user->first_name }} {{ $user->last_name }}</h2>
                        <p class="text-xs text-gray-500 capitalize">
                            @if($isEic)
                                Editor-in-Chief · {{ $user->email }}
                            @else
                                {{ $user->getRoleNames()->first() ?? 'Author' }} - {{ $user->email }}
                            @endif
                        </p>
                    </div>
                </div>

                @include('profile.partials.update-profile-information-form')
            </div>

            <!-- TAB CONTENT 2: Change Password & Delete Account -->
            <div id="content-password" class="hidden space-y-6">
                <div>
                    @include('profile.partials.update-password-form')
                </div>
                <div class="pt-6 border-t border-gray-100">
                    @include('profile.partials.delete-user-form')
                </div>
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
                profileTab.classList.add('border-[#11244E]', 'text-[#11244E]', 'font-semibold');
                profileTab.classList.remove('border-transparent', 'text-gray-500', 'font-medium');
                
                passwordTab.classList.remove('border-[#11244E]', 'text-[#11244E]', 'font-semibold');
                passwordTab.classList.add('border-transparent', 'text-gray-500', 'font-medium');
                
                profileContent.classList.remove('hidden');
                profileContent.classList.add('block');
                passwordContent.classList.add('hidden');
                passwordContent.classList.remove('block');
            } else if (tabName === 'password') {
                passwordTab.classList.add('border-[#11244E]', 'text-[#11244E]', 'font-semibold');
                passwordTab.classList.remove('border-transparent', 'text-gray-500', 'font-medium');
                
                profileTab.classList.remove('border-[#11244E]', 'text-[#11244E]', 'font-semibold');
                profileTab.classList.add('border-transparent', 'text-gray-500', 'font-medium');
                
                passwordContent.classList.remove('hidden');
                passwordContent.classList.add('block');
                profileContent.classList.add('hidden');
                profileContent.classList.remove('block');
            }
        }
    </script>
</x-app-layout>