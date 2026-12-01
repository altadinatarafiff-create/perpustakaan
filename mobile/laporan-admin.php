<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/helper.php';

$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $role !== 'admin') {
    header("Location: login.php");
    exit;
}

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

$tanggalHarian = trim((string)($_GET['tanggal'] ?? ''));
if ($tanggalHarian !== '') {
    $cekTanggal = DateTime::createFromFormat('Y-m-d', $tanggalHarian);
    if (!$cekTanggal || $cekTanggal->format('Y-m-d') !== $tanggalHarian || $tanggalHarian > $today) {
        $tanggalHarian = '';
    }
}
$refHari = $today;
if ($tab === 'harian') {
    if ($tanggalHarian !== '') {
        $refHari = $tanggalHarian;
    } else {
        $stmt = $conn->prepare("SELECT MAX(tgl) tgl FROM (
            SELECT MAX(tgl_pinjam) tgl FROM peminjaman WHERE tgl_pinjam <= ?
            UNION ALL SELECT MAX(tgl_rencana) FROM kunjungan WHERE tgl_rencana <= ?
            UNION ALL SELECT MAX(tgl_kembali) FROM peminjaman WHERE tgl_kembali <= ?
        ) tgl_aktivitas");
        $stmt->bind_param('sss', $today, $today, $today);
        $stmt->execute();
        $r = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!empty($r['tgl'])) $refHari = $r['tgl'];
    }
}
$awal = sprintf('%04d-%02d-01', $tahun, $bulan);
$akhir = date('Y-m-t', strtotime($awal));
$harianHariIni = $refHari === $today;
$labelHarian = date('d M Y', strtotime($refHari));
$labelPeriode = $tab === 'harian'
    ? $labelHarian
    : $namaBulan[$bulan] . ' ' . $tahun;
$labelPinjamKartu = $tab === 'harian'
    ? ($harianHariIni ? 'Pinjam hari ini' : 'Pinjam ' . $labelHarian)
    : 'Pinjam periode ini';
$labelKunjungKartu = $tab === 'harian'
    ? ($harianHariIni ? 'Kunjungan hari ini' : 'Kunjungan ' . $labelHarian)
    : 'Kunjungan periode ini';
$labelKembaliKartu = $tab === 'harian'
    ? ($harianHariIni ? 'Kembali hari ini' : 'Kembali ' . $labelHarian)
    : 'Kembali periode ini';
$harianFallback = ($tab === 'harian' && $tanggalHarian === '' && $refHari !== $today);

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
    $jmlPinjamHari = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman WHERE tgl_pinjam=?", 's', [$refHari]);
    $jmlAdminTrx = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman p JOIN user u ON p.UserID=u.UserID WHERE p.tgl_pinjam=? AND u.role='admin'", 's', [$refHari]);
    $jmlKunjungHari = lap_count($conn, "SELECT COUNT(*) c FROM kunjungan WHERE tgl_rencana=?", 's', [$refHari]);
    $jmlKunjungSetujuHari = lap_count($conn, "SELECT COUNT(*) c FROM kunjungan WHERE tgl_rencana=? AND status='Disetujui'", 's', [$refHari]);
    $jmlTerlambat = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman WHERE status_peminjaman='dipinjam' AND tgl_jatuh_tempo < ?", 's', [$today]);
    $jmlKembaliHari = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman WHERE status_peminjaman='kembali' AND tgl_kembali=?", 's', [$refHari]);
} else {
    $jmlDipinjamBerjalan = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman WHERE status_peminjaman='dipinjam'");
    $jmlPinjamHari = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman WHERE tgl_pinjam BETWEEN ? AND ?", 'ss', [$awal, $akhir]);
    $jmlAdminTrx = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman p JOIN user u ON p.UserID=u.UserID WHERE p.tgl_pinjam BETWEEN ? AND ? AND u.role='admin'", 'ss', [$awal, $akhir]);
    $jmlKunjungHari = lap_count($conn, "SELECT COUNT(*) c FROM kunjungan WHERE tgl_rencana BETWEEN ? AND ?", 'ss', [$awal, $akhir]);
    $jmlKunjungSetujuHari = lap_count($conn, "SELECT COUNT(*) c FROM kunjungan WHERE tgl_rencana BETWEEN ? AND ? AND status='Disetujui'", 'ss', [$awal, $akhir]);
    $jmlTerlambat = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman WHERE status_peminjaman='dipinjam' AND tgl_jatuh_tempo < ?", 's', [$akhir]);
    $jmlKembaliHari = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman WHERE status_peminjaman='kembali' AND tgl_kembali BETWEEN ? AND ?", 'ss', [$awal, $akhir]);
}

// Baris kelas untuk agregat jurusan dan kelas (filter siswa saja).
$kelasRows = [];
if ($tab === 'harian') {
    $stmt = $conn->prepare("SELECT u.kelas FROM peminjaman p JOIN user u ON p.UserID=u.UserID WHERE p.tgl_pinjam=? AND u.role='siswa'");
    $stmt->bind_param('s', $refHari);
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
    $stmt->bind_param('s', $refHari);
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
    $stmt->bind_param('s', $refHari);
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
    $tepatWaktu = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman WHERE status_peminjaman='kembali' AND tgl_kembali=? AND tgl_kembali <= tgl_jatuh_tempo", 's', [$refHari]);
    $telatKembali = lap_count($conn, "SELECT COUNT(*) c FROM peminjaman WHERE status_peminjaman='kembali' AND tgl_kembali=? AND tgl_kembali > tgl_jatuh_tempo", 's', [$refHari]);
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

// Export CSV
if (($_GET['export'] ?? '') === 'csv') {
    $fname = $tab === 'harian' ? 'laporan-harian-' . $refHari . '.csv' : 'laporan-bulanan-' . $tahun . '-' . str_pad((string)$bulan, 2, '0', STR_PAD_LEFT) . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $fname . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Perpustakaan Skaju SMK Negeri 7 Batam']);
    fputcsv($out, ['Laporan ' . ($tab === 'harian' ? 'Harian' : 'Bulanan'), $labelPeriode]);
    fputcsv($out, ['Dicetak', date('d M Y H:i'), 'oleh', $username]);
    fputcsv($out, []);

    $labelPinjam = $labelPinjamKartu;
    $labelKunjung = $labelKunjungKartu;
    $labelKembali = $labelKembaliKartu;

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

$csvUrl = 'laporan-admin.php?tab=' . $tab . '&bulan=' . $bulan . '&tahun=' . $tahun . ($tab === 'harian' ? '&tanggal=' . $refHari : '') . '&export=csv';
$topJurusan = empty($rankJurusan) ? '-' : array_key_first($rankJurusan) . ' (' . reset($rankJurusan) . 'x)';
$topKelas = empty($rankKelas) ? '-' : array_key_first($rankKelas) . ' (' . reset($rankKelas) . 'x)';
$topBuku = empty($bukuFav) ? '-' : $bukuFav[0]['judul'] . ' (' . $bukuFav[0]['c'] . 'x)';

$pageTitle = 'Laporan Perpustakaan';
$activePage = 'admin';
include 'header.php';
?>

<div class="m-page">
    <div class="m-back-row">
        <a href="admin.php" class="m-btn m-btn-ghost m-btn-sm" style="padding-left: 0;">
            <i class="bi bi-arrow-left"></i>
            <span>Panel Admin</span>
        </a>
        <a href="<?= lap_h($csvUrl) ?>" class="m-section-link">Unduh CSV</a>
    </div>

    <div class="m-section-title" style="margin-top: 0;">
        <span>Laporan</span>
        <span style="font-size: 12px; font-weight: 600; color: var(--muted);"><?= lap_h($labelPeriode) ?></span>
    </div>

    <div class="m-tabs">
        <a href="laporan-admin.php?tab=harian" class="m-tab<?= $tab === 'harian' ? ' active' : '' ?>">Harian</a>
        <a href="laporan-admin.php?tab=bulanan&amp;bulan=<?= $bulan ?>&amp;tahun=<?= $tahun ?>" class="m-tab<?= $tab === 'bulanan' ? ' active' : '' ?>">Bulanan</a>
    </div>

    <details class="m-details" style="margin-top: 10px;" <?= ($tab === 'bulanan' || $tanggalHarian !== '') ? 'open' : '' ?>>
        <summary>
            <span><i class="bi bi-calendar3"></i> Pilih periode</span>
            <i class="bi bi-chevron-down"></i>
        </summary>
        <div class="m-details-body">
            <?php if ($tab === 'harian'): ?>
                <form method="get" action="laporan-admin.php">
                    <input type="hidden" name="tab" value="harian">
                    <div class="m-form-group">
                        <label class="m-form-label" for="tanggal">Tanggal</label>
                        <input id="tanggal" type="date" name="tanggal" class="m-form-input" value="<?= lap_h($refHari) ?>" max="<?= lap_h($today) ?>">
                    </div>
                    <button type="submit" class="m-btn m-btn-primary m-btn-sm m-btn-block">Tampilkan</button>
                </form>
            <?php else: ?>
                <form method="get" action="laporan-admin.php">
                    <input type="hidden" name="tab" value="bulanan">
                    <div class="m-form-row-2">
                        <div class="m-form-group">
                            <label class="m-form-label" for="bulan">Bulan</label>
                            <select id="bulan" name="bulan" class="m-form-input">
                                <?php for ($b = 1; $b <= 12; $b++): ?>
                                    <option value="<?= $b ?>" <?= $b === $bulan ? 'selected' : '' ?>><?= lap_h($namaBulan[$b]) ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="m-form-group">
                            <label class="m-form-label" for="tahun">Tahun</label>
                            <select id="tahun" name="tahun" class="m-form-input">
                                <?php for ($y = (int)date('Y') - 3; $y <= (int)date('Y') + 1; $y++): ?>
                                    <option value="<?= $y ?>" <?= $y === $tahun ? 'selected' : '' ?>><?= $y ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="m-btn m-btn-primary m-btn-sm m-btn-block">Tampilkan</button>
                </form>
            <?php endif; ?>
        </div>
    </details>

    <?php if ($harianFallback): ?>
        <div class="m-alert m-alert-info" style="margin-top: 10px;">
            <i class="bi bi-info-circle"></i>
            <span>Belum ada aktivitas hari ini. Yang ditampilkan tanggal terakhir yang punya data: <?= lap_h($labelHarian) ?>.</span>
        </div>
    <?php endif; ?>

    <div class="m-stats m-stats-2" style="margin-top: 12px;">
        <div class="m-stat">
            <div class="m-stat-number"><?= $jmlDipinjamBerjalan ?></div>
            <div class="m-stat-label">Sedang dipinjam</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number" style="color: var(--primary);"><?= $jmlPinjamHari ?></div>
            <div class="m-stat-label"><?= lap_h($labelPinjamKartu) ?></div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number" style="color: var(--success);"><?= $jmlKembaliHari ?></div>
            <div class="m-stat-label"><?= lap_h($labelKembaliKartu) ?></div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number" style="color: var(--danger);"><?= $jmlTerlambat ?></div>
            <div class="m-stat-label">Terlambat</div>
        </div>
    </div>

    <div class="m-card" style="margin-top: 4px;">
        <div class="m-list-item" style="padding-top: 0;">
            <div class="m-list-content"><div class="m-list-title">Kunjungan</div><div class="m-list-sub"><?= lap_h($labelKunjungKartu) ?></div></div>
            <span class="m-pill m-pill-blue"><?= $jmlKunjungHari ?></span>
        </div>
        <div class="m-list-item">
            <div class="m-list-content"><div class="m-list-title">Kunjungan disetujui</div><div class="m-list-sub">Dari total kunjungan periode ini</div></div>
            <span class="m-pill m-pill-green"><?= $jmlKunjungSetujuHari ?></span>
        </div>
        <div class="m-list-item">
            <div class="m-list-content"><div class="m-list-title">Tepat waktu</div><div class="m-list-sub">Pengembalian tidak lewat jatuh tempo</div></div>
            <span class="m-pill m-pill-green"><?= $tepatWaktu ?></span>
        </div>
        <div class="m-list-item">
            <div class="m-list-content"><div class="m-list-title">Telat kembali</div><div class="m-list-sub">Lewat dari tanggal jatuh tempo</div></div>
            <span class="m-pill m-pill-red"><?= $telatKembali ?></span>
        </div>
    </div>

    <div class="m-section-title">Peringkat jurusan</div>
    <div class="m-card">
        <div class="m-table-row"><span class="m-table-label">Teratas</span><span class="m-table-value"><?= lap_h($topJurusan) ?></span></div>
        <?php if (empty($rankJurusan)): ?>
            <div class="m-table-row"><span class="m-table-label">Belum ada data pinjam pada periode ini.</span></div>
        <?php else: ?>
            <?php foreach (array_slice($rankJurusan, 0, 6, true) as $j => $c): ?>
                <div class="m-table-row">
                    <span class="m-table-label"><?= lap_h($j) ?></span>
                    <span class="m-table-value"><?= (int)$c ?> pinjam (<?= round($c / $totalBasis * 100, 1) ?>%)</span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="m-section-title">Peringkat kelas</div>
    <div class="m-card">
        <div class="m-table-row"><span class="m-table-label">Teratas</span><span class="m-table-value"><?= lap_h($topKelas) ?></span></div>
        <?php if (empty($rankKelas)): ?>
            <div class="m-table-row"><span class="m-table-label">Belum ada data pinjam pada periode ini.</span></div>
        <?php else: ?>
            <?php foreach (array_slice($rankKelas, 0, 8, true) as $k => $c): ?>
                <div class="m-table-row">
                    <span class="m-table-label"><?= lap_h($k) ?></span>
                    <span class="m-table-value"><?= (int)$c ?> pinjam</span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="m-section-title">Buku favorit</div>
    <div class="m-card">
        <div class="m-table-row"><span class="m-table-label">Teratas</span><span class="m-table-value"><?= lap_h($topBuku) ?></span></div>
        <?php if (empty($bukuFav)): ?>
            <div class="m-table-row"><span class="m-table-label">Belum ada data pinjam pada periode ini.</span></div>
        <?php else: ?>
            <?php foreach (array_slice($bukuFav, 0, 8) as $b): ?>
                <div class="m-table-row">
                    <span class="m-table-label"><?= lap_h($b['judul']) ?><br><span style="font-size: 11px;"><?= lap_h($b['penulis']) ?></span></span>
                    <span class="m-table-value"><?= (int)$b['c'] ?>x</span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="m-section-title">Kunjungan per keperluan</div>
    <div class="m-card">
        <?php if (empty($kunPerlu)): ?>
            <div class="m-table-row"><span class="m-table-label">Belum ada kunjungan pada periode ini.</span></div>
        <?php else: ?>
            <?php foreach ($kunPerlu as $k): ?>
                <div class="m-table-row">
                    <span class="m-table-label"><?= lap_h($k['keperluan']) ?></span>
                    <span class="m-table-value"><?= (int)$k['c'] ?></span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="m-section-title">Terlambat berjalan (<?= count($terlambatList) ?>)</div>
    <div class="m-card">
        <?php if (empty($terlambatList)): ?>
            <div class="m-table-row"><span class="m-table-label">Tidak ada buku yang terlambat.</span></div>
        <?php else: ?>
            <?php foreach ($terlambatList as $t): ?>
                <div class="m-list-item">
                    <div class="m-list-content">
                        <div class="m-list-title"><?= lap_h($t['judul']) ?></div>
                        <div class="m-list-sub"><?= lap_h($t['nama']) ?> &middot; <?= lap_h(lap_normal_kelas($t['kelas'])) ?> &middot; jatuh tempo <?= lap_h(date('d M Y', strtotime($t['tgl_jatuh_tempo']))) ?></div>
                    </div>
                    <span class="m-pill m-pill-red"><?= (int)$t['hari_telat'] ?> hari</span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="m-section-title">Stok kritis (<?= count($stokKritis) ?>)</div>
    <div class="m-card">
        <?php if (empty($stokKritis)): ?>
            <div class="m-table-row"><span class="m-table-label">Semua stok aman.</span></div>
        <?php else: ?>
            <?php foreach ($stokKritis as $s): ?>
                <div class="m-table-row">
                    <span class="m-table-label"><?= lap_h($s['judul']) ?><br><span style="font-size: 11px;"><?= lap_h($s['penulis']) ?></span></span>
                    <span class="m-table-value" style="color: <?= (int)$s['stok'] <= 0 ? 'var(--danger)' : 'var(--accent-orange)' ?>;"><?= (int)$s['stok'] ?> tersisa</span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>
