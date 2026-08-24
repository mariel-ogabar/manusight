<x-app-layout>
    @php
        $user = auth()->user();
        $isEic = $user && $user->hasRole('eic');
    @endphp

    <div class="py-6 px-4 sm:px-6 lg:px-8 max-w-4xl mx-auto w-full">
        
        <!-- Back to Dashboard Button -->
        <a href="{{ route('dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
            ← Back to Dashboard
        </a>
        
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
        <div id="content-profile" class="block space-y-6">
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
                                {{ $user->getRoleNames()->first() ?? 'Author' }} - {{ $user->email }}
                            @endif
                        </p>
                    </div>
                </div>

                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <!-- TAB CONTENT 2: Change Password & Delete Account -->
        <div id="content-password" class="hidden space-y-6">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 sm:p-8">
                @include('profile.partials.update-password-form')
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 sm:p-8">
                @include('profile.partials.delete-user-form')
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