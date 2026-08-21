<x-guest-layout>
    <div class="min-h-screen w-full flex items-center justify-center px-4 sm:px-6 bg-transparent">
        
        <!-- Centered Container with balanced gap -->
        <div class="max-w-4xl w-full grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center justify-center">
            
            <!-- Left Side: Branding & Logo Section -->
            <div class="lg:col-span-5 flex flex-col items-center text-center">
                <img
                    src="{{ asset('images/logo.png') }}"
                    alt="Manusight Logo"
                    class="w-48 lg:w-56 object-contain mb-2">

                <h1 class="text-[#11244E] text-4xl lg:text-5xl font-serif font-bold tracking-tight">
                    Manusight
                </h1>

                <p class="text-gray-500 text-sm tracking-wide font-medium mt-1">
                    Academic Publishing Portal
                </p>
            </div>

            <!-- Right Side: Login Form Card Section with Black Floating Effect -->
            <div class="lg:col-span-7 flex justify-center lg:justify-start w-full relative">
                
                <!-- Floating Black Glow Effect Background -->
                <div class="absolute -inset-4 rounded-[40px] bg-black/10 blur-2xl pointer-events-none"></div>
                
                <div class="relative bg-white rounded-3xl border border-gray-200 p-6 sm:p-8 shadow-[0_25px_60px_rgba(0,0,0,0.15)] w-full max-w-[440px]">

                    <x-auth-session-status
                        class="mb-4"
                        :status="session('status')" />

                    <form method="POST" action="{{ route('login') }}">
                        @csrf

                        <div>
                            <label
                                for="email"
                                class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1.5">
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
                                class="w-full rounded-xl border border-gray-300 px-4 py-2.5 text-sm focus:border-[#11244E] focus:ring-[#11244E]">

                            <x-input-error
                                :messages="$errors->get('email')"
                                class="mt-1 text-xs"/>
                        </div>

                        <div class="mt-3.5">
                            <label
                                for="password"
                                class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                                Password
                            </label>

                            <div class="relative">
                                <input
                                    id="password"
                                    type="password"
                                    name="password"
                                    required
                                    autocomplete="current-password"
                                    placeholder="••••••••"
                                    class="w-full rounded-xl border border-gray-300 px-4 py-2.5 pr-12 text-sm focus:border-[#11244E] focus:ring-[#11244E]">

                                <button
                                    type="button"
                                    onclick="togglePassword()"
                                    class="absolute inset-y-0 right-4 flex items-center text-gray-400 hover:text-gray-600 focus:outline-none cursor-pointer">
                                    <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0zm6.364 0C19.73 16.11 16.16 18.75 12 18.75S4.27 16.11 2.636 12C4.27 7.89 7.84 5.25 12 5.25S19.73 7.89 21.364 12z"/>
                                    </svg>
                                </button>
                            </div>

                            <x-input-error
                                :messages="$errors->get('password')"
                                class="mt-1 text-xs"/>
                        </div>

                        <div class="flex items-center justify-between mt-3.5">
                            <label class="flex items-center cursor-pointer">
                                <input
                                    type="checkbox"
                                    name="remember"
                                    class="rounded border-gray-300 text-[#11244E] focus:ring-[#11244E] w-4 h-4">
                                <span class="ml-2 text-sm text-gray-600">
                                    Remember me
                                </span>
                            </label>
                        </div>

                        <button
                            type="submit"
                            class="w-full mt-4 bg-[#11244E] hover:bg-[#1a336e] transition duration-300 text-white font-semibold py-3 rounded-xl shadow-sm cursor-pointer text-sm">
                            Log In
                        </button>

                        @if (Route::has('password.request'))
                        <div class="text-center mt-3">
                            <a
                                href="{{ route('password.request') }}"
                                class="text-sm text-blue-600 hover:text-blue-800 underline">
                                Forgot Password?
                            </a>
                        </div>
                        @endif

                        <hr class="my-4 border-gray-100">

                        <div class="text-center text-sm text-gray-600">
                            New author?
                            <a
                                href="{{ route('register') }}"
                                class="font-semibold text-gray-900 hover:text-blue-700 underline ml-1">
                                Create an account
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
        const icon = document.getElementById('eyeIcon');
        if(password.type === "password"){
            password.type = "text";
            icon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.05 10.05 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>`;
        } else {
            password.type = "password";
            icon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0zm6.364 0C19.73 16.11 16.16 18.75 12 18.75S4.27 16.11 2.636 12C4.27 7.89 7.84 5.25 12 5.25S19.73 7.89 21.364 12z"/>`;
        }
    }
    </script>
</x-guest-layout>