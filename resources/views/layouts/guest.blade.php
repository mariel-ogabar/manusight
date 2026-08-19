<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Manusight</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        @keyframes orbMove1 {
            0% { transform: translate(0px, 0px) scale(1); }
            33% { transform: translate(140px, -100px) scale(1.15); }
            66% { transform: translate(-70px, 120px) scale(0.9); }
            100% { transform: translate(0px, 0px) scale(1); }
        }

        @keyframes orbMove2 {
            0% { transform: translate(0px, 0px) scale(1.1); }
            33% { transform: translate(-120px, 100px) scale(0.9); }
            66% { transform: translate(90px, -90px) scale(1.1); }
            100% { transform: translate(0px, 0px) scale(1.1); }
        }

        @keyframes orbMove3 {
            0% { transform: translate(0px, 0px) scale(0.95); }
            50% { transform: translate(110px, 110px) scale(1.2); }
            100% { transform: translate(0px, 0px) scale(0.95); }
        }

        @keyframes orbMove4 {
            0% { transform: translate(0px, 0px) scale(1.05); }
            50% { transform: translate(-130px, -100px) scale(0.95); }
            100% { transform: translate(0px, 0px) scale(1.05); }
        }

        @keyframes orbMove5 {
            0% { transform: translate(0px, 0px) scale(1); }
            50% { transform: translate(90px, -140px) scale(1.25); }
            100% { transform: translate(0px, 0px) scale(1); }
        }

        @keyframes orbMove6 {
            0% { transform: translate(0px, 0px) scale(1); }
            50% { transform: translate(-110px, 130px) scale(0.85); }
            100% { transform: translate(0px, 0px) scale(1); }
        }

        /* Ginawa nating min-h-full at h-auto para sa natural scrolling */
        .orbs-bg {
            background-color: #ffffff;
            position: relative;
            min-height: 100vh;
            height: auto;
            width: 100%;
            overflow-x: hidden;
        }

        .orb {
            position: absolute;
            border-radius: 50%;
            pointer-events: none;
            z-index: 1;
        }

        .orb-1 {
            width: 350px;
            height: 350px;
            background: radial-gradient(circle, rgba(67, 81, 166, 0.3) 0%, rgba(32, 38, 117, 0.03) 75%, transparent 100%);
            top: 5%;
            left: -5%;
            animation: orbMove1 13s ease-in-out infinite;
        }

        .orb-2 {
            width: 380px;
            height: 380px;
            background: radial-gradient(circle, rgba(32, 38, 117, 0.28) 0%, rgba(67, 81, 166, 0.03) 75%, transparent 100%);
            bottom: 5%;
            right: -5%;
            animation: orbMove2 15s ease-in-out infinite;
        }

        .orb-3 {
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(99, 102, 241, 0.25) 0%, rgba(32, 38, 117, 0.03) 75%, transparent 100%);
            top: 15%;
            right: 12%;
            animation: orbMove3 11s ease-in-out infinite;
        }

        .orb-4 {
            width: 320px;
            height: 320px;
            background: radial-gradient(circle, rgba(59, 130, 246, 0.25) 0%, rgba(67, 81, 166, 0.03) 75%, transparent 100%);
            bottom: 15%;
            left: 10%;
            animation: orbMove4 14s ease-in-out infinite;
        }

        .orb-5 {
            width: 260px;
            height: 260px;
            background: radial-gradient(circle, rgba(147, 197, 253, 0.35) 0%, rgba(59, 130, 246, 0.05) 75%, transparent 100%);
            top: 40%;
            left: 5%;
            animation: orbMove5 10s ease-in-out infinite;
        }

        .orb-6 {
            width: 280px;
            height: 280px;
            background: radial-gradient(circle, rgba(79, 70, 229, 0.25) 0%, rgba(32, 38, 117, 0.03) 75%, transparent 100%);
            top: 45%;
            right: 5%;
            animation: orbMove6 12s ease-in-out infinite;
        }
    </style>
</head>

<body class="orbs-bg font-sans antialiased">

    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
    <div class="orb orb-4"></div>
    <div class="orb orb-5"></div>
    <div class="orb orb-6"></div>

    <div class="relative z-10 w-full min-h-screen flex items-center justify-center py-10">
        {{ $slot }}
    </div>

</body>
</html>