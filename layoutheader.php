<?php
// Pastikan session_start(); sudah dipanggil di baris paling atas file PHP
$isLoggedIn = isset($_SESSION['nama']); // Sesuaikan key session (misal: 'nama', 'username', atau 'user_id')

$inisial = '';
if ($isLoggedIn) {
    $nama = trim($_SESSION['nama']);
    $kata = explode(' ', $nama);
    // Ambil huruf pertama kata pertama, dan huruf pertama kata kedua (jika ada)
    $inisial = strtoupper(substr($kata[0], 0, 1));
    if (count($kata) > 1) {
        $inisial .= strtoupper(substr($kata[1], 0, 1));
    }
}
?>

<!-- Letakkan di bagian paling kanan navbar (menggantikan kotak input Cari...) -->
<div class="nav-profile">
  <?php if ($isLoggedIn): ?>
    <!-- Tampilan saat sudah login: lingkaran inisial -->
    <a href="profil.php" class="avatar-circle" title="<?= htmlspecialchars($_SESSION['nama']); ?>">
      <?= $inisial; ?>
    </a>
  <?php else: ?>
    <!-- Tampilan saat belum login: ikon user standar mengarah ke halaman masuk -->
    <a href="login.php" class="avatar-circle avatar-guest" title="Masuk ke Akun">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
        <circle cx="12" cy="7" r="4"></circle>
      </svg>
    </a>
  <?php endif; ?>
</div>