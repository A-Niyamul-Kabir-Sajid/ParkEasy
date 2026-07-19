function initOwnerLotMaps() {
    if (typeof document === 'undefined') return;

    function ensureInit(mapEl) {
        if (!mapEl) return;
        if (mapEl.dataset.initialized === '1') return;
        mapEl.dataset.initialized = '1';

        const form = mapEl.closest('form') || document;
        const latEl = form.querySelector('#latitude');
        const lngEl = form.querySelector('#longitude');
        const searchBox = form.querySelector('#searchBox');
        const searchBtn = form.querySelector('#searchLocationBtn');
        if (!latEl || !lngEl) return;

        const initialLat = parseFloat(latEl.value);
        const initialLng = parseFloat(lngEl.value);
        const hasInitial = Number.isFinite(initialLat) && Number.isFinite(initialLng);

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
            center: hasInitial ? [initialLng, initialLat] : [90.4125, 23.8103],
            zoom: hasInitial ? 15 : 12,
        });

        map.addControl(new maplibregl.NavigationControl(), 'top-right');

        const geolocate = new maplibregl.GeolocateControl({ positionOptions: { enableHighAccuracy: true }, showUserHeading: true });
        map.addControl(geolocate, 'top-right');

        let marker = hasInitial ? new maplibregl.Marker().setLngLat([initialLng, initialLat]).addTo(map) : null;

        function setLocation(lng, lat) {
            latEl.value = lat.toFixed(7);
            lngEl.value = lng.toFixed(7);
            if (marker) marker.setLngLat([lng, lat]); else marker = new maplibregl.Marker().setLngLat([lng, lat]).addTo(map);
        }

        map.on('click', (e) => setLocation(e.lngLat.lng, e.lngLat.lat));

        if (searchBtn && searchBox) {
            searchBtn.addEventListener('click', async () => {
                const query = searchBox.value.trim();
                if (!query) return;
                try {
                    const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(query)}&limit=1`, { headers: { 'Accept-Language': 'en', 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (data && data.length > 0) {
                        const lat = parseFloat(data[0].lat);
                        const lon = parseFloat(data[0].lon);
                        map.flyTo({ center: [lon, lat], zoom: 16 });
                        setLocation(lon, lat);
                    }
                } catch (e) { /* ignore */ }
            });
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-owner-lot-map]').forEach(ensureInit);
    });
}

if (typeof window !== 'undefined') { window.initOwnerLotMaps = initOwnerLotMaps; }

export { initOwnerLotMaps };

// auto-run
initOwnerLotMaps();
