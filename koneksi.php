<?php
$host = "gateway01.ap-southeast-1.prod.aws.tidbcloud.com";
$port = 4000;
$user = "2qa6fLnRpEyyzwm.root";
$pass = "HhYbmnQmb5QiTzjv";
$db   = "perpustakaan";

$conn = mysqli_init();
$conn->ssl_set(null, null, __DIR__ . "/isrgrootx1.pem", null, null);
$conn->real_connect($host, $user, $pass, $db, $port);
if ($conn->connect_error) die("Gagal: " . $conn->connect_error);
$conn->set_charset("utf8mb4");



