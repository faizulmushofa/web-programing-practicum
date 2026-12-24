import './input.css';

import { creatorApi } from './api/endpoints.js';
import { renderAdminPage } from './features/admin.js';
import { hydrateSession, initAuth } from './features/auth.js';
import { renderBookmarksPage } from './features/bookmarks.js';
import { hasCatalogSection, initCatalogFilters, loadMedia, renderCards } from './features/catalog.js';
import { renderStudioPage } from './features/mediaManager.js';

const menuButton = document.querySelector('#menu-button');
const mobileMenu = document.querySelector('#mobile-menu');
const contactForm = document.querySelector('#contact form');

menuButton?.addEventListener('click', () => {
    const isOpen = !mobileMenu.classList.toggle('hidden');
    menuButton.setAttribute('aria-expanded', isOpen);
});

if (contactForm) {
    contactForm.addEventListener('submit', (e) => {
        e.preventDefault();
        alert('Terima kasih! Pesan kamu sudah diterima.');
        contactForm.reset();
    });
}

if (window.lucide) {
    window.lucide.createIcons();
}

function refreshCurrentView() {
    renderCards();
    renderBookmarksPage();
    renderStudioPage(creatorApi, loadMedia);
    renderAdminPage(loadMedia);
}

initAuth(refreshCurrentView);
hydrateSession(refreshCurrentView);

if (hasCatalogSection()) {
    initCatalogFilters();
    loadMedia();
}
