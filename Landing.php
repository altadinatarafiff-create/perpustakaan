<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/skaju-base.php';
if (isset($_GET['mobile'])) {
    unset($_SESSION['prefer_desktop']);
}
if (isset($_GET['desktop'])) {
    $_SESSION['prefer_desktop'] = true;
}
// Auto-redirect ke versi mobile jika dari HP
if (!isset($_GET['desktop']) && !isset($_SESSION['prefer_desktop'])) {
    $ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
    if (preg_match('/mobile|android|iphone|ipod|blackberry|opera mini|iemobile|wpdesktop/i', $ua)) {
        header("Location: mobile/landing.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="manifest" href="<?= skaju_url('manifest.json') ?>">
    <script src="<?= skaju_url('push-client.js') ?>"></script>
    <title>Skaju Pustaka - SMK Negeri 7 Batam</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        navy: '#1E3A5F',
                        navydeep: '#142844',
                        navytint: '#EAF0F7',
                        accent: '#C2410C',
                        cream: '#F8F7F4',
                        line: '#E2DDD3',
                        ink: '#1A202C',
                        muted: '#4A5568',
                        darkbg: '#0F172A',
                        darkcard: '#1E293B',
                        darkborder: '#334155',
                        darktext: '#F1F5F9',
                        darkmuted: '#94A3B8',
                        skajuyellow: '#FBBF24'
                    },
                    fontFamily: {
                        display: ['Plus Jakarta Sans', 'sans-serif'],
                        body: ['Inter', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <script>
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
    <style>
        /* Ponsel: tombol utama, chip filter, dan toggle tema minimal 44px. */
        @media (max-width: 639px) {
            header a[href="daftar.php"],
            header a[href="login.php"],
            .filter-chip {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-height: 44px;
            }

            #themeToggle {
                width: 44px;
                height: 44px;
                flex-shrink: 0;
            }

            /* Header harus muat satu baris: teks brand menyusut, tombol tetap utuh. */
            header > div { gap: 8px; }

            header .brand {
                min-width: 0;
                flex: 1 1 auto;
            }

            header .brand-text { min-width: 0; }

            header .brand-title {
                font-size: 14px;
                line-height: 1.2;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            header .brand-sub { display: none; }

            header .header-actions {
                gap: 6px;
                flex-shrink: 0;
            }

            header .header-actions a[href="daftar.php"],
            header .header-actions a[href="login.php"] {
                padding-left: 10px;
                padding-right: 10px;
                font-size: 12px;
                white-space: nowrap;
            }

            /* Hero tidak dipaksa setinggi layar; section dirapatkan. */
            main > section:first-of-type {
                min-height: auto;
                padding-top: 32px;
                padding-bottom: 32px;
            }

            #fiturGrid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 12px;
            }

            #fiturGrid > div {
                padding: 16px;
            }

            #fiturGrid > div > div:first-child {
                width: 32px;
                height: 32px;
                margin-bottom: 8px;
                font-size: 13px;
            }

            #fiturGrid h3 {
                font-size: 14px;
                line-height: 1.3;
            }

            #fiturGrid p {
                font-size: 12px;
                line-height: 1.45;
                margin-top: 2px;
            }

            #katalog,
            #program,
            #informasi {
                padding-top: 40px;
                padding-bottom: 40px;
            }
        }

        @media (max-width: 359px) {
            header .brand-text { display: none; }
        }
    </style>
</head> 

<body id="atas" class="bg-white dark:bg-darkbg text-ink dark:text-darktext font-body antialiased transition-colors duration-300">
    
    <!-- NAVBAR -->
    <header class="sticky top-0 z-40 bg-white/95 dark:bg-darkcard/95 border-b border-line dark:border-darkborder backdrop-blur-md">
        <div class="max-w-6xl mx-auto px-3 sm:px-6 h-20 flex items-center justify-between gap-2">
            <a href="#" class="brand flex min-w-0 items-center gap-2">
                <img src="pic/logo-skaju.png" alt="Logo Skaju Pustaka" class="w-10 h-10 sm:w-12 sm:h-12 object-contain bg-transparent" onerror="this.src='logo-skaju.png'">
                <div class="brand-text flex min-w-0 flex-col">
                    <span class="brand-title font-display font-bold text-sm sm:text-base text-navy dark:text-white leading-tight">Skaju Pustaka</span>
                    <span class="brand-sub font-display text-[9px] sm:text-[10px] font-semibold text-muted dark:text-darkmuted tracking-wide sm:tracking-wider uppercase">Perpustakaan Digital</span>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-5 lg:gap-6 text-sm font-medium">
                <a href="#katalog" class="text-navy dark:text-darktext hover:text-blue-600 dark:hover:text-sky-400 transition-colors">Pinjam Buku</a>
                <a href="#program" class="text-navy dark:text-darktext hover:text-blue-600 dark:hover:text-sky-400 transition-colors">Program</a>
                <a href="#informasi" class="text-navy dark:text-darktext hover:text-blue-600 dark:hover:text-sky-400 transition-colors">Informasi</a>
                <a href="tentang.php" class="text-navy dark:text-darktext hover:text-blue-600 dark:hover:text-sky-400 transition-colors">Tentang</a>
            </nav>

            <div class="header-actions flex shrink-0 items-center gap-2 sm:gap-3">
                <a href="daftar.php" class="hidden min-[360px]:inline-block px-3 py-2 text-xs sm:px-4 sm:text-sm bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg transition-colors shadow-sm">Daftar</a>
                <a href="login.php" class="px-3 py-2 text-xs sm:px-4 sm:text-sm border border-blue-600 text-blue-600 dark:text-sky-400 dark:border-sky-400 hover:bg-blue-50 dark:hover:bg-slate-800 font-semibold rounded-lg transition-colors">Login</a>
                
                <button id="themeToggle" onclick="toggleTheme()" class="w-9 h-9 sm:w-10 sm:h-10 bg-white dark:bg-slate-800 text-navy dark:text-skajuyellow border border-line dark:border-darkborder rounded-full shadow-sm hover:scale-105 transition-all flex items-center justify-center focus:outline-none" aria-label="Toggle Mode">
                    <svg id="sunIcon" class="w-4 h-4 hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    <svg id="moonIcon" class="w-4 h-4 block dark:hidden text-navy" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                    </svg>
                </button>
            </div>
        </div>
    </header>

    <main>
        <!-- HERO SECTION -->
        <section class="bg-cream dark:bg-slate-900 border-b border-line dark:border-darkborder min-h-[calc(100vh-80px)] flex items-center py-12 transition-colors">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 grid lg:grid-cols-2 gap-12 items-center w-full">
                <div>
                    <span class="inline-block text-xs font-semibold uppercase tracking-wider px-3 py-1 bg-navytint dark:bg-navy/50 text-navy dark:text-sky-300 rounded-full mb-4">
                        SMK Negeri 7 Batam
                    </span>
                    <h1 class="font-display font-extrabold text-3xl sm:text-5xl text-navy dark:text-white leading-tight">
                        Pusat Literatur, Ilmu, dan Diskusi Siswa.
                    </h1>
                    <p class="text-muted dark:text-darkmuted text-base sm:text-lg mt-4 leading-relaxed">
                        Akses ribuan koleksi buku pelajaran, fiksi, dan referensi ilmiah untuk mendukung kegiatan belajar mengajar secara mandiri dan terstruktur.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-4">
                        <a href="#katalog" class="px-6 py-3 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition-colors shadow-sm">
                            Jelajahi Katalog
                        </a>
                        <a href="#informasi" class="px-6 py-3 border border-line dark:border-darkborder bg-white dark:bg-darkcard text-navy dark:text-white font-semibold rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                            Jam Operasional
                        </a>
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div class="space-y-3">
                        <img src="buku/buku-07.jpg" alt="Cover" class="w-full h-48 sm:h-64 object-cover rounded-xl shadow-md" onerror="this.src='https://placehold.co/200x300?text=Buku'">
                        <img src="buku/buku-02.jpg" alt="Cover" class="w-full h-36 sm:h-48 object-cover rounded-xl shadow-md" onerror="this.src='https://placehold.co/200x300?text=Buku'">
                    </div>
                    <div class="space-y-3 pt-6">
                        <img src="buku/buku-03.jpg" alt="Cover" class="w-full h-36 sm:h-48 object-cover rounded-xl shadow-md" onerror="this.src='https://placehold.co/200x300?text=Buku'">
                        <img src="buku/buku-05.jpg" alt="Cover" class="w-full h-48 sm:h-64 object-cover rounded-xl shadow-md" onerror="this.src='https://placehold.co/200x300?text=Buku'">
                    </div>
                    <div class="space-y-3">
                        <img src="buku/buku-08.jpg" alt="Cover" class="w-full h-48 sm:h-64 object-cover rounded-xl shadow-md" onerror="this.src='https://placehold.co/200x300?text=Buku'">
                        <img src="buku/buku-10.jpg" alt="Cover" class="w-full h-36 sm:h-48 object-cover rounded-xl shadow-md" onerror="this.src='https://placehold.co/200x300?text=Buku'">
                    </div>
                </div>
            </div>
        </section>

        <!-- FITUR -->
        <section class="py-12 bg-white dark:bg-darkbg border-b border-line dark:border-darkborder transition-colors">
            <div class="max-w-6xl mx-auto px-4 sm:px-6">
                <div id="fiturGrid" class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div class="p-6 rounded-xl border border-line dark:border-darkborder bg-cream/50 dark:bg-darkcard">
                        <div class="w-10 h-10 rounded-lg bg-navytint dark:bg-slate-700 text-navy dark:text-sky-300 flex items-center justify-center font-bold mb-4">1</div>
                        <h3 class="font-display font-bold text-lg text-navy dark:text-skajuyellow">Peminjaman Mudah</h3>
                        <p class="text-muted dark:text-darkmuted text-sm mt-1">Pinjam buku teks atau fiksi melalui sistem online dan verifikasi kartu pelajar.</p>
                    </div>
                    <div class="p-6 rounded-xl border border-line dark:border-darkborder bg-cream/50 dark:bg-darkcard">
                        <div class="w-10 h-10 rounded-lg bg-navytint dark:bg-slate-700 text-navy dark:text-sky-300 flex items-center justify-center font-bold mb-4">2</div>
                        <h3 class="font-display font-bold text-lg text-navy dark:text-skajuyellow">Ruang Baca Nyaman</h3>
                        <p class="text-muted dark:text-darkmuted text-sm mt-1">Dilengkapi area baca dan meja diskusi kelompok untuk mendukung kolaborasi belajar.</p>
                    </div>
                    <div class="p-6 rounded-xl border border-line dark:border-darkborder bg-cream/50 dark:bg-darkcard">
                        <div class="w-10 h-10 rounded-lg bg-navytint dark:bg-slate-700 text-navy dark:text-sky-300 flex items-center justify-center font-bold mb-4">3</div>
                        <h3 class="font-display font-bold text-lg text-navy dark:text-skajuyellow">Suasana Kondusif</h3>
                        <p class="text-muted dark:text-darkmuted text-sm mt-1">Lingkungan perpustakaan yang tenang, bersih, dan sangat nyaman untuk fokus belajar.</p>
                    </div>
                    <div class="p-6 rounded-xl border border-line dark:border-darkborder bg-cream/50 dark:bg-darkcard">
                        <div class="w-10 h-10 rounded-lg bg-navytint dark:bg-slate-700 text-navy dark:text-sky-300 flex items-center justify-center font-bold mb-4">4</div>
                        <h3 class="font-display font-bold text-lg text-navy dark:text-skajuyellow">Katalog Digital</h3>
                        <p class="text-muted dark:text-darkmuted text-sm mt-1">Pengecekan ketersediaan buku fisik secara praktis melalui portal perpustakaan.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- KATALOG -->
        <section id="katalog" class="py-16 bg-white dark:bg-darkbg border-b border-line dark:border-darkborder transition-colors">
            <div class="max-w-6xl mx-auto px-4 sm:px-6">
                <div class="flex flex-col md:flex-row md:items-end justify-between mb-8 gap-4">
                    <div>
                        <h2 class="font-display font-bold text-2xl sm:text-3xl text-navy dark:text-white">Koleksi Terpopuler</h2>
                        <p class="text-muted dark:text-darkmuted text-sm mt-1">Buku yang paling sering dicari dan dipinjam siswa semester ini.</p>
                    </div>
                    <div class="relative w-full md:w-72">
                        <input type="text" id="searchInput" onkeyup="searchBooks()" placeholder="Cari judul buku..." class="w-full pl-10 pr-4 py-2 border border-line dark:border-darkborder dark:bg-darkcard dark:text-white rounded-lg text-sm focus:outline-none focus:border-navy">
                        <svg class="w-4 h-4 text-muted dark:text-darkmuted absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </div>

                <div id="filterBar" class="flex flex-wrap gap-2 mb-6 text-sm">
                    <button type="button" data-filter="all" onclick="filterCategory('all')" class="filter-chip px-4 py-1.5 rounded-full border border-navy bg-navy text-white font-medium transition-colors">Semua</button>
                    <button type="button" data-filter="fiksi" onclick="filterCategory('fiksi')" class="filter-chip px-4 py-1.5 rounded-full border border-line dark:border-darkborder bg-cream dark:bg-darkcard text-muted dark:text-darkmuted hover:border-navy font-medium transition-colors">Fiksi & Fantasi</button>
                    <button type="button" data-filter="klasik" onclick="filterCategory('klasik')" class="filter-chip px-4 py-1.5 rounded-full border border-line dark:border-darkborder bg-cream dark:bg-darkcard text-muted dark:text-darkmuted hover:border-navy font-medium transition-colors">Klasik</button>
                    <button type="button" data-filter="remaja" onclick="filterCategory('remaja')" class="filter-chip px-4 py-1.5 rounded-full border border-line dark:border-darkborder bg-cream dark:bg-darkcard text-muted dark:text-darkmuted hover:border-navy font-medium transition-colors">Anak & Remaja</button>
                </div>

                <div id="bookGrid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                    <div class="book-card bg-cream dark:bg-darkcard p-3 rounded-xl border border-line dark:border-darkborder flex flex-col justify-between cursor-pointer hover:shadow-md transition-shadow" data-category="fiksi" onclick="openBookModal('Harry Potter', 'Fiksi / Fantasi', 'J.K. Rowling', 'Tersedia', 'buku/buku-02.jpg')">
                        <div class="relative">
                            <span class="absolute top-2 right-2 bg-emerald-600 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">Tersedia</span>
                            <img src="buku/buku-02.jpg" alt="Harry Potter" class="w-full h-44 object-cover rounded-lg">
                        </div>
                        <div class="mt-3">
                            <h4 class="book-title font-display font-bold text-sm leading-snug dark:text-white">Harry Potter</h4>
                            <p class="text-xs text-muted dark:text-darkmuted mt-1">Fiksi / Fantasi</p>
                        </div>
                    </div>

                    <div class="book-card bg-cream dark:bg-darkcard p-3 rounded-xl border border-line dark:border-darkborder flex flex-col justify-between cursor-pointer hover:shadow-md transition-shadow" data-category="fiksi" onclick="openBookModal('The Hobbit', 'Fiksi / Adventure', 'J.R.R. Tolkien', 'Tersedia', 'buku/buku-03.jpg')">
                        <div class="relative">
                            <span class="absolute top-2 right-2 bg-emerald-600 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">Tersedia</span>
                            <img src="buku/buku-03.jpg" alt="The Hobbit" class="w-full h-44 object-cover rounded-lg">
                        </div>
                        <div class="mt-3">
                            <h4 class="book-title font-display font-bold text-sm leading-snug dark:text-white">The Hobbit</h4>
                            <p class="text-xs text-muted dark:text-darkmuted mt-1">Fiksi / Adventure</p>
                        </div>
                    </div>

                    <div class="book-card bg-cream dark:bg-darkcard p-3 rounded-xl border border-line dark:border-darkborder flex flex-col justify-between cursor-pointer hover:shadow-md transition-shadow" data-category="klasik" onclick="openBookModal('To Kill a Mockingbird', 'Sastra / Klasik', 'Harper Lee', 'Dipinjam', 'buku/buku-04.jpg')">
                        <div class="relative">
                            <span class="absolute top-2 right-2 bg-amber-600 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">Dipinjam</span>
                            <img src="buku/buku-04.jpg" alt="Mockingbird" class="w-full h-44 object-cover rounded-lg">
                        </div>
                        <div class="mt-3">
                            <h4 class="book-title font-display font-bold text-sm leading-snug dark:text-white">Mockingbird</h4>
                            <p class="text-xs text-muted dark:text-darkmuted mt-1">Sastra / Klasik</p>
                        </div>
                    </div>

                    <div class="book-card bg-cream dark:bg-darkcard p-3 rounded-xl border border-line dark:border-darkborder flex flex-col justify-between cursor-pointer hover:shadow-md transition-shadow" data-category="klasik" onclick="openBookModal('The Little Prince', 'Klasik / Dongeng', 'Antoine de Saint-Exupéry', 'Tersedia', 'buku/buku-06.jpg')">
                        <div class="relative">
                            <span class="absolute top-2 right-2 bg-emerald-600 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">Tersedia</span>
                            <img src="buku/buku-06.jpg" alt="Little Prince" class="w-full h-44 object-cover rounded-lg">
                        </div>
                        <div class="mt-3">
                            <h4 class="book-title font-display font-bold text-sm leading-snug dark:text-white">Little Prince</h4>
                            <p class="text-xs text-muted dark:text-darkmuted mt-1">Klasik / Dongeng</p>
                        </div>
                    </div>

                    <div class="book-card bg-cream dark:bg-darkcard p-3 rounded-xl border border-line dark:border-darkborder flex flex-col justify-between cursor-pointer hover:shadow-md transition-shadow" data-category="remaja" onclick="openBookModal('Matilda', 'Anak & Remaja', 'Roald Dahl', 'Tersedia', 'buku/buku-09.jpg')">
                        <div class="relative">
                            <span class="absolute top-2 right-2 bg-emerald-600 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">Tersedia</span>
                            <img src="buku/buku-09.jpg" alt="Matilda" class="w-full h-44 object-cover rounded-lg">
                        </div>
                        <div class="mt-3">
                            <h4 class="book-title font-display font-bold text-sm leading-snug dark:text-white">Matilda</h4>
                            <p class="text-xs text-muted dark:text-darkmuted mt-1">Anak & Remaja</p>
                        </div>
                    </div>

                    <div class="book-card bg-cream dark:bg-darkcard p-3 rounded-xl border border-line dark:border-darkborder flex flex-col justify-between cursor-pointer hover:shadow-md transition-shadow" data-category="remaja" onclick="openBookModal('Wonder', 'Fiksi Motivasi', 'R.J. Palacio', 'Tersedia', 'buku/buku-10.jpg')">
                        <div class="relative">
                            <span class="absolute top-2 right-2 bg-emerald-600 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">Tersedia</span>
                            <img src="buku/buku-10.jpg" alt="Wonder" class="w-full h-44 object-cover rounded-lg">
                        </div>
                        <div class="mt-3">
                            <h4 class="book-title font-display font-bold text-sm leading-snug dark:text-white">Wonder</h4>
                            <p class="text-xs text-muted dark:text-darkmuted mt-1">Fiksi Motivasi</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- PROGRAM -->
        <section id="program" class="py-16 bg-cream dark:bg-slate-900 border-b border-line dark:border-darkborder transition-colors">
            <div class="max-w-6xl mx-auto px-4 sm:px-6">
                <div class="text-center max-w-2xl mx-auto mb-12">
                    <h2 class="font-display font-bold text-2xl sm:text-3xl text-navy dark:text-white">Program & Kegiatan Literasi</h2>
                    <p class="text-muted dark:text-darkmuted text-sm mt-2">Perpustakaan sebagai wadah mengembangkan budaya literasi positif siswa.</p>
                </div>
                <div class="grid md:grid-cols-3 gap-6">
                    <div class="bg-white dark:bg-darkcard p-6 rounded-2xl border border-line dark:border-darkborder">
                        <span class="text-xs font-bold text-accent uppercase tracking-wider">Tantangan Bulanan</span>
                        <h3 class="font-display font-bold text-xl text-navy dark:text-white mt-2">Ulasan Buku 150 Kata</h3>
                        <p class="text-muted dark:text-darkmuted text-sm mt-2 leading-relaxed">Baca buku pilihan setiap bulan, tulis ringkasan dan ulasan singkat, lalu kumpulkan ke petugas perpustakaan.</p>
                    </div>
                    <div class="bg-white dark:bg-darkcard p-6 rounded-2xl border border-line dark:border-darkborder">
                        <span class="text-xs font-bold text-navy dark:text-sky-400 uppercase tracking-wider">Komunitas</span>
                        <h3 class="font-display font-bold text-xl text-navy dark:text-white mt-2">Klub Baca Jumat Sore</h3>
                        <p class="text-muted dark:text-darkmuted text-sm mt-2 leading-relaxed">Diskusi santai membahas buku favorit bersama teman sebaya setiap hari Jumat sepulang sekolah.</p>
                    </div>
                    <div class="bg-white dark:bg-darkcard p-6 rounded-2xl border border-line dark:border-darkborder">
                        <span class="text-xs font-bold text-amber-600 uppercase tracking-wider">Kolaborasi</span>
                        <h3 class="font-display font-bold text-xl text-navy dark:text-white mt-2">Bedah Buku Bersama Guru</h3>
                        <p class="text-muted dark:text-darkmuted text-sm mt-2 leading-relaxed">Sesi khusus bersama guru mata pelajaran untuk mengulas buku referensi dan penunjang belajar.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- INFORMASI -->
        <section id="informasi" class="py-16 bg-white dark:bg-darkbg transition-colors">
            <div class="max-w-6xl mx-auto px-4 sm:px-6">
                <div class="bg-navy dark:bg-slate-800 text-white rounded-3xl p-8 sm:p-12 grid lg:grid-cols-2 gap-8 items-center border border-transparent dark:border-darkborder">
                    <div>
                        <h2 class="font-display font-bold text-2xl sm:text-3xl text-white dark:text-skajuyellow">Informasi Layanan & Lokasi</h2>
                        <p class="text-slate-200 text-sm mt-3 leading-relaxed">
                            Perpustakaan SMK Negeri 7 Batam terbuka untuk seluruh siswa dan staf. Silakan berkunjung sesuai jadwal operasional.
                        </p>
                        <div class="mt-6 space-y-3 text-sm">
                            <div class="flex items-center gap-3">
                                <span class="w-2 h-2 rounded-full bg-orange-500"></span>
                                <span><strong>Lokasi:</strong> Samping Lab TKJ</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="w-2 h-2 rounded-full bg-orange-500"></span>
                                <span><strong>Jam Buka:</strong> Senin – Jumat, 07.00 – 15.30 WIB</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="w-2 h-2 rounded-full bg-orange-500"></span>
                                <span><strong>Aturan Peminjaman:</strong> Maksimal 3 buku selama 7 hari</span>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white dark:bg-darkcard text-ink dark:text-darktext p-6 rounded-2xl">
                        <h3 class="font-display font-bold text-lg text-navy dark:text-skajuyellow mb-4">Jadwal Kunjungan Kelas Minggu Ini</h3>
                        <ul class="divide-y divide-line dark:divide-darkborder text-sm">
                            <li class="py-2.5 flex justify-between">
                                <span class="font-medium text-navy dark:text-sky-400">Senin, 08.00 WIB</span>
                                <span class="text-muted dark:text-darkmuted">X RPL 1</span>
                            </li>
                            <li class="py-2.5 flex justify-between">
                                <span class="font-medium text-navy dark:text-sky-400">Selasa, 10.00 WIB</span>
                                <span class="text-muted dark:text-darkmuted">XI RPL 1</span>
                            </li>
                            <li class="py-2.5 flex justify-between">
                                <span class="font-medium text-navy dark:text-sky-400">Rabu, 09.00 WIB</span>
                                <span class="text-muted dark:text-darkmuted">Slot Kosong</span>
                            </li>
                            <li class="py-2.5 flex justify-between">
                                <span class="font-medium text-navy dark:text-sky-400">Kamis, 13.00 WIB</span>
                                <span class="text-muted dark:text-darkmuted">XII RPL</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- MODAL BUKU -->
    <div id="bookModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center p-4 z-50 backdrop-blur-sm">
        <div class="bg-white dark:bg-darkcard dark:text-white rounded-2xl max-w-md w-full p-6 relative border dark:border-darkborder">
            <div class="flex gap-4">
                <img id="modalImg" src="" alt="Cover" class="w-28 h-40 object-cover rounded-lg shadow">
                <div>
                    <span id="modalStatus" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-600 text-white">Tersedia</span>
                    <h3 id="modalTitle" class="font-display font-bold text-xl text-navy dark:text-white mt-2">Judul Buku</h3>
                    <p id="modalCategory" class="text-xs text-muted dark:text-darkmuted">Kategori</p>
                    <p class="text-xs text-navy dark:text-sky-300 mt-2"><strong>Penulis:</strong> <span id="modalAuthor">-</span></p>
                </div>
            </div>
            <p class="text-sm text-muted dark:text-darkmuted mt-4 leading-relaxed">
                Buku ini terdaftar di sistem perpustakaan. Silakan login untuk mengajukan peminjaman buku.
            </p>
            <div class="mt-6 flex justify-end">
                <button onclick="closeBookModal()" class="px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded-lg">Tutup</button>
            </div>
        </div>
    </div>

    <!-- FOOTER -->
    <footer class="bg-navydeep dark:bg-darkcard border-t border-navydeep dark:border-darkborder pt-12 pb-8 transition-colors">
        <div class="max-w-6xl mx-auto px-4 sm:px-6">
            <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr]">
                <div>
                    <a href="#atas" class="inline-flex items-center gap-2 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-skajuyellow focus-visible:ring-offset-2 focus-visible:ring-offset-navydeep dark:focus-visible:ring-offset-darkcard">
                        <img src="pic/logo-skaju.png" alt="Logo Skaju Pustaka" class="w-12 h-12 object-contain bg-transparent" onerror="this.src='logo-skaju.png'">
                        <span class="flex flex-col">
                            <span class="font-display font-bold text-base text-white leading-tight">Skaju Pustaka</span>
                            <span class="font-display text-[10px] font-semibold text-navytint/70 tracking-wider uppercase">SMK Negeri 7 Batam</span>
                        </span>
                    </a>
                    <p class="text-sm text-navytint/80 mt-4 leading-relaxed max-w-sm">
                        Perpustakaan digital sekolah untuk menemukan koleksi buku, jadwal kunjungan kelas, dan kegiatan literasi.
                    </p>
                    <address class="not-italic mt-5 space-y-2.5 text-sm text-navytint/80">
                        <span class="flex items-start gap-2.5">
                            <span class="w-2 h-2 rounded-full bg-orange-500 mt-1.5 shrink-0" aria-hidden="true"></span>
                            <span><strong class="font-semibold text-white">Lokasi:</strong> Samping Lab TKJ, SMK Negeri 7 Batam</span>
                        </span>
                        <span class="flex items-start gap-2.5">
                            <span class="w-2 h-2 rounded-full bg-orange-500 mt-1.5 shrink-0" aria-hidden="true"></span>
                            <span><strong class="font-semibold text-white">Jam buka:</strong> Senin sampai Jumat, 07.00 sampai 15.30 WIB</span>
                        </span>
                    </address>
                </div>

                <nav aria-label="Layanan perpustakaan">
                    <h2 class="font-display font-bold text-sm text-skajuyellow uppercase tracking-wider">Layanan</h2>
                    <ul class="mt-4 space-y-1 text-sm text-navytint/80">
                        <li class="flex items-start gap-2.5">
                            <span class="w-2 h-2 rounded-full bg-orange-500 mt-2 shrink-0" aria-hidden="true"></span>
                            <span class="py-2">Maksimal 3 buku selama 7 hari</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="w-2 h-2 rounded-full bg-orange-500 mt-2 shrink-0" aria-hidden="true"></span>
                            <span class="py-2">Verifikasi dengan kartu pelajar</span>
                        </li>
                        <li>
                            <a href="#informasi" class="inline-flex items-center min-h-[44px] py-2 hover:text-white underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-skajuyellow rounded">Jadwal kunjungan kelas</a>
                        </li>
                        <li>
                            <a href="#program" class="inline-flex items-center min-h-[44px] py-2 hover:text-white underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-skajuyellow rounded">Program literasi</a>
                        </li>
                    </ul>
                </nav>

                <nav aria-label="Tautan cepat">
                    <h2 class="font-display font-bold text-sm text-skajuyellow uppercase tracking-wider">Tautan</h2>
                    <ul class="mt-4 space-y-1 text-sm">
                        <li><a href="#katalog" class="inline-flex items-center min-h-[44px] py-2 text-navytint/80 hover:text-white underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-skajuyellow rounded">Jelajahi katalog</a></li>
                        <li><a href="katalog.php" class="inline-flex items-center min-h-[44px] py-2 text-navytint/80 hover:text-white underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-skajuyellow rounded">Katalog buku</a></li>
                        <li><a href="tentang.php" class="inline-flex items-center min-h-[44px] py-2 text-navytint/80 hover:text-white underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-skajuyellow rounded">Tentang kami</a></li>
                        <li><a href="daftar.php" class="inline-flex items-center min-h-[44px] py-2 text-navytint/80 hover:text-white underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-skajuyellow rounded">Daftar akun</a></li>
                        <li><a href="login.php" class="inline-flex items-center min-h-[44px] py-2 text-navytint/80 hover:text-white underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-skajuyellow rounded">Login siswa dan admin</a></li>
                    </ul>
                </nav>
            </div>

            <div class="mt-10 pt-6 border-t border-white/15 dark:border-darkborder flex flex-col sm:flex-row items-center justify-between gap-3 text-center sm:text-left">
                <div class="text-sm">
                    <p class="font-semibold text-white">Skaju Pustaka, Platform Digital SMK Negeri 7 Batam</p>
                    <p class="text-xs text-navytint/70 mt-1">&copy; 2026 <strong class="text-skajuyellow">KK KELOMPOK 3</strong>, Pembimbing: <strong class="text-skajuyellow">Debby Fransurya, S.Kom., Gr.</strong></p>
                </div>
                <a href="#atas" class="inline-flex items-center min-h-[44px] px-4 py-2 text-xs font-semibold text-navydeep bg-white border border-white/30 rounded-lg hover:bg-navytint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-skajuyellow focus-visible:ring-offset-2 focus-visible:ring-offset-navydeep dark:focus-visible:ring-offset-darkcard transition-colors">Kembali ke atas &uarr;</a>
            </div>
        </div>
    </footer>

    <script>
        function toggleTheme() {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.theme = 'light';
            } else {
                document.documentElement.classList.add('dark');
                localStorage.theme = 'dark';
            }
        }

        function searchBooks() {
            let input = document.getElementById('searchInput').value.toLowerCase();
            let books = document.getElementsByClassName('book-card');

            for (let i = 0; i < books.length; i++) {
                let title = books[i].getElementsByClassName('book-title')[0].innerText.toLowerCase();
                if (title.includes(input)) {
                    books[i].style.display = "flex";
                } else {
                    books[i].style.display = "none";
                }
            }
        }

        function filterCategory(category) {
            let books = document.getElementsByClassName('book-card');

            for (let i = 0; i < books.length; i++) {
                if (category === 'all' || books[i].getAttribute('data-category') === category) {
                    books[i].style.display = "flex";
                } else {
                    books[i].style.display = "none";
                }
            }

            // Perbarui tampilan tombol filter agar yang aktif terlihat jelas
            const tombolFilter = document.querySelectorAll('#filterBar .filter-chip');
            tombolFilter.forEach(function (tombol) {
                const aktif = tombol.getAttribute('data-filter') === category;
                tombol.classList.toggle('bg-navy', aktif);
                tombol.classList.toggle('border-navy', aktif);
                tombol.classList.toggle('text-white', aktif);
                tombol.classList.toggle('bg-cream', !aktif);
                tombol.classList.toggle('dark:bg-darkcard', !aktif);
                tombol.classList.toggle('border-line', !aktif);
                tombol.classList.toggle('dark:border-darkborder', !aktif);
                tombol.classList.toggle('text-muted', !aktif);
                tombol.classList.toggle('dark:text-darkmuted', !aktif);
            });
        }

        function openBookModal(title, category, author, status, imgSrc) {
            document.getElementById('modalTitle').innerText = title;
            document.getElementById('modalCategory').innerText = category;
            document.getElementById('modalAuthor').innerText = author;
            document.getElementById('modalStatus').innerText = status;
            document.getElementById('modalImg').src = imgSrc;
            
            if(status === 'Dipinjam') {
                document.getElementById('modalStatus').className = "text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-600 text-white";
            } else {
                document.getElementById('modalStatus').className = "text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-600 text-white";
            }

            document.getElementById('bookModal').classList.remove('hidden');
            document.getElementById('bookModal').classList.add('flex');
        }

        function closeBookModal() {
            document.getElementById('bookModal').classList.remove('flex');
            document.getElementById('bookModal').classList.add('hidden');
        }
    </script>
</body>
</html>