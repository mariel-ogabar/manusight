<x-guest-layout>
    <!-- Outer wrapper with reduced vertical padding to prevent scrolling -->
    <div class="min-h-screen flex flex-col items-center justify-center bg-[#f8fafc] py-6 px-4 sm:px-6 lg:px-8 font-sans">
        
        <!-- Header (Reduced margins to save vertical space) -->
        <div class="text-center mb-5">
            <img
                src="{{ asset('images/logo.png') }}"
                alt="ManuSight Logo"
                class="h-12 sm:h-14 mx-auto object-contain mb-2">

            <h1 class="text-[#11244E] text-[26px] sm:text-[28px] font-bold tracking-wide mb-0" style="font-family: Georgia, 'Times New Roman', Times, serif;">
                ManuSight
            </h1>

            <p class="text-[#6b7280] text-[12px] sm:text-[13px] font-semibold">
                Academic Publishing Portal
            </p>
        </div>

        <!-- Main Content Card (Super smooth corners and soft shadow) -->
        <div class="relative w-full max-w-[550px]">
            
            <!-- Main Card (Reduced padding inside the box) -->
            <div class="bg-white rounded-[24px] border border-gray-100 p-6 sm:p-8 shadow-[0_20px_40px_-10px_rgba(17,36,78,0.1)] w-full">

                <!-- Title & Instruction Header (Reduced margin-bottom) -->
                <div class="text-center mb-6">
                    <h2 class="text-[20px] sm:text-[22px] font-bold text-[#11244E]">
                        Activate Account
                    </h2>
                    <p class="text-[14px] sm:text-[15px] text-[#4b5563] mt-1.5">
                        Please enter your desired password to activate your account.
                    </p>
                </div>

                <!-- Session Alert -->
                <x-auth-session-status
                    class="mb-4"
                    :status="session('status')" />

                <form method="POST" action="{{ route('invite.complete', ['token' => request('token')]) }}">
                    @csrf

                    <!-- Hidden Token -->
                    <input type="hidden" name="token" value="{{ request('token') }}">

                    <!-- Email Address (Read-only) -->
                    <div>
                        <label
                            for="email"
                            class="block text-[13px] sm:text-[14px] font-semibold text-[#11244E] mb-1.5">
                            Email Address
                        </label>

                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ request('email', old('email')) }}"
                            readonly
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-[14px] sm:text-[15px] text-gray-500 cursor-not-allowed focus:ring-0">

                        <x-input-error
                            :messages="$errors->get('email')"
                            class="mt-2"/>
                    </div>

                    <!-- Password Field -->
                    <div class="mt-4">
                        <label
                            for="password"
                            class="block text-[13px] sm:text-[14px] font-semibold text-[#11244E] mb-1.5">
                            Password
                        </label>

                        <div class="relative">
                            <input
                                id="password"
                                type="password"
                                name="password"
                                required
                                autocomplete="new-password"
                                placeholder="At least 8 characters"
                                class="w-full rounded-xl border border-gray-300 px-4 py-2.5 pr-12 text-[14px] sm:text-[15px] focus:border-[#11244E] focus:ring-[#11244E] text-[#4b5563]">

                            <button
                                type="button"
                                onclick="togglePassword('password')"
                                class="absolute inset-y-0 right-4 flex items-center text-gray-400 hover:text-[#11244E] focus:outline-none">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="w-5 h-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0zm6.364 0C19.73 16.11 16.16 18.75 12 18.75S4.27 16.11 2.636 12C4.27 7.89 7.84 5.25 12 5.25S19.73 7.89 21.364 12z"/>
                                </svg>
                            </button>
                        </div>

                        <!-- Password Guidelines in Bullet Form -->
                        <div class="text-[12px] text-gray-500 mt-2 space-y-0.5">
                            <p>• At least 8 characters long</p>
                            <p>• At least one uppercase letter</p>
                            <p>• At least one number and special character</p>
                        </div>

                        <x-input-error
                            :messages="$errors->get('password')"
                            class="mt-2"/>
                    </div>

                    <!-- Confirm Password -->
                    <div class="mt-4">
                        <label
                            for="password_confirmation"
                            class="block text-[13px] sm:text-[14px] font-semibold text-[#11244E] mb-1.5">
                            Confirm Password
                        </label>

                        <div class="relative">
                            <input
                                id="password_confirmation"
                                type="password"
                                name="password_confirmation"
                                required
                                autocomplete="new-password"
                                placeholder="Re-enter password"
                                class="w-full rounded-xl border border-gray-300 px-4 py-2.5 pr-12 text-[14px] sm:text-[15px] focus:border-[#11244E] focus:ring-[#11244E] text-[#4b5563]">

                            <button
                                type="button"
                                onclick="togglePassword('password_confirmation')"
                                class="absolute inset-y-0 right-4 flex items-center text-gray-400 hover:text-[#11244E] focus:outline-none">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="w-5 h-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0zm6.364 0C19.73 16.11 16.16 18.75 12 18.75S4.27 16.11 2.636 12C4.27 7.89 7.84 5.25 12 5.25S19.73 7.89 21.364 12z"/>
                                </svg>
                            </button>
                        </div>

                        <x-input-error
                            :messages="$errors->get('password_confirmation')"
                            class="mt-2"/>
                    </div>

                    <!-- Submit Button -->
                    <button
                        type="submit"
                        class="w-full mt-6 bg-[#11244E] hover:bg-[#0c1938] transition duration-300 text-white font-semibold py-2.5 rounded-[12px] shadow-sm cursor-pointer text-[14px] sm:text-[15px]">
                        Activate Account
                    </button>
                </form>

            </div>
        </div>
    </div>

    <!-- Password Toggle Script -->
    <script>
    function togglePassword(fieldId) {
        const field = document.getElementById(fieldId);
        if (field.type === "password") {
            field.type = "text";
        } else {
            field.type = "password";
        }
    }
    </script>
</x-guest-layout>