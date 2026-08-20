<?php

include "../auth.php";
include "../config/koneksi.php";
include "../functions/arsip_helpers.php";

$id=(int) ($_POST['id'] ?? 0);
$id_kategori=(int) $_POST['id_kategori'];
$nama=$_POST['nama_asli'];

$check = mysqli_prepare($conn, "SELECT status_enkripsi FROM arsip WHERE id=?");
mysqli_stmt_bind_param($check, 'i', $id);
mysqli_stmt_execute($check);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($check));

if (!$data) {
    header("Location: ../arsip.php?error=notfound");
    exit;
}

if (arsip_is_encrypted($data)) {
    header("Location: ../arsip.php?error=locked");
    exit;
}

$stmt = mysqli_prepare($conn, "

UPDATE arsip

SET

nama_asli=?,

id_kategori=?

WHERE id=?

");

mysqli_stmt_bind_param($stmt, 'sii', $nama, $id_kategori, $id);
mysqli_stmt_execute($stmt);

header("Location: ../arsip.php");
exit;
