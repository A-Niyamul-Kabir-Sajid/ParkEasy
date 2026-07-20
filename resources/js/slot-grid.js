import { fetchJson, csrfToken, debounce, escapeHtml } from './ajax-utils';

function initSlotGrid() {
    if (typeof document === 'undefined') return;
    const container = document.getElementById('slot-grid-scroll-container');
    if (!container) return;

    const table = document.getElementById('slot-grid-table');
    const loadingEl = document.getElementById('slot-grid-loading');
    const dateInput = document.getElementById('slot-grid-date-input');
    const prevBtn = document.getElementById('slot-grid-prev');
    const nextBtn = document.getElementById('slot-grid-next');
    const pageDisplay = document.getElementById('slot-grid-page-display');

    let slotGridCache = null;
    let currentPage = 1;
    let pageSize = 10;
    let autoRefreshIntervalId = null;
    const AUTO_REFRESH_MS = 30000;

    const endpoint = container?.dataset.slotEndpoint || (document.querySelector('meta[name="slot-endpoint"]')?.getAttribute('content'));
    const rowCountInput = document.getElementById('slot-grid-row-count');
    const bookingButton = document.getElementById('slot-grid-book-button');

    function bindBookingButtonNavigation(button) {
        if (!button) return;
        button.addEventListener('click', () => {
            if (button.disabled) return;
            const createUrl = button.dataset.createUrl;
            if (!createUrl) return;
            const url = new URL(createUrl, window.location.origin);
            if (button.dataset.date) url.searchParams.set('date', button.dataset.date);
            if (button.dataset.spaceIndex) url.searchParams.set('space_index', button.dataset.spaceIndex);
            if (button.dataset.start) url.searchParams.set('start_time', button.dataset.start);
            if (button.dataset.end) url.searchParams.set('end_time', button.dataset.end);
            window.location.href = url.toString();
        });
    }

    bindBookingButtonNavigation(bookingButton);

    function setSlotGridRowCount(value) {
        if (value === 'all') {
            pageSize = Infinity;
        } else {
            pageSize = Math.max(1, Number(value) || 10);
        }
        currentPage = 1;
        if (rowCountInput) {
            rowCountInput.value = value === 'all' ? 'all' : String(pageSize);
        }
        if (slotGridCache) {
            renderSlotGridPaged(slotGridCache, currentPage, pageSize);
        }
        updateSlotGridScrollHeight();
    }

    if (typeof window !== 'undefined') {
        window.setSlotGridRowCount = setSlotGridRowCount;
    }

    rowCountInput?.addEventListener('change', (event) => setSlotGridRowCount(event.target.value));

    function updateSlotGridScrollHeight() {
        const firstRow = table.querySelector('tbody tr');
        const header = table.querySelector('thead');
        if (!firstRow || !header) { container.style.maxHeight = 'none'; return; }
        const rowHeight = firstRow.getBoundingClientRect().height;
        const headerHeight = header.getBoundingClientRect().height;
        if (pageSize === Infinity) container.style.maxHeight = 'none'; else container.style.maxHeight = `${Math.ceil(headerHeight + rowHeight * pageSize)}px`;
    }

    function renderSlotGrid(slotGrid) {
        if (!slotGrid || !table) return;
        const thead = table.querySelector('thead');
        const tbody = table.querySelector('tbody');

        const firstHeader = thead.querySelectorAll('tr')[0];
        const secondHeader = thead.querySelectorAll('tr')[1] || document.createElement('tr');

        firstHeader.innerHTML = `
            <th class="sticky left-0 top-0 z-30 w-48 border-r border-slate-800 bg-slate-900 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide" rowspan="2" style="border-bottom-width: 3px;">
                Space
            </th>
            <th class="sticky top-0 z-20 border-slate-800 bg-slate-900 px-2 py-2 text-center text-xs font-semibold uppercase tracking-wide" colspan="${slotGrid.spaces[0]?.slots.length ?? 0}" style="border-bottom-width: 3px;">
                ${slotGrid.date}
            </th>
        `;

        let slotHeaders = '';
        for (const slot of slotGrid.spaces[0]?.slots ?? []) {
            slotHeaders += `<th class="sticky top-0 z-10 border-r border-slate-800 bg-slate-900 px-2 py-2 text-xs font-medium tabular-nums" style="border-bottom-width: 3px;">${slot.start.slice(11,16)}</th>`;
        }
        secondHeader.innerHTML = slotHeaders;
        if (!thead.querySelector('tr:nth-child(2)')) thead.appendChild(secondHeader);

        // style fixation for overlapping header
        const firstHeaderHeight = firstHeader.getBoundingClientRect().height;
        secondHeader.querySelectorAll('th').forEach(th => { th.style.top = `${firstHeaderHeight}px`; th.style.zIndex = '20'; });

        // render rows
        let bodyRows = '';
        for (const space of slotGrid.spaces) {
            let cells = '';
            for (const slot of space.slots) {
                const classes = ['border-r','border-slate-800','px-2','py-2','text-center','text-xs','tabular-nums'];
                if (slot.status === 'free') classes.push('bg-emerald-500','text-emerald-950');
                if (slot.status === 'booked') classes.push('bg-rose-700','text-rose-50');
                if (['closed','past'].includes(slot.status)) classes.push('bg-slate-700','text-slate-400');
                const style = slot.status === 'free' ? 'background-color: #275f46; color: #f1f5f9; width: 50px; min-width: 50px; border-bottom-width: 3px;' : 'width: 50px; min-width: 50px; border-bottom-width: 3px;';
                cells += `<td class="${classes.join(' ')}" style="${style}">${slot.status === 'booked' ? 'Booked' : ''}</td>`;
            }
            bodyRows += `<tr><td class="sticky left-0 z-10 border-b border-slate-800 bg-slate-900 px-3 py-2 text-xs font-semibold">${escapeHtml(space.label)}</td>${cells}</tr>`;
        }
        tbody.innerHTML = bodyRows;
        updateSlotGridScrollHeight();
        refreshGlobalBookingButton(slotGrid);
    }

    function refreshGlobalBookingButton(slotGrid) {
        const button = document.getElementById('slot-grid-book-button');
        if (!button) return;

        let firstFree = null;
        let spaceIndex = null;
        for (const space of slotGrid.spaces) {
            for (const slot of space.slots) {
                if (slot.status === 'free') {
                    firstFree = slot;
                    spaceIndex = space.space_index;
                    break;
                }
            }
            if (firstFree) break;
        }

        button.dataset.date = slotGrid.date;

        if (!firstFree) {
            button.disabled = true;
            button.textContent = 'No available slots';
            button.dataset.spaceIndex = '';
            button.dataset.start = '';
            button.dataset.end = '';
            return;
        }

        button.disabled = false;
        button.dataset.spaceIndex = String(spaceIndex);
        button.dataset.start = firstFree.start;
        button.dataset.end = firstFree.end;
        button.textContent = 'Book first available slot';
    }

    function renderSlotGridPaged(fullSlotGrid, page, pageSize) {
        if (!fullSlotGrid) return;
        if (pageSize === Infinity) { renderSlotGrid(fullSlotGrid); updatePager(fullSlotGrid, 1); return; }
        const total = fullSlotGrid.spaces.length || 0;
        const totalPages = Math.max(1, Math.ceil(total / pageSize));
        page = Math.min(Math.max(1, page), totalPages);
        const start = (page - 1) * pageSize;
        const end = start + pageSize;
        const paged = Object.assign({}, fullSlotGrid, { spaces: fullSlotGrid.spaces.slice(start, end) });
        renderSlotGrid(paged);
        updatePager(fullSlotGrid, page);
    }

    function updatePager(fullSlotGrid, page) {
        if (!pageDisplay) return;
        if (pageSize === Infinity) { pageDisplay.textContent = '1/1'; return; }
        const total = fullSlotGrid.spaces.length || 0;
        const totalPages = Math.max(1, Math.ceil(total / pageSize));
        pageDisplay.textContent = `${page} / ${totalPages}`;
        prevBtn && (prevBtn.disabled = page <= 1);
        nextBtn && (nextBtn.disabled = page >= totalPages);
    }

    async function loadSlotGrid(date) {
        if (!endpoint) return;
        loadingEl && loadingEl.classList.remove('hidden');
        try {
            const url = new URL(endpoint, window.location.origin);
            if (date) url.searchParams.set('date', date);
            const res = await fetch(url.toString(), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) throw new Error('Failed to load availability');
            const slotGrid = await res.json();
            slotGridCache = slotGrid;
            currentPage = 1;
            renderSlotGridPaged(slotGridCache, currentPage, pageSize);
            // compute available count
            try {
                const spaces = slotGrid.spaces || [];
                let availableCount = 0;
                for (const s of spaces) if (s.slots && s.slots.some(sl => sl.status === 'free')) availableCount++;
                const availEl = document.getElementById('lot-available-spots');
                if (availEl) availEl.textContent = `${availableCount} / ${window.__parkingLotInfo?.total_capacity ?? ''}`;
                if (window.__parkingLotInfo) { window.__parkingLotInfo.available_spots = availableCount; document.dispatchEvent(new CustomEvent('slotGridUpdated', { detail: window.__parkingLotInfo })); }
            } catch (e) {}
        } catch (e) {
            console.error(e); alert('Unable to load availability for the selected date.');
        } finally { loadingEl && loadingEl.classList.add('hidden'); }
    }

    // wheel header -> horizontal scroll
    (function bindHeaderWheel() {
        const tableHead = table.querySelector('thead');
        if (!tableHead) return;
        if (tableHead.dataset.hScrollBound === '1') return;
        tableHead.addEventListener('wheel', (ev) => {
            if (Math.abs(ev.deltaY) > Math.abs(ev.deltaX)) { ev.preventDefault(); container.scrollLeft += ev.deltaY > 0 ? 50 : -50; }
        }, { passive: false });
        tableHead.dataset.hScrollBound = '1';
    })();

    // pointer drag
    (function bindDrag() {
        let isPointerDown = false, pointerId = null, startX = 0, scrollLeftStart = 0;
        container.addEventListener('pointerdown', (e) => { if (!e.isPrimary) return; isPointerDown = true; pointerId = e.pointerId; container.setPointerCapture(pointerId); container.style.cursor = 'grabbing'; startX = e.clientX; scrollLeftStart = container.scrollLeft; document.body.style.userSelect = 'none'; });
        container.addEventListener('pointermove', (e) => { if (!isPointerDown || e.pointerId !== pointerId) return; const dx = e.clientX - startX; container.scrollLeft = scrollLeftStart - dx; });
        const end = () => { if (!isPointerDown) return; isPointerDown = false; try { container.releasePointerCapture(pointerId); } catch {} pointerId = null; container.style.cursor = 'grab'; document.body.style.userSelect = ''; };
        container.addEventListener('pointerup', end); container.addEventListener('pointercancel', end);
    })();

    // Pager / controls
    prevBtn && prevBtn.addEventListener('click', () => { if (currentPage > 1) { currentPage--; renderSlotGridPaged(slotGridCache, currentPage, pageSize); } });
    nextBtn && nextBtn.addEventListener('click', () => { if (slotGridCache) { const totalPages = Math.max(1, Math.ceil((slotGridCache.spaces.length||0)/pageSize)); if (currentPage < totalPages) { currentPage++; renderSlotGridPaged(slotGridCache, currentPage, pageSize); } } });
    dateInput && dateInput.addEventListener('change', debounce((e) => loadSlotGrid(e.target.value), 150));

    // delegated booking modal + AJAX booking
    (function bookingModalDelegation() {
        const modal = document.getElementById('booking-modal');
        const details = document.getElementById('booking-modal-details');
        const confirmBtn = document.getElementById('booking-modal-confirm');
        const cancelBtn = document.getElementById('booking-modal-cancel');
        let currentPayload = null;
        const csrf = csrfToken();

        function openModal(payload) { currentPayload = payload; details.textContent = `Space ${payload.space_index} — ${payload.start.replace('T',' ')} → ${payload.end.replace('T',' ')}`; modal.classList.remove('hidden'); modal.classList.add('flex'); }
        function closeModal() { currentPayload = null; modal.classList.add('hidden'); modal.classList.remove('flex'); }

        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.ajax-book-btn');
            if (!btn) return;
            e.preventDefault();
            const payload = { storeUrl: btn.dataset.storeUrl || container.dataset.storeUrlTemplate, date: btn.dataset.date, space_index: btn.dataset.spaceIndex, start: btn.dataset.start, end: btn.dataset.end };
            openModal(payload);
        });

        cancelBtn?.addEventListener('click', (e) => { e.preventDefault(); closeModal(); });

        confirmBtn?.addEventListener('click', async (e) => {
            e.preventDefault(); if (!currentPayload) return; try { confirmBtn.disabled = true; const res = await fetch(currentPayload.storeUrl, { method: 'POST', headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, credentials: 'same-origin', body: JSON.stringify({ space_index: currentPayload.space_index, start_time: currentPayload.start, end_time: currentPayload.end }) }); if (res.status === 201) { const data = await res.json(); if (slotGridCache) { for (const s of slotGridCache.spaces) { if (String(s.space_index) === String(currentPayload.space_index)) { for (const slot of s.slots) { if (slot.start === currentPayload.start && slot.end === currentPayload.end) slot.status = 'booked'; } } } } const avail = document.getElementById('lot-available-spots'); if (avail) { const parts = avail.textContent.split('/'); const left = parseInt(parts[0].trim(), 10); const total = parts[1] ? parts[1].trim() : null; if (!Number.isNaN(left)) avail.textContent = `${Math.max(0, left - 1)} / ${total}`; } renderSlotGridPaged(slotGridCache, currentPage, pageSize); closeModal(); alert(data.message || 'Booking confirmed'); } else if (res.status === 409) { const data = await res.json().catch(()=>({})); alert(data.message || 'That slot was just booked. Please pick another.'); closeModal(); } else if (res.status === 422) { alert('Validation failed. Please check your selection.'); } else if (res.status === 401 || res.status === 302) { window.location.href = document.querySelector('meta[name="login-url"]')?.getAttribute('content') || '/login'; } else { const text = await res.text().catch(()=>''); console.error('Booking failed', res.status, text); alert('Unable to place booking at this time.'); } } catch (err) { console.error(err); alert('Network error. Please try again.'); } finally { confirmBtn && (confirmBtn.disabled = false); }
        });
    })();

    // reviews load more
    (function reviewsLoader() {
        const btn = document.getElementById('load-more-reviews');
        if (!btn) return; let page = 2; btn.addEventListener('click', async () => { btn.disabled = true; try { const url = new URL(btn.dataset.endpoint || window.location.href); url.searchParams.set('page', page); url.searchParams.set('per_page', 5); const res = await fetch(url.toString(), { headers: { Accept: 'application/json' } }); if (!res.ok) throw new Error('Failed'); const data = await res.json(); if (!data.reviews || data.reviews.length === 0) { btn.textContent = 'No more reviews'; return; } const ul = document.querySelector('section.mt-8 ul'); data.reviews.forEach(r => { const li = document.createElement('li'); li.className = 'rounded border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900'; li.innerHTML = `<div class="flex items-center justify-between text-sm"><span class="font-medium">${escapeHtml(r.driver)}</span><span class="text-amber-500">${'★'.repeat(r.rating)}</span></div>${r.comment?`<p class="mt-2 text-sm text-slate-700 dark:text-slate-300">${escapeHtml(r.comment)}</p>`:''}`; ul.appendChild(li); }); page += 1; } catch (e) { console.error(e); alert('Unable to load more reviews'); } finally { btn.disabled = false; } });
    })();

    // initial load
    document.addEventListener('DOMContentLoaded', () => {
        if (dateInput) loadSlotGrid(dateInput.value);
        updateSlotGridScrollHeight();
        if (autoRefreshIntervalId) clearInterval(autoRefreshIntervalId);
        autoRefreshIntervalId = setInterval(() => { if (dateInput) loadSlotGrid(dateInput.value); }, AUTO_REFRESH_MS);
    });
}

if (typeof window !== 'undefined') { window.initSlotGrid = initSlotGrid; }

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSlotGrid);
} else {
    initSlotGrid();
}

export { initSlotGrid };
