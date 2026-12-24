export function clearFieldErrors(form) {
  form.querySelectorAll('.error-text').forEach((el) => {
    el.textContent = '';
  });
  form.querySelectorAll('[aria-invalid]').forEach((el) => {
    el.removeAttribute('aria-invalid');
  });
}

export function showFieldErrors(form, errors) {
  Object.entries(errors || {}).forEach(([field, messages]) => {
    const errorEl = form.querySelector(`#error-${field}`);
    const inputEl = form.querySelector(`[name="${field}"]`);
    if (errorEl) errorEl.textContent = messages[0];
    if (inputEl) inputEl.setAttribute('aria-invalid', 'true');
  });
}

export function setStatusBanner(bannerEl, message, type = '') {
  if (!message) {
    bannerEl.hidden = true;
    bannerEl.textContent = '';
    bannerEl.className = 'status-banner';
    return;
  }

  bannerEl.hidden = false;
  bannerEl.textContent = message;
  bannerEl.className = `status-banner ${type}`;
}

export function renderAuthState(elements, user) {
  const { authGuest, authUser, userNameEl, userRoleEl, bookFormCard, layoutEl } = elements;
  const isAdmin = user?.role === 'admin';

  authGuest.hidden = Boolean(user);
  authUser.hidden = !user;

  if (user) {
    userNameEl.textContent = user.name;
    userRoleEl.textContent = isAdmin ? 'Admin' : 'User';
    userRoleEl.className = isAdmin ? 'badge role-admin' : 'badge role-user';
  } else {
    userNameEl.textContent = '';
    userRoleEl.textContent = '';
  }

  bookFormCard.hidden = !isAdmin;
  layoutEl.classList.toggle('layout--single', !isAdmin);
}

export function setCatalogState(bookList, message, isError = false) {
  bookList.replaceChildren();
  const stateEl = document.createElement('p');
  stateEl.className = isError ? 'state-message error' : 'state-message';
  stateEl.textContent = message;
  bookList.appendChild(stateEl);
}

function createBookCard(book, { isAdmin, onDelete }) {
  const item = document.createElement('div');
  item.className = 'book-item';

  if (book.file_url) {
    const img = document.createElement('img');
    img.className = 'book-cover';
    img.src = book.file_url;
    img.alt = book.title;
    img.loading = 'lazy';
    item.appendChild(img);
  } else {
    const placeholder = document.createElement('div');
    placeholder.className = 'book-cover placeholder';
    placeholder.textContent = 'No Cover';
    item.appendChild(placeholder);
  }

  const info = document.createElement('div');
  info.className = 'book-info';

  const title = document.createElement('h3');
  title.className = 'book-title';
  title.textContent = book.title;

  const author = document.createElement('p');
  author.className = 'book-author';
  author.textContent = book.author;

  const badge = document.createElement('span');
  badge.className = book.is_available ? 'badge available' : 'badge borrowed';
  badge.textContent = book.is_available ? 'Tersedia' : 'Dipinjam';

  info.append(title, author, badge);
  item.appendChild(info);

  if (isAdmin) {
    const actions = document.createElement('div');
    actions.className = 'book-actions';

    const deleteBtn = document.createElement('button');
    deleteBtn.type = 'button';
    deleteBtn.className = 'btn-danger';
    deleteBtn.textContent = 'Hapus';
    deleteBtn.addEventListener('click', () => onDelete(book, deleteBtn));

    actions.appendChild(deleteBtn);
    item.appendChild(actions);
  }

  return item;
}

export function renderBooks(bookList, bookCount, books, options) {
  bookList.replaceChildren();
  bookCount.textContent = `${books.length} buku`;

  if (books.length === 0) {
    setCatalogState(bookList, 'Belum ada buku di database.');
    return;
  }

  const fragment = document.createDocumentFragment();
  // Tampilkan terbaru di atas agar buku yang baru ditambahkan langsung terlihat
  [...books].reverse().forEach((book) => {
    fragment.appendChild(createBookCard(book, options));
  });
  bookList.appendChild(fragment);
}
