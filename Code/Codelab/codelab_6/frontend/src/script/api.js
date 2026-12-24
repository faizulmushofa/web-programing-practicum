import { API_BASE_URL } from './config.js';

export class ApiError extends Error {
  constructor(status, data, message) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.data = data;
  }
}

export async function apiFetch(endpoint, options = {}) {
  const token = localStorage.getItem('token');
  const headers = {
    Accept: 'application/json',
    ...(options.headers || {}),
  };

  if (token) {
    headers.Authorization = `Bearer ${token}`;
  }

  const response = await fetch(`${API_BASE_URL}${endpoint}`, {
    ...options,
    headers,
  });

  const data = await response.json().catch(() => null);

  if (!response.ok) {
    const message =
      response.status === 401 || response.status === 403
        ? data?.message ||
          'Akses ditolak (401/403). Token admin belum tersimpan, salah, atau kedaluwarsa.'
        : data?.message || `Terjadi kesalahan pada server (HTTP ${response.status}).`;

    throw new ApiError(response.status, data, message);
  }

  if (response.status !== 204 && data === null) {
    throw new ApiError(502, null, 'Respons server bukan JSON yang valid.');
  }

  return data;
}
