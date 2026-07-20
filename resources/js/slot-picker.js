function initSlotPicker(picker = null) {
    const root = typeof picker === 'string' ? document.querySelector(picker) : (picker || document.getElementById('slot-picker'));
    if (!root) return;

    const scrollBox = root.querySelector('#slot-picker-scroll');
    const hScroll = root.querySelector('#slot-picker-hscroll');
    const hScrollInner = root.querySelector('#slot-picker-hscroll-inner');
    const headerRow = root.querySelector('#slot-picker-header-row');
    const body = root.querySelector('#slot-picker-body');
    const dateInput = root.querySelector('#date');
    const spaceInput = root.querySelector('#space_index');
    const startInput = root.querySelector('#start_time');
    const endInput = root.querySelector('#end_time');
    const summary = root.querySelector('#selection-summary');
    const confirmBtn = root.querySelector('#confirm-booking');
    const slotUrl = root.dataset.slotUrl;

    let gridData = null;
    let selection = null;
    const prefillSpace = root.dataset.prefillSpace ? parseInt(root.dataset.prefillSpace, 10) : null;
    const prefillStart = root.dataset.prefillStart || null;
    const prefillEnd = root.dataset.prefillEnd || null;

    function formatHM(iso) { return iso.slice(11, 16); }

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
        if (!firstFree) return;
        selection = { space: space.space_index, start: firstFree.start, end: firstFree.end };
        paintSelection();
    }

    function applyPrefill() {
        if (!prefillSpace || !prefillStart || !prefillEnd) return;
        const target = gridData.spaces.find((s) => s.space_index === prefillSpace);
        if (!target) return;
        const cell = target.slots.find((s) => s.start === prefillStart && s.end === prefillEnd);
        if (!cell || cell.status !== 'free') return;
        selection = { space: prefillSpace, start: prefillStart, end: prefillEnd };
    }

    function paintSelection() {
        body.querySelectorAll('td.cell-selected, td.cell-in-range').forEach((td) => td.classList.remove('cell-selected', 'cell-in-range'));
        if (!selection) { updateForm(); return; }
        const cells = body.querySelectorAll(`td[data-space="${selection.space}"]`);
        let marking = false; let done = false;
        cells.forEach((td) => {
            if (done) return;
            if (td.dataset.start === selection.start) marking = true;
            if (marking) {
                if (td.dataset.status !== 'free') { done = true; return; }
                td.classList.add(td.dataset.start === selection.start ? 'cell-selected' : 'cell-in-range');
                if (td.dataset.end === selection.end) done = true;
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
        let dragging = false; let dragStart = null;
        body.addEventListener('mousedown', (event) => {
            const td = event.target.closest('td.time-cell');
            if (!td || td.dataset.status !== 'free') return;
            dragging = true;
            dragStart = { space: parseInt(td.dataset.space, 10), start: td.dataset.start, end: td.dataset.end };
            selection = { ...dragStart };
            paintSelection();
            event.preventDefault();
        });

        body.addEventListener('mouseover', (event) => {
            if (!dragging) return;
            const td = event.target.closest('td.time-cell');
            if (!td) return;
            const space = parseInt(td.dataset.space, 10);
            if (space !== dragStart.space) return;
            const startA = dragStart.start; const startB = td.dataset.start;
            const ordered = startA <= startB ? [startA, td.dataset.end] : [startB, dragStart.end];
            selection = { space: dragStart.space, start: ordered[0], end: ordered[1] };
            paintSelection();
        });

        document.addEventListener('mouseup', () => { dragging = false; dragStart = null; });
    }

    function attachClickSelection() {
        body.addEventListener('click', (event) => {
            const td = event.target.closest('td.time-cell');
            if (!td || td.dataset.status !== 'free') return;
            // Skip when the click was the tail of a drag — drag already painted.
            const space = parseInt(td.dataset.space, 10);
            if (selection && selection.space === space && selection.start === td.dataset.start && selection.end === td.dataset.end) {
                return;
            }
            selection = { space, start: td.dataset.start, end: td.dataset.end };
            paintSelection();
        });
    }

    function syncHorizontalScroll() {
        const table = root.querySelector('table');
        hScrollInner.style.width = table.scrollWidth + 'px';
    }

    scrollBox.addEventListener('scroll', () => { hScroll.scrollLeft = scrollBox.scrollLeft; });
    hScroll.addEventListener('scroll', () => { scrollBox.scrollLeft = hScroll.scrollLeft; });

    async function loadGrid(date) {
        body.innerHTML = '<tr><td colspan="100" class="px-3 py-12 text-center text-slate-400">Loading grid…</td></tr>';
        try {
            const res = await fetch(`${slotUrl}?date=${encodeURIComponent(date)}`, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) throw new Error('Failed to load slots');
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
    attachClickSelection();
    loadGrid(dateInput.value);
}

// auto-init if element exists
if (typeof document !== 'undefined') {
    document.addEventListener('DOMContentLoaded', () => {
        const el = document.getElementById('slot-picker');
        if (el) initSlotPicker(el);
    });
}

window.initSlotPicker = initSlotPicker;

export { initSlotPicker };
