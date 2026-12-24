let modalEl = null;

function ensureConfirmModal() {
    if (modalEl) return modalEl;

    modalEl = document.createElement('div');
    modalEl.className = 'hidden fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4';
    modalEl.innerHTML = `
        <div class="w-full max-w-md bg-surface border border-white/20 p-6 text-white">
            <h3 data-confirm-title class="text-lg font-bold">Konfirmasi</h3>
            <p data-confirm-message class="mt-2 text-sm text-gray-300"></p>
            <div class="mt-6 flex justify-end gap-2">
                <button data-confirm-cancel type="button" class="border border-white/30 px-4 py-2 text-sm hover:bg-white/10">Cancel</button>
                <button data-confirm-ok type="button" class="bg-red-600 text-white px-4 py-2 text-sm font-semibold hover:bg-red-500">Delete</button>
            </div>
        </div>
    `;
    document.body.appendChild(modalEl);
    return modalEl;
}

export function confirmAction(title, message, okLabel = 'Delete') {
    const modal = ensureConfirmModal();
    const titleEl = modal.querySelector('[data-confirm-title]');
    const messageEl = modal.querySelector('[data-confirm-message]');
    const cancelBtn = modal.querySelector('[data-confirm-cancel]');
    const okBtn = modal.querySelector('[data-confirm-ok]');

    titleEl.textContent = title;
    messageEl.textContent = message;
    okBtn.textContent = okLabel;
    modal.classList.remove('hidden');

    return new Promise((resolve) => {
        function cleanup(result) {
            modal.classList.add('hidden');
            cancelBtn.removeEventListener('click', onCancel);
            okBtn.removeEventListener('click', onOk);
            modal.removeEventListener('click', onBackdrop);
            document.removeEventListener('keydown', onKeyDown);
            resolve(result);
        }

        const onCancel = () => cleanup(false);
        const onOk = () => cleanup(true);
        const onBackdrop = (e) => {
            if (e.target === modal) cleanup(false);
        };
        const onKeyDown = (e) => {
            if (e.key === 'Escape') cleanup(false);
        };

        cancelBtn.addEventListener('click', onCancel);
        okBtn.addEventListener('click', onOk);
        modal.addEventListener('click', onBackdrop);
        document.addEventListener('keydown', onKeyDown);
    });
}
