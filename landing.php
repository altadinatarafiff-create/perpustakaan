<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perpustakaan Skaju - SMA / SMP</title>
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
                        darkmuted: '#94A3B8'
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
</head> 

<body class="bg-white dark:bg-darkbg text-ink dark:text-darktext font-body antialiased selection:bg-navytint selection:text-navy transition-colors duration-300">
    <nav>
        <div class="max-w-6xl mx-auto px-4 sm:px-4 py-6 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div>
                    <img src="pic/logobuk.png" alt="" width="50px">
                </div>
                <div class="flex flex-col">
                    <a href="#" class="font-display font-bold text-md text-navy dark:text-white">Perpustakaan Skaju</a>
                    <a href="#" class="font-display font-extralight text-sm text-navy dark:text-white">Perpustakaan DIGITAL</a>
                </div>
            </div>
            <div class="flex items-center gap-6">
                <a href="#katalog" class="text-navy dark:text-white hover:underline">Katalog</a>
                <a href="#program" class="text-navy dark:text-white hover:underline">Program</a>
                <a href="#informasi" class="text-navy dark:text-white hover:underline">Informasi</a>
            </div>
            <div>
                <a href="daftar.php" class="px-4 py-2 bg-accent dark:bg-orange-500 text-white font-semibold rounded-lg hover:bg-accentdark dark:hover:bg-orange-600 transition-colors">Daftar</a>
                <a href="login.php" class="px-4 py-2 bg-accent dark:bg-orange-500 text-white font-semibold rounded-lg hover:bg-accentdark dark:hover:bg-orange-600 transition-colors">Login</a>
            </div>
    </nav>
    <div class="fixed top-4 right-4 z-50">
        <button id="themeToggle" onclick="toggleTheme()" class="p-3 bg-white dark:bg-darkcard text-navy dark:text-yellow-400 border border-line dark:border-darkborder rounded-full shadow-lg hover:scale-105 transition-all flex items-center justify-center focus:outline-none" aria-label="Toggle Mode">
            <svg id="sunIcon" class="w-5 h-5 hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
            </svg>
            <svg id="moonIcon" class="w-5 h-5 block dark:hidden text-navy" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
            </svg>
        </button>
    </div>

    <main>
        <section class="bg-cream dark:bg-slate-900 border-b border-line dark:border-darkborder min-h-screen flex items-center py-12 lg:py-0 transition-colors">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 grid lg:grid-cols-2 gap-12 items-center w-full">
                <div>
                    <span class="inline-block text-xs font-semibold uppercase tracking-wider px-3 py-1 bg-navytint dark:bg-navy/50 text-navy dark:text-sky-300 rounded-full mb-4">
                        Perpustakaan Digital & Fisik
                    </span>
                    <h1 class="font-display font-extrabold text-3xl sm:text-5xl text-navy dark:text-white leading-tight">
                        Pusat Literatur, Ilmu, dan Diskusi Siswa.
                    </h1>
                    <p class="text-muted dark:text-darkmuted text-base sm:text-lg mt-4 leading-relaxed">
                        Akses ribuan koleksi buku pelajaran, fiksi, referensi ilmiah, hingga ruang baca yang nyaman untuk mendukung kegiatan belajar mengajar.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-4">
                        <a href="#katalog" class="px-6 py-3 bg-navy dark:bg-sky-600 text-white font-semibold rounded-lg hover:bg-navydeep dark:hover:bg-sky-700 transition-colors shadow-sm">
                            Jelajahi Katalog
                        </a>
                        <a href="#informasi" class="px-6 py-3 border border-line dark:border-darkborder bg-white dark:bg-darkcard text-navy dark:text-white font-semibold rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                            Jam Operasional
                        </a>
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div class="space-y-3">
                        <img src="buku/buku-07.jpg" alt="Cover Harry Potter" class="w-full h-48 sm:h-64 object-cover rounded-xl shadow-md" onerror="this.src='https://placehold.co/200x300?text=Buku+1'">
                        <img src="buku/buku-02.jpg" alt="Cover The Hobbit" class="w-full h-36 sm:h-48 object-cover rounded-xl shadow-md" onerror="this.src='https://placehold.co/200x300?text=Buku+2'">
                    </div>
                    <div class="space-y-3 pt-6">
                        <img src="buku/buku-03.jpg" alt="Cover Mockingbird" class="w-full h-36 sm:h-48 object-cover rounded-xl shadow-md" onerror="this.src='https://placehold.co/200x300?text=Buku+3'">
                        <img src="buku/buku-05.jpg" alt="Cover Little Prince" class="w-full h-48 sm:h-64 object-cover rounded-xl shadow-md" onerror="this.src='https://placehold.co/200x300?text=Buku+4'">
                    </div>
                    <div class="space-y-3">
                        <img src="buku/buku-08.jpg" alt="Cover Matilda" class="w-full h-48 sm:h-64 object-cover rounded-xl shadow-md" onerror="this.src='https://placehold.co/200x300?text=Buku+5'">
                        <img src="buku/buku-10.jpg" alt="Cover Wonder" class="w-full h-36 sm:h-48 object-cover rounded-xl shadow-md" onerror="this.src='https://placehold.co/200x300?text=Buku+6'">
                    </div>
                </div> 
            </div>
        </section>

        <section class="py-12 bg-white dark:bg-darkbg border-b border-line dark:border-darkborder transition-colors">
            <div class="max-w-6xl mx-auto px-4 sm:px-6">
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div class="p-6 rounded-xl border border-line dark:border-darkborder bg-cream/50 dark:bg-darkcard">
                        <div class="w-10 h-10 rounded-lg bg-navytint dark:bg-slate-700 text-navy dark:text-sky-300 flex items-center justify-center font-bold mb-4">1</div>
                        <h3 class="font-display font-bold text-lg dark:text-white">Peminjaman Mudah</h3>
                        <p class="text-muted dark:text-darkmuted text-sm mt-1">Pinjam buku teks atau fiksi cukup dengan menunjukkan Kartu Pelajar.</p>
                    </div>
                    <div class="p-6 rounded-xl border border-line dark:border-darkborder bg-cream/50 dark:bg-darkcard">
                        <div class="w-10 h-10 rounded-lg bg-navytint dark:bg-slate-700 text-navy dark:text-sky-300 flex items-center justify-center font-bold mb-4">2</div>
                        <h3 class="font-display font-bold text-lg dark:text-white">Ruang Baca Nyaman</h3>
                        <p class="text-muted dark:text-darkmuted text-sm mt-1">Dilengkapi AC, area karpet santai, meja diskusi grup, dan stopkontak.</p>
                    </div>
                    <div class="p-6 rounded-xl border border-line dark:border-darkborder bg-cream/50 dark:bg-darkcard">
                        <div class="w-10 h-10 rounded-lg bg-navytint dark:bg-slate-700 text-navy dark:text-sky-300 flex items-center justify-center font-bold mb-4">3</div>
                        <h3 class="font-display font-bold text-lg dark:text-white">Komputer & Wi-Fi</h3>
                        <p class="text-muted dark:text-darkmuted text-sm mt-1">Akses internet cepat untuk penelusuran materi tugas dan riset ilmiah.</p>
                    </div>
                    <div class="p-6 rounded-xl border border-line dark:border-darkborder bg-cream/50 dark:bg-darkcard">
                        <div class="w-10 h-10 rounded-lg bg-navytint dark:bg-slate-700 text-navy dark:text-sky-300 flex items-center justify-center font-bold mb-4">4</div>
                        <h3 class="font-display font-bold text-lg dark:text-white">Koleksi Digital</h3>
                        <p class="text-muted dark:text-darkmuted text-sm mt-1">Unduh e-book, jurnal pelajaran, dan e-paper melalui portal perpus.</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="katalog" class="py-16 bg-white dark:bg-darkbg border-b border-line dark:border-darkborder transition-colors">
            <div class="max-w-6xl mx-auto px-4 sm:px-6">
                <div class="flex flex-col md:flex-row md:items-end justify-between mb-8 gap-4">
                    <div>
                        <h2 class="font-display font-bold text-2xl sm:text-3xl text-navy dark:text-white">Koleksi Terpopuler</h2>
                        <p class="text-muted dark:text-darkmuted text-sm mt-1">Buku yang paling sering dipinjam oleh siswa semester ini.</p>
                    </div>
                    <div class="relative w-full md:w-72">
                        <input type="text" id="searchInput" onkeyup="searchBooks()" placeholder="Cari judul buku..." class="w-full pl-10 pr-4 py-2 border border-line dark:border-darkborder dark:bg-darkcard dark:text-white rounded-lg text-sm focus:outline-none focus:border-navy dark:focus:border-sky-400">
                        <svg class="w-4 h-4 text-muted dark:text-darkmuted absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2 mb-6 text-sm">
                    <button onclick="filterCategory('all')" class="category-btn px-4 py-1.5 rounded-full border border-navy dark:border-sky-400 bg-navy dark:bg-sky-500 text-white font-medium transition-colors">Semua</button>
                    <button onclick="filterCategory('fiksi')" class="category-btn px-4 py-1.5 rounded-full border border-line dark:border-darkborder bg-cream dark:bg-darkcard text-muted dark:text-darkmuted hover:border-navy font-medium transition-colors">Fiksi & Fantasi</button>
                    <button onclick="filterCategory('klasik')" class="category-btn px-4 py-1.5 rounded-full border border-line dark:border-darkborder bg-cream dark:bg-darkcard text-muted dark:text-darkmuted hover:border-navy font-medium transition-colors">Klasik</button>
                    <button onclick="filterCategory('remaja')" class="category-btn px-4 py-1.5 rounded-full border border-line dark:border-darkborder bg-cream dark:bg-darkcard text-muted dark:text-darkmuted hover:border-navy font-medium transition-colors">Anak & Remaja</button>
                </div>

                <div id="bookGrid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                    <div class="book-card bg-cream dark:bg-darkcard p-3 rounded-xl border border-line dark:border-darkborder flex flex-col justify-between cursor-pointer hover:shadow-md transition-shadow" data-category="fiksi" onclick="openBookModal('Harry Potter', 'Fiksi / Fantasi', 'J.K. Rowling', 'Tersedia', 'buku/buku-01.jpg')">
                        <div class="relative">
                            <span class="absolute top-2 right-2 bg-emerald-600 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">Tersedia</span>
                            <img src="buku/buku-02.jpg" alt="Harry Potter" class="w-full h-44 object-cover rounded-lg" onerror="this.src='https://placehold.co/150x220?text=Harry+Potter'">
                        </div>
                        <div class="mt-3">
                            <h4 class="book-title font-display font-bold text-sm leading-snug dark:text-white">Harry Potter</h4>
                            <p class="text-xs text-muted dark:text-darkmuted mt-1">Fiksi / Fantasi</p>
                        </div>
                    </div>

                    <div class="book-card bg-cream dark:bg-darkcard p-3 rounded-xl border border-line dark:border-darkborder flex flex-col justify-between cursor-pointer hover:shadow-md transition-shadow" data-category="fiksi" onclick="openBookModal('The Hobbit', 'Fiksi / Adventure', 'J.R.R. Tolkien', 'Tersedia', 'buku/buku-02.jpg')">
                        <div class="relative">
                            <span class="absolute top-2 right-2 bg-emerald-600 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">Tersedia</span>
                            <img src="buku/buku-03.jpg" alt="The Hobbit" class="w-full h-44 object-cover rounded-lg" onerror="this.src='https://placehold.co/150x220?text=The+Hobbit'">
                        </div>
                        <div class="mt-3">
                            <h4 class="book-title font-display font-bold text-sm leading-snug dark:text-white">The Hobbit</h4>
                            <p class="text-xs text-muted dark:text-darkmuted mt-1">Fiksi / Adventure</p>
                        </div>
                    </div>

                    <div class="book-card bg-cream dark:bg-darkcard p-3 rounded-xl border border-line dark:border-darkborder flex flex-col justify-between cursor-pointer hover:shadow-md transition-shadow" data-category="klasik" onclick="openBookModal('To Kill a Mockingbird', 'Sastra / Klasik', 'Harper Lee', 'Dipinjam', 'buku/buku-03.jpg')">
                        <div class="relative">
                            <span class="absolute top-2 right-2 bg-amber-600 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">Dipinjam</span>
                            <img src="buku/buku-04.jpg" alt="To Kill a Mockingbird" class="w-full h-44 object-cover rounded-lg" onerror="this.src='https://placehold.co/150x220?text=Mockingbird'">
                        </div>
                        <div class="mt-3">
                            <h4 class="book-title font-display font-bold text-sm leading-snug dark:text-white">Mockingbird</h4>
                            <p class="text-xs text-muted dark:text-darkmuted mt-1">Sastra / Klasik</p>
                        </div>
                    </div>

                    <div class="book-card bg-cream dark:bg-darkcard p-3 rounded-xl border border-line dark:border-darkborder flex flex-col justify-between cursor-pointer hover:shadow-md transition-shadow" data-category="klasik" onclick="openBookModal('The Little Prince', 'Klasik / Dongeng', 'Antoine de Saint-Exupéry', 'Tersedia', 'buku/buku-05.jpg')">
                        <div class="relative">
                            <span class="absolute top-2 right-2 bg-emerald-600 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">Tersedia</span>
                            <img src="buku/buku-06.jpg" alt="The Little Prince" class="w-full h-44 object-cover rounded-lg" onerror="this.src='https://placehold.co/150x220?text=Little+Prince'">
                        </div>
                        <div class="mt-3">
                            <h4 class="book-title font-display font-bold text-sm leading-snug dark:text-white">Little Prince</h4>
                            <p class="text-xs text-muted dark:text-darkmuted mt-1">Klasik / Dongeng</p>
                        </div>
                    </div>

                    <div class="book-card bg-cream dark:bg-darkcard p-3 rounded-xl border border-line dark:border-darkborder flex flex-col justify-between cursor-pointer hover:shadow-md transition-shadow" data-category="remaja" onclick="openBookModal('Matilda', 'Anak & Remaja', 'Roald Dahl', 'Tersedia', 'buku/buku-08.jpg')">
                        <div class="relative">
                            <span class="absolute top-2 right-2 bg-emerald-600 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">Tersedia</span>
                            <img src="buku/buku-09.jpg" alt="Matilda" class="w-full h-44 object-cover rounded-lg" onerror="this.src='buku-08.jpg'">
                        </div>
                        <div class="mt-3">
                            <h4 class="book-title font-display font-bold text-sm leading-snug dark:text-white">Matilda</h4>
                            <p class="text-xs text-muted dark:text-darkmuted mt-1">Anak & Remaja</p>
                        </div>
                    </div>

                    <div class="book-card bg-cream dark:bg-darkcard p-3 rounded-xl border border-line dark:border-darkborder flex flex-col justify-between cursor-pointer hover:shadow-md transition-shadow" data-category="remaja" onclick="openBookModal('Wonder', 'Fiksi Motivasi', 'R.J. Palacio', 'Tersedia', 'buku/buku-10.jpg')">
                        <div class="relative">
                            <span class="absolute top-2 right-2 bg-emerald-600 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">Tersedia</span>
                            <img src="buku/buku-010.jpg" alt="Wonder" class="w-full h-44 object-cover rounded-lg" onerror="this.src='https://placehold.co/150x220?text=Wonder'">
                        </div>
                        <div class="mt-3">
                            <h4 class="book-title font-display font-bold text-sm leading-snug dark:text-white">Wonder</h4>
                            <p class="text-xs text-muted dark:text-darkmuted mt-1">Fiksi Motivasi</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="program" class="py-16 bg-cream dark:bg-slate-900 border-b border-line dark:border-darkborder transition-colors">
            <div class="max-w-6xl mx-auto px-4 sm:px-6">
                <div class="text-center max-w-2xl mx-auto mb-12">
                    <h2 class="font-display font-bold text-2xl sm:text-3xl text-navy dark:text-white">Program & Kegiatan Skena Baca</h2>
                    <p class="text-muted dark:text-darkmuted text-sm mt-2">Perpustakaan bukan cuma tempat diam, tapi juga wadah berkreasi dan berdiskusi.</p>
                </div>
                <div class="grid md:grid-cols-3 gap-6">
                    <div class="bg-white dark:bg-darkcard p-6 rounded-2xl border border-line dark:border-darkborder">
                        <span class="text-xs font-bold text-accent dark:text-orange-400 uppercase tracking-wider">Tantangan Bulanan</span>
                        <h3 class="font-display font-bold text-xl text-navy dark:text-white mt-2">Tantangan 30 Hari Bikin Ulasan</h3>
                        <p class="text-muted dark:text-darkmuted text-sm mt-2 leading-relaxed">Baca 2 buku (fiksi & nonfiksi) dalam sebulan, buat ulasan 150 kata, dan dapatkan lencana apresiasi serta merchandise perpus.</p>
                    </div>
                    <div class="bg-white dark:bg-darkcard p-6 rounded-2xl border border-line dark:border-darkborder">
                        <span class="text-xs font-bold text-navy dark:text-sky-400 uppercase tracking-wider">Komunitas</span>
                        <h3 class="font-display font-bold text-xl text-navy dark:text-white mt-2">Klub Baca Jumat Sore</h3>
                        <p class="text-muted dark:text-darkmuted text-sm mt-2 leading-relaxed">Diskusi santai mengenai buku pilihan mingguan setiap hari Jumat pukul 15.00–16.00 di Pojok Lesehan Perpus.</p>
                    </div>
                    <div class="bg-white dark:bg-darkcard p-6 rounded-2xl border border-line dark:border-darkborder">
                        <span class="text-xs font-bold text-amber-600 dark:text-amber-400 uppercase tracking-wider">Kolaborasi OSIS</span>
                        <h3 class="font-display font-bold text-xl text-navy dark:text-white mt-2">Sesi Bedah Buku Tamu</h3>
                        <p class="text-muted dark:text-darkmuted text-sm mt-2 leading-relaxed">Menghadirkan guru atau alumni tiap bulan untuk membahas topik literasi, penulisan karya ilmiah, hingga esai Beasiswa.</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="informasi" class="py-16 bg-white dark:bg-darkbg transition-colors">
            <div class="max-w-6xl mx-auto px-4 sm:px-6">
                <div class="bg-navy dark:bg-slate-800 text-white rounded-3xl p-8 sm:p-12 grid lg:grid-cols-2 gap-8 items-center border border-transparent dark:border-darkborder">
                    <div>
                        <h2 class="font-display font-bold text-2xl sm:text-3xl">Informasi Layanan & Lokasi</h2>
                        <p class="text-slate-200 dark:text-slate-300 text-sm mt-3 leading-relaxed">
                            Perpustakaan sekolah terbuka untuk seluruh civitas akademika (Siswa, Guru, dan Staf). Silakan berkunjung sesuai jadwal operasional berikut.
                        </p>
                        <div class="mt-6 space-y-3 text-sm">
                            <div class="flex items-center gap-3">
                                <span class="w-2 h-2 rounded-full bg-accent dark:bg-orange-400"></span>
                                <span><strong>Lokasi:</strong> Gedung A, Lantai 1 (Samping Laboratorium Komputer)</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="w-2 h-2 rounded-full bg-accent dark:bg-orange-400"></span>
                                <span><strong>Jam Buka:</strong> Senin – Jumat, 07.00 – 16.00 WIB</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="w-2 h-2 rounded-full bg-accent dark:bg-orange-400"></span>
                                <span><strong>Aturan Peminjaman:</strong> Maksimal 3 buku selama 7 hari</span>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white dark:bg-darkcard text-ink dark:text-darktext p-6 rounded-2xl">
                        <h3 class="font-display font-bold text-lg text-navy dark:text-white mb-4">Jadwal Kunjungan Kelas Minggu Ini</h3>
                        <ul class="divide-y divide-line dark:divide-darkborder text-sm">
                            <li class="py-2.5 flex justify-between">
                                <span class="font-medium">Senin, 08.00 WIB</span>
                                <span class="text-muted dark:text-darkmuted">Kelas X IPA 1</span>
                            </li>
                            <li class="py-2.5 flex justify-between">
                                <span class="font-medium">Selasa, 10.00 WIB</span>
                                <span class="text-muted dark:text-darkmuted">Kelas XI IPS 2</span>
                            </li>
                            <li class="py-2.5 flex justify-between">
                                <span class="font-medium">Rabu, 09.00 WIB</span>
                                <span class="text-muted dark:text-darkmuted">Slot Kosong (Bebas)</span>
                            </li>
                            <li class="py-2.5 flex justify-between">
                                <span class="font-medium">Kamis, 13.00 WIB</span>
                                <span class="text-muted dark:text-darkmuted">Kelas XII Bahasa</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <div id="bookModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center p-4 z-50 backdrop-blur-sm">
        <div class="bg-white dark:bg-darkcard dark:text-white rounded-2xl max-w-md w-full p-6 relative border dark:border-darkborder">
            <button onclick="closeBookModal()" class="absolute top-4 right-4 text-muted dark:text-darkmuted hover:text-navy dark:hover:text-white">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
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
                Buku ini tersedia di rak koleksi utama. Silakan kunjungi meja layanan pustakawan untuk melakukan peminjaman menggunakan Kartu Pelajar.
            </p>
            <div class="mt-6 flex justify-end">
                <button onclick="closeBookModal()" class="px-4 py-2 bg-navy dark:bg-sky-600 text-white text-sm font-semibold rounded-lg">Tutup</button>
            </div>
        </div>
    </div>

    <footer class="bg-cream dark:bg-slate-900 border-t border-line dark:border-darkborder py-10 transition-colors">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm text-muted dark:text-darkmuted">
            <p>&copy; 2026 Perpustakaan Cahaya. Seluruh hak cipta dilindungi.</p>
            <div class="flex gap-6">
                <a href="#" class="hover:text-navy dark:hover:text-white">Aturan Perpustakaan</a>
                <a href="#" class="hover:text-navy dark:hover:text-white">Panduan E-Book</a>
                <a href="#" class="hover:text-navy dark:hover:text-white">Kontak Pustakawan</a>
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