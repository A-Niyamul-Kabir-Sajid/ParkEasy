<footer class="app-footer">
    <div class="mx-auto flex max-w-5xl flex-col gap-3 px-4 sm:flex-row sm:items-center sm:justify-between text-[#9ca3af]">
        <div class="flex items-center justify-center sm:justify-start gap-2">
            <i class="fa-solid fa-square-parking text-[#6366f1] filter drop-shadow-[0_0_8px_rgba(99,102,241,0.5)]"></i>
            <span class="font-extrabold text-white">Park<span class="text-[#6366f1]">Easy</span></span>
            <span class="text-white/20">·</span>
            <span class="text-xs">&copy; {{ date('Y') }} ParkEasy. All rights reserved.</span>
        </div>

        <nav class="flex flex-wrap justify-center items-center gap-x-4 gap-y-1 text-xs">
            <a href="{{ route('parking-lots.browse') }}" class="hover:text-white transition duration-150">Browse</a>
            <a href="{{ route('home') }}" class="hover:text-white transition duration-150">Home</a>
            @auth
                <a href="{{ route('dashboard') }}" class="hover:text-white transition duration-150">Dashboard</a>
            @endauth
            @guest
                <a href="{{ route('login') }}" class="hover:text-white transition duration-150">Log in</a>
                <a href="{{ route('register') }}" class="hover:text-white transition duration-150">Sign up</a>
            @endguest
        </nav>
    </div>
</footer>
