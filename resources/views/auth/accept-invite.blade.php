<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600">
        {{ __('Please enter your desired password to activate your account.') }}
    </div>

    <!-- Error Messages Display -->
    @if ($errors->any())
        <div class="mb-4 p-3 bg-red-50 border-l-4 border-red-500 text-red-700 text-sm rounded">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('invite.complete') }}">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">

        <div class="mb-4">
            <label class="block font-medium text-sm text-gray-700">Email Address</label>
            <input 
                type="email" 
                name="email" 
                value="{{ old('email', $email) }}" 
                readonly 
                class="w-full mt-1 border-gray-300 rounded-md shadow-sm bg-gray-100 text-gray-600 cursor-not-allowed" 
            />
            @error('email')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-4">
            <label class="block font-medium text-sm text-gray-700">New Password</label>
            <input 
                type="password" 
                name="password" 
                required 
                autocomplete="new-password"
                placeholder="At least 8 characters"
                class="w-full mt-1 border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" 
            />
            @error('password')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-4">
            <label class="block font-medium text-sm text-gray-700">Confirm Password</label>
            <input 
                type="password" 
                name="password_confirmation" 
                required 
                autocomplete="new-password"
                class="w-full mt-1 border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" 
            />
        </div>

        <button type="submit" class="w-full bg-blue-600 text-white font-medium py-2 px-4 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition">
            Activate Account
        </button>
    </form>
</x-guest-layout>