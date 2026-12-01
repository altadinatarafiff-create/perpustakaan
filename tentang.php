<?php
require_once __DIR__ . '/mobile_guard.php';
require_once __DIR__ . '/skaju-base.php';
skaju_jaga_mobile('mobile/tentang.php');
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="manifest" href="<?= skaju_url('manifest.json') ?>">
    <script src="<?= skaju_url('push-client.js') ?>"></script>
    <title>Tentang Kami - Skaju Pustaka</title>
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
</head>

<body id="atas" class="bg-white dark:bg-darkbg text-ink dark:text-darktext font-body antialiased transition-colors duration-300">

    <!-- NAVBAR -->
    <header class="sticky top-0 z-40 bg-white/95 dark:bg-darkcard/95 border-b border-line dark:border-darkborder backdrop-blur-md">
        <div class="max-w-6xl mx-auto px-3 sm:px-6 h-20 flex items-center justify-between gap-2">
            <a href="Landing.php" class="flex min-w-0 items-center gap-2">
                <img src="pic/logo-skaju.png" alt="Logo Skaju Pustaka" class="w-10 h-10 sm:w-12 sm:h-12 object-contain bg-transparent" onerror="this.src='logo-skaju.png'">
                <div class="flex min-w-0 flex-col">
                    <span class="font-display font-bold text-sm sm:text-base text-navy dark:text-white leading-tight">Skaju Pustaka</span>
                    <span class="font-display text-[9px] sm:text-[10px] font-semibold text-muted dark:text-darkmuted tracking-wide sm:tracking-wider uppercase">Perpustakaan Digital</span>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-5 lg:gap-6 text-sm font-medium">
                <a href="Landing.php#katalog" class="text-navy dark:text-darktext hover:text-blue-600 dark:hover:text-sky-400 transition-colors">Katalog</a>
                <a href="Landing.php#program" class="text-navy dark:text-darktext hover:text-blue-600 dark:hover:text-sky-400 transition-colors">Program</a>
                <a href="Landing.php#informasi" class="text-navy dark:text-darktext hover:text-blue-600 dark:hover:text-sky-400 transition-colors">Informasi</a>
                <a href="tentang.php" aria-current="page" class="text-blue-600 dark:text-sky-400 font-semibold">Tentang</a>
            </nav>

            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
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
        <!-- PEMBUKA -->
        <section class="bg-cream dark:bg-slate-900 border-b border-line dark:border-darkborder py-14 sm:py-20 transition-colors">
            <div class="max-w-6xl mx-auto px-4 sm:px-6">
                <div class="max-w-3xl">
                    <span class="inline-block text-xs font-semibold uppercase tracking-wider px-3 py-1 bg-navytint dark:bg-navy/50 text-navy dark:text-sky-300 rounded-full">
                        Tentang Kami
                    </span>
                    <h1 class="mt-4 font-display font-extrabold text-3xl sm:text-4xl lg:text-5xl text-navy dark:text-white leading-tight">
                        Tim di balik Skaju Pustaka
                    </h1>
                    <p class="mt-4 text-muted dark:text-darkmuted text-base sm:text-lg leading-relaxed">
                        Skaju Pustaka adalah perpustakaan digital SMK Negeri 7 Batam. Website ini
                        dikembangkan oleh <strong class="font-semibold text-navy dark:text-white">KK Kelompok 3</strong>
                        sebagai proyek literasi digital untuk memudahkan siswa menemukan koleksi,
                        meminjam buku, dan mengikuti kegiatan perpustakaan.
                    </p>
                </div>
            </div>
        </section>

        <!-- PROFIL TIM -->
        <section class="py-14 sm:py-16 bg-white dark:bg-darkbg transition-colors">
            <div class="max-w-6xl mx-auto px-4 sm:px-6">
                <div class="grid gap-10 lg:grid-cols-[1fr_1.6fr] lg:items-start">
                    <div class="lg:sticky lg:top-24">
                        <p class="text-xs font-bold uppercase tracking-wider text-accent">Proyek Literasi Digital</p>
                        <h2 class="mt-2 font-display font-bold text-2xl sm:text-3xl text-navy dark:text-white">
                            Dikembangkan oleh siswa, untuk siswa.
                        </h2>
                        <p class="mt-3 text-sm sm:text-base text-muted dark:text-darkmuted leading-relaxed">
                            Kami membangun website ini sebagai bagian dari pembelajaran dan
                            kontribusi nyata untuk perpustakaan sekolah. Setiap anggota terlibat
                            dalam perancangan tampilan, pengelolaan data, dan penyusunan fitur
                            layanan perpustakaan.
                        </p>

                        <div class="mt-6 rounded-2xl border border-line dark:border-darkborder bg-cream/60 dark:bg-darkcard p-5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-accent">Pembimbing</p>
                            <p class="mt-2 font-display font-bold text-lg text-navy dark:text-white">Debby Fransurya, S.Kom., Gr.</p>
                            <p class="mt-1 text-sm text-muted dark:text-darkmuted">SMK Negeri 7 Batam</p>
                        </div>

                        <div class="mt-4 grid grid-cols-2 gap-3">
                            <div class="rounded-xl border border-line dark:border-darkborder bg-white dark:bg-darkcard p-4">
                                <p class="font-display font-extrabold text-2xl text-navy dark:text-skajuyellow">5</p>
                                <p class="text-xs text-muted dark:text-darkmuted">Anggota tim</p>
                            </div>
                            <div class="rounded-xl border border-line dark:border-darkborder bg-white dark:bg-darkcard p-4">
                                <p class="font-display font-extrabold text-2xl text-navy dark:text-skajuyellow">2026</p>
                                <p class="text-xs text-muted dark:text-darkmuted">Tahun pengembangan</p>
                            </div>
                        </div>
                    </div>

                    <div>
                        <h2 class="font-display font-bold text-xl text-navy dark:text-white">Anggota Tim Pengembang</h2>
                        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <article class="flex overflow-hidden rounded-2xl border border-line dark:border-darkborder bg-cream/60 dark:bg-darkcard">
                                <div class="aspect-[3/4] w-2/5 shrink-0 overflow-hidden bg-navytint dark:bg-slate-800">
                                    <img src="pic/anggota/rafif.jpg" alt="Foto Altadinata Rafif" class="h-full w-full object-cover object-top" width="600" height="800" loading="lazy">
                                </div>
                                <div class="flex min-w-0 flex-1 flex-col justify-center p-4">
                                    <h3 class="font-display font-bold text-base text-navy dark:text-white">Altadinata Rafif</h3>
                                    <p class="mt-1 text-xs text-muted dark:text-darkmuted">Anggota Tim Pengembang</p>
                                </div>
                            </article>

                            <article class="flex overflow-hidden rounded-2xl border border-line dark:border-darkborder bg-cream/60 dark:bg-darkcard">
                                <div class="aspect-[3/4] w-2/5 shrink-0 overflow-hidden bg-navytint dark:bg-slate-800">
                                    <img src="pic/anggota/nurul.jpg" alt="Foto Azizah Nurul Priyaningtyas" class="h-full w-full object-cover object-top" width="600" height="800" loading="lazy">
                                </div>
                                <div class="flex min-w-0 flex-1 flex-col justify-center p-4">
                                    <h3 class="font-display font-bold text-base text-navy dark:text-white">Azizah Nurul Priyaningtyas</h3>
                                    <p class="mt-1 text-xs text-muted dark:text-darkmuted">Anggota Tim Pengembang</p>
                                </div>
                            </article>

                            <article class="flex overflow-hidden rounded-2xl border border-line dark:border-darkborder bg-cream/60 dark:bg-darkcard">
                                <div class="flex aspect-[3/4] w-2/5 shrink-0 items-center justify-center bg-navytint dark:bg-slate-800">
                                    <span class="px-2 text-center text-[10px] font-semibold leading-tight text-muted dark:text-darkmuted">Foto menyusul</span>
                                </div>
                                <div class="flex min-w-0 flex-1 flex-col justify-center p-4">
                                    <h3 class="font-display font-bold text-base text-navy dark:text-white">Gladys Gracesia Comely</h3>
                                    <p class="mt-1 text-xs text-muted dark:text-darkmuted">Anggota Tim Pengembang</p>
                                </div>
                            </article>

                            <article class="flex overflow-hidden rounded-2xl border border-line dark:border-darkborder bg-cream/60 dark:bg-darkcard">
                                <div class="aspect-[3/4] w-2/5 shrink-0 overflow-hidden bg-navytint dark:bg-slate-800">
                                    <img src="pic/anggota/sakha.jpg" alt="Foto Sakha Bima" class="h-full w-full object-cover object-top" width="600" height="800" loading="lazy">
                                </div>
                                <div class="flex min-w-0 flex-1 flex-col justify-center p-4">
                                    <h3 class="font-display font-bold text-base text-navy dark:text-white">Sakha Bima</h3>
                                    <p class="mt-1 text-xs text-muted dark:text-darkmuted">Anggota Tim Pengembang</p>
                                </div>
                            </article>

                            <article class="flex overflow-hidden rounded-2xl border border-line dark:border-darkborder bg-cream/60 dark:bg-darkcard">
                                <div class="aspect-[3/4] w-2/5 shrink-0 overflow-hidden bg-navytint dark:bg-slate-800">
                                    <img src="pic/anggota/reza.jpg" alt="Foto Reza Adhi Candra" class="h-full w-full object-cover object-top" width="600" height="800" loading="lazy">
                                </div>
                                <div class="flex min-w-0 flex-1 flex-col justify-center p-4">
                                    <h3 class="font-display font-bold text-base text-navy dark:text-white">Reza Adhi Candra</h3>
                                    <p class="mt-1 text-xs text-muted dark:text-darkmuted">Anggota Tim Pengembang</p>
                                </div>
                            </article>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- AJAKAN -->
        <section class="py-14 bg-cream dark:bg-slate-900 border-t border-line dark:border-darkborder transition-colors">
            <div class="max-w-6xl mx-auto px-4 sm:px-6">
                <div class="rounded-3xl bg-navy dark:bg-slate-800 text-white p-8 sm:p-10 border border-transparent dark:border-darkborder flex flex-col sm:flex-row sm:items-center justify-between gap-6">
                    <div>
                        <h2 class="font-display font-bold text-2xl sm:text-3xl text-white dark:text-skajuyellow">Kenali koleksi kami lebih dekat.</h2>
                        <p class="mt-2 text-sm sm:text-base text-slate-200 leading-relaxed">
                            Jelajahi katalog buku dan temukan bacaan yang cocok untuk kegiatan belajar maupun waktu luang.
                        </p>
                    </div>
                    <a href="Landing.php#katalog" class="inline-flex items-center justify-center min-h-[44px] px-5 py-3 bg-white text-navydeep font-semibold rounded-lg hover:bg-navytint transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-skajuyellow focus-visible:ring-offset-2 focus-visible:ring-offset-navy shrink-0">
                        Jelajahi katalog
                    </a>
                </div>
            </div>
        </section>
    </main>

    <!-- FOOTER -->
    <footer class="bg-navydeep dark:bg-darkcard border-t border-navydeep dark:border-darkborder pt-12 pb-8 transition-colors">
        <div class="max-w-6xl mx-auto px-4 sm:px-6">
            <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr]">
                <div>
                    <a href="Landing.php" class="inline-flex items-center gap-2 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-skajuyellow focus-visible:ring-offset-2 focus-visible:ring-offset-navydeep dark:focus-visible:ring-offset-darkcard">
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
                            <a href="Landing.php#informasi" class="inline-flex items-center min-h-[44px] py-2 hover:text-white underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-skajuyellow rounded">Jadwal kunjungan kelas</a>
                        </li>
                        <li>
                            <a href="Landing.php#program" class="inline-flex items-center min-h-[44px] py-2 hover:text-white underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-skajuyellow rounded">Program literasi</a>
                        </li>
                    </ul>
                </nav>

                <nav aria-label="Tautan cepat">
                    <h2 class="font-display font-bold text-sm text-skajuyellow uppercase tracking-wider">Tautan</h2>
                    <ul class="mt-4 space-y-1 text-sm">
                        <li><a href="Landing.php#katalog" class="inline-flex items-center min-h-[44px] py-2 text-navytint/80 hover:text-white underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-skajuyellow rounded">Jelajahi katalog</a></li>
                        <li><a href="katalog.php" class="inline-flex items-center min-h-[44px] py-2 text-navytint/80 hover:text-white underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-skajuyellow rounded">Katalog buku</a></li>
                        <li><a href="tentang.php" aria-current="page" class="inline-flex items-center min-h-[44px] py-2 text-skajuyellow font-semibold underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-skajuyellow rounded">Tentang kami</a></li>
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
    </script>
</body>
</html>
