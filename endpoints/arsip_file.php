<?php
include "../auth.php";
include "../config/koneksi.php";
include "../functions/arsip_helpers.php";

$id = (int) ($_GET['id'] ?? 0);
$download = ($_GET['download'] ?? '') === '1';

$stmt = mysqli_prepare($conn, "SELECT * FROM arsip WHERE id=?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    http_response_code(404);
    echo "Arsip tidak ditemukan.";
    exit;
}

if (arsip_is_encrypted($data)) {
    http_response_code(403);
    echo "File masih terenkripsi. Dekripsi dengan key terlebih dahulu.";
    exit;
}

[$content, $error] = arsip_plain_content_from_row($data);

if ($content === false) {
    http_response_code(404);
    echo $error;
    exit;
}

$fileName = $data['nama_asli'] ?: 'arsip';
$mime = arsip_detect_mime($content, $fileName);
$disposition = $download ? 'attachment' : 'inline';

header('Content-Type: ' . $mime);
header('Content-Disposition: ' . $disposition . '; filename="' . basename($fileName) . '"');
header('Content-Length: ' . strlen($content));
echo $content;
exit;
