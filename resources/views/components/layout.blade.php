<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'ParkEasy' }} — ParkEasy</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="flex min-h-screen flex-col bg-slate-100 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <header class="app-header border-b border-slate-800 bg-slate-900 text-slate-100 shadow-sm dark:border-slate-700">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-4">
            <a href="{{ route('home') }}" class="brand-link text-slate-100">
                <span class="brand-mark">P</span>
                <span>ParkEasy</span>
            </a>
            <nav class="flex items-center gap-2 text-sm">
                <a href="{{ route('parking-lots.browse') }}" class="btn btn-ghost">Browse</a>
                @auth
                    @if (auth()->user()->isDriver())
                        <a href="{{ route('driver.map') }}" class="btn btn-ghost">Map</a>
                    @endif
                    <a href="{{ route('dashboard') }}" class="btn btn-ghost">Dashboard</a>
                    <span class="hidden text-slate-500 sm:inline">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary">Log out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost">Log in</a>
                    <a href="{{ route('register') }}" class="btn btn-primary">Sign up</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto w-full max-w-5xl flex-1 px-4 py-10 animate-fade-in">
        <div class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{ $slot }}
        </div>
    </main>

    <x-footer />

    @stack('scripts')
</body>
</html>