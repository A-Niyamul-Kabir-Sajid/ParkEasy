@props([
    'variant' => 'inline',
])

@once
    @push('head')
        <link href="https://unpkg.com/maplibre-gl@5.6.2/dist/maplibre-gl.css" rel="stylesheet">
    @endpush

    @push('scripts')
        <script src="https://unpkg.com/maplibre-gl@5.6.2/dist/maplibre-gl.js"></script>
        <script>
            (function () {
                const endpoint = @json(route('parking-lots.map-data'));
                const csrfToken = @json(csrf_token());

                function colorForAvailable(available) {
                    if (available <= 0) return '#e11d48';
                    if (available < 5) return '#f59e0b';
                    return '#10b981';
                }

                function buildPopupHtml(lot) {
                    const availability = lot.available_spots > 0
                        ? `<span class="font-medium text-emerald-700 dark:text-emerald-300">${lot.available_spots} / ${lot.total_capacity}</span>`
                        : `<span class="font-medium text-rose-700 dark:text-rose-300">Full</span>`;
                    const rating = lot.avg_rating !== null
                        ? `<p class="mt-1 text-xs text-amber-600">★ ${Number(lot.avg_rating).toFixed(1)} (${lot.review_count})</p>`
                        : '';
                    return `
                        <div class="min-w-[180px]">
                            <h3 class="text-sm font-semibold">${lot.name}</h3>
                            <p class="mt-1 text-sm">৳${Number(lot.hourly_rate).toFixed(2)} / hour</p>
                            <p class="mt-1 text-xs">${availability}</p>
                            ${rating}
                            <a href="${lot.show_url}" class="mt-2 inline-block text-xs underline">View details</a>
                        </div>
                    `;
                }

                function pickClusterWinner(lots) {
                    return lots.reduce((best, lot) => {
                        if (!best) return lot;
                        const a = Number(best.hourly_rate);
                        const b = Number(lot.hourly_rate);
                        if (b !== a) return b < a ? lot : best;
                        const ar = best.avg_rating === null ? -1 : Number(best.avg_rating);
                        const br = lot.avg_rating === null ? -1 : Number(lot.avg_rating);
                        if (br !== ar) return br > ar ? lot : best;
                        const arc = Number(best.review_count || 0);
                        const brc = Number(lot.review_count || 0);
                        if (brc !== arc) return brc > arc ? lot : best;
                        return Number(lot.available_spots) > Number(best.available_spots) ? lot : best;
                    }, null);
                }

                // OSM raster tiles are useful up to ~z19; beyond that we just zoom into pixels.
                const MAX_EFFECTIVE_ZOOM = 19;

                function buildClusterPopupHtml(lots) {
                    const rows = lots.map((lot) => {
                        const color = colorForAvailable(lot.available_spots);
                        const rating = lot.avg_rating !== null
                            ? `<span style="display:inline-flex;align-items:center;gap:0.15rem;color:#b45309;"><span style="color:#f59e0b;">&#9733;</span><span>${Number(lot.avg_rating).toFixed(1)}</span></span>`
                            : `<span style="color:#94a3b8;">No reviews</span>`;
                        const availability = lot.available_spots > 0
                            ? `<span style="color:#047857;">${lot.available_spots}/${lot.total_capacity} free</span>`
                            : `<span style="color:#be123c;font-weight:600;">Full</span>`;
                        return `
                            <a href="${lot.show_url}" style="display:flex;align-items:flex-start;gap:0.4rem;padding:0.4rem 0.5rem;border:1px solid #e2e8f0;border-radius:0.375rem;text-decoration:none;color:inherit;background:#fff;">
                                <span style="display:inline-block;width:9px;height:9px;border-radius:9999px;background:${color};box-shadow:0 0 0 2px white;flex:none;margin-top:4px;"></span>
                                <span style="min-width:0;flex:1;">
                                    <span style="display:block;font-size:12px;font-weight:600;color:#0f172a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${lot.name}</span>
                                    <span style="display:flex;align-items:center;gap:0.4rem;margin-top:2px;font-size:11px;color:#475569;">
                                        <span style="font-weight:600;">৳${Number(lot.hourly_rate).toFixed(0)}/h</span>
                                        ${rating}
                                        ${availability}
                                    </span>
                                </span>
                            </a>
                        `;
                    }).join('');
                    return `
                        <div style="min-width:220px;max-width:260px;">
                            <p style="margin:0 0 0.5rem;font-size:10px;font-weight:700;letter-spacing:0.05em;text-transform:uppercase;color:#64748b;">${lots.length} lots at this location</p>
                            <div style="display:flex;flex-direction:column;gap:0.25rem;max-height:11rem;overflow-y:auto;padding-right:4px;">${rows}</div>
                        </div>
                    `;
                }

                    function loadIntoContainer(mapEl, emptyEl) {
                    // Avoid re-instantiating MapLibre on repeated toggles.
                    const already = mapEl.dataset.mapInitialized === '1';
                    // mark initialized flag immediately for first-run
                    if (!already) mapEl.dataset.mapInitialized = '1';

                    // create or reuse the MapLibre instance
                    let map;
                    if (!already) {
                        map = new maplibregl.Map({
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
                        center: [90.4125, 23.8103],
                        zoom: 12,
                    });
                        // expose map instance on container for external focus actions
                        mapEl._mapInstance = map;
                        // Put all controls on the right as requested
                        map.addControl(new maplibregl.NavigationControl(), 'top-right');
                        map.addControl(
                            new maplibregl.GeolocateControl({
                                positionOptions: { enableHighAccuracy: true },
                                showUserHeading: true,
                            }),
                            'top-right',
                        );
                        // Add a simple expandable search control (Nominatim) and fallback geolocate
                        try {
                            const container = map.getContainer();
                            const topRight = container.querySelector('.maplibregl-ctrl-top-right') || container;
                            const wrapper = document.createElement('div');
                            wrapper.className = 'maplibregl-ctrl maplibregl-ctrl-group map-search-control';
                            wrapper.style.display = 'flex';
                            wrapper.style.alignItems = 'center';
                            wrapper.style.gap = '6px';

                            const searchToggle = document.createElement('button');
                            searchToggle.type = 'button';
                            searchToggle.className = 'map-search-toggle';
                            searchToggle.title = 'Search places';
                            searchToggle.style.padding = '6px 8px';
                            searchToggle.style.borderRadius = '6px';
                            searchToggle.style.border = '1px solid rgba(15,23,42,0.08)';
                            searchToggle.style.background = '#fff';
                            searchToggle.textContent = '🔍';

                            const searchBox = document.createElement('div');
                            searchBox.className = 'map-search-box';
                            searchBox.style.display = 'none';
                            searchBox.style.minWidth = '220px';
                            searchBox.style.maxWidth = '360px';
                            searchBox.style.background = 'white';
                            searchBox.style.padding = '6px';
                            searchBox.style.borderRadius = '8px';
                            searchBox.style.boxShadow = '0 4px 12px rgba(2,6,23,0.12)';
                            searchBox.style.zIndex = 9999;

                            const input = document.createElement('input');
                            input.type = 'search';
                            input.placeholder = 'Search place or address';
                            input.style.width = '100%';
                            input.style.padding = '6px 8px';
                            input.style.border = '1px solid rgba(15,23,42,0.08)';
                            input.style.borderRadius = '6px';

                            const results = document.createElement('div');
                            results.className = 'map-search-results';
                            results.style.marginTop = '6px';
                            results.style.maxHeight = '240px';
                            results.style.overflow = 'auto';

                            searchBox.appendChild(input);
                            searchBox.appendChild(results);

                            searchToggle.addEventListener('click', () => {
                                if (searchBox.style.display === 'none') {
                                    searchBox.style.display = 'block';
                                    input.focus();
                                } else {
                                    searchBox.style.display = 'none';
                                }
                            });

                            async function doSearch(q) {
                                results.innerHTML = '';
                                if (!q) return;
                                try {
                                    const res = await fetch('https://nominatim.openstreetmap.org/search?format=json&limit=6&q=' + encodeURIComponent(q));
                                    if (!res.ok) return;
                                    const data = await res.json();
                                    if (!Array.isArray(data) || data.length === 0) {
                                        results.textContent = 'No results';
                                        return;
                                    }
                                    data.forEach((place) => {
                                        const item = document.createElement('button');
                                        item.type = 'button';
                                        item.className = 'map-search-item';
                                        item.style.display = 'block';
                                        item.style.width = '100%';
                                        item.style.textAlign = 'left';
                                        item.style.padding = '6px 8px';
                                        item.style.borderBottom = '1px solid rgba(15,23,42,0.04)';
                                        item.style.cursor = 'pointer';
                                        item.style.background = 'transparent';
                                        item.style.border = '0';
                                        item.textContent = place.display_name;
                                        item.addEventListener('mousedown', (ev) => ev.preventDefault());
                                        item.addEventListener('click', (ev) => {
                                            ev.preventDefault();
                                            ev.stopPropagation();
                                            const lon = Number(place.lon);
                                            const lat = Number(place.lat);
                                            map.flyTo({ center: [lon, lat], zoom: 16 });
                                            try {
                                                const tmpPopup = new maplibregl.Popup({ offset: 12 }).setText(place.display_name).setLngLat([lon, lat]).addTo(map);
                                                mapEl._allPopups = mapEl._allPopups || [];
                                                mapEl._allPopups.push(tmpPopup);
                                            } catch (e) {}
                                            searchBox.style.display = 'none';
                                        });
                                        results.appendChild(item);
                                    });
                                } catch (e) {
                                    results.textContent = 'Search failed';
                                }
                            }

                            // Debounced live AJAX search as the user types
                            let debounceTimer = null;
                            input.addEventListener('input', (ev) => {
                                clearTimeout(debounceTimer);
                                debounceTimer = setTimeout(() => doSearch(input.value.trim()), 300);
                            });
                            input.addEventListener('keydown', (ev) => {
                                if (ev.key === 'Enter') {
                                    ev.preventDefault();
                                    clearTimeout(debounceTimer);
                                    doSearch(input.value.trim());
                                }
                            });

                            // fallback geolocate button (works even if GeolocateControl is disabled)
                            wrapper.appendChild(searchToggle);
                            wrapper.appendChild(searchBox);
                            // Do not append a duplicate geolocate button here. We'll attach a fallback
                            // to the MapLibre Geolocate control (keeps the original icon) below.
                            // insert at the start of top-right controls
                            try { topRight.prepend(wrapper); } catch (e) { container.appendChild(wrapper); }
                        } catch (e) {
                            // non-fatal
                        }
                    } else {
                        map = mapEl._mapInstance;
                    }

                    // Ensure the search control exists even when reusing an existing map instance
                    try {
                        const containerCheck = map.getContainer();
                        if (containerCheck && !containerCheck.querySelector('.map-search-control')) {
                            const topRight = containerCheck.querySelector('.maplibregl-ctrl-top-right') || containerCheck;
                            const wrapper2 = document.createElement('div');
                            wrapper2.className = 'maplibregl-ctrl maplibregl-ctrl-group map-search-control';
                            wrapper2.style.display = 'flex';
                            wrapper2.style.alignItems = 'center';
                            wrapper2.style.gap = '6px';

                            const searchToggle2 = document.createElement('button');
                            searchToggle2.type = 'button';
                            searchToggle2.className = 'map-search-toggle';
                            searchToggle2.title = 'Search places';
                            searchToggle2.style.padding = '6px 8px';
                            searchToggle2.style.borderRadius = '6px';
                            searchToggle2.style.border = '1px solid rgba(15,23,42,0.08)';
                            searchToggle2.style.background = '#fff';
                            searchToggle2.textContent = '🔍';

                            const searchBox2 = document.createElement('div');
                            searchBox2.className = 'map-search-box';
                            searchBox2.style.display = 'none';
                            searchBox2.style.minWidth = '220px';
                            searchBox2.style.maxWidth = '360px';
                            searchBox2.style.background = 'white';
                            searchBox2.style.padding = '6px';
                            searchBox2.style.borderRadius = '8px';
                            searchBox2.style.boxShadow = '0 4px 12px rgba(2,6,23,0.12)';
                            searchBox2.style.zIndex = 9999;

                            const input2 = document.createElement('input');
                            input2.type = 'search';
                            input2.placeholder = 'Search place or address';
                            input2.style.width = '100%';
                            input2.style.padding = '6px 8px';
                            input2.style.border = '1px solid rgba(15,23,42,0.08)';
                            input2.style.borderRadius = '6px';

                            const results2 = document.createElement('div');
                            results2.className = 'map-search-results';
                            results2.style.marginTop = '6px';
                            results2.style.maxHeight = '240px';
                            results2.style.overflow = 'auto';

                            searchBox2.appendChild(input2);
                            searchBox2.appendChild(results2);
                            searchToggle2.addEventListener('click', () => {
                                if (searchBox2.style.display === 'none') {
                                    searchBox2.style.display = 'block';
                                    input2.focus();
                                } else {
                                    searchBox2.style.display = 'none';
                                }
                            });
                            input2.addEventListener('keydown', (ev) => {
                                if (ev.key === 'Enter') {
                                    ev.preventDefault();
                                    // trigger search by reusing existing network call
                                    fetch('https://nominatim.openstreetmap.org/search?format=json&limit=6&q=' + encodeURIComponent(input2.value)).then(r=>r.ok? r.json():[]).then(data=>{
                                        results2.innerHTML = '';
                                        (data || []).forEach((place)=>{
                                            const item = document.createElement('button');
                                            item.type = 'button';
                                            item.style.display = 'block';
                                            item.style.width = '100%';
                                            item.style.textAlign = 'left';
                                            item.style.padding = '6px 8px';
                                            item.style.borderBottom = '1px solid rgba(15,23,42,0.04)';
                                            item.style.cursor = 'pointer';
                                            item.style.background = 'transparent';
                                            item.style.border = '0';
                                            item.textContent = place.display_name;
                                            item.addEventListener('mousedown', (ev) => ev.preventDefault());
                                            item.addEventListener('click', (ev)=>{
                                                ev.preventDefault();
                                                ev.stopPropagation();
                                                const lon = Number(place.lon);
                                                const lat = Number(place.lat);
                                                map.flyTo({ center: [lon, lat], zoom: 16 });
                                                try { const tmpPopup = new maplibregl.Popup({ offset: 12 }).setText(place.display_name).setLngLat([lon, lat]).addTo(map); mapEl._allPopups = mapEl._allPopups || []; mapEl._allPopups.push(tmpPopup);} catch (e) {}
                                                searchBox2.style.display = 'none';
                                            });
                                            results2.appendChild(item);
                                        });
                                    }).catch(()=>{ results2.textContent = 'Search failed'; });
                                }
                            });

                            wrapper2.appendChild(searchToggle2);
                            wrapper2.appendChild(searchBox2);
                            try { topRight.prepend(wrapper2); } catch (e) { containerCheck.appendChild(wrapper2); }
                        }
                    } catch (e) {}

                    // Attach fallback behavior to MapLibre's geolocate control so a single
                    // geolocate button uses the original icon but falls back to navigator.geolocation
                    // when the built-in control is disabled.
                    try {
                        const attachGeoFallback = () => {
                            try {
                                const container = map.getContainer();
                                const geoWrapper = container.querySelector('.maplibregl-ctrl-geolocate');
                                if (!geoWrapper) return;
                                if (geoWrapper._fallbackAttached) return;
                                geoWrapper._fallbackAttached = true;
                                geoWrapper.addEventListener('click', (ev) => {
                                    const btn = geoWrapper.querySelector('button');
                                    const disabled = btn && btn.disabled;
                                    if (!disabled) return; // allow default when enabled
                                    ev.preventDefault();
                                    ev.stopPropagation();
                                    if (!navigator.geolocation) {
                                        alert('Geolocation not supported in this browser');
                                        return;
                                    }
                                    navigator.geolocation.getCurrentPosition((pos) => {
                                        const lon = pos.coords.longitude;
                                        const lat = pos.coords.latitude;
                                        map.flyTo({ center: [lon, lat], zoom: 15 });
                                    }, (err) => {
                                        alert('Unable to get location: ' + (err?.message || err));
                                    }, { enableHighAccuracy: true, timeout: 8000 });
                                });
                            } catch (e) {}
                        };
                        attachGeoFallback();
                        setTimeout(attachGeoFallback, 600);
                    } catch (e) {}

                    const bounds = new maplibregl.LngLatBounds();
                    let placed = 0;
                    let clusterMarker = null;
                    let clusterPopup = null;
                    // map of lot id -> marker object for quick lookup when focusing
                    mapEl._markersById = {};
                    // keep references to all markers/popups so we can remove them on re-render
                    mapEl._allMarkers = [];
                    mapEl._allPopups = [];

                    function pixelDistance(a, b) {
                        const p1 = map.project(a);
                        const p2 = map.project(b);
                        const dx = p1.x - p2.x;
                        const dy = p1.y - p2.y;
                        return Math.sqrt(dx * dx + dy * dy);
                    }

                    function clusterLots(lots, radius) {
                        const clusters = [];
                        lots.forEach((lot) => {
                            const coord = [Number(lot.longitude), Number(lot.latitude)];
                            const found = clusters.find((c) => pixelDistance(coord, c.center) <= radius);
                            if (found) {
                                found.lots.push(lot);
                            } else {
                                clusters.push({ center: coord, lots: [lot] });
                            }
                        });
                        return clusters;
                    }

                    function makeMarkerEl(lot, opts = {}) {
                        const color = colorForAvailable(lot.available_spots);
                        const el = document.createElement('button');
                        el.type = 'button';
                        el.className = 'parking-map-marker';
                        el.style.cursor = 'pointer';
                        el.style.display = 'inline-flex';
                        el.style.alignItems = 'center';
                        el.style.justifyContent = 'center';
                        el.style.gap = '0.3rem';
                        el.style.padding = '0.2rem 0.45rem 0.2rem 0.3rem';
                        el.style.borderRadius = '9999px';
                        el.style.background = '#ffffff';
                        el.style.boxShadow = '0 1px 3px rgba(15,23,42,0.25)';
                        el.style.border = '1px solid rgba(15,23,42,0.1)';
                        el.style.font = '600 11px/1 ui-sans-serif, system-ui, sans-serif';
                        el.style.color = '#0f172a';

                        const dot = document.createElement('span');
                        dot.style.cssText = `display:inline-block;width:9px;height:9px;border-radius:9999px;background:${color};box-shadow:0 0 0 2px white;flex:none;`;

                        if (opts.cluster) {
                            el.style.minWidth = '32px';
                            el.style.height = '32px';
                            el.style.padding = '0';
                            el.style.borderRadius = '9999px';
                            el.style.color = '#ffffff';
                            el.style.background = '#0f172a';
                            el.style.borderColor = '#0f172a';
                            el.style.fontSize = '12px';
                            el.setAttribute('aria-label', `${opts.cluster} lots here — zoom in`);
                            el.title = `${opts.cluster} lots overlapping here — click to zoom in`;
                            el.appendChild(dot);
                            const count = document.createElement('span');
                            count.textContent = String(opts.cluster);
                            el.appendChild(count);
                            return el;
                        }

                        el.style.minWidth = '80px';
                        const price = document.createElement('span');
                        price.textContent = `\u09F3${Number(lot.hourly_rate).toFixed(0)}/h`;
                        const rating = document.createElement('span');
                        if (lot.avg_rating !== null) {
                            rating.style.cssText = 'display:inline-flex;align-items:center;gap:0.15rem;color:#b45309;';
                            rating.innerHTML = `<span style="color:#f59e0b;">&#9733;</span><span>${Number(lot.avg_rating).toFixed(1)}</span>`;
                        } else {
                            rating.style.cssText = 'color:#94a3b8;';
                            rating.textContent = '—';
                        }
                        el.appendChild(dot);
                        el.appendChild(price);
                        el.appendChild(rating);
                        el.setAttribute('aria-label', `Zoom to ${lot.name}`);
                        el.title = `${lot.name} — ৳${Number(lot.hourly_rate).toFixed(0)}/h`
                            + (lot.avg_rating !== null ? ` — ★ ${Number(lot.avg_rating).toFixed(1)}` : '');
                        return el;
                    }

                    function placeMarkers(lots) {
                        // Remove any existing markers/popups we previously added.
                        try {
                            // Remove any DOM marker remnants (covers markers created before this code landed)
                            const container = map.getContainer ? map.getContainer() : document;
                            const leftover = container.querySelectorAll('.parking-map-marker');
                            leftover.forEach((el) => {
                                const wrap = el.closest('.mapboxgl-marker, .maplibregl-marker');
                                if (wrap && wrap.parentElement) wrap.parentElement.removeChild(wrap);
                                else if (el.parentElement) el.parentElement.removeChild(el);
                            });
                            // Remove any raw popups
                            const popups = container.querySelectorAll('.maplibregl-popup');
                            popups.forEach((p) => p.remove());
                        } catch (e) {}

                        if (Array.isArray(mapEl._allMarkers)) {
                            mapEl._allMarkers.forEach((m) => {
                                try { m.remove(); } catch (e) {}
                            });
                        }
                        if (Array.isArray(mapEl._allPopups)) {
                            mapEl._allPopups.forEach((p) => {
                                try { p.remove(); } catch (e) {}
                            });
                        }
                        mapEl._allMarkers = [];
                        mapEl._allPopups = [];
                        mapEl._markersById = {};

                        const clusters = clusterLots(lots, 30);
                        clusters.forEach((cluster) => {
                            if (cluster.lots.length === 1) {
                                const lot = cluster.lots[0];
                                const el = makeMarkerEl(lot);
                                const popup = new maplibregl.Popup({ offset: 16 }).setHTML(buildPopupHtml(lot));
                                const marker = new maplibregl.Marker({ element: el })
                                    .setLngLat(cluster.center)
                                    .setPopup(popup)
                                    .addTo(map);
                                // keep references for cleanup
                                mapEl._allMarkers.push(marker);
                                mapEl._allPopups.push(popup);
                                // attach id for later lookup
                                try { el.dataset.lotId = String(lot.id ?? ''); } catch (e) {}
                                if (lot.id) mapEl._markersById[String(lot.id)] = marker;
                                el.addEventListener('click', (e) => {
                                    e.stopPropagation();
                                    map.flyTo({ center: cluster.center, zoom: Math.max(map.getZoom(), 15), speed: 1.2 });
                                    try { if (!popup.isOpen()) marker.togglePopup(); } catch (er) {}
                                });
                            } else {
                                const winner = pickClusterWinner(cluster.lots);
                                const el = makeMarkerEl(winner, { cluster: cluster.lots.length });
                                const marker = new maplibregl.Marker({ element: el })
                                    .setLngLat(cluster.center)
                                    .addTo(map);
                                // track cluster marker so it can be removed later
                                mapEl._allMarkers.push(marker);
                                el.title = `${cluster.lots.length} lots here. Cheapest: ${winner.name}`
                                    + ` — ৳${Number(winner.hourly_rate).toFixed(0)}/h`
                                    + (winner.avg_rating !== null ? ` — ★ ${Number(winner.avg_rating).toFixed(1)}` : '')
                                    + ' — click to zoom in';
                                el.addEventListener('click', (e) => {
                                    e.stopPropagation();
                                    const effectiveMax = Math.min(MAX_EFFECTIVE_ZOOM, map.transform.maxZoom || MAX_EFFECTIVE_ZOOM);
                                    const currentZoom = map.getZoom();
                                    const targetZoom = Math.min(currentZoom + 2, effectiveMax);
                                    if (targetZoom >= effectiveMax - 0.01) {
                                        const popup = new maplibregl.Popup({ offset: 22, maxWidth: '280px' })
                                            .setLngLat(cluster.center)
                                            .setHTML(buildClusterPopupHtml(cluster.lots))
                                            .addTo(map);
                                        mapEl._allPopups.push(popup);
                                    } else {
                                        map.flyTo({
                                            center: cluster.center,
                                            zoom: targetZoom,
                                            speed: 1.2,
                                        });
                                    }
                                });
                            }
                        });
                    }

                    fetch(endpoint, {
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                        credentials: 'same-origin',
                    })
                        .then((response) => response.ok ? response.json() : Promise.reject(response))
                        .then((payload) => {
                            const lots = (payload.lots || []).filter((lot) => {
                                const lng = Number(lot.longitude);
                                const lat = Number(lot.latitude);
                                return Number.isFinite(lng) && Number.isFinite(lat);
                            });
                            if (lots.length === 0) {
                                emptyEl?.classList.remove('hidden');
                                return;
                            }
                            lots.forEach((lot) => bounds.extend([Number(lot.longitude), Number(lot.latitude)]));
                            placed = lots.length;
                            if (placed > 1) map.fitBounds(bounds, { padding: 40, duration: 0 });
                            else if (placed === 1) map.flyTo({ center: bounds.getCenter(), zoom: 14 });

                            placeMarkers(lots);
                                // If the trigger requested a focus, handle it now
                                const focusId = mapEl.dataset.focusLotId;
                                const focusLat = mapEl.dataset.focusLat;
                                const focusLng = mapEl.dataset.focusLng;
                                if (focusId && mapEl._markersById && mapEl._markersById[focusId]) {
                                    const marker = mapEl._markersById[focusId];
                                    const lngLat = marker.getLngLat();
                                    map.flyTo({ center: lngLat, zoom: 15 });
                                    try { marker.togglePopup(); } catch (e) {}
                                } else if (focusLat && focusLng) {
                                    map.flyTo({ center: [Number(focusLng), Number(focusLat)], zoom: 15 });
                                }
                            map.on('moveend', () => placeMarkers(lots));
                            map.on('zoomend', () => placeMarkers(lots));
                        })
                        .catch(() => {
                            if (emptyEl) {
                                emptyEl.classList.remove('hidden');
                                emptyEl.textContent = 'Unable to load parking lots. Please refresh.';
                            }
                        });
                }

                function findContainerForTrigger(trigger) {
                    // 1. Sibling inside the same parent (the component default layout).
                    const siblingMap = trigger.parentElement?.querySelector('[data-map-container]');
                    if (siblingMap) {
                        return {
                            mapEl: siblingMap,
                            emptyEl: trigger.parentElement?.querySelector('[data-map-empty]') ?? null,
                        };
                    }

                    // 2. Walk up to a wrapping element that owns the containers
                    //    (covers pages where the trigger sits in a header/flex row
                    //    and the container lives below the wrapping element).
                    let scope = trigger.parentElement;
                    while (scope && scope !== document.body) {
                        const candidateMap = scope.querySelector('[data-map-container]');
                        if (candidateMap && candidateMap !== trigger) {
                            return {
                                mapEl: candidateMap,
                                emptyEl: scope.querySelector('[data-map-empty]') ?? null,
                            };
                        }
                        scope = scope.parentElement;
                    }

                    return { mapEl: null, emptyEl: null };
                }

                document.querySelectorAll('[data-toggle-map]').forEach((trigger) => {
                    trigger.addEventListener('click', () => {
                        const { mapEl, emptyEl } = findContainerForTrigger(trigger);
                        if (!mapEl) {
                            console.warn('[parking-map-toggle] No map container found for this trigger.');
                            return;
                        }

                        // copy requested focus attributes from the trigger into the container
                        if (trigger.dataset.lotId) mapEl.dataset.focusLotId = trigger.dataset.lotId;
                        else {
                            if (trigger.dataset.lotLatitude) mapEl.dataset.focusLat = trigger.dataset.lotLatitude;
                            if (trigger.dataset.lotLongitude) mapEl.dataset.focusLng = trigger.dataset.lotLongitude;
                        }

                        const showing = !mapEl.classList.contains('hidden');
                        if (showing) {
                            mapEl.classList.add('hidden');
                            emptyEl?.classList.add('hidden');
                            trigger.textContent = 'Show on map';
                            return;
                        }
                        mapEl.classList.remove('hidden');
                        trigger.textContent = 'Hide map';
                        loadIntoContainer(mapEl, emptyEl);
                        // If map already initialized, try focusing immediately
                        if (mapEl.dataset.mapInitialized === '1') {
                            const focusId = mapEl.dataset.focusLotId;
                            const focusLat = mapEl.dataset.focusLat;
                            const focusLng = mapEl.dataset.focusLng;
                            try {
                                const mapInstance = mapEl._mapInstance; // set below when init
                                if (mapInstance) {
                                    if (focusId && mapEl._markersById && mapEl._markersById[focusId]) {
                                        const marker = mapEl._markersById[focusId];
                                        const lngLat = marker.getLngLat();
                                        mapInstance.flyTo({ center: lngLat, zoom: 15 });
                                        try { marker.togglePopup(); } catch (e) {}
                                    } else if (focusLat && focusLng) {
                                        mapInstance.flyTo({ center: [Number(focusLng), Number(focusLat)], zoom: 15 });
                                    }
                                }
                            } catch (e) {
                                // ignore
                            }
                        }
                    });
                });
            })();
        </script>
    @endpush
@endonce

@if ($variant === 'inline-buttons')
    {{-- For inline buttons layout: button fits in a flex row, map opens below --}}
    <button
        type="button"
        data-toggle-map
        class="rounded border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-900 hover:bg-slate-100"
    >
        Show on map
    </button>
@elseif ($variant === 'inline')
    {{--
        The trigger is meant to live next to a search form. The map and empty
        state, however, must take a full row of their own — otherwise they
        become narrow flex items in the host's flex row. We force a row break
        with `basis-full` on the trigger too, so all three pieces stack below
        the search row at full width regardless of where the component is
        dropped in. The `findContainerForTrigger` JS still locates the
        container via a sibling/parent scan, so this layout change is safe.
    --}}
    <button
        type="button"
        data-toggle-map
        class="rounded border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-900 hover:bg-slate-100"
    >
        Show on map
    </button>

    <div
        data-map-container
        class="mt-4 hidden w-full overflow-hidden rounded border border-slate-200 bg-white" style="height: 420px;"
    ></div>

    <div
        data-map-empty
        class="mt-4 hidden w-full rounded border border-dashed border-slate-300 bg-white px-4 py-8 text-center text-sm text-slate-600"
    >
        No verified parking lots are available yet.
    </div>
@endif
