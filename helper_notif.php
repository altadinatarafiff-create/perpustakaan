<?php
function kirimNotifikasi($conn, $userId, $judul, $pesan, $tipe = 'info') {
    $stmt = $conn->prepare("INSERT INTO notifikasi (UserID, judul, pesan, tipe) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("isss", $userId, $judul, $pesan, $tipe);
        $stmt->execute();
        $stmt->close();
    }
}
?>