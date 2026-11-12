<?php
// Menyajikan cover buku dari database.
// Dipakai oleh <img src="cover.php?id=..."> agar cover tetap muncul di semua
// laptop/perangkat yang terhubung ke database yang sama.
//
// Cache lokal: request pertama mengambil BLOB dari database, lalu disimpan di
// folder temp. Request berikutnya tidak perlu koneksi database lagi.

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(404);
    exit;
}

$allowed = ['image/jpeg', 'image/png', 'image/webp'];
$ver = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($_GET['v'] ?? ''));
$useCache = ($ver !== '');

$cacheDir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'skaju_pustaka_cover_cache';
$cacheFile = $cacheDir . DIRECTORY_SEPARATOR . 'cover_' . $id . '_' . $ver . '.cache';

function skaju_output_cover(string $mime, string $data, bool $immutable): void
{
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . strlen($data));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: ' . ($immutable
        ? 'public, max-age=31536000, immutable'
        : 'public, max-age=3600'));
    echo $data;
}

// Cache hit: tidak perlu koneksi ke database.
if ($useCache && is_file($cacheFile)) {
    $raw = @file_get_contents($cacheFile);
    if ($raw !== false) {
        $pos = strpos($raw, "\n");
        if ($pos !== false) {
            $mime = substr($raw, 0, $pos);
            $data = substr($raw, $pos + 1);
            if (in_array($mime, $allowed, true)) {
                skaju_output_cover($mime, $data, true);
                exit;
            }
        }
    }
}

require_once __DIR__ . '/koneksi.php';

$stmt = $conn->prepare("SELECT cover_data, cover_mime FROM buku WHERE BukuID = ? LIMIT 1");
if (!$stmt) {
    http_response_code(500);
    exit;
}

$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->bind_result($data, $mime);
$found = $stmt->fetch();
$stmt->close();

if (!$found || $data === null || $data === '') {
    http_response_code(404);
    exit;
}

$mime = strtolower((string)$mime);
if (!in_array($mime, $allowed, true)) {
    http_response_code(404);
    exit;
}

if ($useCache) {
    if (!is_dir($cacheDir)) {
        @mkdir($cacheDir, 0775, true);
    }
    if (is_dir($cacheDir)) {
        $tmpFile = $cacheFile . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmpFile, $mime . "\n" . $data, LOCK_EX) !== false) {
            if (is_file($cacheFile)) {
                @unlink($cacheFile);
            }
            if (!@rename($tmpFile, $cacheFile)) {
                @unlink($tmpFile);
            }
        }

        // Hapus cache versi lama untuk buku ini.
        foreach (glob($cacheDir . DIRECTORY_SEPARATOR . 'cover_' . $id . '_*.cache') ?: [] as $old) {
            if ($old !== $cacheFile) {
                @unlink($old);
            }
        }
    }
}

skaju_output_cover($mime, $data, $useCache);
