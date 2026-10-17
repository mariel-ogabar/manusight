<!-- PUBLICATION DIRECTOR NAVIGATION LINKS -->

<a href="{{ route('publication-director.dashboard') }}" class="w-full flex items-center gap-3 px-4 py-3 {{ request()->routeIs('publication-director.dashboard') ? 'bg-[#2A3F68] font-bold text-white shadow-sm' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
    </svg>
    <span>Dashboard</span>
</a>

<a href="{{ route('publication-director.journals.index') }}" class="w-full flex items-center gap-3 px-4 py-3 {{ request()->routeIs('publication-director.journals*') ? 'bg-[#2A3F68] font-bold text-white shadow-sm' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s4.332.477 5.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
    </svg>
    <span>Journal Settings</span>
</a>

<a href="{{ route('publication-director.subject-areas.index') }}" class="w-full flex items-center gap-3 px-4 py-3 {{ request()->routeIs('publication-director.subject-areas*') ? 'bg-[#2A3F68] font-bold text-white shadow-sm' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
    </svg>
    <span>Subject Areas</span>
</a>

<a href="{{ route('publication-director.publication-issues.index') }}" class="w-full flex items-center gap-3 px-4 py-3 {{ request()->routeIs('publication-director.publication-issues*') ? 'bg-[#2A3F68] font-bold text-white shadow-sm' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z" />
    </svg>
    <span>Publication Issues</span>
</a>

<a href="{{ route('publication-director.staff.index') }}" class="w-full flex items-center gap-3 px-4 py-3 {{ request()->routeIs('publication-director.staff*') ? 'bg-[#2A3F68] font-bold text-white shadow-sm' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
    </svg>
    <span>User Management</span>
</a>

<a href="{{ route('reports.index') }}" onclick="toggleSidebar();" class="w-full flex items-center gap-3 px-4 py-3 {{ request()->routeIs('reports.*') ? 'bg-[#2A3F68] font-bold text-white shadow-sm' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
    <span class="pointer-events-none">Reports</span>
</a>

<a href="{{ route('notifications.index') }}" onclick="toggleSidebar();" class="flex items-center justify-between px-4 py-3 {{ request()->routeIs('notifications.*') ? 'bg-[#2A3F68] font-bold text-white shadow-sm' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200 group">
    <div class="flex items-center gap-3 pointer-events-none">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 opacity-80" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
        Notifications
    </div>
    @if($unreadCount > 0)
        <span class="bg-[#FF3B30] text-white text-[11px] font-bold px-2 py-0.5 rounded-full shadow-sm">{{ $unreadCount }}</span>
    @endif
</a>

<a href="{{ route('profile.edit') }}" class="w-full flex items-center gap-3 px-4 py-3 {{ request()->routeIs('profile.*') ? 'bg-[#2A3F68] font-bold text-white shadow-sm' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z" />
    </svg>
    <span>Settings</span>
</a>