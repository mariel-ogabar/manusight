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

        <style>
            .trumbowyg-editor ul {
                list-style-type: disc;
                padding-left: 2rem;
            }

            .trumbowyg-editor ol {
                list-style-type: decimal;
                padding-left: 2rem;
            }

            .trumbowyg-editor li {
                display: list-item;
            }
        </style>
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
                            <h2 class="font-semibold text-sm">
                                {{ $user ? $user->first_name . ' ' . $user->last_name : 'Guest' }}
                            </h2>

                            <p class="text-xs text-blue-200 mt-0.5 capitalize">
                                @if($user && $user->hasRole('publication_director'))
                                    Publication Director
                                @elseif($user && $user->hasRole('eic'))
                                    Editor-in-Chief
                                @elseif($user && $user->hasRole('twg_coordinator'))
                                    TWG Coordinator
                                @elseif($user && $user->hasRole('twg_member'))
                                    TWG Member
                                @elseif($user && $user->hasRole('editor'))
                                    Section Editor
                                @elseif($user && $user->hasRole('reviewer'))
                                    Reviewer
                                @else
                                    {{ $user->getRoleNames()->first() ?? 'Author' }}
                                @endif
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Navigation -->
                <nav class="flex-1 px-4 py-6 space-y-1.5 overflow-y-auto flex flex-col">
                    @if(Auth::check())
                        @php $currentUser = Auth::user(); @endphp

                        @if($currentUser->hasRole('publication_director'))
                            @include('layouts.publication-director-navigation')
                        @elseif($currentUser->hasRole('eic'))
                            @include('layouts.eic-navigation')
                        @elseif($currentUser->hasAnyRole(['twg_coordinator', 'twg_member']))
                            @include('layouts.twg-navigation')
                        @elseif($currentUser->hasRole('editor'))
                            @include('layouts.editor-navigation')
                        @elseif($currentUser->hasRole('reviewer'))
                            @include('layouts.reviewer-navigation')
                        @else
                            @include('layouts.author-navigation')
                        @endif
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

                    <!-- Right: Author Navigation, Date, Notifications, Profile -->
                    <div class="flex items-center gap-4 sm:gap-6 ml-auto">

                        @if($user && $user->hasRole('author'))
                            <div class="hidden md:flex items-center gap-5 text-sm font-medium">
                                <a
                                    href="{{ route('author.home') }}"
                                    class="{{ request()->routeIs('author.home', 'author.journals.*') ? 'text-[#11244E] font-semibold' : 'text-gray-500 hover:text-[#11244E]' }} transition"
                                >
                                    Home
                                </a>

                                <a
                                    href="{{ route('dashboard') }}"
                                    class="{{ request()->routeIs('dashboard') ? 'text-[#11244E] font-semibold' : 'text-gray-500 hover:text-[#11244E]' }} transition"
                                >
                                    My Dashboard
                                </a>
                            </div>
                        @endif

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
                                            <span class="text-red-500 text-xs font-semibold bg-red-50 px-2 py-0.5 rounded-full">
                                                {{ $unreadCount }} new
                                            </span>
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
                                        @endphp

                                        <a
                                            href="{{ route('notifications.redirect', $notification->id) }}"
                                            class="block px-5 py-4 hover:bg-gray-50 border-b border-gray-50 last:border-0 transition {{ $isUnread ? '' : 'opacity-70' }}"
                                        >
                                            <div class="flex gap-4">
                                                <div class="w-2 h-2 mt-1.5 rounded-full {{ $isUnread ? 'bg-blue-500' : 'bg-gray-300' }} flex-shrink-0"></div>

                                                <div>
                                                    <h3 class="font-semibold text-sm text-gray-800">
                                                        {{ $notification->data['title'] ?? 'New Update' }}
                                                    </h3>

                                                    <p class="text-sm text-gray-500 mt-1 line-clamp-1">
                                                        {{ $notification->data['message'] ?? 'You have a new update.' }}
                                                    </p>

                                                    <span class="text-xs text-gray-400 mt-2 block">
                                                        {{ $notification->created_at->diffForHumans() }}
                                                    </span>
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
                                    <a
                                        href="{{ route('notifications.index') ?? '#' }}"
                                        class="text-xs font-semibold text-blue-600 hover:text-blue-800"
                                    >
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

                                <span class="hidden md:block font-medium text-sm text-gray-700 pointer-events-none">
                                    {{ $user ? $user->first_name . ' ' . $user->last_name : 'Guest' }}
                                </span>

                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400 hidden md:block pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <!-- Account Dropdown Container -->
                            <div id="profileDropdown" class="hidden absolute right-0 mt-3 w-72 bg-white rounded-2xl shadow-xl border border-gray-100 py-3 z-50 text-xs">

                                <div class="px-4 py-2.5 flex items-center justify-between border-b border-gray-100">
                                    <div class="flex items-center gap-3">

                                        <div class="w-9 h-9 rounded-full bg-[#11244E] text-white flex items-center justify-center font-bold text-sm flex-shrink-0 uppercase">
                                            {{ $user ? substr($user->first_name, 0, 1) : 'U' }}
                                        </div>

                                        <div class="overflow-hidden">
                                            <p class="font-bold text-gray-900 truncate">
                                                {{ $user ? $user->first_name . ' ' . $user->last_name : 'Guest' }}
                                            </p>

                                            <p class="text-gray-500 text-[11px] truncate">
                                                {{ $user->email ?? '' }}
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div class="p-2">
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf

                                        <button type="submit" class="w-full flex items-center gap-3 px-3 py-2.5 text-gray-600 hover:bg-red-50 hover:text-red-600 rounded-xl font-medium text-xs transition-colors cursor-pointer">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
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
                    notificationBtn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        notificationDropdown.classList.toggle('hidden');

                        if (profileDropdown) {
                            profileDropdown.classList.add('hidden');
                        }
                    });
                }

                if (profileBtn && profileDropdown) {
                    profileBtn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        profileDropdown.classList.toggle('hidden');

                        if (notificationDropdown) {
                            notificationDropdown.classList.add('hidden');
                        }
                    });
                }

                document.addEventListener('click', function() {
                    if (notificationDropdown && !notificationDropdown.classList.contains('hidden')) {
                        notificationDropdown.classList.add('hidden');
                    }

                    if (profileDropdown && !profileDropdown.classList.contains('hidden')) {
                        profileDropdown.classList.add('hidden');
                    }
                });

                if (notificationDropdown) {
                    notificationDropdown.addEventListener('click', function(e) {
                        e.stopPropagation();
                    });
                }

                if (profileDropdown) {
                    profileDropdown.addEventListener('click', function(e) {
                        e.stopPropagation();
                    });
                }
            });
        </script>

        <style>
            .custom-scrollbar::-webkit-scrollbar {
                width: 6px;
            }

            .custom-scrollbar::-webkit-scrollbar-track {
                background: #f1f5f9;
                border-radius: 8px;
            }

            .custom-scrollbar::-webkit-scrollbar-thumb {
                background: #cbd5e1;
                border-radius: 8px;
            }

            .custom-scrollbar::-webkit-scrollbar-thumb:hover {
                background: #94a3b8;
            }
        </style>
    </body>
</html>