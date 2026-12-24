const API_BASE_URL = (import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api').replace(/\/$/, '');
const BACKEND_ORIGIN = new URL(API_BASE_URL, window.location.origin).origin;
const TOKEN_KEY = 'flipplay_token';

export function getToken() {
    return localStorage.getItem(TOKEN_KEY) || '';
}

export function setToken(token) {
    if (token) {
        localStorage.setItem(TOKEN_KEY, token);
    } else {
        localStorage.removeItem(TOKEN_KEY);
    }
}

export function normalizeImageUrl(url) {
    if (!url) return '/images/anime.jpeg';
    if (url.startsWith('http://') || url.startsWith('https://')) {
        return url;
    }
    try {
        const parsed = new URL(url, window.location.origin);
        if (parsed.pathname.startsWith('/storage/')) {
            return `${BACKEND_ORIGIN}${parsed.pathname}`;
        }
    } catch {
        // biarkan apa adanya
    }
    return url;
}

export function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

export async function apiFetch(path, options = {}) {
    const headers = { Accept: 'application/json', ...(options.headers || {}) };
    const token = getToken();

    if (token) {
        headers.Authorization = `Bearer ${token}`;
    }

    if (options.body && !(options.body instanceof FormData) && !headers['Content-Type']) {
        headers['Content-Type'] = 'application/json';
    }

    const response = await fetch(`${API_BASE_URL}${path}`, { ...options, headers });
    const json = await response.json().catch(() => ({}));

    if (!response.ok) {
        const validationErrors = json?.errors ? Object.values(json.errors).flat() : [];
        const message = validationErrors.length
            ? validationErrors.join(' | ')
            : (json?.message || `Request failed (${response.status})`);
        throw new Error(message);
    }

    return json;
}

export async function fetchAllPages(fetchPage) {
    const items = [];
    let page = 1;
    let lastPage = 1;

    do {
        const res = await fetchPage(page);
        items.push(...(res.data || []));
        lastPage = res.meta?.last_page || 1;
        page += 1;
    } while (page <= lastPage);

    return items;
}
