<?php
session_start();
require_once __DIR__ . '/koneksi.php';

echo "<h2>Debug Push Subscription</h2>";

$res = $conn->query("SELECT id, user_id, LEFT(endpoint, 80) AS endpoint_short, created_at FROM push_subscriptions ORDER BY id DESC LIMIT 10");
if (!$res) {
    echo "Error query: " . $conn->error;
    exit;
}

echo "<table border='1' cellpadding='5'>
<tr><th>ID</th><th>User ID</th><th>Endpoint (awalan)</th><th>Dibuat</th></tr>";
$count = 0;
while ($row = $res->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['id'] . "</td>";
    echo "<td>" . $row['user_id'] . "</td>";
    echo "<td>" . htmlspecialchars($row['endpoint_short']) . "...</td>";
    echo "<td>" . $row['created_at'] . "</td>";
    echo "</tr>";
    $count++;
}
echo "</table>";

echo "<p>Total subscription: <b>$count</b></p>";

if ($count === 0) {
    echo "<p style='color:red'>⚠️ Belum ada subscription tersimpan. Buka web di HP dan klik 'Izinkan' notifikasi terlebih dahulu.</p>";
} else {
    echo "<p style='color:green'>✅ Ada subscription. Jika notif tidak muncul, coba cek konsol browser HP.</p>";
}

$conn->close();
echo "<p><a href='/perpustakaan/index.php'>Kembali</a></p>";
