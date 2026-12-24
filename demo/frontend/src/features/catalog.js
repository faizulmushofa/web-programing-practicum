import { escapeHtml, normalizeImageUrl } from '../api/client.js';
import { mediaApi } from '../api/endpoints.js';
import { state } from '../state.js';
import { toggleBookmark } from './bookmarks.js';
import { openWorkspace, setWorkspaceStatus } from './workspace.js';

const searchInput = document.querySelector('#search-input');
const mediaGrid = document.querySelector('#media-grid');
const loading = document.querySelector('#loading');
const errorMessage = document.querySelector('#error-message');
const pagination = document.querySelector('#pagination');

export function hasCatalogSection() {
    return Boolean(mediaGrid);
}

export function renderCards() {
    if (!mediaGrid) return;
    const query = searchInput.value.toLowerCase();
    const filtered = state.media.filter((item) => {
        const title = (item.title || '').toLowerCase();
        const rating = Number(item.rating || 0);
        const status = item.status;
        const episodes = item.episodes || 0;

        const auraMatch = state.activeAura === 'all' ||
            (state.activeAura === 'high-rated' && rating >= 80) ||
            (state.activeAura === 'movies' && episodes === 1) ||
            (state.activeAura === 'ongoing' && (status === 'current' || status === 'ongoing'));
        return title.includes(query) && auraMatch;
    });

    const pageCount = Math.ceil(filtered.length / state.itemsPerPage);
    if (state.currentPage > pageCount && pageCount > 0) state.currentPage = pageCount;
    const start = (state.currentPage - 1) * state.itemsPerPage;
    const pageItems = filtered.slice(start, start + state.itemsPerPage);

    mediaGrid.innerHTML = pageItems.map((item) => {
        const title = escapeHtml(item.title);
        const imgUrl = escapeHtml(normalizeImageUrl(item.url_image));
        const isBookmarked = state.bookmarkedIds.has(item.id);
        const bookmarkBtn = state.currentUser
            ? `<button data-bookmark-id="${item.id}" type="button" class="mt-3 border border-white/30 px-3 py-1 text-xs ${isBookmarked ? 'bg-card text-background' : 'hover:bg-card hover:text-background'}">${isBookmarked ? 'Bookmarked' : '+ Bookmark'}</button>`
            : '';

        return `
            <article class="overflow-hidden bg-surface">
                <img data-detail-id="${item.id}" src="${imgUrl}" alt="${title}" class="h-64 w-full object-cover cursor-pointer">
                <div class="p-4">
                    <h3 data-detail-id="${item.id}" class="font-bold cursor-pointer hover:text-card">${title}</h3>
                    <p class="mt-2 text-sm text-gray-400">Rating: ${item.rating ?? 'N/A'} · Episodes: ${item.episodes ?? 'N/A'}</p>
                    ${bookmarkBtn}
                </div>
            </article>
        `;
    }).join('') || '<p class="col-span-full text-gray-400">No matching titles.</p>';

    mediaGrid.querySelectorAll('[data-detail-id]').forEach((el) => {
        el.addEventListener('click', () => openMediaDetail(Number(el.dataset.detailId)));
    });

    mediaGrid.querySelectorAll('[data-bookmark-id]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            await toggleBookmark(Number(btn.dataset.bookmarkId));
            renderCards();
        });
    });

    pagination.innerHTML = Array.from({ length: pageCount }, (_, index) => `
        <button data-page="${index + 1}" class="border border-white/30 px-3 py-1 ${state.currentPage === index + 1 ? 'bg-card text-background' : ''}">${index + 1}</button>
    `).join('');

    pagination.querySelectorAll('button').forEach((button) => {
        button.addEventListener('click', () => {
            state.currentPage = Number(button.dataset.page);
            renderCards();
        });
    });
}

async function openMediaDetail(id) {
    const body = openWorkspace('Media Detail', '<p class="text-sm text-gray-400">Loading...</p>');

    try {
        const res = await mediaApi.show(id);
        const item = res.data;
        const usersCount = Array.isArray(item.users) ? item.users.length : 0;
        const isBookmarked = state.bookmarkedIds.has(item.id);

        body.innerHTML = `
            <div class="grid gap-6 md:grid-cols-2">
                <img src="${escapeHtml(normalizeImageUrl(item.url_image))}" alt="${escapeHtml(item.title)}" class="w-full max-h-80 object-cover border border-white/20">
                <div class="space-y-3">
                    <h4 class="text-2xl font-bold">${escapeHtml(item.title)}</h4>
                    <p class="text-sm text-gray-300">Rating: ${item.rating ?? 'N/A'}</p>
                    <p class="text-sm text-gray-300">Episodes: ${item.episodes ?? 'N/A'}</p>
                    <p class="text-sm text-gray-300">Status: ${escapeHtml(item.status || 'N/A')}</p>
                    <p class="text-sm text-gray-400">Bookmarked by ${usersCount} user(s)</p>
                    ${state.currentUser ? `<button id="detail-bookmark-btn" type="button" class="border border-white/30 px-4 py-2 text-sm ${isBookmarked ? 'bg-card text-background' : 'hover:bg-card hover:text-background'}">${isBookmarked ? 'Remove Bookmark' : '+ Add Bookmark'}</button>` : ''}
                </div>
            </div>
        `;

        body.querySelector('#detail-bookmark-btn')?.addEventListener('click', async () => {
            await toggleBookmark(item.id);
            renderCards();
            openMediaDetail(item.id);
        });
    } catch (err) {
        setWorkspaceStatus(err.message, true);
        body.innerHTML = '';
    }
}

export async function loadMedia() {
    if (!mediaGrid) return;
    loading.classList.remove('hidden');
    errorMessage.classList.add('hidden');

    try {
        const allItems = [];
        let page = 1;
        let lastPage = 1;

        do {
            const result = await mediaApi.list(page);
            allItems.push(...(result.data || []));
            lastPage = result.meta?.last_page || 1;
            page += 1;
        } while (page <= lastPage);

        state.media = allItems;
        loading.classList.add('hidden');
        renderCards();
    } catch {
        loading.classList.add('hidden');
        errorMessage.textContent = 'Gagal mengambil data dari Backend API (Pastikan server Laravel aktif di port 8000).';
        errorMessage.classList.remove('hidden');
    }
}

export function initCatalogFilters() {
    if (!searchInput) return;
    searchInput.addEventListener('input', () => {
        state.currentPage = 1;
        renderCards();
    });

    document.querySelectorAll('.aura-button').forEach((button) => {
        button.addEventListener('click', () => {
            state.activeAura = button.dataset.aura;
            state.currentPage = 1;
            renderCards();
        });
    });
}
