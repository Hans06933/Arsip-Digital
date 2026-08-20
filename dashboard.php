<?php
include 'auth.php';
include 'config/koneksi.php';
include 'ui/header.php';
include 'ui/navbar.php';

$totalArsip = 0;
$totalKategori = 0;
$totalUkuran = 0;

$arsipQuery = mysqli_query($conn, "SELECT COUNT(*) AS total, COALESCE(SUM(ukuran),0) AS ukuran FROM arsip");
if ($arsipQuery) {
    $arsipStats = mysqli_fetch_assoc($arsipQuery);
    $totalArsip = (int) $arsipStats['total'];
    $totalUkuran = (float) $arsipStats['ukuran'];
}

$kategoriQuery = mysqli_query($conn, "SELECT COUNT(*) AS total FROM kategori");
if ($kategoriQuery) {
    $kategoriStats = mysqli_fetch_assoc($kategoriQuery);
    $totalKategori = (int) $kategoriStats['total'];
}

$ukuranLabel = $totalUkuran >= 1048576
    ? round($totalUkuran / 1048576, 2) . ' MB'
    : round($totalUkuran / 1024, 2) . ' KB';
?>

<main class="container-fluid app-shell">

<div class="row g-4">

<div class="col-md-2">

<?php include 'ui/sidebar.php'; ?>

</div>

<div class="col-md-10">

<div class="page-heading">
<div>
<p class="eyebrow">MI Al-Karomah</p>
<h1>Ruang Arsip Guru</h1>
</div>
<a href="arsip_tambah.php" class="btn btn-primary">
<i class="bi bi-cloud-arrow-up"></i>
Tambah Arsip
</a>
</div>

<div class="row g-3">

<div class="col-md-4">
<div class="stat-card accent-blue">
<div>
<span>Total Arsip</span>
<strong><?= $totalArsip ?></strong>
</div>
<i class="bi bi-files"></i>
</div>
</div>

<div class="col-md-4">
<div class="stat-card accent-green">
<div>
<span>Kategori</span>
<strong><?= $totalKategori ?></strong>
</div>
<i class="bi bi-tags"></i>
</div>
</div>

<div class="col-md-4">
<div class="stat-card accent-orange">
<div>
<span>Total Ukuran</span>
<strong><?= $ukuranLabel ?></strong>
</div>
<i class="bi bi-shield-lock"></i>
</div>
</div>

</div>

<div class="content-card mt-4">

<div class="content-card-header">

<div>
<p class="eyebrow">Dokumen Terlindungi</p>
<h2>Selamat datang, Guru</h2>
</div>

<span class="badge rounded-pill text-bg-primary">Aktif</span>

</div>

<p>
Simpan dan kelola dokumen MI Al-Karomah dengan lebih teratur. Setiap arsip
diamankan menggunakan AES-128 dan siap diakses saat dibutuhkan.
</p>

</div>

</div>

</div>

</div>

</main>

<?php include 'ui/footer.php'; ?>
