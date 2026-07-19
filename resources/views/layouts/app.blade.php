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

        @include('layouts.navigation')

        <!-- Page Heading -->
        @isset($header)
            <header class="border-b border-white/5 bg-[#121824]/50 backdrop-blur-md">
                <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                    <h2 class="text-xl font-bold tracking-tight text-white leading-tight">
                        {{ $header }}
                    </h2>
                </div>
            </header>
        @endisset

        <!-- Page Content -->
        <main class="flex-1 mx-auto w-full max-w-7xl px-4 py-8">
            <div class="glass-card p-6 md:p-8">
                {{ $slot }}
            </div>
        </main>

        <x-footer />
    </body>
</html>
