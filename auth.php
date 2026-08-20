<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['login'])) {
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $baseUrl = preg_replace('#/(actions|endpoints)$#', '', $scriptDir);

    header("Location: " . rtrim($baseUrl, '/') . "/login.php");
    exit;
}
