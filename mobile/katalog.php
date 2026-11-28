<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../cover_helper.php';
require_once __DIR__ . '/../genre_helper.php';

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php");
    exit;
}

$userID = (int)($_SESSION['UserID'] ?? 0);
$role   = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? 'siswa');

$books = [];
$genreList = [];

$query = mysqli_query($conn,
    "SELECT b.BukuID, b.judul, b.penulis, b.kategori, b.stok, b.cover_path, b.cover_mime, b.cover_updated,
        (SELECT AVG(u.rating) FROM ulasan u WHERE u.BukuID = b.BukuID) AS rata_rating,
        (SELECT COUNT(*) FROM ulasan u WHERE u.BukuID = b.BukuID) AS total_ulasan
     FROM buku b ORDER BY b.BukuID DESC"
);

if ($query) {
    while ($row = mysqli_fetch_assoc($query)) {
        $genres = genre_pecah($row['kategori']);
        foreach ($genres as $slug => $nama) {
            if (!isset($genreList[$slug])) $genreList[$slug] = ['nama' => $nama, 'jumlah' => 0];
            $genreList[$slug]['jumlah']++;
        }
        $books[] = [
            'id'      => (int)$row['BukuID'],
            'title'   => $row['judul'],
            'author'  => $row['penulis'],
            'genres'  => array_keys($genres),
            'stok'    => (int)$row['stok'],
            'rating'  => $row['rata_rating'] !== null ? round((float)$row['rata_rating'], 1) : 0,
            'ulasan'  => (int)($row['total_ulasan'] ?? 0),
            'img'     => skaju_cover_url($row),
        ];
    }
}

uasort($genreList, fn($a,$b) => $b['jumlah'] <=> $a['jumlah'] ?: strcasecmp($a['nama'], $b['nama']));

$pageTitle = 'Katalog Buku';
$activePage = 'katalog';
include 'header.php';
?>

<div class="m-page m-page-wide" style="padding: 12px;">
    <!-- SEARCH -->
    <div class="m-search m-animate">
        <svg class="m-search-icon" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
        <input type="text" id="searchInput" class="m-search-input" placeholder="Cari judul atau penulis...">
    </div>

    <!-- FILTER CHIPS -->
    <div class="m-chips m-animate m-animate-delay-1">
        <button class="m-chip active" data-genre="semua">Semua</button>
        <?php foreach (array_slice($genreList, 0, 10) as $slug => $info): ?>
            <button class="m-chip" data-genre="<?= mAman($slug) ?>"><?= mAman($info['nama']) ?></button>
        <?php endforeach; ?>
    </div>

    <!-- BOOK GRID -->
    <div class="m-book-grid m-animate m-animate-delay-2" id="bookGrid">
        <?php foreach ($books as $bk): ?>
        <a href="detail-buku.php?id=<?= $bk['id'] ?>" class="m-book-card" data-title="<?= mAman(strtolower($bk['title'])) ?>" data-author="<?= mAman(strtolower($bk['author'])) ?>" data-genres="<?= mAman(implode(',', $bk['genres'])) ?>">
            <img src="<?= mAman($bk['img']) ?>" alt="Cover" class="m-book-cover" loading="lazy" onerror="this.src='../perpus-images/no-cover.svg'">
            <div class="m-book-info">
                <div class="m-book-title"><?= mAman($bk['title']) ?></div>
                <div class="m-book-author"><?= mAman($bk['author']) ?></div>
                <div class="m-book-meta">
                    <?php if ($bk['rating'] > 0): ?>
                        <span class="m-pill m-pill-gold">★ <?= $bk['rating'] ?></span>
                    <?php endif; ?>
                    <span class="m-pill <?= $bk['stok'] > 0 ? 'm-pill-green' : 'm-pill-red' ?>">
                        <?= $bk['stok'] > 0 ? 'Tersedia' : 'Habis' ?>
                    </span>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- EMPTY STATE -->
    <div class="m-empty" id="emptyState" style="display:none;">
        <div class="m-empty-icon">📚</div>
        <div class="m-empty-text">Buku tidak ditemukan</div>
    </div>
</div>

<script>
// Search & Filter
var searchInput = document.getElementById('searchInput');
var bookGrid = document.getElementById('bookGrid');
var emptyState = document.getElementById('emptyState');
var chips = document.querySelectorAll('.m-chip');
var activeGenre = 'semua';

function filterBooks() {
    var q = searchInput.value.toLowerCase().trim();
    var cards = bookGrid.querySelectorAll('.m-book-card');
    var visible = 0;

    cards.forEach(function(card) {
        var title = card.dataset.title || '';
        var author = card.dataset.author || '';
        var genres = card.dataset.genres || '';
        var matchSearch = !q || title.includes(q) || author.includes(q);
        var matchGenre = activeGenre === 'semua' || genres.split(',').includes(activeGenre);
        var show = matchSearch && matchGenre;
        card.style.display = show ? '' : 'none';
        if (show) visible++;
    });

    emptyState.style.display = visible === 0 ? '' : 'none';
}

searchInput.addEventListener('input', filterBooks);

chips.forEach(function(chip) {
    chip.addEventListener('click', function() {
        chips.forEach(c => c.classList.remove('active'));
        chip.classList.add('active');
        activeGenre = chip.dataset.genre;
        filterBooks();
    });
});
</script>

<?php include 'footer.php'; ?>
