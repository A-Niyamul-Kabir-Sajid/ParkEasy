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

                    const listEl = document.getElementById('parking-map-list');
                    const emptyEl = document.getElementById('parking-map-empty');
                    const bounds = new maplibregl.LngLatBounds();
                    let placed = 0;

                    function colorForAvailable(available) {
                        if (available <= 0) return '#e11d48'; // rose-600
                        if (available < 5) return '#f59e0b'; // amber-500
                        return '#10b981'; // emerald-500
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

                    fetch(dataUrl, {
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                        credentials: 'same-origin',
                    })
                        .then((response) => response.ok ? response.json() : Promise.reject(response))
                        .then((payload) => {
                            const lots = payload.lots || [];
                            if (lots.length === 0) {
                                emptyEl.classList.remove('hidden');
                                return;
                            }
                            lots.forEach((lot) => {
                                const lng = Number(lot.longitude);
                                const lat = Number(lot.latitude);
                                if (Number.isFinite(lng) && Number.isFinite(lat)) {
                                    const el = document.createElement('div');
                                    el.style.width = '16px';
                                    el.style.height = '16px';
                                    el.style.borderRadius = '9999px';
                                    el.style.background = colorForAvailable(lot.available_spots);
                                    el.style.boxShadow = '0 0 0 2px white';

                                    const popup = new maplibregl.Popup({ offset: 16 }).setHTML(buildPopupHtml(lot));
                                    new maplibregl.Marker({ element: el })
                                        .setLngLat([lng, lat])
                                        .setPopup(popup)
                                        .addTo(map);

                                    bounds.extend([lng, lat]);
                                    placed += 1;
                                    renderCard(lot);
                                }
                            });
                            if (placed > 1) {
                                map.fitBounds(bounds, { padding: 60, duration: 0 });
                            } else if (placed === 1) {
                                map.flyTo({ center: bounds.getCenter(), zoom: 14 });
                            }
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