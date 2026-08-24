<x-guest-layout>

<div class="min-h-screen flex flex-col items-center justify-center bg-white py-10 px-4">

    <img
        src="{{ asset('images/logo.png') }}"
        alt="Manusight Logo"
        class="w-32 mb-1">

    <h1 class="text-[#1F2B4D] text-4xl font-serif font-bold leading-none">
        Manusight
    </h1>

    <p class="text-[#56657F] text-sm mt-1 mb-8">
        Academic Publishing Portal
    </p>

    <div class="relative">

        <div class="absolute -inset-6 rounded-[35px] bg-blue-500/10 blur-3xl"></div>

        <div class="relative w-[760px] bg-white rounded-3xl border border-blue-100 p-10 shadow-[0_30px_80px_rgba(37,99,235,0.18)]">

            <h2 class="text-3xl font-bold text-[#1F2B4D]">
                Create Author Account
            </h2>

            <p class="mt-2 text-gray-600">
                Register to submit and manage your manuscripts.
            </p>

            <div class="mt-6 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-700">

                This registration form is intended for manuscript authors only.
                Reviewer, Editor, and Editorial Staff accounts are created by the
                system administrator.

            </div>

            <form method="POST" action="{{ route('register') }}" class="mt-8">

                @csrf

                <div class="grid grid-cols-2 gap-6">

                    <div>

                        <x-input-label
                            for="first_name"
                            :value="__('First Name *')" />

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

                        <x-input-label
                            for="last_name"
                            :value="__('Last Name *')" />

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

                    <x-input-label
                        for="email"
                        :value="__('Email Address *')" />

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

                    <x-input-label
                        for="password"
                        :value="__('Password *')" />

                    <x-text-input
                        id="password"
                        class="block mt-2 w-full rounded-xl"
                        type="password"
                        name="password"
                        required
                        autocomplete="new-password" />

                    <x-input-error
                        :messages="$errors->get('password')"
                        class="mt-2" />

                </div>

                <div class="mt-6">

                    <x-input-label
                        for="password_confirmation"
                        :value="__('Confirm Password *')" />

                    <x-text-input
                        id="password_confirmation"
                        class="block mt-2 w-full rounded-xl"
                        type="password"
                        name="password_confirmation"
                        required
                        autocomplete="new-password" />

                    <x-input-error
                        :messages="$errors->get('password_confirmation')"
                        class="mt-2" />

                </div>

                <div class="mt-8">

                    <label class="flex items-start">

                        <input
                            type="checkbox"
                            required
                            class="mt-1 rounded border-gray-300 text-blue-600 focus:ring-blue-500">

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
                        class="w-full rounded-xl bg-[#1F2B4D] py-3 text-white font-semibold hover:bg-[#30466F] transition">

                        Create Account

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

    <p class="mt-8 text-xs text-gray-400">
        Authorized users only. Access is role-based.
    </p>

</div>

<div
    id="termsModal"
    class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/60">

    <div class="w-[800px] max-h-[85vh] overflow-hidden rounded-3xl bg-white shadow-2xl">

        <div class="flex items-center justify-between border-b px-8 py-5">

            <h2 class="text-2xl font-bold text-[#1F2B4D]">
                Terms of Use
            </h2>

            <button
                onclick="closeTerms()"
                class="text-3xl text-gray-500 hover:text-black">

                &times;

            </button>

        </div>

        <div class="h-[500px] overflow-y-auto px-8 py-6">

            <h3 class="text-lg font-semibold text-[#1F2B4D]">
                1. Acceptance of Terms
            </h3>

            <p class="mt-2 text-gray-700 leading-7">
                By creating an account on Manusight, you agree to use the platform solely for legitimate academic publishing activities. You must provide accurate information during registration and keep your credentials confidential. Sharing your account with others is strictly prohibited.
            </p>

            <h3 class="mt-8 text-lg font-semibold text-[#1F2B4D]">
                2. Acceptable Use
            </h3>

            <p class="mt-2 text-gray-700 leading-7">
                You agree not to upload, transmit, or share any content that infringes intellectual property rights, violates applicable laws, or misrepresents your identity or institutional affiliation. Manusight reserves the right to suspend or terminate accounts found in violation of these terms without prior notice.
            </p>

            <h3 class="mt-8 text-lg font-semibold text-[#1F2B4D]">
                3. Manuscript Submissions
            </h3>

            <p class="mt-2 text-gray-700 leading-7">
                All manuscripts submitted through this system are subject to editorial review. Submission does not guarantee publication. Authors are responsible for ensuring that submitted work has not been published elsewhere and does not contain plagiarized content.
            </p>

            <p class="mt-4 text-gray-700 leading-7">
                Authors retain copyright over their work unless a publishing agreement states otherwise. By submitting, you grant Manusight a non-exclusive license to process, store, and display your manuscript during the review process.
            </p>
            <h3 class="mt-8 text-lg font-semibold text-[#1F2B4D]">
                4. Platform Availability
            </h3>

            <p class="mt-2 text-gray-700 leading-7">
                Manusight is provided "as is" without warranties of any kind. The platform shall not be held liable for any loss, delay, or error arising from system downtime, data loss, or third-party service failures. We will endeavor to provide advance notice of planned maintenance windows.
            </p>

            <h3 class="mt-8 text-lg font-semibold text-[#1F2B4D]">
                5. Modifications to Terms
            </h3>

            <p class="mt-2 text-gray-700 leading-7">
                We reserve the right to modify these Terms of Use at any time. Continued use of the platform following notification of changes constitutes acceptance of the updated terms. Users will be notified of material changes via their registered email address.
            </p>

            <h3 class="mt-8 text-lg font-semibold text-[#1F2B4D]">
                6. Contact
            </h3>

            <p class="mt-2 text-gray-700 leading-7">
                For questions regarding these terms, contact
                <strong>legal@manusight.edu</strong>.
            </p>

        </div>

        <div class="border-t px-8 py-4 flex justify-end">

            <button
                onclick="closeTerms()"
                class="rounded-xl bg-[#1F2B4D] px-6 py-2 text-white hover:bg-[#30466F]">

                Back to Registration

            </button>

        </div>

    </div>

</div>

<div
    id="privacyModal"
    class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/60">

    <div class="w-[800px] max-h-[85vh] overflow-hidden rounded-3xl bg-white shadow-2xl">

        <div class="flex items-center justify-between border-b px-8 py-5">

            <h2 class="text-2xl font-bold text-[#1F2B4D]">
                Data Privacy Policy
            </h2>

            <button
                onclick="closePrivacy()"
                class="text-3xl text-gray-500 hover:text-black">

                &times;

            </button>

        </div>

        <div class="h-[500px] overflow-y-auto px-8 py-6">

            <h3 class="text-lg font-semibold text-[#1F2B4D]">
                1. Information We Collect
            </h3>

            <p class="mt-2 text-gray-700 leading-7">
                Manusight collects personal information including your full name, institutional email address, and organizational affiliation solely for the purpose of managing your account and manuscript submissions. We may also collect usage data to improve the platform experience.
            </p>

            <h3 class="mt-8 text-lg font-semibold text-[#1F2B4D]">
                2. How We Use Your Information
            </h3>

            <p class="mt-2 text-gray-700 leading-7">
                Your data is used exclusively for account management, manuscript workflow processing, editorial communications, and platform improvement. We do not sell, rent, or share your personal data with third parties for marketing purposes.
            </p>

            <h3 class="mt-8 text-lg font-semibold text-[#1F2B4D]">
                3. Data Security
            </h3>

            <p class="mt-2 text-gray-700 leading-7">
                Your data is stored securely and is accessible only to authorized system administrators and editorial staff. We implement industry-standard encryption (TLS in transit, AES-256 at rest) and role-based access controls to protect your information against unauthorized access or disclosure.
            </p>

            <h3 class="mt-8 text-lg font-semibold text-[#1F2B4D]">
                4. Data Retention
            </h3>

            <p class="mt-2 text-gray-700 leading-7">
                We retain your personal data for as long as your account remains active or as required by applicable law. Upon request, we will delete or anonymize your data within 30 days, subject to any legal hold obligations.
            </p>

            <h3 class="mt-8 text-lg font-semibold text-[#1F2B4D]">
                5. Your Rights
            </h3>

            <p class="mt-2 text-gray-700 leading-7">
                You have the right to access, correct, or request deletion of your personal data at any time by contacting the system administrator. You may also object to processing or request data portability where technically feasible.
            </p>

            <h3 class="mt-8 text-lg font-semibold text-[#1F2B4D]">
                6. Policy Updates
            </h3>

            <p class="mt-2 text-gray-700 leading-7">
                We reserve the right to update this policy and will notify users of material changes via the registered email address. Continued use of the platform after notification constitutes acceptance of the updated policy.
            </p>

            <h3 class="mt-8 text-lg font-semibold text-[#1F2B4D]">
                7. Contact
            </h3>

            <p class="mt-2 text-gray-700 leading-7">
                For questions regarding your data or this policy, contact
                <strong>privacy@manusight.edu</strong>.
            </p>

        </div>

        <div class="border-t px-8 py-4 flex justify-end">

            <button
                onclick="closePrivacy()"
                class="rounded-xl bg-[#1F2B4D] px-6 py-2 text-white hover:bg-[#30466F]">

                Back to Registration

            </button>

        </div>

    </div>

</div>

<script>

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

    const termsModal = document.getElementById('termsModal');
    const privacyModal = document.getElementById('privacyModal');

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