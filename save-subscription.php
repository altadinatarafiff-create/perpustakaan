<?php
// ============================================================
// Simpan push subscription ke database
// File: save-subscription.php
// ============================================================

// Suppress semua error/output agar response selalu JSON bersih
error_reporting(0);
ini_set('display_errors', 0);
ob_start();

session_start();
require_once __DIR__ . '/koneksi.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['endpoint'])) {
    ob_end_clean();
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Data subscription tidak valid']);
    exit;
}

$endpoint   = $data['endpoint'] ?? '';
$p256dh     = $data['keys']['p256dh'] ?? '';
$auth       = $data['keys']['auth'] ?? '';
$userID     = isset($_SESSION['UserID']) ? (int)$_SESSION['UserID'] : 0;

if (!$endpoint || !$p256dh || !$auth) {
    ob_end_clean();
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Field subscription tidak lengkap']);
    exit;
}

// Cek apakah endpoint sudah ada
$stmt = $conn->prepare("SELECT id FROM push_subscriptions WHERE endpoint = ?");
if (!$stmt) {
    ob_end_clean();
    echo json_encode(['success' => false, 'error' => 'Database prepare error']);
    exit;
}
$stmt->bind_param("s", $endpoint);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Update data yang sudah ada
    $stmt2 = $conn->prepare("UPDATE push_subscriptions SET p256dh = ?, auth = ?, user_id = ? WHERE endpoint = ?");
    if ($stmt2) {
        $stmt2->bind_param("ssii", $p256dh, $auth, $userID, $endpoint);
        $stmt2->execute();
        $stmt2->close();
    }
} else {
    // Insert baru
    $stmt3 = $conn->prepare("INSERT INTO push_subscriptions (user_id, endpoint, p256dh, auth) VALUES (?, ?, ?, ?)");
    if ($stmt3) {
        $stmt3->bind_param("isss", $userID, $endpoint, $p256dh, $auth);
        $stmt3->execute();
        $stmt3->close();
    }
}

$stmt->close();
$conn->close();

ob_end_clean();
echo json_encode(['success' => true]);

 
