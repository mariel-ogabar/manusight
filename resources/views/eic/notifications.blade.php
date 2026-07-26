<x-app-layout>
    <div class="p-6 sm:p-8 max-w-5xl mx-auto space-y-6">
        
        <!-- Header Section -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Notifications</h1>
                <p class="text-gray-500 text-sm mt-1">Stay updated on manuscript activity and editorial decisions.</p>
            </div>
            
            <!-- Unread Badge (Dynamic / Zero State) -->
            @php
                $unreadNotificationsCount = isset($notifications) ? $notifications->where('read_at', null)->count() : 0;
            @endphp
            @if($unreadNotificationsCount > 0)
                <span class="bg-red-100 text-red-600 text-xs font-bold px-3 py-1 rounded-full">
                    {{ $unreadNotificationsCount }} unread
                </span>
            @endif
        </div>

        <!-- Notifications Card Container -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm divide-y divide-gray-100 overflow-hidden">
            
            @forelse($notifications ?? [] as $notification)
                <!-- Loop item from database -->
                <div class="p-6 flex items-start gap-4 hover:bg-gray-50/50 transition">
                    <span class="w-2.5 h-2.5 mt-2 rounded-full {{ $notification->read_at ? 'bg-gray-300' : 'bg-blue-500' }} flex-shrink-0"></span>
                    <div class="space-y-1 flex-1">
                        <h2 class="font-bold text-gray-900 text-sm">{{ $notification->data['title'] ?? 'Notification' }}</h2>
                        <p class="text-gray-600 text-sm">{{ $notification->data['message'] ?? '' }}</p>
                        <div class="flex items-center gap-3 pt-1">
                            <span class="text-xs text-gray-400">{{ $notification->created_at->diffForHumans() }}</span>
                            @if(!empty($notification->data['url']))
                                <a href="{{ $notification->data['url'] }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800">
                                    {{ $notification->data['action_text'] ?? 'View' }} &rarr;
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <!-- Blank / Zero-State when database has no records -->
                <div class="p-12 text-center space-y-3">
                    <div class="w-12 h-12 rounded-full bg-gray-50 text-gray-400 flex items-center justify-center mx-auto">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    </div>
                    <p class="text-gray-800 font-bold text-sm">No notifications yet</p>
                    <p class="text-gray-400 text-xs">You're all caught up! New manuscript updates will appear here.</p>
                </div>
            @endforelse

        </div>

    </div>
</x-app-layout>