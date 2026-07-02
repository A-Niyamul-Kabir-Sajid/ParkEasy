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

                function loadIntoContainer(mapEl, emptyEl) {
                    // Avoid re-instantiating MapLibre on repeated toggles.
                    if (mapEl.dataset.mapInitialized === '1') {
                        return;
                    }
                    mapEl.dataset.mapInitialized = '1';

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
                        center: [90.4125, 23.8103],
                        zoom: 12,
                    });
                    map.addControl(new maplibregl.NavigationControl());

                    const bounds = new maplibregl.LngLatBounds();
                    let placed = 0;

                    fetch(endpoint, {
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                        credentials: 'same-origin',
                    })
                        .then((response) => response.ok ? response.json() : Promise.reject(response))
                        .then((payload) => {
                            const lots = payload.lots || [];
                            if (lots.length === 0) {
                                emptyEl?.classList.remove('hidden');
                                return;
                            }
                            lots.forEach((lot) => {
                                const lng = Number(lot.longitude);
                                const lat = Number(lot.latitude);
                                if (Number.isFinite(lng) && Number.isFinite(lat)) {
                                    const el = document.createElement('div');
                                    el.style.width = '14px';
                                    el.style.height = '14px';
                                    el.style.borderRadius = '9999px';
                                    el.style.background = colorForAvailable(lot.available_spots);
                                    el.style.boxShadow = '0 0 0 2px white';

                                    const popup = new maplibregl.Popup({ offset: 14 }).setHTML(buildPopupHtml(lot));
                                    new maplibregl.Marker({ element: el })
                                        .setLngLat([lng, lat])
                                        .setPopup(popup)
                                        .addTo(map);
                                    bounds.extend([lng, lat]);
                                    placed += 1;
                                }
                            });
                            if (placed > 1) map.fitBounds(bounds, { padding: 40, duration: 0 });
                            else if (placed === 1) map.flyTo({ center: bounds.getCenter(), zoom: 14 });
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
                    });
                });
            })();
        </script>
    @endpush
@endonce

@if ($variant === 'inline')
    <button
        type="button"
        data-toggle-map
        class="rounded border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-100 dark:border-slate-700 dark:hover:bg-slate-800"
    >
        Show on map
    </button>

    <div
        data-map-container
        class="mt-4 hidden h-[420px] w-full overflow-hidden rounded border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"
    ></div>

    <div
        data-map-empty
        class="mt-4 hidden rounded border border-dashed border-slate-300 bg-white px-4 py-8 text-center text-sm text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400"
    >
        No verified parking lots are available yet.
    </div>
@endif