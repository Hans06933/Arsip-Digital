<?php
session_start();
include 'config/koneksi.php';

if(isset($_SESSION['login'])){
    header("Location: dashboard.php");
    exit;
}

$error = "";

if(isset($_POST['login'])){

    $username = $_POST['username'];
    $password = md5($_POST['password']);

    $stmt = mysqli_prepare($conn, "SELECT * FROM admin WHERE username=? AND password=?");
    mysqli_stmt_bind_param($stmt, 'ss', $username, $password);
    mysqli_stmt_execute($stmt);
    $query = mysqli_stmt_get_result($stmt);

    if(mysqli_num_rows($query)>0){

        $data = mysqli_fetch_assoc($query);

        $_SESSION['login']=true;
        $_SESSION['id']=$data['id'];
        $_SESSION['nama']=$data['nama'];

        header("Location: dashboard.php");
        exit;

    }else{

        $error="Username atau Password salah.";

    }

}
?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<title>Masuk | MI Al-Karomah</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link rel="stylesheet"
href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">

</head>

<body class="login-body">

<div class="container">

<div class="row justify-content-center align-items-center vh-100">

<div class="col-md-4 col-lg-4">

<div class="login-card">

<div class="login-brand">

<h4>

<span class="login-mark"><i class="bi bi-mortarboard-fill"></i></span>

Arsip Digital MI Al-Karomah

</h4>
<p>Ruang aman untuk mengelola dokumen sekolah.</p>

</div>

<div class="login-form">

<?php if($error!=""){ ?>

<div class="alert alert-danger">

<?= $error ?>

</div>

<?php } ?>

<form method="POST">

<div class="mb-3">

<label>Username</label>

<input
type="text"
name="username"
class="form-control form-control-lg"
required>

</div>

<div class="mb-3">

<label>Password</label>

<input
type="password"
name="password"
class="form-control form-control-lg"
required>

</div>

<button
class="btn btn-primary btn-lg w-100"
name="login">

<i class="bi bi-box-arrow-in-right"></i>

Login

</button>

</form>

</div>

</div>

</div>

</div>

</div>

</body>
</html>
