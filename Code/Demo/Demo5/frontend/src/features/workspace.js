const modal = document.querySelector('#workspace-modal');
const titleEl = document.querySelector('#workspace-title');
const statusEl = document.querySelector('#workspace-status');
const bodyEl = document.querySelector('#workspace-body');
const closeBtn = document.querySelector('#close-workspace-modal');

closeBtn?.addEventListener('click', () => modal?.classList.add('hidden'));

export function openWorkspace(title, html = '') {
    if (!modal || !titleEl || !bodyEl) return null;
    titleEl.textContent = title;
    setWorkspaceStatus('');
    bodyEl.innerHTML = html;
    modal.classList.remove('hidden');
    return bodyEl;
}

export function setWorkspaceStatus(msg, isError = false) {
    if (!statusEl) return;
    if (!msg) {
        statusEl.classList.add('hidden');
        return;
    }
    statusEl.textContent = msg;
    statusEl.className = `mb-4 text-sm ${isError ? 'text-red-400' : 'text-green-400'}`;
}

export function workspaceBody() {
    return bodyEl;
}
