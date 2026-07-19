<x-layout title="Book {{ $parkingLot->name }}">
    <div class="mb-4">
        <a href="{{ route('parking-lots.show', $parkingLot) }}" class="text-sm text-slate-600 hover:underline dark:text-slate-400">
            &larr; Back to {{ $parkingLot->name }}
        </a>
    </div>

    <x-parking-lot-summary :lot="$parkingLot">
        <x-slot name="details">
            <div class="mt-4 text-sm text-slate-500 dark:text-slate-400">
                <p>{{ $parkingLot->name }} &mdash; ৳{{ number_format((float) $parkingLot->hourly_rate, 2) }} per hour</p>
                <p class="mt-1">
                    {{ (int) $parkingLot->available_spots }} / {{ (int) $parkingLot->total_capacity }} spots available &middot;
                    Operating hours:
                    @if ($isOpen && $window)
                        {{ $window[0]->format('H:i') }} – {{ $window[1]->format('H:i') }}
                    @else
                        Closed today
                    @endif
                </p>
            </div>
        </x-slot>

        <x-slot name="actions">
            <div class="mt-4 flex flex-wrap items-center gap-3 text-sm">
                <a href="{{ route('parking-lots.show', $parkingLot) }}" class="text-sm text-slate-600 hover:underline dark:text-slate-400">
                    Cancel
                </a>
            </div>
        </x-slot>
    </x-parking-lot-summary>

    <form method="POST" action="{{ route('driver.bookings.store', $parkingLot) }}" id="booking-form" class="mt-6 space-y-4">
            @csrf

            <div class="flex flex-wrap items-end gap-4">
                <div>
                    <label for="date" class="block text-sm font-medium">Date</label>
                    <input
                        type="date"
                        id="date"
                        name="date"
                        value="{{ old('date', $defaultDate) }}"
                        min="{{ $defaultDate }}"
                        required
                        class="mt-1 rounded border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
                    >
                    @error('date')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>
                <div class="text-xs text-slate-500 dark:text-slate-400">
                    <p>Click any green cell to start, then drag to select a range.</p>
                    <p>Or click the <span class="font-semibold text-blue-500">Book</span> button on a free row.</p>
                </div>
            </div>

            <div id="slot-picker" data-lot-id="{{ $parkingLot->id }}" data-slot-url="{{ route('driver.bookings.slots', $parkingLot) }}" data-store-url="{{ route('driver.bookings.store', $parkingLot) }}" @if (! empty($prefill['space_index'])) data-prefill-space="{{ (int) $prefill['space_index'] }}" data-prefill-start="{{ $prefill['start_time'] }}" data-prefill-end="{{ $prefill['end_time'] }}" @endif class="overflow-hidden rounded border border-slate-800 bg-slate-950 text-slate-100">
                <div id="slot-picker-scroll" class="max-h-[420px] overflow-y-auto">
                    <table class="w-full border-separate border-spacing-0 text-sm">
                        <thead id="slot-picker-head" class="sticky top-0 z-20 bg-slate-900">
                            <tr id="slot-picker-header-row">
                                <th class="sticky left-0 z-30 w-32 border-b border-slate-800 bg-slate-900 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide">
                                    Space
                                </th>
                            </tr>
                        </thead>
                        <tbody id="slot-picker-body">
                            <tr>
                                <td colspan="2" class="px-3 py-12 text-center text-slate-400">Loading grid…</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div id="slot-picker-hscroll" class="overflow-x-auto border-t border-slate-800">
                    <div id="slot-picker-hscroll-inner" class="h-2"></div>
                </div>
                <div id="slot-picker-legend" class="flex flex-wrap items-center gap-3 border-t border-slate-800 px-3 py-2 text-xs">
                    <span class="inline-flex items-center gap-1">
                        <span class="inline-block h-3 w-3 rounded-sm bg-emerald-500"></span> Free
                    </span>
                    <span class="inline-flex items-center gap-1">
                        <span class="inline-block h-3 w-3 rounded-sm bg-rose-700"></span> Booked
                    </span>
                    <span class="inline-flex items-center gap-1">
                        <span class="inline-block h-3 w-3 rounded-sm bg-blue-500"></span> Selected
                    </span>
                    <span class="inline-flex items-center gap-1">
                        <span class="inline-block h-3 w-3 rounded-sm bg-slate-700"></span> Closed / Past
                    </span>
                </div>
            </div>

            <input type="hidden" name="space_index" id="space_index" value="{{ old('space_index', $prefill['space_index']) }}">
            <input type="hidden" name="start_time" id="start_time" value="{{ old('start_time', $prefill['start_time']) }}">
            <input type="hidden" name="end_time" id="end_time" value="{{ old('end_time', $prefill['end_time']) }}">

            @error('space_index')
                <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror
            @error('start_time')
                <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror
            @error('end_time')
                <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror

            <div id="selection-summary" class="rounded border border-slate-300 bg-slate-50 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800">
                <span class="text-slate-500 dark:text-slate-400">No slot selected.</span>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" id="confirm-booking" disabled
                        class="rounded bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 disabled:cursor-not-allowed disabled:bg-slate-500 dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-slate-300">
                    Confirm booking
                </button>
                <a href="{{ route('parking-lots.show', $parkingLot) }}" class="text-sm text-slate-600 underline dark:text-slate-400">
                    Cancel
                </a>
            </div>
        </form>
    </div>

    <style>
        #slot-picker table { table-layout: fixed; }
        #slot-picker th,
        #slot-picker td {
            min-width: 56px;
            text-align: center;
            border-right: 1px solid rgb(30 41 59);
            border-bottom: 1px solid rgb(30 41 59);
        }
        #slot-picker th.time-col,
        #slot-picker td.time-cell {
            min-width: 64px;
            padding: 6px 4px;
            font-variant-numeric: tabular-nums;
            background-color: rgb(2 6 23);
            color: rgb(203 213 225);
        }
        #slot-picker tbody tr:hover td.space-label { color: white; }
        #slot-picker td.space-label {
            text-align: left;
            padding: 6px 12px;
            background-color: rgb(15 23 42);
            font-weight: 600;
            color: rgb(226 232 240);
        }
        #slot-picker td.cell-free { background-color: rgb(16 185 129); color: rgb(6 23 18); cursor: pointer; }
        #slot-picker td.cell-free:hover { background-color: rgb(5 150 105); }
        #slot-picker td.cell-booked { background-color: rgb(159 18 57); color: rgb(255 228 230); cursor: not-allowed; }
        #slot-picker td.cell-closed, #slot-picker td.cell-past { background-color: rgb(51 65 85); color: rgb(148 163 184); cursor: not-allowed; }
        #slot-picker td.cell-selected { background-color: rgb(59 130 246); color: white; }
        #slot-picker td.cell-in-range { background-color: rgb(30 64 175); color: white; }
        #slot-picker button.row-book {
            width: 100%;
            background-color: rgb(37 99 235);
            color: white;
            padding: 4px 6px;
            border-radius: 4px;
            font-weight: 600;
            font-size: 12px;
            cursor: pointer;
        }
        #slot-picker button.row-book:hover { background-color: rgb(29 78 216); }
        #slot-picker button.row-book:disabled { background-color: rgb(51 65 85); cursor: not-allowed; }
        #slot-picker td.action-col { background-color: rgb(15 23 42); padding: 4px; }
    </style>

    <script>
        (function () {
            const picker = document.getElementById('slot-picker');
            const scrollBox = document.getElementById('slot-picker-scroll');
            const hScroll = document.getElementById('slot-picker-hscroll');
            const hScrollInner = document.getElementById('slot-picker-hscroll-inner');
            const headerRow = document.getElementById('slot-picker-header-row');
            const body = document.getElementById('slot-picker-body');
            const dateInput = document.getElementById('date');
            const spaceInput = document.getElementById('space_index');
            const startInput = document.getElementById('start_time');
            const endInput = document.getElementById('end_time');
            const summary = document.getElementById('selection-summary');
            const confirmBtn = document.getElementById('confirm-booking');
            const slotUrl = picker.dataset.slotUrl;
            const storeUrl = picker.dataset.storeUrl;
            const slotMinutes = parseInt(picker.dataset.slotMinutes || '15', 10);

            let gridData = null;
            let selection = null;
            const prefillSpace = picker.dataset.prefillSpace ? parseInt(picker.dataset.prefillSpace, 10) : null;
            const prefillStart = picker.dataset.prefillStart || null;
            const prefillEnd = picker.dataset.prefillEnd || null;

            function formatHM(iso) {
                return iso.slice(11, 16);
            }

            function renderHeader(slots) {
                headerRow.innerHTML = '';
                const corner = document.createElement('th');
                corner.className = 'sticky left-0 z-30 w-32 border-b border-slate-800 bg-slate-900 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide';
                corner.textContent = 'Space';
                headerRow.appendChild(corner);

                slots.forEach((slot) => {
                    const th = document.createElement('th');
                    th.className = 'time-col border-b border-slate-800 px-2 py-2 text-xs font-medium';
                    th.textContent = formatHM(slot.start);
                    headerRow.appendChild(th);
                });

                const actionTh = document.createElement('th');
                actionTh.className = 'time-col sticky right-0 z-30 w-28 border-b border-slate-800 bg-slate-900 px-2 py-2 text-xs font-semibold uppercase tracking-wide';
                actionTh.textContent = 'Action';
                headerRow.appendChild(actionTh);
            }

            function renderBody(spaces) {
                body.innerHTML = '';

                if (!gridData.is_open) {
                    const tr = document.createElement('tr');
                    const td = document.createElement('td');
                    td.colSpan = 100;
                    td.className = 'px-3 py-12 text-center text-slate-400';
                    td.textContent = 'This lot is closed on the selected date.';
                    tr.appendChild(td);
                    body.appendChild(tr);
                    return;
                }

                spaces.forEach((space) => {
                    const tr = document.createElement('tr');
                    tr.dataset.spaceIndex = String(space.space_index);

                    const labelTd = document.createElement('td');
                    labelTd.className = 'space-label sticky left-0 z-10 border-b border-slate-800';
                    labelTd.textContent = space.label;
                    tr.appendChild(labelTd);

                    space.slots.forEach((slot) => {
                        const td = document.createElement('td');
                        td.className = 'time-cell cell-' + slot.status;
                        td.dataset.start = slot.start;
                        td.dataset.end = slot.end;
                        td.dataset.status = slot.status;
                        td.dataset.space = String(space.space_index);
                        td.textContent = slot.status === 'booked' ? 'Booked' : '';
                        tr.appendChild(td);
                    });

                    const actionTd = document.createElement('td');
                    actionTd.className = 'action-col sticky right-0 z-10 border-b border-slate-800';
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'row-book';
                    btn.textContent = 'Book';
                    btn.addEventListener('click', () => selectFirstFreeSlot(space));
                    actionTd.appendChild(btn);
                    tr.appendChild(actionTd);

                    body.appendChild(tr);
                });
            }

            function selectFirstFreeSlot(space) {
                const firstFree = space.slots.find((s) => s.status === 'free');
                if (!firstFree) {
                    return;
                }
                selection = {
                    space: space.space_index,
                    start: firstFree.start,
                    end: firstFree.end,
                };
                paintSelection();
            }

            function applyPrefill() {
                if (!prefillSpace || !prefillStart || !prefillEnd) {
                    return;
                }
                const target = gridData.spaces.find((s) => s.space_index === prefillSpace);
                if (!target) {
                    return;
                }
                const cell = target.slots.find((s) => s.start === prefillStart && s.end === prefillEnd);
                if (!cell || cell.status !== 'free') {
                    return;
                }
                selection = {
                    space: prefillSpace,
                    start: prefillStart,
                    end: prefillEnd,
                };
            }

            function paintSelection() {
                body.querySelectorAll('td.cell-selected, td.cell-in-range').forEach((td) => {
                    td.classList.remove('cell-selected', 'cell-in-range');
                });

                if (!selection) {
                    updateForm();
                    return;
                }

                const cells = body.querySelectorAll(`td[data-space="${selection.space}"]`);
                let marking = false;
                let done = false;
                cells.forEach((td) => {
                    if (done) {
                        return;
                    }
                    if (td.dataset.start === selection.start) {
                        marking = true;
                    }
                    if (marking) {
                        if (td.dataset.status !== 'free') {
                            done = true;
                            return;
                        }
                        td.classList.add(td.dataset.start === selection.start ? 'cell-selected' : 'cell-in-range');
                        if (td.dataset.end === selection.end) {
                            done = true;
                        }
                    }
                });

                updateForm();
            }

            function updateForm() {
                if (!selection) {
                    spaceInput.value = '';
                    startInput.value = '';
                    endInput.value = '';
                    summary.innerHTML = '<span class="text-slate-500 dark:text-slate-400">No slot selected.</span>';
                    confirmBtn.disabled = true;
                    return;
                }

                spaceInput.value = String(selection.space);
                startInput.value = selection.start;
                endInput.value = selection.end;
                const label = gridData.spaces.find((s) => s.space_index === selection.space)?.label ?? ('#' + selection.space);
                const startHM = formatHM(selection.start);
                const endHM = formatHM(selection.end);
                summary.innerHTML = `<strong>${label}</strong> &middot; ${startHM} – ${endHM} on ${selection.start.slice(0, 10)}`;
                confirmBtn.disabled = false;
            }

            function attachDragSelection() {
                let dragging = false;
                let dragStart = null;

                body.addEventListener('mousedown', (event) => {
                    const td = event.target.closest('td.time-cell');
                    if (!td || td.dataset.status !== 'free') {
                        return;
                    }
                    dragging = true;
                    dragStart = {
                        space: parseInt(td.dataset.space, 10),
                        start: td.dataset.start,
                        end: td.dataset.end,
                    };
                    selection = { ...dragStart };
                    paintSelection();
                    event.preventDefault();
                });

                body.addEventListener('mouseover', (event) => {
                    if (!dragging) {
                        return;
                    }
                    const td = event.target.closest('td.time-cell');
                    if (!td) {
                        return;
                    }
                    const space = parseInt(td.dataset.space, 10);
                    if (space !== dragStart.space) {
                        return;
                    }
                    const startA = dragStart.start;
                    const startB = td.dataset.start;
                    const ordered = startA <= startB ? [startA, td.dataset.end] : [startB, dragStart.end];
                    selection = {
                        space: dragStart.space,
                        start: ordered[0],
                        end: ordered[1],
                    };
                    paintSelection();
                });

                document.addEventListener('mouseup', () => {
                    dragging = false;
                    dragStart = null;
                });
            }

            function syncHorizontalScroll() {
                const table = picker.querySelector('table');
                hScrollInner.style.width = table.scrollWidth + 'px';
            }

            scrollBox.addEventListener('scroll', () => {
                hScroll.scrollLeft = scrollBox.scrollLeft;
            });
            hScroll.addEventListener('scroll', () => {
                scrollBox.scrollLeft = hScroll.scrollLeft;
            });

            async function loadGrid(date) {
                body.innerHTML = '<tr><td colspan="100" class="px-3 py-12 text-center text-slate-400">Loading grid…</td></tr>';
                try {
                    const res = await fetch(`${slotUrl}?date=${encodeURIComponent(date)}`, {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin',
                    });
                    if (!res.ok) {
                        throw new Error('Failed to load slots');
                    }
                    gridData = await res.json();
                    if (!gridData.is_open || gridData.spaces.length === 0) {
                        renderHeader([{ start: '09:00', end: '09:15' }]);
                        renderBody([]);
                        syncHorizontalScroll();
                        return;
                    }
                    const slots = gridData.spaces[0].slots;
                    renderHeader(slots);
                    renderBody(gridData.spaces);
                    applyPrefill();
                    syncHorizontalScroll();
                    paintSelection();
                } catch (err) {
                    body.innerHTML = `<tr><td colspan="100" class="px-3 py-12 text-center text-rose-400">${err.message}</td></tr>`;
                }
            }

            dateInput.addEventListener('change', () => loadGrid(dateInput.value));
            window.addEventListener('resize', syncHorizontalScroll);

            attachDragSelection();
            loadGrid(dateInput.value);
        })();
    </script>
</x-layout>