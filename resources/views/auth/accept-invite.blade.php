<x-guest-layout>
    <div class="min-h-screen flex flex-col items-center justify-center bg-gray-50/50 py-12 px-4 sm:px-6 lg:px-8">
        
        <!-- Centered Header: Logo at Branding sa Taas -->
        <div class="text-center mb-8 space-y-2">
            <img
                src="{{ asset('images/logo.png') }}"
                alt="Manusight Logo"
                class="w-24 sm:w-28 mx-auto object-contain">

            <h1 class="text-[#1F2B4D] text-4xl font-serif font-bold tracking-tight">
                Manusight
            </h1>

            <p class="text-[#56657F] text-sm tracking-wide font-medium">
                Academic Publishing Portal
            </p>
        </div>

        <!-- Centered Card: Password Activation Form -->
        <div class="relative w-full max-w-[500px]">
            
            <!-- Blue Glow Background -->
            <div class="absolute -inset-4 rounded-[35px] bg-blue-500/10 blur-2xl pointer-events-none"></div>

            <!-- Main Card -->
            <div class="relative bg-white rounded-3xl border border-blue-100 p-8 sm:p-10 shadow-[0_30px_80px_rgba(37,99,235,0.12)] w-full">

                <!-- Title & Instruction Header -->
                <div class="text-center mb-6">
                    <h2 class="text-2xl font-bold text-[#1F2B4D]">
                        Activate Account
                    </h2>
                    <p class="text-sm text-[#56657F] mt-1.5">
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
                            class="block text-sm font-semibold text-[#1F2B4D] mb-2">
                            Email Address
                        </label>

                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ request('email', old('email')) }}"
                            readonly
                            class="w-full rounded-xl border border-gray-200 bg-gray-100/80 px-4 py-3 text-base text-gray-500 cursor-not-allowed">

                        <x-input-error
                            :messages="$errors->get('email')"
                            class="mt-2"/>
                    </div>

                    <!-- New Password -->
                    <div class="mt-5">
                        <label
                            for="password"
                            class="block text-sm font-semibold text-[#1F2B4D] mb-2">
                            New Password
                        </label>

                        <div class="relative">
                            <input
                                id="password"
                                type="password"
                                name="password"
                                required
                                autocomplete="new-password"
                                placeholder="At least 8 characters"
                                class="w-full rounded-xl border border-gray-300 px-4 py-3.5 pr-12 text-base focus:border-blue-500 focus:ring-blue-500">

                            <button
                                type="button"
                                onclick="togglePassword('password')"
                                class="absolute inset-y-0 right-4 flex items-center text-gray-400 hover:text-blue-600 focus:outline-none">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="w-5 h-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0zm6.364 0C19.73 16.11 16.16 18.75 12 18.75S4.27 16.11 2.636 12C4.27 7.89 7.84 5.25 12 5.25S19.73 7.89 21.364 12z"/>
                                </svg>
                            </button>
                        </div>

                        <!-- Single Inline Error (Wala nang floating duplicate alert) -->
                        <x-input-error
                            :messages="$errors->get('password')"
                            class="mt-2"/>
                    </div>

                    <!-- Confirm Password -->
                    <div class="mt-5">
                        <label
                            for="password_confirmation"
                            class="block text-sm font-semibold text-[#1F2B4D] mb-2">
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
                                class="w-full rounded-xl border border-gray-300 px-4 py-3.5 pr-12 text-base focus:border-blue-500 focus:ring-blue-500">

                            <button
                                type="button"
                                onclick="togglePassword('password_confirmation')"
                                class="absolute inset-y-0 right-4 flex items-center text-gray-400 hover:text-blue-600 focus:outline-none">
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
                        class="w-full mt-7 bg-[#1F2B4D] hover:bg-[#2E4374] transition duration-300 text-white font-semibold py-3.5 rounded-xl shadow-sm cursor-pointer text-base">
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