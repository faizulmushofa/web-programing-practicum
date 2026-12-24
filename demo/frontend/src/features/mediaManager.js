import { escapeHtml, normalizeImageUrl } from '../api/client.js';
import { state, userRoleName } from '../state.js';
import { confirmAction } from './confirm.js';
import { openWorkspace, setWorkspaceStatus } from './workspace.js';

function cleanFormData(form) {
    const fd = new FormData(form);
    for (const [k, v] of [...fd.entries()]) {
        if ((v instanceof File && v.size === 0) || v === '') {
            fd.delete(k);
        }
    }
    return fd;
}

export async function renderMediaManagerInto(container, setStatus, api, onCatalogChanged) {
    let editingId = null;

    async function fetchAllItems() {
        const items = [];
        let page = 1;
        let lastPage = 1;

        do {
            const res = await api.list(page);
            items.push(...(res.data || []));
            lastPage = res.meta?.last_page || 1;
            page += 1;
        } while (page <= lastPage);

        return items;
    }

    async function render() {
        try {
            const items = await fetchAllItems();

            container.innerHTML = `
                <form id="media-manager-form" class="mb-6 grid gap-3 sm:grid-cols-2 border border-white/20 p-4 bg-surface">
                    <input name="title" type="text" required placeholder="Title *" class="bg-transparent border border-white/20 px-3 py-2 text-sm outline-none focus:border-card">
                    <input name="url_image" type="url" placeholder="Cover URL (https://...)" class="bg-transparent border border-white/20 px-3 py-2 text-sm outline-none focus:border-card">
                    <input name="rating" type="number" step="0.1" min="0" max="100" placeholder="Rating (0-100)" class="bg-transparent border border-white/20 px-3 py-2 text-sm outline-none focus:border-card">
                    <input name="episodes" type="number" min="0" placeholder="Episodes" class="bg-transparent border border-white/20 px-3 py-2 text-sm outline-none focus:border-card">
                    <select name="status" class="bg-background border border-white/20 px-3 py-2 text-sm outline-none focus:border-card">
                        <option value="">Status (optional)</option>
                        <option value="ongoing">ongoing</option>
                        <option value="current">current</option>
                        <option value="finished">finished</option>
                    </select>
                    <input name="thumbnail" type="file" accept="image/png,image/jpeg,image/webp" class="text-xs text-gray-300 file:mr-3 file:border file:border-white/30 file:bg-transparent file:px-3 file:py-1.5 file:text-white">
                    <div class="sm:col-span-2 flex gap-2">
                        <button type="submit" class="flex-1 bg-card text-background py-2 text-sm font-semibold hover:bg-primary-hover">${editingId ? 'Save Changes' : 'Upload / Add Media'}</button>
                        ${editingId ? '<button id="cancel-media-edit" type="button" class="border border-white/30 px-4 py-2 text-sm hover:bg-white/10">Cancel</button>' : ''}
                    </div>
                </form>
                <div class="space-y-2">
                    ${items.map((item) => `
                        <div class="flex flex-wrap items-center justify-between gap-3 border border-white/20 p-3 bg-surface">
                            <div class="flex items-center gap-3">
                                <img src="${escapeHtml(normalizeImageUrl(item.url_image))}" alt="${escapeHtml(item.title)}" class="w-12 h-12 object-cover">
                                <div>
                                    <p class="font-semibold text-sm">${escapeHtml(item.title)}</p>
                                    <p class="text-xs text-gray-400">Rating: ${item.rating ?? 'N/A'} · Ep: ${item.episodes ?? 'N/A'} · ${escapeHtml(item.status || '-')}</p>
                                </div>
                            </div>
                            <div class="flex gap-2">
                                <button data-edit-media="${item.id}" type="button" class="border border-white/30 px-3 py-1 text-xs hover:bg-card hover:text-background">Edit</button>
                                <button data-delete-media="${item.id}" type="button" class="border border-red-400/50 text-red-300 px-3 py-1 text-xs hover:bg-red-500 hover:text-white">Delete</button>
                            </div>
                        </div>
                    `).join('') || '<p class="text-gray-400 text-sm">Belum ada konten.</p>'}
                </div>
            `;

            const form = container.querySelector('#media-manager-form');
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const fd = cleanFormData(form);
                const submitBtn = form.querySelector('button[type="submit"]');
                const originalText = submitBtn?.textContent;
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = editingId ? 'Saving...' : 'Uploading...';
                }

                try {
                    if (editingId) {
                        await api.update(editingId, fd);
                        editingId = null;
                        setStatus('Media berhasil diperbarui.');
                    } else {
                        await api.create(fd);
                        setStatus('Berhasil menambahkan media.');
                    }
                    await onCatalogChanged?.();
                    await render();
                } catch (err) {
                    setStatus(err.message, true);
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = originalText;
                    }
                }
            });

            container.querySelector('#cancel-media-edit')?.addEventListener('click', () => {
                editingId = null;
                setStatus('');
                render();
            });

            container.querySelectorAll('[data-edit-media]').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    try {
                        const detail = await api.show(Number(btn.dataset.editMedia));
                        const item = detail.data;
                        editingId = item.id;
                        await render();
                        const editForm = container.querySelector('#media-manager-form');
                        editForm.title.value = item.title || '';
                        editForm.url_image.value = item.url_image || '';
                        editForm.rating.value = item.rating ?? '';
                        editForm.episodes.value = item.episodes ?? '';
                        editForm.status.value = item.status || '';
                        setStatus(`Mengedit: ${item.title}`);
                    } catch (err) {
                        setStatus(err.message, true);
                    }
                });
            });

            container.querySelectorAll('[data-delete-media]').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const id = Number(btn.dataset.deleteMedia);
                    const target = items.find((item) => item.id === id);
                    const confirmed = await confirmAction(
                        'Hapus Media',
                        `Yakin ingin menghapus "${target?.title || 'media ini'}"?`,
                    );
                    if (!confirmed) return;

                    try {
                        await api.remove(id);
                        if (editingId === id) editingId = null;
                        await onCatalogChanged?.();
                        await render();
                        setStatus('Media dihapus.');
                    } catch (err) {
                        setStatus(err.message, true);
                    }
                });
            });
        } catch (err) {
            setStatus(err.message, true);
            container.innerHTML = '';
        }
    }

    await render();
}

export async function openMediaManager(api, heading, onCatalogChanged) {
    const body = openWorkspace(heading, '<p class="text-sm text-gray-400">Loading...</p>');
    await renderMediaManagerInto(body, setWorkspaceStatus, api, onCatalogChanged);
}

export async function renderStudioPage(api, onCatalogChanged) {
    const container = document.querySelector('#studio-page');
    const statusEl = document.querySelector('#studio-status');
    if (!container) return;

    const setStudioStatus = (msg, isError = false) => {
        if (!statusEl) return;
        if (!msg) {
            statusEl.classList.add('hidden');
            return;
        }
        statusEl.textContent = msg;
        statusEl.className = `mt-6 text-center text-sm ${isError ? 'text-red-400' : 'text-green-400'}`;
    };

    const role = userRoleName();
    if (!state.currentUser) {
        setStudioStatus('');
        container.innerHTML = '<p class="text-center text-gray-400">Silakan <a href="/login.html" class="text-card hover:underline">Sign in</a> dengan akun creator atau admin.</p>';
        return;
    }

    if (role !== 'creator' && role !== 'admin') {
        setStudioStatus('Akses ditolak: hanya role creator atau admin yang bisa membuka Creator Studio.', true);
        container.innerHTML = '';
        return;
    }

    setStudioStatus('');
    container.innerHTML = '<p class="text-center text-gray-400 text-sm">Loading...</p>';
    await renderMediaManagerInto(container, setStudioStatus, api, onCatalogChanged);
}
