<x-app-layout>

    @php
        try {
            $query = auth()->user()->notifications();
            
            $sort = request('sort', 'newest');
            if ($sort === 'oldest') {
                $query->oldest();
            } else {
                $query->latest();
            }

            $search = request('search');
            if ($search) {
                $notifications = $query->get()->filter(function ($notification) use ($search) {
                    $title = $notification->data['title'] ?? '';
                    $message = $notification->data['message'] ?? '';
                    return stripos($title, $search) !== false || stripos($message, $search) !== false;
                });
            } else {
                $notifications = $query->get();
            }

            // Phase 4: alert lifecycle rows for this user, keyed by alert id (one query).
            $alertRows = \App\Models\ScheduleAlertRecipient::where('user_id', auth()->id())->get()->keyBy('alert_id');

            $tab = request('tab');
            if (in_array($tab, ['unread', 'acknowledged', 'resolved'], true)) {
                $notifications = $notifications->filter(function ($n) use ($tab, $alertRows) {
                    $row = isset($n->data['alert_id']) ? $alertRows->get($n->data['alert_id']) : null;
                    return $tab === 'unread' ? $n->unread() : ($row && $row->state->value === $tab);
                });
            }

            $unreadCount = auth()->user()->unreadNotifications->count();
        } catch (\Exception $e) {
            $notifications = collect();
            $unreadCount = 0;
        }
    @endphp

    <div class="max-w-[1200px] mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 font-sans text-xs space-y-6">

        <!-- Back Navigation Link -->
        <div>
            <a href="{{ route('dashboard') }}" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-900 mb-2 transition">
                ← Back to Dashboard
            </a>
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <h1 class="text-xl font-bold text-[#11244E]">Notifications</h1>
                    <p class="text-xs text-gray-600 mt-0.5">{{ $unreadCount }} unread notifications</p>
                </div>
                
                @if($unreadCount > 0)
                    <form action="{{ route('notifications.read-all') }}" method="POST">
                        @csrf
                        <button type="submit" class="text-blue-600 hover:text-blue-800 font-semibold text-xs transition cursor-pointer">
                            Mark all as read
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <!-- Alert state tabs -->
        <div class="flex gap-2 text-xs">
            @foreach(['' => 'All', 'unread' => 'Unread', 'acknowledged' => 'Acknowledged', 'resolved' => 'Resolved'] as $key => $label)
                <a href="{{ route('notifications.index', array_filter(['tab' => $key, 'sort' => request('sort'), 'search' => request('search')])) }}"
                   class="px-3 py-1 rounded-full border {{ (request('tab') ?? '') === (string) $key ? 'bg-[#11244E] text-white border-[#11244E]' : 'bg-white text-gray-600 border-gray-300 hover:bg-gray-50' }}">{{ $label }}</a>
            @endforeach
        </div>

        <!-- Search Bar and Filter Bar -->
        <form method="GET" action="{{ route('notifications.index') }}" class="flex flex-col sm:flex-row gap-3 items-center justify-between">
            <div class="relative w-full">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </span>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search notifications..." class="w-full pl-9 pr-4 py-2 bg-white border border-gray-300 rounded-xl text-xs focus:outline-none focus:border-[#11244E] focus:ring-1 focus:ring-[#11244E] transition shadow-xs">
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto justify-end flex-shrink-0">
                <div class="relative flex items-center">
                    <span class="absolute left-3 pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                        </svg>
                    </span>
                    <select name="sort" id="sort" onchange="this.form.submit()" class="bg-white border border-gray-300 rounded-xl text-xs pl-9 pr-8 py-2 focus:outline-none focus:border-[#11244E] focus:ring-1 focus:ring-[#11244E] transition cursor-pointer shadow-xs min-w-[140px]">
                        <option value="newest" {{ request('sort', 'newest') === 'newest' ? 'selected' : '' }}>Newest first</option>
                        <option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>Oldest first</option>
                    </select>
                </div>
                @if(request('search') || request('sort'))
                    <a href="{{ route('notifications.index') }}" class="text-xs text-gray-500 hover:text-gray-700 underline px-1">Reset</a>
                @endif
            </div>
        </form>

        <!-- Notifications Container (Single Card with Divide-y) -->
        <div class="bg-white rounded-2xl border border-gray-200 shadow-xs divide-y divide-gray-100 overflow-hidden">
            
            @forelse($notifications as $notification)
                @php
                    $isUnread = $notification->unread();
                    
                    $iconBg = 'bg-blue-50';
                    $iconText = 'text-blue-600';
                    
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
                        @if(isset($notification->data['priority']))
                            @php
                                $prio = $notification->data['priority'];
                                $prioClass = ['info' => 'bg-blue-100 text-blue-700', 'warning' => 'bg-yellow-100 text-yellow-800', 'urgent' => 'bg-red-100 text-red-700', 'critical' => 'bg-purple-100 text-purple-700'][$prio] ?? 'bg-gray-100 text-gray-700';
                            @endphp
                            <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $prioClass }}">{{ $prio }}</span>
                        @endif
                        <p class="text-xs text-gray-700 leading-relaxed font-medium">
                            {{ $notification->data['message'] ?? 'You have a new update regarding your manuscript.' }}
                        </p>
                        
                        <div class="flex items-center gap-2 pt-1 text-[11px] text-gray-400">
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

                @php $alertRow = isset($notification->data['alert_id']) ? $alertRows->get($notification->data['alert_id']) : null; @endphp
                @if($alertRow)
                    <div class="px-6 pb-4 -mt-2 flex items-center gap-3 text-[11px]">
                        <span class="text-gray-400">Status: <span class="font-semibold text-gray-600">{{ $alertRow->state->label() }}</span></span>
                        @if($alertRow->state->value === 'unread' || $alertRow->state->value === 'read')
                            <form method="POST" action="{{ route('alerts.acknowledge', $alertRow) }}">@csrf
                                <button type="submit" class="text-blue-600 hover:text-blue-800 font-semibold cursor-pointer">Acknowledge</button>
                            </form>
                        @endif
                        @if($alertRow->state->value !== 'resolved')
                            <form method="POST" action="{{ route('alerts.resolve', $alertRow) }}">@csrf
                                <button type="submit" class="text-green-700 hover:text-green-900 font-semibold cursor-pointer">Resolve</button>
                            </form>
                        @endif
                    </div>
                @endif
            @empty
                <!-- Empty State -->
                <div class="p-12 text-center space-y-3">
                    <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-3 text-gray-300">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                        </svg>
                    </div>
                    <p class="text-gray-800 font-bold text-xs">No notifications found.</p>
                    <p class="text-gray-400 text-[11px]">You're all caught up! New manuscript updates will appear here.</p>
                </div>
            @endforelse

        </div>
    </div>
</x-app-layout>