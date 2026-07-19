<x-layout title="{{ $lot->name }}">
    <div class="mb-4">
        <a href="{{ route('parking-lots.browse') }}" class="text-sm text-slate-600 hover:underline dark:text-slate-400">
            &larr; Back to browse
        </a>
    </div>

    <x-parking-lot-summary :lot="$lot">
        <x-slot name="details">
            <dl class="mt-6 grid gap-4 sm:grid-cols-2">
                <div class="rounded border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                    <dt class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">Hourly rate</dt>
                    <dd class="mt-1 text-lg font-semibold">৳{{ number_format((float) $lot->hourly_rate, 2) }}</dd>
                </div>
                <div class="rounded border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                    <dt class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">Latitude</dt>
                    <dd class="mt-1 text-sm font-medium">{{ $lot->latitude }}</dd>
                </div>
                <div class="rounded border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                    <dt class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">Capacity</dt>
                    <dd class="mt-1 text-sm font-medium">{{ (int) $lot->available_spots }} / {{ (int) $lot->total_capacity }}</dd>
                </div>
                <div class="rounded border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950">
                    <dt class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">Longitude</dt>
                    <dd class="mt-1 text-sm font-medium">{{ $lot->longitude }}</dd>
                </div>
            </dl>
        </x-slot>

        <x-slot name="actions">
            <div class="flex flex-wrap items-center gap-3">
                <button
                    type="button"
                    data-toggle-map
                    data-lot-latitude="{{ $lot->latitude }}"
                    data-lot-longitude="{{ $lot->longitude }}"
                    data-lot-id="{{ $lot->id }}"
                    class="rounded border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-900 hover:bg-slate-100"
                >
                    Show on map
                </button>

                @auth
                    @if (auth()->user()->isDriver())
                        @if ((int) $lot->available_spots > 0)
                            <a
                                href="{{ route('driver.bookings.create', $lot) }}"
                                class="rounded bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-slate-300"
                            >
                                Book a slot
                            </a>
                        @else
                            <span class="rounded bg-slate-200 px-4 py-2 text-sm font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                No spots available
                            </span>
                        @endif
                        <a href="{{ route('driver.bookings.index') }}" class="text-sm underline">
                            My bookings
                        </a>
                    @elseif (auth()->user()->isOwner())
                        <a href="{{ route('owner.parking-lots.bookings', $lot) }}" class="rounded bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-slate-300">
                            View bookings
                        </a>
                    @else
                        <span class="text-sm text-slate-500 dark:text-slate-400">Bookings are only available to drivers.</span>
                    @endif
                @else
                    <a
                        href="{{ route('login') }}"
                        class="rounded bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-slate-300"
                    >
                        Log in to book
                    </a>
                @endauth
            </div>
        </x-slot>
    </x-parking-lot-summary>

    <div data-map-container class="mt-4 hidden w-full overflow-hidden rounded border border-slate-200 bg-white" style="height: 420px;"></div>
    <div data-map-empty class="mt-4 hidden w-full rounded border border-dashed border-slate-300 bg-white px-4 py-8 text-center text-sm text-slate-600">No parking lots available.</div>

    {{-- Ensure parking map scripts are available even when using a custom trigger button above. Hidden instance pushes scripts. --}}
    <div class="hidden">
        <x-parking-map-toggle />
    </div>


    @php
        $spacesByIndex = $spaces->keyBy('space_index');
    @endphp

    <section class="mt-8 rounded border border-slate-800 bg-slate-950 p-4 text-slate-100">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-lg font-semibold">Parking Spaces</h2>
                
            </div>
            <div class="flex items-center gap-3 text-sm">
                <div class="flex items-center gap-2">
                    <label for="slot-grid-date-input" class="text-slate-300">Date</label>
                    <input
                        id="slot-grid-date-input"
                        name="date"
                        type="date"
                        value="{{ $selectedDate }}"
                        onchange="loadSlotGrid(this.value)"
                        class="rounded border border-slate-700 bg-slate-950 px-2 py-1 text-slate-100"
                    />
                </div>
                <div class="flex items-center gap-2">
                    <label for="slot-grid-row-count" class="text-slate-300">Rows</label>
                    <select id="slot-grid-row-count" onchange="setSlotGridRowCount(this.value)" class="rounded border border-slate-700 bg-slate-950 px-2 py-1 text-slate-100">
                        <option value="5">5</option>
                        <option value="10" selected>10</option>
                        <option value="20">20</option>
                        <option value="all">All</option>
                    </select>
                </div>
                <span id="slot-grid-loading" class="hidden text-slate-300">Loading...</span>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-3 text-xs">
            <span class="inline-flex items-center gap-1">
                <span class="inline-block h-3 w-3 rounded-sm" style="background-color: #275f46;"></span> Free
            </span>
            <span class="inline-flex items-center gap-1">
                <span class="inline-block h-3 w-3 rounded-sm bg-rose-700"></span> Booked
            </span>
            <span class="inline-flex items-center gap-1">
                <span class="inline-block h-3 w-3 rounded-sm bg-slate-700"></span> Closed / Past
            </span>
        </div>

        <div id="slot-grid-scroll-container" class="overflow-x-auto overflow-y-auto mt-4">
            <table id="slot-grid-table" class="border-separate border-spacing-0 text-sm" style="width: max-content;">
                <thead>
                    <tr>
                        <th class="sticky left-0 top-0 z-30 border-r border-slate-800 bg-slate-900 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide" style="width: 192px; min-width: 192px; border-bottom-width: 3px;">
                            Space
                        </th>
                        @foreach ($slotGrid['spaces'][0]['slots'] ?? [] as $slot)
                            <th class="sticky top-0 z-20 border-r border-slate-800 bg-slate-900 px-2 py-2 text-center text-xs font-semibold uppercase tracking-wide tabular-nums overflow-hidden" style="width: 50px; min-width: 50px; border-bottom-width: 3px;">
                                {{ \Illuminate\Support\Str::substr($slot['start'], 11, 5) }}
                            </th>
                        @endforeach
                        <th class="sticky right-0 top-0 z-30 border-slate-800 bg-slate-900 px-2 py-2 text-xs font-semibold uppercase tracking-wide" style="width: 144px; min-width: 144px; border-bottom-width: 3px;">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($slotGrid['spaces'] as $space)
                        @php
                            $spaceInfo = $spacesByIndex[$space['space_index']] ?? null;
                            $firstFree = null;
                            foreach ($space['slots'] as $slot) {
                                if ($slot['status'] === 'free') {
                                    $firstFree = $slot;
                                    break;
                                }
                            }
                        @endphp
                        <tr>
                            <td class="sticky left-0 z-10 border-r border-slate-800 bg-slate-900 px-3 py-2 text-xs font-semibold" style="width: 192px; min-width: 192px; border-bottom-width: 3px;">
                                <div>{{ $space['label'] }}</div>
                                <div class="mt-1 text-[11px] text-slate-400">
                                    Size: {{ $spaceInfo?->size ?? 'standard' }} · {{ $spaceInfo?->status?->label() ?? 'Open' }}
                                </div>
                            </td>

                            @foreach ($space['slots'] as $slot)
                                <td @class([
                                    'border-r border-slate-800 px-2 py-2 text-center text-xs tabular-nums overflow-hidden',
                                    'bg-rose-700 text-rose-50' => $slot['status'] === 'booked',
                                    'bg-slate-700 text-slate-400' => in_array($slot['status'], ['closed', 'past'], true),
                                ]) style="@if ($slot['status'] === 'free')background-color: #275f46; color: #f1f5f9;@endif width: 50px; min-width: 50px; border-bottom-width: 3px;">
                                    @if ($slot['status'] === 'booked')
                                        Booked
                                    @endif
                                </td>
                            @endforeach

                            <td class="sticky right-0 z-10 border-b border-slate-800 bg-slate-900 px-2 py-2 text-center" style="width: 144px; min-width: 144px;">
                                @if ($firstFree !== null)
                                    @auth
                                        @if (auth()->user()->isDriver())
                                            <a
                                                href="{{ route('driver.bookings.create', ['parking_lot' => $lot, 'date' => $slotGrid['date'], 'space_index' => $space['space_index'], 'start_time' => $firstFree['start'], 'end_time' => $firstFree['end']]) }}"
                                                class="inline-block rounded bg-blue-600 px-3 py-1 text-xs font-semibold text-white hover:bg-blue-700"
                                            >
                                                Book
                                            </a>
                                        @else
                                            <span class="inline-block rounded bg-slate-700 px-3 py-1 text-xs font-medium text-slate-400">
                                                Drivers only
                                            </span>
                                        @endif
                                    @else
                                        <a
                                            href="{{ route('login') }}"
                                            class="inline-block rounded bg-blue-600 px-3 py-1 text-xs font-semibold text-white hover:bg-blue-700"
                                        >
                                            Book
                                        </a>
                                    @endauth
                                @else
                                    <span class="inline-block rounded bg-slate-700 px-3 py-1 text-xs font-medium text-slate-400">
                                        Full
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @php
        $recentReviews = $lot->reviews()->with('driver')->latest()->limit(5)->get();
    @endphp

    @if ($recentReviews->isNotEmpty())
        <section class="mt-8">
            <div><h2 class="text-lg font-semibold">Recent reviews</h2></div>
            
            <ul class="mt-3 space-y-3">
                @foreach ($recentReviews as $review)
                    <li class="rounded border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-medium">{{ $review->driver?->name ?? 'Anonymous' }}</span>
                            <span class="text-amber-500" aria-label="Rating">
                                @for ($i = 1; $i <= 5; $i++)
                                    <span @class(['text-slate-300 dark:text-slate-600' => $i > $review->rating])>&#9733;</span>
                                @endfor
                            </span>
                        </div>
                        @if ($review->comment)
                            <p class="mt-2 text-sm text-slate-700 dark:text-slate-300">{{ $review->comment }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
    <script>
        let slotGridRowLimit = 10;

        function setSlotGridRowCount(value) {
            slotGridRowLimit = value === 'all' ? Infinity : Number(value);
            updateSlotGridScrollHeight();
        }

        function updateSlotGridScrollHeight() {
            const container = document.getElementById('slot-grid-scroll-container');
            const table = document.getElementById('slot-grid-table');
            if (! container || ! table) {
                return;
            }

            const firstRow = table.querySelector('tbody tr');
            const header = table.querySelector('thead');
            if (! firstRow || ! header) {
                container.style.maxHeight = 'none';
                return;
            }

            const rowHeight = firstRow.getBoundingClientRect().height;
            const headerHeight = header.getBoundingClientRect().height;
            if (slotGridRowLimit === Infinity) {
                container.style.maxHeight = 'none';
            } else {
                container.style.maxHeight = `${Math.ceil(headerHeight + rowHeight * slotGridRowLimit)}px`;
            }
        }

        async function loadSlotGrid(date) {
            const loading = document.getElementById('slot-grid-loading');
            const table = document.getElementById('slot-grid-table');

            if (! table) {
                return;
            }

            loading.classList.remove('hidden');

            try {
                const url = new URL("{{ route('driver.bookings.slots', $lot) }}", window.location.origin);
                url.searchParams.set('date', date);

                const response = await fetch(url.toString(), {
                    headers: {
                        Accept: 'application/json',
                    },
                });

                if (! response.ok) {
                    throw new Error('Failed to load availability.');
                }

                const slotGrid = await response.json();
                renderSlotGrid(slotGrid);
                updateSlotGridScrollHeight();
            } catch (error) {
                console.error(error);
                alert('Unable to load availability for the selected date.');
            } finally {
                loading.classList.add('hidden');
            }
        }

        function renderSlotGrid(slotGrid) {
            const table = document.getElementById('slot-grid-table');
            const slotGridContainer = document.getElementById('slot-grid-scroll-container');
            const thead = table.querySelector('thead');
            const tbody = table.querySelector('tbody');

            const headerRows = thead.querySelectorAll('tr');
            const firstHeader = headerRows[0];
            const secondHeader = headerRows[1];

            firstHeader.innerHTML = `
                <th class="sticky left-0 top-0 z-30 w-48 border-r border-slate-800 bg-slate-900 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide" rowspan="2" style="border-bottom-width: 3px;">
                    Space
                </th>
                <th class="sticky top-0 z-20 border-slate-800 bg-slate-900 px-2 py-2 text-center text-xs font-semibold uppercase tracking-wide" colspan="${slotGrid.spaces[0]?.slots.length ?? 0}" style="border-bottom-width: 3px;">
                    ${slotGrid.date}
                </th>
                <th class="sticky right-0 top-0 z-30 w-36 border-slate-800 bg-slate-900 px-2 py-2 text-xs font-semibold uppercase tracking-wide" rowspan="2" style="border-bottom-width: 3px;">
                    Actions
                </th>
            `;

            let slotHeaders = '';
            for (const slot of slotGrid.spaces[0]?.slots ?? []) {
                slotHeaders += `
                    <th class="sticky top-0 z-10 border-r border-slate-800 bg-slate-900 px-2 py-2 text-xs font-medium tabular-nums" style="border-bottom-width: 3px;">
                        ${slot.start.slice(11, 16)}
                    </th>
                `;
            }
            secondHeader.innerHTML = slotHeaders;

            // ensure the second header row sits below the first header row to avoid overlap
            const firstHeaderHeight = firstHeader.getBoundingClientRect().height;
            secondHeader.querySelectorAll('th').forEach(th => {
                th.style.top = `${firstHeaderHeight}px`;
                // make sure slot headers sit under the date header but above body cells
                th.style.zIndex = '20';
            });

            // enable horizontal scrolling when mouse is over the header (translate wheel vertical -> horizontal)
            const tableHead = table.querySelector('thead');
            if (tableHead && slotGridContainer && tableHead.dataset.hScrollBound !== '1') {
                tableHead.addEventListener('wheel', (event) => {
                    // only intercept vertical wheel events to convert to horizontal
                    if (Math.abs(event.deltaY) > Math.abs(event.deltaX)) {
                        event.preventDefault();
                        slotGridContainer.scrollLeft += event.deltaY > 0 ? 50 : -50;
                    }
                }, { passive: false });
                tableHead.dataset.hScrollBound = '1';
            }

            const bookingBase = `{{ route('driver.bookings.create', $lot) }}`;
            let bodyRows = '';
            for (const space of slotGrid.spaces) {
                let firstFree = null;
                for (const slot of space.slots) {
                    if (slot.status === 'free') {
                        firstFree = slot;
                        break;
                    }
                }

                let cells = '';
                for (const slot of space.slots) {
                    const classes = [
                        'border-r',
                        'border-slate-800',
                        'px-2',
                        'py-2',
                        'text-center',
                        'text-xs',
                        'tabular-nums',
                        slot.status === 'free' ? 'bg-emerald-500 text-emerald-950' : '',
                        slot.status === 'booked' ? 'bg-rose-700 text-rose-50' : '',
                        ['closed', 'past'].includes(slot.status) ? 'bg-slate-700 text-slate-400' : '',
                    ].filter(Boolean).join(' ');

                    let style = `width: 50px; min-width: 50px; border-bottom-width: 3px;`;
                    if (slot.status === 'free') {
                        style = `background-color: #275f46; color: #f1f5f9; ${style}`;
                    }

                    cells += `<td class="${classes}" style="${style}">${slot.status === 'booked' ? 'Booked' : ''}</td>`;
                }

                const action = firstFree !== null
                    ? `<a href="${bookingBase}?${new URLSearchParams({ date: slotGrid.date, space_index: space.space_index, start_time: firstFree.start, end_time: firstFree.end }).toString()}" class="inline-block rounded bg-blue-600 px-3 py-1 text-xs font-semibold text-white hover:bg-blue-700">Book</a>`
                    : '<span class="inline-block rounded bg-slate-700 px-3 py-1 text-xs font-medium text-slate-400">Full</span>';

                bodyRows += `
                    <tr>
                        <td class="sticky left-0 z-10 border-b border-slate-800 bg-slate-900 px-3 py-2 text-xs font-semibold">
                            <div>${space.label}</div>
                        </td>
                        ${cells}
                        <td class="sticky right-0 z-10 border-b border-slate-800 bg-slate-900 px-2 py-2 text-center">
                            ${action}
                        </td>
                    </tr>
                `;
            }

            tbody.innerHTML = bodyRows;
            updateSlotGridScrollHeight();
        }

        // Enable horizontal scrolling with mouse wheel and sync header
        const slotGridContainer = document.getElementById('slot-grid-scroll-container');
        if (slotGridContainer) {
            slotGridContainer.style.cursor = 'grab';

            slotGridContainer.addEventListener('wheel', (event) => {
                if (event.shiftKey || event.deltaY === 0) {
                    event.preventDefault();
                    slotGridContainer.scrollLeft += (event.deltaY || event.deltaX) > 0 ? 50 : -50;
                }
            }, { passive: false });

            // also bind wheel on the static table header so wheel over the header scrolls horizontally
            const staticTableHead = document.querySelector('#slot-grid-table thead');
            if (staticTableHead && staticTableHead.dataset.hScrollBound !== '1') {
                staticTableHead.addEventListener('wheel', (event) => {
                    if (Math.abs(event.deltaY) > Math.abs(event.deltaX)) {
                        event.preventDefault();
                        slotGridContainer.scrollLeft += event.deltaY > 0 ? 50 : -50;
                    }
                }, { passive: false });
                staticTableHead.dataset.hScrollBound = '1';
            }

            // Click-and-drag / touch panning using Pointer Events for reliability
            let isPointerDown = false;
            let pointerId = null;
            let startX = 0;
            let scrollLeftStart = 0;

            slotGridContainer.addEventListener('pointerdown', (e) => {
                if (!e.isPrimary) return;
                isPointerDown = true;
                pointerId = e.pointerId;
                slotGridContainer.setPointerCapture(pointerId);
                slotGridContainer.style.cursor = 'grabbing';
                startX = e.clientX;
                scrollLeftStart = slotGridContainer.scrollLeft;
                document.body.style.userSelect = 'none';
            });

            slotGridContainer.addEventListener('pointermove', (e) => {
                if (!isPointerDown || e.pointerId !== pointerId) return;
                const dx = e.clientX - startX;
                slotGridContainer.scrollLeft = scrollLeftStart - dx;
            });

            function endPointerDrag(e) {
                if (!isPointerDown) return;
                isPointerDown = false;
                try { slotGridContainer.releasePointerCapture(pointerId); } catch (err) {}
                pointerId = null;
                slotGridContainer.style.cursor = 'grab';
                document.body.style.userSelect = '';
            }

            slotGridContainer.addEventListener('pointerup', endPointerDrag);
            slotGridContainer.addEventListener('pointercancel', endPointerDrag);
        }

        document.addEventListener('DOMContentLoaded', () => {
            updateSlotGridScrollHeight();
            // fallback: ensure header wheel listener is attached after DOM is ready
            const sc = document.getElementById('slot-grid-scroll-container');
            const th = document.querySelector('#slot-grid-table thead');
            if (th && sc && th.dataset.hScrollBound !== '1') {
                th.addEventListener('wheel', (event) => {
                    if (Math.abs(event.deltaY) > Math.abs(event.deltaX)) {
                        event.preventDefault();
                        sc.scrollLeft += event.deltaY > 0 ? 50 : -50;
                    }
                }, { passive: false });
                th.dataset.hScrollBound = '1';
            }
        });
    </script>
</x-layout>