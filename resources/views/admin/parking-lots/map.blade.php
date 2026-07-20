<x-layout title="Admin parking map">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between pb-4 border-b border-white/5">
        <div>
            <h1 class="text-2xl font-black text-white">
                <i class="fa-solid fa-map-location-dot text-[#6366f1] mr-2"></i>All Parking Lots
            </h1>
            <p class="text-sm text-[#9ca3af] mt-1">
                Live map of every lot on the platform, including pending and rejected submissions. Click a marker to inspect or open a lot.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('admin.verification.index') }}" class="text-xs font-bold text-[#9ca3af] hover:text-white transition shrink-0">
                <i class="fa-solid fa-arrow-left"></i> Back to queue
            </a>
            <a href="{{ route('admin.dashboard') }}" class="text-xs text-[#6366f1] hover:underline font-bold transition shrink-0">
                Dashboard <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
            </a>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl border border-white/10 bg-[#121824]/50 shadow-2xl">
        <div
            id="parking-map"
            data-map-container="1"
            data-map-endpoint="{{ route('parking-lots.map-data') }}"
            data-csrf="{{ csrf_token() }}"
            @if (request()->filled('focus'))
                data-focus-lot-id="{{ (int) request('focus') }}"
            @endif
            class="h-[640px] w-full"
        ></div>
    </div>

    <div
        id="parking-map-empty"
        class="mt-6 hidden rounded-xl border border-dashed border-white/20 bg-white/5 px-4 py-12 text-center text-sm text-[#9ca3af]"
    >
        <i class="fa-solid fa-triangle-exclamation text-xl text-amber-500 mb-1 block"></i>
        No parking lots are available yet.
    </div>

    <p class="mt-4 text-xs text-[#9ca3af]">
        <i class="fa-solid fa-circle-info text-[#6366f1]"></i>
        Map data is fetched from the public <code>parking-lots.map-data</code> endpoint and shows every lot regardless of verification status.
    </p>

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
