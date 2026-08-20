<?php

include "auth.php";
include "config/koneksi.php";
include "functions/arsip_helpers.php";

$id = (int) ($_GET['id'] ?? 0);

$data=mysqli_fetch_assoc(

mysqli_query($conn,"
SELECT * FROM arsip
WHERE id=$id
")

);

if ($data && arsip_is_encrypted($data)) {
    header("Location: arsip.php?error=locked");
    exit;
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
<p class="eyebrow">Perbarui Metadata</p>
<h1>Edit Arsip</h1>
</div>
<a href="arsip.php" class="btn btn-outline-secondary">
<i class="bi bi-arrow-left"></i>
Kembali
</a>
</div>

<div class="content-card">

<?php if (!$data) { ?>
<div class="empty-state">
<i class="bi bi-exclamation-circle"></i>
<strong>Arsip tidak ditemukan</strong>
<span>Data yang ingin diedit sudah tidak tersedia.</span>
</div>
<?php } else { ?>

<form
action="actions/arsip_update.php"
method="POST">

<input
type="hidden"
name="id"
value="<?= $data['id']?>">

<div class="mb-3">

<label>Nama File</label>

<input

type="text"

name="nama_asli"

class="form-control"

value="<?= htmlspecialchars($data['nama_asli']) ?>"

required>

</div>

<div class="mb-3">

<label>Kategori</label>

<select
name="id_kategori"
class="form-select">

<?php

$q=mysqli_query($conn,"SELECT * FROM kategori ORDER BY nama_kategori");

while($k=mysqli_fetch_assoc($q)){

?>

<option

value="<?= $k['id']?>"

<?=($k['id']==$data['id_kategori'])?"selected":"";?>>

<?= htmlspecialchars($k['nama_kategori']) ?>

</option>

<?php } ?>

</select>

</div>

<button class="btn btn-primary">

<i class="bi bi-save"></i>
Update

</button>
<a href="arsip.php" class="btn btn-outline-secondary">Batal</a>

</form>

<?php } ?>

</div>

</div>

</div>

</div>

</main>

<?php include "ui/footer.php"; ?>
