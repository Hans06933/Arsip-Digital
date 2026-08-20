<?php $currentPage = basename($_SERVER['PHP_SELF']); ?>

<div class="app-sidebar">

<a href="dashboard.php"
class="sidebar-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">

<i class="bi bi-speedometer2"></i>
Dashboard

</a>

<a href="arsip.php"
class="sidebar-link <?= in_array($currentPage, ['arsip.php','arsip_tambah.php','arsip_edit.php']) ? 'active' : '' ?>">

<i class="bi bi-folder2-open"></i>
Data Arsip

</a>

<a href="kategori.php"
class="sidebar-link <?= $currentPage === 'kategori.php' ? 'active' : '' ?>">

<i class="bi bi-tags"></i>
Kategori

</a>

<a href="logout.php"
class="sidebar-link text-danger">

<i class="bi bi-box-arrow-right"></i>
Logout

</a>

</div>
