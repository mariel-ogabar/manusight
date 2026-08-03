<x-app-layout>
    @php
        // FRONTEND SAFEGUARD:
        // Attempts to fetch real data. If the backend table doesn't exist yet,
        // it catches the error so your UI doesn't crash while you design it.
        try {
            $notifications = auth()->user()->notifications;
            $unreadCount = auth()->user()->unreadNotifications->count();
        } catch (\Exception $e) {
            $notifications = collect();
            $unreadCount = 0;
        }
    @endphp

    <div class="py-10 px-4 sm:px-6 lg:px-8 max-w-5xl mx-auto w-full">
        
        <!-- Header Section -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-8 gap-4">
            <div>
                <h1 class="text-3xl font-bold text-[#11244E]">Notifications</h1>
                <p class="text-gray-500 mt-1 text-sm">{{ $unreadCount }} unread notifications</p>
            </div>
            
            @if($unreadCount > 0)
                <form action="{{ route('notifications.markAllRead') ?? '#' }}" method="POST">
                    @csrf
                    <button type="submit" class="text-blue-600 hover:text-blue-800 font-medium text-sm transition">
                        Mark all as read
                    </button>
                </form>
            @endif
        </div>

        <!-- Notifications List -->
        <div class="space-y-4">
            
            @forelse($notifications as $notification)
                @php
                    $isUnread = $notification->unread();
                    
                    // Default styling
                    $iconBg = 'bg-blue-50';
                    $iconText = 'text-blue-500';
                    $borderStyle = $isUnread ? 'border-blue-200' : 'border-gray-200';
                    $opacityStyle = $isUnread ? 'opacity-100' : 'opacity-80 hover:opacity-100';
                    
                    // Dynamic styling based on notification type passed from backend
                    $type = $notification->data['type'] ?? 'info';
                    if ($type === 'warning' || $type === 'revision') {
                        $iconBg = 'bg-yellow-50';
                        $iconText = 'text-yellow-500';
                    } elseif ($type === 'success' || $type === 'received') {
                        $iconBg = 'bg-green-50';
                        $iconText = 'text-green-500';
                    }
                @endphp

                <a href="{{ $notification->data['url'] ?? '#' }}" class="block bg-white rounded-xl border {{ $borderStyle }} p-5 shadow-sm hover:shadow-md transition group {{ $opacityStyle }}">
                    <div class="flex items-start gap-4">
                        
                        <!-- Dynamic Icon -->
                        <div class="w-10 h-10 rounded-full {{ $iconBg }} {{ $iconText }} flex items-center justify-center flex-shrink-0 mt-0.5">
                            @if($type === 'warning' || $type === 'revision')
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                            @elseif($type === 'success' || $type === 'received')
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            @else
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 11-6 0m6 0H9" />
                                </svg>
                            @endif
                        </div>
                        
                        <!-- Dynamic Content -->
                        <div class="flex-1">
                            <h3 class="text-base font-semibold text-gray-900">
                                {{ $notification->data['title'] ?? 'New Update' }}
                            </h3>
                            <p class="text-sm text-gray-500 mt-1 leading-relaxed">
                                {{ $notification->data['message'] ?? 'You have a new update regarding your manuscript.' }}
                            </p>
                            <div class="flex items-center gap-1.5 mt-2.5 text-xs text-gray-400">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>{{ $notification->created_at->diffForHumans() }}</span>
                            </div>
                        </div>
                        
                        <!-- Dynamic Indicators (Blue dot if unread) -->
                        <div class="flex items-center gap-3 ml-4 mt-2">
                            @if($isUnread)
                                <div class="w-2 h-2 rounded-full bg-blue-500"></div>
                            @endif
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-gray-300 group-hover:text-blue-500 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </div>
                    </div>
                </a>
            @empty
                <!-- Empty State (Shows safely if table is missing or if user actually has 0 notifications) -->
                <div class="bg-white rounded-xl border border-gray-200 p-12 text-center shadow-sm">
                    <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 11-6 0m6 0H9" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-1">No notifications yet</h3>
                    <p class="text-gray-500 text-sm">You're all caught up! We'll notify you here when there are updates to your manuscripts.</p>
                </div>
            @endforelse

        </div>
    </div>
</x-app-layout>