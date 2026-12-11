<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/cek_login.php';
wajib_login_anggota('saran.php');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Laman Saran - Museum KAA</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <main style="max-width: 700px; margin: 40px auto; padding: 20px; background: #fff; border-radius: 8px;">
    <h2>Laman Saran Anggota</h2>
    <p>Halo, <strong><?= htmlspecialchars($_SESSION['nama_anggota'] ?? 'Anggota', ENT_QUOTES, 'UTF-8') ?></strong></p>

    <?php if (!empty($_GET['status']) && $_GET['status'] === 'sukses'): ?>
      <p style="color: #166534; background: #dcfce7; padding: 10px; border-radius: 6px;">Saran berhasil disimpan.</p>
    <?php endif; ?>

    <form action="proses_saran.php" method="POST">
      <textarea name="isi_saran" rows="5" style="width: 100%; padding: 10px; box-sizing: border-box;" placeholder="Tulis saran kamu..." required></textarea>
      <br><br>
      <button type="submit" style="padding: 10px 18px; background: #7f261b; color: #fff; border: none; border-radius: 6px; cursor: pointer;">Kirim Saran</button>
    </form>
  </main>
</body>
</html>