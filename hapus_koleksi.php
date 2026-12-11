<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . "/fungsi.php";

wajib_admin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: katalog.php");
    exit;
}

if (!csrf_valid()) {
    header("Location: katalog.php?galat=csrf");
    exit;
}

$idKoleksi = (int) ($_POST["id_koleksi"] ?? 0);
if ($idKoleksi <= 0) {
    header("Location: katalog.php");
    exit;
}

$koleksi = ambil_satu("SELECT id_koleksi, nomor_inventaris FROM koleksi_arsip WHERE id_koleksi = ?", "i", [$idKoleksi]);
if (!$koleksi) {
    header("Location: katalog.php");
    exit;
}

try {
    mysqli_begin_transaction($koneksi);
    jalankan("DELETE FROM detail_koleksi WHERE id_koleksi = ?", "i", [$idKoleksi]);
    jalankan("DELETE FROM koleksi_arsip WHERE id_koleksi = ?", "i", [$idKoleksi]);
    mysqli_commit($koneksi);

    header("Location: katalog.php?dihapus=" . urlencode($koleksi["nomor_inventaris"]));
    exit;
} catch (mysqli_sql_exception $ex) {
    mysqli_rollback($koneksi);
    header("Location: katalog.php?galat=hapus");
    exit;
}