<section class="space-y-5">
    <header class="mb-4">
        <h2 class="text-sm font-bold text-gray-950">
            {{ __('Profile Information') }}
        </h2>
        <p class="mt-1 text-xs text-gray-500">
            {{ __("Update your account's profile information and email address.") }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">@csrf</form>

    <form method="post" action="{{ route('profile.update') }}" class="space-y-4 text-left">
        @csrf
        @method('patch')

        <div class="grid grid-cols-3 gap-4">
            <div>
                <x-input-label for="first_name" :value="__('First Name')" class="block text-xs font-semibold text-gray-700 mb-1" />
                <x-text-input id="first_name" name="first_name" type="text" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-xs outline-none focus:ring-1 focus:ring-[#11244E] text-left" :value="old('first_name', $user->first_name)" required autofocus autocomplete="first_name" />
                <x-input-error class="mt-1 text-xs text-red-600" :messages="$errors->get('first_name')" />
            </div>
            
            <div>
                <x-input-label for="last_name" :value="__('Last Name')" class="block text-xs font-semibold text-gray-700 mb-1" />
                <x-text-input id="last_name" name="last_name" type="text" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-xs outline-none focus:ring-1 focus:ring-[#11244E] text-left" :value="old('last_name', $user->last_name)" required autocomplete="last_name" />
                <x-input-error class="mt-1 text-xs text-red-600" :messages="$errors->get('last_name')" />
            </div>
            
            <div>
                <x-input-label for="middle_initial" :value="__('M.I.')" class="block text-xs font-semibold text-gray-700 mb-1" />
                <x-text-input id="middle_initial" name="middle_initial" type="text" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-xs outline-none focus:ring-1 focus:ring-[#11244E] text-left" :value="old('middle_initial', $user->middle_initial)" autocomplete="middle_initial" />
                <x-input-error class="mt-1 text-xs text-red-600" :messages="$errors->get('middle_initial')" />
            </div>
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" class="block text-xs font-semibold text-gray-700 mb-1" />
            <x-text-input id="email" name="email" type="email" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-xs outline-none bg-gray-50 text-gray-500 cursor-not-allowed text-left" :value="old('email', $user->email)" readonly autocomplete="username" />
            <x-input-error class="mt-1 text-xs text-red-600" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-xs mt-2 text-gray-800">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="underline text-xs text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#11244E]">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-xs text-green-600">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        @php
            $roleName = strtolower(trim(Auth::user()->getRoleNames()->first() ?? ''));
        @endphp

        @if ($roleName === 'author')
            @include('profile.partials.author-fields')
        @elseif ($roleName === 'reviewer')
            @include('profile.partials.reviewer-fields')
        @endif

        <div class="flex items-center justify-between pt-4 border-t border-gray-100">
            <div>
                @if (session('status') === 'profile-updated')
                    <p
                        x-data="{ show: true }"
                        x-show="show"
                        x-transition
                        x-init="setTimeout(() => show = false, 2000)"
                        class="text-xs text-gray-600"
                    >{{ __('Saved.') }}</p>
                @endif
            </div>

            <div>
                <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2 bg-[#11244E] text-white rounded-lg text-xs font-bold shadow-md hover:bg-[#1E386B] transition cursor-pointer normal-case">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <span class="pointer-events-none">Save Changes</span>
                </button>
            </div>
        </div>
    </form>
</section>