<?php
include "auth.php";
include "config/koneksi.php";
include "ui/header.php";
include "ui/navbar.php";

$kategori = mysqli_query($conn, "SELECT kategori.*, COUNT(arsip.id) AS total_arsip
FROM kategori
LEFT JOIN arsip ON arsip.id_kategori = kategori.id
GROUP BY kategori.id
ORDER BY kategori.nama_kategori");
?>

<main class="container-fluid app-shell">
<div class="row g-4">
<div class="col-md-2">
<?php include "ui/sidebar.php"; ?>
</div>

<div class="col-md-10">
<div class="page-heading">
<div>
<p class="eyebrow">Klasifikasi Dokumen</p>
<h1>Kategori</h1>
</div>
</div>

<div class="row g-4">
<div class="col-lg-4">
<div class="content-card">
<div class="content-card-header">
<div>
<p class="eyebrow">Baru</p>
<h2>Tambah Kategori</h2>
</div>
</div>

<form action="actions/kategori_simpan.php" method="POST">
<div class="mb-3">
<label class="form-label">Nama Kategori</label>
<input type="text" name="nama_kategori" class="form-control" required>
</div>
<button class="btn btn-primary" type="submit">
<i class="bi bi-plus-circle"></i>
Simpan
</button>
</form>
</div>
</div>

<div class="col-lg-8">
<div class="content-card">
<div class="table-responsive">
<table class="table table-hover align-middle archive-table">
<thead>
<tr>
<th>No</th>
<th>Nama Kategori</th>
<th>Total Arsip</th>
<th>Aksi</th>
</tr>
</thead>
<tbody>
<?php if ($kategori && mysqli_num_rows($kategori) > 0) { ?>
<?php $no = 1; while ($row = mysqli_fetch_assoc($kategori)) { ?>
<tr>
<td><?= $no++ ?></td>
<td><span class="category-pill"><?= htmlspecialchars($row['nama_kategori']) ?></span></td>
<td><?= (int) $row['total_arsip'] ?></td>
<td class="table-actions">
<a href="actions/kategori_hapus.php?id=<?= $row['id'] ?>"
class="btn btn-outline-danger btn-sm"
onclick="return confirm('Hapus kategori? Pastikan tidak ada arsip yang masih memakai kategori ini.')">
<i class="bi bi-trash"></i>
Hapus
</a>
</td>
</tr>
<?php } ?>
<?php } else { ?>
<tr>
<td colspan="4" class="empty-state">
<i class="bi bi-tags"></i>
<strong>Belum ada kategori</strong>
<span>Buat kategori untuk merapikan arsip berdasarkan jenis dokumen.</span>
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
</div>
</main>

<?php include "ui/footer.php"; ?>
