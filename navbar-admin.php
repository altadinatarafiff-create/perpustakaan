<?php

$namaUser = $_SESSION['username'] ?? 'User';
$roleUser = $_SESSION['level'] ?? ($_SESSION['role'] ?? 'siswa');
$hurufInisial = strtoupper(substr($namaUser, 0, 1));
$isAdmin = ($roleUser === 'admin');
?>
<header class="site-header" style="position: sticky; top: 0; z-index: 50; backdrop-filter: blur(8px);">
    <div class="container" style="display: flex; align-items: center; justify-content: space-between; height: 70px;">
        
        <div style="display: flex; align-items: center; gap: 12px;">
            <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #2563eb, #0ea5e9); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: white; font-weight: 800; font-size: 18px;">
                📚
            </div>
            <div>
                <a href="beranda.php" style="font-family: var(--font-display); font-size: 18px; font-weight: 800; text-decoration: none; color: var(--ink);">Perpustakaan Skaju</a>
                <div style="font-size: 11px; color: var(--muted); font-weight: 600;">DIGITAL LIBRARY SYSTEM</div>
            </div>
        </div>

        <nav class="main-nav" style="display: flex; align-items: center; gap: 20px;">
            <a href="beranda.php" class="<?= ($activePage ?? '') === 'beranda' ? 'active' : ''; ?>">Beranda</a>
            <a href="buku-katalog.php" class="<?= ($activePage ?? '') === 'katalog' ? 'active' : ''; ?>">Katalog Buku</a>
            
            <?php if ($isAdmin): ?>
                <a href="dashboard_admin.php" class="<?= ($activePage ?? '') === 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
                <a href="admin-buku.php" class="<?= ($activePage ?? '') === 'buku' ? 'active' : ''; ?>">Kelola Buku</a>
                <a href="admin-anggota.php" class="<?= ($activePage ?? '') === 'anggota' ? 'active' : ''; ?>">Anggota</a>
                <a href="admin-transaksi.php" class="<?= ($activePage ?? '') === 'transaksi' ? 'active' : ''; ?>">Transaksi</a>
            <?php endif; ?>
        </nav>

        <div style="position: relative;" id="profileDropdownContainer">
            <button onclick="toggleProfileMenu()" style="background: none; border: none; display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 4px 8px; border-radius: 20px;" class="hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                <div style="width: 36px; height: 36px; border-radius: 50%; background: #2563eb; color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px;">
                    <?= $hurufInisial; ?>
                </div>
                <span style="font-weight: 600; font-size: 13px; color: var(--ink);"><?= htmlspecialchars($namaUser); ?></span>
            </button>

            <div id="profileDropdownMenu" style="display: none; position: absolute; right: 0; top: 50px; width: 240px; background: var(--card-bg); border: 1px solid var(--line); border-radius: 14px; box-shadow: 0 10px 25px rgba(0,0,0,0.15); padding: 8px 0; z-index: 100;">
                <div style="padding: 12px 16px; border-bottom: 1px solid var(--line);">
                    <div style="font-weight: 700; font-size: 14px; color: var(--ink);">@<?= htmlspecialchars(strtolower(str_replace(' ', '', $namaUser))); ?></div>
                    <div style="font-size: 11px; color: var(--muted); text-transform: uppercase; margin-top: 2px;"><?= htmlspecialchars($roleUser); ?></div>
                </div>

                <div style="padding: 6px 0;">
                    <a href="profil.php" style="display: block; padding: 8px 16px; font-size: 13px; color: var(--ink); text-decoration: none;" class="hover:bg-slate-100 dark:hover:bg-slate-800">👤 Profil Saya</a>
                    <a href="pengaturan.php" style="display: block; padding: 8px 16px; font-size: 13px; color: var(--ink); text-decoration: none;" class="hover:bg-slate-100 dark:hover:bg-slate-800">⚙️ Pengaturan</a>
                </div>

                <?php if ($isAdmin): ?>
                <div style="border-top: 1px solid var(--line); padding: 6px 0;">
                    <a href="dashboard_admin.php" style="display: block; padding: 8px 16px; font-size: 13px; color: #2563eb; font-weight: 700; text-decoration: none;" class="hover:bg-slate-100 dark:hover:bg-slate-800">📊 Admin Dashboard</a>
                    <a href="admin-buku.php" style="display: block; padding: 8px 16px; font-size: 13px; color: var(--ink); text-decoration: none;" class="hover:bg-slate-100 dark:hover:bg-slate-800">📖 Kelola Buku</a>
                    <a href="admin-anggota.php" style="display: block; padding: 8px 16px; font-size: 13px; color: var(--ink); text-decoration: none;" class="hover:bg-slate-100 dark:hover:bg-slate-800">👥 Kelola Anggota</a>
                </div>
                <?php endif; ?>

                <div style="border-top: 1px solid var(--line); padding: 6px 0;">
                    <a href="logout.php" style="display: block; padding: 8px 16px; font-size: 13px; color: #dc2626; font-weight: 600; text-decoration: none;" class="hover:bg-red-50">🚪 Keluar</a>
                </div>
            </div>
        </div>

    </div>
</header>

<script>
    function toggleProfileMenu() {
        let menu = document.getElementById('profileDropdownMenu');
        menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
    }

    window.addEventListener('click', function(e) {
        let container = document.getElementById('profileDropdownContainer');
        if (!container.contains(e.target)) {
            document.getElementById('profileDropdownMenu').style.display = 'none';
        }
    });
</script>