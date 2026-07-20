function initParkingMaps() {
    if (typeof document === 'undefined') return;

    function colorForAvailable(available) {
        if (available <= 0) return '#e11d48';
        if (available < 5) return '#f59e0b';
        return '#10b981';
    }

    function colorForStatus(status) {
        switch (String(status || '').toLowerCase()) {
            case 'verified': return '#10b981';
            case 'pending': return '#f59e0b';
            case 'rejected': return '#e11d48';
            default: return null;
        }
    }

    function statusLabel(status) {
        const s = String(status || '').toLowerCase();
        if (s === 'verified') return { text: 'Verified', bg: '#047857', fg: '#ffffff' };
        if (s === 'pending') return { text: 'Pending review', bg: '#b45309', fg: '#ffffff' };
        if (s === 'rejected') return { text: 'Rejected', bg: '#9f1239', fg: '#ffffff' };
        return null;
    }

    function colorForLot(lot, opts = {}) {
        if (opts.showVerification) {
            const s = colorForStatus(lot.verification_status);
            if (s) return s;
        }
        return colorForAvailable(lot.available_spots);
    }

    function buildPopupHtml(lot, opts = {}) {
        const availability = lot.available_spots > 0
            ? `<span style="font-weight: 600; color: #047857;">${lot.available_spots} / ${lot.total_capacity} spots available</span>`
            : `<span style="font-weight: 600; color: #be123c;">Full</span>`;
        const rating = lot.avg_rating !== null
            ? `<p style="margin-top: 4px; font-size: 11px; color: #b45309; font-weight: 600;">★ ${Number(lot.avg_rating).toFixed(1)} (${lot.review_count})</p>`
            : '';
        let statusBadge = '';
        if (opts.showVerification) {
            const label = statusLabel(lot.verification_status);
            if (label) {
                statusBadge = `<p style="margin: 4px 0; display:inline-block; padding: 2px 8px; border-radius: 9999px; background: ${label.bg}; color: ${label.fg}; font-size: 10px; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase;">${label.text}</p>`;
            }
        }
        const actionUrl = opts.showVerification ? lot.show_url : lot.show_url;
        const actionLabel = opts.showVerification ? 'Open admin preview' : 'View Parking Lot';
        return `
            <div style="min-width: 200px; padding: 6px; font-family: ui-sans-serif, system-ui, sans-serif; color: #0f172a;">
                <h3 style="margin: 0 0 6px 0; font-size: 14px; font-weight: 800; color: #0f172a; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px;">${lot.name}</h3>
                <p style="margin: 4px 0; font-size: 12px; font-weight: 700; color: #0284c7;">৳${Number(lot.hourly_rate).toFixed(2)} / hour</p>
                <p style="margin: 4px 0; font-size: 11px; color: #334155;">${availability}</p>
                ${statusBadge}
                ${rating}
                <a href="${actionUrl}" style="display: block; margin-top: 10px; text-align: center; background: #6366f1; color: #ffffff; font-weight: 700; font-size: 12px; padding: 8px 12px; border-radius: 6px; text-decoration: none; box-shadow: 0 2px 4px rgba(99,102,241,0.3); transition: background 0.15s ease-in-out;">${actionLabel} &rarr;</a>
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

    const MAX_EFFECTIVE_ZOOM = 19;

    function buildClusterPopupHtml(lots, opts = {}) {
        const rows = lots.map((lot) => {
            const color = colorForLot(lot, opts);
            const rating = lot.avg_rating !== null
                ? `<span style="display:inline-flex;align-items:center;gap:0.15rem;color:#b45309;"><span style="color:#f59e0b;">&#9733;</span><span>${Number(lot.avg_rating).toFixed(1)}</span></span>`
                : `<span style="color:#94a3b8;">No reviews</span>`;
            const availability = lot.available_spots > 0
                ? `<span style="color:#047857;">${lot.available_spots}/${lot.total_capacity} free</span>`
                : `<span style="color:#be123c;font-weight:600;">Full</span>`;
            const status = opts.showVerification ? statusLabel(lot.verification_status) : null;
            const statusPill = status ? `<span style="display:inline-block;padding:1px 6px;border-radius:9999px;background:${status.bg};color:${status.fg};font-size:9px;font-weight:700;letter-spacing:0.04em;text-transform:uppercase;">${status.text}</span>` : '';
            return `
                <a href="${lot.show_url}" style="display:flex;align-items:flex-start;gap:0.4rem;padding:0.4rem 0.5rem;border:1px solid #e2e8f0;border-radius:0.375rem;text-decoration:none;color:inherit;background:#fff;">
                    <span style="display:inline-block;width:9px;height:9px;border-radius:9999px;background:${color};box-shadow:0 0 0 2px white;flex:none;margin-top:4px;"></span>
                    <span style="min-width:0;flex:1;">
                        <span style="display:flex;align-items:center;gap:0.35rem;">
                            <span style="display:block;font-size:12px;font-weight:600;color:#0f172a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${lot.name}</span>
                            ${statusPill}
                        </span>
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

    function pixelDistance(a, b, map) {
        const p1 = map.project(a);
        const p2 = map.project(b);
        const dx = p1.x - p2.x;
        const dy = p1.y - p2.y;
        return Math.sqrt(dx * dx + dy * dy);
    }

    function clusterLots(lots, radius, map) {
        const clusters = [];
        lots.forEach((lot) => {
            const coord = [Number(lot.longitude), Number(lot.latitude)];
            const found = clusters.find((c) => pixelDistance(coord, c.center, map) <= radius);
            if (found) found.lots.push(lot); else clusters.push({ center: coord, lots: [lot] });
        });
        return clusters;
    }

    function makeMarkerEl(lot, opts = {}) {
        const color = colorForLot(lot, opts);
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
            const clusterDotColor = Boolean(opts.anyAvailable) ? '#10b981' : '#ef4444';
            dot.style.background = clusterDotColor;
            el.style.minWidth = '32px'; el.style.height = '32px'; el.style.padding = '0'; el.style.borderRadius = '9999px'; el.style.color = '#ffffff'; el.style.background = '#0f172a'; el.style.borderColor = '#0f172a'; el.style.fontSize = '12px'; el.setAttribute('aria-label', `${opts.cluster} lots here — zoom in`); el.title = `${opts.cluster} lots overlapping here — click to zoom in`; el.appendChild(dot); const count = document.createElement('span'); count.textContent = String(opts.cluster); el.appendChild(count); return el; }

        el.style.minWidth = '80px';
        const price = document.createElement('span'); price.textContent = ` ৳${Number(lot.hourly_rate).toFixed(0)}/h`;
        const rating = document.createElement('span');
        if (lot.avg_rating !== null) { rating.style.cssText = 'display:inline-flex;align-items:center;gap:0.15rem;color:#b45309;'; rating.innerHTML = `<span style="color:#f59e0b;">&#9733;</span><span>${Number(lot.avg_rating).toFixed(1)}</span>`; } else { rating.style.cssText = 'color:#94a3b8;'; rating.textContent = '—'; }
        el.appendChild(dot); el.appendChild(price); el.appendChild(rating);
        el.setAttribute('aria-label', `Zoom to ${lot.name}`);
        el.title = `${lot.name} — ৳${Number(lot.hourly_rate).toFixed(0)}/h` + (lot.avg_rating !== null ? ` — ★ ${Number(lot.avg_rating).toFixed(1)}` : '');
        return el;
    }

    function placeMarkers(lots, map, mapEl) {
        try {
            const container = map.getContainer ? map.getContainer() : document;
            const leftover = container.querySelectorAll('.parking-map-marker');
            leftover.forEach((el) => {
                const wrap = el.closest('.mapboxgl-marker, .maplibregl-marker');
                if (wrap && wrap.parentElement) wrap.parentElement.removeChild(wrap); else if (el.parentElement) el.parentElement.removeChild(el);
            });
            const popups = container.querySelectorAll('.maplibregl-popup'); popups.forEach((p) => p.remove());
        } catch (e) {}

        if (Array.isArray(mapEl._allMarkers)) mapEl._allMarkers.forEach((m) => { try { m.remove(); } catch (e) {} });
        if (Array.isArray(mapEl._allPopups)) mapEl._allPopups.forEach((p) => { try { p.remove(); } catch (e) {} });
        mapEl._allMarkers = []; mapEl._allPopups = []; mapEl._markersById = {};

        const clusters = clusterLots(lots, 30, map);
        const markerOpts = { showVerification: mapEl.dataset.showVerification === '1' };
        clusters.forEach((cluster) => {
            if (cluster.lots.length === 1) {
                const lot = cluster.lots[0]; const el = makeMarkerEl(lot, markerOpts); const popup = new maplibregl.Popup({ offset: 16 }).setHTML(buildPopupHtml(lot, markerOpts)); const marker = new maplibregl.Marker({ element: el }).setLngLat(cluster.center).setPopup(popup).addTo(map);
                mapEl._allMarkers.push(marker); mapEl._allPopups.push(popup); try { el.dataset.lotId = String(lot.id ?? ''); } catch (e) {}
                if (lot.id) mapEl._markersById[String(lot.id)] = marker;
                el.addEventListener('click', (e) => {
                    e.stopPropagation();
                    popup.setLngLat(cluster.center).addTo(map);
                    map.flyTo({ center: cluster.center, zoom: Math.max(map.getZoom(), 15), speed: 1.2 });
                    mapEl.dataset.selectedLotId = lot.id ?? '';
                    mapEl.dataset.persistPopup = '1';
                });
            } else {
                const winner = pickClusterWinner(cluster.lots);
                const anyAvailable = cluster.lots.some((lot) => Number(lot.available_spots) > 0);
                const el = makeMarkerEl(winner, { cluster: cluster.lots.length, anyAvailable, showVerification: markerOpts.showVerification });
                const marker = new maplibregl.Marker({ element: el }).setLngLat(cluster.center).addTo(map);
                mapEl._allMarkers.push(marker);
                cluster.lots.forEach((clusterLot) => {
                    if (clusterLot.id) {
                        mapEl._markersById[String(clusterLot.id)] = marker;
                    }
                });
                el.title = `${cluster.lots.length} lots here. Cheapest: ${winner.name}` + ` — ৳${Number(winner.hourly_rate).toFixed(0)}/h` + (winner.avg_rating !== null ? ` — ★ ${Number(winner.avg_rating).toFixed(1)}` : '') + ' — click to zoom in';
                el.addEventListener('click', (e) => { e.stopPropagation(); const effectiveMax = Math.min(MAX_EFFECTIVE_ZOOM, map.transform.maxZoom || MAX_EFFECTIVE_ZOOM); const currentZoom = map.getZoom(); const targetZoom = Math.min(currentZoom + 2, effectiveMax); if (targetZoom >= effectiveMax - 0.01) { const popup = new maplibregl.Popup({ offset: 22, maxWidth: '280px' }).setLngLat(cluster.center).setHTML(buildClusterPopupHtml(cluster.lots, markerOpts)).addTo(map); mapEl._allPopups.push(popup); } else { map.flyTo({ center: cluster.center, zoom: targetZoom, speed: 1.2, }); } });
            }
        });
    }
    function ensureInitForMapElement(mapEl, trigger) {
        const emptyEl = trigger?.parentElement?.querySelector('[data-map-empty]') ?? mapEl.parentElement?.querySelector('[data-map-empty]') ?? null;
        if (!mapEl) { console.warn('[parking-map] No map container found.'); return; }

        if (trigger?.dataset.lotId) {
            mapEl.dataset.focusLotId = trigger.dataset.lotId;
        }

        if (trigger?.dataset.lotLatitude) {
            mapEl.dataset.focusLat = trigger.dataset.lotLatitude;
        }

        if (trigger?.dataset.lotLongitude) {
            mapEl.dataset.focusLng = trigger.dataset.lotLongitude;
        }

        const endpoint = mapEl.dataset.mapEndpoint || (document.querySelector('meta[name="parking-map-endpoint"]')?.getAttribute('content'));
        const csrfToken = mapEl.dataset.csrf || (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'));

        // Avoid re-instantiating MapLibre on repeated toggles.
        const already = mapEl.dataset.mapInitialized === '1';
        if (!already) mapEl.dataset.mapInitialized = '1';

        let map;
        if (!already) {
            map = new maplibregl.Map({ container: mapEl, style: { version: 8, sources: { osm: { type: 'raster', tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'], tileSize: 256, attribution: '© OpenStreetMap Contributors' } }, layers: [{ id: 'osm', type: 'raster', source: 'osm' }] }, center: [90.4125, 23.8103], zoom: 12 });
            mapEl._mapInstance = map;
            map.addControl(new maplibregl.NavigationControl(), 'top-right');
            map.addControl(new maplibregl.GeolocateControl({ positionOptions: { enableHighAccuracy: true }, showUserHeading: true }), 'top-right');
            try {
                const container = map.getContainer();
                const topRight = container.querySelector('.maplibregl-ctrl-top-right') || container;
                const wrapper = document.createElement('div'); wrapper.className = 'maplibregl-ctrl maplibregl-ctrl-group map-search-control'; wrapper.style.display = 'flex'; wrapper.style.alignItems = 'center'; wrapper.style.gap = '6px';
                const searchToggle = document.createElement('button'); searchToggle.type = 'button'; searchToggle.className = 'map-search-toggle'; searchToggle.title = 'Search places'; searchToggle.style.padding = '6px 8px'; searchToggle.style.borderRadius = '6px'; searchToggle.style.border = '1px solid rgba(15,23,42,0.08)'; searchToggle.style.background = '#fff'; searchToggle.textContent = '🔍';
                const searchBox = document.createElement('div'); searchBox.className = 'map-search-box'; searchBox.style.display = 'none'; searchBox.style.minWidth = '220px'; searchBox.style.maxWidth = '360px'; searchBox.style.background = 'white'; searchBox.style.padding = '6px'; searchBox.style.borderRadius = '8px'; searchBox.style.boxShadow = '0 4px 12px rgba(2,6,23,0.12)'; searchBox.style.zIndex = 9999;
                const input = document.createElement('input'); input.type = 'search'; input.placeholder = 'Search place or address'; input.style.width = '100%'; input.style.padding = '6px 8px'; input.style.border = '1px solid rgba(15,23,42,0.08)'; input.style.borderRadius = '6px';
                const results = document.createElement('div'); results.className = 'map-search-results'; results.style.marginTop = '6px'; results.style.maxHeight = '240px'; results.style.overflow = 'auto';
                searchBox.appendChild(input); searchBox.appendChild(results);
                searchToggle.addEventListener('click', () => { if (searchBox.style.display === 'none') { searchBox.style.display = 'block'; input.focus(); } else { searchBox.style.display = 'none'; } });
                async function doSearch(q) { results.innerHTML = ''; if (!q) return; try { const res = await fetch('https://nominatim.openstreetmap.org/search?format=json&limit=6&q=' + encodeURIComponent(q)); if (!res.ok) return; const data = await res.json(); if (!Array.isArray(data) || data.length === 0) { results.textContent = 'No results'; return; } data.forEach((place) => { const item = document.createElement('button'); item.type = 'button'; item.className = 'map-search-item'; item.style.display = 'block'; item.style.width = '100%'; item.style.textAlign = 'left'; item.style.padding = '6px 8px'; item.style.borderBottom = '1px solid rgba(15,23,42,0.04)'; item.style.cursor = 'pointer'; item.style.background = 'transparent'; item.style.border = '0'; item.textContent = place.display_name; item.addEventListener('mousedown', (ev) => ev.preventDefault()); item.addEventListener('click', (ev) => { ev.preventDefault(); ev.stopPropagation(); const lon = Number(place.lon); const lat = Number(place.lat); map.flyTo({ center: [lon, lat], zoom: 16 }); try { const tmpPopup = new maplibregl.Popup({ offset: 12 }).setText(place.display_name).setLngLat([lon, lat]).addTo(map); mapEl._allPopups = mapEl._allPopups || []; mapEl._allPopups.push(tmpPopup); } catch (e) {} searchBox.style.display = 'none'; }); results.appendChild(item); }); let idx = -1; input.addEventListener('keydown', (ev) => { const items = results.querySelectorAll('.map-search-item'); if (! items || items.length === 0) return; if (ev.key === 'ArrowDown') { ev.preventDefault(); idx = Math.min(items.length - 1, idx + 1); items[idx].focus(); } else if (ev.key === 'ArrowUp') { ev.preventDefault(); idx = Math.max(0, idx - 1); items[idx].focus(); } else if (ev.key === 'Enter') { const active = document.activeElement; if (active && active.classList.contains('map-search-item')) { ev.preventDefault(); active.click(); } } }); } catch (e) { results.textContent = 'Search failed'; } }
                let debounceTimer = null; input.addEventListener('input', (ev) => { clearTimeout(debounceTimer); debounceTimer = setTimeout(() => doSearch(input.value.trim()), 300); }); input.addEventListener('keydown', (ev) => { if (ev.key === 'Enter') { ev.preventDefault(); clearTimeout(debounceTimer); doSearch(input.value.trim()); } });
                wrapper.appendChild(searchToggle); wrapper.appendChild(searchBox);
                try { topRight.prepend(wrapper); } catch (e) { container.appendChild(wrapper); }
            } catch (e) {}
        } else { try { map = mapEl._mapInstance; } catch (e) { map = null; } }

        try {
            const containerCheck = map && map.getContainer && map.getContainer();
            if (containerCheck && !containerCheck.querySelector('.map-search-control')) {
                // add secondary search control (omitted for brevity since primary added above)
            }
        } catch (e) {}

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
                        if (!disabled) return;
                        ev.preventDefault(); ev.stopPropagation(); if (!navigator.geolocation) { alert('Geolocation not supported in this browser'); return; }
                        navigator.geolocation.getCurrentPosition((pos) => { const lon = pos.coords.longitude; const lat = pos.coords.latitude; map.flyTo({ center: [lon, lat], zoom: 15 }); }, (err) => { alert('Unable to get location: ' + (err?.message || err)); }, { enableHighAccuracy: true, timeout: 8000 });
                    });
                } catch (e) {}
            };
            attachGeoFallback(); setTimeout(attachGeoFallback, 600);
        } catch (e) {}

        const bounds = new maplibregl.LngLatBounds(); let placed = 0; let clusterMarker = null; let clusterPopup = null;
        mapEl._markersById = {}; mapEl._allMarkers = []; mapEl._allPopups = [];

        fetch(endpoint, { headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }, credentials: 'same-origin' })
            .then((response) => response.ok ? response.json() : Promise.reject(response))
            .then((payload) => {
                const lots = (payload.lots || []).filter((lot) => { const lng = Number(lot.longitude); const lat = Number(lot.latitude); return Number.isFinite(lng) && Number.isFinite(lat); });
                if (lots.length === 0) { emptyEl?.classList.remove('hidden'); return; }
                lots.forEach((lot) => bounds.extend([Number(lot.longitude), Number(lot.latitude)]));
                placed = lots.length;
                if (placed > 1) map.fitBounds(bounds, { padding: 40, duration: 0 }); else if (placed === 1) map.flyTo({ center: bounds.getCenter(), zoom: 14 });
                placeMarkers(lots, map, mapEl);
                try { document.addEventListener('slotGridUpdated', (ev) => { try { const d = ev.detail || {}; const id = String(d.id || ''); if (!id) return; if (mapEl && mapEl._markersById && mapEl._markersById[id]) { const marker = mapEl._markersById[id]; try { const el = marker.getElement(); if (el) { const dot = el.querySelector('span'); if (dot) dot.style.background = colorForAvailable(Number(d.available_spots || 0)); } } catch (e) {} try { const popup = marker.getPopup && marker.getPopup(); if (popup) popup.setHTML(buildPopupHtml(Object.assign({}, d))); } catch (e) {} } } catch (e) {} }); } catch (e) {}
                const focusId = mapEl.dataset.focusLotId; const focusLat = mapEl.dataset.focusLat; const focusLng = mapEl.dataset.focusLng;
                if (focusId && mapEl._markersById && mapEl._markersById[focusId]) { const marker = mapEl._markersById[focusId]; const lngLat = marker.getLngLat(); map.flyTo({ center: lngLat, zoom: 15 }); try { marker.togglePopup(); } catch (e) {} } else if (focusLat && focusLng) { map.flyTo({ center: [Number(focusLng), Number(focusLat)], zoom: 15 }); }
                map.on('zoomend', () => {
                    if (mapEl.dataset.persistPopup !== '1') {
                        placeMarkers(lots, map, mapEl);
                    } else {
                        const id = mapEl.dataset.selectedLotId;
                        if (id && mapEl._markersById && mapEl._markersById[id]) {
                            const marker = mapEl._markersById[id];
                            const popup = marker.getPopup && marker.getPopup();
                            if (popup) {
                                popup.setLngLat(marker.getLngLat());
                            }
                        }
                    }
                });
            })
            .catch(() => { if (emptyEl) { emptyEl.classList.remove('hidden'); emptyEl.textContent = 'Unable to load parking lots. Please refresh.'; } });
    }

    function setupForTrigger(trigger) {
        trigger.addEventListener('click', () => {
            const mapEl = trigger.parentElement?.querySelector('[data-map-container]') || (() => { let scope = trigger.parentElement; while (scope && scope !== document.body) { const c = scope.querySelector('[data-map-container]'); if (c && c !== trigger) return c; scope = scope.parentElement; } return null; })();
            const emptyEl = trigger.parentElement?.querySelector('[data-map-empty]') ?? null;
            if (!mapEl) { console.warn('[parking-map-toggle] No map container found for this trigger.'); return; }
            const showing = !mapEl.classList.contains('hidden');
            if (showing) { mapEl.classList.add('hidden'); emptyEl?.classList.add('hidden'); trigger.textContent = 'Show on map'; return; }
            mapEl.classList.remove('hidden'); trigger.textContent = 'Hide map';
            ensureInitForMapElement(mapEl, trigger);
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-toggle-map]').forEach(setupForTrigger);
        // auto-initialize any visible map containers on the page
        document.querySelectorAll('[data-map-container]').forEach((mapEl) => {
            try {
                if (mapEl.dataset.mapInitialized === '1') return;
                if (mapEl.classList.contains('hidden')) return;
                ensureInitForMapElement(mapEl, null);
            } catch (e) {}
        });
    });
}

if (typeof window !== 'undefined') { window.initParkingMaps = initParkingMaps; }

export { initParkingMaps };

// auto-run
initParkingMaps();
