<?php
session_start();
require_once __DIR__ . '/koneksi.php';

$username = $_SESSION['username'] ?? 'Admin Skaju';

function lap_h($s) {
    return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8');
}

// Normalisasi "XI-RPL 2", "XI - RPL II" menjadi "XI - RPL 2".
function lap_normal_kelas($k) {
    $s = strtoupper(trim((string)$k));
    if ($s === '') return '';
    $s = str_replace('-', ' ', $s);
    $s = preg_replace('/\s+/', ' ', $s);
    $parts = explode(' ', $s);
    $romawi = ['I' => '1', 'II' => '2', 'III' => '3', 'IV' => '4', 'V' => '5', 'VI' => '6'];
    $last = count($parts) - 1;
    if ($last >= 2 && isset($romawi[$parts[$last]])) $parts[$last] = $romawi[$parts[$last]];
    if (count($parts) >= 3) return $parts[0] . ' - ' . $parts[1] . ' ' . implode(' ', array_slice($parts, 2));
    if (count($parts) === 2) return $parts[0] . ' - ' . $parts[1];
    return $s;
}

// Jurusan = token kedua ("XI - RPL 2" -> "RPL").
function lap_jurusan($k) {
    $n = lap_normal_kelas($k);
    if ($n === '' || $n === 'ADMIN') return 'LAINNYA';
    $flat = str_replace(' - ', ' ', $n);
    $p = explode(' ', $flat);
    if (count($p) >= 2) return $p[1];
    return $p[0];
}

$namaBulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$namaBulanPendek = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

$tab = ($_GET['tab'] ?? 'harian') === 'bulanan' ? 'bulanan' : 'harian';
$bulan = (int)($_GET['bulan'] ?? date('n'));
$tahun = (int)($_GET['tahun'] ?? date('Y'));
if ($bulan < 1 || $bulan > 12) $bulan = (int)date('n');
if ($tahun < 2020 || $tahun > 2035) $tahun = (int)date('Y');
$today = date('Y-m-d');
$awal = sprintf('%04d-%02d-01', $tahun, $bulan);
$akhir = date('Y-m-t', strtotime($awal));
$labelPeriode = $tab === 'harian'
    ? date('d M Y')
    : $namaBulan[$bulan] . ' ' . $tahun;

function lap_count($conn, $sql, $types = '', $params = []) {
    $stmt = $conn->prepare($sql);
    if (!$stmt) return 0;
    if ($types !== '' && $params) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int)($r['c'] ?? 0);
}

if ($tab === 'harian') {
    $jmlDipinjamBerjalan = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman WHERE status_peminjaman='dipinjam'");
    $jmlPinjamHari = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman WHERE tgl_pinjam=?", 's', [$today]);
    $jmlAdminTrx = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman p JOIN user u ON p.UserID=u.UserID WHERE p.tgl_pinjam=? AND u.role='admin'", 's', [$today]);
    $jmlKunjungHari = lap_count($conn, "SELECT COUNT(*) c FROM kunjungan WHERE tgl_rencana=?", 's', [$today]);
    $jmlKunjungSetujuHari = lap_count($conn, "SELECT COUNT(*) c FROM kunjungan WHERE tgl_rencana=? AND status='Disetujui'", 's', [$today]);
    $jmlTerlambat = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman WHERE status_peminjaman='dipinjam' AND tgl_jatuh_tempo < ?", 's', [$today]);
    $jmlKembaliHari = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman WHERE status_peminjaman='kembali' AND tgl_kembali=?", 's', [$today]);
} else {
    $jmlDipinjamBerjalan = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman WHERE status_peminjaman='dipinjam'");
    $jmlPinjamHari = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman WHERE tgl_pinjam BETWEEN ? AND ?", 'ss', [$awal, $akhir]);
    $jmlAdminTrx = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman p JOIN user u ON p.UserID=u.UserID WHERE p.tgl_pinjam BETWEEN ? AND ? AND u.role='admin'", 'ss', [$awal, $akhir]);
    $jmlKunjungHari = lap_count($conn, "SELECT COUNT(*) c FROM kunjungan WHERE tgl_rencana BETWEEN ? AND ?", 'ss', [$awal, $akhir]);
    $jmlKunjungSetujuHari = lap_count($conn, "SELECT COUNT(*) c FROM kunjungan WHERE tgl_rencana BETWEEN ? AND ? AND status='Disetujui'", 'ss', [$awal, $akhir]);
    $jmlTerlambat = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman WHERE status_peminjaman='dipinjam' AND tgl_jatuh_tempo < ?", 's', [$akhir]);
    $jmlKembaliHari = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman WHERE status_peminjaman='kembali' AND tgl_kembali BETWEEN ? AND ?", 'ss', [$awal, $akhir]);
}

// Baris kelas untuk agregat jurusan dan kelas (filter siswa saja, kecualikan akun Admin).
$kelasRows = [];
if ($tab === 'harian') {
    $stmt = $conn->prepare("SELECT u.kelas FROM peminjaman p JOIN user u ON p.UserID=u.UserID WHERE p.tgl_pinjam=? AND u.role='siswa'");
    $stmt->bind_param('s', $today);
} else {
    $stmt = $conn->prepare("SELECT u.kelas FROM peminjaman p JOIN user u ON p.UserID=u.UserID WHERE p.tgl_pinjam BETWEEN ? AND ? AND u.role='siswa'");
    $stmt->bind_param('ss', $awal, $akhir);
}
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) $kelasRows[] = $r['kelas'];
$stmt->close();

$rankJurusan = [];
$rankKelas = [];
foreach ($kelasRows as $k) {
    $j = lap_jurusan($k);
    if ($j === 'ADMIN') continue;
    $rankJurusan[$j] = ($rankJurusan[$j] ?? 0) + 1;
    $nk = lap_normal_kelas($k);
    if ($nk === '' || $nk === 'ADMIN') continue;
    $rankKelas[$nk] = ($rankKelas[$nk] ?? 0) + 1;
}
arsort($rankJurusan);
arsort($rankKelas);
$totalBasis = count($kelasRows) > 0 ? count($kelasRows) : 1;

// Buku favorit periode berjalan.
$bukuFav = [];
if ($tab === 'harian') {
    $stmt = $conn->prepare("SELECT b.judul, b.penulis, COUNT(*) c FROM peminjaman p JOIN buku b ON p.BukuID=b.BukuID WHERE p.tgl_pinjam=? GROUP BY p.BukuID, b.judul, b.penulis ORDER BY c DESC LIMIT 10");
    $stmt->bind_param('s', $today);
} else {
    $stmt = $conn->prepare("SELECT b.judul, b.penulis, COUNT(*) c FROM peminjaman p JOIN buku b ON p.BukuID=b.BukuID WHERE p.tgl_pinjam BETWEEN ? AND ? GROUP BY p.BukuID, b.judul, b.penulis ORDER BY c DESC LIMIT 10");
    $stmt->bind_param('ss', $awal, $akhir);
}
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) $bukuFav[] = $r;
$stmt->close();

// Kunjungan per keperluan.
$kunPerlu = [];
if ($tab === 'harian') {
    $stmt = $conn->prepare("SELECT keperluan, COUNT(*) c FROM kunjungan WHERE tgl_rencana=? GROUP BY keperluan ORDER BY c DESC LIMIT 10");
    $stmt->bind_param('s', $today);
} else {
    $stmt = $conn->prepare("SELECT keperluan, COUNT(*) c FROM kunjungan WHERE tgl_rencana BETWEEN ? AND ? GROUP BY keperluan ORDER BY c DESC LIMIT 10");
    $stmt->bind_param('ss', $awal, $akhir);
}
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) $kunPerlu[] = $r;
$stmt->close();

// Tepat waktu vs telat.
$tepatWaktu = 0;
$telatKembali = 0;
if ($tab === 'harian') {
    $tepatWaktu = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman WHERE status_peminjaman='kembali' AND tgl_kembali=? AND tgl_kembali <= tgl_jatuh_tempo", 's', [$today]);
    $telatKembali = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman WHERE status_peminjaman='kembali' AND tgl_kembali=? AND tgl_kembali > tgl_jatuh_tempo", 's', [$today]);
} else {
    $tepatWaktu = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman WHERE status_peminjaman='kembali' AND tgl_kembali BETWEEN ? AND ? AND tgl_kembali <= tgl_jatuh_tempo", 'ss', [$awal, $akhir]);
    $telatKembali = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman WHERE status_peminjaman='kembali' AND tgl_kembali BETWEEN ? AND ? AND tgl_kembali > tgl_jatuh_tempo", 'ss', [$awal, $akhir]);
}

// Daftar terlambat berjalan.
$terlambatList = [];
$stmt = $conn->prepare("SELECT p.PeminjamanID, u.nama, u.kelas, b.judul, p.tgl_jatuh_tempo, DATEDIFF(?, p.tgl_jatuh_tempo) AS hari_telat FROM peminjaman p JOIN user u ON p.UserID=u.UserID JOIN buku b ON p.BukuID=b.BukuID WHERE p.status_peminjaman='dipinjam' AND p.tgl_jatuh_tempo < ? ORDER BY p.tgl_jatuh_tempo ASC LIMIT 50");
$refTgl = $tab === 'harian' ? $today : $akhir;
$stmt->bind_param('ss', $refTgl, $refTgl);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) $terlambatList[] = $r;
$stmt->close();

// Stok kritis global.
$stokKritis = [];
$res = $conn->query("SELECT judul, penulis, stok FROM buku WHERE stok <= 1 ORDER BY stok ASC, judul ASC LIMIT 20");
if ($res) while ($r = $res->fetch_assoc()) $stokKritis[] = $r;

// Kelas paling jarang.
$rankJarang = array_reverse($rankKelas, true);
$rankJarang = array_slice($rankJarang, 0, 5, true);

// Export CSV
if (($_GET['export'] ?? '') === 'csv') {
    $fname = $tab === 'harian' ? 'laporan-harian-' . $today . '.csv' : 'laporan-bulanan-' . $tahun . '-' . str_pad((string)$bulan, 2, '0', STR_PAD_LEFT) . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $fname . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Perpustakaan Skaju SMK Negeri 7 Batam']);
    fputcsv($out, ['Laporan ' . ($tab === 'harian' ? 'Harian' : 'Bulanan'), $labelPeriode]);
    fputcsv($out, ['Dicetak', date('d M Y H:i'), 'oleh', $username]);
    fputcsv($out, []);

    $labelPinjam = $tab === 'harian' ? 'Pinjam hari ini' : 'Pinjam periode ini';
    $labelKunjung = $tab === 'harian' ? 'Kunjungan hari ini' : 'Kunjungan periode ini';
    $labelKembali = $tab === 'harian' ? 'Kembali hari ini' : 'Kembali periode ini';

    $rowsRingkasan = [
        ['Sedang dipinjam (berjalan)', $jmlDipinjamBerjalan],
        [$labelPinjam, $jmlPinjamHari],
        [$labelKunjung, $jmlKunjungHari],
        ['Kunjungan disetujui', $jmlKunjungSetujuHari],
        ['Terlambat berjalan', $jmlTerlambat],
        [$labelKembali, $jmlKembaliHari],
        ['Transaksi akun admin (di luar peringkat)', $jmlAdminTrx],
    ];
    $rowsJurusan = [];
    $i = 1;
    foreach ($rankJurusan as $j => $c) $rowsJurusan[] = [$i++, $j, $c, round($c / $totalBasis * 100, 1) . '%'];
    if (empty($rowsJurusan)) $rowsJurusan[] = ['-', 'Belum ada data', 0, '-'];
    $rowsKelas = [];
    $i = 1;
    foreach ($rankKelas as $k => $c) $rowsKelas[] = [$i++, $k, $c, round($c / $totalBasis * 100, 1) . '%'];
    if (empty($rowsKelas)) $rowsKelas[] = ['-', 'Belum ada data', 0, '-'];
    $rowsBuku = [];
    $i = 1;
    foreach ($bukuFav as $b) $rowsBuku[] = [$i++, $b['judul'], $b['penulis'], $b['c']];
    if (empty($rowsBuku)) $rowsBuku[] = ['-', 'Belum ada data', '-', 0];
    $rowsPerlu = [];
    foreach ($kunPerlu as $k) $rowsPerlu[] = [$k['keperluan'], $k['c']];
    if (empty($rowsPerlu)) $rowsPerlu[] = ['Belum ada data', 0];
    $rowsTepat = [['Tepat waktu', $tepatWaktu], ['Telat', $telatKembali]];
    $rowsTelat = [];
    foreach ($terlambatList as $t) $rowsTelat[] = ['TRX-' . $t['PeminjamanID'], $t['nama'], lap_normal_kelas($t['kelas']), $t['judul'], $t['tgl_jatuh_tempo'], $t['hari_telat']];
    if (empty($rowsTelat)) $rowsTelat[] = ['-', 'Tidak ada yang terlambat', '-', '-', '-', '-'];
    $rowsStok = [];
    foreach ($stokKritis as $s) $rowsStok[] = [$s['judul'], $s['penulis'], $s['stok']];
    if (empty($rowsStok)) $rowsStok[] = ['Semua stok aman', '-', '-'];

    $blocks = [
        ['judul' => 'RINGKASAN', 'kepala' => ['Indikator', 'Jumlah'], 'baris' => $rowsRingkasan],
        ['judul' => 'PERINGKAT JURUSAN', 'kepala' => ['Peringkat', 'Jurusan', 'Jumlah pinjam', 'Persen'], 'baris' => $rowsJurusan],
        ['judul' => 'PERINGKAT KELAS', 'kepala' => ['Peringkat', 'Kelas', 'Jumlah pinjam', 'Persen'], 'baris' => $rowsKelas],
        ['judul' => 'BUKU FAVORIT', 'kepala' => ['Peringkat', 'Judul', 'Penulis', 'Jumlah pinjam'], 'baris' => $rowsBuku],
        ['judul' => 'KUNJUNGAN PER KEPERLUAN', 'kepala' => ['Keperluan', 'Jumlah'], 'baris' => $rowsPerlu],
        ['judul' => 'KETEPATAN PENGEMBALIAN', 'kepala' => ['Status', 'Jumlah'], 'baris' => $rowsTepat],
        ['judul' => 'DAFTAR TERLAMBAT', 'kepala' => ['ID', 'Nama', 'Kelas', 'Buku', 'Jatuh tempo', 'Hari telat'], 'baris' => $rowsTelat],
        ['judul' => 'STOK KRITIS', 'kepala' => ['Judul', 'Penulis', 'Stok'], 'baris' => $rowsStok],
    ];

    $garis = '--------------';
    $judulBaris = [];
    $garisBaris = [];
    $kepalaBaris = [];
    foreach ($blocks as $bi => $b) {
        if ($bi > 0) {
            $judulBaris[] = '';
            $garisBaris[] = '';
            $kepalaBaris[] = '';
        }
        $lebar = count($b['kepala']);
        $judulBaris[] = $b['judul'];
        for ($k = 1; $k < $lebar; $k++) $judulBaris[] = '';
        for ($k = 0; $k < $lebar; $k++) $garisBaris[] = $garis;
        foreach ($b['kepala'] as $h) $kepalaBaris[] = $h;
    }
    fputcsv($out, $judulBaris);
    fputcsv($out, $garisBaris);
    fputcsv($out, $kepalaBaris);
    $maksBaris = 0;
    foreach ($blocks as $b) $maksBaris = max($maksBaris, count($b['baris']));
    for ($r = 0; $r < $maksBaris; $r++) {
        $baris = [];
        foreach ($blocks as $bi => $b) {
            if ($bi > 0) $baris[] = '';
            $lebar = count($b['kepala']);
            $isi = $b['baris'][$r] ?? array_fill(0, $lebar, '');
            foreach ($isi as $sel) $baris[] = $sel;
        }
        fputcsv($out, $baris);
    }
    fputcsv($out, $garisBaris);
    fclose($out);
    exit;
}

$csvUrl = 'laporan-admin.php?tab=' . $tab . '&bulan=' . $bulan . '&tahun=' . $tahun . '&export=csv';
$topJurusan = empty($rankJurusan) ? '-' : array_key_first($rankJurusan) . ' (' . reset($rankJurusan) . 'x)';
$topKelas = empty($rankKelas) ? '-' : array_key_first($rankKelas) . ' (' . reset($rankKelas) . 'x)';
$topBuku = empty($bukuFav) ? '-' : $bukuFav[0]['judul'] . ' (' . $bukuFav[0]['c'] . 'x)';
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Laporan Pemantau | Skaju Pustaka</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style-skaju-murni.css?v=20261109-table3">
<script>
if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
    document.documentElement.classList.add('dark');
} else { document.documentElement.classList.remove('dark'); }
</script>
<style>
:root { --bg-body:#f0f6ff; --card-bg:#ffffff; --ink:#0f172a; --muted:#64748b; --line:#dbeafe; }
.dark { --bg-body:#0f172a; --card-bg:#1e293b; --ink:#f1f5f9; --muted:#94a3b8; --line:#334155; }
body { background:var(--bg-body) !important; color:var(--ink) !important; font-family:var(--font-body); min-height:100vh; display:flex; flex-direction:column; }
main.container { min-width:0; }
.grid-2 > *, .stat-card, .card-table { min-width:0; }
@media (max-width:720px) {
    main.container { margin-left:0; margin-right:0; width:100%; max-width:100%; }
    .header-actions .profile-name { display:none; }
}
.site-header { background:rgba(255,255,255,.9) !important; border-bottom:1px solid var(--line) !important; }
.dark .site-header { background:rgba(30,41,59,.9) !important; }
.main-nav a { padding:6px 12px; border-radius:8px; }
.main-nav a:hover { color:#B45309; background:rgba(250,204,21,.15); }
.main-nav a.active, .main-nav a[aria-current="page"] { color:#2563eb; background:rgba(37,99,235,.1); font-weight:700; }
.dark .main-nav a.active { color:#facc15 !important; background:rgba(250,204,21,.15) !important; }
.dark h1, .dark h3, .dark table.data th, .dark .footer-navy-heading { color:#facc15 !important; }
.stat-card, .card-table { background:var(--card-bg) !important; border-color:var(--line) !important; color:var(--ink) !important; }
table.data th { background:rgba(0,0,0,.02); color:var(--muted); border-bottom:1px solid var(--line); text-transform:uppercase; font-size:11px; letter-spacing:.5px; }
.dark table.data th { background:#111827 !important; }
table.data td { border-bottom:1px solid var(--line); color:var(--ink) !important; }
.dark table.data td { background:#1e293b !important; color:#f1f5f9 !important; }
.tab-btn { min-height:44px; padding:10px 18px; border-radius:10px; border:1px solid var(--line); background:transparent; color:var(--ink); font-size:13px; font-weight:700; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; }
.tab-btn[aria-current="page"] { background:#0f172a; color:#fff; border-color:#0f172a; }
.btn-primary { min-height:44px; padding:10px 18px; border-radius:10px; border:none; background:#2563eb; color:#fff; font-weight:700; font-size:14px; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; text-decoration:none; }
.btn-ghost { min-height:44px; padding:10px 18px; border-radius:10px; border:1px solid var(--line); background:transparent; color:var(--ink); font-weight:600; font-size:14px; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; text-decoration:none; }
.filter-input { min-height:44px; border:1px solid var(--line); border-radius:10px; padding:10px 12px; font-size:14px; background:transparent; color:var(--ink); }
.rank-bar { height:8px; border-radius:99px; background:rgba(37,99,235,.12); overflow:hidden; min-width:80px; }
.rank-bar > span { display:block; height:100%; background:#2563eb; border-radius:99px; }
.dark .rank-bar > span { background:#38bdf8; }
.empty-note { text-align:center; padding:22px; color:var(--muted); font-size:13px; }
.kop-cetak { display:none; }
a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible { outline:2px solid #2563eb; outline-offset:2px; }
@media (max-width:700px) { .grid-2 { grid-template-columns:1fr !important; } }
@media print {
    .no-print { display:none !important; }
    body { background:#fff !important; color:#000 !important; }
    .kop-cetak { display:block !important; border-bottom:2px solid #000; padding-bottom:12px; margin-bottom:16px; }
    .stat-card, .card-table { border:1px solid #999 !important; box-shadow:none !important; break-inside:avoid; }
    main.container { padding:0 !important; }
}
@media (prefers-reduced-motion:reduce) { html { scroll-behavior:auto; } * { transition:none !important; } }
</style>
</head>
<body>
<div class="no-print" style="position:fixed; top:20px; right:20px; z-index:99;">
    <button type="button" onclick="toggleTheme()" aria-label="Ganti tema" style="width:45px; height:45px; cursor:pointer; border-radius:50%; border:1px solid var(--line); background:var(--card-bg); color:var(--ink); font-size:18px;">&#9788;</button>
</div>
<?php $adminNama = $username; $activePage = 'laporan'; require __DIR__ . '/navbar-admin.php'; ?>
<main id="atas" class="container" style="flex:1; padding:36px 24px;">
    <div class="kop-cetak">
        <div style="font-weight:800; font-size:18px;">Skaju Pustaka, SMK Negeri 7 Batam</div>
        <div style="font-size:12px;">Samping Lab TKJ, SMK Negeri 7 Batam. Senin sampai Jumat, 07.00 sampai 15.30 WIB.</div>
        <div style="font-size:13px; margin-top:6px;"><strong>Laporan <?= $tab === 'harian' ? 'Harian' : 'Bulanan'; ?>:</strong> <?= lap_h($labelPeriode); ?>. Dicetak <?= date('d M Y H:i'); ?> oleh <?= lap_h($username); ?>.</div>
    </div>
    <div style="margin-bottom:24px; display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:12px;">
        <div>
            <h1 style="font-family:var(--font-display); font-size:26px; font-weight:800;">Pemantau dan Laporan</h1>
            <p style="color:var(--muted); font-size:13px; margin-top:4px;">Periode: <strong><?= lap_h($labelPeriode); ?></strong>. Angka dari database live, bukan contoh.</p>
        </div>
        <div class="no-print" style="display:flex; gap:10px; flex-wrap:wrap;">
            <a class="btn-ghost" href="<?= lap_h($csvUrl); ?>">Unduh CSV</a>
            <button class="btn-primary" type="button" onclick="window.print()">Cetak</button>
        </div>
    </div>
    <div class="no-print" style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:20px;" role="tablist" aria-label="Pilih periode pantau">
        <a class="tab-btn" role="tab" href="laporan-admin.php?tab=harian" <?= $tab === 'harian' ? 'aria-current="page"' : ''; ?>>Up-to-date (Harian)</a>
        <a class="tab-btn" role="tab" href="laporan-admin.php?tab=bulanan&amp;bulan=<?= $bulan; ?>&amp;tahun=<?= $tahun; ?>" <?= $tab === 'bulanan' ? 'aria-current="page"' : ''; ?>>Bulanan</a>
    </div>
    <?php if ($tab === 'bulanan'): ?>
    <form class="no-print card-table" method="get" action="laporan-admin.php" style="border:1px solid var(--line); border-radius:18px; padding:18px; margin-bottom:24px; display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end;">
        <input type="hidden" name="tab" value="bulanan">
        <div>
            <label for="bulan" style="display:block; font-size:12px; font-weight:700; margin-bottom:6px;">Bulan</label>
            <select id="bulan" name="bulan" class="filter-input" required>
                <?php for ($m = 1; $m <= 12; $m++): ?>
                <option value="<?= $m; ?>" <?= $m === $bulan ? 'selected' : ''; ?>><?= $namaBulan[$m]; ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div>
            <label for="tahun" style="display:block; font-size:12px; font-weight:700; margin-bottom:6px;">Tahun</label>
            <input id="tahun" name="tahun" type="number" min="2020" max="2035" value="<?= $tahun; ?>" class="filter-input" required>
        </div>
        <button class="btn-primary" type="submit">Tampilkan</button>
    </form>
    <?php endif; ?>
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:20px; margin-bottom:28px;">
        <div class="stat-card" style="border:1px solid var(--line); border-radius:16px; padding:24px;">
            <div style="font-size:11px; font-weight:700; color:var(--muted); text-transform:uppercase;">Sedang dipinjam</div>
            <div style="font-family:var(--font-display); font-size:32px; font-weight:800; margin-top:10px;"><?= $jmlDipinjamBerjalan; ?></div>
            <div style="font-size:12px; color:var(--muted); margin-top:6px;">Buku belum kembali saat ini</div>
        </div>
        <div class="stat-card" style="border:1px solid var(--line); border-radius:16px; padding:24px;">
            <div style="font-size:11px; font-weight:700; color:var(--muted); text-transform:uppercase;"><?= $tab === 'harian' ? 'Pinjam hari ini' : 'Pinjam periode ini'; ?></div>
            <div style="font-family:var(--font-display); font-size:32px; font-weight:800; margin-top:10px;"><?= $jmlPinjamHari; ?></div>
            <div style="font-size:12px; color:var(--muted); margin-top:6px;">Transaksi tercatat <?= lap_h($labelPeriode); ?></div>
        </div>
        <div class="stat-card" style="border:1px solid var(--line); border-radius:16px; padding:24px;">
            <div style="font-size:11px; font-weight:700; color:var(--muted); text-transform:uppercase;"><?= $tab === 'harian' ? 'Kunjungan hari ini' : 'Kunjungan periode ini'; ?></div>
            <div style="font-family:var(--font-display); font-size:32px; font-weight:800; margin-top:10px;"><?= $jmlKunjungHari; ?></div>
            <div style="font-size:12px; color:var(--muted); margin-top:6px;">Disetujui: <?= $jmlKunjungSetujuHari; ?></div>
        </div>
        <div class="stat-card" style="border:1px solid var(--line); border-radius:16px; padding:24px; position:relative; overflow:hidden;">
            <div style="position:absolute; top:0; left:0; width:4px; height:100%; background:#b91c1c;"></div>
            <div style="font-size:11px; font-weight:700; color:var(--muted); text-transform:uppercase;">Terlambat berjalan</div>
            <div style="font-family:var(--font-display); font-size:32px; font-weight:800; margin-top:10px;"><?= $jmlTerlambat; ?></div>
            <div style="font-size:12px; color:var(--muted); margin-top:6px;">Lewat jatuh tempo, belum kembali</div>
        </div>
    </div>
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:20px; margin-bottom:28px;">
        <div class="stat-card" style="border:1px solid var(--line); border-radius:16px; padding:20px;">
            <div style="font-size:11px; font-weight:700; color:var(--muted); text-transform:uppercase;">Jurusan tersering</div>
            <div style="font-size:16px; font-weight:800; margin-top:8px;"><?= lap_h($topJurusan); ?></div>
        </div>
        <div class="stat-card" style="border:1px solid var(--line); border-radius:16px; padding:20px;">
            <div style="font-size:11px; font-weight:700; color:var(--muted); text-transform:uppercase;">Kelas tersering</div>
            <div style="font-size:16px; font-weight:800; margin-top:8px;"><?= lap_h($topKelas); ?></div>
        </div>
        <div class="stat-card" style="border:1px solid var(--line); border-radius:16px; padding:20px;">
            <div style="font-size:11px; font-weight:700; color:var(--muted); text-transform:uppercase;">Buku favorit</div>
            <div style="font-size:16px; font-weight:800; margin-top:8px;"><?= lap_h($topBuku); ?></div>
        </div>
        <div class="stat-card" style="border:1px solid var(--line); border-radius:16px; padding:20px;">
            <div style="font-size:11px; font-weight:700; color:var(--muted); text-transform:uppercase;">Ketepatan kembali</div>
            <div style="font-size:16px; font-weight:800; margin-top:8px;">Tepat <?= $tepatWaktu; ?>, telat <?= $telatKembali; ?></div>
        </div>
    </div>
    <div class="grid-2" style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:28px;">
        <div class="card-table" style="border:1px solid var(--line); border-radius:18px; padding:24px;">
            <h3 style="font-family:var(--font-display); font-size:17px; font-weight:700; margin-bottom:4px;">Peringkat Jurusan</h3>
            <p style="font-size:12px; color:var(--muted); margin-bottom:14px;">Jurusan diambil dari kolom kelas siswa. Basis: <?= count($kelasRows); ?> transaksi siswa. Transaksi akun admin (<?= $jmlAdminTrx; ?>) tidak dihitung.</p>
            <div class="table-wrap" style="overflow-x:auto; border:1px solid var(--line); border-radius:12px;">
            <table class="data" style="width:100%; border-collapse:collapse; min-width:320px;">
                <thead><tr><th style="text-align:left; padding:12px;">Jurusan</th><th style="text-align:right; padding:12px;">Pinjam</th><th style="text-align:left; padding:12px;">Porsi</th></tr></thead>
                <tbody>
                <?php if (empty($rankJurusan)): ?>
                    <tr><td colspan="3" class="empty-note">Belum ada peminjaman pada periode ini. Pilih bulan lain atau cek tab Harian.</td></tr>
                <?php else: $maks = max($rankJurusan); foreach ($rankJurusan as $j => $c): $pct = round($c / $totalBasis * 100, 1); ?>
                    <tr><td style="padding:12px; font-weight:700;"><?= lap_h($j); ?></td><td style="padding:12px; text-align:right;"><?= $c; ?></td><td style="padding:12px;"><div class="rank-bar" role="img" aria-label="<?= lap_h($j); ?> <?= $pct; ?> persen"><span style="width:<?= round($c / $maks * 100); ?>%;"></span></div><span style="font-size:11px; color:var(--muted);"><?= $pct; ?>%</span></td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
            </div>
        </div>
        <div class="card-table" style="border:1px solid var(--line); border-radius:18px; padding:24px;">
            <h3 style="font-family:var(--font-display); font-size:17px; font-weight:700; margin-bottom:4px;">Peringkat Kelas</h3>
            <p style="font-size:12px; color:var(--muted); margin-bottom:14px;">Nama kelas dinormalisasi (tanda hubung dan angka romawi disamakan). Basis sama dengan peringkat jurusan.</p>
            <div class="table-wrap" style="overflow-x:auto; border:1px solid var(--line); border-radius:12px;">
            <table class="data" style="width:100%; border-collapse:collapse; min-width:320px;">
                <thead><tr><th style="text-align:left; padding:12px;">Kelas</th><th style="text-align:right; padding:12px;">Pinjam</th><th style="text-align:left; padding:12px;">Porsi</th></tr></thead>
                <tbody>
                <?php if (empty($rankKelas)): ?>
                    <tr><td colspan="3" class="empty-note">Belum ada peminjaman pada periode ini.</td></tr>
                <?php else: $maks = max($rankKelas); foreach ($rankKelas as $k => $c): $pct = round($c / $totalBasis * 100, 1); ?>
                    <tr><td style="padding:12px; font-weight:700;"><?= lap_h($k); ?></td><td style="padding:12px; text-align:right;"><?= $c; ?></td><td style="padding:12px;"><div class="rank-bar" role="img" aria-label="<?= lap_h($k); ?> <?= $pct; ?> persen"><span style="width:<?= round($c / $maks * 100); ?>%;"></span></div><span style="font-size:11px; color:var(--muted);"><?= $pct; ?>%</span></td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
    <div class="card-table" style="border:1px solid var(--line); border-radius:18px; padding:24px; margin-bottom:28px;">
        <h3 style="font-family:var(--font-display); font-size:17px; font-weight:700; margin-bottom:4px;">Buku Favorit (Top 10)</h3>
        <p style="font-size:12px; color:var(--muted); margin-bottom:14px;">Paling sering dipinjam pada periode <?= lap_h($labelPeriode); ?>.</p>
        <div class="table-wrap" style="overflow-x:auto; border:1px solid var(--line); border-radius:12px;">
        <table class="data" style="width:100%; border-collapse:collapse; min-width:480px;">
            <thead><tr><th style="text-align:left; padding:12px;">#</th><th style="text-align:left; padding:12px;">Judul</th><th style="text-align:left; padding:12px;">Penulis</th><th style="text-align:right; padding:12px;">Dipinjam</th></tr></thead>
            <tbody>
            <?php if (empty($bukuFav)): ?>
                <tr><td colspan="4" class="empty-note">Belum ada buku dipinjam pada periode ini.</td></tr>
            <?php else: $no = 1; foreach ($bukuFav as $b): ?>
                <tr><td style="padding:12px;"><?= $no++; ?></td><td style="padding:12px; font-weight:700;"><?= lap_h($b['judul']); ?></td><td style="padding:12px;"><?= lap_h($b['penulis']); ?></td><td style="padding:12px; text-align:right;"><?= (int)$b['c']; ?>x</td></tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
        </div>
    </div>
    <div class="grid-2" style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:28px;">
        <div class="card-table" style="border:1px solid var(--line); border-radius:18px; padding:24px;">
            <h3 style="font-family:var(--font-display); font-size:17px; font-weight:700; margin-bottom:4px;">Kunjungan per Keperluan</h3>
            <p style="font-size:12px; color:var(--muted); margin-bottom:14px;">Bahan evaluasi kegiatan literasi.</p>
            <div class="table-wrap" style="overflow-x:auto; border:1px solid var(--line); border-radius:12px;">
            <table class="data" style="width:100%; border-collapse:collapse; min-width:320px;">
                <thead><tr><th style="text-align:left; padding:12px;">Keperluan</th><th style="text-align:right; padding:12px;">Jumlah</th></tr></thead>
                <tbody>
                <?php if (empty($kunPerlu)): ?>
                    <tr><td colspan="2" class="empty-note">Belum ada kunjungan pada periode ini.</td></tr>
                <?php else: foreach ($kunPerlu as $k): ?>
                    <tr><td style="padding:12px;"><?= lap_h($k['keperluan']); ?></td><td style="padding:12px; text-align:right;"><?= (int)$k['c']; ?></td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
            </div>
        </div>
        <div class="card-table" style="border:1px solid var(--line); border-radius:18px; padding:24px;">
            <h3 style="font-family:var(--font-display); font-size:17px; font-weight:700; margin-bottom:4px;">Stok Kritis dan Kelas Jarang</h3>
            <p style="font-size:12px; color:var(--muted); margin-bottom:14px;">Stok sisa 1 atau kurang. Kelas jarang = pinjam paling sedikit.</p>
            <div class="table-wrap" style="overflow-x:auto; border:1px solid var(--line); border-radius:12px; margin-bottom:12px;">
            <table class="data" style="width:100%; border-collapse:collapse; min-width:320px;">
                <thead><tr><th style="text-align:left; padding:12px;">Buku stok kritis</th><th style="text-align:right; padding:12px;">Stok</th></tr></thead>
                <tbody>
                <?php if (empty($stokKritis)): ?>
                    <tr><td colspan="2" class="empty-note">Semua stok aman (di atas 1).</td></tr>
                <?php else: foreach ($stokKritis as $s): ?>
                    <tr><td style="padding:12px;"><?= lap_h($s['judul']); ?> <span style="font-size:11px; color:var(--muted);">(<?= lap_h($s['penulis']); ?>)</span></td><td style="padding:12px; text-align:right; font-weight:800;"><?= (int)$s['stok']; ?></td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
            </div>
            <?php if (!empty($rankJarang)): ?>
            <div style="font-size:12px; color:var(--muted);">Perhatian literasi: <?= lap_h(implode(', ', array_keys($rankJarang))); ?>.</div>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-table" style="border:1px solid var(--line); border-radius:18px; padding:24px; margin-bottom:28px;">
        <h3 style="font-family:var(--font-display); font-size:17px; font-weight:700; margin-bottom:4px;">Daftar Terlambat (Perlu Ditagih)</h3>
        <p style="font-size:12px; color:var(--muted); margin-bottom:14px;">Status dipinjam dan lewat jatuh tempo per <?= lap_h($labelPeriode); ?>. Kembali hari ini: <?= $jmlKembaliHari; ?> (tepat <?= $tepatWaktu; ?>, telat <?= $telatKembali; ?>).</p>
        <div class="table-wrap" style="overflow-x:auto; border:1px solid var(--line); border-radius:12px;">
        <table class="data" style="width:100%; border-collapse:collapse; min-width:640px;">
            <thead><tr><th style="text-align:left; padding:12px;">ID</th><th style="text-align:left; padding:12px;">Nama</th><th style="text-align:left; padding:12px;">Kelas</th><th style="text-align:left; padding:12px;">Buku</th><th style="text-align:left; padding:12px;">Jatuh tempo</th><th style="text-align:right; padding:12px;">Telat</th></tr></thead>
            <tbody>
            <?php if (empty($terlambatList)): ?>
                <tr><td colspan="6" class="empty-note">Tidak ada yang terlambat. Semua pengembalian tertib.</td></tr>
            <?php else: foreach ($terlambatList as $t): ?>
                <tr><td style="padding:12px; font-weight:700;">TRX-<?= (int)$t['PeminjamanID']; ?></td><td style="padding:12px;"><?= lap_h($t['nama']); ?></td><td style="padding:12px;"><?= lap_h(lap_normal_kelas($t['kelas'])); ?></td><td style="padding:12px;"><?= lap_h($t['judul']); ?></td><td style="padding:12px;"><?= lap_h($t['tgl_jatuh_tempo']); ?></td><td style="padding:12px; text-align:right; font-weight:800;"><?= (int)$t['hari_telat']; ?> hari</td></tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</main>

<!-- FOOTER NAVY LENGKAP 3 KOLOM PERSIS SESUAI HALAMAN ADMIN LAIN -->
<footer class="site-footer site-footer-navy no-print">
    <div class="container footer-navy-grid">
        <!-- Kolom 1: Profil Sekolah & Jam Operasional -->
        <div>
            <a href="#atas" class="footer-navy-brand" style="display: inline-flex; align-items: center; gap: 8px; text-decoration: none;">
                <img 
                    src="pic/logo-skaju.png" 
                    alt="Logo Skaju Pustaka" 
                    style="width: 46px; height: 46px; object-fit: contain; display: block; border: 0; outline: none;" 
                    onerror="this.src='logo-skaju.png'"
                >
                <span>
                    <span class="footer-navy-name">Skaju Pustaka</span>
                    <span class="footer-navy-sub">SMK NEGERI 7 BATAM</span>
                </span>
            </a>
            <p class="footer-navy-desc">
                Perpustakaan digital sekolah untuk menemukan koleksi buku, informasi, dan kegiatan literasi.
            </p>
            <ul class="footer-navy-list">
                <li class="footer-navy-row">
                    <span class="footer-dot" aria-hidden="true" style="width:8px; height:8px; border-radius:50%; background:#F97316; display:inline-block; margin-top:6px;"></span>
                    <span><strong>Lokasi:</strong> Samping Lab TKJ, SMK Negeri 7 Batam</span>
                </li>
                <li class="footer-navy-row">
                    <span class="footer-dot" aria-hidden="true" style="width:8px; height:8px; border-radius:50%; background:#F97316; display:inline-block; margin-top:6px;"></span>
                    <span><strong>Jam buka:</strong> Senin sampai Jumat, 07.00 sampai 15.30 WIB</span>
                </li>
            </ul>
        </div>

        <!-- Kolom 2: Layanan -->
        <nav aria-label="Layanan perpustakaan">
            <h2 class="footer-navy-heading">LAYANAN</h2>
            <ul class="footer-navy-list">
                <li class="footer-navy-row">
                    <span class="footer-dot" aria-hidden="true"></span>
                    <span>Maksimal 3 buku selama 7 hari</span>
                </li>
                <li class="footer-navy-row">
                    <span class="footer-dot" aria-hidden="true"></span>
                    <span>Verifikasi dengan kartu pelajar</span>
                </li>
                <li>
                    <a href="admin-kunjungan.php" class="footer-navy-link">Jadwal kunjungan kelas</a>
                </li>
                <li>
                    <a href="pilihan.php" class="footer-navy-link">Pilihan pustakawan</a>
                </li>
            </ul>
        </nav>

        <!-- Kolom 3: Tautan -->
        <nav aria-label="Tautan cepat">
            <h2 class="footer-navy-heading">TAUTAN</h2>
            <ul class="footer-navy-list">
                <li>
                    <a href="katalog.php#baru" class="footer-navy-link">Buku baru per rak</a>
                </li>
                <li>
                    <a href="katalog.php" class="footer-navy-link">Katalog buku</a>
                </li>
                <li>
                    <a href="daftar.php" class="footer-navy-link">Daftar akun</a>
                </li>
                <li>
                    <a href="login.php" class="footer-navy-link">Login siswa dan admin</a>
                </li>
            </ul>
        </nav>
    </div>

    <!-- Baris Bawah Copyright & Tombol Kembali ke Atas -->
    <div class="container footer-navy-bottom" style="margin-top:35px; padding:20px 0;">
        <div>
            <p class="footer-navy-title">Skaju Pustaka, Platform Digital SMK Negeri 7 Batam</p>
            <p class="footer-navy-copy">&copy; 2026 <strong>KK KELOMPOK 3</strong>, Pembimbing: <strong>Debby Fransurya, S.Kom., Gr.</strong></p>
        </div>
        <a href="#atas" class="footer-navy-top" style="text-decoration:none;">Kembali ke atas &uarr;</a>
    </div>
</footer>

<script>
function toggleTheme() {
    if (document.documentElement.classList.contains('dark')) { document.documentElement.classList.remove('dark'); localStorage.theme = 'light'; }
    else { document.documentElement.classList.add('dark'); localStorage.theme = 'dark'; }
}
</script>
</body>
</html>