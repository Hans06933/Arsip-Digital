<?php
include "auth.php";
include "config/koneksi.php";
include "ui/header.php";
include "ui/navbar.php";

$messages = [
    'upload' => 'File gagal diupload. Coba pilih file lagi.',
    'format' => 'Format file belum didukung.',
    'folder' => 'Folder upload belum bisa dibuat.',
    'permission' => 'Folder upload belum bisa ditulis oleh server.',
    'simpan' => 'File gagal disimpan ke folder upload.',
    'database' => 'File tersimpan, tetapi data arsip gagal masuk ke database.',
    'key' => 'Key AES harus tepat 16 karakter.'
];

$error = $_GET['error'] ?? '';
?>

<main class="container-fluid app-shell">

    <div class="row g-4">

        <div class="col-md-2">
            <?php include "ui/sidebar.php"; ?>
        </div>

        <div class="col-md-10">

            <div class="page-heading">
                <div>
                    <p class="eyebrow">Upload Dokumen</p>
                    <h1>Tambah Arsip</h1>
                </div>
                <a href="arsip.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i>
                    Kembali
                </a>
            </div>

            <div class="content-card">

                    <?php if (isset($messages[$error])) { ?>
                        <div class="alert alert-danger d-flex align-items-center gap-2">
                            <i class="bi bi-exclamation-triangle"></i>
                            <span><?= $messages[$error] ?></span>
                        </div>
                    <?php } ?>

                    <form action="actions/arsip_simpan.php"
                          method="POST"
                          enctype="multipart/form-data">

                        <!-- Kategori -->
                        <div class="mb-3">

                            <label class="form-label">Kategori</label>

                            <select name="id_kategori"
                                    class="form-select"
                                    required>

                                <option value="">-- Pilih Kategori --</option>

                                <?php

                                $kategori = mysqli_query($conn,"SELECT * FROM kategori ORDER BY nama_kategori");

                                while($k = mysqli_fetch_assoc($kategori)){

                                ?>

                                    <option value="<?= $k['id']; ?>">
                                        <?= $k['nama_kategori']; ?>
                                    </option>

                                <?php } ?>

                            </select>

                        </div>

                        <!-- File -->

                        <div class="mb-3">

                            <label class="form-label">
                                File Arsip
                            </label>

                            <input
                                type="file"
                                id="file"
                                name="file"
                                class="form-control"
                                required>

                            <small class="text-muted">

                                Format yang didukung :
                                PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX,
                                JPG, JPEG, PNG

                            </small>

                        </div>

                        <!-- Key Enkripsi -->

                        <div class="mb-3">
                                <label class="form-label">Key AES-128</label>
                                <input
                                    type="password"
                                    name="aes_key"
                                    class="form-control"
                                    minlength="16"
                                    maxlength="16"
                                    required
                                    autocomplete="off"
                                    placeholder="16 karakter">
                                <small class="text-muted">Key ini tidak disimpan. Simpan baik-baik untuk dekripsi.</small>
                        </div>

                        <!-- Informasi File -->

                        <div class="file-preview">

                            <div class="file-preview-title">
                                <i class="bi bi-info-circle"></i>
                                Informasi File
                            </div>

                            <table class="table table-sm table-borderless mb-0 mt-2">

                                <tr>

                                    <td width="180">Nama File</td>

                                    <td id="namaFile">-</td>

                                </tr>

                                <tr>

                                    <td>Tipe File</td>

                                    <td id="tipeFile">-</td>

                                </tr>

                                <tr>

                                    <td>Ukuran</td>

                                    <td id="ukuranFile">-</td>

                                </tr>

                            </table>

                        </div>

                        <button
                            type="submit"
                            class="btn btn-primary">

                            <i class="bi bi-lock-fill"></i>

                            Upload & Encrypt

                        </button>

                        <a href="arsip.php"
                           class="btn btn-outline-secondary">

                            Kembali

                        </a>

                    </form>

                </div>

            </div>

        </div>

    </div>

</main>

<script>

document.getElementById("file").addEventListener("change", function(){

    let file = this.files[0];

    if(file){

        document.getElementById("namaFile").innerHTML = file.name;

        document.getElementById("tipeFile").innerHTML = file.type || "-";

        document.getElementById("ukuranFile").innerHTML =
            (file.size/1024).toFixed(2) + " KB";

    }

});

</script>

<?php include "ui/footer.php"; ?>
