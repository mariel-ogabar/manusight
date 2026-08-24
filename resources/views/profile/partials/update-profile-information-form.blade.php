<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">Profile Information</h2>
        <p class="mt-1 text-sm text-gray-600">Update your account's profile information.</p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">@csrf</form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div class="grid grid-cols-3 gap-4">
            <div><x-input-label for="first_name" value="First Name" />
            <x-text-input id="first_name" name="first_name" type="text" class="w-full" :value="old('first_name', $user->first_name)" required /></div>
            
            <div><x-input-label for="last_name" value="Last Name" />
            <x-text-input id="last_name" name="last_name" type="text" class="w-full" :value="old('last_name', $user->last_name)" required /></div>
            
            <div><x-input-label for="middle_initial" value="M.I." />
            <x-text-input id="middle_initial" name="middle_initial" type="text" class="w-full" :value="old('middle_initial', $user->middle_initial)" /></div>
        </div>

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full bg-gray-50 text-gray-500 cursor-not-allowed" :value="old('email', $user->email)" readonly />
            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <p class="text-sm mt-2 text-gray-800">
                    Your email is unverified. 
                    <button form="send-verification" class="underline text-sm text-gray-600 hover:text-gray-900">Click here to re-send verification.</button>
                </p>
                @if (session('status') === 'verification-link-sent')
                    <p class="mt-2 font-medium text-sm text-green-600">A new link has been sent.</p>
                @endif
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

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>
            @if (session('status') === 'profile-updated')
                <p class="text-sm text-gray-600">{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>