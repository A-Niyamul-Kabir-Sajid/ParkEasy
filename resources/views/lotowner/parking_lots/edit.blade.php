<x-layout title="Edit parking lot">
    @php
        /** @var \App\Models\ParkingLot $lot */
        $lot->loadMissing('operatingHours');
    @endphp

    <div class="mb-6">
        <h1 class="text-2xl font-semibold">Edit parking lot</h1>
        <p class="text-sm text-slate-600 dark:text-slate-400">
            Update location, pricing, capacity, and operating hours.
        </p>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-200">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('owner.parking-lots.update', $lot) }}" class="grid gap-6 lg:grid-cols-[1fr_1.4fr]">
        @csrf
        @method('PUT')

        <div class="space-y-4">
            <div>
                <label for="name" class="block text-sm font-medium">Lot name</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name', $lot->name) }}"
                    required
                    maxlength="120"
                    class="mt-1 block w-full rounded border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-500 focus:outline-none dark:border-slate-700 dark:bg-slate-900"
                >
            </div>

            <div>
                <label for="description" class="block text-sm font-medium">Description</label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    maxlength="1000"
                    class="mt-1 block w-full rounded border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-500 focus:outline-none dark:border-slate-700 dark:bg-slate-900"
                >{{ old('description', $lot->description) }}</textarea>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="hourly_rate" class="block text-sm font-medium">Hourly rate (৳)</label>
                    <input
                        type="number"
                        id="hourly_rate"
                        name="hourly_rate"
                        value="{{ old('hourly_rate', $lot->hourly_rate) }}"
                        min="0"
                        step="0.01"
                        required
                        class="mt-1 block w-full rounded border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-500 focus:outline-none dark:border-slate-700 dark:bg-slate-900"
                    >
                </div>
                <div>
                    <label for="total_capacity" class="block text-sm font-medium">Total capacity</label>
                    <input
                        type="number"
                        id="total_capacity"
                        name="total_capacity"
                        value="{{ old('total_capacity', $lot->total_capacity) }}"
                        min="1"
                        step="1"
                        required
                        class="mt-1 block w-full rounded border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-500 focus:outline-none dark:border-slate-700 dark:bg-slate-900"
                    >
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="latitude" class="block text-sm font-medium">Latitude</label>
                    <input
                        type="text"
                        id="latitude"
                        name="latitude"
                        value="{{ old('latitude', $lot->latitude) }}"
                        required
                        readonly
                        class="mt-1 block w-full rounded border border-slate-300 bg-slate-100 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800"
                    >
                </div>
                <div>
                    <label for="longitude" class="block text-sm font-medium">Longitude</label>
                    <input
                        type="text"
                        id="longitude"
                        name="longitude"
                        value="{{ old('longitude', $lot->longitude) }}"
                        required
                        readonly
                        class="mt-1 block w-full rounded border border-slate-300 bg-slate-100 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800"
                    >
                </div>
            </div>

            <p class="text-xs text-slate-500 dark:text-slate-400">
                Click the map to set the lot's location, or use the locate button. Latitudes must be between -90 and 90, longitudes between -180 and 180.
            </p>

            @include('lotowner.parking_lots._hours', ['lot' => $lot])

            <div class="flex gap-2 pt-2">
                <button
                    type="submit"
                    class="rounded bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-slate-300"
                >
                    Save changes
                </button>
                <a
                    href="{{ route('owner.parking-lots.index') }}"
                    class="rounded border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-100 dark:border-slate-700 dark:hover:bg-slate-800"
                >
                    Cancel
                </a>
            </div>
        </div>

        <div class="space-y-3">
            <label for="searchBox" class="block text-sm font-medium">Pick a location</label>
            <div class="flex gap-2">
                <input
                    type="search"
                    id="searchBox"
                    placeholder="Search a place (OpenStreetMap)"
                    class="w-full rounded border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-500 focus:outline-none dark:border-slate-700 dark:bg-slate-900"
                >
                <button
                    type="button"
                    id="searchLocationBtn"
                    class="rounded bg-slate-900 px-3 py-2 text-sm font-medium text-white hover:bg-slate-700 dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-slate-300"
                >
                    Search
                </button>
            </div>

            <div
                id="owner-lot-map"
                class="h-[560px] w-full overflow-hidden rounded border border-slate-200 dark:border-slate-800"
            ></div>
        </div>
    </form>

    @once
        @push('head')
            <link href="https://unpkg.com/maplibre-gl@5.6.2/dist/maplibre-gl.css" rel="stylesheet">
        @endpush

        @push('scripts')
            <script src="https://unpkg.com/maplibre-gl@5.6.2/dist/maplibre-gl.js"></script>
            <script>
                (function () {
                    const latEl = document.getElementById('latitude');
                    const lngEl = document.getElementById('longitude');
                    if (!latEl || !lngEl) return;

                    const initialLat = parseFloat(latEl.value);
                    const initialLng = parseFloat(lngEl.value);
                    const hasInitial = Number.isFinite(initialLat) && Number.isFinite(initialLng);

                    const map = new maplibregl.Map({
                        container: 'owner-lot-map',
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
                        center: hasInitial ? [initialLng, initialLat] : [90.4125, 23.8103],
                        zoom: hasInitial ? 15 : 12,
                    });
                    map.addControl(new maplibregl.NavigationControl());

                    const geoErrorEl = document.getElementById('geoError');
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
                    geolocate.on('error', () => {
                        showGeoError();
                    });

                    let marker = hasInitial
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

                    document.getElementById('searchLocationBtn').addEventListener('click', async () => {
                        const query = document.getElementById('searchBox').value.trim();
                        if (!query) return;
                        const response = await fetch(
                            `https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(query)}&limit=1`,
                            {
                                headers: { 'Accept-Language': 'en', 'Accept': 'application/json' },
                            },
                        );
                        const data = await response.json();
                        if (data && data.length > 0) {
                            const lat = parseFloat(data[0].lat);
                            const lon = parseFloat(data[0].lon);
                            map.flyTo({ center: [lon, lat], zoom: 16 });
                            setLocation(lon, lat);
                        }
                    });
                })();
            </script>
        @endpush
    @endonce
</x-layout>