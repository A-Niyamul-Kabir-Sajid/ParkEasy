<x-layout title="Driver dashboard">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between pb-4 border-b border-white/5">
        <div>
            <h1 class="text-2xl font-black text-white">Driver Dashboard</h1>
            <p class="text-sm text-[#9ca3af] mt-1">
                Welcome back, {{ auth()->user()->name }}. Search and reserve verified secure spots in real-time.
            </p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('parking-lots.browse') }}" class="btn-primary-custom px-4 py-2 text-xs font-bold shrink-0">
                <i class="fa-solid fa-magnifying-glass"></i> Browse Parking
            </a>
            <a href="{{ route('driver.bookings.index') }}" class="btn-secondary-custom px-4 py-2 text-xs font-bold shrink-0">
                <i class="fa-solid fa-receipt text-[#06b6d4]"></i> My Bookings
            </a>
        </div>
    </div>

    @php
        $upcomingCount = auth()->user()->bookings()
            ->whereIn('status', [
                \App\Enums\BookingStatus::Active,
                \App\Enums\BookingStatus::PendingPayment,
            ])
            ->where('end_time', '>=', now())
            ->count();
    @endphp

    <div class="mt-6 grid gap-6 sm:grid-cols-2">
        <a href="{{ route('parking-lots.browse') }}"
            class="block rounded-xl border border-white/10 bg-white/5 p-6 hover:border-[#6366f1]/50 hover:bg-[#6366f1]/10 transition duration-200 group shadow-lg hover:shadow-[#6366f1]/10 cursor-pointer">
            <div class="flex items-center justify-between mb-3">
                <div class="h-12 w-12 rounded-xl bg-[#6366f1]/10 border border-[#6366f1]/20 flex items-center justify-center text-[#6366f1] group-hover:scale-110 transition duration-200">
                    <i class="fa-solid fa-magnifying-glass text-xl"></i>
                </div>
                <span class="text-xs font-bold text-[#6366f1] group-hover:translate-x-1 transition duration-200">
                    Explore Lots &rarr;
                </span>
            </div>
            <h2 class="text-lg font-extrabold text-white">Browse Parking</h2>
            <p class="mt-1.5 text-xs text-[#9ca3af] leading-relaxed">Find verified secure parking spots near you with real-time status and instant reservation.</p>
        </a>

        <a href="{{ route('driver.bookings.index') }}"
            class="block rounded-xl border border-white/10 bg-white/5 p-6 hover:border-[#06b6d4]/50 hover:bg-[#06b6d4]/10 transition duration-200 group shadow-lg hover:shadow-[#06b6d4]/10 cursor-pointer">
            <div class="flex items-center justify-between mb-3">
                <div class="h-12 w-12 rounded-xl bg-[#06b6d4]/10 border border-[#06b6d4]/20 flex items-center justify-center text-[#06b6d4] group-hover:scale-110 transition duration-200">
                    <i class="fa-solid fa-receipt text-xl"></i>
                </div>
                <span class="text-xs font-bold text-[#06b6d4] group-hover:translate-x-1 transition duration-200">
                    View All &rarr;
                </span>
            </div>
            <h2 class="text-lg font-extrabold text-white">My Bookings</h2>
            <p class="mt-1.5 text-xs text-[#9ca3af] leading-relaxed">
                You have <span class="text-[#06b6d4] font-bold text-sm">{{ $upcomingCount }}</span> active/upcoming {{ \Illuminate\Support\Str::plural('reservation', $upcomingCount) }}.
            </p>
        </a>
    </div>

    <section class="mt-10 rounded-xl border border-white/10 bg-white/5 p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between pb-4 border-b border-white/5">
            <div>
                <h2 class="text-lg font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-map-location-dot text-[#6366f1]"></i> Find Parking Near You
                </h2>
                <p class="mt-1 text-xs text-[#9ca3af]">
                    Open the live map to see verified lots around you with current availability.
                </p>
            </div>
            <button
                type="button"
                data-toggle-map
                class="btn-secondary-custom px-4 py-2.5 text-xs font-bold shrink-0"
            >
                <i class="fa-solid fa-map-location-dot text-[#6366f1]"></i> Show on map
            </button>
        </div>

        <div
            data-map-container
            data-map-endpoint="{{ route('parking-lots.map-data') }}"
            data-csrf="{{ csrf_token() }}"
            class="mt-4 hidden w-full overflow-hidden rounded-xl border border-white/10 bg-[#121824]/50" style="height: 420px;"
        ></div>

        <div
            data-map-empty
            class="mt-4 hidden w-full rounded-xl border border-dashed border-white/20 bg-white/5 px-4 py-8 text-center text-sm text-[#9ca3af]"
        >
            <i class="fa-solid fa-triangle-exclamation mb-2 text-lg text-amber-500 block"></i>
            No verified parking lots are available yet.
        </div>

        <div class="hidden">
            <x-parking-map-toggle />
        </div>
    </section>
</x-layout>