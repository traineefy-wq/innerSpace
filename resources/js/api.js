/** Same-origin JSON helper. Sends the CSRF token; contract is { error, code } on failure. */
const token = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export async function api(url, { method = 'GET', body, form } = {}) {
    const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': token(), 'X-Requested-With': 'XMLHttpRequest' };
    let payload;
    if (form) {
        payload = form;
    } else if (body !== undefined) {
        headers['Content-Type'] = 'application/json';
        payload = JSON.stringify(body);
    }

    let res;
    try {
        res = await fetch(url, { method, headers, body: payload, credentials: 'same-origin' });
    } catch {
        return { ok: false, status: 0, data: { error: 'Network problem. Please check your connection and try again.', code: 'NETWORK' } };
    }

    const data = await res.json().catch(() => ({}));
    if (res.status === 401 || data.code === 'AUTH_REQUIRED') {
        location.href = '/auth?mode=login&next=' + encodeURIComponent(location.pathname + location.search);
    }

    return { ok: res.ok, status: res.status, data };
}
