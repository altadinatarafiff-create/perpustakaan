<?php
session_start();
require_once __DIR__ . '/koneksi.php';

$role = ($_GET['role'] ?? 'admin') === 'siswa' ? 'siswa' : 'admin';
$stmt = $conn->prepare("SELECT UserID, nama, role, kelas FROM user WHERE LOWER(role) = ? ORDER BY UserID ASC LIMIT 1");
$stmt->bind_param("s", $role);
$stmt->execute();
$res = $stmt->get_result();
if ($res && $row = $res->fetch_assoc()) {
    $_SESSION['UserID'] = $row['UserID'];
    $_SESSION['username'] = $row['nama'];
    $_SESSION['level'] = $row['role'];
    $_SESSION['kelas'] = $row['kelas'];
    $_SESSION['login'] = true;
}
$stmt->close();
header('Location: ' . ($_GET['to'] ?? 'index.php'));
exit;
