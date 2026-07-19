<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'ParkEasy') }}</title>

        <!-- Fonts & Icons -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-[#0b0f19] text-[#f3f4f6] antialiased">
        <!-- Background Blur Elements -->
        <div class="bg-blur-circle primary-circle"></div>
        <div class="bg-blur-circle secondary-circle"></div>

        <header class="border-b border-white/10 bg-[#0b0f19]/80 backdrop-blur-md shadow-lg">
            <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-4">
                <a href="{{ route('home') }}" class="flex items-center gap-2 text-white transition-all hover:opacity-90">
                    <i class="fa-solid fa-square-parking text-2xl text-[#6366f1] filter drop-shadow-[0_0_8px_rgba(99,102,241,0.5)]"></i>
                    <span class="text-xl font-extrabold tracking-tight">Park<span class="text-[#6366f1]">Easy</span></span>
                </a>
                <nav class="flex items-center gap-3 text-sm">
                    <a href="{{ route('parking-lots.browse') }}" class="rounded-md px-3 py-1.5 font-medium text-[#9ca3af] transition-all hover:bg-white/5 hover:text-white">Browse</a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-md px-3 py-1.5 font-medium text-[#9ca3af] transition-all hover:bg-white/5 hover:text-white">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-md px-3 py-1.5 font-medium text-[#9ca3af] transition-all hover:bg-white/5 hover:text-white">Log in</a>
                        <a href="{{ route('register') }}" class="btn-primary-custom px-4 py-1.5 text-xs">Sign up</a>
                    @endauth
                </nav>
            </div>
        </header>

        <div class="flex-1 flex flex-col sm:justify-center items-center pt-6 sm:pt-0">
            <div class="mb-4">
                <a href="/" class="flex flex-col items-center gap-2">
                    <i class="fa-solid fa-square-parking text-5xl text-[#6366f1] filter drop-shadow-[0_0_15px_rgba(99,102,241,0.6)]"></i>
                    <span class="text-3xl font-black tracking-tight text-white">Park<span class="text-[#6366f1]">Easy</span></span>
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-6 p-8 glass-card">
                {{ $slot }}
            </div>
        </div>

        <x-footer />
    </body>
</html>
