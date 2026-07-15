<x-app-layout>
    <div class="py-12" x-data="{ tab: 'profile' }">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <h2 class="text-2xl font-bold mb-6">Profile Settings</h2>
            
            <div class="flex border-b border-gray-200 mb-6">
                <button @click="tab = 'profile'" :class="tab === 'profile' ? 'border-b-2 border-blue-600 font-bold' : ''" class="px-4 py-2">Profile Information</button>
                <button @click="tab = 'password'" :class="tab === 'password' ? 'border-b-2 border-blue-600 font-bold' : ''" class="px-4 py-2">Change Password</button>
            </div>

            <div x-show="tab === 'profile'" class="p-6 bg-white shadow rounded-lg">
                @include('profile.partials.update-profile-information-form')
            </div>

            <div x-show="tab === 'password'" class="space-y-6">
                <div class="p-6 bg-white shadow rounded-lg">@include('profile.partials.update-password-form')</div>
                <div class="p-6 bg-white shadow rounded-lg">@include('profile.partials.delete-user-form')</div>
            </div>
        </div>
    </div>
</x-app-layout>