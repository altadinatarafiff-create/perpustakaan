<?php
session_start();
require_once __DIR__ . '/koneksi.php';

echo "<h2>Debug Push Subscription Lengkap</h2>";

// 1. Lihat semua subscription
echo "<h3>1. Semua push_subscriptions</h3>";
$res = $conn->query("SELECT id, user_id, LEFT(endpoint, 60) AS endpoint, created_at FROM push_subscriptions ORDER BY id DESC");
if ($res) {
    echo "<table border='1' cellpadding='5'>
    <tr><th>ID</th><th>User ID</th><th>Endpoint (awalan)</th><th>Dibuat</th></tr>";
    while ($row = $res->fetch_assoc()) {
        echo "<tr><td>{$row['id']}</td><td>{$row['user_id']}</td><td>" . htmlspecialchars($row['endpoint']) . "...</td><td>{$row['created_at']}</td></tr>";
    }
    echo "</table>";
    echo "<p>Total: " . $res->num_rows . "</p>";
    $res->free();
} else {
    echo "Error: " . $conn->error;
}

// 2. Lihat struktur tabel user (kolom role atau level?)
echo "<h3>2. Struktur tabel user</h3>";
$res2 = $conn->query("DESCRIBE user");
if ($res2) {
    echo "<table border='1' cellpadding='5'>
    <tr><th>Field</th><th>Type</th></tr>";
    while ($row = $res2->fetch_assoc()) {
        echo "<tr><td>{$row['Field']}</td><td>{$row['Type']}</td></tr>";
    }
    echo "</table>";
    $res2->free();
}

// 3. Lihat user yang ada dan role-nya
echo "<h3>3. Data User</h3>";
$res3 = $conn->query("SELECT UserID, nama, role FROM user LIMIT 20");
if ($res3) {
    echo "<table border='1' cellpadding='5'>
    <tr><th>UserID</th><th>Nama</th><th>role</th></tr>";
    while ($row = $res3->fetch_assoc()) {
        echo "<tr><td>{$row['UserID']}</td><td>{$row['nama']}</td><td>" . ($row['role'] ?? '-') . "</td></tr>";
    }
    echo "</table>";
    $res3->free();
} else {
    echo "Error: " . $conn->error;
}

$conn->close();
echo "<p><a href='/perpustakaan/index.php'>Kembali</a></p>";
