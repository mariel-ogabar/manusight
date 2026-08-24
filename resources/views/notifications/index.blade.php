<x-app-layout>
    @php
        try {
            $notifications = auth()->user()->notifications;
            $unreadCount = auth()->user()->unreadNotifications->count();
        } catch (\Exception $e) {
            $notifications = collect();
            $unreadCount = 0;
        }
    @endphp

    <div class="py-6 px-4 sm:px-6 lg:px-8 max-w-4xl mx-auto w-full font-sans text-xs flex flex-col items-center">
        
        <!-- Main Wrapper Centered -->
        <div class="w-full max-w-4xl">
            <!-- Back Link -->
            <a href="{{ route('dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
                ← Back to Dashboard
            </a>
            
            <!-- Header Section & Mark All As Read -->
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-[#11244E]">Notifications</h1>
                    <p class="text-gray-500 text-sm mt-1">{{ $unreadCount }} unread notifications</p>
                </div>
                
                @if($unreadCount > 0)
                    <form action="{{ route('notifications.read-all') ?? route('notifications.markAllRead') ?? '#' }}" method="POST">
                        @csrf
                        <button type="submit" class="text-blue-600 hover:text-blue-800 font-semibold text-xs transition cursor-pointer">
                            Mark all as read
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <!-- Notifications Container Centered -->
        <div class="w-full max-w-4xl">
            <div class="bg-white rounded-2xl border border-gray-200 shadow-2xs divide-y divide-gray-100 overflow-hidden text-left">
                
                @forelse($notifications as $notification)
                    @php
                        $isUnread = $notification->unread();
                        
                        // Default Icon & Color Styles
                        $iconBg = 'bg-blue-50';
                        $iconText = 'text-blue-600';
                        
                        // Dynamic styling based on notification type or content data
                        $type = $notification->data['type'] ?? 'info';
                        $title = strtolower($notification->data['title'] ?? '');
                        $message = strtolower($notification->data['message'] ?? '');

                        if ($type === 'warning' || $type === 'revision' || str_contains($title, 'revision') || str_contains($message, 'revision')) {
                            $iconBg = 'bg-yellow-50';
                            $iconText = 'text-yellow-600';
                        } elseif ($type === 'success' || $type === 'received' || str_contains($title, 'confirmed') || str_contains($title, 'accepted') || str_contains($message, 'agreed')) {
                            $iconBg = 'bg-green-50';
                            $iconText = 'text-green-600';
                        }
                    @endphp

                    <!-- Notification Item Row -->
                    <a href="{{ isset($notification->id) ? route('notifications.redirect', $notification->id) : ($notification->data['url'] ?? '#') }}" class="p-6 flex items-start gap-4 hover:bg-gray-50/50 transition group {{ $isUnread ? 'bg-blue-50/20' : 'opacity-80 hover:opacity-100' }}">
                        
                        <!-- Dynamic Icon -->
                        <div class="w-10 h-10 rounded-full {{ $iconBg }} {{ $iconText }} flex items-center justify-center flex-shrink-0 mt-0.5">
                            @if($type === 'warning' || $type === 'revision' || str_contains($title, 'revision'))
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                            @elseif($type === 'success' || $type === 'received' || str_contains($title, 'confirmed'))
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            @else
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 11-6 0m6 0H9" />
                                </svg>
                            @endif
                        </div>
                        
                        <!-- Content (Title & Message) -->
                        <div class="flex-1 space-y-1">
                            @if(isset($notification->data['title']))
                                <h3 class="text-xs font-bold text-gray-900">
                                    {{ $notification->data['title'] }}
                                </h3>
                            @endif
                            <p class="text-xs text-gray-700 leading-relaxed font-medium">
                                {{ $notification->data['message'] ?? 'You have a new update regarding your manuscript.' }}
                            </p>
                            
                            <div class="flex items-center gap-2 pt-1 text-[10px] text-gray-400">
                                <span>📅</span>
                                <span>{{ $notification->created_at->diffForHumans() }}</span>
                            </div>
                        </div>
                        
                        <!-- Unread Indicator & Arrow -->
                        <div class="flex items-center gap-3 ml-4 mt-2">
                            @if($isUnread)
                                <span class="w-2.5 h-2.5 rounded-full bg-blue-600 flex-shrink-0"></span>
                            @else
                                <span class="w-2.5 h-2.5 rounded-full bg-gray-300 flex-shrink-0"></span>
                            @endif
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-300 group-hover:text-blue-600 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </div>

                    </a>
                @empty
                    <!-- Empty State -->
                    <div class="p-12 text-center space-y-3">
                        <div class="w-12 h-12 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-3 text-gray-400 border border-gray-100">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                            </svg>
                        </div>
                        <p class="text-xs font-bold text-gray-900">No notifications found.</p>
                        <p class="text-[11px] text-gray-500">You're all caught up! New manuscript updates will appear here.</p>
                    </div>
                @endforelse

            </div>
        </div>
    </div>
</x-app-layout>