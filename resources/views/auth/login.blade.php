<x-guest-layout>
    <style>
        body, html {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
        }

        @keyframes moveGradient {
            0% {
                background-position: 0% 50%;
            }
            50% {
                background-position: 100% 50%;
            }
            100% {
                background-position: 0% 50%;
            }
        }

        .animated-bg {
            background: 
                linear-gradient(-45deg, 
                    rgba(255, 255, 255, 0.92) 0%, 
                    rgba(230, 240, 250, 0.25) 15%, 
                    rgba(255, 255, 255, 0.88) 30%, 
                    rgba(210, 225, 245, 0.3) 45%, 
                    rgba(255, 255, 255, 0.92) 60%, 
                    rgba(235, 245, 250, 0.25) 75%, 
                    rgba(255, 255, 255, 0.88) 90%, 
                    rgba(220, 230, 245, 0.3) 100%
                ),
                url('{{ asset('images/background.jpg') }}');
            background-size: 500% 500%, cover;
            background-position: 0% 50%, center;
            background-repeat: no-repeat, no-repeat;
            /* Keep background static by default for mobile devices and touch tablets like iPads */
            animation: none;
        }

        /* Enable gradient animation only on desktop and laptop screens with a mouse/trackpad pointer */
        @media (min-width: 1024px) and (hover: hover) and (pointer: fine) {
            .animated-bg {
                animation: moveGradient 13s ease infinite;
            }
        }

        input[type="email"],
        input[type="password"],
        input[type="text"] {
            background-color: rgba(255, 255, 255, 0.15) !important;
            backdrop-filter: blur(8px) !important;
            color: #111827 !important;
            border: 1px solid rgba(255, 255, 255, 0.3) !important;
            padding: 0.75rem 1rem !important;
            font-size: 0.875rem !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }

        input[type="email"]:focus,
        input[type="password"]:focus,
        input[type="text"]:focus {
            background-color: rgba(255, 255, 255, 0.3) !important;
            border-color: rgba(255, 255, 255, 0.6) !important;
            box-shadow: none !important;
            outline: none !important;
        }

        input:-webkit-autofill,
        input:-webkit-autofill:hover, 
        input:-webkit-autofill:focus, 
        input:-webkit-autofill:active {
            -webkit-box-shadow: 0 0 0 1000px rgba(255, 255, 255, 0.2) inset !important;
            -webkit-text-fill-color: #111827 !important;
            transition: background-color 5000s ease-in-out 0s;
        }
    </style>

    <div class="fixed inset-0 w-screen h-screen flex items-center justify-center px-4 animated-bg m-0 p-0">

        <div class="max-w-4xl w-full grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center justify-center">

            <div class="lg:col-span-5 flex flex-col items-center text-center p-8">
                <img
                    src="{{ asset('images/logo.png') }}"
                    alt="Manusight Logo"
                    class="w-48 lg:w-56 object-contain mb-2 drop-shadow-md">

                <h1 class="text-[#11244E] text-4xl lg:text-5xl font-serif font-bold tracking-tight drop-shadow-md">
                    Manusight
                </h1>

                <p class="text-[#56657F] text-sm tracking-wide font-semibold mt-1 drop-shadow">
                    Academic Publishing Portal
                </p>
            </div>

            <div class="lg:col-span-7 flex justify-center lg:justify-start w-full relative">

                <div class="absolute -inset-4 rounded-[40px] bg-black/15 blur-2xl pointer-events-none"></div>

                <div class="relative backdrop-blur-md bg-white/50 rounded-3xl border border-white/60 p-6 sm:p-8 shadow-[0_25px_60px_rgba(0,0,0,0.2)] w-full max-w-[440px]">

                    <x-auth-session-status
                        class="mb-4"
                        :status="session('status')" />

                    <form method="POST" action="{{ route('login') }}">
                        @csrf

                        <div>
                            <label
                                for="email"
                                class="block text-sm font-semibold text-[#11244E] mb-2">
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
                                placeholder="ex. name@institution.edu"
                                class="rounded-xl">

                            <x-input-error
                                :messages="$errors->get('email')"
                                class="mt-1 text-xs"/>
                        </div>

                        <div class="mt-5">
                            <label
                                for="password"
                                class="block text-sm font-semibold text-[#11244E] mb-2">
                                Password
                            </label>

                            <div class="relative w-full">
                                <input
                                    id="password"
                                    type="password"
                                    name="password"
                                    required
                                    autocomplete="current-password"
                                    placeholder="At least 8 characters"
                                    class="rounded-xl pr-12">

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

                        <div class="flex items-center justify-between mt-5">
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
                            class="w-full mt-6 bg-[#11244E] hover:bg-[#1a336e] transition duration-300 text-white font-semibold py-3 rounded-xl shadow-sm cursor-pointer text-sm">
                            Log In
                        </button>

                        @if (Route::has('password.request'))
                        <div class="text-center mt-4">
                            <a
                                href="{{ route('password.request') }}"
                                class="text-sm text-blue-600 hover:text-blue-800 underline">
                                Forgot Password?
                            </a>
                        </div>
                        @endif

                        <hr class="my-5 border-gray-200">

                        <div class="text-center text-sm text-gray-600">
                            New author?
                            <a
                                href="{{ route('register') }}"
                                class="font-semibold text-[#11244E] hover:text-blue-700 underline ml-1">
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