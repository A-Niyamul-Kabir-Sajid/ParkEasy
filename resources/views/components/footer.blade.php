<footer class="app-footer border-t border-slate-300 bg-slate-200 text-sm text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
    <div class="mx-auto flex max-w-5xl flex-col gap-3 px-4 py-6 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-2">
            <span class="brand-mark">P</span>
            <span class="font-semibold text-slate-900 dark:text-slate-100">ParkEasy</span>
            <span class="text-slate-400">·</span>
            <span>&copy; {{ date('Y') }} ParkEasy. All rights reserved.</span>
        </div>

        <nav class="flex flex-wrap items-center gap-x-4 gap-y-1">
            <a href="{{ route('parking-lots.browse') }}" class="hover:text-slate-900 dark:hover:text-white">Browse</a>
            <a href="{{ route('home') }}" class="hover:text-slate-900 dark:hover:text-white">Home</a>
            @auth
                <a href="{{ route('dashboard') }}" class="hover:text-slate-900 dark:hover:text-white">Dashboard</a>
            @endauth
            @guest
                <a href="{{ route('login') }}" class="hover:text-slate-900 dark:hover:text-white">Log in</a>
                <a href="{{ route('register') }}" class="hover:text-slate-900 dark:hover:text-white">Sign up</a>
            @endguest
        </nav>
    </div>
</footer>
