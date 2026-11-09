<?php
// ============================================================
// Push Sender Library — Skaju Pustaka
// File: push-sender-lib.php
// Kompatibel dengan minishlink/web-push v8
// ============================================================

require_once __DIR__ . '/push-config.php';

// Vendor bersifat opsional. Kalau belum dijalankan "composer install",
// aplikasi tetap jalan dan fitur push notification otomatis nonaktif.
$autoloadPath = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
}

use Minishlink\WebPush\WebPush;
use Minishlink\WebPush\Subscription;

/**
 * Kirim push notification ke HP Android satu user tertentu (siswa atau admin).
 */
function sendPushToUser(mysqli $conn, int $userId, string $title, string $body, string $url = '/perpustakaan/index.php'): int {
    if (!class_exists('Minishlink\\WebPush\\WebPush') || !class_exists('Minishlink\\WebPush\\Subscription')) {
        return 0;
    }

    $webPush = new WebPush([
        'VAPID' => [
            'subject' => VAPID_SUBJECT,
            'publicKey' => VAPID_PUBLIC_KEY,
            'privateKey' => VAPID_PRIVATE_KEY,
        ],
    ]);

    $payload = json_encode([
        'title' => $title,
        'body' => $body,
        'url' => $url,
        'icon' => '/perpustakaan/pic/logo-skaju.png'
    ], JSON_UNESCAPED_UNICODE);

    $sent = 0;
    $stmt = $conn->prepare("SELECT endpoint, p256dh, auth FROM push_subscriptions WHERE user_id = ?");
    if (!$stmt) {
        return 0;
    }
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $res = $stmt->get_result();

    while ($row = $res->fetch_assoc()) {
        try {
            $subscription = Subscription::create([
                'endpoint' => $row['endpoint'],
                'keys' => [
                    'p256dh' => $row['p256dh'],
                    'auth' => $row['auth']
                ]
            ]);
            $webPush->sendOneNotification($subscription, $payload);
            $sent++;
        } catch (\Exception $e) {
            $msg = $e->getMessage();
            if (strpos($msg, '410') !== false || strpos($msg, '404') !== false || stripos($msg, 'gone') !== false) {
                $del = $conn->prepare("DELETE FROM push_subscriptions WHERE endpoint = ?");
                $del->bind_param("s", $row['endpoint']);
                $del->execute();
                $del->close();
            }
        }
    }
    $stmt->close();
    return $sent;
}

/**
 * Kirim push notification ke semua HP Android yang subscribe sebagai ADMIN.
 * Admin disimpan dengan user_id = 0 di tabel push_subscriptions (lihat kirimNotifAdmin di helper_notif.php).
 */
function sendPushToAdmins(mysqli $conn, string $title, string $body, string $url = '/perpustakaan/notifikasi-admin.php'): int {
    if (!class_exists('Minishlink\\WebPush\\WebPush') || !class_exists('Minishlink\\WebPush\\Subscription')) {
        return 0;
    }

    $webPush = new WebPush([
        'VAPID' => [
            'subject' => VAPID_SUBJECT,
            'publicKey' => VAPID_PUBLIC_KEY,
            'privateKey' => VAPID_PRIVATE_KEY,
        ],
    ]);

    $payload = json_encode([
        'title' => $title,
        'body' => $body,
        'url' => $url,
        'icon' => '/perpustakaan/pic/logo-skaju.png'
    ], JSON_UNESCAPED_UNICODE);

    $sent = 0;
    $res = $conn->query("SELECT endpoint, p256dh, auth FROM push_subscriptions WHERE user_id = 0");
    if (!$res) {
        return 0;
    }

    while ($row = $res->fetch_assoc()) {
        try {
            $subscription = Subscription::create([
                'endpoint' => $row['endpoint'],
                'keys' => [
                    'p256dh' => $row['p256dh'],
                    'auth' => $row['auth']
                ]
            ]);
            $webPush->sendOneNotification($subscription, $payload);
            $sent++;
        } catch (\Exception $e) {
            $msg = $e->getMessage();
            if (strpos($msg, '410') !== false || strpos($msg, '404') !== false || stripos($msg, 'gone') !== false) {
                $del = $conn->prepare("DELETE FROM push_subscriptions WHERE endpoint = ?");
                $del->bind_param("s", $row['endpoint']);
                $del->execute();
                $del->close();
            }
        }
    }
    return $sent;
}

 
