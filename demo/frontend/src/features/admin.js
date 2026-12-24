import { escapeHtml, fetchAllPages } from '../api/client.js';
import { mediaApi, roleApi, userApi } from '../api/endpoints.js';
import { state, userRoleName } from '../state.js';
import { confirmAction } from './confirm.js';
import { renderMediaManagerInto } from './mediaManager.js';

export async function renderAdminPage(onCatalogChanged) {
    const container = document.querySelector('#admin-page');
    const statusEl = document.querySelector('#admin-status');
    if (!container) return;

    const setStatus = (msg, isError = false) => {
        if (!statusEl) return;
        if (!msg) {
            statusEl.classList.add('hidden');
            return;
        }
        statusEl.textContent = msg;
        statusEl.className = `mt-6 text-center text-sm ${isError ? 'text-red-400' : 'text-green-400'}`;
    };

    if (!state.currentUser) {
        setStatus('');
        container.innerHTML = '<p class="text-center text-gray-400">Silakan <a href="/login.html" class="text-card hover:underline">Sign in</a> dengan akun admin.</p>';
        return;
    }

    if (userRoleName() !== 'admin') {
        setStatus('Akses ditolak: hanya role admin yang bisa membuka halaman ini.', true);
        container.innerHTML = '';
        return;
    }

    let activeTab = 'users';
    let editingUserId = null;

    function tabButtonsHtml() {
        const cls = (tab) => activeTab === tab
            ? 'bg-card text-background px-4 py-2 text-sm font-semibold'
            : 'border border-white/30 px-4 py-2 text-sm hover:bg-card hover:text-background';

        return `
            <div class="mb-6 flex flex-wrap justify-center gap-2">
                <button data-admin-tab="users" type="button" class="${cls('users')}">Users</button>
                <button data-admin-tab="roles" type="button" class="${cls('roles')}">Roles</button>
                <button data-admin-tab="catalog" type="button" class="${cls('catalog')}">Public Catalog</button>
            </div>
        `;
    }

    function bindTabs() {
        container.querySelectorAll('[data-admin-tab]').forEach((btn) => {
            btn.addEventListener('click', () => {
                activeTab = btn.dataset.adminTab;
                editingUserId = null;
                setStatus('');
                render();
            });
        });
    }

    async function renderUsersTab() {
        const [users, rolesRes] = await Promise.all([
            fetchAllPages((page) => userApi.list(page)),
            roleApi.list(),
        ]);
        const roles = rolesRes.data || [];

        container.innerHTML = `
            ${tabButtonsHtml()}
            <form id="admin-user-form" class="mb-6 grid gap-3 sm:grid-cols-2 border border-white/20 p-4 bg-surface">
                <input name="name" type="text" required placeholder="Name *" class="bg-transparent border border-white/20 px-3 py-2 text-sm outline-none focus:border-card">
                <input name="email" type="email" required placeholder="Email *" class="bg-transparent border border-white/20 px-3 py-2 text-sm outline-none focus:border-card">
                <input name="password" type="password" ${editingUserId ? '' : 'required'} placeholder="${editingUserId ? 'New Password (optional)' : 'Password * (min 6)'}" class="bg-transparent border border-white/20 px-3 py-2 text-sm outline-none focus:border-card">
                <select name="role_id" class="bg-background border border-white/20 px-3 py-2 text-sm outline-none focus:border-card">
                    ${roles.map((r) => `<option value="${r.id}">${escapeHtml(r.name)}</option>`).join('')}
                </select>
                <div class="sm:col-span-2 flex gap-2">
                    <button type="submit" class="flex-1 bg-card text-background py-2 text-sm font-semibold hover:bg-primary-hover">${editingUserId ? 'Update User' : 'Create User'}</button>
                    ${editingUserId ? '<button id="cancel-user-edit" type="button" class="border border-white/30 px-4 py-2 text-sm hover:bg-white/10">Cancel</button>' : ''}
                </div>
            </form>
            <div class="space-y-2">
                ${users.map((u) => `
                    <div class="flex flex-wrap items-center justify-between gap-3 border border-white/20 p-3 bg-surface">
                        <div>
                            <p class="font-semibold text-sm">${escapeHtml(u.name)} <span class="text-xs text-gray-400">(${escapeHtml(u.email)})</span></p>
                            <p class="text-xs text-gray-400">Role: ${escapeHtml(u.role || 'user')}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button data-edit-user="${u.id}" type="button" class="border border-white/30 px-3 py-1 text-xs hover:bg-card hover:text-background">Edit</button>
                            <button data-delete-user="${u.id}" type="button" class="border border-red-400/50 text-red-300 px-3 py-1 text-xs hover:bg-red-500 hover:text-white">Delete</button>
                        </div>
                    </div>
                `).join('')}
            </div>
        `;

        bindTabs();

        const form = container.querySelector('#admin-user-form');
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn?.textContent;
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Saving...';
            }

            const payload = {
                name: form.name.value.trim(),
                email: form.email.value.trim(),
                role_id: Number(form.role_id.value),
            };
            if (form.password.value) {
                payload.password = form.password.value;
            }

            try {
                if (editingUserId) {
                    await userApi.update(editingUserId, payload);
                    editingUserId = null;
                    setStatus('User diperbarui.');
                } else {
                    await userApi.create(payload);
                    setStatus('User baru dibuat.');
                }
                await render();
            } catch (err) {
                setStatus(err.message, true);
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalText;
                }
            }
        });

        container.querySelector('#cancel-user-edit')?.addEventListener('click', () => {
            editingUserId = null;
            setStatus('');
            render();
        });

        container.querySelectorAll('[data-edit-user]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                try {
                    const detail = await userApi.show(Number(btn.dataset.editUser));
                    const u = detail.data;
                    editingUserId = u.id;
                    await render();
                    const editForm = container.querySelector('#admin-user-form');
                    editForm.name.value = u.name || '';
                    editForm.email.value = u.email || '';
                    const matchingRole = roles.find((r) => r.name === u.role);
                    if (matchingRole) editForm.role_id.value = String(matchingRole.id);
                    setStatus(`Mengedit user: ${u.name}`);
                } catch (err) {
                    setStatus(err.message, true);
                }
            });
        });

        container.querySelectorAll('[data-delete-user]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const id = Number(btn.dataset.deleteUser);
                const target = users.find((u) => u.id === id);
                const confirmed = await confirmAction(
                    'Hapus User',
                    `Yakin ingin menghapus user "${target?.name || target?.email || 'ini'}"?`,
                );
                if (!confirmed) return;

                try {
                    await userApi.remove(id);
                    if (editingUserId === id) editingUserId = null;
                    setStatus('User dihapus.');
                    await render();
                } catch (err) {
                    setStatus(err.message, true);
                }
            });
        });
    }

    async function renderRolesTab() {
        const res = await roleApi.list();
        const roles = res.data || [];

        container.innerHTML = `
            ${tabButtonsHtml()}
            <div class="space-y-2">
                ${roles.map((r) => `
                    <div class="flex items-center justify-between gap-3 border border-white/20 p-3 bg-surface">
                        <div>
                            <p class="font-semibold text-sm">${escapeHtml(r.name)} <span class="text-xs text-gray-400">#${r.id}</span></p>
                            <p class="text-xs text-gray-400">${escapeHtml(r.description || '-')}</p>
                        </div>
                        <button data-role-detail="${r.id}" type="button" class="border border-white/30 px-3 py-1 text-xs hover:bg-card hover:text-background">Detail</button>
                    </div>
                `).join('')}
            </div>
            <div id="role-detail-box" class="hidden mt-4 border border-white/20 p-4 bg-surface text-sm"></div>
        `;

        bindTabs();

        container.querySelectorAll('[data-role-detail]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                try {
                    const detail = await roleApi.show(Number(btn.dataset.roleDetail));
                    const r = detail.data;
                    const box = container.querySelector('#role-detail-box');
                    box.classList.remove('hidden');
                    box.innerHTML = `
                        <p class="font-bold">${escapeHtml(r.name)} (ID: ${r.id})</p>
                        <p class="text-gray-300 mt-1">${escapeHtml(r.description || 'No description')}</p>
                    `;
                } catch (err) {
                    setStatus(err.message, true);
                }
            });
        });
    }

    async function renderCatalogTab() {
        container.innerHTML = `
            ${tabButtonsHtml()}
            <div id="admin-catalog-container"></div>
        `;
        bindTabs();
        const catalogContainer = container.querySelector('#admin-catalog-container');
        await renderMediaManagerInto(catalogContainer, setStatus, mediaApi, onCatalogChanged);
    }

    async function render() {
        try {
            if (activeTab === 'roles') {
                await renderRolesTab();
            } else if (activeTab === 'catalog') {
                await renderCatalogTab();
            } else {
                await renderUsersTab();
            }
        } catch (err) {
            setStatus(err.message, true);
        }
    }

    await render();
}
