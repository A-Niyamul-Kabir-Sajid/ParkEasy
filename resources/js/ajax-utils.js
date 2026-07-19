export function csrfToken() {
    const m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.getAttribute('content') : '';
}

export async function fetchJson(url, opts = {}) {
    const headers = Object.assign({ 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken() }, opts.headers || {});
    const res = await fetch(url, Object.assign({}, opts, { headers, credentials: 'same-origin' }));
    if (!res.ok) {
        const text = await res.text().catch(() => null);
        const err = new Error('Request failed');
        err.status = res.status;
        err.body = text;
        throw err;
    }
    return res.json();
}

export function debounce(fn, ms = 300) {
    let t = null;
    return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
}

export function delegate(parent, selector, event, handler) {
    parent.addEventListener(event, (e) => {
        const target = e.target.closest(selector);
        if (!target) return;
        handler.call(target, e, target);
    });
}

export function escapeHtml(s) {
    return String(s || '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#39;"})[c]);
}
