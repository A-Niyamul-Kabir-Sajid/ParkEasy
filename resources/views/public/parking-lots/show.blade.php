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
                <x-parking-map-toggle />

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
                    <a
                        href="{{ route('register') }}"
                        class="rounded border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-100 dark:border-slate-700 dark:hover:bg-slate-800"
                    >
                        Sign up
                    </a>
                @endauth
            </div>
        </x-slot>
    </x-parking-lot-summary>

    <!-- Parking Spaces Table -->
    <section class="mt-8 rounded border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <h2 class="text-lg font-semibold">Parking Spaces</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b-2 border-slate-300 dark:border-slate-700">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-slate-900 dark:text-slate-100">Space #</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-900 dark:text-slate-100">Size</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-900 dark:text-slate-100">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lot->spaces as $space)
                        <tr class="border-b border-slate-200 dark:border-slate-800">
                            <td class="px-4 py-3 text-slate-900 dark:text-slate-100">
                                Space {{ $space->space_index }}
                            </td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-400">
                                <span class="inline-block rounded bg-slate-100 px-3 py-1 text-xs font-medium capitalize dark:bg-slate-800">
                                    {{ $space->size }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span @class([
                                    'inline-block rounded px-3 py-1 text-xs font-medium',
                                    'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-100' => $space->status === \App\Enums\ParkingSpaceStatus::Open,
                                    'bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-100' => $space->status === \App\Enums\ParkingSpaceStatus::Maintenance,
                                ])>
                                    {{ $space->status?->label() ?? 'Unknown' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-8 text-center text-slate-600 dark:text-slate-400">
                                No parking spaces available
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @auth
        @if (auth()->user()->isDriver() && $slotGrid !== null)
            @php
                $spacesByIndex = $spaces->keyBy('space_index');
            @endphp

            <section class="mt-8 rounded border border-slate-800 bg-slate-950 p-4 text-slate-100">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-semibold">Availability</h2>
                        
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
                        <span class="inline-block h-3 w-3 rounded-sm bg-emerald-500"></span> Free
                    </span>
                    <span class="inline-flex items-center gap-1">
                        <span class="inline-block h-3 w-3 rounded-sm bg-rose-700"></span> Booked
                    </span>
                    <span class="inline-flex items-center gap-1">
                        <span class="inline-block h-3 w-3 rounded-sm bg-slate-700"></span> Closed / Past
                    </span>
                </div>

                <div id="slot-grid-scroll-container" class="overflow-x-auto overflow-y-auto mt-4" style="max-height: none;">
                    <table id="slot-grid-table" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr>
                                <th class="sticky left-0 top-0 z-20 w-48 border-b border-slate-800 bg-slate-900 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide">
                                    Space
                                </th>
                                @foreach ($slotGrid['spaces'][0]['slots'] ?? [] as $slot)
                                    <th class="sticky top-0 z-20 border-b border-slate-800 bg-slate-900 px-2 py-2 text-center text-xs font-semibold uppercase tracking-wide tabular-nums">
                                        {{ \Illuminate\Support\Str::substr($slot['start'], 11, 5) }}
                                    </th>
                                @endforeach
                                <th class="sticky right-0 top-0 z-20 w-36 border-b border-slate-800 bg-slate-900 px-2 py-2 text-xs font-semibold uppercase tracking-wide">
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
                                    <td class="sticky left-0 z-10 border-b border-slate-800 bg-slate-900 px-3 py-2 text-xs font-semibold">
                                        <div>{{ $space['label'] }}</div>
                                        <div class="mt-1 text-[11px] text-slate-400">
                                            Size: {{ $spaceInfo?->size ?? 'standard' }} · {{ $spaceInfo?->status?->label() ?? 'Open' }}
                                        </div>
                                    </td>

                                    @foreach ($space['slots'] as $slot)
                                        <td @class([
                                            'border-b border-slate-800 px-2 py-2 text-center text-xs tabular-nums',
                                            'bg-emerald-500 text-emerald-950' => $slot['status'] === 'free',
                                            'bg-rose-700 text-rose-50' => $slot['status'] === 'booked',
                                            'bg-slate-700 text-slate-400' => in_array($slot['status'], ['closed', 'past'], true),
                                        ])>
                                            @if ($slot['status'] === 'booked')
                                                Booked
                                            @endif
                                        </td>
                                    @endforeach

                                    <td class="sticky right-0 z-10 border-b border-slate-800 bg-slate-900 px-2 py-2 text-center">
                                        @if ($firstFree !== null)
                                            <a
                                                href="{{ route('driver.bookings.create', ['parking_lot' => $lot, 'date' => $slotGrid['date'], 'space_index' => $space['space_index'], 'start_time' => $firstFree['start'], 'end_time' => $firstFree['end']]) }}"
                                                class="inline-block rounded bg-blue-600 px-3 py-1 text-xs font-semibold text-white hover:bg-blue-700"
                                            >
                                                Book
                                            </a>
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
        @endif
    @endauth

    @php
        $recentReviews = $lot->reviews()->with('driver')->latest()->limit(5)->get();
    @endphp

    @if ($recentReviews->isNotEmpty())
        <section class="mt-8">
            <h2 class="text-lg font-semibold">Recent reviews</h2>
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
            const thead = table.querySelector('thead');
            const tbody = table.querySelector('tbody');

            const headerRows = thead.querySelectorAll('tr');
            const firstHeader = headerRows[0];
            const secondHeader = headerRows[1];

            firstHeader.innerHTML = `
                <th class="sticky left-0 top-0 z-20 w-48 border-b border-slate-800 bg-slate-900 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide" rowspan="2">
                    Space
                </th>
                <th class="sticky top-0 z-20 border-b border-slate-800 bg-slate-900 px-2 py-2 text-center text-xs font-semibold uppercase tracking-wide" colspan="${slotGrid.spaces[0]?.slots.length ?? 0}">
                    ${slotGrid.date}
                </th>
                <th class="sticky right-0 top-0 z-20 w-36 border-b border-slate-800 bg-slate-900 px-2 py-2 text-xs font-semibold uppercase tracking-wide" rowspan="2">
                    Actions
                </th>
            `;

            let slotHeaders = '';
            for (const slot of slotGrid.spaces[0]?.slots ?? []) {
                slotHeaders += `
                    <th class="sticky top-0 z-10 border-b border-slate-800 bg-slate-900 px-2 py-2 text-xs font-medium tabular-nums">
                        ${slot.start.slice(11, 16)}
                    </th>
                `;
            }
            secondHeader.innerHTML = slotHeaders;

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
                        'border-b',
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

                    cells += `<td class="${classes}">${slot.status === 'booked' ? 'Booked' : ''}</td>`;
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

        document.addEventListener('DOMContentLoaded', updateSlotGridScrollHeight);
    </script>
</x-layout>