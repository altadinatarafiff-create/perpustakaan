<?php
/**
 * Halaman diagnosa notifikasi push.
 * Hanya untuk admin yang sudah login. Boleh dihapus setelah semua lancar.
 */
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';

$role = strtolower((string) ($_SESSION['level'] ?? $_SESSION['role'] ?? ''));
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $role !== 'admin') {
    header('Location: login.php');
    exit;
}

$pesanAksi = '';
$jenisAksi = 'info';

function cek_status(bool $ok, string $teks, string $catatan = ''): string
{
    $warna = $ok ? '#15803d' : '#b91c1c';
    $lambang = $ok ? '&#10003;' : '&#10007;';
    $html = '<div style="margin:6px 0; font-size:13px; color:#0f172a;">'
        . '<span style="color:' . $warna . '; font-weight:800; margin-right:6px;">' . $lambang . '</span>'
        . htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
    if ($catatan !== '') {
        $html .= '<span style="color:#64748b;"> &mdash; ' . htmlspecialchars($catatan, ENT_QUOTES, 'UTF-8') . '</span>';
    }
    return $html . '</div>';
}

function potong_endpoint(string $endpoint): string
{
    if (strlen($endpoint) <= 64) {
        return $endpoint;
    }
    return substr($endpoint, 0, 40) . ' ... ' . substr($endpoint, -18);
}

$pakaiOrigin = skaju_push_kolom_origin($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tes_siswa') {
        $ids = [];
        $res = $conn->query("SELECT UserID, nama FROM user WHERE LOWER(role) = 'siswa' ORDER BY UserID LIMIT 200");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $ids[] = $row;
            }
        }
        $jumlahLangganan = 0;
        foreach ($ids as $s) {
            $jumlahLangganan += count(skaju_push_ambil($conn, (int) $s['UserID']));
        }
        if ($jumlahLangganan === 0) {
            $pesanAksi = 'Belum ada HP siswa yang mendaftar di alamat situs ini. Minta siswa membuka halaman Notifikasi lalu tekan "Aktifkan Notifikasi".';
            $jenisAksi = 'error';
        } else {
            $terkirim = 0;
            foreach ($ids as $s) {
                $terkirim += sendPushToUser(
                    $conn,
                    (int) $s['UserID'],
                    'Tes Notifikasi Skaju Pustaka',
                    'Kalau pesan ini muncul di HP, notifikasi sudah berjalan.',
                    skaju_url('notifikasi-siswa.php')
                );
            }
            $pesanAksi = 'Tes dikirim ke ' . $jumlahLangganan . ' langganan, diterima layanan push: ' . $terkirim . '.';
            $jenisAksi = $terkirim > 0 ? 'success' : 'error';
        }
    } elseif ($aksi === 'tes_admin') {
        $jumlahLangganan = count(skaju_push_ambil($conn, 0));
        if ($jumlahLangganan === 0) {
            $pesanAksi = 'Belum ada HP admin yang mendaftar di alamat situs ini. Buka halaman ini di HP admin, tekan "Aktifkan Notifikasi".';
            $jenisAksi = 'error';
        } else {
            $terkirim = sendPushToAdmins(
                $conn,
                'Tes Notifikasi Admin',
                'Kalau pesan ini muncul, notifikasi admin sudah berjalan.',
                skaju_url('notifikasi-admin.php')
            );
            $pesanAksi = 'Tes dikirim ke ' . $jumlahLangganan . ' langganan admin, diterima layanan push: ' . $terkirim . '.';
            $jenisAksi = $terkirim > 0 ? 'success' : 'error';
        }
    } elseif ($aksi === 'bersihkan') {
        $hapus = @$conn->query("DELETE FROM push_subscriptions WHERE origin IS NULL OR origin = ''");
        $pesanAksi = 'Langganan lama tanpa keterangan alamat dibersihkan.';
        $jenisAksi = 'success';
    }
}

$httpsAktif = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443');

$autoloadAda = file_exists(__DIR__ . '/vendor/autoload.php');
$libSiap = skaju_push_siap();

$kolom = [];
$resKolom = @$conn->query("SHOW COLUMNS FROM push_subscriptions");
if ($resKolom) {
    while ($row = $resKolom->fetch_assoc()) {
        $kolom[] = $row['Field'];
    }
    $resKolom->free();
}

$perUser = [];
$resUser = @$conn->query("SELECT user_id, " . ($pakaiOrigin ? "COALESCE(origin, '(tanpa alamat)')" : "'(tanpa kolom)'") . " AS asal, COUNT(*) AS jumlah FROM push_subscriptions GROUP BY user_id, asal ORDER BY user_id");
if ($resUser) {
    while ($row = $resUser->fetch_assoc()) {
        $perUser[] = $row;
    }
    $resUser->free();
}

$daftarLangganan = [];
$resDaftar = @$conn->query("SELECT id, user_id, endpoint" . ($pakaiOrigin ? ", origin" : "") . " FROM push_subscriptions ORDER BY id DESC LIMIT 12");
if ($resDaftar) {
    while ($row = $resDaftar->fetch_assoc()) {
        $daftarLangganan[] = $row;
    }
    $resDaftar->free();
}

$catatanKirim = skaju_push_log();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diagnosa Notifikasi - Skaju Pustaka</title>
    <style>
        body { font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; background: #f1f5f9; color: #0f172a; margin: 0; padding: 18px; }
        .kotak { background: #fff; border: 1px solid #dbe5f0; border-radius: 14px; padding: 16px 18px; margin: 0 auto 14px; max-width: 900px; }
        h1 { font-size: 19px; margin: 0 0 4px; }
        h2 { font-size: 15px; margin: 0 0 8px; }
        p { font-size: 13px; line-height: 1.55; color: #475569; margin: 6px 0; }
        code { background: #f1f5f9; padding: 1px 5px; border-radius: 5px; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th, td { text-align: left; padding: 6px 4px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        th { color: #64748b; font-weight: 700; }
        .tombol { border: 0; border-radius: 10px; padding: 10px 14px; font-size: 13px; font-weight: 700; cursor: pointer; margin: 4px 6px 4px 0; }
        .utama { background: #2563eb; color: #fff; }
        .datar { background: #e2e8f0; color: #0f172a; }
        .pesan { padding: 10px 12px; border-radius: 10px; font-size: 13px; margin-bottom: 12px; }
        .pesan.success { background: #dcfce7; color: #166534; }
        .pesan.error { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>

<div class="kotak">
    <h1>Diagnosa Notifikasi Push</h1>
    <p>Halaman ini hanya untuk admin. Hapus file <code>cek-push.php</code> setelah semua berjalan normal.</p>

    <?php include __DIR__ . '/push-aktifkan.php'; ?>

    <?php if ($pesanAksi !== ''): ?>
        <div class="pesan <?= $jenisAksi === 'success' ? 'success' : 'error' ?>"><?= htmlspecialchars($pesanAksi, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <h2>1. Syarat di server</h2>
    <?= cek_status($httpsAktif, 'Situs dibuka lewat HTTPS', $httpsAktif ? '' : 'Notifikasi push hanya jalan di HTTPS') ?>
    <?= cek_status($autoloadAda, 'Folder vendor/autoload.php ditemukan') ?>
    <?= cek_status($libSiap, 'Library web-push aktif', $libSiap ? '' : 'Jalankan composer install di hosting') ?>
    <?= cek_status(extension_loaded('curl'), 'Ekstensi curl aktif') ?>
    <?= cek_status(extension_loaded('openssl'), 'Ekstensi openssl aktif') ?>
    <?= cek_status(extension_loaded('mbstring'), 'Ekstensi mbstring aktif') ?>
    <?= cek_status(defined('VAPID_PUBLIC_KEY') && VAPID_PUBLIC_KEY !== '', 'Kunci VAPID terbaca dari push-config.php') ?>
    <?= cek_status(true, 'Alamat situs yang dipakai', skaju_push_host()) ?>
    <?= cek_status(true, 'Identitas pengirim (VAPID subject)', skaju_push_subject()) ?>
    <?= cek_status(true, 'PHP versi', PHP_VERSION) ?>
</div>

<div class="kotak">
    <h2>2. Data langganan di database</h2>
    <?= cek_status($pakaiOrigin, 'Kolom origin tersedia', $pakaiOrigin ? '' : 'Akan ditambahkan otomatis saat ada yang mendaftar') ?>
    <?= cek_status(!empty($kolom), 'Tabel push_subscriptions terbaca', implode(', ', $kolom)) ?>

    <?php if (empty($perUser)): ?>
        <p>Belum ada satu pun HP yang mendaftar.</p>
    <?php else: ?>
        <table>
            <tr><th>user_id</th><th>alamat asal</th><th>jumlah</th></tr>
            <?php foreach ($perUser as $baris): ?>
                <tr>
                    <td><?= (int) $baris['user_id'] ?></td>
                    <td><?= htmlspecialchars((string) $baris['asal'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int) $baris['jumlah'] ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
        <p><small>user_id 0 = admin, angka lain = siswa, -1 = tamu (tidak dikirimi notifikasi).</small></p>
    <?php endif; ?>

    <?php if (!empty($daftarLangganan)): ?>
        <table style="margin-top:10px;">
            <tr><th>id</th><th>user_id</th><?php if ($pakaiOrigin): ?><th>asal</th><?php endif; ?><th>endpoint</th></tr>
            <?php foreach ($daftarLangganan as $baris): ?>
                <tr>
                    <td><?= (int) $baris['id'] ?></td>
                    <td><?= (int) $baris['user_id'] ?></td>
                    <?php if ($pakaiOrigin): ?><td><?= htmlspecialchars((string) ($baris['origin'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td><?php endif; ?>
                    <td><code><?= htmlspecialchars(potong_endpoint((string) $baris['endpoint']), ENT_QUOTES, 'UTF-8') ?></code></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<div class="kotak">
    <h2>3. Uji kirim</h2>
    <p>Kirim pesan percobaan. Hasil "diterima layanan push" berarti pesan sudah diterima Google/Firefox; kalau HP tetap diam, biasanya izin notifikasi di HP masih diblokir.</p>
    <form method="post" style="display:inline;">
        <input type="hidden" name="aksi" value="tes_siswa">
        <button type="submit" class="tombol utama">Tes ke semua HP siswa</button>
    </form>
    <form method="post" style="display:inline;">
        <input type="hidden" name="aksi" value="tes_admin">
        <button type="submit" class="tombol utama">Tes ke HP admin</button>
    </form>
    <form method="post" style="display:inline;" onsubmit="return confirm('Hapus semua langganan lama tanpa keterangan alamat?');">
        <input type="hidden" name="aksi" value="bersihkan">
        <button type="submit" class="tombol datar">Bersihkan langganan lama</button>
    </form>

    <?php if (!empty($catatanKirim)): ?>
        <p style="margin-top:12px;"><strong>Catatan pengiriman terakhir:</strong></p>
        <ul style="font-size:12px; color:#475569; margin:0; padding-left:18px;">
            <?php foreach ($catatanKirim as $baris): ?>
                <li><code><?= htmlspecialchars($baris, ENT_QUOTES, 'UTF-8') ?></code></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<div class="kotak">
    <h2>4. Pemeriksaan cepat dari browser</h2>
    <p>Buka dua tautan ini di HP yang sama dengan yang dipakai siswa/admin:</p>
    <p><a href="<?= skaju_url('push-key.php') ?>" target="_blank" rel="noopener"><?= skaju_url('push-key.php') ?></a> &mdash; harus menampilkan kunci, bukan error.</p>
    <p><a href="<?= skaju_url('sw.js') ?>" target="_blank" rel="noopener"><?= skaju_url('sw.js') ?></a> &mdash; harus menampilkan kode JavaScript.</p>
    <p style="margin-top:12px;"><a href="notifikasi-admin.php">&larr; Kembali ke notifikasi admin</a></p>
</div>

<script src="<?= skaju_url('push-client.js') ?>"></script>

</body>
</html>
