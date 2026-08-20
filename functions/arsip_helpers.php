<?php
require_once __DIR__ . "/arsip_crypto.php";

function arsip_upload_dir()
{
    return __DIR__ . "/../uploads/arsip";
}

function arsip_ensure_pengujian_columns($conn)
{
    static $available = null;

    if ($available !== null) {
        return $available;
    }

    $columns = [
        'ukuran_enkripsi' => "ALTER TABLE arsip ADD ukuran_enkripsi INT NULL AFTER ukuran",
        'waktu_enkripsi_ms' => "ALTER TABLE arsip ADD waktu_enkripsi_ms DECIMAL(10,3) NULL AFTER ukuran_enkripsi",
        'waktu_dekripsi_ms' => "ALTER TABLE arsip ADD waktu_dekripsi_ms DECIMAL(10,3) NULL AFTER waktu_enkripsi_ms",
    ];

    foreach ($columns as $column => $alterSql) {
        $check = mysqli_query($conn, "SHOW COLUMNS FROM arsip LIKE '$column'");
        if (!$check) {
            $available = false;
            return false;
        }

        if (mysqli_num_rows($check) === 0 && !mysqli_query($conn, $alterSql)) {
            $available = false;
            return false;
        }
    }

    $available = true;
    return true;
}

function arsip_format_bytes($bytes)
{
    if ($bytes === null || $bytes === '') {
        return '-';
    }

    $bytes = (int) $bytes;
    return round($bytes / 1024, 2) . ' KB';
}

function arsip_format_ms($ms)
{
    if ($ms === null || $ms === '') {
        return '-';
    }

    return number_format((float) $ms, 3, ',', '.') . ' ms';
}

function arsip_resolve_file_path($row)
{
    if (empty($row['nama_server'])) {
        return '';
    }

    $path = arsip_upload_dir() . "/" . basename($row['nama_server']);
    return is_file($path) ? $path : '';
}

function arsip_detect_mime_from_content($content, $fileName = '')
{
    if (str_starts_with($content, '%PDF')) {
        return 'application/pdf';
    }

    if (str_starts_with($content, "\xFF\xD8\xFF")) {
        return 'image/jpeg';
    }

    if (str_starts_with($content, "\x89PNG\r\n\x1A\n")) {
        return 'image/png';
    }

    if (str_starts_with($content, 'PK')) {
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        if ($extension === 'docx') {
            return 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
        }
        if ($extension === 'xlsx') {
            return 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        }
        if ($extension === 'pptx') {
            return 'application/vnd.openxmlformats-officedocument.presentationml.presentation';
        }
        return 'application/zip';
    }

    if (str_starts_with($content, "\xD0\xCF\x11\xE0")) {
        return 'application/vnd.ms-office';
    }

    return '';
}

function arsip_detect_mime($content, $fileName = '')
{
    $contentMime = arsip_detect_mime_from_content($content, $fileName);
    if ($contentMime !== '') {
        return $contentMime;
    }

    $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    if ($extension === 'pdf') {
        return 'application/pdf';
    }
    if (in_array($extension, ['jpg', 'jpeg'], true)) {
        return 'image/jpeg';
    }
    if ($extension === 'png') {
        return 'image/png';
    }

    return 'application/octet-stream';
}

function arsip_content_looks_plain($content, $fileName = '')
{
    $mime = arsip_detect_mime_from_content($content, $fileName);
    if ($mime !== '') {
        return true;
    }

    $sample = substr($content, 0, 1024);
    return function_exists('mb_check_encoding') && mb_check_encoding($sample, 'UTF-8');
}

function arsip_content_matches_file_type($content, $fileName)
{
    $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $mime = arsip_detect_mime_from_content($content, $fileName);

    if ($extension === 'pdf') {
        return $mime === 'application/pdf';
    }

    if (in_array($extension, ['jpg', 'jpeg'], true)) {
        return $mime === 'image/jpeg';
    }

    if ($extension === 'png') {
        return $mime === 'image/png';
    }

    if (in_array($extension, ['docx', 'xlsx', 'pptx'], true)) {
        return str_starts_with($content, 'PK');
    }

    if (in_array($extension, ['doc', 'xls', 'ppt'], true)) {
        return str_starts_with($content, "\xD0\xCF\x11\xE0");
    }

    return arsip_content_looks_plain($content, $fileName);
}

function arsip_decrypt_content_for_file($encryptedContent, $fileName, $key)
{
    $plain = arsip_decrypt_content($encryptedContent, $key);
    if ($plain === false) {
        return false;
    }

    if (!arsip_content_matches_file_type($plain, $fileName)) {
        return false;
    }

    return $plain;
}

function arsip_plain_content_from_row($row, $key = null)
{
    $filePath = arsip_resolve_file_path($row);
    if ($filePath === '') {
        return [false, 'File arsip tidak ditemukan di folder upload.'];
    }

    $raw = file_get_contents($filePath);
    if ($raw === false) {
        return [false, 'File arsip gagal dibaca.'];
    }

    $fileName = $row['nama_asli'] ?? basename($filePath);
    if (!arsip_is_encrypted($row) || arsip_content_looks_plain($raw, $fileName)) {
        return [$raw, ''];
    }

    if ($key === null || $key === '') {
        return [false, 'Masukkan key dekripsi terlebih dahulu.'];
    }

    $plain = arsip_decrypt_content_for_file($raw, $fileName, $key);
    if ($plain === false) {
        return [false, 'File gagal didekripsi. Key AES tidak cocok atau file rusak.'];
    }

    return [$plain, ''];
}

function arsip_is_encrypted($row)
{
    return ($row['status_enkripsi'] ?? '') === 'encrypted';
}

function arsip_preview_text($content)
{
    $sample = substr($content, 0, 4096);

    if (function_exists('mb_check_encoding') && !mb_check_encoding($sample, 'UTF-8')) {
        $sample = base64_encode($sample);
    }

    return htmlspecialchars($sample, ENT_QUOTES, 'UTF-8');
}
