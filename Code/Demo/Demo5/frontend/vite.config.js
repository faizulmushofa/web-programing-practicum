import { resolve } from 'node:path';
import { defineConfig } from 'vite';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [tailwindcss()],
    build: {
        rollupOptions: {
            input: {
                main: resolve(__dirname, 'index.html'),
                discover: resolve(__dirname, 'discover.html'),
                contact: resolve(__dirname, 'contact.html'),
                login: resolve(__dirname, 'login.html'),
                register: resolve(__dirname, 'register.html'),
                bookmarks: resolve(__dirname, 'bookmarks.html'),
                studio: resolve(__dirname, 'studio.html'),
                admin: resolve(__dirname, 'admin.html'),
            },
        },
    },
    server: {
        port: 5173,
    },
});
