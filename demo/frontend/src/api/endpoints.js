import { apiFetch } from './client.js';

export const authApi = {
    register: (payload) => apiFetch('/auth/register', { method: 'POST', body: JSON.stringify(payload) }),
    login: (payload) => apiFetch('/auth/login', { method: 'POST', body: JSON.stringify(payload) }),
    me: () => apiFetch('/auth/me'),
    logout: () => apiFetch('/auth/logout', { method: 'POST' }),
};

export const mediaApi = {
    list: (page = 1) => apiFetch(`/media?page=${page}`),
    show: (id) => apiFetch(`/media/${id}`),
    create: (formData) => apiFetch('/media', { method: 'POST', body: formData }),
    update: (id, formData) => {
        formData.set('_method', 'PATCH');
        return apiFetch(`/media/${id}`, { method: 'POST', body: formData });
    },
    remove: (id) => apiFetch(`/media/${id}`, { method: 'DELETE' }),
};

export const bookmarkApi = {
    list: (userId, page = 1) => apiFetch(`/users/${userId}/media?page=${page}`),
    attach: (userId, mediaId) => apiFetch(`/users/${userId}/media/${mediaId}`, { method: 'POST' }),
    detach: (userId, mediaId) => apiFetch(`/users/${userId}/media/${mediaId}`, { method: 'DELETE' }),
};

export const creatorApi = {
    list: (page = 1) => apiFetch(`/creator/contents?page=${page}`),
    show: (id) => apiFetch(`/creator/contents/${id}`),
    create: (formData) => apiFetch('/creator/contents', { method: 'POST', body: formData }),
    update: (id, formData) => {
        formData.set('_method', 'PATCH');
        return apiFetch(`/creator/contents/${id}`, { method: 'POST', body: formData });
    },
    remove: (id) => apiFetch(`/creator/contents/${id}`, { method: 'DELETE' }),
};

export const userApi = {
    list: (page = 1) => apiFetch(`/users?page=${page}`),
    show: (id) => apiFetch(`/users/${id}`),
    create: (payload) => apiFetch('/users', { method: 'POST', body: JSON.stringify(payload) }),
    update: (id, payload) => apiFetch(`/users/${id}`, { method: 'PATCH', body: JSON.stringify(payload) }),
    remove: (id) => apiFetch(`/users/${id}`, { method: 'DELETE' }),
};

export const roleApi = {
    list: () => apiFetch('/roles'),
    show: (id) => apiFetch(`/roles/${id}`),
};
