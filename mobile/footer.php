<?php
/**
 * Mobile Bottom Navigation & Footer
 * Requires: $activePage
 */
$activePage = $activePage ?? 'beranda';
$mRoleNav = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? 'siswa');

function mNavActive($page, $active) {
    return $page === $active ? ' active' : '';
}
?>

<!-- BOTTOM NAVIGATION -->
<nav class="m-bottom-nav" aria-label="Navigasi utama">
    <a href="index.php" class="m-nav-item<?= mNavActive('beranda', $activePage) ?>">
        <svg class="m-nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
        <span>Beranda</span>
    </a>

    <a href="katalog.php" class="m-nav-item<?= mNavActive('katalog', $activePage) ?>">
        <svg class="m-nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
        <span>Katalog</span>
    </a>

    <?php if ($mRoleNav === 'siswa'): ?>
    <a href="peminjaman.php" class="m-nav-item<?= mNavActive('peminjaman', $activePage) ?>">
        <svg class="m-nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
        <span>Pinjaman</span>
    </a>
    <?php else: ?>
    <a href="admin.php" class="m-nav-item<?= mNavActive('admin', $activePage) ?>">
        <svg class="m-nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><circle cx="12" cy="12" r="3"/></svg>
        <span>Admin</span>
    </a>
    <?php endif; ?>

    <a href="profil.php" class="m-nav-item<?= mNavActive('profil', $activePage) ?>">
        <svg class="m-nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
        <span>Profil</span>
    </a>
</nav>

<script>
// Dark mode toggle
function toggleDark() {
    var d = document.documentElement.classList.toggle('dark');
    localStorage.setItem('theme', d ? 'dark' : 'light');
    updateIcons();
}
function updateIcons() {
    var isDark = document.documentElement.classList.contains('dark');
    document.querySelectorAll('.sun-icon').forEach(e => e.style.display = isDark ? 'block' : 'none');
    document.querySelectorAll('.moon-icon').forEach(e => e.style.display = isDark ? 'none' : 'block');
}
updateIcons();
</script>
</body>
</html>
