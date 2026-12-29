(() => {
  'use strict';

  const API_BASE_URL = String(window.FLIPPLAY_CONFIG?.apiBaseUrl || 'http://127.0.0.1:8097').replace(/\/+$/, '');
  const TOKEN_KEY = 'flipplay_access_token';
  const USER_KEY = 'flipplay_current_user';
  const fallbackCovers = {
    Anime: 'assets/anime.jpg',
    Manga: 'assets/manga.jpg',
    Drama: 'assets/drama.jpg',
    'Light Novel': 'assets/light-novel.jpg'
  };

  const elements = {
    authActions: document.getElementById('authActions'),
    openLogin: document.getElementById('openLogin'),
    openRegister: document.getElementById('openRegister'),
    userActions: document.getElementById('userActions'),
    userBadge: document.getElementById('userBadge'),
    logoutButton: document.getElementById('logoutButton'),
    studioNavItem: document.getElementById('studioNavItem'),
    mobileStudioNavItem: document.getElementById('mobileStudioNavItem'),
    mobileAuthActions: document.getElementById('mobileAuthActions'),
    mobileOpenLogin: document.getElementById('mobileOpenLogin'),
    mobileOpenRegister: document.getElementById('mobileOpenRegister'),
    heroRegister: document.getElementById('heroRegister'),
    catalogueStatus: document.getElementById('catalogueStatus'),
    catalogSearch: document.getElementById('catalogSearch'),
    mediaGrid: document.getElementById('mediaGrid'),
    studio: document.getElementById('creatorStudio'),
    studioStatus: document.getElementById('studioStatus'),
    studioList: document.getElementById('studioList'),
    mediaForm: document.getElementById('mediaForm'),
    mediaFormTitle: document.getElementById('mediaFormTitle'),
    mediaId: document.getElementById('mediaId'),
    mediaTitle: document.getElementById('mediaTitle'),
    mediaCategory: document.getElementById('mediaCategory'),
    mediaYear: document.getElementById('mediaYear'),
    mediaGenre: document.getElementById('mediaGenre'),
    mediaSynopsis: document.getElementById('mediaSynopsis'),
    mediaCover: document.getElementById('mediaCover'),
    mediaFormMessage: document.getElementById('mediaFormMessage'),
    mediaSubmit: document.getElementById('mediaSubmit'),
    cancelEdit: document.getElementById('cancelEdit'),
    authDialog: document.getElementById('authDialog'),
    authForm: document.getElementById('authForm'),
    authTitle: document.getElementById('authTitle'),
    authDescription: document.getElementById('authDescription'),
    registerNameWrap: document.getElementById('registerNameWrap'),
    registerPasswordConfirmWrap: document.getElementById('registerPasswordConfirmWrap'),
    authName: document.getElementById('authName'),
    authEmail: document.getElementById('authEmail'),
    authPassword: document.getElementById('authPassword'),
    authPasswordConfirm: document.getElementById('authPasswordConfirm'),
    authMessage: document.getElementById('authMessage'),
    authSubmit: document.getElementById('authSubmit'),
    switchAuthMode: document.getElementById('switchAuthMode'),
    closeAuth: document.getElementById('closeAuth'),
    toast: document.getElementById('toast')
  };

  let token = localStorage.getItem(TOKEN_KEY) || '';
  let currentUser = readStoredUser();
  let catalogue = [];
  let studioItems = [];
  let authMode = 'login';
  let toastTimer = 0;

  function readStoredUser() {
    try {
      const value = JSON.parse(localStorage.getItem(USER_KEY) || 'null');
      return value && typeof value === 'object' ? value : null;
    } catch {
      return null;
    }
  }

  function saveSession(accessToken, user) {
    token = accessToken;
    currentUser = user;
    localStorage.setItem(TOKEN_KEY, accessToken);
    localStorage.setItem(USER_KEY, JSON.stringify(user));
    updateSessionUI();
  }

  function clearSession() {
    token = '';
    currentUser = null;
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(USER_KEY);
    studioItems = [];
    elements.studio.hidden = true;
    elements.studioList.replaceChildren();
    updateSessionUI();
  }

  function isCreator() {
    return Boolean(token && currentUser?.role === 'creator');
  }

  function updateSessionUI() {
    const signedIn = Boolean(token && currentUser);
    elements.authActions.hidden = signedIn;
    elements.mobileAuthActions.hidden = signedIn;
    elements.userActions.hidden = !signedIn;
    elements.studioNavItem.hidden = !isCreator();
    elements.mobileStudioNavItem.hidden = !isCreator();
    if (signedIn) {
      elements.userBadge.textContent = `${currentUser.name || currentUser.email} · ${currentUser.role}`;
    }
    if (!isCreator()) elements.studio.hidden = true;
    renderCatalogue();
  }

  function showToast(message) {
    elements.toast.textContent = message;
    elements.toast.hidden = false;
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => { elements.toast.hidden = true; }, 4400);
  }

  function setMessage(element, message = '', kind = '') {
    element.textContent = message;
    element.classList.toggle('is-error', kind === 'error');
    element.classList.toggle('is-success', kind === 'success');
  }

  function clearFieldErrors(form) {
    form.querySelectorAll('[data-error-for]').forEach((node) => { node.textContent = ''; });
  }

  function showValidationErrors(form, errors) {
    clearFieldErrors(form);
    if (!errors || typeof errors !== 'object') return false;
    let found = false;
    Object.entries(errors).forEach(([field, messages]) => {
      const output = Array.from(form.querySelectorAll('[data-error-for]')).find((node) => node.dataset.errorFor === field);
      if (!output) return;
      output.textContent = Array.isArray(messages) ? messages.join(' ') : String(messages);
      found = true;
    });
    return found;
  }

  class ApiError extends Error {
    constructor(message, status, errors = null) {
      super(message);
      this.name = 'ApiError';
      this.status = status;
      this.errors = errors;
    }
  }

  async function apiFetch(path, options = {}) {
    const {
      method = 'GET',
      body = null,
      auth = true,
      headers: suppliedHeaders = {},
      ...fetchOptions
    } = options;
    const headers = new Headers(suppliedHeaders);
    headers.set('Accept', 'application/json');

    let requestBody = body;
    const isFormData = typeof FormData !== 'undefined' && body instanceof FormData;
    if (auth && token) headers.set('Authorization', `Bearer ${token}`);
    if (body !== null && body !== undefined && !isFormData && typeof body !== 'string' && !(body instanceof Blob)) {
      headers.set('Content-Type', 'application/json');
      requestBody = JSON.stringify(body);
    }

    let response;
    try {
      response = await fetch(`${API_BASE_URL}${path}`, {
        ...fetchOptions,
        method,
        headers,
        body: requestBody
      });
    } catch (error) {
      throw new ApiError(`API tidak dapat dijangkau di ${API_BASE_URL}. Pastikan server Laravel sedang berjalan.`, 0);
    }

    let payload = null;
    if (response.status !== 204) {
      const contentType = response.headers.get('content-type') || '';
      if (contentType.includes('application/json')) {
        try { payload = await response.json(); } catch { payload = null; }
      } else {
        try { payload = await response.text(); } catch { payload = null; }
      }
    }

    if (!response.ok) {
      if (response.status === 401 && auth) handleExpiredSession();
      const message = payload && typeof payload === 'object' && payload.message
        ? payload.message
        : `Request gagal dengan status ${response.status}.`;
      throw new ApiError(message, response.status, payload?.errors || null);
    }
    return payload;
  }

  function handleExpiredSession() {
    clearSession();
    showToast('Sesi berakhir. Silakan login kembali.');
    openAuth('login', 'Sesi login kamu berakhir. Masuk kembali untuk melanjutkan.');
  }

  function openAuth(mode, message = '') {
    authMode = mode;
    clearFieldErrors(elements.authForm);
    elements.authForm.reset();
    elements.authTitle.textContent = mode === 'register' ? 'Buat akun' : 'Masuk';
    elements.authDescription.textContent = mode === 'register'
      ? 'Daftar sebagai pengguna FlipPlay.'
      : 'Masuk untuk menyimpan ceritamu dan membuka fitur sesuai role.';
    elements.registerNameWrap.hidden = mode !== 'register';
    elements.registerPasswordConfirmWrap.hidden = mode !== 'register';
    elements.authName.required = mode === 'register';
    elements.authPasswordConfirm.required = mode === 'register';
    elements.authPassword.autocomplete = mode === 'register' ? 'new-password' : 'current-password';
    elements.authSubmit.textContent = mode === 'register' ? 'Daftar dan masuk' : 'Masuk';
    elements.switchAuthMode.textContent = mode === 'register'
      ? 'Sudah punya akun? Masuk'
      : 'Belum punya akun? Daftar';
    setMessage(elements.authMessage, message, message ? 'error' : '');
    if (!elements.authDialog.open) elements.authDialog.showModal();
  }

  function coverFallback(category) {
    return fallbackCovers[category] || fallbackCovers.Anime;
  }

  function makeButton(label, className, action, id) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = className;
    button.textContent = label;
    button.dataset.action = action;
    button.dataset.mediaId = String(id);
    return button;
  }

  function createMediaCard(media, allowManage = false) {
    const card = document.createElement('article');
    card.className = 'api-media-card';

    const coverWrap = document.createElement('div');
    coverWrap.className = 'api-cover-wrap';
    const image = document.createElement('img');
    image.className = 'api-cover';
    image.alt = `Cover ${media.title || 'media FlipPlay'}`;
    image.loading = 'lazy';
    image.src = media.cover_url || coverFallback(media.category);
    image.addEventListener('error', () => {
      if (image.dataset.fallbackApplied) return;
      image.dataset.fallbackApplied = 'true';
      image.src = coverFallback(media.category);
    });
    const category = document.createElement('span');
    category.className = 'api-category-pill';
    category.textContent = media.category || 'Media';
    coverWrap.append(image, category);

    const content = document.createElement('div');
    content.className = 'api-card-content';
    const meta = document.createElement('div');
    meta.className = 'api-card-meta';
    const year = document.createElement('span');
    year.textContent = media.release_year || 'Tahun tidak diketahui';
    const id = document.createElement('span');
    id.textContent = `#${media.id}`;
    meta.append(year, id);
    const title = document.createElement('h3');
    title.textContent = media.title || 'Tanpa judul';
    const genre = document.createElement('p');
    genre.className = 'api-card-genre';
    genre.textContent = media.genre || '';
    const synopsis = document.createElement('p');
    synopsis.className = 'api-card-synopsis';
    synopsis.textContent = media.synopsis || 'Belum ada sinopsis.';
    content.append(meta, title, genre, synopsis);

    if (allowManage) {
      const actions = document.createElement('div');
      actions.className = 'api-card-actions';
      actions.append(
        makeButton('Edit', 'api-button api-button-quiet', 'edit', media.id),
        makeButton('Hapus', 'api-button api-button-quiet api-button-danger', 'delete', media.id)
      );
      content.append(actions);
    }
    card.append(coverWrap, content);
    return card;
  }

  function renderCatalogue() {
    const query = elements.catalogSearch.value.trim().toLocaleLowerCase('id');
    const filtered = catalogue.filter((media) => {
      const searchText = [media.title, media.category, media.genre, media.synopsis].join(' ').toLocaleLowerCase('id');
      return searchText.includes(query);
    });
    elements.mediaGrid.replaceChildren();
    if (!filtered.length) {
      const empty = document.createElement('p');
      empty.className = 'api-empty';
      empty.textContent = query ? 'Belum ada konten yang cocok dengan pencarian.' : 'Katalog belum memiliki konten.';
      elements.mediaGrid.append(empty);
    } else {
      const fragment = document.createDocumentFragment();
      filtered.forEach((media) => fragment.append(createMediaCard(media, isCreator())));
      elements.mediaGrid.append(fragment);
    }
  }

  async function loadCatalogue() {
    elements.catalogueStatus.classList.remove('is-error', 'is-success');
    elements.catalogueStatus.textContent = 'Memuat katalog dari API…';
    try {
      const response = await apiFetch('/api/media', { auth: false });
      catalogue = Array.isArray(response) ? response : (Array.isArray(response?.data) ? response.data : []);
      elements.catalogueStatus.textContent = `${catalogue.length} konten dimuat dari katalog FlipPlay.`;
      elements.catalogueStatus.classList.add('is-success');
      renderCatalogue();
    } catch (error) {
      catalogue = [];
      elements.catalogueStatus.textContent = error.message;
      elements.catalogueStatus.classList.add('is-error');
      renderCatalogue();
    }
  }

  function renderStudioList() {
    elements.studioList.replaceChildren();
    if (!studioItems.length) {
      const empty = document.createElement('p');
      empty.className = 'api-empty';
      empty.textContent = 'Belum ada konten untuk dikelola.';
      elements.studioList.append(empty);
      return;
    }
    const fragment = document.createDocumentFragment();
    studioItems.forEach((media) => {
      const row = document.createElement('article');
      row.className = 'api-studio-row';
      const info = document.createElement('div');
      info.className = 'api-studio-row-info';
      const title = document.createElement('strong');
      title.textContent = media.title || 'Tanpa judul';
      const meta = document.createElement('span');
      meta.textContent = `${media.category || 'Media'} · ${media.release_year || '—'}`;
      info.append(title, meta);
      const actions = document.createElement('div');
      actions.className = 'api-studio-row-actions';
      actions.append(
        makeButton('Edit', 'api-button api-button-quiet', 'edit', media.id),
        makeButton('Hapus', 'api-button api-button-quiet api-button-danger', 'delete', media.id)
      );
      row.append(info, actions);
      fragment.append(row);
    });
    elements.studioList.append(fragment);
  }

  async function loadStudio() {
    if (!isCreator() || !token) return;
    elements.studioStatus.textContent = 'Memuat konten creator…';
    try {
      const response = await apiFetch('/api/creator/studio/media');
      studioItems = Array.isArray(response) ? response : (Array.isArray(response?.data) ? response.data : []);
      elements.studioStatus.textContent = `${studioItems.length} konten siap dikelola.`;
      renderStudioList();
      renderCatalogue();
    } catch (error) {
      elements.studioStatus.textContent = error.message;
      showToast(error.status === 403 ? 'Role akun ini tidak memiliki akses Creator Studio.' : error.message);
    }
  }

  function resetMediaForm() {
    elements.mediaForm.reset();
    elements.mediaId.value = '';
    elements.mediaFormTitle.textContent = 'Tambah konten';
    elements.mediaSubmit.textContent = 'Tambah konten';
    elements.cancelEdit.hidden = true;
    clearFieldErrors(elements.mediaForm);
    setMessage(elements.mediaFormMessage, '');
  }

  function startEditing(mediaId) {
    const media = studioItems.find((item) => String(item.id) === String(mediaId));
    if (!media) return;
    elements.studio.hidden = false;
    elements.mediaId.value = String(media.id);
    elements.mediaTitle.value = media.title || '';
    elements.mediaCategory.value = media.category || 'Anime';
    elements.mediaYear.value = media.release_year || '';
    elements.mediaGenre.value = media.genre || '';
    elements.mediaSynopsis.value = media.synopsis || '';
    elements.mediaCover.value = '';
    elements.mediaFormTitle.textContent = `Edit: ${media.title || 'konten'}`;
    elements.mediaSubmit.textContent = 'Simpan perubahan';
    elements.cancelEdit.hidden = false;
    clearFieldErrors(elements.mediaForm);
    setMessage(elements.mediaFormMessage, 'Pilih cover baru jika ingin mengganti gambar yang tersimpan.');
    elements.studio.scrollIntoView({ behavior: 'smooth', block: 'start' });
    elements.mediaTitle.focus({ preventScroll: true });
  }

  async function saveMedia(event) {
    event.preventDefault();
    clearFieldErrors(elements.mediaForm);
    setMessage(elements.mediaFormMessage, 'Menyimpan konten…');
    const editingId = elements.mediaId.value;
    const formData = new FormData();
    formData.append('title', elements.mediaTitle.value.trim());
    formData.append('category', elements.mediaCategory.value);
    formData.append('release_year', elements.mediaYear.value);
    formData.append('genre', elements.mediaGenre.value.trim());
    formData.append('synopsis', elements.mediaSynopsis.value.trim());
    if (elements.mediaCover.files[0]) formData.append('cover', elements.mediaCover.files[0]);
    if (editingId) formData.append('_method', 'PATCH');

    const previousLabel = elements.mediaSubmit.textContent;
    elements.mediaSubmit.disabled = true;
    elements.mediaSubmit.textContent = editingId ? 'Menyimpan…' : 'Menambahkan…';
    try {
      const endpoint = editingId
        ? `/api/creator/studio/media/${encodeURIComponent(editingId)}`
        : '/api/creator/studio/media';
      await apiFetch(endpoint, { method: 'POST', body: formData });
      resetMediaForm();
      showToast(editingId ? 'Konten berhasil diperbarui.' : 'Konten berhasil ditambahkan.');
      await Promise.all([loadCatalogue(), loadStudio()]);
    } catch (error) {
      if (error.status === 422) {
        showValidationErrors(elements.mediaForm, error.errors);
        setMessage(elements.mediaFormMessage, error.message || 'Periksa kembali isian yang ditandai.', 'error');
      } else if (error.status === 403) {
        setMessage(elements.mediaFormMessage, 'Akses ditolak. Fitur ini hanya untuk creator.', 'error');
      } else {
        setMessage(elements.mediaFormMessage, error.message, 'error');
      }
    } finally {
      elements.mediaSubmit.disabled = false;
      if (elements.mediaSubmit.textContent === 'Menyimpan…' || elements.mediaSubmit.textContent === 'Menambahkan…') {
        elements.mediaSubmit.textContent = previousLabel;
      }
    }
  }

  async function deleteMedia(mediaId, triggerButton = null) {
    const media = studioItems.find((item) => String(item.id) === String(mediaId));
    if (!media || !window.confirm(`Hapus “${media.title}” dari FlipPlay?`)) return;
    const previousLabel = triggerButton?.textContent || 'Hapus';
    if (triggerButton) {
      triggerButton.disabled = true;
      triggerButton.textContent = 'Menghapus…';
    }
    elements.studioStatus.textContent = 'Menghapus konten…';
    try {
      await apiFetch(`/api/creator/studio/media/${encodeURIComponent(media.id)}`, { method: 'DELETE' });
      if (String(elements.mediaId.value) === String(media.id)) resetMediaForm();
      showToast('Konten berhasil dihapus.');
      await Promise.all([loadCatalogue(), loadStudio()]);
    } catch (error) {
      showToast(error.status === 403 ? 'Akses ditolak. Fitur ini hanya untuk creator.' : error.message);
    } finally {
      if (triggerButton) {
        triggerButton.disabled = false;
        triggerButton.textContent = previousLabel;
      }
    }
  }

  function handleMediaAction(event) {
    const button = event.target.closest('button[data-action][data-media-id]');
    if (!button || !isCreator()) return;
    if (button.dataset.action === 'edit') startEditing(button.dataset.mediaId);
    if (button.dataset.action === 'delete') void deleteMedia(button.dataset.mediaId, button);
  }

  async function submitAuth(event) {
    event.preventDefault();
    clearFieldErrors(elements.authForm);
    setMessage(elements.authMessage, authMode === 'register' ? 'Membuat akun…' : 'Memeriksa akun…');
    elements.authSubmit.disabled = true;
    elements.authSubmit.textContent = authMode === 'register' ? 'Mendaftarkan…' : 'Memproses…';
    try {
      const isRegister = authMode === 'register';
      const payload = {
        email: elements.authEmail.value.trim(),
        password: elements.authPassword.value
      };
      if (isRegister) {
        payload.name = elements.authName.value.trim();
        payload.password_confirmation = elements.authPasswordConfirm.value;
      }
      const response = await apiFetch(isRegister ? '/api/auth/register' : '/api/auth/login', {
        method: 'POST',
        body: payload,
        auth: false
      });
      if (!response?.access_token || !response?.data) throw new ApiError('Respons login tidak berisi token atau profil.', 200);
      saveSession(response.access_token, response.data);
      elements.authDialog.close();
      showToast(isRegister ? 'Akun dibuat. Kamu sudah masuk sebagai user.' : `Selamat datang, ${response.data.name}.`);
      if (isCreator()) {
        elements.studio.hidden = false;
        await loadStudio();
      }
    } catch (error) {
      if (error.status === 422) {
        showValidationErrors(elements.authForm, error.errors);
        setMessage(elements.authMessage, error.message || 'Periksa input yang ditandai.', 'error');
      } else {
        setMessage(elements.authMessage, error.status === 401 ? 'Email atau password tidak cocok.' : error.message, 'error');
      }
    } finally {
      elements.authSubmit.disabled = false;
      elements.authSubmit.textContent = authMode === 'register' ? 'Daftar dan masuk' : 'Masuk';
    }
  }

  async function logout() {
    elements.logoutButton.disabled = true;
    elements.logoutButton.textContent = 'Keluar…';
    try {
      await apiFetch('/api/auth/logout', { method: 'POST' });
    } catch (error) {
      if (error.status !== 401) showToast(`Token dihapus dari browser. ${error.message}`);
    } finally {
      clearSession();
      elements.logoutButton.disabled = false;
      elements.logoutButton.textContent = 'Keluar';
      showToast('Kamu sudah keluar dari FlipPlay.');
    }
  }

  function guardStudioRoute() {
    if (window.location.hash !== '#creatorStudio' || isCreator()) return;
    window.history.replaceState({}, '', `${window.location.pathname}${window.location.search}#konten`);
    if (!token) {
      openAuth('login', 'Login sebagai creator untuk membuka Creator Studio.');
    } else {
      showToast('Creator Studio hanya tersedia untuk role creator.');
    }
  }

  async function restoreSession() {
    updateSessionUI();
    if (!token) return;
    try {
      const response = await apiFetch('/api/me');
      const user = response?.data || response;
      if (user && typeof user === 'object') {
        currentUser = user;
        localStorage.setItem(USER_KEY, JSON.stringify(user));
        updateSessionUI();
        if (isCreator()) {
          elements.studio.hidden = false;
          await loadStudio();
        }
      }
    } catch (error) {
      if (error.status !== 401 && error.status !== 0) showToast(error.message);
    }
  }

  elements.openLogin.addEventListener('click', () => openAuth('login'));
  elements.openRegister.addEventListener('click', () => openAuth('register'));
  elements.mobileOpenLogin.addEventListener('click', () => openAuth('login'));
  elements.mobileOpenRegister.addEventListener('click', () => openAuth('register'));
  elements.heroRegister.addEventListener('click', () => openAuth(token ? 'login' : 'register'));
  elements.closeAuth.addEventListener('click', () => elements.authDialog.close());
  elements.switchAuthMode.addEventListener('click', () => openAuth(authMode === 'login' ? 'register' : 'login'));
  elements.authForm.addEventListener('submit', submitAuth);
  elements.logoutButton.addEventListener('click', logout);
  elements.catalogSearch.addEventListener('input', renderCatalogue);
  elements.mediaForm.addEventListener('submit', saveMedia);
  elements.cancelEdit.addEventListener('click', resetMediaForm);
  elements.mediaGrid.addEventListener('click', handleMediaAction);
  elements.studioList.addEventListener('click', handleMediaAction);
  window.addEventListener('hashchange', guardStudioRoute);

  void (async () => {
    await Promise.all([restoreSession(), loadCatalogue()]);
    guardStudioRoute();
  })();
})();
