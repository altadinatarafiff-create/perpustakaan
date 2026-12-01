<?php
/**
 * Mobile Bottom Navigation & Footer
 * Requires: $activePage
 */
$activePage = $activePage ?? 'beranda';
$mRoleNav = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? 'siswa');

if (!function_exists('mNavActive')) {
    function mNavActive($page, $active) {
        return $page === $active ? ' active' : '';
    }
}
?>

<nav class="m-bottom-nav" aria-label="Navigasi utama">
    <a href="index.php" class="m-nav-item<?= mNavActive('beranda', $activePage) ?>">
        <i class="bi <?= $activePage === 'beranda' ? 'bi-house-fill' : 'bi-house' ?> m-nav-icon"></i>
        <span>Beranda</span>
    </a>

    <a href="katalog.php" class="m-nav-item<?= mNavActive('katalog', $activePage) ?>">
        <i class="bi <?= $activePage === 'katalog' ? 'bi-book-fill' : 'bi-book' ?> m-nav-icon"></i>
        <span>Pinjam Buku</span>
    </a>

    <?php if ($mRoleNav === 'siswa'): ?>
    <a href="peminjaman.php" class="m-nav-item<?= mNavActive('peminjaman', $activePage) ?>">
        <i class="bi <?= $activePage === 'peminjaman' ? 'bi-journal-bookmark-fill' : 'bi-journal-bookmark' ?> m-nav-icon"></i>
        <span>Pinjaman</span>
    </a>
    <?php else: ?>
    <a href="admin.php" class="m-nav-item<?= mNavActive('admin', $activePage) ?>">
        <i class="bi <?= $activePage === 'admin' ? 'bi-grid-fill' : 'bi-grid' ?> m-nav-icon"></i>
        <span>Admin</span>
    </a>
    <?php endif; ?>

    <a href="profil.php" class="m-nav-item<?= mNavActive('profil', $activePage) ?>">
        <i class="bi <?= $activePage === 'profil' ? 'bi-person-fill' : 'bi-person' ?> m-nav-icon"></i>
        <span>Profil</span>
    </a>
</nav>

<script>
function toggleDark() {
    var d = document.documentElement.classList.toggle('dark');
    document.documentElement.classList.toggle('dark-mode', d);
    localStorage.setItem('theme', d ? 'dark' : 'light');
    updateIcons();
}
function updateIcons() {
    var isDark = document.documentElement.classList.contains('dark');
    document.querySelectorAll('.sun-icon').forEach(function(e){ e.style.display = isDark ? 'inline-block' : 'none'; });
    document.querySelectorAll('.moon-icon').forEach(function(e){ e.style.display = isDark ? 'none' : 'inline-block'; });
}
updateIcons();
</script>
</body>
</html>
