<!-- AUTHOR NAVIGATION LINKS -->
<a href="{{ route('dashboard') }}" onclick="toggleSidebar();" class="flex items-center justify-between px-4 py-3 {{ request()->routeIs('dashboard') ? 'bg-[#2A3F68] text-white font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
    <div class="flex items-center gap-3 pointer-events-none">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
        </svg>
        My Manuscripts
    </div>
</a>

<a href="{{ route('author.journals.index') }}" onclick="toggleSidebar();" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('author.journals.*') ? 'bg-[#2A3F68] text-white font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a2 2 0 012-2h12a2 2 0 012 2v14a2 2 0 01-2 2H6a2 2 0 01-2-2V5z" />
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h8M8 11h8M8 15h5" />
    </svg>
    <span class="pointer-events-none">Journal Directory</span>
</a>

<a href="{{ route('manuscript.create') }}" onclick="toggleSidebar();" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('manuscript.create') ? 'bg-[#2A3F68] text-white font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
    </svg>
    <span class="pointer-events-none">Submit Manuscript</span>
</a>

<a href="{{ route('notifications.index') }}" onclick="toggleSidebar();" class="flex items-center justify-between px-4 py-3 {{ request()->routeIs('notifications.*') ? 'bg-[#2A3F68] text-white font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
    <div class="flex items-center gap-3 pointer-events-none">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 11-6 0m6 0H9" />
        </svg>
        Notifications
    </div>
    @if($unreadCount > 0)
        <span class="bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center text-[10px] font-bold shadow-sm">{{ $unreadCount }}</span>
    @endif
</a>

<a href="{{ route('profile.edit') }}" onclick="toggleSidebar();" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('profile.*') ? 'bg-[#2A3F68] text-white font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
    </svg>
    <span class="pointer-events-none">Settings</span>
</a>