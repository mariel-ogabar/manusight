<x-guest-layout>
    <form method="POST" action="{{ route('invite.complete') }}">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="email" value="{{ $email }}">

        <div class="mb-4">
            <label class="block font-medium text-sm text-gray-700">Email</label>
            <input type="email" name="email" value="{{ $email }}" readonly class="w-full border-gray-300 rounded-md shadow-sm bg-gray-100 cursor-not-allowed" />
        </div>

        <div class="mb-4">
            <label class="block font-medium text-sm text-gray-700">New Password</label>
            <input type="password" name="password" required class="w-full border-gray-300 rounded-md shadow-sm" />
        </div>

        <div class="mb-4">
            <label class="block font-medium text-sm text-gray-700">Confirm Password</label>
            <input type="password" name="password_confirmation" required class="w-full border-gray-300 rounded-md shadow-sm" />
        </div>

        <button type="submit" class="w-full bg-blue-600 text-white p-2 rounded-md hover:bg-blue-700">
            Activate Account
        </button>
    </form>
</x-guest-layout>