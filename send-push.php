<?php
// ============================================================
// Kirim push notification secara manual (halaman uji coba)
// File: send-push.php
//
// Cara pakai (via browser):
//   http://localhost/perpustakaan/send-push.php?title=Judul&body=Isi&url=/perpustakaan/index.php
//   atau tambahkan ?user_id=1 untuk kirim ke user tertentu
// ============================================================

require_once __DIR__ . '/push-sender-lib.php';
require_once __DIR__ . '/koneksi.php';

$title   = $_GET['title'] ?? $_POST['title'] ?? 'Notifikasi dari Skaju Pustaka';
$body    = $_GET['body'] ?? $_POST['body'] ?? 'Ada pembaruan terbaru dari perpustakaan';
$url     = $_GET['url'] ?? $_POST['url'] ?? '/perpustakaan/index.php';
$userID  = isset($_GET['user_id']) ? (int)$_GET['user_id'] : (isset($_POST['user_id']) ? (int)$_POST['user_id'] : null);

if ($userID > 0) {
    $sent = sendPushToUser($conn, $userID, $title, $body, $url);
    echo "<h3>Hasil Pengiriman Push ke User ID $userID</h3>";
} else {
    $sent = sendPushToAll($conn, $title, $body, $url);
    echo "<h3>Hasil Pengiriman Push ke Semua Pelanggan</h3>";
}

echo "<p>Berhasil terkirim: <b>$sent</b> perangkat</p>";
echo "<a href='/perpustakaan/index.php'>Kembali ke Beranda</a>";

$conn->close();
