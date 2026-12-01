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
require_once __DIR__ . '/push-sender-lib.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['endpoint'])) {
    ob_end_clean();
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Data subscription tidak valid']);
    exit;
}

$endpoint = (string) ($data['endpoint'] ?? '');
$p256dh   = (string) ($data['keys']['p256dh'] ?? '');
$auth     = (string) ($data['keys']['auth'] ?? '');

if ($endpoint === '' || $p256dh === '' || $auth === '') {
    ob_end_clean();
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Field subscription tidak lengkap']);
    exit;
}

/*
 * Siapa pemilik HP ini:
 * - admin  -> 0, karena notifikasi admin disimpan dengan UserID = 0
 * - siswa  -> UserID miliknya
 * - tamu   -> -1, tidak pernah dikirimi notifikasi
 */
$role = strtolower((string) ($_SESSION['level'] ?? $_SESSION['role'] ?? ''));
$login = isset($_SESSION['login']) && $_SESSION['login'] === true;
$userID = (int) ($_SESSION['UserID'] ?? 0);

if (!$login || $userID <= 0) {
    $userID = -1;
} elseif ($role === 'admin') {
    $userID = 0;
}

$host = skaju_push_host();
if ($host === '') {
    $host = 'tanpa-host';
}

$pakaiOrigin = skaju_push_kolom_origin($conn);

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
$sudahAda = $result && $result->num_rows > 0;
$stmt->close();

if ($pakaiOrigin) {
    if ($sudahAda) {
        $stmt2 = $conn->prepare("UPDATE push_subscriptions SET p256dh = ?, auth = ?, user_id = ?, origin = ? WHERE endpoint = ?");
        if ($stmt2) {
            $stmt2->bind_param("ssiss", $p256dh, $auth, $userID, $host, $endpoint);
            $stmt2->execute();
            $stmt2->close();
        }
    } else {
        $stmt3 = $conn->prepare("INSERT INTO push_subscriptions (user_id, endpoint, p256dh, auth, origin) VALUES (?, ?, ?, ?, ?)");
        if ($stmt3) {
            $stmt3->bind_param("issss", $userID, $endpoint, $p256dh, $auth, $host);
            $stmt3->execute();
            $stmt3->close();
        }
    }

    // Langganan lama tanpa keterangan alamat mustahil diverifikasi;
    // biasanya sisa dari localhost/ngrok dan hanya menghasilkan notifikasi
    // yang mengarah ke alamat mati. Bersihkan sekali di sini.
    @$conn->query("DELETE FROM push_subscriptions WHERE origin IS NULL OR origin = ''");
} else {
    if ($sudahAda) {
        $stmt2 = $conn->prepare("UPDATE push_subscriptions SET p256dh = ?, auth = ?, user_id = ? WHERE endpoint = ?");
        if ($stmt2) {
            $stmt2->bind_param("ssis", $p256dh, $auth, $userID, $endpoint);
            $stmt2->execute();
            $stmt2->close();
        }
    } else {
        $stmt3 = $conn->prepare("INSERT INTO push_subscriptions (user_id, endpoint, p256dh, auth) VALUES (?, ?, ?, ?)");
        if ($stmt3) {
            $stmt3->bind_param("isss", $userID, $endpoint, $p256dh, $auth);
            $stmt3->execute();
            $stmt3->close();
        }
    }
}

$conn->close();

ob_end_clean();
echo json_encode([
    'success' => true,
    'user_id' => $userID,
    'host'    => $host,
]);
