<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name', 'MANUSIGHT') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-[#F8FAFC] text-gray-800 min-h-screen flex flex-col">

    <!-- Top bar — this is the "front door" a logged-out visitor actually
         compares against resources/views/auth/login.blade.php (same
         entry funnel: journals → login), so it borrows THAT screen's
         brand identity — serif "Manusight" logotype, #1F2B4D navy,
         blue-600 accent, rounded-xl — rather than the all-caps sans
         "MANUSIGHT" + #11244E used inside the authenticated dashboard,
         which visitors here never see. -->
    <header class="bg-white border-b border-gray-100 sticky top-0 z-30">
        <div class="w-full px-4 sm:px-6 lg:px-8 h-14 flex items-center justify-between gap-4">
            <a href="{{ route('public.journals.index') }}" class="flex items-center gap-2 min-w-0">
                <img src="{{ asset('images/logo.png') }}" class="w-8 h-8 object-contain flex-shrink-0" alt="Manusight logo">
                <div class="min-w-0 leading-tight">
                    <span class="block font-serif font-bold text-[#1F2B4D] tracking-tight text-base sm:text-lg truncate">Manusight</span>
                    <span class="hidden sm:block text-[11px] text-[#56657F] font-medium tracking-wide">Academic Publishing Portal</span>
                </div>
            </a>
            <a href="{{ route('login') }}"
                class="flex-shrink-0 inline-flex items-center gap-1.5 px-4 py-2 text-xs sm:text-sm font-semibold text-white bg-[#1F2B4D] hover:bg-[#2E4374] transition duration-300 rounded-xl shadow-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M15 12H3" />
                </svg>
                <span class="hidden sm:inline">Staff / Author Login</span>
                <span class="sm:hidden">Login</span>
            </a>
        </div>
    </header>

    <main class="flex-1 w-full">
        {{ $slot }}
    </main>

    <footer class="border-t border-gray-200 bg-white">
        <div class="w-full px-4 sm:px-6 lg:px-8 h-14 flex items-center text-xs text-gray-500">
            &copy; {{ date('Y') }} Manusight. Published research is provided under each manuscript's stated license.
        </div>
    </footer>

</body>
</html>