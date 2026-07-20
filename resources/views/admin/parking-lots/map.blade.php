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

    {{-- Legend strip: status colors + counts. Counts are populated client-side from the map endpoint. --}}
    <div
        id="parking-map-legend"
        data-map-legend
        data-endpoint="{{ route('parking-lots.map-data') }}"
        class="mb-4 flex flex-wrap items-center gap-2 sm:gap-3 rounded-xl border border-white/10 bg-[#121824]/60 px-3 py-2.5 text-xs"
    >
        <span class="text-[10px] font-bold uppercase tracking-wider text-[#9ca3af] mr-1">
            <i class="fa-solid fa-shield-halved text-[#6366f1]"></i> Verification status
        </span>

        <span class="inline-flex items-center gap-2 rounded-md border border-emerald-500/30 bg-emerald-500/10 px-2.5 py-1 font-bold text-emerald-300">
            <span class="inline-block h-2.5 w-2.5 rounded-full bg-emerald-500 ring-2 ring-emerald-300/40"></span>
            Verified
            <span data-legend-count="verified" class="ml-1 rounded bg-emerald-500/20 px-1.5 py-0.5 text-[10px] tabular-nums">…</span>
        </span>

        <span class="inline-flex items-center gap-2 rounded-md border border-amber-500/30 bg-amber-500/10 px-2.5 py-1 font-bold text-amber-300">
            <span class="inline-block h-2.5 w-2.5 rounded-full bg-amber-500 ring-2 ring-amber-300/40"></span>
            Pending review
            <span data-legend-count="pending" class="ml-1 rounded bg-amber-500/20 px-1.5 py-0.5 text-[10px] tabular-nums">…</span>
        </span>

        <span class="inline-flex items-center gap-2 rounded-md border border-rose-500/30 bg-rose-500/10 px-2.5 py-1 font-bold text-rose-300">
            <span class="inline-block h-2.5 w-2.5 rounded-full bg-rose-600 ring-2 ring-rose-300/40"></span>
            Rejected
            <span data-legend-count="rejected" class="ml-1 rounded bg-rose-500/20 px-1.5 py-0.5 text-[10px] tabular-nums">…</span>
        </span>

        <span class="ml-auto inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-[#9ca3af]">
            <i class="fa-solid fa-circle-info text-[#6366f1]"></i>
            Total <span data-legend-count="total" class="rounded bg-white/5 px-1.5 py-0.5 text-[10px] tabular-nums text-white">…</span>
        </span>
    </div>

    <div class="overflow-hidden rounded-xl border border-white/10 bg-[#121824]/50 shadow-2xl">
        <div
            id="parking-map"
            data-map-container="1"
            data-map-endpoint="{{ route('parking-lots.map-data') }}"
            data-csrf="{{ csrf_token() }}"
            data-show-verification="1"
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
        Markers and popups are color-coded by verification state so pending and rejected submissions are visible at a glance.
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

    @once
        @push('scripts')
            <script>
                (function () {
                    const legend = document.getElementById('parking-map-legend');
                    if (!legend) return;
                    const endpoint = legend.dataset.endpoint;
                    if (!endpoint) return;
                    const counts = { verified: 0, pending: 0, rejected: 0, total: 0 };

                    function paint() {
                        legend.querySelector('[data-legend-count="verified"]').textContent = counts.verified;
                        legend.querySelector('[data-legend-count="pending"]').textContent = counts.pending;
                        legend.querySelector('[data-legend-count="rejected"]').textContent = counts.rejected;
                        legend.querySelector('[data-legend-count="total"]').textContent = counts.total;
                    }

                    fetch(endpoint, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                        .then(function (res) { return res.ok ? res.json() : null; })
                        .then(function (payload) {
                            if (!payload || !Array.isArray(payload.lots)) { paint(); return; }
                            payload.lots.forEach(function (lot) {
                                counts.total += 1;
                                const s = String(lot.verification_status || '').toLowerCase();
                                if (s === 'verified' || s === 'pending' || s === 'rejected') {
                                    counts[s] += 1;
                                }
                            });
                            paint();
                        })
                        .catch(function () { paint(); });
                })();
            </script>
        @endpush
    @endonce
</x-layout>
