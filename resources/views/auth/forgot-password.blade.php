<x-guest-layout>

<style>
    input[type="email"] {
        background-color: #ffffff !important;
        color: #111827 !important;
        border-color: #d1d5db !important;
        padding-top: 0.5rem !important;
        padding-bottom: 0.5rem !important;
        padding-left: 0.875rem !important;
        padding-right: 0.875rem !important;
        font-size: 0.875rem !important;
        line-height: 1.25rem !important;
    }

    input[type="email"]:focus {
        background-color: #ffffff !important;
        border-color: #9ca3af !important;
        box-shadow: none !important;
        outline: none !important;
        --tw-ring-shadow: none !important;
        --tw-ring-color: transparent !important;
    }

    input:-webkit-autofill,
    input:-webkit-autofill:hover, 
    input:-webkit-autofill:focus, 
    input:-webkit-autofill:active {
        -webkit-box-shadow: 0 0 0 1000px #ffffff inset !important;
        -webkit-text-fill-color: #111827 !important;
        transition: background-color 5000s ease-in-out 0s;
    }
</style>

<div class="min-h-screen flex flex-col items-center justify-center bg-transparent py-10 px-4">

    <img
        src="{{ asset('images/logo.png') }}"
        alt="Manusight Logo"
        class="w-32 mb-1 object-contain">

    <h1 class="text-[#1F2B4D] text-4xl font-serif font-bold leading-none">
        Manusight
    </h1>

    <p class="text-[#56657F] text-sm mt-1 mb-8">
        Academic Publishing Portal
    </p>

    <div class="relative">

        <div class="absolute -inset-6 rounded-[35px] bg-black/10 blur-3xl pointer-events-none"></div>

        <div class="relative w-[450px] backdrop-blur-md bg-white/75 rounded-3xl border border-white/40 p-10 shadow-[0_30px_80px_rgba(0,0,0,0.12)]">

            <h2 class="text-2xl font-bold text-[#1F2B4D] leading-none">
                Reset Your Password
            </h2>

            <p class="mt-0.5 text-sm text-gray-600 leading-6">
                Enter your registered email address and we'll send you a reset password link.
            </p>

            <x-auth-session-status
                class="mt-4 mb-4"
                :status="session('status')" />

            <form method="POST" action="{{ route('password.email') }}" class="mt-6">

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
                        placeholder="your.email@institution.edu"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-blue-500 focus:ring-blue-500">

                    <x-input-error
                        :messages="$errors->get('email')"
                        class="mt-2"/>

                </div>

                <button
                    type="submit"
                    class="w-full mt-8 rounded-xl bg-[#1F2B4D] py-3 text-white font-semibold hover:bg-[#30466F] transition cursor-pointer shadow-sm text-sm">

                    Send Reset Link

                </button>

                <div class="text-center mt-8 text-sm">

                    <a
                        href="{{ route('login') }}"
                        class="font-semibold text-[#1F2B4D] underline hover:text-blue-700">

                        ← Back to Login

                    </a>

                </div>

            </form>

        </div>

    </div>

    <p class="mt-8 text-xs text-gray-500">
        Authorized users only. Access is role-based.
    </p>

</div>

</x-guest-layout>