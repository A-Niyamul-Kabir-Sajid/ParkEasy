<x-layout title="Parking near you">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between pb-4 border-b border-white/5">
        <div>
            <h1 class="text-2xl font-black text-white">Live Map Search</h1>
            <p class="text-sm text-[#9ca3af] mt-1">
                Verified parking lots around you with real-time status and charges.
            </p>
        </div>

        <div class="flex items-center gap-3 text-xs text-[#9ca3af] bg-white/5 border border-white/10 rounded-full px-4 py-1.5 font-semibold">
            <span class="inline-flex items-center gap-1">
                <span class="inline-block h-2.5 w-2.5 rounded-full bg-emerald-500 shadow-[0_0_8px_rgba(16,185,129,0.4)]"></span>
                Available
            </span>
            <span class="inline-flex items-center gap-1">
                <span class="inline-block h-2.5 w-2.5 rounded-full bg-amber-500 shadow-[0_0_8px_rgba(245,158,11,0.4)]"></span>
                Limited
            </span>
            <span class="inline-flex items-center gap-1">
                <span class="inline-block h-2.5 w-2.5 rounded-full bg-rose-500 shadow-[0_0_8px_rgba(239,68,68,0.4)]"></span>
                Full
            </span>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl border border-white/10 bg-[#121824]/50 shadow-2xl">
        <div id="parking-map" data-map-container="1" data-map-endpoint="{{ route('parking-lots.map-data') }}" data-csrf="{{ csrf_token() }}" class="h-[600px] w-full"></div>
    </div>

    <div id="parking-map-empty"
        class="mt-6 hidden rounded-xl border border-dashed border-white/20 bg-white/5 px-4 py-12 text-center text-sm text-[#9ca3af]">
        <i class="fa-solid fa-triangle-exclamation text-xl text-amber-500 mb-1 block"></i>
        No verified parking lots are available yet.
    </div>

    <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3"
        id="parking-map-list"
        data-empty-message="No verified parking lots are available yet."></div>

    @once
        @push('head')
            <link href="https://unpkg.com/maplibre-gl@5.6.2/dist/maplibre-gl.css" rel="stylesheet">
        @endpush
    @endonce

    @once
        @push('scripts')
            <script src="https://unpkg.com/maplibre-gl@5.6.2/dist/maplibre-gl.js"></script>
        @endpush
    @endonce
</x-layout>