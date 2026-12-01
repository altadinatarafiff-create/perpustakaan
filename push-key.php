<?php
// ============================================================
// Kunci publik VAPID untuk browser
// File: push-key.php
//
// Kunci publik memang boleh diketahui browser. Kunci privat tetap
// hanya ada di push-config.php di server.
// ============================================================

require_once __DIR__ . '/push-config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

echo json_encode(['key' => VAPID_PUBLIC_KEY]);
