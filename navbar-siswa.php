<?php
$siswaNama = $siswaNama ?? ($_SESSION['username'] ?? 'Siswa');
$activePage = $activePage ?? 'dashboard';

$menuSiswa = [
    'dashboard' => [
        'label' => 'Dashboard',
        'icon' => '⌂',
        'url' => 'dashboard_siswa.php'
    ],
    'buku' => [
        'label' => 'Koleksi Buku',
        'icon' => '▤',
        'url' => 'buku.php'
    ],
    'peminjaman' => [
        'label' => 'Peminjaman',
        'icon' => '▣',
        'url' => 'peminjaman-siswa.php'
    ],
    'riwayat' => [
        'label' => 'Riwayat',
        'icon' => '◷',
        'url' => 'riwayat-peminjaman.php'
    ],
    'kunjungan' => [
        'label' => 'Kunjungan',
        'icon' => '⌖',
        'url' => 'kunjungan-siswa.php'
    ]
];

$inisialSiswa = strtoupper(substr($siswaNama, 0, 1));
?>

<style>
    .student-navbar {
        position: sticky;
        top: 0;
        z-index: 90;
        width: 100%;
        background: rgba(255, 255, 255, .94);
        border-bottom: 1px solid #dbeafe;
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
    }

    .dark .student-navbar {
        background: rgba(30, 41, 59, .94);
        border-color: #334155;
    }

    .student-navbar-inner {
        max-width: 1200px;
        margin: auto;
        padding: 14px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 22px;
    }

    .student-brand {
        display: flex;
        align-items: center;
        gap: 11px;
        text-decoration: none;
        flex-shrink: 0;
    }

    .student-brand-icon {
        width: 43px;
        height: 43px;
        display: grid;
        place-items: center;
        background: linear-gradient(135deg, #2563eb, #38bdf8);
        color: white;
        border-radius: 13px;
        font-size: 23px;
        font-weight: 800;
        box-shadow: 0 5px 12px rgba(37, 99, 235, .2);
    }

    .student-brand-name {
        color: #1d4ed8;
        font-family: var(--font-display, sans-serif);
        font-weight: 800;
        font-size: 17px;
        letter-spacing: -.4px;
    }

    .student-brand-caption {
        display: block;
        color: #64748b;
        font-size: 10px;
        margin-top: 2px;
    }

    .dark .student-brand-name {
        color: #7dd3fc;
    }

    .student-nav-links {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-wrap: wrap;
        gap: 5px;
    }

    .student-nav-links a {
        text-decoration: none;
        padding: 10px 13px;
        border-radius: 9px;
        color: #64748b;
        font-size: 12px;
        font-weight: 600;
        transition: .2s ease;
        white-space: nowrap;
    }

    .student-nav-links a:hover {
        color: #2563eb;
        background: #eff6ff;
    }

    .student-nav-links a.active {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .dark .student-nav-links a {
        color: #cbd5e1;
    }

    .dark .student-nav-links a:hover,
    .dark .student-nav-links a.active {
        background: rgba(56, 189, 248, .12);
        color: #38bdf8;
    }

    .student-account {
        display: flex;
        align-items: center;
        gap: 9px;
        flex-shrink: 0;
    }

    .student-avatar {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        background: linear-gradient(135deg, #2563eb, #38bdf8);
        color: white;
        font-weight: 800;
        font-size: 14px;
    }

    .student-account-name {
        color: #0f172a;
        font-size: 12px;
        font-weight: 700;
        max-width: 105px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .student-account-role {
        display: block;
        color: #64748b;
        font-size: 10px;
        margin-top: 3px;
    }

    .dark .student-account-name {
        color: #f1f5f9;
    }

    .student-logout {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        color: #dc2626;
        border: 1px solid #fecaca;
        border-radius: 9px;
        padding: 9px 11px;
        font-size: 11px;
        font-weight: 700;
        transition: .2s ease;
    }

    .student-logout:hover {
        background: #fef2f2;
    }

    .dark .student-logout {
        border-color: #7f1d1d;
        color: #fca5a5;
    }

    @media (max-width: 950px) {
        .student-navbar-inner {
            flex-wrap: wrap;
            gap: 12px;
        }

        .student-nav-links {
            order: 3;
            width: 100%;
            justify-content: flex-start;
            overflow-x: auto;
            flex-wrap: nowrap;
            padding-bottom: 3px;
        }

        .student-account {
            margin-left: auto;
        }
    }

    @media (max-width: 480px) {
        .student-navbar-inner {
            padding: 12px 14px;
        }

        .student-account-name,
        .student-account-role {
            display: none;
        }

        .student-nav-links a {
            padding: 9px 11px;
            font-size: 11px;
        }

        .student-logout {
            padding: 8px;
        }
    }
</style>

<header class="student-navbar">
    <div class="student-navbar-inner">

        <a href="dashboard_siswa.php" class="student-brand">
            <div class="student-brand-icon">S</div>
            <div>
                <div class="student-brand-name">SKAJU</div>
                <span class="student-brand-caption">
                    Digital Library
                </span>
            </div>
        </a>

        <nav class="student-nav-links">
            <?php foreach ($menuSiswa as $key => $menu): ?>
                <a
                    href="<?= htmlspecialchars($menu['url'], ENT_QUOTES, 'UTF-8'); ?>"
                    class="<?= $activePage === $key ? 'active' : ''; ?>"
                    <?= $activePage === $key ? 'aria-current="page"' : ''; ?>>

                    <span style="margin-right:5px;">
                        <?= $menu['icon']; ?>
                    </span>

                    <?= htmlspecialchars($menu['label'], ENT_QUOTES, 'UTF-8'); ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="student-account">
            <div class="student-avatar">
                <?= htmlspecialchars($inisialSiswa, ENT_QUOTES, 'UTF-8'); ?>
            </div>

            <div>
                <div class="student-account-name">
                    <?= htmlspecialchars($siswaNama, ENT_QUOTES, 'UTF-8'); ?>
                </div>

                <span class="student-account-role">Siswa</span>
            </div>

            <a href="logout.php" class="student-logout"
               onclick="return confirm('Yakin ingin keluar dari akun?');">
                Keluar ↗
            </a>
        </div>

    </div>
</header>