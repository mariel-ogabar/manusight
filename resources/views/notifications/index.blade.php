<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Notifications') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Header & Mark all as read -->
            <div class="flex justify-between items-center bg-white p-6 shadow sm:rounded-lg">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Notifications</h3>
                    <p class="text-xs text-gray-500 mt-0.5">
                        {{ auth()->user()->unreadNotifications->count() }} unread notifications
                    </p>
                </div>
                <div>
                    @if(auth()->user()->unreadNotifications->count() > 0)
                        <form action="{{ route('notifications.read-all') }}" method="POST">
                            @csrf
                            <button type="submit" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">
                                Mark all as read
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <!-- Listahan ng Notifications -->
            <div class="space-y-3">
                @forelse(auth()->user()->notifications as $notification)
                    <a href="{{ route('notifications.redirect', $notification->id) }}" class="block bg-white p-5 shadow-sm hover:shadow transition rounded-xl border border-gray-100 relative group">
                        <div class="flex items-start space-x-4">
                            
                            <!-- Icon -->
                            <div class="p-2.5 rounded-full {{ $notification->read_at ? 'bg-gray-100 text-gray-500' : 'bg-blue-50 text-blue-600' }}">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                </svg>
                            </div>

                            <!-- Mensahe at Oras -->
                            <div class="flex-1">
                                <p class="text-sm text-gray-800 font-medium leading-relaxed">
                                    {{ $notification->data['message'] }}
                                </p>
                                <p class="text-xs text-gray-400 mt-1 flex items-center space-x-1">
                                    <span>📅</span>
                                    <span>{{ $notification->created_at->diffForHumans() }}</span>
                                </p>
                            </div>

                            <!-- Unread Blue Dot -->
                            @if(is_null($notification->read_at))
                                <div class="flex items-center">
                                    <span class="h-2.5 w-2.5 bg-blue-600 rounded-full"></span>
                                </div>
                            @endif

                        </div>
                    </a>
                @empty
                    <div class="bg-white p-12 text-center shadow sm:rounded-lg">
                        <svg class="w-12 h-12 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                        </svg>
                        <p class="text-gray-500 text-sm font-medium">No notifications found.</p>
                    </div>
                @endforelse
            </div>

        </div>
    </div>
</x-app-layout>