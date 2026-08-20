<?php
include "auth.php";
include "config/koneksi.php";
include "functions/arsip_helpers.php";

$id = (int) ($_GET['id'] ?? 0);
$mode = $_GET['mode'] ?? 'cipher';
$hasPengujian = arsip_ensure_pengujian_columns($conn);

$stmt = mysqli_prepare($conn, "SELECT arsip.*, kategori.nama_kategori
FROM arsip
JOIN kategori ON arsip.id_kategori=kategori.id
WHERE arsip.id=?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

$title = $mode === 'plain' ? 'Preview Plaintext' : 'Preview Ciphertext';
$preview = '';
$error = '';
$mime = '';

if (!$data) {
    $error = 'Arsip tidak ditemukan.';
} else {
    $filePath = arsip_resolve_file_path($data);

    if ($filePath === '') {
        $error = 'File arsip tidak ditemukan di folder upload.';
    } else {
        if ($mode === 'plain') {
            [$raw, $error] = arsip_plain_content_from_row($data);
            if ($raw !== false) {
                $mime = arsip_detect_mime($raw, $data['nama_asli'] ?? '');
            }
        } else {
            $raw = file_get_contents($filePath);
        }

        if ($error === '' && $raw !== false) {
            $preview = $mode === 'cipher'
                ? htmlspecialchars(chunk_split(base64_encode(substr($raw, 0, 4096)), 96), ENT_QUOTES, 'UTF-8')
                : arsip_preview_text($raw);
        }
    }
}

include "ui/header.php";
include "ui/navbar.php";
?>

<main class="container-fluid app-shell">
<div class="row g-4">
<div class="col-md-2">
<?php include "ui/sidebar.php"; ?>
</div>

<div class="col-md-10">
<div class="page-heading">
<div>
<p class="eyebrow"><?= htmlspecialchars($data['nama_kategori'] ?? 'Arsip') ?></p>
<h1><?= $title ?></h1>
</div>
<div class="preview-actions">
<a href="arsip.php" class="btn btn-outline-secondary">
<i class="bi bi-arrow-left"></i>
Kembali
</a>
<?php if ($data) { ?>
<a href="endpoints/arsip_file.php?id=<?= (int) $data['id'] ?>&download=1" class="btn btn-primary">
<i class="bi bi-download"></i>
Download Plaintext
</a>
<?php } ?>
</div>
</div>

<div class="content-card">
<?php if ($error !== '') { ?>
<div class="empty-state">
<i class="bi bi-exclamation-circle"></i>
<strong>Preview gagal</strong>
<span><?= htmlspecialchars($error) ?></span>
</div>
<?php } else { ?>
<div class="preview-meta">
<span><strong>File:</strong> <?= htmlspecialchars($data['nama_asli']) ?></span>
<span><strong>Status:</strong> <?= arsip_is_encrypted($data) ? 'Encrypted' : 'Normal' ?></span>
<?php if ($hasPengujian) { ?>
<span><strong>Ukuran Asli:</strong> <?= arsip_format_bytes($data['ukuran'] ?? null) ?></span>
<span><strong>Ukuran Enkripsi:</strong> <?= arsip_format_bytes($data['ukuran_enkripsi'] ?? null) ?></span>
<span><strong>Waktu Enkripsi:</strong> <?= arsip_format_ms($data['waktu_enkripsi_ms'] ?? null) ?></span>
<span><strong>Waktu Dekripsi:</strong> <?= arsip_format_ms($data['waktu_dekripsi_ms'] ?? null) ?></span>
<?php } ?>
</div>
<?php if ($mode === 'plain' && in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)) { ?>
<iframe class="file-frame" src="endpoints/arsip_file.php?id=<?= (int) $data['id'] ?>"></iframe>
<?php } elseif ($mode === 'plain' && $mime !== 'application/octet-stream') { ?>
<div class="empty-state compact">
<i class="bi bi-file-earmark-arrow-down"></i>
<strong>Preview inline belum didukung untuk tipe file ini</strong>
<span>Gunakan tombol Download Plaintext untuk membuka file aslinya.</span>
</div>
<?php } else { ?>
<pre class="preview-box"><?= $preview ?></pre>
<?php } ?>
<?php } ?>
</div>
</div>
</div>
</main>

<?php include "ui/footer.php"; ?>
