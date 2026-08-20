<?php

include "auth.php";
include "config/koneksi.php";
include "functions/arsip_helpers.php";

include 'ui/header.php';
include 'ui/navbar.php';

$successMessages = [
    'dekripsi' => 'Arsip berhasil didekripsi. Statusnya sekarang Normal.',
    'enkripsi' => 'Arsip berhasil dienkripsi. Statusnya sekarang Encrypted.',
    'sudah_encrypted' => 'Arsip ini sudah dalam status terenkripsi.',
    'sudah_plain' => 'Arsip ini sudah dalam status normal.'
];

$errorMessages = [
    'file' => 'File arsip tidak ditemukan atau gagal ditulis.',
    'notfound' => 'Data arsip tidak ditemukan.',
    'decrypt' => 'File gagal didekripsi. Key tidak cocok, file rusak, atau file sudah pernah tertimpa hasil dekripsi yang salah.',
    'locked' => 'Arsip masih terenkripsi. Dekripsi dengan key yang benar terlebih dahulu sebelum mengedit atau menghapusnya.'
];

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';
$search = trim($_GET['search'] ?? '');
$hasPengujian = arsip_ensure_pengujian_columns($conn);
?>

<main class="container-fluid app-shell">

<div class="row g-4">

<div class="col-md-2">

<?php include "ui/sidebar.php"; ?>

</div>

<div class="col-md-10">

<div class="page-heading">
<div>
<p class="eyebrow">Manajemen Dokumen</p>
<h1>Data Arsip</h1>
</div>
<a href="arsip_tambah.php" class="btn btn-primary">
<i class="bi bi-plus-circle"></i>
Tambah Arsip
</a>
</div>

<div class="content-card">

<?php if (isset($successMessages[$success])) { ?>
<div class="alert alert-success d-flex align-items-center gap-2">
<i class="bi bi-check-circle"></i>
<span><?= $successMessages[$success] ?></span>
</div>
<?php } ?>

<?php if (isset($errorMessages[$error])) { ?>
<div class="alert alert-danger d-flex align-items-center gap-2">
<i class="bi bi-exclamation-triangle"></i>
<span><?= $errorMessages[$error] ?></span>
</div>
<?php } ?>

<form method="GET" action="arsip.php" class="row g-2 align-items-center mb-4">
<div class="col-md-6 col-lg-5">
<label for="search" class="visually-hidden">Cari nama file</label>
<div class="input-group">
<span class="input-group-text"><i class="bi bi-search"></i></span>
<input
id="search"
type="search"
name="search"
class="form-control"
value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
placeholder="Cari berdasarkan nama file..."
autocomplete="off">
</div>
</div>
<div class="col-auto">
<button type="submit" class="btn btn-outline-primary">Cari</button>
<?php if ($search !== '') { ?>
<a href="arsip.php" class="btn btn-outline-secondary">Reset</a>
<?php } ?>
</div>
</form>

<div class="table-responsive">
<table class="table table-hover align-middle archive-table">

<thead>

<tr>

<th>No</th>
<th>Nama File</th>
<th>Kategori</th>
<th>Ukuran</th>
<th>Status</th>
<?php if ($hasPengujian) { ?>
<th>Pengujian</th>
<?php } ?>
<th>Tanggal</th>
<th>Aksi</th>

</tr>

</thead>

<tbody>

<?php

$no=1;

$sql = "
SELECT arsip.*, kategori.nama_kategori
FROM arsip
JOIN kategori ON arsip.id_kategori = kategori.id
";

if ($search !== '') {
    $sql .= " WHERE arsip.nama_asli LIKE ?";
}

$sql .= " ORDER BY arsip.id DESC";
$stmt = mysqli_prepare($conn, $sql);

if ($search !== '') {
    $searchTerm = '%' . $search . '%';
    mysqli_stmt_bind_param($stmt, 's', $searchTerm);
}

mysqli_stmt_execute($stmt);
$query = mysqli_stmt_get_result($stmt);

if ($query && mysqli_num_rows($query) > 0) {
while($d=mysqli_fetch_assoc($query)){

$isEncrypted = arsip_is_encrypted($d);
$previewMode = $isEncrypted ? 'cipher' : 'plain';
$previewLabel = $isEncrypted ? 'Preview Ciphertext' : 'Preview Plaintext';
$previewIcon = $isEncrypted ? 'bi-braces' : 'bi-eye';
$actionUrl = $isEncrypted ? 'arsip_dekripsi.php' : 'arsip_enkripsi.php';
$actionLabel = $isEncrypted ? 'Dekripsi' : 'Enkripsi';
$actionIcon = $isEncrypted ? 'bi-unlock' : 'bi-lock-fill';

?>

<tr>

<td><?= $no++ ?></td>

<td>
<div class="file-cell">
<i class="bi bi-file-earmark-lock"></i>
<span><?= htmlspecialchars($d['nama_asli']) ?></span>
</div>
</td>

<td><span class="category-pill"><?= htmlspecialchars($d['nama_kategori']) ?></span></td>

<td><?= round($d['ukuran']/1024,2) ?> KB</td>

<td>
<?php if ($isEncrypted) { ?>
<span class="status-pill encrypted"><i class="bi bi-lock-fill"></i> Encrypted</span>
<?php } else { ?>
<span class="status-pill plain"><i class="bi bi-unlock"></i> Normal</span>
<?php } ?>
</td>

<?php if ($hasPengujian) { ?>
<td>
<small class="text-muted d-block">Asli: <?= arsip_format_bytes($d['ukuran'] ?? null) ?></small>
<small class="text-muted d-block">Encrypt: <?= arsip_format_bytes($d['ukuran_enkripsi'] ?? null) ?> / <?= arsip_format_ms($d['waktu_enkripsi_ms'] ?? null) ?></small>
<small class="text-muted d-block">Decrypt: <?= arsip_format_ms($d['waktu_dekripsi_ms'] ?? null) ?></small>
</td>
<?php } ?>

<td><?= htmlspecialchars($d['created_at'] ?? '-') ?></td>

<td class="table-actions">

<a
href="arsip_preview.php?id=<?= $d['id']?>&mode=<?= $previewMode ?>"
class="btn btn-outline-primary btn-sm">

<i class="bi <?= $previewIcon ?>"></i>
<?= $previewLabel ?>

</a>

<a
href="<?= $actionUrl ?>?id=<?= $d['id']?>"
class="btn btn-outline-secondary btn-sm">

<i class="bi <?= $actionIcon ?>"></i>
<?= $actionLabel ?>

</a>

<?php if ($isEncrypted) { ?>
<button type="button" class="btn btn-outline-warning btn-sm" disabled title="Dekripsi arsip terlebih dahulu untuk mengeditnya.">
<i class="bi bi-lock-fill"></i>
Edit terkunci
</button>

<button type="button" class="btn btn-outline-danger btn-sm" disabled title="Dekripsi arsip terlebih dahulu untuk menghapusnya.">
<i class="bi bi-lock-fill"></i>
Hapus terkunci
</button>
<?php } else { ?>
<a
href="arsip_edit.php?id=<?= $d['id']?>"
class="btn btn-outline-warning btn-sm">

<i class="bi bi-pencil-square"></i>
Edit

</a>

<a
href="actions/arsip_hapus.php?id=<?= $d['id']?>"
class="btn btn-outline-danger btn-sm"
onclick="return confirm('Hapus data?')">

<i class="bi bi-trash"></i>
Hapus

</a>
<?php } ?>

</td>

</tr>

<?php } ?>
<?php } else { ?>

<tr>
<td colspan="<?= $hasPengujian ? 8 : 7 ?>" class="empty-state">
<i class="bi bi-folder2-open"></i>
<strong><?= $search !== '' ? 'Arsip tidak ditemukan' : 'Belum ada arsip' ?></strong>
<span><?= $search !== '' ? 'Tidak ada nama file yang cocok dengan pencarian Anda.' : 'Tambahkan dokumen pertama untuk mulai mengelola arsip sekolah.' ?></span>
</td>
</tr>

<?php } ?>

</tbody>

</table>
</div>

</div>

</div>

</div>

</div>

</main>

<?php include "ui/footer.php"; ?>
