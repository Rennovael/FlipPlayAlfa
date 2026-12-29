const btn = document.getElementById('menuBtn');
const menu = document.getElementById('mobileMenu');

if (btn && menu) {
  btn.addEventListener('click', () => {
    const isHidden = menu.classList.toggle('hidden');
    btn.setAttribute('aria-expanded', String(!isHidden));
  });

  menu.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => {
      menu.classList.add('hidden');
      btn.setAttribute('aria-expanded', 'false');
    });
  });
}

const form = document.getElementById('contactForm');
const status = document.getElementById('formStatus');

if (form && status) {
  form.addEventListener('submit', (event) => {
    event.preventDefault();

    const name = document.getElementById('nama').value.trim();
    const email = document.getElementById('email').value.trim();

    if (!name || !/^\S+@\S+\.\S+$/.test(email)) {
      status.textContent = 'Isi nama dan email yang valid dulu.';
      return;
    }

    status.textContent = `Terkirim. Terima kasih, ${name}!`;
    form.reset();
  });
}


/* ==========================================================
   Modul 2: The Vibe Grid
   Ditambahkan sebagai fitur terpisah; fitur menu dan form
   kontak yang sudah ada tetap dipertahankan.
   ========================================================== */
(() => {
  const grid = document.getElementById('vibeGrid');
  if (!grid) return;

  const API_URL = "https://api.tenrai.org/v1/anime";
  const search = document.getElementById('vibeSearch');
  const auraFilters = document.getElementById('vibeAuraFilters');
  const loading = document.getElementById('vibeLoading');
  const errorBox = document.getElementById('vibeError');
  const errorMessage = document.getElementById('vibeErrorMessage');
  const empty = document.getElementById('vibeEmpty');
  const resultCount = document.getElementById('vibeResultCount');
  const retry = document.getElementById('vibeRetry');
  const reset = document.getElementById('vibeReset');
  const loadMore = document.getElementById('vibeLoadMore');

  let animeData = [];
  let selectedAura = 'all';
  let visibleLimit = 12;
  let requestInProgress = false;

  // Data contoh lokal: digunakan hanya jika API tidak dapat dijangkau.
  const fallbackAnimeData = [
    {
      mal_id: 16498, title: 'Attack on Titan', title_english: 'Attack on Titan',
      score: 8.5, year: 2013, episodes: 25, status: 'Finished Airing',
      genres: [{name:'Action'},{name:'Drama'}], themes: [{name:'Military'}],
      synopsis: 'Manusia berjuang bertahan hidup di balik tembok yang melindungi mereka dari Titan.',
      url: 'https://myanimelist.net/anime/16498/Shingeki_no_Kyojin',
      images: {jpg: {image_url: '', large_image_url: ''}}
    },
    {
      mal_id: 5114, title: 'Fullmetal Alchemist: Brotherhood',
      title_english: 'Fullmetal Alchemist: Brotherhood', score: 9.1,
      year: 2009, episodes: 64, status: 'Finished Airing',
      genres: [{name:'Action'},{name:'Adventure'}], themes: [{name:'Military'}],
      synopsis: 'Dua bersaudara mencari cara memperbaiki kesalahan eksperimen alkimia.',
      url: 'https://myanimelist.net/anime/5114/Fullmetal_Alchemist__Brotherhood',
      images: {jpg: {image_url: '', large_image_url: ''}}
    },
    {
      mal_id: 9253, title: 'Steins;Gate', title_english: 'Steins;Gate',
      score: 9.0, year: 2011, episodes: 24, status: 'Finished Airing',
      genres: [{name:'Drama'},{name:'Sci-Fi'}], themes: [{name:'Psychological'}],
      synopsis: 'Eksperimen sekelompok teman membawa mereka ke dalam misteri perjalanan waktu.',
      url: 'https://myanimelist.net/anime/9253/Steins_Gate',
      images: {jpg: {image_url: '', large_image_url: ''}}
    },
    {
      mal_id: 1, title: 'Cowboy Bebop', title_english: 'Cowboy Bebop',
      score: 8.75, year: 1998, episodes: 26, status: 'Finished Airing',
      genres: [{name:'Action'},{name:'Sci-Fi'}], themes: [{name:'Space'}],
      synopsis: 'Sekelompok pemburu hadiah menjelajahi ruang angkasa sambil menghadapi masa lalu.',
      url: 'https://myanimelist.net/anime/1/Cowboy_Bebop',
      images: {jpg: {image_url: '', large_image_url: ''}}
    },
    {
      mal_id: 20, title: 'Naruto', title_english: 'Naruto',
      score: 8.0, year: 2002, episodes: 220, status: 'Finished Airing',
      genres: [{name:'Action'},{name:'Adventure'}], themes: [{name:'Ninja'}],
      synopsis: 'Ninja muda berusaha mendapatkan pengakuan dan mengejar impiannya menjadi Hokage.',
      url: 'https://myanimelist.net/anime/20/Naruto',
      images: {jpg: {image_url: '', large_image_url: ''}}
    },
    {
      mal_id: 33352, title: 'Violet Evergarden', title_english: 'Violet Evergarden',
      score: 8.6, year: 2018, episodes: 13, status: 'Finished Airing',
      genres: [{name:'Drama'}], themes: [{name:'Emotional'}],
      synopsis: 'Seorang mantan tentara belajar memahami perasaan manusia melalui surat.',
      url: 'https://myanimelist.net/anime/33352/Violet_Evergarden',
      images: {jpg: {image_url: '', large_image_url: ''}}
    },
    {
      mal_id: 23273, title: 'Your Lie in April', title_english: 'Your Lie in April',
      score: 8.6, year: 2014, episodes: 22, status: 'Finished Airing',
      genres: [{name:'Drama'},{name:'Romance'}], themes: [{name:'Music'}],
      synopsis: 'Seorang pianis muda kembali menemukan musik dan emosi setelah bertemu pemain biola.',
      url: 'https://myanimelist.net/anime/23273/Shigatsu_wa_Kimi_no_Uso',
      images: {jpg: {image_url: '', large_image_url: ''}}
    },
    {
      mal_id: 11061, title: 'Hunter x Hunter (2011)', title_english: 'Hunter x Hunter (2011)',
      score: 9.0, year: 2011, episodes: 148, status: 'Finished Airing',
      genres: [{name:'Action'},{name:'Adventure'}], themes: [{name:'Super Power'}],
      synopsis: 'Gon memulai perjalanan untuk menjadi Hunter dan menemukan ayahnya.',
      url: 'https://myanimelist.net/anime/11061/Hunter_x_Hunter_2011',
      images: {jpg: {image_url: '', large_image_url: ''}}
    }
  ];


  const safeText = (value = '') => String(value).replace(/[&<>"']/g, (char) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  })[char]);

  // Filter aura bekerja pada data yang sudah diambil, tanpa request baru.
  function matchesAura(anime, aura) {
    const genreNames = (anime.genres || []).map((item) => item.name.toLowerCase());
    const themeNames = (anime.themes || []).map((item) => item.name.toLowerCase());
    const combined = [...genreNames, ...themeNames].join(' ');
    const title = `${anime.title || ''} ${anime.title_english || ''}`.toLowerCase();

    if (aura === 'energy') {
      return /action|adventure|sports|martial arts|super power|military|fantasy/.test(combined);
    }
    if (aura === 'melancholy') {
      return /drama|romance|tragedy|psychological|music|supernatural/.test(combined)
        || /your lie|silent voice|violet evergarden|clannad|grave of the fireflies/.test(title);
    }
    if (aura === 'binge') {
      return anime.status === 'Finished Airing'
        && Number(anime.episodes) > 0
        && Number(anime.episodes) <= 26;
    }
    return true;
  }

  function getFilteredData() {
    const keyword = search.value.trim().toLowerCase();
    return animeData.filter((anime) => {
      const titleMatches = !keyword || [
        anime.title, anime.title_english, anime.title_japanese
      ].filter(Boolean).some((title) => title.toLowerCase().includes(keyword));
      return titleMatches && matchesAura(anime, selectedAura);
    });
  }

  // Template literal digunakan untuk menyusun card secara dinamis.
  function renderGrid() {
    const filtered = getFilteredData();
    const shown = filtered.slice(0, visibleLimit);

    grid.innerHTML = shown.map((anime) => {
      const title = anime.title || 'Judul tidak tersedia';
      const poster = anime.images?.jpg?.large_image_url || anime.images?.jpg?.image_url || '';
      const score = anime.score ? Number(anime.score).toFixed(1) : 'N/A';
      const year = anime.year || anime.aired?.prop?.from?.year || 'Tahun tidak diketahui';
      const episodes = anime.episodes || 'TBA';
      const genres = (anime.genres || []).slice(0, 2).map((item) => item.name).join(' · ') || 'Anime';
      const synopsis = anime.synopsis || 'Sinopsis belum tersedia.';
      const detailUrl = anime.url || '#';

      return `
        <article class="vibe-card">
          <a class="vibe-poster-link" href="${safeText(detailUrl)}" target="_blank" rel="noopener noreferrer"
             aria-label="Lihat ${safeText(title)} di MyAnimeList">
            ${poster
              ? `<img class="vibe-poster" src="${safeText(poster)}" alt="Poster ${safeText(title)}" loading="lazy">`
              : '<span class="vibe-poster-placeholder">FLIPPLAY</span>'}
            <span class="vibe-score">★ ${safeText(score)}</span>
          </a>
          <div class="vibe-card-content">
            <div class="vibe-meta"><span>${safeText(year)}</span><span>${safeText(episodes)} episode</span></div>
            <h3 class="vibe-card-title">${safeText(title)}</h3>
            <p class="vibe-genres">${safeText(genres)}</p>
            <p class="vibe-synopsis">${safeText(synopsis)}</p>
          </div>
        </article>`;
    }).join('');

    resultCount.textContent = `${filtered.length} judul ditemukan`;
    empty.hidden = filtered.length !== 0;
    loadMore.hidden = filtered.length <= visibleLimit;
  }

  async function loadAnime() {
    if (requestInProgress) return;
    requestInProgress = true;
    loading.hidden = false;
    errorBox.hidden = true;
    empty.hidden = true;
    grid.innerHTML = '';
    loadMore.hidden = true;
    resultCount.textContent = 'Memuat data...';
    retry.disabled = true;

    try {
      const controller = new AbortController();
      const timeoutId = setTimeout(() => controller.abort(), 10000);
      let response;
      try {
        response = await fetch(API_URL, {
          headers: { Accept: 'application/json' },
          signal: controller.signal
        });
      } finally {
        clearTimeout(timeoutId);
      }
      if (!response.ok) throw new Error(`HTTP ${response.status}`);
      const payload = await response.json();
      const records = Array.isArray(payload)
        ? payload
        : Array.isArray(payload.data)
          ? payload.data
          : Array.isArray(payload.results)
            ? payload.results
            : Array.isArray(payload.anime)
              ? payload.anime
              : null;

      if (!records) throw new Error('Format data API tidak dikenali.');

      // Menyesuaikan beberapa nama field umum ke format yang dipakai card.
      animeData = records.map((item) => ({
        ...item,
        title: item.title || item.name || item.titleEnglish || item.title_english || 'Judul tidak tersedia',
        title_english: item.title_english || item.titleEnglish || item.englishTitle || '',
        title_japanese: item.title_japanese || item.titleJapanese || '',
        score: item.score ?? item.rating ?? item.averageScore ?? null,
        year: item.year || item.release_year || item.releaseYear || null,
        episodes: item.episodes || item.episodeCount || item.totalEpisodes || null,
        status: item.status || item.airingStatus || '',
        genres: Array.isArray(item.genres)
          ? item.genres.map((g) => typeof g === 'string' ? { name: g } : g)
          : [],
        themes: Array.isArray(item.themes)
          ? item.themes.map((g) => typeof g === 'string' ? { name: g } : g)
          : [],
        synopsis: item.synopsis || item.description || item.overview || '',
        url: item.url || item.link || item.siteUrl || '#',
        images: item.images || {
          jpg: {
            image_url: item.image || item.poster || item.coverImage || '',
            large_image_url: item.image || item.poster || item.coverImage || ''
          }
        }
      }));

      visibleLimit = 12;
      renderGrid();
    } catch (err) {
      console.warn('API tidak dapat dijangkau. Menggunakan data contoh lokal.', err);
      animeData = fallbackAnimeData;
      visibleLimit = 12;
      renderGrid();
      errorMessage.textContent = 'API tidak merespons. Data contoh lokal ditampilkan agar pencarian dan filter tetap dapat dicoba.';
      errorBox.hidden = false;
      resultCount.textContent = `${getFilteredData().length} judul contoh (mode offline)`;
    } finally {
      loading.hidden = true;
      retry.disabled = false;
      requestInProgress = false;
    }
  }

  // Event handling 1: unified search memfilter judul secara real-time.
  search.addEventListener('input', () => {
    visibleLimit = 12;
    renderGrid();
  });

  // Event handling 2: klik tombol aura untuk menyaring hasil.
  auraFilters.addEventListener('click', (event) => {
    const button = event.target.closest('button[data-aura]');
    if (!button) return;
    selectedAura = button.dataset.aura;
    auraFilters.querySelectorAll('button[data-aura]').forEach((item) => {
      const active = item === button;
      item.classList.toggle('active', active);
      item.setAttribute('aria-pressed', String(active));
    });
    visibleLimit = 12;
    renderGrid();
  });

  loadMore.addEventListener('click', () => {
    visibleLimit += 12;
    renderGrid();
  });

  reset.addEventListener('click', () => {
    search.value = '';
    selectedAura = 'all';
    visibleLimit = 12;
    auraFilters.querySelectorAll('button[data-aura]').forEach((item) => {
      const active = item.dataset.aura === 'all';
      item.classList.toggle('active', active);
      item.setAttribute('aria-pressed', String(active));
    });
    renderGrid();
  });

  retry.addEventListener('click', loadAnime);
  loadAnime();
})();
