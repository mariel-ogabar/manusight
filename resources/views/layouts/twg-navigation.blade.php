<!-- TWG NAVIGATION LINKS -->
<a href="{{ route('twg.dashboard') }}" onclick="toggleSidebar();" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('twg.dashboard') || request()->routeIs('twg.manuscripts.*') ? 'bg-[#2A3F68] font-bold text-white shadow-sm' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
    <span>Dashboard</span>
</a>

<a href="{{ route('twg.issues.index') }}" onclick="toggleSidebar();" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('twg.issues.*') ? 'bg-[#2A3F68] font-bold text-white shadow-sm' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" /></svg>
    <span>Issue Management</span>
</a>

        <!-- Manuscripts Link -->
        <a href="{{ route('twg.manuscripts.index') ?? '#' }}" onclick="toggleSidebar();" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('twg.manuscripts.*') ? 'bg-[#2A3F68] font-bold text-white shadow-sm' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
            <span>Manuscripts</span>
        </a>

        <!-- Issue Management Link -->
        <a href="{{ route('twg.issues.index') }}" onclick="toggleSidebar();" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('twg.issues.*') ? 'bg-[#2A3F68] font-bold text-white shadow-sm' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" /></svg>
            <span>Issue Management</span>
        </a>

        <a href="{{ route('profile.edit') }}" onclick="toggleSidebar();" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('profile.*') ? 'bg-[#2A3F68] font-bold text-white shadow-sm' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
            <span>Settings</span>
        </a>
<a href="{{ route('notifications.index') }}" onclick="toggleSidebar();" class="flex items-center justify-between px-4 py-3 {{ request()->routeIs('notifications.*') ? 'bg-[#2A3F68] font-bold text-white shadow-sm' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
    <div class="flex items-center gap-3">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
        <span>Notifications</span>
    </div>
    @if($unreadCount > 0)
        <span class="bg-[#FF3B30] text-white text-[11px] font-bold px-2 py-0.5 rounded-full shadow-sm">{{ $unreadCount }}</span>
    @endif
</a>

<a href="{{ route('profile.edit') }}" onclick="toggleSidebar();" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('profile.*') ? 'bg-[#2A3F68] font-bold text-white shadow-sm' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
    <span>Settings</span>
</a>