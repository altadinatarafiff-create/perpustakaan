<?php
// ============================================================
// Push Sender Library - Skaju Pustaka
// File: push-sender-lib.php
// Kompatibel dengan minishlink/web-push v8
// ============================================================

require_once __DIR__ . '/skaju-base.php';
require_once __DIR__ . '/push-config.php';

// Vendor bersifat opsional. Kalau belum dijalankan "composer install",
// aplikasi tetap jalan dan fitur push notification otomatis nonaktif.
$skajuAutoloadPath = __DIR__ . '/vendor/autoload.php';
if (file_exists($skajuAutoloadPath)) {
    require_once $skajuAutoloadPath;
}

use Minishlink\WebPush\WebPush;
use Minishlink\WebPush\Subscription;

/**
 * Apakah library web-push benar-benar tersedia di server ini?
 */
function skaju_push_siap(): bool
{
    return class_exists('Minishlink\\WebPush\\WebPush')
        && class_exists('Minishlink\\WebPush\\Subscription');
}

/**
 * Host situs yang sedang dibuka, dipakai untuk mencocokkan langganan HP.
 * Langganan push hanya berlaku untuk satu alamat situs; langganan dari
 * alamat lain (misalnya ngrok atau localhost) tidak boleh dikirimi.
 */
function skaju_push_host(): string
{
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $host = preg_replace('/:\d+$/', '', $host);
    if (strpos($host, 'www.') === 0) {
        $host = substr($host, 4);
    }
    return $host;
}

/**
 * VAPID subject. Nilai cadangan di push-config.php masih "localhost",
 * dan sebagian layanan push menolak alamat itu. Kalau begitu, pakai
 * alamat situs yang sedang aktif.
 */
function skaju_push_subject(): string
{
    $subjek = defined('VAPID_SUBJECT') ? trim((string) VAPID_SUBJECT) : '';

    if ($subjek === '' || stripos($subjek, 'localhost') !== false || stripos($subjek, 'example') !== false) {
        $host = skaju_push_host();
        if ($host !== '') {
            return 'https://' . $host . skaju_base();
        }
        return 'mailto:perpustakaan@skaju.sch.id';
    }

    return $subjek;
}

/**
 * Siapkan objek WebPush. Null kalau library/konfigurasi bermasalah.
 */
function skaju_push_objek(): ?WebPush
{
    if (!skaju_push_siap()) {
        return null;
    }

    try {
        return new WebPush([
            'VAPID' => [
                'subject'    => skaju_push_subject(),
                'publicKey'  => VAPID_PUBLIC_KEY,
                'privateKey' => VAPID_PRIVATE_KEY,
            ],
        ]);
    } catch (\Throwable $e) {
        error_log('Skaju push: gagal menyiapkan WebPush: ' . $e->getMessage());
        return null;
    }
}

/**
 * Kolom "origin" menyimpan host tempat langganan dibuat. Kolom ini
 * ditambahkan otomatis saat pertama kali dipakai, supaya tidak perlu
 * menjalankan SQL manual di hosting.
 */
function skaju_push_kolom_origin(mysqli $conn): bool
{
    static $ada = null;
    if ($ada !== null) {
        return $ada;
    }

    $ada = false;

    try {
        $r = @$conn->query("SHOW COLUMNS FROM push_subscriptions LIKE 'origin'");
        if ($r instanceof mysqli_result) {
            $ada = $r->num_rows > 0;
            $r->free();
        }

        if (!$ada) {
            @$conn->query("ALTER TABLE push_subscriptions ADD COLUMN origin VARCHAR(120) NULL DEFAULT NULL");
            $r = @$conn->query("SHOW COLUMNS FROM push_subscriptions LIKE 'origin'");
            if ($r instanceof mysqli_result) {
                $ada = $r->num_rows > 0;
                $r->free();
            }
        }
    } catch (\Throwable $e) {
        $ada = false;
    }

    return $ada;
}

/**
 * Catatan hasil pengiriman terakhir, dipakai halaman diagnosa.
 */
function skaju_push_catat(string $pesan): void
{
    if (!isset($GLOBALS['skaju_push_log'])) {
        $GLOBALS['skaju_push_log'] = [];
    }
    if (count($GLOBALS['skaju_push_log']) < 20) {
        $GLOBALS['skaju_push_log'][] = $pesan;
    }
    error_log('Skaju push: ' . $pesan);
}

function skaju_push_log(): array
{
    return $GLOBALS['skaju_push_log'] ?? [];
}

function skaju_push_hapus(mysqli $conn, string $endpoint): void
{
    $del = @$conn->prepare("DELETE FROM push_subscriptions WHERE endpoint = ?");
    if ($del) {
        $del->bind_param("s", $endpoint);
        @$del->execute();
        $del->close();
    }
}

/**
 * Kirim satu payload ke sekumpulan baris langganan.
 * Mengembalikan jumlah yang benar-benar diterima layanan push.
 */
function skaju_push_kirim_baris(mysqli $conn, array $baris, string $judul, string $pesan, string $url): int
{
    if (empty($baris)) {
        return 0;
    }

    $webPush = skaju_push_objek();
    if ($webPush === null) {
        skaju_push_catat('library web-push tidak tersedia, push dilewati');
        return 0;
    }

    $payload = json_encode([
        'title' => $judul,
        'body'  => $pesan,
        'url'   => skaju_tautan_lokal((string) $url),
        'icon'  => skaju_url('pic/logo-skaju.png'),
    ], JSON_UNESCAPED_UNICODE);

    $terkirim = 0;

    foreach ($baris as $row) {
        $endpoint = (string) ($row['endpoint'] ?? '');
        if ($endpoint === '') {
            continue;
        }

        try {
            $subscription = Subscription::create([
                'endpoint' => $endpoint,
                'keys' => [
                    'p256dh' => (string) ($row['p256dh'] ?? ''),
                    'auth'   => (string) ($row['auth'] ?? ''),
                ],
            ]);

            $report = $webPush->sendOneNotification($subscription, $payload);

            if ($report->isSuccess()) {
                $terkirim++;
                continue;
            }

            $kode = 0;
            if ($report->getResponse() !== null) {
                $kode = (int) $report->getResponse()->getStatusCode();
            }
            skaju_push_catat('gagal (' . $kode . '): ' . $report->getReason());

            if ($kode === 404 || $kode === 410 || $report->isSubscriptionExpired()) {
                skaju_push_hapus($conn, $endpoint);
            }
        } catch (\Throwable $e) {
            skaju_push_catat('error: ' . $e->getMessage());
        }
    }

    return $terkirim;
}

/**
 * Ambil langganan milik satu user, hanya yang dibuat di alamat situs ini.
 */
function skaju_push_ambil(mysqli $conn, int $userId): array
{
    $pakaiOrigin = skaju_push_kolom_origin($conn);

    if ($pakaiOrigin) {
        $sql = "SELECT endpoint, p256dh, auth FROM push_subscriptions WHERE user_id = ? AND origin = ?";
        $stmt = @$conn->prepare($sql);
        if (!$stmt) {
            return [];
        }
        $host = skaju_push_host();
        $stmt->bind_param("is", $userId, $host);
    } else {
        $sql = "SELECT endpoint, p256dh, auth FROM push_subscriptions WHERE user_id = ?";
        $stmt = @$conn->prepare($sql);
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param("i", $userId);
    }

    $stmt->execute();
    $res = $stmt->get_result();
    $baris = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $baris[] = $row;
        }
    }
    $stmt->close();

    return $baris;
}

/**
 * Kirim push ke HP satu user tertentu (siswa atau admin).
 */
function sendPushToUser(mysqli $conn, int $userId, string $title, string $body, string $url = ''): int
{
    if ($userId <= 0 || !skaju_push_siap()) {
        return 0;
    }

    if ($url === '') {
        $url = skaju_url('index.php');
    }

    return skaju_push_kirim_baris($conn, skaju_push_ambil($conn, $userId), $title, $body, $url);
}

/**
 * Kirim push ke semua HP yang mendaftar sebagai admin (user_id = 0).
 */
function sendPushToAdmins(mysqli $conn, string $title, string $body, string $url = ''): int
{
    if (!skaju_push_siap()) {
        return 0;
    }

    if ($url === '') {
        $url = skaju_url('notifikasi-admin.php');
    }

    return skaju_push_kirim_baris($conn, skaju_push_ambil($conn, 0), $title, $body, $url);
}
