@php
    /**
     * Reusable MapLibre picker for the lotowner create + edit forms.
     *
     * Expects `$lot` to be available in scope (for edit) or null (for create).
     * Falls back to Dhaka (90.4125, 23.8103) when no lat/lng is set yet.
     */
    $initialLat = old('latitude', $lot->latitude ?? 23.8103);
    $initialLng = old('longitude', $lot->longitude ?? 90.4125);
@endphp

@once
    @push('head')
        <link href="https://unpkg.com/maplibre-gl@5.6.2/dist/maplibre-gl.css" rel="stylesheet">
    @endpush
@endonce

<div
    data-map-picker
    data-initial-lat="{{ $initialLat }}"
    data-initial-lng="{{ $initialLng }}"
    class="space-y-3"
>
    <h2 class="text-sm font-semibold">Select Parking Lot Location</h2>

    <div class="flex flex-col gap-2 sm:flex-row">
        <input
            type="text"
            id="searchBox"
            placeholder="Search a place (e.g. KUET, Dhaka)"
            class="flex-1 rounded border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-500 focus:outline-none dark:border-slate-700 dark:bg-slate-900"
        >
        <button
            type="button"
            id="searchLocationBtn"
            class="rounded border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-100 dark:border-slate-700 dark:hover:bg-slate-800"
        >
            Search
        </button>
    </div>

    <div
        id="map"
        style="height:500px;width:100%;"
    ></div>

    <div class="grid grid-cols-2 gap-4">
        <div>
            <label for="latitude" class="mb-1 block text-sm font-medium">Latitude</label>
            <input
                type="text"
                id="latitude"
                name="latitude"
                value="{{ $initialLat }}"
                required
                readonly
                class="block w-full rounded border border-slate-300 bg-slate-100 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800"
            >
        </div>
        <div>
            <label for="longitude" class="mb-1 block text-sm font-medium">Longitude</label>
            <input
                type="text"
                id="longitude"
                name="longitude"
                value="{{ $initialLng }}"
                required
                readonly
                class="block w-full rounded border border-slate-300 bg-slate-100 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800"
            >
        </div>
    </div>

    <p class="text-xs text-slate-500 dark:text-slate-400">
        Click the map to set the lot's location, or use the locate button. Latitudes must be between -90 and 90, longitudes between -180 and 180.
    </p>

    <p id="geoError" class="hidden text-xs text-rose-600 dark:text-rose-400" role="alert">
        Location access was denied or unavailable. You can still pick a spot by clicking the map or searching above.
    </p>
</div>

@once
    @push('scripts')
        <script src="https://unpkg.com/maplibre-gl@5.6.2/dist/maplibre-gl.js"></script>
        <script>
            (function () {
                document.querySelectorAll('[data-map-picker]').forEach((root) => {
                    if (root.dataset.mapPickerInit === '1') return;
                    root.dataset.mapPickerInit = '1';

                    const initialLat = Number(root.dataset.initialLat) || 23.8103;
                    const initialLng = Number(root.dataset.initialLng) || 90.4125;
                    const latEl = root.querySelector('#latitude');
                    const lngEl = root.querySelector('#longitude');
                    const mapEl = root.querySelector('#map');
                    const geoErrorEl = root.querySelector('#geoError');

                    const map = new maplibregl.Map({
                        container: mapEl,
                        style: {
                            version: 8,
                            sources: {
                                osm: {
                                    type: 'raster',
                                    tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
                                    tileSize: 256,
                                    attribution: '© OpenStreetMap Contributors',
                                },
                            },
                            layers: [{ id: 'osm', type: 'raster', source: 'osm' }],
                        },
                        center: [initialLng, initialLat],
                        zoom: 13,
                    });

                    map.addControl(new maplibregl.NavigationControl());

                    let marker = Number.isFinite(initialLat) && Number.isFinite(initialLng)
                        ? new maplibregl.Marker().setLngLat([initialLng, initialLat]).addTo(map)
                        : null;

                    function setLocation(lng, lat) {
                        latEl.value = lat.toFixed(7);
                        lngEl.value = lng.toFixed(7);
                        if (marker) {
                            marker.setLngLat([lng, lat]);
                        } else {
                            marker = new maplibregl.Marker().setLngLat([lng, lat]).addTo(map);
                        }
                    }

                    map.on('click', (e) => {
                        setLocation(e.lngLat.lng, e.lngLat.lat);
                    });

                    function showGeoError() {
                        if (geoErrorEl) geoErrorEl.classList.remove('hidden');
                    }

                    const geolocate = new maplibregl.GeolocateControl({
                        positionOptions: { enableHighAccuracy: true },
                        showUserHeading: true,
                    });
                    map.addControl(geolocate, 'top-right');

                    geolocate.on('geolocate', (e) => {
                        const lng = e.coords.longitude;
                        const lat = e.coords.latitude;
                        setLocation(lng, lat);
                        map.flyTo({ center: [lng, lat], zoom: 16 });
                    });
                    geolocate.on('error', () => { showGeoError(); });

                    const searchBtn = root.querySelector('#searchLocationBtn');
                    if (searchBtn) {
                        searchBtn.addEventListener('click', async () => {
                            const query = root.querySelector('#searchBox')?.value.trim();
                            if (!query) return;
                            try {
                                const url = `https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(query)}`;
                                const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
                                if (!response.ok) return;
                                const results = await response.json();
                                if (!Array.isArray(results) || results.length === 0) return;
                                const top = results[0];
                                const lng = Number(top.lon);
                                const lat = Number(top.lat);
                                if (!Number.isFinite(lng) || !Number.isFinite(lat)) return;
                                setLocation(lng, lat);
                                map.flyTo({ center: [lng, lat], zoom: 16 });
                            } catch (err) {
                                showGeoError();
                            }
                        });
                    }
                });
            })();
        </script>
    @endpush
@endonce