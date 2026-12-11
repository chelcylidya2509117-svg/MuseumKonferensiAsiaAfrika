<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// tambah_koleksi.php - Controller + View: admin menambah koleksi lewat formulir web.
// Data disimpan ke DUA tabel sekaligus (koleksi_arsip dan detail_koleksi) dalam satu transaksi.
require_once __DIR__ . "/fungsi.php";

wajib_admin(); // penjaga sesi: harus login dan berperan admin

$daftarKategori = ["Naskah & Dokumen", "Foto & Visual", "Audio-Visual", "Artefak"];
$daftarAkses    = ["Terbuka untuk publik", "Khusus anggota", "Terbatas"];

$galat = [];
$v = [
    "nomor_inventaris" => "", "judul_koleksi" => "", "tahun_perolehan" => "", "kategori_koleksi" => "",
    "deskripsi" => "", "peristiwa" => "", "tanggal_peristiwa" => "", "lokasi" => "Gedung Merdeka, Bandung",
    "format_digital" => "", "bahasa" => "", "pencipta" => "", "hak_akses" => "Terbuka untuk publik",
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrf_valid()) {
        $galat[] = "Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.";
    }

    // sanitasi: buang spasi berlebih dan tag HTML
    foreach ($v as $kolom => $nilai) {
        $v[$kolom] = trim(preg_replace("/\s+/", " ", strip_tags($_POST[$kolom] ?? "")));
    }
    $v["nomor_inventaris"] = strtoupper($v["nomor_inventaris"]);

    if (!preg_match("/^KAA-[0-9]{4}-[0-9]{3}$/", $v["nomor_inventaris"])) {
        $galat[] = "Nomor inventaris harus berformat KAA-TAHUN-NOMOR, contoh KAA-1955-007.";
    }
    if (mb_strlen($v["judul_koleksi"]) < 5 || mb_strlen($v["judul_koleksi"]) > 150) {
        $galat[] = "Judul koleksi 5 sampai 150 karakter.";
    }
    $tahun_db = null;
    if ($v["tahun_perolehan"] !== "") {
        if (!ctype_digit($v["tahun_perolehan"]) || (int) $v["tahun_perolehan"] < 1900 || (int) $v["tahun_perolehan"] > (int) date("Y")) {
            $galat[] = "Tahun perolehan harus angka antara 1900 dan tahun ini.";
        } else {
            $tahun_db = (int) $v["tahun_perolehan"];
        }
    }
    if (!in_array($v["kategori_koleksi"], $daftarKategori, true)) {
        $galat[] = "Pilih salah satu kategori koleksi.";
    }
    if (mb_strlen($v["deskripsi"]) < 10 || mb_strlen($v["deskripsi"]) > 1000) {
        $galat[] = "Deskripsi 10 sampai 1000 karakter.";
    }
    if ($v["peristiwa"] === "" || mb_strlen($v["peristiwa"]) > 100) {
        $galat[] = "Peristiwa wajib diisi (maksimal 100 karakter).";
    }
    if ($v["tanggal_peristiwa"] === "" || mb_strlen($v["tanggal_peristiwa"]) > 30) {
        $galat[] = "Tanggal peristiwa wajib diisi (maksimal 30 karakter), contoh: 18 April 1955.";
    }
    if ($v["lokasi"] === "" || mb_strlen($v["lokasi"]) > 100) {
        $galat[] = "Lokasi wajib diisi (maksimal 100 karakter).";
    }
    if ($v["format_digital"] === "" || mb_strlen($v["format_digital"]) > 30) {
        $galat[] = "Format digital wajib diisi (maksimal 30 karakter), contoh: JPG.";
    }
    if (mb_strlen($v["bahasa"]) > 20) {
        $galat[] = "Bahasa maksimal 20 karakter.";
    }
    if (mb_strlen($v["pencipta"]) > 60) {
        $galat[] = "Pencipta maksimal 60 karakter.";
    }
    if (!in_array($v["hak_akses"], $daftarAkses, true)) {
        $galat[] = "Pilih salah satu hak akses.";
    }

    if (empty($galat) && ambil_satu("SELECT id_koleksi FROM koleksi_arsip WHERE nomor_inventaris = ?", "s", [$v["nomor_inventaris"]])) {
        $galat[] = "Nomor inventaris " . $v["nomor_inventaris"] . " sudah dipakai koleksi lain.";
    }

    if (empty($galat)) {
        $bahasa   = $v["bahasa"] === "" ? null : $v["bahasa"];
        $pencipta = $v["pencipta"] === "" ? null : $v["pencipta"];
        try {
            mysqli_begin_transaction($koneksi);

            jalankan(
                "INSERT INTO koleksi_arsip (nomor_inventaris, judul_koleksi, tahun_perolehan, kategori_koleksi)
                 VALUES (?, ?, ?, ?)",
                "ssis",
                [$v["nomor_inventaris"], $v["judul_koleksi"], $tahun_db, $v["kategori_koleksi"]]
            );
            $id_baru = mysqli_insert_id($koneksi);

            jalankan(
                "INSERT INTO detail_koleksi (id_koleksi, deskripsi, peristiwa, tanggal_peristiwa, lokasi, format_digital, bahasa, pencipta, hak_akses)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                "issssssss",
                [$id_baru, $v["deskripsi"], $v["peristiwa"], $v["tanggal_peristiwa"], $v["lokasi"], $v["format_digital"], $bahasa, $pencipta, $v["hak_akses"]]
            );

            mysqli_commit($koneksi);
            header("Location: katalog.php?baru=" . urlencode($v["nomor_inventaris"]));
            exit;
        } catch (mysqli_sql_exception $ex) {
            mysqli_rollback($koneksi);
            if ($ex->getCode() == 1062) {
                $galat[] = "Nomor inventaris sudah dipakai koleksi lain.";
            } else {
                $galat[] = "Koleksi gagal disimpan: " . $ex->getMessage();
            }
        }
    }
} // <-- penutup if ($_SERVER["REQUEST_METHOD"] === "POST") yang sebelumnya hilang

$judul_halaman = "Tambah Koleksi - Museum KAA";
$menu_aktif    = "tambah";
include __DIR__ . "/layout/header.php";
?>

  <div class="main-layout">
    <main>
      <h2 class="section-title">TAMBAH KOLEKSI BARU</h2>
      <p class="form-hint">Halaman khusus admin. Data akan tersimpan ke tabel koleksi_arsip dan detail_koleksi, lalu langsung tampil di katalog.</p>

      <?php if (!empty($galat)): ?>
        <div class="ringkasan-error" role="alert">
          <strong>Koleksi belum tersimpan:</strong>
          <ul><?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>

      <form action="tambah_koleksi.php" method="POST" enctype="multipart/form-data" class="form-pendaftaran" id="form-koleksi">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <div class="form-group">
          <label for="nomor_inventaris">Nomor Inventaris <span class="required-mark">*</span></label>
          <input type="text" id="nomor_inventaris" name="nomor_inventaris" value="<?= e($v["nomor_inventaris"]) ?>"
                 placeholder="Contoh: KAA-1955-007" pattern="KAA-[0-9]{4}-[0-9]{3}" maxlength="12" required>
          <span class="form-hint">Format KAA-TAHUN-NOMOR (3 digit).</span>
        </div>

        <div class="form-group">
          <label for="judul_koleksi">Judul Koleksi <span class="required-mark">*</span></label>
          <input type="text" id="judul_koleksi" name="judul_koleksi" value="<?= e($v["judul_koleksi"]) ?>" maxlength="150" required>
        </div>

        <div class="form-group">
          <label for="tahun_perolehan">Tahun Perolehan</label>
          <input type="number" id="tahun_perolehan" name="tahun_perolehan" value="<?= e($v["tahun_perolehan"]) ?>" min="1900" max="<?= date("Y") ?>" placeholder="Contoh: 1955">
        </div>

        <div class="form-group">
          <label for="kategori_koleksi">Kategori Koleksi <span class="required-mark">*</span></label>
          <select id="kategori_koleksi" name="kategori_koleksi" required>
            <option value="" disabled<?= $v["kategori_koleksi"] === "" ? " selected" : "" ?>>-- Pilih kategori --</option>
            <?php foreach ($daftarKategori as $kat): ?>
              <option value="<?= e($kat) ?>"<?= $v["kategori_koleksi"] === $kat ? " selected" : "" ?>><?= e($kat) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="deskripsi">Deskripsi <span class="required-mark">*</span></label>
          <textarea id="deskripsi" name="deskripsi" rows="4" maxlength="1000" required><?= e($v["deskripsi"]) ?></textarea>
        </div>

        <div class="form-group">
          <label for="peristiwa">Peristiwa <span class="required-mark">*</span></label>
          <input type="text" id="peristiwa" name="peristiwa" value="<?= e($v["peristiwa"]) ?>" maxlength="100" placeholder="Contoh: Pembukaan Konferensi Asia Afrika" required>
        </div>

        <div class="form-group">
          <label for="tanggal_peristiwa">Tanggal Peristiwa <span class="required-mark">*</span></label>
          <input type="text" id="tanggal_peristiwa" name="tanggal_peristiwa" value="<?= e($v["tanggal_peristiwa"]) ?>" maxlength="30" placeholder="Contoh: 18 April 1955" required>
        </div>

        <div class="form-group">
          <label for="lokasi">Lokasi <span class="required-mark">*</span></label>
          <input type="text" id="lokasi" name="lokasi" value="<?= e($v["lokasi"]) ?>" maxlength="100" required>
        </div>

        <div class="form-group">
          <label for="format_digital">Format Digital <span class="required-mark">*</span></label>
          <input type="text" id="format_digital" name="format_digital" value="<?= e($v["format_digital"]) ?>" maxlength="30" placeholder="Contoh: JPG" required>
        </div>

        <div class="form-group">
          <label for="bahasa">Bahasa</label>
          <input type="text" id="bahasa" name="bahasa" value="<?= e($v["bahasa"]) ?>" maxlength="20" placeholder="Contoh: Inggris">
        </div>

        <div class="form-group">
          <label for="pencipta">Pencipta</label>
          <input type="text" id="pencipta" name="pencipta" value="<?= e($v["pencipta"]) ?>" maxlength="60" placeholder="Contoh: Ir. Soekarno">
        </div>

        <div class="form-group">
          <label for="gambar_koleksi">Gambar Koleksi</label>
          <input type="file" id="gambar_koleksi" name="gambar_koleksi" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp">
          <span class="form-hint">Format PNG, JPG, atau WEBP (maksimal 5 MB). Otomatis disimpan sesuai nomor inventaris.</span>
        </div>

        <div class="form-group">
        <label for="hak_akses">Hak Akses <span class="required-mark">*</span></label>
        <select id="hak_akses" name="hak_akses" required>
          <option value="">-- Pilih Hak Akses --</option>
          <option value="Terbuka untuk publik" <?= (($sv["hak_akses"] ?? "") === "Terbuka untuk publik") ? "selected" : "" ?>>Terbuka untuk publik</option>
          <option value="Terbatas" <?= (($sv["hak_akses"] ?? "") === "Terbatas") ? "selected" : "" ?>>Terbatas</option>
        </select>
      </div>

        <div class="form-group form-actions">
          <button type="submit" class="btn-primary">Simpan Koleksi</button>
          <a href="katalog.php" class="btn-secondary">Batal</a>
        </div>
      </form>
    </main>
  </div>

<?php include __DIR__ . "/layout/footer.php"; ?>