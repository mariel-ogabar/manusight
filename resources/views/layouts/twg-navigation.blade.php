<!-- TWG NAVIGATION CONTAINER WITH BALANCED SCROLL -->
<div class="h-[calc(100vh-4rem)] overflow-y-auto pr-2 space-y-6 pb-28" style="scrollbar-width: thin; scrollbar-color: rgba(255, 255, 255, 0.2) transparent;">
    <style>
        div::-webkit-scrollbar {
            width: 5px;
        }
        div::-webkit-scrollbar-track {
            background: transparent;
        }
        div::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 9999px;
        }
        div::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.4);
        }
    </style>

    <!-- TWG NAVIGATION LINKS -->
    <div class="space-y-1">
        <a href="{{ route('twg.dashboard') }}" onclick="toggleSidebar();" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('twg.dashboard') ? 'bg-[#2A3F68] font-bold text-white shadow-sm' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
            <span>Dashboard</span>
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
    </div>

    <!-- SWITCH ROLE SECTION -->
    <div class="mt-6 pt-4 border-t border-blue-900/60 pb-4">
        <p class="px-4 text-[10px] uppercase tracking-wider text-blue-300/60 font-bold mb-2">Switch Role</p>
        
        <div class="space-y-1">
            <!-- Coordinator Role -->
            <a href="{{ route('twg.switch-role', ['role' => 'coordinator']) }}" onclick="toggleSidebar();" class="flex items-center justify-between px-4 py-2.5 {{ (request()->routeIs('twg.dashboard') || request()->route('role') == 'coordinator') ? 'bg-[#2A3F68] text-white font-semibold shadow-sm border border-blue-800/40' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
                <div class="flex items-center gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 {{ (request()->routeIs('twg.dashboard') || request()->route('role') == 'coordinator') ? 'text-blue-300' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span>Coordinator</span>
                </div>
                @if(request()->routeIs('twg.dashboard') || request()->route('role') == 'coordinator')
                    <span class="w-2 h-2 rounded-full bg-emerald-400 shadow-xs shadow-emerald-400"></span>
                @endif
            </a>

            <!-- Copyeditor Role -->
            <a href="{{ route('twg.switch-role', ['role' => 'copyeditor']) }}" onclick="toggleSidebar();" class="flex items-center justify-between px-4 py-2.5 {{ (request()->routeIs('twg.copyeditor.dashboard') || request()->route('role') == 'copyeditor') ? 'bg-[#2A3F68] text-white font-semibold shadow-sm border border-blue-800/40' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
                <div class="flex items-center gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 {{ (request()->routeIs('twg.copyeditor.dashboard') || request()->route('role') == 'copyeditor') ? 'text-blue-300' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                    <span>Copyeditor</span>
                </div>
                @if(request()->routeIs('twg.copyeditor.dashboard') || request()->route('role') == 'copyeditor')
                    <span class="w-2 h-2 rounded-full bg-emerald-400 shadow-xs shadow-emerald-400"></span>
                @endif
            </a>

            <!-- Layout Artist Role -->
            <a href="{{ route('twg.switch-role', ['role' => 'layout-artist']) }}" onclick="toggleSidebar();" class="flex items-center justify-between px-4 py-2.5 {{ (request()->routeIs('twg.layout-artist.dashboard') || request()->route('role') == 'layout-artist') ? 'bg-[#2A3F68] text-white font-semibold shadow-sm border border-blue-800/40' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
                <div class="flex items-center gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 {{ (request()->routeIs('twg.layout-artist.dashboard') || request()->route('role') == 'layout-artist') ? 'text-blue-300' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>Layout Artist</span>
                </div>
                @if(request()->routeIs('twg.layout-artist.dashboard') || request()->route('role') == 'layout-artist')
                    <span class="w-2 h-2 rounded-full bg-emerald-400 shadow-xs shadow-emerald-400"></span>
                @endif
            </a>

            <!-- Production Role -->
            <a href="{{ route('twg.switch-role', ['role' => 'production']) }}" onclick="toggleSidebar();" class="flex items-center justify-between px-4 py-2.5 {{ request()->route('role') == 'production' ? 'bg-[#2A3F68] text-white font-semibold shadow-sm border border-blue-800/40' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
                <div class="flex items-center gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 {{ request()->route('role') == 'production' ? 'text-blue-300' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2h0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    <span>Production</span>
                </div>
                @if(request()->route('role') == 'production')
                    <span class="w-2 h-2 rounded-full bg-emerald-400 shadow-xs shadow-emerald-400"></span>
                @endif
            </a>

            <!-- Print Role -->
            <a href="{{ route('twg.switch-role', ['role' => 'print']) }}" onclick="toggleSidebar();" class="flex items-center justify-between px-4 py-2.5 {{ request()->route('role') == 'print' ? 'bg-[#2A3F68] text-white font-semibold shadow-sm border border-blue-800/40' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
                <div class="flex items-center gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 {{ request()->route('role') == 'print' ? 'text-blue-300' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Print</span>
                </div>
                @if(request()->route('role') == 'print')
                    <span class="w-2 h-2 rounded-full bg-emerald-400 shadow-xs shadow-emerald-400"></span>
                @endif
            </a>

            <!-- Distribution Role -->
            <a href="{{ route('twg.switch-role', ['role' => 'distribution']) }}" onclick="toggleSidebar();" class="flex items-center justify-between px-4 py-2.5 {{ request()->route('role') == 'distribution' ? 'bg-[#2A3F68] text-white font-semibold shadow-sm border border-blue-800/40' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
                <div class="flex items-center gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 {{ request()->route('role') == 'distribution' ? 'text-blue-300' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Distribution</span>
                </div>
                @if(request()->route('role') == 'distribution')
                    <span class="w-2 h-2 rounded-full bg-emerald-400 shadow-xs shadow-emerald-400"></span>
                @endif
            </a>
        </div>
    </div>

    <!-- LOG OUT SECTION -->
    <div class="mt-4 pt-4 border-t border-blue-900/60 pb-8">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full flex items-center gap-3 px-4 py-3 text-blue-200 hover:bg-white/10 hover:text-white rounded-xl text-sm transition-all duration-200 cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                <span>Log Out</span>
            </button>
        </form>
    </div>
</div>