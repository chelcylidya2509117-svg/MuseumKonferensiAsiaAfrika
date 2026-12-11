<?php
// layout/header.php - Komponen header yang dipakai ulang di setiap halaman.
// Variabel dari halaman pemanggil (opsional):
//   $judul_halaman : judul tab peramban
//   $menu_aktif    : beranda | koleksi | daftar | masuk | tambah

$judul_halaman = $judul_halaman ?? "Museum KAA - Repositori Digital";
$menu_aktif    = $menu_aktif ?? "";

if (!function_exists("kelas_aktif")) {
    function kelas_aktif($menu, $aktif) {
        return $menu === $aktif ? ' class="active"' : "";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($judul_halaman) ?></title>
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="tambahan-tugas13.css">
</head>
<body>

  <header class="site-header">
    <div class="header-container">
      <div class="logo-brand">
        <div class="logo-brand">
  <img
    src="logo_kaa.png"
    alt="Logo Museum Konperensi Asia-Afrika"
    style="height: 44px; width: auto; background: #ffffff; padding: 3px 8px; border-radius: 6px; display: block;">
  <div class="logo-text">
    <h1>Museum KAA</h1>
    <p>repositori digital</p>
  </div>
</div>
      </div>
      <nav class="main-nav">
        <a href="index.php"<?= kelas_aktif("beranda", $menu_aktif) ?>>beranda</a>
        <a href="katalog.php"<?= kelas_aktif("koleksi", $menu_aktif) ?>>koleksi digital</a>
        <?php if (adalah_admin()): ?>
          <a href="tambah_koleksi.php"<?= kelas_aktif("tambah", $menu_aktif) ?>>tambah koleksi</a>
        <?php endif; ?>
        <?php if (sudah_login()): ?>
          <a href="logout.php">keluar</a>
        <?php else: ?>
          <a href="formulir.php"<?= kelas_aktif("daftar", $menu_aktif) ?>>pendaftaran</a>
          <a href="login.php"<?= kelas_aktif("masuk", $menu_aktif) ?>>masuk</a>
        <?php endif; ?>
      </nav>
      <div class="nav-profile">
  <?php if (sudah_login()): ?>
    <?php
    $namaLengkap = trim($_SESSION['nama'] ?? ($_SESSION['username'] ?? 'User'));
    $kataNama = preg_split('/\s+/', $namaLengkap);
    $inisialAkun = strtoupper(substr($kataNama[0], 0, 1));
    if (count($kataNama) > 1) {
        $inisialAkun .= strtoupper(substr($kataNama[1], 0, 1));
    }
    ?>
    <a href="profil.php" class="avatar-circle" title="<?= htmlspecialchars($namaLengkap . (adalah_admin() ? ' (admin)' : '')); ?>">
      <?= htmlspecialchars($inisialAkun ?: 'U'); ?>
    </a>
  <?php else: ?>
    <a href="login.php" class="avatar-circle avatar-guest" title="Masuk ke Akun">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
        <circle cx="12" cy="7" r="4"></circle>
      </svg>
    </a>
  <?php endif; ?>
</div>
    </div>
  </header>
