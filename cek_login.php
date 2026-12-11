<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function wajib_login_anggota(string $halaman_tujuan): void
{
    if (empty($_SESSION['id_anggota'])) {
        $tujuan_aman = basename($halaman_tujuan);
        header("Location: formulir.php?redirect=" . urlencode($tujuan_aman));
        exit;
    }
}

$_SESSION['admin_login'] = true;
header("Location: index.php");
exit;
