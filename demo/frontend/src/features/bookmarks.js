import { escapeHtml, fetchAllPages, normalizeImageUrl } from '../api/client.js';
import { bookmarkApi } from '../api/endpoints.js';
import { state } from '../state.js';
import { confirmAction } from './confirm.js';

export async function loadBookmarks() {
    if (!state.currentUser) {
        state.bookmarkedIds = new Set();
        return;
    }

    try {
        const all = [];
        let page = 1;
        let lastPage = 1;

        do {
            const res = await bookmarkApi.list(state.currentUser.id, page);
            all.push(...(res.data || []));
            lastPage = res.meta?.last_page || 1;
            page += 1;
        } while (page <= lastPage);

        state.bookmarkedIds = new Set(all.map((item) => item.id));
    } catch {
        state.bookmarkedIds = new Set();
    }
}

export async function toggleBookmark(mediaId) {
    if (!state.currentUser) return;

    try {
        if (state.bookmarkedIds.has(mediaId)) {
            await bookmarkApi.detach(state.currentUser.id, mediaId);
            state.bookmarkedIds.delete(mediaId);
        } else {
            await bookmarkApi.attach(state.currentUser.id, mediaId);
            state.bookmarkedIds.add(mediaId);
        }
    } catch (err) {
        alert(err.message);
    }
}

export async function renderBookmarksPage() {
    const container = document.querySelector('#bookmarks-page');
    const statusEl = document.querySelector('#bookmarks-status');
    if (!container) return;

    if (!state.currentUser) {
        statusEl?.classList.add('hidden');
        container.innerHTML = '<p class="text-center text-gray-400">Silakan <a href="/login.html" class="text-card hover:underline">Sign in</a> terlebih dahulu untuk melihat bookmark.</p>';
        return;
    }

    statusEl?.classList.add('hidden');
    container.innerHTML = '<p class="text-center text-gray-400 text-sm">Loading...</p>';

    try {
        const items = await fetchAllPages((page) => bookmarkApi.list(state.currentUser.id, page));

        container.innerHTML = items.length
            ? `<div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">${items.map((item) => `
                <article class="overflow-hidden bg-surface border border-white/10">
                    <img src="${escapeHtml(normalizeImageUrl(item.url_image))}" alt="${escapeHtml(item.title)}" class="h-64 w-full object-cover">
                    <div class="p-4">
                        <h3 class="font-bold">${escapeHtml(item.title)}</h3>
                        <p class="mt-2 text-sm text-gray-400">Rating: ${item.rating ?? 'N/A'} · Episodes: ${item.episodes ?? 'N/A'}</p>
                        <button data-remove-bm="${item.id}" type="button" class="mt-3 border border-white/30 px-3 py-1 text-xs hover:bg-card hover:text-background">Remove</button>
                    </div>
                </article>
            `).join('')}</div>`
            : '<p class="text-center text-gray-400 text-sm">Belum ada bookmark. Tambahkan dari halaman <a href="/discover.html" class="text-card hover:underline">Discover</a>.</p>';

        container.querySelectorAll('[data-remove-bm]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const id = Number(btn.dataset.removeBm);
                const target = items.find((item) => item.id === id);
                const confirmed = await confirmAction(
                    'Hapus Bookmark',
                    `Hapus "${target?.title || 'media ini'}" dari bookmark?`,
                    'Remove',
                );
                if (!confirmed) return;

                await toggleBookmark(id);
                await renderBookmarksPage();
            });
        });
    } catch (err) {
        if (statusEl) {
            statusEl.textContent = err.message;
            statusEl.classList.remove('hidden');
        }
        container.innerHTML = '';
    }
}
