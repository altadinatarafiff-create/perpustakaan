<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../helper_notif.php';
require_once __DIR__ . '/../helper_telepon.php';
require_once __DIR__ . '/helper.php';

$roleAdmin = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $roleAdmin !== 'admin') {
    header("Location: login.php");
    exit;
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

/* Aksi ACC / status / hapus akun siswa */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'siswa') {
    $userIDSiswa = (int)($_POST['user_id'] ?? 0);
    $aksiSiswa = $_POST['aksi'] ?? '';

    $filterStatus = $_POST['filter_status'] ?? 'semua';
    $filterQ = trim($_POST['filter_q'] ?? '');
    $filterTelp = ($_POST['filter_telp'] ?? '') === 'belum' ? 'belum' : '';

    $hasil = 'gagal';

    if ($userIDSiswa > 0 && in_array($aksiSiswa, ['setujui', 'tolak', 'nonaktifkan', 'aktifkan', 'hapus'], true)) {
        $stmtLama = $conn->prepare("SELECT UserID, nama, status, foto FROM user WHERE UserID = ? AND LOWER(role) = 'siswa' LIMIT 1");
        if ($stmtLama) {
            $stmtLama->bind_param("i", $userIDSiswa);
            $stmtLama->execute();
            $siswaData = $stmtLama->get_result()->fetch_assoc();
            $stmtLama->close();

            if ($siswaData) {
                $statusLama = strtolower((string)($siswaData['status'] ?? ''));

                if ($aksiSiswa === 'setujui' && $statusLama === 'pending') {
                    $stmtU = $conn->prepare("UPDATE user SET status = 'aktif' WHERE UserID = ?");
                    if ($stmtU) {
                        $stmtU->bind_param("i", $userIDSiswa);
                        if ($stmtU->execute()) {
                            kirimNotifSiswa($conn, $userIDSiswa, 'Akun Disetujui', 'Akun perpustakaan kamu sudah diverifikasi oleh admin. Sekarang kamu bisa masuk dan meminjam buku.', 'sukses', '/perpustakaan/login.php');
                            $hasil = 'disetujui';
                        }
                        $stmtU->close();
                    }
                } elseif ($aksiSiswa === 'tolak' && $statusLama === 'pending') {
                    $stmtU = $conn->prepare("UPDATE user SET status = 'nonaktif' WHERE UserID = ?");
                    if ($stmtU) {
                        $stmtU->bind_param("i", $userIDSiswa);
                        if ($stmtU->execute()) {
                            kirimNotifSiswa($conn, $userIDSiswa, 'Pendaftaran Ditolak', 'Mohon maaf, pendaftaran akun perpustakaan kamu belum dapat disetujui oleh admin.', 'peringatan', '/perpustakaan/login.php');
                            $hasil = 'ditolak';
                        }
                        $stmtU->close();
                    }
                } elseif ($aksiSiswa === 'nonaktifkan' && $statusLama === 'aktif') {
                    $stmtU = $conn->prepare("UPDATE user SET status = 'nonaktif' WHERE UserID = ?");
                    if ($stmtU) {
                        $stmtU->bind_param("i", $userIDSiswa);
                        if ($stmtU->execute()) {
                            $hasil = 'dinonaktifkan';
                        }
                        $stmtU->close();
                    }
                } elseif ($aksiSiswa === 'aktifkan' && $statusLama === 'nonaktif') {
                    $stmtU = $conn->prepare("UPDATE user SET status = 'aktif' WHERE UserID = ?");
                    if ($stmtU) {
                        $stmtU->bind_param("i", $userIDSiswa);
                        if ($stmtU->execute()) {
                            $hasil = 'diaktifkan';
                        }
                        $stmtU->close();
                    }
                } elseif ($aksiSiswa === 'hapus') {
                    $punyaPinjam = 0;
                    $punyaKunjungan = 0;

                    $rP = $conn->query("SELECT COUNT(*) AS c FROM peminjaman WHERE UserID = " . $userIDSiswa);
                    if ($rP) {
                        $punyaPinjam = (int)$rP->fetch_assoc()['c'];
                    }
                    $rK = $conn->query("SELECT COUNT(*) AS c FROM kunjungan WHERE UserID = " . $userIDSiswa);
                    if ($rK) {
                        $punyaKunjungan = (int)$rK->fetch_assoc()['c'];
                    }

                    if ($punyaPinjam > 0 || $punyaKunjungan > 0) {
                        $hasil = 'hapus_riwayat';
                    } else {
                        $stmtN = $conn->prepare("DELETE FROM notifikasi WHERE UserID = ?");
                        if ($stmtN) {
                            $stmtN->bind_param("i", $userIDSiswa);
                            $stmtN->execute();
                            $stmtN->close();
                        }

                        $stmtD = $conn->prepare("DELETE FROM user WHERE UserID = ? AND LOWER(role) = 'siswa'");
                        if ($stmtD) {
                            $stmtD->bind_param("i", $userIDSiswa);
                            $stmtD->execute();
                            $terhapus = $stmtD->affected_rows;
                            $stmtD->close();

                            if ($terhapus > 0) {
                                $hasil = 'dihapus';

                                $fotoHapus = trim((string)($siswaData['foto'] ?? ''));
                                if ($fotoHapus !== '' && strpos($fotoHapus, 'uploads/avatar/') === 0) {
                                    $pathHapus = __DIR__ . '/../' . $fotoHapus;
                                    if (file_exists($pathHapus)) {
                                        @unlink($pathHapus);
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    $paramsRedir = [];
    if ($filterStatus !== 'semua' && $filterStatus !== '') $paramsRedir['status'] = $filterStatus;
    if ($filterQ !== '') $paramsRedir['q'] = $filterQ;
    if ($filterTelp === 'belum') $paramsRedir['telp'] = 'belum';
    $paramsRedir['hasil'] = $hasil;

    header("Location: admin-pengguna.php?" . http_build_query($paramsRedir));
    exit;
}

/* Aksi nomor telepon siswa */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'telepon') {
    $userIDTelp = (int)($_POST['user_id'] ?? 0);
    $subAksiTelp = $_POST['subaksi'] ?? '';
    $teleponBaru = trim((string)($_POST['telepon_baru'] ?? ''));

    $filterStatus = $_POST['filter_status'] ?? 'semua';
    $filterQ = trim($_POST['filter_q'] ?? '');
    $filterTelp = ($_POST['filter_telp'] ?? '') === 'belum' ? 'belum' : '';

    $hasil = 'telepon_gagal';

    if ($userIDTelp > 0 && in_array($subAksiTelp, ['verifikasi', 'batal', 'simpan'], true)) {
        $stmtCek = $conn->prepare("SELECT UserID, telepon FROM user WHERE UserID = ? AND LOWER(role) = 'siswa' LIMIT 1");
        if ($stmtCek) {
            $stmtCek->bind_param("i", $userIDTelp);
            $stmtCek->execute();
            $dataTelp = $stmtCek->get_result()->fetch_assoc();
            $stmtCek->close();

            if ($dataTelp) {
                if ($subAksiTelp === 'simpan') {
                    $teleponSimpan = normalisasiTelepon($teleponBaru);

                    if (!teleponValid($teleponBaru)) {
                        $hasil = 'telepon_invalid';
                    } else {
                        $stmtU = $conn->prepare("UPDATE user SET telepon = ?, telepon_terverifikasi = 0, telepon_diverifikasi_at = NULL, telepon_diverifikasi_oleh = NULL WHERE UserID = ?");
                        if ($stmtU) {
                            $stmtU->bind_param("si", $teleponSimpan, $userIDTelp);
                            if ($stmtU->execute()) {
                                $hasil = 'telepon_tersimpan';
                            }
                            $stmtU->close();
                        }
                    }
                } elseif ($subAksiTelp === 'verifikasi') {
                    $teleponAda = trim((string)($dataTelp['telepon'] ?? ''));

                    if ($teleponAda === '' || !teleponValid($teleponAda)) {
                        $hasil = 'telepon_kosong';
                    } else {
                        $adminID = (int)($_SESSION['UserID'] ?? 0);
                        $stmtU = $conn->prepare("UPDATE user SET telepon_terverifikasi = 1, telepon_diverifikasi_at = NOW(), telepon_diverifikasi_oleh = ? WHERE UserID = ?");
                        if ($stmtU) {
                            $stmtU->bind_param("ii", $adminID, $userIDTelp);
                            if ($stmtU->execute()) {
                                $hasil = 'telepon_terverifikasi';
                                kirimNotifSiswa($conn, $userIDTelp, 'Nomor Telepon Terverifikasi', 'Nomor telepon kamu sudah dikonfirmasi pustakawan. Sekarang kamu bisa mengajukan peminjaman buku.', 'sukses', '/perpustakaan/katalog.php');
                            }
                            $stmtU->close();
                        }
                    }
                } else {
                    $stmtU = $conn->prepare("UPDATE user SET telepon_terverifikasi = 0, telepon_diverifikasi_at = NULL, telepon_diverifikasi_oleh = NULL WHERE UserID = ?");
                    if ($stmtU) {
                        $stmtU->bind_param("i", $userIDTelp);
                        if ($stmtU->execute()) {
                            $hasil = 'telepon_batal';
                        }
                        $stmtU->close();
                    }
                }
            }
        }
    }

    $paramsRedir = [];
    if ($filterStatus !== 'semua' && $filterStatus !== '') $paramsRedir['status'] = $filterStatus;
    if ($filterQ !== '') $paramsRedir['q'] = $filterQ;
    if ($filterTelp === 'belum') $paramsRedir['telp'] = 'belum';
    $paramsRedir['hasil'] = $hasil;

    header("Location: admin-pengguna.php?" . http_build_query($paramsRedir));
    exit;
}

/* Aksi atur poin */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'atur_poin') {
    $userIDPoin = (int)($_POST['user_id'] ?? 0);
    $perubahanPoin = (int)($_POST['perubahan_poin'] ?? 0);
    $keteranganPoin = trim((string)($_POST['keterangan_poin'] ?? ''));
    $filterStatus = $_POST['filter_status'] ?? 'semua';
    $filterQ = trim($_POST['filter_q'] ?? '');
    $filterTelp = ($_POST['filter_telp'] ?? '') === 'belum' ? 'belum' : '';

    if (!in_array($filterStatus, ['semua', 'pending', 'aktif', 'nonaktif'], true)) {
        $filterStatus = 'semua';
    }

    $hasil = 'gagal_poin';

    if ($userIDPoin > 0 && $perubahanPoin !== 0 && $keteranganPoin !== '') {
        $stmtCek = $conn->prepare("SELECT UserID FROM user WHERE UserID = ? AND LOWER(role) = 'siswa' LIMIT 1");
        if ($stmtCek) {
            $stmtCek->bind_param("i", $userIDPoin);
            $stmtCek->execute();
            $stmtCek->store_result();
            $adaSiswa = $stmtCek->num_rows > 0;
            $stmtCek->close();

            if ($adaSiswa && kelolaPoinSiswa($conn, $userIDPoin, $perubahanPoin, $keteranganPoin)) {
                $hasil = 'poin_berhasil';
            }
        }
    }

    $paramsRedir = [];
    if ($filterStatus !== 'semua' && $filterStatus !== '') $paramsRedir['status'] = $filterStatus;
    if ($filterQ !== '') $paramsRedir['q'] = $filterQ;
    if ($filterTelp === 'belum') $paramsRedir['telp'] = 'belum';
    $paramsRedir['hasil'] = $hasil;

    header("Location: admin-pengguna.php?" . http_build_query($paramsRedir));
    exit;
}

$username = $_SESSION['username'] ?? 'Admin Skaju';

/* Filter daftar siswa */
$statusFilter = $_GET['status'] ?? 'semua';
if (!in_array($statusFilter, ['semua', 'pending', 'aktif', 'nonaktif'], true)) {
    $statusFilter = 'semua';
}

$cariQ = trim($_GET['q'] ?? '');
$telpFilter = ($_GET['telp'] ?? '') === 'belum' ? 'belum' : '';

$where = ["LOWER(u.role) = 'siswa'"];
$params = [];
$types = '';

if ($statusFilter !== 'semua') {
    $where[] = "u.status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}
if ($telpFilter === 'belum') {
    $where[] = "(u.telepon = '' OR u.telepon_terverifikasi = 0)";
}
if ($cariQ !== '') {
    $where[] = "(u.nama LIKE ? OR u.nis LIKE ? OR u.email LIKE ? OR u.kelas LIKE ?)";
    $like = '%' . $cariQ . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'ssss';
}

$sqlSiswa = "SELECT u.UserID, u.nama, u.nis, u.email, u.telepon, u.telepon_terverifikasi, u.kelas, u.status, u.poin, u.foto,
    (SELECT COUNT(*) FROM peminjaman p WHERE p.UserID = u.UserID AND p.status_peminjaman = 'dipinjam') AS dipinjam,
    (SELECT COUNT(*) FROM peminjaman p WHERE p.UserID = u.UserID) AS total_pinjam,
    (SELECT COUNT(*) FROM kunjungan k WHERE k.UserID = u.UserID) AS total_kunjungan
    FROM user u WHERE " . implode(" AND ", $where) . "
    ORDER BY (u.status = 'pending') DESC, u.nama ASC";

$daftarSiswa = [];
$stmtS = $conn->prepare($sqlSiswa);
if ($stmtS) {
    if ($params) {
        $stmtS->bind_param($types, ...$params);
    }
    $stmtS->execute();
    $resS = $stmtS->get_result();
    while ($row = $resS->fetch_assoc()) {
        $daftarSiswa[] = $row;
    }
    $stmtS->close();
}

/* Statistik siswa */
$statSiswa = ['pending' => 0, 'aktif' => 0, 'nonaktif' => 0];
$resStat = $conn->query("SELECT status, COUNT(*) AS c FROM user WHERE LOWER(role) = 'siswa' GROUP BY status");
if ($resStat) {
    while ($row = $resStat->fetch_assoc()) {
        $kunci = strtolower((string)$row['status']);
        if (isset($statSiswa[$kunci])) {
            $statSiswa[$kunci] = (int)$row['c'];
        }
    }
}
$totalSiswa = array_sum($statSiswa);

$sedangPinjam = 0;
$resPinjam = $conn->query("SELECT COUNT(*) AS c FROM peminjaman p JOIN user u ON p.UserID = u.UserID WHERE LOWER(u.role) = 'siswa' AND p.status_peminjaman = 'dipinjam'");
if ($resPinjam) {
    $sedangPinjam = (int)$resPinjam->fetch_assoc()['c'];
}

$belumVerifikasiTelp = 0;
$resVerif = $conn->query("SELECT COUNT(*) AS c FROM user WHERE LOWER(role) = 'siswa' AND (telepon = '' OR telepon_terverifikasi = 0)");
if ($resVerif) {
    $belumVerifikasiTelp = (int)$resVerif->fetch_assoc()['c'];
}

$labelStatus = [
    'pending' => 'Menunggu ACC',
    'aktif' => 'Aktif',
    'nonaktif' => 'Nonaktif',
];

$hasilAksi = $_GET['hasil'] ?? '';
$pesanAksi = [
    'disetujui' => ['success', 'Akun siswa disetujui dan sudah bisa login.'],
    'ditolak' => ['warning', 'Pendaftaran ditolak. Akun siswa dinonaktifkan.'],
    'dinonaktifkan' => ['warning', 'Akun siswa dinonaktifkan.'],
    'diaktifkan' => ['success', 'Akun siswa diaktifkan kembali.'],
    'dihapus' => ['success', 'Akun siswa dihapus permanen.'],
    'hapus_riwayat' => ['error', 'Akun tidak dihapus karena masih punya riwayat peminjaman atau kunjungan.'],
    'telepon_tersimpan' => ['success', 'Nomor telepon disimpan. Verifikasi ulang nomornya.'],
    'telepon_terverifikasi' => ['success', 'Nomor telepon ditandai terverifikasi.'],
    'telepon_batal' => ['warning', 'Verifikasi nomor telepon dicabut.'],
    'telepon_invalid' => ['error', 'Format nomor telepon tidak valid.'],
    'telepon_kosong' => ['error', 'Nomor telepon masih kosong atau tidak valid.'],
    'telepon_gagal' => ['error', 'Nomor telepon gagal diproses.'],
    'poin_berhasil' => ['success', 'Poin siswa berhasil diubah.'],
    'gagal_poin' => ['error', 'Poin gagal diubah. Isi jumlah dan keterangan dengan benar.'],
    'gagal' => ['error', 'Aksi gagal diproses.'],
][$hasilAksi] ?? null;

function mPenggunaPill(string $status): string
{
    return match ($status) {
        'pending' => 'm-pill-orange',
        'aktif' => 'm-pill-green',
        'nonaktif' => 'm-pill-red',
        default => 'm-pill-gray',
    };
}

$filterHidden = '<input type="hidden" name="filter_status" value="' . mAman($statusFilter) . '">'
    . '<input type="hidden" name="filter_q" value="' . mAman($cariQ) . '">'
    . '<input type="hidden" name="filter_telp" value="' . mAman($telpFilter) . '">';

$pageTitle = 'Data Siswa';
$activePage = 'admin';
include 'header.php';
?>

<div class="m-page">
    <div class="m-back-row">
        <a href="admin.php" class="m-btn m-btn-ghost m-btn-sm" style="padding-left: 0;">
            <i class="bi bi-arrow-left"></i>
            <span>Panel Admin</span>
        </a>
        <a href="admin.php" class="m-section-link">Menu lain &rarr;</a>
    </div>

    <div class="m-section-title" style="margin-top: 0;">
        <span>Data Siswa</span>
        <span style="font-size: 12px; font-weight: 600; color: var(--muted);"><?= $totalSiswa ?> akun</span>
    </div>

    <?php if ($pesanAksi): ?>
        <div class="m-alert m-alert-<?= $pesanAksi[0] ?>">
            <i class="bi <?= $pesanAksi[0] === 'success' ? 'bi-check-circle' : 'bi-exclamation-circle' ?>"></i>
            <span><?= mAman($pesanAksi[1]) ?></span>
        </div>
    <?php endif; ?>

    <div class="m-stats m-stats-2">
        <div class="m-stat">
            <div class="m-stat-number" style="color: var(--accent-orange);"><?= $statSiswa['pending'] ?></div>
            <div class="m-stat-label">Menunggu ACC</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number" style="color: var(--success);"><?= $statSiswa['aktif'] ?></div>
            <div class="m-stat-label">Aktif</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number"><?= $sedangPinjam ?></div>
            <div class="m-stat-label">Sedang pinjam</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number" style="color: var(--danger);"><?= $belumVerifikasiTelp ?></div>
            <div class="m-stat-label">Nomor belum verif</div>
        </div>
    </div>

    <details class="m-details" <?= ($statusFilter !== 'semua' || $cariQ !== '' || $telpFilter !== '') ? 'open' : '' ?>>
        <summary>
            <span><i class="bi bi-funnel"></i> Filter siswa</span>
            <i class="bi bi-chevron-down"></i>
        </summary>
        <div class="m-details-body">
            <form method="get" action="admin-pengguna.php">
                <div class="m-form-group">
                    <label class="m-form-label" for="fstatus">Status akun</label>
                    <select id="fstatus" name="status" class="m-form-input">
                        <option value="semua" <?= $statusFilter === 'semua' ? 'selected' : '' ?>>Semua status</option>
                        <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Menunggu ACC</option>
                        <option value="aktif" <?= $statusFilter === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="nonaktif" <?= $statusFilter === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>
                <div class="m-form-group">
                    <label class="m-form-label" for="fq">Cari siswa</label>
                    <input id="fq" type="search" name="q" class="m-form-input" value="<?= mAman($cariQ) ?>" placeholder="Nama, NIS, email, atau kelas">
                </div>
                <label style="display: flex; align-items: center; gap: 8px; margin-bottom: 14px; font-size: 13px;">
                    <input type="checkbox" name="telp" value="belum" <?= $telpFilter === 'belum' ? 'checked' : '' ?> style="width: 18px; height: 18px;">
                    <span>Hanya nomor telepon yang belum terverifikasi</span>
                </label>
                <button type="submit" class="m-btn m-btn-primary m-btn-sm m-btn-block">Terapkan filter</button>
            </form>
        </div>
    </details>

    <?php if (empty($daftarSiswa)): ?>
        <div class="m-empty">
            <div class="m-empty-icon"><i class="bi bi-people"></i></div>
            <div class="m-empty-text">Tidak ada siswa yang cocok dengan filter.</div>
        </div>
    <?php else: ?>
        <?php foreach ($daftarSiswa as $s):
            $st = strtolower((string)$s['status']);
            $telepon = trim((string)($s['telepon'] ?? ''));
            $verif = (int)($s['telepon_terverifikasi'] ?? 0) === 1;
        ?>
        <div class="m-card" style="margin-bottom: 10px;">
            <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 10px;">
                <div style="min-width: 0;">
                    <div style="font-weight: 800; font-size: 14.5px; line-height: 1.3; overflow-wrap: anywhere;"><?= mAman($s['nama']) ?></div>
                    <div style="font-size: 12px; color: var(--muted); margin-top: 2px;">
                        <?= mAman($s['nis']) ?><?= !empty($s['kelas']) ? ' &middot; ' . mAman($s['kelas']) : '' ?>
                    </div>
                </div>
                <span class="m-pill <?= mPenggunaPill($st) ?>"><?= mAman($labelStatus[$st] ?? $st) ?></span>
            </div>

            <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px;">
                <span class="m-pill m-pill-gold"><i class="bi bi-star-fill" style="font-size: 10px;"></i> <?= (int)$s['poin'] ?> poin</span>
                <span class="m-pill m-pill-blue"><?= (int)$s['dipinjam'] ?> dipinjam</span>
                <span class="m-pill m-pill-gray"><?= (int)$s['total_kunjungan'] ?> kunjungan</span>
                <span class="m-pill <?= $verif ? 'm-pill-green' : 'm-pill-orange' ?>">
                    <i class="bi <?= $verif ? 'bi-telephone-check' : 'bi-telephone' ?>" style="font-size: 10px;"></i>
                    <?= $verif ? 'Nomor terverifikasi' : ($telepon !== '' ? 'Belum diverifikasi' : 'Nomor kosong') ?>
                </span>
            </div>

            <details class="m-details" style="margin-top: 10px;">
                <summary>
                    <span>Kelola akun</span>
                    <i class="bi bi-chevron-down"></i>
                </summary>
                <div class="m-details-body">
                    <div style="font-size: 12px; color: var(--muted); margin-bottom: 10px; overflow-wrap: anywhere;">
                        <?= mAman($s['email']) ?><br>
                        <i class="bi bi-telephone"></i> <?= $telepon !== '' ? mAman($telepon) : 'Belum ada nomor' ?>
                        &middot; <?= (int)$s['total_pinjam'] ?> total pinjam
                    </div>

                    <div style="display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 12px;">
                        <?php if ($st === 'pending'): ?>
                            <form method="post" action="admin-pengguna.php" style="display: inline;">
                                <?= $filterHidden ?>
                                <input type="hidden" name="action" value="siswa">
                                <input type="hidden" name="user_id" value="<?= (int)$s['UserID'] ?>">
                                <button type="submit" name="aksi" value="setujui" class="m-btn m-btn-success m-btn-sm">Setujui</button>
                            </form>
                            <form method="post" action="admin-pengguna.php" style="display: inline;">
                                <?= $filterHidden ?>
                                <input type="hidden" name="action" value="siswa">
                                <input type="hidden" name="user_id" value="<?= (int)$s['UserID'] ?>">
                                <button type="submit" name="aksi" value="tolak" class="m-btn m-btn-warning m-btn-sm" onclick="return confirm('Tolak pendaftaran ini? Akun akan dinonaktifkan.');">Tolak</button>
                            </form>
                        <?php elseif ($st === 'aktif'): ?>
                            <form method="post" action="admin-pengguna.php" style="display: inline;">
                                <?= $filterHidden ?>
                                <input type="hidden" name="action" value="siswa">
                                <input type="hidden" name="user_id" value="<?= (int)$s['UserID'] ?>">
                                <button type="submit" name="aksi" value="nonaktifkan" class="m-btn m-btn-warning m-btn-sm" onclick="return confirm('Nonaktifkan akun siswa ini?');">Nonaktifkan</button>
                            </form>
                        <?php else: ?>
                            <form method="post" action="admin-pengguna.php" style="display: inline;">
                                <?= $filterHidden ?>
                                <input type="hidden" name="action" value="siswa">
                                <input type="hidden" name="user_id" value="<?= (int)$s['UserID'] ?>">
                                <button type="submit" name="aksi" value="aktifkan" class="m-btn m-btn-success m-btn-sm">Aktifkan</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="admin-pengguna.php" style="display: inline;">
                            <?= $filterHidden ?>
                            <input type="hidden" name="action" value="siswa">
                            <input type="hidden" name="user_id" value="<?= (int)$s['UserID'] ?>">
                            <button type="submit" name="aksi" value="hapus" class="m-btn m-btn-danger-outline m-btn-sm" onclick="return confirm('Hapus akun siswa ini permanen? Tindakan ini tidak bisa dibatalkan.');">Hapus</button>
                        </form>
                    </div>

                    <form method="post" action="admin-pengguna.php" style="margin-bottom: 12px;">
                        <?= $filterHidden ?>
                        <input type="hidden" name="action" value="telepon">
                        <input type="hidden" name="user_id" value="<?= (int)$s['UserID'] ?>">
                        <label class="m-form-label" for="telp<?= (int)$s['UserID'] ?>">Nomor telepon</label>
                        <input id="telp<?= (int)$s['UserID'] ?>" type="tel" name="telepon_baru" class="m-form-input" value="<?= mAman($telepon) ?>" placeholder="08xxxxxxxxxx" inputmode="tel">
                        <div style="display: flex; gap: 6px; flex-wrap: wrap; margin-top: 8px;">
                            <button type="submit" name="subaksi" value="simpan" class="m-btn m-btn-outline m-btn-sm">Simpan nomor</button>
                            <?php if ($verif): ?>
                                <button type="submit" name="subaksi" value="batal" class="m-btn m-btn-warning m-btn-sm" onclick="return confirm('Cabut verifikasi nomor ini?');">Cabut verifikasi</button>
                            <?php else: ?>
                                <button type="submit" name="subaksi" value="verifikasi" class="m-btn m-btn-success m-btn-sm">Verifikasi</button>
                            <?php endif; ?>
                        </div>
                    </form>

                    <form method="post" action="admin-pengguna.php">
                        <?= $filterHidden ?>
                        <input type="hidden" name="action" value="atur_poin">
                        <input type="hidden" name="user_id" value="<?= (int)$s['UserID'] ?>">
                        <div class="m-form-row-2">
                            <div class="m-form-group" style="margin-bottom: 8px;">
                                <label class="m-form-label" for="poin<?= (int)$s['UserID'] ?>">Ubah poin</label>
                                <input id="poin<?= (int)$s['UserID'] ?>" type="number" name="perubahan_poin" class="m-form-input" placeholder="Contoh: 2 atau -3" required>
                            </div>
                            <div class="m-form-group" style="margin-bottom: 8px;">
                                <label class="m-form-label" for="ket<?= (int)$s['UserID'] ?>">Keterangan</label>
                                <input id="ket<?= (int)$s['UserID'] ?>" type="text" name="keterangan_poin" class="m-form-input" placeholder="Alasan perubahan" required>
                            </div>
                        </div>
                        <button type="submit" class="m-btn m-btn-primary m-btn-sm">Simpan poin</button>
                    </form>
                </div>
            </details>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
