<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'ParkEasy' }} — ParkEasy</title>
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="flex min-h-screen flex-col bg-[#0b0f19] text-[#f3f4f6] antialiased">
    <!-- Background Blur Elements -->
    <div class="bg-blur-circle primary-circle"></div>
    <div class="bg-blur-circle secondary-circle"></div>

    <header class="sticky top-0 z-50 border-b border-white/10 bg-[#0b0f19]/80 backdrop-blur-md shadow-lg">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-white transition-all hover:opacity-90">
                <i class="fa-solid fa-square-parking text-2xl text-[#6366f1] filter drop-shadow-[0_0_8px_rgba(99,102,241,0.5)]"></i>
                <span class="text-xl font-extrabold tracking-tight">Park<span class="text-[#6366f1]">Easy</span></span>
            </a>
            <nav class="flex items-center gap-3 text-sm">
                <a href="{{ route('parking-lots.browse') }}" class="rounded-md px-3 py-1.5 font-medium text-[#9ca3af] transition-all hover:bg-white/5 hover:text-white">Browse</a>
                @auth
                    @if (auth()->user()->isDriver())
                        <a href="{{ route('driver.map') }}" class="rounded-md px-3 py-1.5 font-medium text-[#9ca3af] transition-all hover:bg-white/5 hover:text-white">Map</a>
                    @elseif (auth()->user()->isAdmin())
                        <a href="{{ route('admin.verification.index') }}" class="rounded-md px-3 py-1.5 font-medium text-[#9ca3af] transition-all hover:bg-white/5 hover:text-white">Verify</a>
                        <a href="{{ route('admin.parking-lots.map') }}" class="rounded-md px-3 py-1.5 font-medium text-[#9ca3af] transition-all hover:bg-white/5 hover:text-white">Map</a>
                    @endif
                    <a href="{{ route('dashboard') }}" class="rounded-md px-3 py-1.5 font-medium text-[#9ca3af] transition-all hover:bg-white/5 hover:text-white">Dashboard</a>
                    <span class="hidden items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-1 text-xs font-semibold text-[#f3f4f6] sm:inline-flex">
                        <i class="fa-regular fa-user text-[#6366f1]"></i>
                        {{ auth()->user()->name }}
                    </span>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="btn-secondary-custom px-3 py-1.5 text-xs">
                            <i class="fa-solid fa-arrow-right-from-bracket"></i> Log out
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="rounded-md px-3 py-1.5 font-medium text-[#9ca3af] transition-all hover:bg-white/5 hover:text-white">Log in</a>
                    <a href="{{ route('register') }}" class="btn-primary-custom px-4 py-1.5 text-xs">Sign up</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto w-full max-w-5xl flex-1 px-4 py-10">
        <div class="glass-card p-6 md:p-8">
        @if (session('status'))
            <div class="mb-6 rounded-lg border border-[#10b981]/30 bg-[#10b981]/10 p-4 text-[#10b981] flex items-center gap-2">
                <i class="fa-solid fa-circle-check"></i>
                <span class="text-sm font-semibold">{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-lg border border-[#ef4444]/30 bg-[#ef4444]/10 p-4 text-[#ef4444]">
                <div class="flex items-center gap-2 mb-2">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span class="text-sm font-bold">Please correct the following errors:</span>
                </div>
                <ul class="list-inside list-disc text-xs space-y-1">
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