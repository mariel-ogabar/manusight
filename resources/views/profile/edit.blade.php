<x-app-layout>
    @php
        $user = auth()->user();
        
        $countries = [
            ['code' => '+63', 'name' => 'Philippines'],
            ['code' => '+1', 'name' => 'US / Canada'],
            ['code' => '+44', 'name' => 'United Kingdom'],
            ['code' => '+61', 'name' => 'Australia'],
            ['code' => '+81', 'name' => 'Japan'],
            ['code' => '+86', 'name' => 'China'],
            ['code' => '+65', 'name' => 'Singapore'],
            ['code' => '+93', 'name' => 'Afghanistan'],
            ['code' => '+355', 'name' => 'Albania'],
            ['code' => '+213', 'name' => 'Algeria'],
            ['code' => '+376', 'name' => 'Andorra'],
            ['code' => '+244', 'name' => 'Angola'],
            ['code' => '+54', 'name' => 'Argentina'],
            ['code' => '+374', 'name' => 'Armenia'],
            ['code' => '+43', 'name' => 'Austria'],
            ['code' => '+994', 'name' => 'Azerbaijan'],
            ['code' => '+973', 'name' => 'Bahrain'],
            ['code' => '+880', 'name' => 'Bangladesh'],
            ['code' => '+375', 'name' => 'Belarus'],
            ['code' => '+32', 'name' => 'Belgium'],
            ['code' => '+501', 'name' => 'Belize'],
            ['code' => '+229', 'name' => 'Benin'],
            ['code' => '+975', 'name' => 'Bhutan'],
            ['code' => '+591', 'name' => 'Bolivia'],
            ['code' => '+387', 'name' => 'Bosnia and Herzegovina'],
            ['code' => '+267', 'name' => 'Botswana'],
            ['code' => '+55', 'name' => 'Brazil'],
            ['code' => '+673', 'name' => 'Brunei'],
            ['code' => '+359', 'name' => 'Bulgaria'],
            ['code' => '+226', 'name' => 'Burkina Faso'],
            ['code' => '+257', 'name' => 'Burundi'],
            ['code' => '+855', 'name' => 'Cambodia'],
            ['code' => '+237', 'name' => 'Cameroon'],
            ['code' => '+238', 'name' => 'Cape Verde'],
            ['code' => '+236', 'name' => 'Central African Republic'],
            ['code' => '+235', 'name' => 'Chad'],
            ['code' => '+56', 'name' => 'Chile'],
            ['code' => '+57', 'name' => 'Colombia'],
            ['code' => '+269', 'name' => 'Comoros'],
            ['code' => '+242', 'name' => 'Congo'],
            ['code' => '+506', 'name' => 'Costa Rica'],
            ['code' => '+385', 'name' => 'Croatia'],
            ['code' => '+53', 'name' => 'Cuba'],
            ['code' => '+357', 'name' => 'Cyprus'],
            ['code' => '+420', 'name' => 'Czech Republic'],
            ['code' => '+45', 'name' => 'Denmark'],
            ['code' => '+253', 'name' => 'Djibouti'],
            ['code' => '+1767', 'name' => 'Dominica'],
            ['code' => '+1809', 'name' => 'Dominican Republic'],
            ['code' => '+593', 'name' => 'Ecuador'],
            ['code' => '+20', 'name' => 'Egypt'],
            ['code' => '+503', 'name' => 'El Salvador'],
            ['code' => '+240', 'name' => 'Equatorial Guinea'],
            ['code' => '+291', 'name' => 'Eritrea'],
            ['code' => '+372', 'name' => 'Estonia'],
            ['code' => '+251', 'name' => 'Ethiopia'],
            ['code' => '+679', 'name' => 'Fiji'],
            ['code' => '+358', 'name' => 'Finland'],
            ['code' => '+33', 'name' => 'France'],
            ['code' => '+241', 'name' => 'Gabon'],
            ['code' => '+220', 'name' => 'Gambia'],
            ['code' => '+995', 'name' => 'Georgia'],
            ['code' => '+49', 'name' => 'Germany'],
            ['code' => '+233', 'name' => 'Ghana'],
            ['code' => '+30', 'name' => 'Greece'],
            ['code' => '+502', 'name' => 'Guatemala'],
            ['code' => '+224', 'name' => 'Guinea'],
            ['code' => '+245', 'name' => 'Guinea-Bissau'],
            ['code' => '+592', 'name' => 'Guyana'],
            ['code' => '+509', 'name' => 'Haiti'],
            ['code' => '+504', 'name' => 'Honduras'],
            ['code' => '+852', 'name' => 'Hong Kong'],
            ['code' => '+36', 'name' => 'Hungary'],
            ['code' => '+354', 'name' => 'Iceland'],
            ['code' => '+91', 'name' => 'India'],
            ['code' => '+62', 'name' => 'Indonesia'],
            ['code' => '+98', 'name' => 'Iran'],
            ['code' => '+964', 'name' => 'Iraq'],
            ['code' => '+353', 'name' => 'Ireland'],
            ['code' => '+972', 'name' => 'Israel'],
            ['code' => '+39', 'name' => 'Italy'],
            ['code' => '+1876', 'name' => 'Jamaica'],
            ['code' => '+962', 'name' => 'Jordan'],
            ['code' => '+7', 'name' => 'Kazakhstan'],
            ['code' => '+254', 'name' => 'Kenya'],
            ['code' => '+686', 'name' => 'Kiribati'],
            ['code' => '+850', 'name' => 'North Korea'],
            ['code' => '+82', 'name' => 'South Korea'],
            ['code' => '+965', 'name' => 'Kuwait'],
            ['code' => '+996', 'name' => 'Kyrgyzstan'],
            ['code' => '+856', 'name' => 'Laos'],
            ['code' => '+371', 'name' => 'Latvia'],
            ['code' => '+961', 'name' => 'Lebanon'],
            ['code' => '+266', 'name' => 'Lesotho'],
            ['code' => '+231', 'name' => 'Liberia'],
            ['code' => '+218', 'name' => 'Libya'],
            ['code' => '+423', 'name' => 'Liechtenstein'],
            ['code' => '+370', 'name' => 'Lithuania'],
            ['code' => '+352', 'name' => 'Luxembourg'],
            ['code' => '+853', 'name' => 'Macau'],
            ['code' => '+389', 'name' => 'North Macedonia'],
            ['code' => '+261', 'name' => 'Madagascar'],
            ['code' => '+265', 'name' => 'Malawi'],
            ['code' => '+960', 'name' => 'Maldives'],
            ['code' => '+223', 'name' => 'Mali'],
            ['code' => '+356', 'name' => 'Malta'],
            ['code' => '+692', 'name' => 'Marshall Islands'],
            ['code' => '+222', 'name' => 'Mauritania'],
            ['code' => '+230', 'name' => 'Mauritius'],
            ['code' => '+52', 'name' => 'Mexico'],
            ['code' => '+691', 'name' => 'Micronesia'],
            ['code' => '+373', 'name' => 'Moldova'],
            ['code' => '+377', 'name' => 'Monaco'],
            ['code' => '+976', 'name' => 'Mongolia'],
            ['code' => '+382', 'name' => 'Montenegro'],
            ['code' => '+212', 'name' => 'Morocco'],
            ['code' => '+258', 'name' => 'Mozambique'],
            ['code' => '+95', 'name' => 'Myanmar'],
            ['code' => '+264', 'name' => 'Namibia'],
            ['code' => '+674', 'name' => 'Nauru'],
            ['code' => '+977', 'name' => 'Nepal'],
            ['code' => '+31', 'name' => 'Netherlands'],
            ['code' => '+64', 'name' => 'New Zealand'],
            ['code' => '+505', 'name' => 'Nicaragua'],
            ['code' => '+227', 'name' => 'Niger'],
            ['code' => '+234', 'name' => 'Nigeria'],
            ['code' => '+47', 'name' => 'Norway'],
            ['code' => '+968', 'name' => 'Oman'],
            ['code' => '+92', 'name' => 'Pakistan'],
            ['code' => '+680', 'name' => 'Palau'],
            ['code' => '+970', 'name' => 'Palestine'],
            ['code' => '+507', 'name' => 'Panama'],
            ['code' => '+675', 'name' => 'Papua New Guinea'],
            ['code' => '+595', 'name' => 'Paraguay'],
            ['code' => '+51', 'name' => 'Peru'],
            ['code' => '+48', 'name' => 'Poland'],
            ['code' => '+351', 'name' => 'Portugal'],
            ['code' => '+974', 'name' => 'Qatar'],
            ['code' => '+40', 'name' => 'Romania'],
            ['code' => '+250', 'name' => 'Rwanda'],
            ['code' => '+966', 'name' => 'Saudi Arabia'],
            ['code' => '+221', 'name' => 'Senegal'],
            ['code' => '+381', 'name' => 'Serbia'],
            ['code' => '+248', 'name' => 'Seychelles'],
            ['code' => '+232', 'name' => 'Sierra Leone'],
            ['code' => '+421', 'name' => 'Slovakia'],
            ['code' => '+386', 'name' => 'Slovenia'],
            ['code' => '+677', 'name' => 'Solomon Islands'],
            ['code' => '+252', 'name' => 'Somalia'],
            ['code' => '+27', 'name' => 'South Africa'],
            ['code' => '+34', 'name' => 'Spain'],
            ['code' => '+94', 'name' => 'Sri Lanka'],
            ['code' => '+249', 'name' => 'Sudan'],
            ['code' => '+597', 'name' => 'Suriname'],
            ['code' => '+46', 'name' => 'Sweden'],
            ['code' => '+41', 'name' => 'Switzerland'],
            ['code' => '+963', 'name' => 'Syria'],
            ['code' => '+886', 'name' => 'Taiwan'],
            ['code' => '+992', 'name' => 'Tajikistan'],
            ['code' => '+255', 'name' => 'Tanzania'],
            ['code' => '+66', 'name' => 'Thailand'],
            ['code' => '+670', 'name' => 'Timor-Leste'],
            ['code' => '+228', 'name' => 'Togo'],
            ['code' => '+676', 'name' => 'Tonga'],
            ['code' => '+1868', 'name' => 'Trinidad and Tobago'],
            ['code' => '+216', 'name' => 'Tunisia'],
            ['code' => '+90', 'name' => 'Turkey'],
            ['code' => '+993', 'name' => 'Turkmenistan'],
            ['code' => '+688', 'name' => 'Tuvalu'],
            ['code' => '+256', 'name' => 'Uganda'],
            ['code' => '+380', 'name' => 'Ukraine'],
            ['code' => '+971', 'name' => 'United Arab Emirates'],
            ['code' => '+598', 'name' => 'Uruguay'],
            ['code' => '+998', 'name' => 'Uzbekistan'],
            ['code' => '+678', 'name' => 'Vanuatu'],
            ['code' => '+379', 'name' => 'Vatican City'],
            ['code' => '+58', 'name' => 'Venezuela'],
            ['code' => '+84', 'name' => 'Vietnam'],
            ['code' => '+967', 'name' => 'Yemen'],
            ['code' => '+260', 'name' => 'Zambia'],
            ['code' => '+263', 'name' => 'Zimbabwe']
        ];
    @endphp

    <div class="py-6 px-4 sm:px-6 lg:px-8 max-w-4xl mx-auto w-full font-sans flex flex-col items-center text-xs">
        
        <!-- Main Wrapper Centered -->
        <div class="w-full max-w-4xl">
            <a href="{{ route('dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
                ← Back to Dashboard
            </a>
            
            <div class="mb-6 text-left">
                <h1 class="text-3xl font-bold text-[#11244E]">Account Settings</h1>
                <p class="text-gray-500 text-sm mt-1">Manage your profile and account preferences.</p>
            </div>

            <!-- Tabs Navigation -->
            <div class="border-b border-gray-200 mb-6 flex gap-8 justify-start">
                <button onclick="switchTab('profile')" id="tab-profile" class="pb-3 border-b-2 text-sm transition-colors inline-flex items-center gap-2 font-semibold border-[#11244E] text-[#11244E] cursor-pointer">
                    Profile Information
                </button>
                <button onclick="switchTab('password')" id="tab-password" class="pb-3 border-b-2 text-sm transition-colors inline-flex items-center gap-2 font-medium border-transparent text-gray-500 hover:text-gray-700 cursor-pointer">
                    Change Password
                </button>
            </div>
        </div>

        <!-- Content Container Centered -->
        <div class="w-full max-w-4xl">
            <!-- Profile Tab Content -->
            <div id="content-profile" class="block text-left">
                <div class="bg-white rounded-2xl border border-gray-200 shadow-2xs p-6 sm:p-8">
                    
                    <!-- 2-LEVEL PROFILE HEADER (Smaller avatar, larger two-layer text) -->
                    <div class="flex items-center gap-4 pb-6 border-b border-gray-100 mb-6 text-left">
                        <div class="w-12 h-12 rounded-full bg-[#11244E] text-white flex items-center justify-center font-bold text-lg uppercase shadow-2xs shrink-0">
                            {{ substr($user->name ?? 'M', 0, 1) }}
                        </div>
                        <div class="flex flex-col justify-center space-y-0.5">
                            <h3 class="text-xl font-black text-gray-900 leading-tight">{{ $user->name }}</h3>
                            <p class="text-sm font-semibold text-gray-500 leading-normal">
                                TWG Coordinator · {{ $user->email }}
                            </p>
                        </div>
                    </div>

                    <form action="{{ route('profile.update') }}" method="POST" class="space-y-5 text-left">
                        @csrf @method('patch')

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[11px] font-bold text-gray-600 uppercase tracking-wide mb-1">Full Name</label>
                                <input type="text" name="name" value="{{ old('name', $user->name) }}" class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-xs outline-none focus:ring-1 focus:ring-[#11244E] text-left">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-gray-600 uppercase tracking-wide mb-1">Email Address</label>
                                <input type="email" name="email" value="{{ old('email', $user->email) }}" class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-xs outline-none focus:ring-1 focus:ring-[#11244E] text-left">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[11px] font-bold text-gray-600 uppercase tracking-wide mb-1">Position</label>
                                <input type="text" name="position" value="{{ old('position', $user->position ?? 'Production Coordinator') }}" class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-xs outline-none focus:ring-1 focus:ring-[#11244E] text-left">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-gray-600 uppercase tracking-wide mb-1">Department</label>
                                <input type="text" name="department" value="{{ old('department', $user->department ?? 'Technical Working Group') }}" class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-xs outline-none focus:ring-1 focus:ring-[#11244E] text-left">
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-gray-600 uppercase tracking-wide mb-1">Specialization</label>
                            <input type="text" name="specialization" value="{{ old('specialization', $user->specialization ?? 'Production Workflow & Task Coordination') }}" class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-xs outline-none focus:ring-1 focus:ring-[#11244E] text-left">
                            <p class="text-[10px] text-gray-400 mt-1">Your area of expertise within the Technical Working Group.</p>
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
                            <button type="reset" class="px-4 py-2 border border-gray-200 text-gray-700 rounded-xl text-xs font-semibold hover:bg-gray-50 transition text-center cursor-pointer bg-white">
                                Cancel
                            </button>
                            <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2 bg-[#11244E] text-white rounded-xl text-xs font-semibold shadow-sm hover:bg-[#1E386B] transition cursor-pointer">
                                Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Password Tab Content -->
            <div id="content-password" class="hidden text-left">
                <div class="bg-white rounded-2xl border border-gray-200 shadow-2xs p-6 sm:p-8">
                    <form method="post" action="{{ route('password.update') }}" class="space-y-5 text-left" id="passwordForm">
                        @csrf
                        @method('put')

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Current Password</label>
                            <div class="relative">
                                <input type="password" name="current_password" id="current_password" placeholder="Enter current password" class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-xs outline-none focus:ring-1 focus:ring-[#11244E] text-left pr-10" autocomplete="current-password">
                                <button type="button" onclick="togglePassword('current_password', 'icon_current')" class="absolute right-3 top-3 text-gray-400 hover:text-gray-600 focus:outline-none cursor-pointer">
                                    <svg id="icon_current" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">New Password</label>
                            <div class="relative">
                                <input type="password" name="password" id="password" placeholder="At least 8 characters" class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-xs outline-none focus:ring-1 focus:ring-[#11244E] text-left pr-10" autocomplete="new-password">
                                <button type="button" onclick="togglePassword('password', 'icon_new')" class="absolute right-3 top-3 text-gray-400 hover:text-gray-600 focus:outline-none cursor-pointer">
                                    <svg id="icon_new" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Confirm New Password</label>
                            <div class="relative">
                                <input type="password" name="password_confirmation" id="password_confirmation" placeholder="Re-enter new password" class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-xs outline-none focus:ring-1 focus:ring-[#11244E] text-left pr-10" autocomplete="new-password">
                                <button type="button" onclick="togglePassword('password_confirmation', 'icon_confirm')" class="absolute right-3 top-3 text-gray-400 hover:text-gray-600 focus:outline-none cursor-pointer">
                                    <svg id="icon_confirm" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
                            <button type="button" onclick="document.getElementById('passwordForm').reset();" class="px-4 py-2 border border-gray-200 text-gray-700 rounded-xl text-xs font-semibold hover:bg-gray-50 transition text-center cursor-pointer bg-white">
                                Clear
                            </button>
                            <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2 bg-[#11244E] text-white rounded-xl text-xs font-semibold shadow-sm hover:bg-[#1E386B] transition cursor-pointer">
                                Update Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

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
                profileContent.classList.remove('hidden'); profileContent.classList.add('block');
                passwordContent.classList.add('hidden'); passwordContent.classList.remove('block');
            } else {
                passwordTab.classList.add('border-[#11244E]', 'text-[#11244E]', 'font-semibold');
                passwordTab.classList.remove('border-transparent', 'text-gray-500', 'font-medium');
                profileTab.classList.remove('border-[#11244E]', 'text-[#11244E]', 'font-semibold');
                profileTab.classList.add('border-transparent', 'text-gray-500', 'font-medium');
                passwordContent.classList.remove('hidden'); passwordContent.classList.add('block');
                profileContent.classList.add('hidden'); profileContent.classList.remove('block');
            }
        }

        function togglePassword(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (input.type === "password") {
                input.type = "text";
                icon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.05 10.05 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7-10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>`;
            } else {
                input.type = "password";
                icon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>`;
            }
        }
    </script>
</x-app-layout>