<?php
include "auth.php";
include "config/koneksi.php";
include "functions/arsip_helpers.php";

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$error = '';

$stmt = mysqli_prepare($conn, "SELECT * FROM arsip WHERE id=?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    header("Location: arsip.php?error=notfound");
    exit;
}

if (!arsip_is_encrypted($data)) {
    header("Location: arsip.php?success=sudah_plain");
    exit;
}

$filePath = arsip_resolve_file_path($data);
if ($filePath === '') {
    header("Location: arsip.php?error=file");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $key = $_POST['aes_key'] ?? '';

    if (strlen($key) !== 16) {
        $error = 'Key AES-128 harus tepat 16 karakter.';
    } else {
        $raw = file_get_contents($filePath);

        if ($raw === false) {
            header("Location: arsip.php?error=file");
            exit;
        }

        if (arsip_content_looks_plain($raw, $data['nama_asli'] ?? '')) {
            $repair = mysqli_prepare($conn, "UPDATE arsip SET status_enkripsi='normal' WHERE id=?");
            mysqli_stmt_bind_param($repair, 'i', $id);
            mysqli_stmt_execute($repair);

            header("Location: arsip.php?success=sudah_plain");
            exit;
        }

        $decryptionStart = microtime(true);
        $plain = arsip_decrypt_content_for_file($raw, $data['nama_asli'] ?? '', $key);
        $waktuDekripsiMs = (microtime(true) - $decryptionStart) * 1000;

        if ($plain === false) {
            $error = 'Dekripsi gagal. Key salah atau file terenkripsi sudah rusak.';
        } elseif (file_put_contents($filePath, $plain) === false) {
            header("Location: arsip.php?error=file");
            exit;
        } else {
            if (arsip_ensure_pengujian_columns($conn)) {
                $ukuran = strlen($plain);
                $ukuranEnkripsi = strlen($raw);
                $update = mysqli_prepare($conn, "UPDATE arsip SET status_enkripsi='normal', ukuran=?, ukuran_enkripsi=?, waktu_dekripsi_ms=? WHERE id=?");
                mysqli_stmt_bind_param($update, 'iidi', $ukuran, $ukuranEnkripsi, $waktuDekripsiMs, $id);
            } else {
                $update = mysqli_prepare($conn, "UPDATE arsip SET status_enkripsi='normal' WHERE id=?");
                mysqli_stmt_bind_param($update, 'i', $id);
            }
            mysqli_stmt_execute($update);

            header("Location: arsip.php?success=dekripsi");
            exit;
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
<p class="eyebrow">Key Manual</p>
<h1>Dekripsi Arsip</h1>
</div>
<a href="arsip.php" class="btn btn-outline-secondary">
<i class="bi bi-arrow-left"></i>
Kembali
</a>
</div>

<div class="content-card key-card">
<?php if ($error !== '') { ?>
<div class="alert alert-danger d-flex align-items-center gap-2">
<i class="bi bi-exclamation-triangle"></i>
<span><?= htmlspecialchars($error) ?></span>
</div>
<?php } ?>

<div class="preview-meta">
<span><strong>File:</strong> <?= htmlspecialchars($data['nama_asli'] ?? '-') ?></span>
<span><strong>Status:</strong> Encrypted</span>
</div>

<form method="POST" action="arsip_dekripsi.php">
<input type="hidden" name="id" value="<?= (int) $data['id'] ?>">

<div class="mb-3">
<label class="form-label">Key AES-128</label>
<input
type="password"
name="aes_key"
class="form-control"
maxlength="16"
minlength="16"
required
autocomplete="off"
placeholder="16 karakter">
<small class="text-muted">Masukkan key yang sama dengan key saat file dienkripsi.</small>
</div>

<button type="submit" class="btn btn-primary">
<i class="bi bi-unlock"></i>
Dekripsi Sekarang
</button>
<a href="arsip.php" class="btn btn-outline-secondary">Batal</a>
</form>
</div>
</div>
</div>
</main>

<?php include "ui/footer.php"; ?>
