<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'MANUSIGHT') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/Trumbowyg/2.27.3/ui/trumbowyg.min.css">
    </head>
    <body class="font-sans antialiased bg-[#F8FAFC]">
        
        @php
            $user = auth()->user();
            
            try {
                $unreadCount = $user ? $user->unreadNotifications->count() : 0;
                $dropdownNotifications = $user ? $user->notifications()->take(5)->get() : collect();
            } catch (\Exception $e) {
                $unreadCount = 0;
                $dropdownNotifications = collect();
            }
        @endphp

        <div class="relative min-h-screen font-sans">
            
            <!-- Sidebar Overlay -->
            <div id="sidebarOverlay" class="fixed inset-0 bg-black/40 z-40 hidden backdrop-blur-sm transition-opacity duration-300 opacity-0"></div>
        
            <!-- Sidebar -->
            <aside id="sidebar" class="fixed top-0 left-0 z-50 w-[280px] bg-[#11244E] text-white min-h-screen transform -translate-x-full transition-transform duration-300 ease-in-out flex flex-col shadow-2xl">
                
                <!-- Sidebar Header -->
                <div class="flex items-center justify-between px-6 py-5 bg-white border-b border-gray-200">
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('images/logo.png') }}" class="w-8 h-8 object-contain" alt="Logo">
                        <h1 class="font-bold tracking-widest text-lg text-[#11244E]">MANUSIGHT</h1>
                    </div>
                    <button id="closeSidebar" class="text-gray-500 hover:text-gray-800 p-1.5 rounded-lg hover:bg-gray-100 transition-colors duration-200 focus:outline-none cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
        
                <!-- Sidebar User Info -->
                <div class="px-6 py-6 border-b border-white/10">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-white/10 border border-white/20 flex items-center justify-center font-bold text-sm uppercase">
                            {{ $user ? substr($user->first_name, 0, 1) : 'U' }}
                        </div>
                        <div>
                            <h2 class="font-semibold text-sm">{{ $user ? $user->first_name . ' ' . $user->last_name : 'Guest' }}</h2>
                            <p class="text-xs text-blue-200 mt-0.5 capitalize">
                                @if($user && $user->hasRole('eic'))
                                    Editor-in-Chief
                                @else
                                    {{ $user->role->role_name ?? 'Author' }}
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
        
                <!-- Navigation -->
                <nav class="flex-1 px-4 py-6 space-y-1.5 overflow-y-auto flex flex-col">
                    
                    @if(Auth::check() && Auth::user()->hasRole('eic'))
                        
                        <!-- ========================================== -->
                        <!-- EDITOR-IN-CHIEF LINKS                      -->
                        <!-- ========================================== -->
                        
                        @php
                            $isDashboardActive = request()->routeIs('dashboard') || request()->is('eic/dashboard*');
                        @endphp

                        <!-- Dashboard -->
                        <a href="{{ route('dashboard') }}" class="w-full flex items-center gap-3 px-4 py-3 {{ $isDashboardActive ? 'bg-[#2A3F68] font-bold text-white shadow-sm' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200 text-left cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
                            <span class="pointer-events-none">Dashboard</span>
                        </a>

                        <!-- Journals Link -->
                        <a href="{{ route('eic.journals.index') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium text-gray-300 hover:bg-white/10 hover:text-white transition-colors {{ request()->routeIs('journals*') ? 'bg-white/10 text-white font-semibold' : '' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                            <span>Journals</span>
                        </a>

                        <!-- Staff Link -->
                        <a href="{{ route('eic.staff.index') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium text-gray-300 hover:bg-white/10 hover:text-white transition-colors {{ request()->routeIs('staff*') ? 'bg-white/10 text-white font-semibold' : '' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                            <span>Staff</span>
                        </a>

                        <!-- Reports -->
                        <button onclick="switchView('reports'); toggleSidebar();" id="navReportsBtn" class="w-full flex items-center gap-3 px-4 py-3 text-blue-200 hover:bg-white/10 hover:text-white rounded-xl font-medium text-sm transition-all duration-200 text-left cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 opacity-80 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
                            <span class="pointer-events-none">Reports</span>
                        </button>

                        <!-- Notifications -->
                        <a href="{{ route('notifications.index') }}" onclick="toggleSidebar();" class="flex items-center justify-between px-4 py-3 {{ request()->routeIs('notifications.*') ? 'bg-[#2A3F68] font-bold text-white shadow-sm' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200 group">
                            <div class="flex items-center gap-3 pointer-events-none">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 opacity-80" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                                Notifications
                            </div>
                            @if($unreadCount > 0)
                                <span class="bg-[#FF3B30] text-white text-[11px] font-bold px-2 py-0.5 rounded-full shadow-sm">{{ $unreadCount }}</span>
                            @endif
                        </a>

                        <!-- Settings -->
                        <a href="{{ route('profile.edit') }}" onclick="toggleSidebar();" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('profile.*') ? 'bg-[#2A3F68] font-bold text-white shadow-sm' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 opacity-80 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                            <span class="pointer-events-none">Settings</span>
                        </a>

                    @elseif(Auth::check() && Auth::user()->hasRole('twg'))
 
                        <!-- ========================================== -->
                        <!-- TWG COORDINATOR LINKS                       -->
                        <!-- ========================================== -->
                    
                        <a href="{{ route('twg.dashboard') }}" onclick="toggleSidebar();"
                        class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('twg.dashboard') || request()->routeIs('twg.manuscripts.*') ? 'bg-[#2A3F68] font-bold text-white shadow-sm' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
                            <span>Dashboard</span>
                        </a>
                    
                        <a href="{{ route('twg.issues.index') }}" onclick="toggleSidebar();"
                        class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('twg.issues.*') ? 'bg-[#2A3F68] font-bold text-white shadow-sm' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" /></svg>
                            <span>Issue Management</span>
                        </a>
                    
                        <a href="{{ route('notifications.index') }}" onclick="toggleSidebar();"
                        class="flex items-center justify-between px-4 py-3 {{ request()->routeIs('notifications.*') ? 'bg-[#2A3F68] font-bold text-white shadow-sm' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
                            <div class="flex items-center gap-3">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                                Notifications
                            </div>
                            @if($unreadCount > 0)
                                <span class="bg-[#FF3B30] text-white text-[11px] font-bold px-2 py-0.5 rounded-full shadow-sm">{{ $unreadCount }}</span>
                            @endif
                        </a>
                    
                        <a href="{{ route('profile.edit') }}" onclick="toggleSidebar();"
                        class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('profile.*') ? 'bg-[#2A3F68] font-bold text-white shadow-sm' : 'text-blue-200 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                            <span>Settings</span>
                        </a>

                    @else
                    
                        <!-- ========================================== -->
                        <!-- AUTHOR LINKS                               -->
                        <!-- ========================================== -->
                        
                        <a href="{{ route('dashboard') }}" onclick="toggleSidebar();" class="flex items-center justify-between px-4 py-3 {{ request()->routeIs('dashboard') ? 'bg-[#1C355D] text-white font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
                            <div class="flex items-center gap-3 pointer-events-none">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                </svg>
                                My Manuscripts
                            </div>
                        </a>
            
                        <a href="{{ route('manuscript.create') }}" onclick="toggleSidebar();" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('manuscript.create') ? 'bg-[#1C355D] text-white font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                            </svg>
                            <span class="pointer-events-none">Submit Manuscript</span>
                        </a>

                        <a href="{{ route('notifications.index') ?? '#' }}" onclick="toggleSidebar();" class="flex items-center justify-between px-4 py-3 {{ request()->routeIs('notifications.*') ? 'bg-[#1C355D] text-white font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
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
            
                        <a href="{{ route('profile.edit') }}" onclick="toggleSidebar();" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('profile.*') ? 'bg-[#1C355D] text-white font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }} rounded-xl text-sm transition-all duration-200">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span class="pointer-events-none">Settings</span>
                        </a>
                        
                    @endif
                </nav>
        
                <!-- Logout -->
                <div class="px-4 py-6 border-t border-white/10">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex items-center gap-3 w-full px-4 py-3 text-gray-300 hover:bg-white/10 hover:text-white rounded-xl font-medium text-sm transition-all duration-200 cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            <span class="pointer-events-none">Log Out</span>
                        </button>
                    </form>
                </div>
            </aside>
        
            <!-- Main Content Area -->
            <div class="flex-1 min-h-screen flex flex-col">
                
                <!-- Top Navigation -->
                <header class="bg-white border-b border-gray-200 sticky top-0 z-30 h-[72px] flex items-center justify-between px-4 sm:px-6">
                    
                    <!-- Left: Menu & Mobile Logo -->
                    <div class="flex items-center gap-4 sm:gap-6">
                        <button id="openSidebar" class="text-gray-500 hover:text-gray-800 bg-gray-50 hover:bg-gray-100 p-2 rounded-lg transition-colors duration-200 focus:outline-none cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>
                        
                        <div class="flex items-center gap-3">
                            <img src="{{ asset('images/logo.png') }}" class="w-8 h-8 object-contain" alt="Logo">
                            <h1 class="font-bold text-[#11244E] tracking-widest text-base sm:text-lg">MANUSIGHT</h1>
                        </div>
                    </div>
        
                    <!-- Right: Date, Notifications, Profile -->
                    <div class="flex items-center gap-4 sm:gap-6 ml-auto">
                        <div class="hidden md:block text-sm text-gray-500 font-medium">
                            {{ now()->format('D, M d, Y') }}
                        </div>
        
                        <!-- Notification Bell -->
                        <div class="relative">
                            <button id="notificationBtn" class="relative text-gray-500 hover:text-gray-800 transition focus:outline-none mt-1 cursor-pointer">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 11-6 0m6 0H9" />
                                </svg>
                                
                                @if($unreadCount > 0)
                                    <span class="absolute -top-0.5 -right-0.5 w-2.5 h-2.5 bg-red-500 border-2 border-white rounded-full"></span>
                                @endif
                            </button>
        
                            <!-- Notification Dropdown -->
                            <div id="notificationDropdown" class="hidden absolute right-0 mt-4 w-72 sm:w-[400px] bg-white rounded-xl shadow-xl border border-gray-100 overflow-hidden z-50 transform origin-top-right transition-all">
                                <div class="flex justify-between items-center px-5 py-4 border-b border-gray-100">
                                    <div class="flex items-center gap-2">
                                        <h2 class="font-bold text-gray-800">Notifications</h2>
                                        @if($unreadCount > 0)
                                            <span class="text-red-500 text-xs font-semibold bg-red-50 px-2 py-0.5 rounded-full">{{ $unreadCount }} new</span>
                                        @endif
                                    </div>
                                    @if($unreadCount > 0)
                                        <form action="{{ route('notifications.read-all') ?? '#' }}" method="POST">
                                            @csrf
                                            <button type="submit" class="text-xs font-semibold text-blue-600 hover:text-blue-800 cursor-pointer">
                                                Mark all read
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            
                                <div class="max-h-[350px] overflow-y-auto custom-scrollbar">
                                    @forelse($dropdownNotifications as $notification)
                                        @php
                                            $isUnread = $notification->unread();
                                            $type = $notification->data['type'] ?? 'info';
                                        @endphp
                                        <a href="{{ route('notifications.redirect', $notification->id) }}" class="block px-5 py-4 hover:bg-gray-50 border-b border-gray-50 last:border-0 transition {{ $isUnread ? '' : 'opacity-70' }}">
                                            <div class="flex gap-4">
                                                <div class="w-2 h-2 mt-1.5 rounded-full {{ $isUnread ? 'bg-blue-500' : 'bg-gray-300' }} flex-shrink-0"></div>
                                                <div>
                                                    <h3 class="font-semibold text-sm text-gray-800">{{ $notification->data['title'] ?? 'New Update' }}</h3>
                                                    <p class="text-sm text-gray-500 mt-1 line-clamp-1">{{ $notification->data['message'] ?? 'You have a new update.' }}</p>
                                                    <span class="text-xs text-gray-400 mt-2 block">{{ $notification->created_at->diffForHumans() }}</span>
                                                </div>
                                            </div>
                                        </a>
                                    @empty
                                        <div class="px-5 py-8 text-center text-gray-500 text-sm">
                                            No recent notifications.
                                        </div>
                                    @endforelse
                                </div>
                                
                                <div class="border-t border-gray-100 p-3 text-center bg-gray-50/50">
                                    <a href="{{ route('notifications.index') ?? '#' }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800">
                                        View all notifications &rarr;
                                    </a>
                                </div>
                            </div>
                        </div>
        
                        <div class="w-px h-6 bg-gray-200 hidden md:block"></div>
        
                        <!-- Profile / Account Dropdown -->
                        <div class="relative">
                            <button id="profileBtn" class="flex items-center gap-2 sm:gap-3 focus:outline-none hover:bg-gray-50 p-1.5 sm:pl-1.5 sm:pr-3 rounded-full sm:rounded-xl transition-colors cursor-pointer">
                                <div class="w-8 h-8 rounded-full bg-[#11244E] text-white flex items-center justify-center text-sm font-bold shadow-sm uppercase pointer-events-none">
                                    {{ $user ? substr($user->first_name, 0, 1) : 'U' }}
                                </div>
                                <span class="hidden md:block font-medium text-sm text-gray-700 pointer-events-none">{{ $user ? $user->first_name . ' ' . $user->last_name : 'Guest' }}</span>
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400 hidden md:block pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
        
                            <!-- Account Dropdown Container -->
                            <div id="profileDropdown" class="hidden absolute right-0 mt-3 w-72 bg-white rounded-2xl shadow-xl border border-gray-100 py-3 z-50 text-xs">
                                
                                <!-- Active User -->
                                <div class="px-4 py-2.5 flex items-center justify-between border-b border-gray-100">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-full bg-[#11244E] text-white flex items-center justify-center font-bold text-sm flex-shrink-0 uppercase">
                                            {{ $user ? substr($user->first_name, 0, 1) : 'U' }}
                                        </div>
                                        <div class="overflow-hidden">
                                            <p class="font-bold text-gray-900 truncate">{{ $user ? $user->first_name . ' ' . $user->last_name : 'Guest' }}</p>
                                            <p class="text-gray-500 text-[11px] truncate">{{ $user->email ?? '' }}</p>
                                        </div>
                                    </div>
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-green-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>

                                <!-- Log Out Button -->
                                <div class="p-2">
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="w-full flex items-center gap-3 px-3 py-2.5 text-gray-600 hover:bg-red-50 hover:text-red-600 rounded-xl font-medium text-xs transition-colors cursor-pointer">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                            </svg>
                                            <span>Log Out</span>
                                        </button>
                                    </form>
                                </div>

                            </div>
                        </div>
                    </div>
                </header>
        
                <!-- Slot where page content will be injected -->
                <main class="flex-1 w-full relative z-10">
                    {{ $slot }}
                </main>
            </div>
            
            <!-- Floating Help Button -->
            <button class="fixed bottom-6 right-6 w-11 h-11 bg-[#242424] text-white rounded-full shadow-lg flex items-center justify-center font-bold text-lg hover:bg-black transition-colors z-40 cursor-pointer">
                ?
            </button>
        </div>

        <!-- Scripts -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/Trumbowyg/2.27.3/trumbowyg.min.js"></script>
        
        <script>
            $(document).ready(function() {
                $('.trumbowyg-editor').trumbowyg();
            });

            // Global toggleSidebar function so it automatically hides/shows the sidebar
            function toggleSidebar() {
                const sidebar = document.getElementById('sidebar');
                const sidebarOverlay = document.getElementById('sidebarOverlay');
                if (!sidebar || !sidebarOverlay) return;

                const isClosed = sidebar.classList.contains('-translate-x-full');
                if (isClosed) {
                    sidebar.classList.remove('-translate-x-full');
                    sidebarOverlay.classList.remove('hidden');
                    setTimeout(() => sidebarOverlay.classList.remove('opacity-0'), 10);
                } else {
                    sidebar.classList.add('-translate-x-full');
                    sidebarOverlay.classList.add('opacity-0');
                    setTimeout(() => sidebarOverlay.classList.add('hidden'), 300);
                }
            }

            // Frontend view switcher between Dashboard and Reports for EIC with strict single active state handling
            function switchView(viewName) {
                const dashboardView = document.getElementById('dashboardView');
                const reportsView = document.getElementById('reportsView');
                const navDashboardBtn = document.getElementById('navDashboardBtn');
                const navReportsBtn = document.getElementById('navReportsBtn');

                if (!dashboardView || !reportsView) return; // Safely exit if not on a view-switching page

                const activeClasses = "w-full flex items-center gap-3 px-4 py-3 bg-[#2A3F68] font-bold text-white shadow-sm rounded-xl text-sm transition-all duration-200 text-left cursor-pointer";
                const inactiveClasses = "w-full flex items-center gap-3 px-4 py-3 text-blue-200 hover:bg-white/10 hover:text-white rounded-xl font-medium text-sm transition-all duration-200 text-left cursor-pointer";

                if (viewName === 'reports') {
                    dashboardView.classList.add('hidden');
                    reportsView.classList.remove('hidden');
                    
                    if (navReportsBtn) navReportsBtn.className = activeClasses;
                    if (navDashboardBtn) navDashboardBtn.className = inactiveClasses;
                } else {
                    reportsView.classList.add('hidden');
                    dashboardView.classList.remove('hidden');
                    
                    if (navDashboardBtn) navDashboardBtn.className = activeClasses;
                    if (navReportsBtn) navReportsBtn.className = inactiveClasses;
                }
            }

            document.addEventListener('DOMContentLoaded', function () {
                const openSidebar = document.getElementById('openSidebar');
                const closeSidebar = document.getElementById('closeSidebar');
                const sidebarOverlay = document.getElementById('sidebarOverlay');
            
                if (openSidebar) openSidebar.addEventListener('click', toggleSidebar);
                if (closeSidebar) closeSidebar.addEventListener('click', toggleSidebar);
                if (sidebarOverlay) sidebarOverlay.addEventListener('click', toggleSidebar);
            
                const notificationBtn = document.getElementById('notificationBtn');
                const notificationDropdown = document.getElementById('notificationDropdown');
                const profileBtn = document.getElementById('profileBtn');
                const profileDropdown = document.getElementById('profileDropdown');
            
                if (notificationBtn && notificationDropdown) {
                    notificationBtn.addEventListener('click', function(e){
                        e.stopPropagation();
                        notificationDropdown.classList.toggle('hidden');
                        if (profileDropdown) profileDropdown.classList.add('hidden');
                    });
                }
            
                if (profileBtn && profileDropdown) {
                    profileBtn.addEventListener('click', function(e){
                        e.stopPropagation();
                        profileDropdown.classList.toggle('hidden');
                        if (notificationDropdown) notificationDropdown.classList.add('hidden');
                    });
                }
            
                document.addEventListener('click', function(){
                    if(notificationDropdown && !notificationDropdown.classList.contains('hidden')) {
                        notificationDropdown.classList.add('hidden');
                    }
                    if(profileDropdown && !profileDropdown.classList.contains('hidden')) {
                        profileDropdown.classList.add('hidden');
                    }
                });
            
                if (notificationDropdown) notificationDropdown.addEventListener('click', function(e) { e.stopPropagation(); });
                if (profileDropdown) profileDropdown.addEventListener('click', function(e) { e.stopPropagation(); });
            });
        </script>
        
        <style>
            .custom-scrollbar::-webkit-scrollbar { width: 6px; }
            .custom-scrollbar::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 8px; }
            .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 8px; }
            .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        </style>
    </body>
</html>