<x-layout title="Parking near you">
    <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold">Parking near you</h1>
            <p class="text-sm text-slate-600 dark:text-slate-400">
                Verified lots around you, with live availability and price.
            </p>
        </div>

        <div class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
            <span class="inline-flex items-center gap-1">
                <span class="inline-block h-3 w-3 rounded-full bg-emerald-500"></span>
                Available
            </span>
            <span class="inline-flex items-center gap-1">
                <span class="inline-block h-3 w-3 rounded-full bg-amber-500"></span>
                Limited
            </span>
            <span class="inline-flex items-center gap-1">
                <span class="inline-block h-3 w-3 rounded-full bg-rose-500"></span>
                Full
            </span>
        </div>
    </div>

    <div class="overflow-hidden rounded border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div id="parking-map" class="h-[600px] w-full"></div>
    </div>

    <div id="parking-map-empty"
        class="mt-4 hidden rounded border border-dashed border-slate-300 bg-white px-4 py-12 text-center text-sm text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
        No verified parking lots are available yet.
    </div>

    <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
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
            <script>
                (function () {
                    const dataUrl = @json(route('parking-lots.map-data'));
                    const csrfToken = @json(csrf_token());

                    const map = new maplibregl.Map({
                        container: 'parking-map',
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

                    map.addControl(new maplibregl.NavigationControl());
                    map.addControl(
                        new maplibregl.GeolocateControl({
                            positionOptions: { enableHighAccuracy: true },
                            showUserHeading: true,
                        }),
                        'top-right',
                    );

                    const listEl = document.getElementById('parking-map-list');
                    const emptyEl = document.getElementById('parking-map-empty');
                    const bounds = new maplibregl.LngLatBounds();
                    let placed = 0;
                    let clusterMarker = null;
                    let clusterPopup = null;
                    const allMarkers = [];
                    const markerById = new Map();

                    function colorForAvailable(available) {
                        if (available <= 0) return '#e11d48'; // rose-600
                        if (available < 5) return '#f59e0b'; // amber-500
                        return '#10b981'; // emerald-500
                    }

                    // Pick the "best" lot from a cluster. Cheapest hourly rate wins;
                    // ties break by higher avg rating, then more reviews, then more
                    // available spots.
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

                    // Pixel distance between two LngLat pairs at the current zoom.
                    function pixelDistance(a, b) {
                        const p1 = map.project(a);
                        const p2 = map.project(b);
                        const dx = p1.x - p2.x;
                        const dy = p1.y - p2.y;
                        return Math.sqrt(dx * dx + dy * dy);
                    }

                    // Group lots that fall within `radius` pixels of an earlier lot.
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

                    function buildPopupHtml(lot) {
                        const rating = lot.avg_rating !== null
                            ? `<p class="mt-1 flex items-center gap-1 text-xs text-amber-600">
                                    <span>&#9733;</span>
                                    <span>${Number(lot.avg_rating).toFixed(1)} (${lot.review_count})</span>
                                </p>`
                            : '';
                        const availableLabel = lot.available_spots > 0
                            ? `<span class="font-medium text-emerald-700 dark:text-emerald-300">${lot.available_spots} / ${lot.total_capacity} spots</span>`
                            : `<span class="font-medium text-rose-700 dark:text-rose-300">Full</span>`;

                        return `
                            <div class="min-w-[200px]">
                                <h3 class="text-sm font-semibold">${lot.name}</h3>
                                <p class="mt-1 text-sm">৳${Number(lot.hourly_rate).toFixed(2)} / hour</p>
                                <p class="mt-1 text-xs">${availableLabel}</p>
                                ${rating}
                                <div class="mt-2 flex gap-2">
                                    <a href="${lot.show_url}" class="text-xs underline">Details</a>
                                    ${lot.available_spots > 0
                                        ? `<a href="${lot.book_url}" class="rounded bg-slate-900 px-2 py-1 text-xs font-medium text-white dark:bg-slate-100 dark:text-slate-900">Book</a>`
                                        : ''}
                                </div>
                            </div>
                        `;
                    }

                    function renderCard(lot) {
                        const card = document.createElement('a');
                        card.href = lot.show_url;
                        card.className = 'block rounded border border-slate-200 bg-white p-4 transition hover:border-slate-400 hover:shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-600';
                        const rating = lot.avg_rating !== null
                            ? `<p class="mt-1 flex items-center gap-1 text-xs text-slate-600 dark:text-slate-400"><span class="text-amber-500">&#9733;</span><span class="font-medium">${Number(lot.avg_rating).toFixed(1)}</span><span>(${lot.review_count})</span></p>`
                            : '';
                        const availability = lot.available_spots > 0
                            ? `<p class="mt-1 text-sm"><span class="font-medium">${lot.available_spots} / ${lot.total_capacity}</span> spots available</p>`
                            : `<p class="mt-1 text-sm font-medium text-rose-600">Full</p>`;
                        card.innerHTML = `
                            <h2 class="text-base font-semibold">${lot.name}</h2>
                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">৳${Number(lot.hourly_rate).toFixed(2)} / hour</p>
                            ${availability}
                            ${rating}
                        `;
                        card.addEventListener('click', (e) => {
                            if (e.target.tagName === 'A') return;
                            e.preventDefault();
                            map.flyTo({ center: [lot.longitude, lot.latitude], zoom: 15 });
                        });
                        listEl.appendChild(card);
                    }

                    const MAX_EFFECTIVE_ZOOM = 19; // OSM raster tiles are useful up to ~z19

                    function buildClusterPopupHtml(lots) {
                        const rows = lots.map((lot) => {
                            const color = colorForAvailable(lot.available_spots);
                            const rating = lot.avg_rating !== null
                                ? `<span class="inline-flex items-center gap-0.5 text-amber-600"><span>&#9733;</span><span>${Number(lot.avg_rating).toFixed(1)}</span></span>`
                                : `<span class="text-slate-400">No reviews</span>`;
                            const availability = lot.available_spots > 0
                                ? `<span class="text-emerald-700 dark:text-emerald-300">${lot.available_spots}/${lot.total_capacity} free</span>`
                                : `<span class="font-medium text-rose-600">Full</span>`;
                            return `
                                <a href="${lot.show_url}" class="flex items-start gap-2 rounded border border-slate-200 px-2 py-2 transition hover:border-slate-400 hover:bg-slate-50 dark:border-slate-700 dark:hover:border-slate-500 dark:hover:bg-slate-800">
                                    <span style="display:inline-block;width:10px;height:10px;border-radius:9999px;background:${color};box-shadow:0 0 0 2px white;flex:none;margin-top:4px;"></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-semibold text-slate-900 dark:text-slate-100">${lot.name}</span>
                                        <span class="mt-0.5 flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                                            <span class="font-medium">৳${Number(lot.hourly_rate).toFixed(0)}/h</span>
                                            ${rating}
                                            ${availability}
                                        </span>
                                    </span>
                                </a>
                            `;
                        }).join('');
                        return `
                            <div class="parking-map-cluster-popup" style="min-width: 240px; max-width: 280px;">
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">${lots.length} lots at this location</p>
                                <div class="flex max-h-56 flex-col gap-1 overflow-y-auto pr-1">${rows}</div>
                            </div>
                        `;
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
                        el.style.gap = '0.35rem';
                        el.style.padding = '0.25rem 0.5rem 0.25rem 0.35rem';
                        el.style.borderRadius = '9999px';
                        el.style.background = '#ffffff';
                        el.style.boxShadow = '0 1px 3px rgba(15,23,42,0.25)';
                        el.style.border = '1px solid rgba(15,23,42,0.1)';
                        el.style.font = '600 12px/1 ui-sans-serif, system-ui, sans-serif';
                        el.style.color = '#0f172a';
                        el.style.minWidth = opts.cluster ? '40px' : '88px';

                        const dot = document.createElement('span');
                        dot.style.cssText = `display:inline-block;width:10px;height:10px;border-radius:9999px;background:${color};box-shadow:0 0 0 2px white;flex:none;`;

                        if (opts.cluster) {
                            el.setAttribute('aria-label', `${opts.cluster} lots here — zoom in`);
                            el.title = `${opts.cluster} lots overlapping here — click to zoom in`;
                            el.style.minWidth = '40px';
                            el.style.height = '40px';
                            el.style.borderRadius = '9999px';
                            el.style.fontSize = '13px';
                            el.style.padding = '0';
                            el.style.color = '#ffffff';
                            el.style.background = '#0f172a';
                            el.style.borderColor = '#0f172a';
                            el.appendChild(dot);
                            const count = document.createElement('span');
                            count.textContent = String(opts.cluster);
                            el.appendChild(count);
                            return el;
                        }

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
                        if (clusterMarker) {
                            clusterMarker.remove();
                            clusterMarker = null;
                        }
                        if (clusterPopup) {
                            clusterPopup.remove();
                            clusterPopup = null;
                        }
                        const clusters = clusterLots(lots, 36);
                        clusters.forEach((cluster) => {
                            if (cluster.lots.length === 1) {
                                const lot = cluster.lots[0];
                                const el = makeMarkerEl(lot);
                                const popup = new maplibregl.Popup({ offset: 18 }).setHTML(buildPopupHtml(lot));
                                const marker = new maplibregl.Marker({ element: el })
                                    .setLngLat(cluster.center)
                                    .setPopup(popup)
                                    .addTo(map);
                                el.addEventListener('click', (e) => {
                                    e.stopPropagation();
                                    map.flyTo({ center: cluster.center, zoom: Math.max(map.getZoom(), 15), speed: 1.2 });
                                    if (!popup.isOpen()) marker.togglePopup();
                                });
                            } else {
                                const winner = pickClusterWinner(cluster.lots);
                                const el = makeMarkerEl(winner, { cluster: cluster.lots.length });
                                clusterMarker = new maplibregl.Marker({ element: el })
                                    .setLngLat(cluster.center)
                                    .addTo(map);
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
                                        // Already at (or above) the effective cap — show all lots instead.
                                        if (clusterPopup) clusterPopup.remove();
                                        clusterPopup = new maplibregl.Popup({ offset: 24, maxWidth: '300px' })
                                            .setLngLat(cluster.center)
                                            .setHTML(buildClusterPopupHtml(cluster.lots))
                                            .addTo(map);
                                    } else {
                                        map.flyTo({
                                            center: cluster.center,
                                            zoom: targetZoom,
                                            speed: 1.2,
                                        });
                                    }
                                });
                            }
                            cluster.lots.forEach((lot) => renderCard(lot));
                        });
                    }

                    fetch(dataUrl, {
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
                                emptyEl.classList.remove('hidden');
                                return;
                            }
                            lots.forEach((lot) => bounds.extend([Number(lot.longitude), Number(lot.latitude)]));
                            placed = lots.length;
                            if (placed > 1) map.fitBounds(bounds, { padding: 60, duration: 0 });
                            else if (placed === 1) map.flyTo({ center: bounds.getCenter(), zoom: 14 });

                            placeMarkers(lots);

                            map.on('moveend', () => placeMarkers(lots));
                            map.on('zoomend', () => placeMarkers(lots));
                        })
                        .catch(() => {
                            emptyEl.classList.remove('hidden');
                            emptyEl.textContent = 'Unable to load parking lots. Please refresh.';
                        });
                })();
            </script>
        @endpush
    @endonce
</x-layout>