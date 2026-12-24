import { ApiError, apiFetch } from './api.js';
import {
  clearFieldErrors,
  renderAuthState,
  renderBooks,
  setCatalogState,
  setStatusBanner,
  showFieldErrors,
} from '../page/books.js';

const loginForm = document.querySelector('#login-form');
const loginBtn = document.querySelector('#login-btn');
const loginStatus = document.querySelector('#login-status');
const logoutBtn = document.querySelector('#logout-btn');
const authElements = {
  authGuest: document.querySelector('#auth-guest'),
  authUser: document.querySelector('#auth-user'),
  userNameEl: document.querySelector('#user-name'),
  userRoleEl: document.querySelector('#user-role'),
  bookFormCard: document.querySelector('#book-form-card'),
  layoutEl: document.querySelector('#workspace-layout'),
};

const bookForm = document.querySelector('#book-form');
const submitBtn = document.querySelector('#submit-btn');
const formStatus = document.querySelector('#form-status');
const catalogStatus = document.querySelector('#catalog-status');
const bookList = document.querySelector('#book-list');
const bookCount = document.querySelector('#book-count');
const refreshBtn = document.querySelector('#refresh-books');

let currentUser = null;
let cachedBooks = null;

function isAdmin() {
  return currentUser?.role === 'admin';
}

function updateUiForAuth() {
  renderAuthState(authElements, currentUser);
  if (cachedBooks !== null) {
    renderBooks(bookList, bookCount, cachedBooks, {
      isAdmin: isAdmin(),
      onDelete: deleteBook,
    });
  }
}

async function restoreSession() {
  if (!localStorage.getItem('token')) {
    currentUser = null;
    updateUiForAuth();
    return;
  }

  try {
    const result = await apiFetch('/auth/me');
    currentUser = result?.user || null;
  } catch (error) {
    localStorage.removeItem('token');
    currentUser = null;
  }

  updateUiForAuth();
}

async function login(event) {
  event.preventDefault();
  clearFieldErrors(loginForm);
  setStatusBanner(loginStatus, '');

  const formData = new FormData(event.target);
  loginBtn.disabled = true;
  loginBtn.textContent = 'Masuk...';

  try {
    const result = await apiFetch('/auth/login', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        email: formData.get('email'),
        password: formData.get('password'),
      }),
    });

    localStorage.setItem('token', result.token);
    currentUser = result.user;
    event.target.reset();
    clearFieldErrors(bookForm);
    setStatusBanner(formStatus, '');
    setStatusBanner(catalogStatus, '');
    updateUiForAuth();
  } catch (error) {
    if (error?.status === 422 && error.data?.errors) {
      showFieldErrors(loginForm, error.data.errors);
      return;
    }

    const message =
      error?.status === 401
        ? 'Email atau password salah.'
        : error instanceof ApiError
          ? error.message
          : 'Gagal login. Periksa server Laravel atau konfigurasi CORS.';
    setStatusBanner(loginStatus, message, 'error');
  } finally {
    loginBtn.disabled = false;
    loginBtn.textContent = 'Login';
  }
}

async function logout() {
  logoutBtn.disabled = true;
  logoutBtn.textContent = 'Keluar...';

  try {
    await apiFetch('/auth/logout', { method: 'POST' });
  } catch (error) {
    // Tetap hapus sesi lokal meski token di server sudah kedaluwarsa
  } finally {
    localStorage.removeItem('token');
    currentUser = null;
    setStatusBanner(loginStatus, '');
    setStatusBanner(formStatus, '');
    setStatusBanner(catalogStatus, '');
    updateUiForAuth();
    logoutBtn.disabled = false;
    logoutBtn.textContent = 'Logout';
  }
}

async function getBooks() {
  setCatalogState(bookList, 'Memuat data buku...');
  bookCount.textContent = '';
  refreshBtn.disabled = true;

  try {
    const firstPage = await apiFetch('/books');
    const allBooks = [...(firstPage?.data || [])];
    const lastPage = firstPage?.meta?.last_page || 1;

    if (lastPage > 1) {
      const pageNumbers = Array.from({ length: lastPage - 1 }, (_, i) => i + 2);
      const remainingPages = await Promise.all(
        pageNumbers.map((page) => apiFetch(`/books?page=${page}`))
      );
      remainingPages.forEach((result) => {
        if (Array.isArray(result?.data)) {
          allBooks.push(...result.data);
        }
      });
    }

    cachedBooks = allBooks;
    renderBooks(bookList, bookCount, cachedBooks, {
      isAdmin: isAdmin(),
      onDelete: deleteBook,
    });
  } catch (error) {
    const message =
      error instanceof ApiError
        ? error.message
        : 'Gagal memuat data buku. Periksa koneksi, server Laravel, atau konfigurasi CORS.';
    setCatalogState(bookList, message, true);
  } finally {
    refreshBtn.disabled = false;
  }
}

async function submitBook(event) {
  event.preventDefault();
  clearFieldErrors(bookForm);
  setStatusBanner(formStatus, '');

  const formData = new FormData(event.target);
  const fileInput = event.target.querySelector('[name="file_path"]');
  if (fileInput && fileInput.files.length === 0) {
    formData.delete('file_path');
  }

  submitBtn.disabled = true;
  submitBtn.textContent = 'Menyimpan...';

  try {
    await apiFetch('/books', {
      method: 'POST',
      body: formData,
    });

    event.target.reset();
    setStatusBanner(formStatus, 'Buku berhasil ditambahkan.', 'success');
    await getBooks();
  } catch (error) {
    if (error?.status === 422 && error.data?.errors) {
      showFieldErrors(bookForm, error.data.errors);
      return;
    }

    const message =
      error instanceof ApiError
        ? error.message
        : 'Gagal mengirim data. Periksa server Laravel atau konfigurasi CORS.';
    setStatusBanner(formStatus, message, 'error');
  } finally {
    submitBtn.disabled = false;
    submitBtn.textContent = 'Simpan Buku';
  }
}

async function deleteBook(book, deleteBtn) {
  const confirmed = window.confirm(`Hapus buku "${book.title}"?`);
  if (!confirmed) return;

  setStatusBanner(catalogStatus, '');
  deleteBtn.disabled = true;
  deleteBtn.textContent = 'Menghapus...';

  try {
    await apiFetch(`/books/${book.id}`, {
      method: 'DELETE',
    });

    setStatusBanner(catalogStatus, `Buku "${book.title}" berhasil dihapus.`, 'success');
    await getBooks();
  } catch (error) {
    const message =
      error instanceof ApiError
        ? error.message
        : 'Gagal menghapus buku. Periksa server Laravel atau konfigurasi CORS.';
    setStatusBanner(catalogStatus, message, 'error');
    deleteBtn.disabled = false;
    deleteBtn.textContent = 'Hapus';
  }
}

loginForm.addEventListener('submit', login);
logoutBtn.addEventListener('click', logout);
bookForm.addEventListener('submit', submitBook);
refreshBtn.addEventListener('click', getBooks);

async function init() {
  await restoreSession();
  await getBooks();
}

init();
