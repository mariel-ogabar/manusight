<x-guest-layout>

<div class="min-h-screen flex flex-col items-center justify-center px-4 bg-white">

    <img
        src="{{ asset('images/logo.png') }}"
        alt="Manusight Logo"
        class="w-48 mb-0">

    <h1 class="text-[#1F2B4D] text-5xl font-serif font-bold leading-none">
        Manusight
    </h1>

    <p class="text-[#56657F] text-sm mt-1 mb-10">
        Academic Publishing Portal
    </p>

    <div class="relative">

        <div class="absolute -inset-6 rounded-[35px] bg-blue-500/10 blur-3xl"></div>

        <div class="relative bg-white w-[450px] rounded-3xl border border-blue-100 p-10 shadow-[0_30px_80px_rgba(37,99,235,0.18)]">

            <h2 class="text-2xl font-bold text-[#1F2B4D]">
                Reset Your Password
            </h2>

            <p class="mt-3 text-sm text-gray-600 leading-6">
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
                    class="w-full mt-8 bg-[#1F2B4D] hover:bg-[#2E4374] text-white font-semibold py-3 rounded-xl transition duration-300">

                    Send Reset Link

                </button>

                <div class="text-center mt-8">

                    <a
                        href="{{ route('login') }}"
                        class="text-[#1F2B4D] hover:text-blue-700 transition">

                        ← Back to Login

                    </a>

                </div>

            </form>

        </div>

    </div>

    <p class="mt-8 text-xs text-gray-400">
        Authorized users only. Access is role-based.
    </p>

</div>

</x-guest-layout>