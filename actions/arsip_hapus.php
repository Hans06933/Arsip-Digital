<?php

include "../auth.php";
include "../config/koneksi.php";
include "../functions/arsip_helpers.php";

$id=(int) ($_GET['id'] ?? 0);

$select = mysqli_prepare($conn, "SELECT nama_server, status_enkripsi FROM arsip WHERE id=?");
mysqli_stmt_bind_param($select, 'i', $id);
mysqli_stmt_execute($select);
$result = mysqli_stmt_get_result($select);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    header("Location: ../arsip.php?error=notfound");
    exit;
}

if (arsip_is_encrypted($data)) {
    header("Location: ../arsip.php?error=locked");
    exit;
}

$stmt = mysqli_prepare($conn, "

DELETE FROM arsip

WHERE id=?

");

mysqli_stmt_bind_param($stmt, 'i', $id);
if (mysqli_stmt_execute($stmt) && $data) {
    $filePath = arsip_resolve_file_path($data);
    if ($filePath !== '') {
        @unlink($filePath);
    }
}

header("Location: ../arsip.php");
exit;
