<?php


if (!function_exists('skaju_guest_aman')) {
    function skaju_guest_aman($data)
    {
        return htmlspecialchars(
            (string)($data ?? ''),
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

$guest_variant = $guest_variant ?? 'full';
$auth_page = $auth_page ?? 'login';
$home_url = $home_url ?? 'index.php';

if ($guest_variant === 'auth') :
    $isLogin = ($auth_page === 'login');
?>
<style>
    .brand-icon-logo {
        width: 42px;
        height: 42px;
        flex-shrink: 0;
        border-radius: 12px;
        object-fit: cover;
        display: block;
        background: #fff;
        box-shadow: 0 8px 20px rgba(37, 99, 235, .25);
    }
</style>
<header class="nav">
    <a href="<?= skaju_guest_aman($home_url); ?>" class="brand">
        <img
            src="pic/logobuk.jpg"
            alt="Logo Perpustakaan Skaju"
            class="brand-icon-logo"
            width="42"
            height="42"
        >
        <div>
            <div class="brand-name">Perpus Skaju</div>
            <span class="brand-sub">Perpustakaan Digital</span>
        </div>
    </a>
    <nav class="nav-links">
        <!-- BACK BUTTON (untuk halaman auth guest) -->
        <a href="<?= skaju_guest_aman($home_url); ?>" class="back-btn" aria-label="Kembali" style="display:inline-flex;align-items:center;justify-content:center;width:38px;height:38px;border-radius:10px;border:1px solid #dbeafe;background:#fff;color:#1e293b;text-decoration:none;margin-right:8px;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
        </a>
        <!-- <a href="<?= skaju_guest_aman($home_url); ?>">Home</a> -->
        <?php if ($isLogin) : ?>
            <a href="login.php" class="active">Masuk</a>
        <?php else : ?>
            <a href="daftar.php" class="active">Daftar</a>
        <?php endif; ?>
    </nav>
</header>
<?php else : ?>

<div class="topbar">
    <div class="container topbar-inner">
        <p>
            Perpustakaan SMK Negeri 7 Batam,
            Senin sampai Jumat, 07.00 sampai 15.30 WIB
        </p>
        <p class="topbar-sub">
            Silakan masuk atau daftar sebagai anggota
        </p>
    </div>
</div>


<header class="site-header">
    <div class="container header-inner">

        <a href="#atas" class="brand" aria-label="Perpustakaan beranda">
            <img
                src="pic/logobuk.jpg"
                alt="Logo Perpustakaan Skaju"
                class="brand-logo-img"
                width="40"
                height="40"
            >
            <span class="brand-text">
                <span class="brand-title">Perpustakaan Skaju</span>
                <span class="brand-sub">PERPUSTAKAAN DIGITAL</span>
            </span>
        </a>

        <nav class="main-nav" aria-label="Navigasi utama">
            <a href="#katalog">Pinjam Buku</a>
            <a href="#pilihan">Pilihan Pustakawan</a>
            <a href="#kolaborasi">Kolaborasi</a>
            <a href="#baru">Buku Baru</a>
            <a href="#kunjungan">Kunjungan</a>
        </nav>

        <!-- BACK BUTTON (untuk halaman guest) -->
        <a href="index.php" class="back-btn" aria-label="Kembali ke Beranda" style="display:inline-flex;align-items:center;justify-content:center;width:38px;height:38px;border-radius:10px;border:1px solid #dbeafe;background:#fff;color:#1e293b;text-decoration:none;margin-right:8px;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
        </a>

        <div class="header-actions">
            <a href="login.php" class="btn btn-outline btn-sm-inline">
                Masuk
            </a>
            <a href="daftar.php" class="btn btn-primary on-dark">
                Daftar
            </a>
            <button
                id="menu-btn"
                type="button"
                class="menu-btn"
                aria-expanded="false"
                aria-controls="menu-mobile"
                aria-label="Buka menu"
            >
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path
                        d="M3 5h14M3 10h14M3 15h14"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                    />
                </svg>
            </button>
        </div>

    </div>

    <div id="menu-mobile" class="mobile-menu">
        <nav class="mobile-nav" aria-label="Navigasi seluler">
            <a href="Landing.php">Beranda</a>
            <a href="#katalog">Pinjam Buku</a>
            <a href="#pilihan">Pilihan Pustakawan</a>
            <a href="#kolaborasi">Kolaborasi</a>
            <a href="#baru">Buku Baru</a>
            <a href="#kunjungan">Kunjungan</a>
            <a href="login.php">Masuk</a>
            <a href="daftar.php">Daftar</a>
        </nav>
    </div>
</header>
<script>
    (function () {
        const menuBtn = document.getElementById('menu-btn');
        const mobileMenu = document.getElementById('menu-mobile');
        if (!menuBtn || !mobileMenu) return;

        menuBtn.addEventListener('click', function () {
            const isOpen = menuBtn.getAttribute('aria-expanded') === 'true';
            menuBtn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
            menuBtn.setAttribute('aria-label', isOpen ? 'Buka menu' : 'Tutup menu');
            mobileMenu.classList.toggle('open', !isOpen);
        });
    })();
</script>
<?php endif; ?>
