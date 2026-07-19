@props([
    'variant' => 'inline',
])

@once
    @push('head')
        <link href="https://unpkg.com/maplibre-gl@5.6.2/dist/maplibre-gl.css" rel="stylesheet">
    @endpush

    @push('scripts')
        <script src="https://unpkg.com/maplibre-gl@5.6.2/dist/maplibre-gl.js"></script>
    @endpush
@endonce

@if ($variant === 'inline-buttons')
    {{-- For inline buttons layout: button fits in a flex row, map opens below --}}
    <button
        type="button"
        data-toggle-map
        class="btn-secondary-custom px-4 py-2 text-sm font-semibold"
    >
        <i class="fa-solid fa-map-location-dot text-[#6366f1]"></i> Show on map
    </button>
@elseif ($variant === 'inline')
    <button
        type="button"
        data-toggle-map
        class="btn-secondary-custom px-4 py-2 text-sm font-semibold"
    >
        <i class="fa-solid fa-map-location-dot text-[#6366f1]"></i> Show on map
    </button>

    <div
        data-map-container
        data-map-endpoint="{{ route('parking-lots.map-data') }}"
        data-csrf="{{ csrf_token() }}"
        class="mt-4 hidden w-full overflow-hidden rounded-lg border border-white/10 bg-[#121824]/50" style="height: 420px;"
    ></div>

    <div
        data-map-empty
        class="mt-4 hidden w-full rounded-lg border border-dashed border-white/20 bg-white/5 px-4 py-8 text-center text-sm text-[#9ca3af]"
    >
        <i class="fa-solid fa-triangle-exclamation mb-2 text-lg text-amber-500 block"></i>
        No verified parking lots are available yet.
    </div>
@endif
