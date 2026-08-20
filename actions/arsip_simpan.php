<?php

include "../auth.php";
include "../config/koneksi.php";
include "../functions/arsip_helpers.php";

$id_kategori = (int) $_POST['id_kategori'];
$aes_key = $_POST['aes_key'] ?? '';
$allowedExtensions = ['pdf','doc','docx','xls','xlsx','ppt','pptx','jpg','jpeg','png'];

if (strlen($aes_key) !== 16) {
    header("Location: ../arsip_tambah.php?error=key");
    exit;
}

if (empty($_FILES['file']['name']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    header("Location: ../arsip_tambah.php?error=upload");
    exit;
}

$nama_asli = basename($_FILES['file']['name']);
$ukuran = (int) $_FILES['file']['size'];
$extension = strtolower(pathinfo($nama_asli, PATHINFO_EXTENSION));

if (!in_array($extension, $allowedExtensions, true)) {
    header("Location: ../arsip_tambah.php?error=format");
    exit;
}

$uploadDir = arsip_upload_dir();
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0777, true)) {
        header("Location: ../arsip_tambah.php?error=folder");
        exit;
    }
}

if (!is_writable($uploadDir)) {
    @chmod($uploadDir, 0777);
}

if (!is_writable($uploadDir)) {
    header("Location: ../arsip_tambah.php?error=permission");
    exit;
}

$nama_server = date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
$plainContent = file_get_contents($_FILES['file']['tmp_name']);
$encryptionStart = microtime(true);
$encryptedContent = arsip_encrypt_content($plainContent, $aes_key);
$waktuEnkripsiMs = (microtime(true) - $encryptionStart) * 1000;

if ($plainContent === false || $encryptedContent === false) {
    header("Location: ../arsip_tambah.php?error=simpan");
    exit;
}

$ukuranEnkripsi = strlen($encryptedContent);

$tujuan = $uploadDir . "/" . $nama_server;

if (file_put_contents($tujuan, $encryptedContent) === false) {
    header("Location: ../arsip_tambah.php?error=simpan");
    exit;
}

$hasPengujian = arsip_ensure_pengujian_columns($conn);

if ($hasPengujian) {
    $sql = "INSERT INTO arsip (id_kategori, nama_asli, nama_server, ekstensi, ukuran, ukuran_enkripsi, waktu_enkripsi_ms, status_enkripsi) VALUES (?, ?, ?, ?, ?, ?, ?, 'encrypted')";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'isssiid', $id_kategori, $nama_asli, $nama_server, $extension, $ukuran, $ukuranEnkripsi, $waktuEnkripsiMs);
} else {
    $sql = "INSERT INTO arsip (id_kategori, nama_asli, nama_server, ekstensi, ukuran, status_enkripsi) VALUES (?, ?, ?, ?, ?, 'encrypted')";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'isssi', $id_kategori, $nama_asli, $nama_server, $extension, $ukuran);
}
if (!mysqli_stmt_execute($stmt)) {
    @unlink($tujuan);
    header("Location: ../arsip_tambah.php?error=database");
    exit;
}

header("Location: ../arsip.php");
exit;
