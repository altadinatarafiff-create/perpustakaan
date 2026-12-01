<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../genre_helper.php';
require_once __DIR__ . '/helper.php';

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php");
    exit;
}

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
            'img'     => mCoverUrl($row),
        ];
    }
}

uasort($genreList, fn($a,$b) => $b['jumlah'] <=> $a['jumlah'] ?: strcasecmp($a['nama'], $b['nama']));

$pageTitle = 'Katalog Buku';
$activePage = 'katalog';
include 'header.php';
?>

<div class="m-page m-page-wide" style="padding: 14px;">
    <div class="m-section-title" style="margin-top: 2px;">
        <span>Katalog Buku</span>
        <span id="bookCount" style="font-size: 12px; font-weight: 600; color: var(--muted);"><?= count($books) ?> buku</span>
    </div>

    <!-- SEARCH -->
    <div class="m-search">
        <i class="bi bi-search m-search-icon"></i>
        <input type="text" id="searchInput" class="m-search-input" placeholder="Cari judul atau penulis...">
    </div>

    <!-- FILTER CHIPS -->
    <div class="m-chips">
        <button type="button" class="m-chip active" data-genre="semua">Semua</button>
        <?php foreach (array_slice($genreList, 0, 10) as $slug => $info): ?>
            <button type="button" class="m-chip" data-genre="<?= mAman($slug) ?>"><?= mAman($info['nama']) ?></button>
        <?php endforeach; ?>
    </div>

    <!-- BOOK GRID -->
    <div class="m-book-grid" id="bookGrid">
        <?php foreach ($books as $bk): ?>
        <a href="detail-buku.php?id=<?= $bk['id'] ?>" class="m-book-card" data-title="<?= mAman(strtolower($bk['title'])) ?>" data-author="<?= mAman(strtolower($bk['author'])) ?>" data-genres="<?= mAman(implode(',', $bk['genres'])) ?>">
            <div class="m-book-cover-wrap">
                <img src="<?= mAman($bk['img']) ?>" alt="Cover <?= mAman($bk['title']) ?>" class="m-book-cover" loading="lazy" onerror="this.onerror=null;this.src='<?= mAman(mCoverFallback()) ?>'">
            </div>
            <div class="m-book-info">
                <div class="m-book-title"><?= mAman($bk['title']) ?></div>
                <div class="m-book-author"><?= mAman($bk['author']) ?></div>
                <div class="m-book-meta">
                    <?php if ($bk['rating'] > 0): ?>
                        <span class="m-pill m-pill-gold"><i class="bi bi-star-fill" style="font-size:9px;"></i> <?= $bk['rating'] ?></span>
                    <?php endif; ?>
                    <span class="m-pill <?= $bk['stok'] > 0 ? 'm-pill-green' : 'm-pill-red' ?>">
                        <?= $bk['stok'] > 0 ? 'Stok ' . $bk['stok'] : 'Habis' ?>
                    </span>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- PILIHAN PUSTAKAWAN -->
    <a href="pilihan.php" class="m-btn m-btn-outline m-btn-sm m-btn-block" style="margin-top: 10px;">
        <i class="bi bi-stars"></i>
        <span>Pilihan Pustakawan</span>
    </a>

    <!-- EMPTY STATE -->
    <div class="m-empty" id="emptyState" style="display:none; margin-top: 12px;">
        <div class="m-empty-icon"><i class="bi bi-book"></i></div>
        <div class="m-empty-text">Buku tidak ditemukan</div>
    </div>
</div>

<script>
var searchInput = document.getElementById('searchInput');
var bookGrid = document.getElementById('bookGrid');
var emptyState = document.getElementById('emptyState');
var bookCount = document.getElementById('bookCount');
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

    bookCount.textContent = visible + ' buku';
    emptyState.style.display = visible === 0 ? '' : 'none';
}

searchInput.addEventListener('input', filterBooks);

chips.forEach(function(chip) {
    chip.addEventListener('click', function() {
        chips.forEach(function(c){ c.classList.remove('active'); });
        chip.classList.add('active');
        activeGenre = chip.dataset.genre;
        filterBooks();
    });
});
</script>

<?php include 'footer.php'; ?>
