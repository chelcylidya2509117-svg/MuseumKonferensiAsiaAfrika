<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// login.php - Controller: memverifikasi akun anggota dan membuka sesi
require_once __DIR__ . "/fungsi.php";

if (sudah_login()) {
    if (sudah_login()) {
    header("Location: index.php");
    exit;
}
    exit;
}

$pesan = "";
$username = "";

$kategori = "pengunjung";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = strtolower(trim($_POST["username"] ?? ""));
    $sandi    = $_POST["kata_sandi"] ?? "";
    $kategori = strtolower(trim($_POST["kategori_login"] ?? "pengunjung"));
    if (!in_array($kategori, ["pengunjung", "admin"], true)) {
        $kategori = "pengunjung";
    }

    if ($username === "" || $sandi === "") {
        $pesan = "Username dan kata sandi wajib diisi.";
    } else {
        $anggota = ambil_satu(
            "SELECT id_anggota, nama_lengkap, username, kata_sandi, id_jenis FROM anggota WHERE username = ? LIMIT 1",
            "s",
            [$username]
        );

        // Pesan sengaja sama untuk username salah maupun sandi salah
        if (!$anggota || empty($anggota["kata_sandi"]) || !password_verify($sandi, $anggota["kata_sandi"])) {
            $pesan = "Username atau kata sandi salah.";
        } else {
            // Sesuaikan nilai id_jenis dengan database kamu (umumnya 1 = admin, selain itu = pengunjung)
           $isAdminAkun = ((int) ($anggota["id_jenis"] ?? 0) === 4);
            $peranAsli   = $isAdminAkun ? "admin" : "pengunjung";

            if ($kategori !== $peranAsli) {
                $pesan = "Kategori masuk tidak sesuai dengan akun ini.";
            } else {
                session_regenerate_id(true);
                $_SESSION["id_anggota"]  = (int) $anggota["id_anggota"];
                $_SESSION["nama"]        = $anggota["nama_lengkap"];
                $_SESSION["username"]    = $anggota["username"];
                $_SESSION["peran"]       = $peranAsli;
                $_SESSION["admin_login"] = $isAdminAkun;

                header("Location: index.php");
exit;
            }
        }
    }
}

$judul_halaman = "Masuk - Museum KAA";
$menu_aktif    = "masuk";
include __DIR__ . "/layout/header.php";
?>

  <div class="main-layout">
    <main>
      <h2 class="section-title">MASUK ANGGOTA</h2>

      <?php if (($_GET["daftar"] ?? "") === "sukses"): ?>
        <p class="pesan pesan-sukses">Pendaftaran berhasil. Silakan masuk dengan akun yang baru dibuat.</p>
      <?php elseif (($_GET["perlu"] ?? "") === "login"): ?>
        <p class="pesan pesan-gagal">Halaman tersebut hanya bisa dibuka setelah masuk.</p>
      <?php endif; ?>
      <?php if ($pesan !== ""): ?>
        <p class="pesan pesan-gagal" role="alert"><?= e($pesan) ?></p>
      <?php endif; ?>

      <form action="login.php" method="POST" class="form-pendaftaran">
        <div class="form-group">
          <label for="username">Username</label>
          <input type="text" id="username" name="username" value="<?= e($username) ?>" autocomplete="username" required>
        </div>
        <div class="form-group">
          <label for="kata_sandi">Kata Sandi</label>
          <input type="password" id="kata_sandi" name="kata_sandi" autocomplete="current-password" required>
        </div>
        <div class="form-group">
          <label for="kategori_login">Masuk Sebagai</label>
          <select id="kategori_login" name="kategori_login" required>
            <option value="pengunjung"<?= $kategori === "pengunjung" ? " selected" : "" ?>>Pengunjung</option>
            <option value="admin"<?= $kategori === "admin" ? " selected" : "" ?>>Admin</option>
          </select>
        </div>
        <div class="form-group form-actions">
          <button type="submit" class="btn-primary">Masuk</button>
        </div>
        <p class="form-hint">Belum punya akun? <a href="formulir.php">Daftar di sini</a>.</p>
      </form>
    </main>
  </div>

<?php include __DIR__ . "/layout/footer.php"; ?>