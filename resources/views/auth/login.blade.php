<x-guest-layout>
    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-2 bg-white">
        
        <!-- Left Side: Branding & Logo Section -->
        <div class="hidden lg:flex flex-col items-center justify-center p-12 bg-gray-50/50 border-r border-gray-100">
            <div class="text-center space-y-2">
                <img
                    src="{{ asset('images/logo.png') }}"
                    alt="Manusight Logo"
                    class="w-56 mx-auto object-contain">

                <h1 class="text-[#1F2B4D] text-5xl font-serif font-bold tracking-tight">
                    Manusight
                </h1>

                <p class="text-[#56657F] text-base tracking-wide font-medium">
                    Academic Publishing Portal
                </p>
            </div>
        </div>

        <!-- Right Side: Login Form Section (Maximized Width) -->
        <div class="flex flex-col items-center justify-center p-5 sm:p-5 w-full">
            
            <!-- Mobile Logo Header (Visible only on small screens) -->
            <div class="lg:hidden text-center mb-8">
                <img
                    src="{{ asset('images/logo.png') }}"
                    alt="Manusight Logo"
                    class="w-20 mx-auto object-contain mb-2">
                <h1 class="text-[#1F2B4D] text-3xl font-serif font-bold">Manusight</h1>
                <p class="text-[#56657F] text-xs">Academic Publishing Portal</p>
            </div>

            <div class="relative w-full max-w-[600px]">
                
                <div class="absolute -inset-6 rounded-[35px] bg-blue-500/10 blur-3xl pointer-events-none"></div>

                <div class="relative bg-white rounded-3xl border border-blue-100 p-8 sm:p-14 shadow-[0_30px_80px_rgba(37,99,235,0.12)] w-full">

                    <x-auth-session-status
                        class="mb-4"
                        :status="session('status')" />

                    <form method="POST" action="{{ route('login') }}">
                        @csrf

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
                                value="{{ old('email') }}"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="your.email@institution.edu"
                                class="w-full rounded-xl border border-gray-300 px-4 py-3.5 text-base focus:border-blue-500 focus:ring-blue-500">

                            <x-input-error
                                :messages="$errors->get('email')"
                                class="mt-2"/>
                        </div>

                        <div class="mt-5">
                            <label
                                for="password"
                                class="block text-sm font-semibold text-[#1F2B4D] mb-2">
                                Password
                            </label>

                            <div class="relative">
                                <input
                                    id="password"
                                    type="password"
                                    name="password"
                                    required
                                    autocomplete="current-password"
                                    class="w-full rounded-xl border border-gray-300 px-4 py-3.5 pr-12 text-base focus:border-blue-500 focus:ring-blue-500">

                                <button
                                    type="button"
                                    onclick="togglePassword()"
                                    class="absolute inset-y-0 right-4 flex items-center text-gray-400 hover:text-blue-600 focus:outline-none">
                                    <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0zm6.364 0C19.73 16.11 16.16 18.75 12 18.75S4.27 16.11 2.636 12C4.27 7.89 7.84 5.25 12 5.25S19.73 7.89 21.364 12z"/>
                                    </svg>
                                </button>
                            </div>

                            <x-input-error
                                :messages="$errors->get('password')"
                                class="mt-2"/>
                        </div>

                        <div class="flex items-center justify-between mt-5">
                            <label class="flex items-center cursor-pointer">
                                <input
                                    type="checkbox"
                                    name="remember"
                                    class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 w-4 h-4">
                                <span class="ml-2 text-sm text-gray-600">
                                    Remember me
                                </span>
                            </label>
                        </div>

                        <button
                            type="submit"
                            class="w-full mt-7 bg-[#1F2B4D] hover:bg-[#2E4374] transition duration-300 text-white font-semibold py-3.5 rounded-xl shadow-sm cursor-pointer text-base">
                            Log In
                        </button>

                        @if (Route::has('password.request'))
                        <div class="text-center mt-5">
                            <a
                                href="{{ route('password.request') }}"
                                class="text-sm text-blue-600 hover:text-blue-800 underline">
                                Forgot Password?
                            </a>
                        </div>
                        @endif

                        <hr class="my-7 border-gray-100">

                        <div class="text-center text-sm text-gray-600">
                            New author?
                            <a
                                href="{{ route('register') }}"
                                class="font-semibold text-[#1F2B4D] hover:text-blue-700 underline ml-1">
                                Create an account
                            </a>
                        </div>

                        <div class="text-center text-sm text-gray-600 mt-3">
                            <a
                                href="{{ route('public.journals.index') }}"
                                class="font-semibold text-[#1F2B4D] hover:text-blue-700 underline">
                                Browse published research
                            </a>
                        </div>
                    </form>

                </div>

            </div>

        </div>

    </div>

    <script>
    function togglePassword(){
        const password = document.getElementById('password');
        if(password.type === "password"){
            password.type = "text";
        } else {
            password.type = "password";
        }
    }
    </script>
</x-guest-layout>