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

    <header class="bg-[#11244E] text-white">
        <div class="max-w-5xl mx-auto px-6 py-4 flex items-center justify-between">
            <a href="{{ route('public.journals.index') }}" class="flex items-center gap-3">
                <img src="{{ asset('images/logo.png') }}" class="w-8 h-8 object-contain" alt="Manusight logo">
                <span class="font-semibold tracking-wide">MANUSIGHT</span>
            </a>
            <a href="{{ route('login') }}" class="text-sm text-white/80 hover:text-white transition">
                Staff / Author Login
            </a>
        </div>
    </header>

    <main class="flex-1 w-full max-w-5xl mx-auto px-6 py-10">
        {{ $slot }}
    </main>

    <footer class="border-t border-gray-200 bg-white">
        <div class="max-w-5xl mx-auto px-6 py-6 text-xs text-gray-500">
            &copy; {{ date('Y') }} Manusight. Published research is provided under each manuscript's stated license.
        </div>
    </footer>

</body>
</html>
