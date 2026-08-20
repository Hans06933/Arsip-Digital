<?php
include "../auth.php";
include "../config/koneksi.php";

$nama = trim($_POST['nama_kategori'] ?? '');

if ($nama !== '') {
    $stmt = mysqli_prepare($conn, "INSERT INTO kategori (nama_kategori) VALUES (?)");
    mysqli_stmt_bind_param($stmt, 's', $nama);
    mysqli_stmt_execute($stmt);
}

header("Location: ../kategori.php");
exit;
