<x-layout title="Driver dashboard">
    <div class="mb-4">
        <h1 class="text-2xl font-black text-white">Driver Dashboard</h1>
        <p class="text-sm text-[#9ca3af] mt-1">
            Welcome back, {{ auth()->user()->name }}. Search and reserve verified secure spots in real-time.
        </p>
    </div>

    @php
        $upcomingCount = auth()->user()->bookings()
            ->where('status', 'active')
            ->where('start_time', '>=', now())
            ->count();
    @endphp

    <div class="mt-8 grid gap-4 sm:grid-cols-2">
        <a href="{{ route('parking-lots.browse') }}"
            class="rounded-xl border border-white/10 bg-white/5 p-5 hover:border-[#6366f1]/30 hover:bg-[#6366f1]/5 transition duration-150 group">
            <h2 class="text-base font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-magnifying-glass text-[#6366f1]"></i> Browse Parking
            </h2>
            <p class="mt-2 text-sm text-[#9ca3af]">Find a verified secure parking spot near you.</p>
        </a>
        <a href="{{ route('driver.bookings.index') }}"
            class="rounded-xl border border-white/10 bg-white/5 p-5 hover:border-[#06b6d4]/30 hover:bg-[#06b6d4]/5 transition duration-150 group">
            <h2 class="text-base font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-receipt text-[#06b6d4]"></i> My Bookings
            </h2>
            <p class="mt-2 text-sm text-[#9ca3af]">
                You have <span class="text-[#06b6d4] font-bold">{{ $upcomingCount }}</span> upcoming {{ \Illuminate\Support\Str::plural('booking', $upcomingCount) }}.
            </p>
        </a>
    </div>

    <section class="mt-12 border-t border-white/5 pt-10">
        <h2 class="text-lg font-bold text-white flex items-center gap-2">
            <i class="fa-solid fa-map-location-dot text-[#6366f1]"></i> Find Parking Near You
        </h2>
        <p class="mt-1.5 text-sm text-[#9ca3af]">
            Open the live map to see verified lots around you with current availability.
        </p>
        <div class="mt-5">
            <x-parking-map-toggle />
        </div>
    </section>
</x-layout>