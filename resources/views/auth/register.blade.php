<x-guest-layout>

<style>
    body, html {
        margin: 0;
        padding: 0;
        width: 100%;
        min-height: 100%;
        height: auto;
    }

    input[type="text"],
    input[type="email"],
    input[type="password"] {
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

    input[type="text"]:focus,
    input[type="email"]:focus,
    input[type="password"]:focus {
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

<div class="w-full min-h-screen bg-gray-50 py-12 px-4 flex flex-col items-center justify-start">

    <div class="max-w-4xl w-full flex flex-col items-center">

        <img
            src="{{ asset('images/logo.png') }}"
            alt="Manusight Logo"
            class="w-32 mb-1 object-contain">

        <h1 class="text-[#1F2B4D] text-4xl font-serif font-bold leading-none">
            Manusight
        </h1>

        <p class="text-[#56657F] text-sm mt-1 mb-8 font-semibold">
            Academic Publishing Portal
        </p>

        <div class="relative w-full flex justify-center">

            <div class="absolute -inset-6 rounded-[35px] bg-black/10 blur-3xl pointer-events-none"></div>

            <div class="relative w-[760px] backdrop-blur-md bg-white/95 rounded-3xl border border-white/60 p-10 shadow-[0_30px_80px_rgba(0,0,0,0.15)]">

                <h2 class="text-2xl font-bold text-[#1F2B4D] leading-none">
                    Create Author Account
                </h2>

                <p class="mt-0.5 text-sm text-gray-600 leading-6">
                    Register to submit and manage your manuscripts.
                </p>

                <div class="mt-5 rounded-xl border border-blue-200/60 bg-blue-50/85 py-2 px-4 text-xs text-blue-700 leading-snug">
                    This registration form is intended for manuscript authors only. Reviewer, Editor, and Editorial Staff accounts are created by the system administrator.
                </div>

                <div class="my-6 border-b border-gray-200/60"></div>

                <form method="POST" action="{{ route('register') }}">

                    @csrf

                    <div class="grid grid-cols-2 gap-6">

                        <div>

                            <div class="flex items-center gap-1">
                                <x-input-label
                                    for="first_name"
                                    :value="__('First Name')" />
                                <span class="text-red-500">*</span>
                            </div>

                            <x-text-input
                                id="first_name"
                                class="block mt-2 w-full rounded-xl"
                                type="text"
                                name="first_name"
                                :value="old('first_name')"
                                required
                                autofocus />

                            <x-input-error
                                :messages="$errors->get('first_name')"
                                class="mt-2" />

                        </div>

                        <div>

                            <div class="flex items-center gap-1">
                                <x-input-label
                                    for="last_name"
                                    :value="__('Last Name')" />
                                <span class="text-red-500">*</span>
                            </div>

                            <x-text-input
                                id="last_name"
                                class="block mt-2 w-full rounded-xl"
                                type="text"
                                name="last_name"
                                :value="old('last_name')"
                                required />

                            <x-input-error
                                :messages="$errors->get('last_name')"
                                class="mt-2" />

                        </div>

                    </div>

                    <div class="mt-6">

                        <x-input-label
                            for="middle_initial"
                            :value="__('Middle Initial')" />

                        <x-text-input
                            id="middle_initial"
                            class="block mt-2 w-full rounded-xl"
                            type="text"
                            name="middle_initial"
                            maxlength="5"
                            :value="old('middle_initial')" />

                    </div>

                    <div class="mt-6">

                        <div class="flex items-center gap-1">
                            <x-input-label
                                for="email"
                                :value="__('Email Address')" />
                            <span class="text-red-500">*</span>
                        </div>

                        <x-text-input
                            id="email"
                            class="block mt-2 w-full rounded-xl"
                            type="email"
                            name="email"
                            :value="old('email')"
                            required
                            autocomplete="username" />

                        <x-input-error
                            :messages="$errors->get('email')"
                            class="mt-2" />

                    </div>

                    <div class="mt-6">

                        <div class="flex items-center gap-1">
                            <x-input-label
                                for="password"
                                :value="__('Password')" />
                            <span class="text-red-500">*</span>
                        </div>

                        <div class="relative mt-2">
                            <x-text-input
                                id="password"
                                class="block w-full rounded-xl pr-12"
                                type="password"
                                name="password"
                                required
                                autocomplete="new-password" />

                            <button
                                type="button"
                                onclick="togglePassword('password', 'eyeIconPassword')"
                                class="absolute inset-y-0 right-4 flex items-center text-gray-400 hover:text-gray-600 focus:outline-none cursor-pointer">
                                <svg id="eyeIconPassword" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="w-5 h-5">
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
                            class="mt-2" />

                    </div>

                    <div class="mt-6">

                        <div class="flex items-center gap-1">
                            <x-input-label
                                for="password_confirmation"
                                :value="__('Confirm Password')" />
                            <span class="text-red-500">*</span>
                        </div>

                        <div class="relative mt-2">
                            <x-text-input
                                id="password_confirmation"
                                class="block w-full rounded-xl pr-12"
                                type="password"
                                name="password_confirmation"
                                required
                                autocomplete="new-password" />

                            <button
                                type="button"
                                onclick="togglePassword('password_confirmation', 'eyeIconConfirm')"
                                class="absolute inset-y-0 right-4 flex items-center text-gray-400 hover:text-gray-600 focus:outline-none cursor-pointer">
                                <svg id="eyeIconConfirm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="w-5 h-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0zm6.364 0C19.73 16.11 16.16 18.75 12 18.75S4.27 16.11 2.636 12C4.27 7.89 7.84 5.25 12 5.25S19.73 7.89 21.364 12z"/>
                                </svg>
                            </button>
                        </div>

                        <x-input-error
                            :messages="$errors->get('password_confirmation')"
                            class="mt-2" />

                    </div>

                    <div class="mt-8">

                        <label class="flex items-start cursor-pointer">

                            <input
                                type="checkbox"
                                required
                                class="mt-1 rounded border-gray-300 text-[#1F2B4D] focus:ring-[#1F2B4D]">

                            <span class="ml-3 text-sm text-gray-700 leading-6">

                                I have read and agree to the

                                <a
                                    href="#"
                                    onclick="openTerms(); return false;"
                                    class="font-semibold text-[#1F2B4D] underline hover:text-blue-700">

                                    Terms of Use

                                </a>

                                and

                                <a
                                    href="#"
                                    onclick="openPrivacy(); return false;"
                                    class="font-semibold text-[#1F2B4D] underline hover:text-blue-700">

                                    Data Privacy Policy

                                </a>

                                <span class="text-red-500">*</span>

                            </span>

                        </label>

                        <p class="mt-2 text-xs text-gray-500">
                            You must agree before creating your account.
                        </p>

                    </div>

                    <div class="mt-8">

                        <button
                            type="submit"
                            class="w-full rounded-xl bg-[#1F2B4D] py-3 text-white font-semibold hover:bg-[#30466F] transition cursor-pointer shadow-sm text-sm">

                            Create Author Account

                        </button>

                    </div>

                    <div class="mt-8 text-center text-sm text-gray-600">

                        Already have an account?

                        <a
                            href="{{ route('login') }}"
                            class="font-semibold text-[#1F2B4D] underline hover:text-blue-700">

                            Log In

                        </a>

                    </div>

                </form>

            </div>

        </div>

        <p class="mt-8 text-xs text-gray-500">
            Authorized users only. Access is role-based.
        </p>

    </div>

</div>

<!-- Terms of Use Modal -->
<div
    id="termsModal"
    class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">

    <div class="w-full max-w-[850px] max-h-[85vh] overflow-hidden rounded-3xl bg-white shadow-2xl flex flex-col border border-gray-100">

        <div class="flex items-center justify-between px-8 py-5 bg-white">

            <div>
                <h2 class="text-xl font-bold text-[#1F2B4D]">
                    Terms of Use
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">Please review our terms carefully before using the platform.</p>
            </div>

            <button
                onclick="closeTerms()"
                class="w-9 h-9 rounded-full bg-gray-100 flex items-center justify-center text-gray-500 hover:bg-gray-200 hover:text-black transition cursor-pointer text-lg">
                &times;
            </button>

        </div>

        <div class="px-8">
            <div class="border-b border-gray-100 w-full"></div>
        </div>

        <div class="flex-1 overflow-y-auto px-10 py-6 space-y-6 text-gray-700 text-sm leading-relaxed">

            <div>
                <h3 class="text-base font-bold text-[#1F2B4D] mb-2">
                    1. Acceptance of Terms
                </h3>
                <p>
                    By creating an account on Manusight, you agree to use the platform solely for legitimate academic publishing activities. You must provide accurate information during registration and keep your credentials confidential. Sharing your account with others is strictly prohibited.
                </p>
            </div>

            <div>
                <h3 class="text-base font-bold text-[#1F2B4D] mb-2">
                    2. Acceptable Use
                </h3>
                <p>
                    You agree not to upload, transmit, or share any content that infringes intellectual property rights, violates applicable laws, or misrepresents your identity or institutional affiliation. Manusight reserves the right to suspend or terminate accounts found in violation of these terms without prior notice.
                </p>
            </div>

            <div>
                <h3 class="text-base font-bold text-[#1F2B4D] mb-2">
                    3. Manuscript Submissions
                </h3>
                <p class="mb-3">
                    All manuscripts submitted through this system are subject to editorial review. Submission does not guarantee publication. Authors are responsible for ensuring that submitted work has not been published elsewhere and does not contain plagiarized content.
                </p>
                <p>
                    Authors retain copyright over their work unless a publishing agreement states otherwise. By submitting, you grant Manusight a non-exclusive license to process, store, and display your manuscript during the review process.
                </p>
            </div>

            <div>
                <h3 class="text-base font-bold text-[#1F2B4D] mb-2">
                    4. Platform Availability
                </h3>
                <p>
                    Manusight is provided "as is" without warranties of any kind. The platform shall not be held liable for any loss, delay, or error arising from system downtime, data loss, or third-party service failures. We will endeavor to provide advance notice of planned maintenance windows.
                </p>
            </div>

            <div>
                <h3 class="text-base font-bold text-[#1F2B4D] mb-2">
                    5. Modifications to Terms
                </h3>
                <p>
                    We reserve the right to modify these Terms of Use at any time. Continued use of the platform following notification of changes constitutes acceptance of the updated terms. Users will be notified of material changes via their registered email address.
                </p>
            </div>

            <div>
                <h3 class="text-base font-bold text-[#1F2B4D] mb-2">
                    6. Contact
                </h3>
                <p>
                    For questions regarding these terms, contact
                    <strong class="text-[#1F2B4D]">legal@manusight.edu</strong>.
                </p>
            </div>

        </div>

        <div class="px-8 py-4 flex justify-end bg-white">

            <button
                onclick="closeTerms()"
                class="rounded-xl bg-[#1F2B4D] px-6 py-2.5 text-white font-semibold hover:bg-[#30466F] transition cursor-pointer text-sm shadow-sm">

                Back to Registration

            </button>

        </div>

    </div>

</div>

<!-- Data Privacy Policy Modal -->
<div
    id="privacyModal"
    class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">

    <div class="w-full max-w-[850px] max-h-[85vh] overflow-hidden rounded-3xl bg-white shadow-2xl flex flex-col border border-gray-100">

        <div class="flex items-center justify-between px-8 py-5 bg-white">

            <div>
                <h2 class="text-xl font-bold text-[#1F2B4D]">
                    Data Privacy Policy
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">Please review how we collect, use, and protect your personal data.</p>
            </div>

            <button
                onclick="closePrivacy()"
                class="w-9 h-9 rounded-full bg-gray-100 flex items-center justify-center text-gray-500 hover:bg-gray-200 hover:text-black transition cursor-pointer text-lg">
                &times;
            </button>

        </div>

        <div class="px-8">
            <div class="border-b border-gray-100 w-full"></div>
        </div>

        <div class="flex-1 overflow-y-auto px-10 py-6 space-y-6 text-gray-700 text-sm leading-relaxed">

            <div>
                <h3 class="text-base font-bold text-[#1F2B4D] mb-2">
                    1. Information We Collect
                </h3>
                <p>
                    Manusight collects personal information including your full name, institutional email address, and organizational affiliation solely for the purpose of managing your account and manuscript submissions. We may also collect usage data to improve the platform experience.
                </p>
            </div>

            <div>
                <h3 class="text-base font-bold text-[#1F2B4D] mb-2">
                    2. How We Use Your Information
                </h3>
                <p>
                    Your data is used exclusively for account management, manuscript workflow processing, editorial communications, and platform improvement. We do not sell, rent, or share your personal data with third parties for marketing purposes.
                </p>
            </div>

            <div>
                <h3 class="text-base font-bold text-[#1F2B4D] mb-2">
                    3. Data Security and Protection
                </h3>
                <p>
                    We implement strict organizational, physical, and technical security measures to protect your personal data against accidental or unlawful destruction, alteration, and disclosure, as mandated by Philippine law. Access to your information is strictly limited to authorized system administrators and editorial personnel bound by confidentiality.
                </p>
            </div>

            <div>
                <h3 class="text-base font-bold text-[#1F2B4D] mb-2">
                    4. Data Retention and Disposal
                </h3>
                <p class="mb-2">
                    In compliance with the Data Privacy Act of 2012 and its Implementing Rules and Regulations, Manusight shall retain your personal data and manuscript submission records only for as long as necessary to fulfill the purposes for which they were collected, or for the establishment, exercise, or defense of legal claims, or as required by legitimate business and academic archiving purposes.
                </p>
                <p>
                    Once the data is no longer needed, personal information and sensitive documents shall be securely disposed of, deleted, or anonymized in a manner that prevents further processing, recovery, or unauthorized access, in accordance with established security and disposal guidelines.
                </p>
            </div>

            <div>
                <h3 class="text-base font-bold text-[#1F2B4D] mb-2">
                    5. Your Rights
                </h3>
                <p>
                    You have the right to access, correct, or request deletion of your personal data at any time by contacting the system administrator. You may also object to processing or request data portability where technically feasible.
                </p>
            </div>

            <div>
                <h3 class="text-base font-bold text-[#1F2B4D] mb-2">
                    6. Policy Updates
                </h3>
                <p>
                    We reserve the right to update this policy and will notify users of material changes via the registered email address. Continued use of the platform after notification constitutes acceptance of the updated policy.
                </p>
            </div>

            <div>
                <h3 class="text-base font-bold text-[#1F2B4D] mb-2">
                    7. Contact
                </h3>
                <p>
                    For questions regarding these data or this policy, contact
                    <strong class="text-[#1F2B4D]">privacy@manusight.edu</strong>.
                </p>
            </div>

        </div>

        <div class="px-8 py-4 flex justify-end bg-white">

            <button
                onclick="closePrivacy()"
                class="rounded-xl bg-[#1F2B4D] px-6 py-2.5 text-white font-semibold hover:bg-[#30466F] transition cursor-pointer text-sm shadow-sm">

                Back to Registration

            </button>

        </div>

    </div>

</div>

<script>

function togglePassword(fieldId, iconId) {
    const passwordField = document.getElementById(fieldId);
    const icon = document.getElementById(iconId);
    if (passwordField.type === "password") {
        passwordField.type = "text";
        icon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.05 10.05 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>`;
    } else {
        passwordField.type = "password";
        icon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0zm6.364 0C19.73 16.11 16.16 18.75 12 18.75S4.27 16.11 2.636 12C4.27 7.89 7.84 5.25 12 5.25S19.73 7.89 21.364 12z"/>`;
    }
}

function openTerms() {
    document.getElementById('termsModal').classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
}

function closeTerms() {
    document.getElementById('termsModal').classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
}

function openPrivacy() {
    document.getElementById('privacyModal').classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
}

function closePrivacy() {
    document.getElementById('privacyModal').classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
}

window.addEventListener('click', function(e) {
    let termsModal = document.getElementById('termsModal');
    let privacyModal = document.getElementById('privacyModal');

    if (e.target === termsModal) {
        closeTerms();
    }

    if (e.target === privacyModal) {
        closePrivacy();
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeTerms();
        closePrivacy();
    }
});

</script>

</x-guest-layout>