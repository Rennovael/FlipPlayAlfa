<?php
declare(strict_types=1);

use FlipPlay\Anime;
use FlipPlay\Drama;
use FlipPlay\LightNovel;
use FlipPlay\Manga;
use FlipPlay\Media;
use FlipPlay\MediaCatalog;
use FlipPlay\UserCollection;

session_start();

require_once __DIR__ . '/app/Media.php';
require_once __DIR__ . '/app/Anime.php';
require_once __DIR__ . '/app/Manga.php';
require_once __DIR__ . '/app/Drama.php';
require_once __DIR__ . '/app/LightNovel.php';
require_once __DIR__ . '/app/MediaCatalog.php';
require_once __DIR__ . '/app/UserCollection.php';

$catalog = new MediaCatalog([
    new Anime(101, 'Frieren: Beyond Journey’s End', 'Penyihir elf memulai perjalanan baru untuk memahami arti waktu, kenangan, dan hubungan manusia.', 'assets/anime.jpg', 'Fantasy · Adventure', 2023, 28, 'Madhouse'),
    new Anime(102, 'Violet Evergarden', 'Mantan tentara bekerja sebagai penulis surat dan belajar memahami perasaan orang-orang yang ia temui.', 'assets/anime.jpg', 'Drama · Slice of Life', 2018, 13, 'Kyoto Animation'),
    new Manga(201, 'Blue Lock', 'Para penyerang muda bersaing dalam program latihan yang dirancang untuk melahirkan striker terbaik.', 'assets/manga.jpg', 'Sports · Action', 2018, 300, 'Muneyuki Kaneshiro'),
    new Manga(202, 'Witch Hat Atelier', 'Coco menemukan dunia sihir dan memulai perjalanan untuk menjadi penyihir dengan caranya sendiri.', 'assets/manga.jpg', 'Fantasy · Adventure', 2016, 75, 'Kamome Shirahama'),
    new Drama(301, 'Twenty-Five Twenty-One', 'Persahabatan dan mimpi tumbuh di tengah perubahan hidup para remaja pada akhir 1990-an.', 'assets/drama.jpg', 'Romance · Coming of Age', 2022, 16, 'Korea Selatan'),
    new Drama(302, 'First Love', 'Dua orang menelusuri kembali cinta pertama dan kenangan yang menghubungkan hidup mereka.', 'assets/drama.jpg', 'Romance · Drama', 2022, 9, 'Jepang'),
    new LightNovel(401, 'Classroom of the Elite', 'Siswa di sekolah elite menghadapi persaingan akademis, strategi, dan rahasia di balik sistem kelas.', 'assets/light-novel.jpg', 'Psychological · School', 2015, 23, 'Shōgo Kinugasa'),
    new LightNovel(402, 'Spice and Wolf', 'Pedagang keliling dan dewi serigala menjelajahi kota-kota untuk mencari rumah serta peluang baru.', 'assets/light-novel.jpg', 'Fantasy · Adventure', 2006, 24, 'Isuna Hasekura'),
]);

function createMediaFromRecord(array $record): ?Media
{
    $category = (string) ($record['category'] ?? '');
    $id = filter_var($record['id'] ?? null, FILTER_VALIDATE_INT);
    $year = filter_var($record['year'] ?? null, FILTER_VALIDATE_INT);
    if ($id === false || $year === false || !in_array($category, ['Anime', 'Manga', 'Drama', 'Light Novel'], true)) {
        return null;
    }

    $title = trim((string) ($record['title'] ?? ''));
    $genre = trim((string) ($record['genre'] ?? ''));
    $synopsis = trim((string) ($record['synopsis'] ?? ''));
    $cover = match ($category) {
        'Anime' => 'assets/anime.jpg',
        'Manga' => 'assets/manga.jpg',
        'Drama' => 'assets/drama.jpg',
        default => 'assets/light-novel.jpg',
    };

    return match ($category) {
        'Anime' => new Anime($id, $title, $synopsis, $cover, $genre, $year, 12, 'Independen'),
        'Manga' => new Manga($id, $title, $synopsis, $cover, $genre, $year, 1, 'Belum diketahui'),
        'Drama' => new Drama($id, $title, $synopsis, $cover, $genre, $year, 8, 'Belum ditentukan'),
        'Light Novel' => new LightNovel($id, $title, $synopsis, $cover, $genre, $year, 1, 'Belum diketahui'),
    };
}

foreach ($_SESSION['flipplay_custom_media'] ?? [] as $customRecord) {
    if (is_array($customRecord)) {
        $customMedia = createMediaFromRecord($customRecord);
        if ($customMedia !== null) {
            $catalog->add($customMedia);
        }
    }
}

$collection = new UserCollection($_SESSION['flipplay_collection'] ?? []);
$categories = ['Semua', 'Anime', 'Manga', 'Drama', 'Light Novel'];
$flash = $_SESSION['flipplay_flash'] ?? '';
unset($_SESSION['flipplay_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mediaId = filter_input(INPUT_POST, 'media_id', FILTER_VALIDATE_INT);
    $media = $mediaId ? $catalog->findById($mediaId) : null;
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $title = trim((string) ($_POST['title'] ?? ''));
        $genre = trim((string) ($_POST['genre'] ?? ''));
        $synopsis = trim((string) ($_POST['synopsis'] ?? ''));
        $newCategory = (string) ($_POST['category'] ?? '');
        $year = filter_input(INPUT_POST, 'year', FILTER_VALIDATE_INT);

        if ($title === '' || $genre === '' || $synopsis === ''
            || !in_array($newCategory, array_slice($categories, 1), true)
            || $year === false || $year === null || $year < 1900 || $year > 2099) {
            $_SESSION['flipplay_flash'] = 'Lengkapi judul, kategori, genre, sinopsis, dan tahun yang valid.';
        } else {
            $existingIds = array_map(static fn (Media $item): int => $item->getId(), $catalog->getAll());
            $record = [
                'id' => max($existingIds) + 1,
                'category' => $newCategory,
                'title' => $title,
                'genre' => $genre,
                'synopsis' => $synopsis,
                'year' => $year,
            ];
            $newMedia = createMediaFromRecord($record);
            if ($newMedia !== null && $catalog->add($newMedia)) {
                $_SESSION['flipplay_custom_media'][] = $record;
                $_SESSION['flipplay_flash'] = $title . ' berhasil ditambahkan ke FlipPlay Library.';
            }
        }
    } elseif ($media !== null && $action === 'add') {
        $wasAdded = $collection->add($media);
        $_SESSION['flipplay_flash'] = $wasAdded
            ? $media->getTitle() . ' ditambahkan ke koleksimu.'
            : 'Media itu sudah ada di koleksimu.';
    } elseif ($mediaId && $action === 'remove') {
        $collection->remove($mediaId);
        $_SESSION['flipplay_flash'] = 'Media dihapus dari koleksimu.';
    } else {
        $_SESSION['flipplay_flash'] = 'Media tidak ditemukan.';
    }

    $_SESSION['flipplay_collection'] = $collection->getIds();
    $returnView = $action !== 'create' && ($_POST['view'] ?? '') === 'collection' ? 'collection' : 'catalog';
    header('Location: index.php?view=' . $returnView . '#katalog', true, 303);
    exit;
}

$view = ($_GET['view'] ?? 'catalog') === 'collection' ? 'collection' : 'catalog';
$query = trim((string) ($_GET['q'] ?? ''));
$category = (string) ($_GET['category'] ?? 'Semua');
if (!in_array($category, $categories, true)) {
    $category = 'Semua';
}

$detailId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$selectedMedia = $detailId ? $catalog->findById($detailId) : null;
$collectionItems = $collection->getItems($catalog);
$visibleItems = $view === 'collection' ? $collectionItems : $catalog->getAll();
$visibleItems = array_values(array_filter(
    $visibleItems,
    static fn (Media $item): bool =>
        ($category === 'Semua' || $item->getCategory() === $category)
        && $item->matches($query),
));

function escapeHtml(string|int $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function mediaCard(Media $media, UserCollection $collection, string $view): string
{
    $id = $media->getId();
    $detailUrl = 'index.php?view=' . rawurlencode($view) . '&id=' . $id . '#detail';
    $isInCollection = $collection->contains($id);
    $buttonLabel = $isInCollection ? 'Hapus dari koleksi' : 'Tambah ke koleksi';
    $buttonClass = $isInCollection
        ? 'border border-line bg-bg text-soft hover:border-accent hover:text-ink'
        : 'bg-accent text-onaccent hover:opacity-90';

    return '<article class="group overflow-hidden rounded-3xl border border-line bg-card transition-transform duration-300 hover:-translate-y-1">'
        . '<a class="block overflow-hidden" href="' . $detailUrl . '">'
        . '<img src="' . escapeHtml($media->getCoverPath()) . '" alt="Ilustrasi ' . escapeHtml($media->getCategory()) . '" width="420" height="434" loading="lazy" class="block aspect-[420/300] w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]">'
        . '</a><div class="p-5">'
        . '<div class="flex items-center justify-between gap-2 text-xs text-soft"><span>' . escapeHtml($media->getCategory()) . '</span><span>' . escapeHtml($media->getReleaseYear()) . '</span></div>'
        . '<h3 class="mt-2 min-h-14 text-xl font-bold leading-snug"><a class="hover:text-accent" href="' . $detailUrl . '">' . escapeHtml($media->getTitle()) . '</a></h3>'
        . '<p class="mt-1 text-sm text-accent">' . escapeHtml($media->getGenre()) . '</p>'
        . '<p class="mt-3 min-h-16 text-sm leading-relaxed text-soft">' . escapeHtml($media->getSynopsis()) . '</p>'
        . '<div class="mt-5 flex flex-wrap items-center justify-between gap-3">'
        . '<a class="text-sm font-semibold hover:text-accent" href="' . $detailUrl . '">Lihat detail <span aria-hidden="true">→</span></a>'
        . '<form method="post" action="index.php#katalog"><input type="hidden" name="media_id" value="' . $id . '"><input type="hidden" name="view" value="' . escapeHtml($view) . '"><input type="hidden" name="action" value="' . ($isInCollection ? 'remove' : 'add') . '">'
        . '<button type="submit" class="rounded-full px-4 py-2 text-xs font-semibold ' . $buttonClass . '">' . escapeHtml($buttonLabel) . '</button></form>'
        . '</div></div></article>';
}

$pageTitle = $view === 'collection' ? 'Koleksi Saya' : 'Jelajahi Koleksi';
?>
<!DOCTYPE html>
<html lang="id" style="color-scheme:dark" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="description" content="Demo prototipe OOP PHP FlipPlay untuk mencari, melihat detail, dan menyimpan media.">
  <title>FlipPlay Demo — <?= escapeHtml($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="js/tailwind-config.js"></script>
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="font-sans antialiased">
<header class="sticky top-0 z-50 border-b border-line bg-bg">
  <nav class="mx-auto flex max-w-7xl items-center justify-between gap-5 px-5 py-4" aria-label="Navigasi utama">
    <a href="index.php" class="font-display text-3xl font-bold">FlipPlay</a>
    <ul class="flex flex-wrap items-center justify-end gap-4 text-sm font-medium text-soft md:gap-7">
      <li><a class="hover:text-ink" href="#beranda">Beranda</a></li>
      <li><a class="hover:text-ink" href="index.php#katalog">Katalog</a></li>
      <li><a class="hover:text-ink" href="index.php?view=collection#katalog">Koleksi <span class="rounded-full bg-card px-2 py-1 text-accent"><?= $collection->count() ?></span></a></li>
      <li><a class="hover:text-ink" href="vibe-grid.html">The Vibe Grid</a></li>
      <li><a class="hover:text-ink" href="index.html">Halaman utama</a></li>
    </ul>
  </nav>
</header>

<main>
  <section id="beranda" class="mx-auto max-w-7xl px-5 py-16 md:py-24">
    <div class="grid items-center gap-12 lg:grid-cols-[1.15fr_.85fr]">
      <div>
        <p class="text-xs font-bold uppercase tracking-[.24em] text-accent">Demo OOP PHP · FlipPlay</p>
        <h1 class="mt-4 max-w-3xl font-display text-5xl font-semibold leading-[1.04] sm:text-6xl md:text-7xl">Semua ceritamu, dalam satu koleksi.</h1>
        <p class="mt-6 max-w-2xl text-lg leading-relaxed text-soft">Jelajahi anime, manga, drama, dan light novel. Cari judul, buka detail, lalu simpan pilihanmu ke koleksi pribadi.</p>
        <div class="mt-8 flex flex-wrap gap-3">
          <a href="#katalog" class="rounded-full bg-accent px-6 py-3 font-semibold text-onaccent hover:opacity-90">Jelajahi media <span aria-hidden="true">↓</span></a>
          <a href="index.php?view=collection#katalog" class="rounded-full border border-line bg-card px-6 py-3 font-semibold hover:border-accent">Koleksiku (<?= $collection->count() ?>)</a>
        </div>
      </div>
      <aside class="rounded-[2rem] border border-line bg-card p-7 sm:p-9" aria-label="Tentang demo">
        <p class="text-sm font-semibold text-accent">Simulasi berjalan lokal</p>
        <h2 class="mt-3 font-display text-3xl font-semibold">Pilih, cari, simpan.</h2>
        <p class="mt-3 text-sm leading-relaxed text-soft">Tambahkan judul baru ke library, lalu simpan pilihan ke koleksi pribadimu. Data demo tersimpan selama sesi PHP browser ini aktif.</p>
        <div class="mt-7 grid grid-cols-2 gap-3">
          <?php foreach (array_slice($categories, 1) as $mediaCategory): ?>
            <a href="index.php?category=<?= rawurlencode($mediaCategory) ?>#katalog" class="rounded-2xl border border-line px-4 py-3 text-sm font-medium hover:border-accent hover:text-accent"><?= escapeHtml($mediaCategory) ?></a>
          <?php endforeach; ?>
        </div>
      </aside>
    </div>
  </section>

  <section id="katalog" class="border-t border-line bg-bg px-5 py-16 md:py-20">
    <div class="mx-auto max-w-7xl">
      <div class="flex flex-col justify-between gap-5 md:flex-row md:items-end">
        <div>
          <p class="text-xs font-bold uppercase tracking-[.22em] text-accent">FlipPlay Library</p>
          <h2 class="mt-2 font-display text-4xl font-semibold sm:text-5xl"><?= escapeHtml($pageTitle) ?></h2>
          <p class="mt-3 max-w-2xl text-soft"><?= $view === 'collection' ? 'Media yang kamu simpan akan muncul di sini.' : 'Temukan cerita untuk ditonton atau dibaca.' ?></p>
        </div>
        <div class="flex gap-2 rounded-full border border-line bg-bg p-1" aria-label="Pilih daftar media">
          <a href="index.php?view=catalog#katalog" class="rounded-full px-4 py-2 text-sm <?= $view === 'catalog' ? 'bg-accent font-semibold text-onaccent' : 'text-soft hover:text-ink' ?>">Semua media</a>
          <a href="index.php?view=collection#katalog" class="rounded-full px-4 py-2 text-sm <?= $view === 'collection' ? 'bg-accent font-semibold text-onaccent' : 'text-soft hover:text-ink' ?>">Koleksiku (<?= $collection->count() ?>)</a>
        </div>
      </div>

      <?php if ($flash !== ''): ?>
        <p class="mt-6 rounded-2xl border border-accent bg-card px-5 py-4 text-sm" role="status"><?= escapeHtml($flash) ?></p>
      <?php endif; ?>

      <?php if ($view === 'catalog'): ?>
        <details open class="mt-8 rounded-3xl border border-line bg-card p-5 sm:p-6">
          <summary class="cursor-pointer list-none font-semibold marker:hidden">＋ Tambahkan media ke FlipPlay Library</summary>
          <p class="mt-2 text-sm text-soft">Buat entri katalog baru untuk simulasi. Entri ini tersimpan dalam sesi browser.</p>
          <form method="post" action="index.php#katalog" class="mt-5 grid gap-4 sm:grid-cols-2">
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="view" value="catalog">
            <div>
              <label for="newTitle" class="mb-1.5 block text-sm font-medium">Judul media</label>
              <input id="newTitle" name="title" type="text" maxlength="100" required class="w-full rounded-xl border border-line bg-bg px-4 py-3 text-ink outline-none focus:border-accent" placeholder="Contoh: The Garden of Words">
            </div>
            <div>
              <label for="newCategory" class="mb-1.5 block text-sm font-medium">Kategori</label>
              <select id="newCategory" name="category" required class="w-full rounded-xl border border-line bg-bg px-4 py-3 text-ink outline-none focus:border-accent">
                <?php foreach (array_slice($categories, 1) as $option): ?>
                  <option value="<?= escapeHtml($option) ?>"><?= escapeHtml($option) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="newGenre" class="mb-1.5 block text-sm font-medium">Genre</label>
              <input id="newGenre" name="genre" type="text" maxlength="80" required class="w-full rounded-xl border border-line bg-bg px-4 py-3 text-ink outline-none focus:border-accent" placeholder="Contoh: Drama · Romance">
            </div>
            <div>
              <label for="newYear" class="mb-1.5 block text-sm font-medium">Tahun rilis</label>
              <input id="newYear" name="year" type="number" min="1900" max="2099" value="2026" required class="w-full rounded-xl border border-line bg-bg px-4 py-3 text-ink outline-none focus:border-accent">
            </div>
            <div class="sm:col-span-2">
              <label for="newSynopsis" class="mb-1.5 block text-sm font-medium">Sinopsis</label>
              <textarea id="newSynopsis" name="synopsis" rows="3" maxlength="500" required class="w-full rounded-xl border border-line bg-bg px-4 py-3 text-ink outline-none focus:border-accent" placeholder="Ringkasan cerita..." ></textarea>
            </div>
            <div class="sm:col-span-2">
              <button type="submit" class="rounded-full bg-accent px-6 py-3 text-sm font-semibold text-onaccent hover:opacity-90">Tambahkan ke library</button>
            </div>
          </form>
        </details>
      <?php endif; ?>

      <form method="get" action="index.php#katalog" class="mt-8 grid gap-3 rounded-3xl border border-line bg-card p-4 sm:grid-cols-[minmax(0,1fr)_14rem_auto] sm:p-5">
        <input type="hidden" name="view" value="<?= escapeHtml($view) ?>">
        <label class="sr-only" for="q">Cari judul, genre, atau sinopsis</label>
        <input id="q" name="q" type="search" value="<?= escapeHtml($query) ?>" placeholder="Cari judul, genre, atau sinopsis..." class="min-w-0 rounded-full border border-line bg-bg px-5 py-3 text-sm text-ink outline-none focus:border-accent">
        <label class="sr-only" for="category">Pilih kategori</label>
        <select id="category" name="category" class="rounded-full border border-line bg-bg px-5 py-3 text-sm text-ink outline-none focus:border-accent">
          <?php foreach ($categories as $option): ?>
            <option value="<?= escapeHtml($option) ?>" <?= $category === $option ? 'selected' : '' ?>><?= escapeHtml($option === 'Semua' ? 'Semua kategori' : $option) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="rounded-full bg-accent px-6 py-3 text-sm font-semibold text-onaccent hover:opacity-90">Cari media</button>
      </form>

      <?php if ($selectedMedia !== null): ?>
        <article id="detail" class="mt-8 grid scroll-mt-28 overflow-hidden rounded-3xl border border-line bg-card md:grid-cols-[.8fr_1.2fr]">
          <img src="<?= escapeHtml($selectedMedia->getCoverPath()) ?>" alt="Ilustrasi <?= escapeHtml($selectedMedia->getCategory()) ?>" width="420" height="434" class="h-full min-h-64 max-h-[34rem] w-full object-cover">
          <div class="p-6 sm:p-9">
            <div class="flex flex-wrap items-center justify-between gap-3"><span class="rounded-full border border-accent px-3 py-1 text-xs font-semibold text-accent"><?= escapeHtml($selectedMedia->getFormatLabel()) ?></span><a href="index.php?view=<?= escapeHtml($view) ?>#katalog" class="text-sm text-soft hover:text-ink">Tutup detail ×</a></div>
            <h3 class="mt-5 font-display text-4xl font-semibold sm:text-5xl"><?= escapeHtml($selectedMedia->getTitle()) ?></h3>
            <p class="mt-4 leading-relaxed text-soft"><?= escapeHtml($selectedMedia->getSynopsis()) ?></p>
            <dl class="mt-6 grid gap-3 border-t border-line pt-5 sm:grid-cols-2">
              <?php foreach ($selectedMedia->getDetails() as $label => $value): ?>
                <div><dt class="text-xs uppercase tracking-wider text-soft"><?= escapeHtml($label) ?></dt><dd class="mt-1 font-semibold"><?= escapeHtml($value) ?></dd></div>
              <?php endforeach; ?>
            </dl>
            <form method="post" action="index.php#katalog" class="mt-7"><input type="hidden" name="media_id" value="<?= $selectedMedia->getId() ?>"><input type="hidden" name="view" value="<?= escapeHtml($view) ?>"><input type="hidden" name="action" value="<?= $collection->contains($selectedMedia->getId()) ? 'remove' : 'add' ?>"><button type="submit" class="rounded-full bg-accent px-6 py-3 text-sm font-semibold text-onaccent hover:opacity-90"><?= $collection->contains($selectedMedia->getId()) ? 'Hapus dari koleksi' : 'Tambah ke koleksi' ?></button></form>
          </div>
        </article>
      <?php elseif ($detailId): ?>
        <p id="detail" class="mt-8 rounded-2xl border border-line bg-card p-5 text-soft" role="status">Detail media tidak ditemukan.</p>
      <?php endif; ?>

      <div class="mt-8 flex items-center justify-between gap-4 text-sm text-soft">
        <p><?= count($catalog->getAll()) ?> media di library · <?= count($visibleItems) ?> ditampilkan</p>
        <p class="hidden sm:block">Pilih kartu untuk melihat detail</p>
      </div>
      <?php if ($visibleItems === []): ?>
        <div class="mt-4 rounded-3xl border border-dashed border-line bg-card px-6 py-16 text-center">
          <p class="font-display text-3xl font-semibold"><?= $view === 'collection' && $query === '' ? 'Koleksimu masih kosong' : 'Belum ada media yang cocok' ?></p>
          <p class="mt-2 text-sm text-soft"><?= $view === 'collection' && $query === '' ? 'Simpan judul dari katalog untuk menemukannya lagi di sini.' : 'Coba ubah kata kunci atau kategori pencarian.' ?></p>
          <?php if ($view === 'collection'): ?><a href="index.php#katalog" class="mt-5 inline-block text-sm font-semibold text-accent">Jelajahi katalog →</a><?php endif; ?>
        </div>
      <?php else: ?>
        <div class="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
          <?php foreach ($visibleItems as $media): ?>
            <?= mediaCard($media, $collection, $view) ?>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <section class="mx-auto max-w-7xl px-5 py-16">
    <div class="rounded-3xl border border-line bg-card p-6 sm:p-9">
      <p class="text-xs font-bold uppercase tracking-[.22em] text-accent">Alur simulasi</p>
      <h2 class="mt-2 font-display text-3xl font-semibold">Coba proses FlipPlay</h2>
      <ol class="mt-5 grid gap-3 text-sm text-soft sm:grid-cols-2 lg:grid-cols-5">
        <li class="rounded-2xl border border-line p-4"><span class="font-bold text-accent">01</span><p class="mt-2">Lihat media yang tersedia di katalog.</p></li>
        <li class="rounded-2xl border border-line p-4"><span class="font-bold text-accent">02</span><p class="mt-2">Cari dengan judul, genre, atau sinopsis.</p></li>
        <li class="rounded-2xl border border-line p-4"><span class="font-bold text-accent">03</span><p class="mt-2">Buka kartu untuk membaca informasi detail.</p></li>
        <li class="rounded-2xl border border-line p-4"><span class="font-bold text-accent">04</span><p class="mt-2">Tambahkan judul ke koleksi personal.</p></li>
        <li class="rounded-2xl border border-line p-4"><span class="font-bold text-accent">05</span><p class="mt-2">Lihat atau hapus pilihan di Koleksiku.</p></li>
      </ol>
    </div>
  </section>
</main>

<footer class="border-t border-line">
  <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 px-5 py-8 text-sm text-soft sm:flex-row">
    <p class="font-display text-xl font-bold text-ink">FlipPlay</p>
    <p><small>Prototipe demo PHP · Koleksi disimpan selama sesi browser.</small></p>
  </div>
</footer>
</body>
</html>
