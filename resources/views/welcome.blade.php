<x-layout title="Welcome">
    <section class="text-center py-10">
        <h1 class="text-4xl font-extrabold tracking-tight text-white sm:text-5xl leading-tight">
            Find parking <span class="text-[#6366f1] filter drop-shadow-[0_0_10px_rgba(99,102,241,0.4)]">without the hassle</span>
        </h1>
        <p class="mx-auto mt-4 max-w-xl text-base text-[#9ca3af] leading-relaxed">
            ParkEasy helps drivers discover verified parking lots nearby and gives lot owners
            a simple way to list their spots. Browse the available lots and reserve a spot in
            seconds.
        </p>

        <div class="mt-8 flex flex-wrap justify-center items-center gap-4">
            <a
                href="{{ route('parking-lots.browse') }}"
                class="btn-primary-custom px-6 py-3 font-bold text-sm"
            >
                <i class="fa-solid fa-magnifying-glass"></i> Browse parking lots
            </a>
            
            <x-parking-map-toggle variant="inline-buttons" />
            
            @guest
                <a
                    href="{{ route('register') }}"
                    class="btn-secondary-custom px-6 py-3 font-bold text-sm"
                >
                    <i class="fa-solid fa-user-plus"></i> Create an account
                </a>
            @else
                <a
                    href="{{ route('dashboard') }}"
                    class="btn-secondary-custom px-6 py-3 font-bold text-sm"
                >
                    <i class="fa-solid fa-gauge-high"></i> Go to dashboard
                </a>
            @endguest
        </div>

        <div
            data-map-container
            class="mt-8 hidden w-full overflow-hidden rounded-xl border border-white/10 bg-[#121824]/50 shadow-2xl" style="height: 420px;"
        ></div>

        <div
            data-map-empty
            class="mt-8 hidden w-full rounded-xl border border-dashed border-white/20 bg-white/5 px-4 py-12 text-center text-sm text-[#9ca3af]"
        >
            <i class="fa-solid fa-triangle-exclamation text-2xl text-amber-500 mb-2 block"></i>
            No verified parking lots are available yet.
        </div>
    </section>

    <section class="mt-12 grid gap-6 sm:grid-cols-3">
        <div class="rounded-xl border border-white/10 bg-white/5 p-6 transition-all duration-300 hover:border-white/20 hover:bg-white/10 hover:-translate-y-0.5">
            <div class="h-10 w-10 rounded-lg bg-[#6366f1]/15 text-[#6366f1] flex items-center justify-center text-lg mb-4 border border-[#6366f1]/20">
                <i class="fa-solid fa-car"></i>
            </div>
            <h2 class="text-base font-bold text-white mb-2">For drivers</h2>
            <p class="text-sm text-[#9ca3af] leading-relaxed">
                Search verified parking lots by name, view real-time availability on the map, and book spots.
            </p>
        </div>
        <div class="rounded-xl border border-white/10 bg-white/5 p-6 transition-all duration-300 hover:border-white/20 hover:bg-white/10 hover:-translate-y-0.5">
            <div class="h-10 w-10 rounded-lg bg-[#06b6d4]/15 text-[#06b6d4] flex items-center justify-center text-lg mb-4 border border-[#06b6d4]/20">
                <i class="fa-solid fa-building"></i>
            </div>
            <h2 class="text-base font-bold text-white mb-2">For lot owners</h2>
            <p class="text-sm text-[#9ca3af] leading-relaxed">
                Add your lot, configure specific spaces, specify opening hours, and monitor booking revenues.
            </p>
        </div>
        <div class="rounded-xl border border-white/10 bg-white/5 p-6 transition-all duration-300 hover:border-white/20 hover:bg-white/10 hover:-translate-y-0.5">
            <div class="h-10 w-10 rounded-lg bg-[#10b981]/15 text-[#10b981] flex items-center justify-center text-lg mb-4 border border-[#10b981]/20">
                <i class="fa-solid fa-shield-check"></i>
            </div>
            <h2 class="text-base font-bold text-white mb-2">Verified listings</h2>
            <p class="text-sm text-[#9ca3af] leading-relaxed">
                Every public lot goes through admin verification and reviews to ensure safety and security.
            </p>
        </div>
    </section>
</x-layout>