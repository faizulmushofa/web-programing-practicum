import { getToken, setToken } from '../api/client.js';
import { authApi } from '../api/endpoints.js';
import { state, userRoleName } from '../state.js';
import { loadBookmarks } from './bookmarks.js';

const guestActions = document.querySelector('#guest-actions');
const userActions = document.querySelector('#user-actions');
const userBadge = document.querySelector('#user-badge');
const profileMenuBtn = document.querySelector('#profile-menu-button');
const profileDropdown = document.querySelector('#profile-dropdown');
const openStudioBtn = document.querySelector('#open-studio-btn');
const openAdminBtn = document.querySelector('#open-admin-btn');
const logoutBtn = document.querySelector('#logout-btn');

const authError = document.querySelector('#auth-error');
const loginForm = document.querySelector('#login-form');
const registerForm = document.querySelector('#register-form');

export function updateAuthUI() {
    const role = userRoleName();
    if (state.currentUser) {
        guestActions?.classList.add('hidden');
        userActions?.classList.remove('hidden');
        if (userBadge) userBadge.textContent = `${state.currentUser.name} (${role || 'user'})`;
        openStudioBtn?.classList.toggle('hidden', role !== 'creator' && role !== 'admin');
        openAdminBtn?.classList.toggle('hidden', role !== 'admin');
    } else {
        guestActions?.classList.remove('hidden');
        userActions?.classList.add('hidden');
        if (userBadge) userBadge.textContent = '';
        openStudioBtn?.classList.add('hidden');
        openAdminBtn?.classList.add('hidden');
    }
}

export async function hydrateSession(onReady) {
    if (!getToken()) {
        state.currentUser = null;
        updateAuthUI();
        onReady?.();
        return;
    }

    try {
        const res = await authApi.me();
        state.currentUser = res.user;
        await loadBookmarks();
    } catch {
        setToken('');
        state.currentUser = null;
        state.bookmarkedIds = new Set();
    }

    updateAuthUI();
    onReady?.();
}

function showAuthError(message) {
    if (!authError) return;
    authError.textContent = message;
    authError.classList.remove('hidden');
}

export function initAuth(onAuthChange) {
    profileMenuBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = !profileDropdown?.classList.toggle('hidden');
        profileMenuBtn.setAttribute('aria-expanded', String(isOpen));
    });

    document.addEventListener('click', (e) => {
        if (profileDropdown && !userActions?.contains(e.target)) {
            profileDropdown.classList.add('hidden');
            profileMenuBtn?.setAttribute('aria-expanded', 'false');
        }
    });

    openAdminBtn?.addEventListener('click', () => {
        profileDropdown?.classList.add('hidden');
        profileMenuBtn?.setAttribute('aria-expanded', 'false');
    });

    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.togglePassword);
            if (!input) return;

            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            btn.innerHTML = `<i data-lucide="${show ? 'eye-off' : 'eye'}" class="w-4 h-4"></i>`;
            window.lucide?.createIcons();
        });
    });

    loginForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        authError?.classList.add('hidden');
        const submitBtn = loginForm.querySelector('button[type="submit"]');
        const originalText = submitBtn?.textContent;
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Signing in...';
        }

        try {
            const email = document.querySelector('#login-email').value.trim();
            const password = document.querySelector('#login-password').value;
            const loginRes = await authApi.login({ email, password });

            setToken(loginRes.token);
            window.location.href = '/discover.html';
        } catch (err) {
            showAuthError(err.message);
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            }
        }
    });

    registerForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        authError?.classList.add('hidden');
        const submitBtn = registerForm.querySelector('button[type="submit"]');
        const originalText = submitBtn?.textContent;

        try {
            const name = document.querySelector('#register-name').value.trim();
            const email = document.querySelector('#register-email').value.trim();
            const role = document.querySelector('#register-role')?.value || 'user';
            const password = document.querySelector('#register-password').value;
            const confirmPassword = document.querySelector('#register-password-confirm').value;

            if (password !== confirmPassword) {
                showAuthError('Password dan Confirm Password tidak sama.');
                return;
            }

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Registering...';
            }

            await authApi.register({ name, email, password, role });
            const loginRes = await authApi.login({ email, password });

            setToken(loginRes.token);
            window.location.href = '/discover.html';
        } catch (err) {
            showAuthError(err.message);
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            }
        }
    });

    logoutBtn?.addEventListener('click', async () => {
        try {
            await authApi.logout();
        } catch {
            // abaikan jika token sudah kadaluarsa
        }
        setToken('');
        state.currentUser = null;
        state.bookmarkedIds = new Set();
        updateAuthUI();
        onAuthChange?.();
    });
}
