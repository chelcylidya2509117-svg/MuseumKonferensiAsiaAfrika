<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . "/fungsi.php";

wajib_admin();

$daftarKategori = ["Naskah & Dokumen", "Foto & Visual", "Audio-Visual", "Artefak"];
$daftarAkses    = ["Terbuka untuk publik", "Khusus anggota", "Terbatas"];

$idKoleksi = (int) ($_GET["id"] ?? $_POST["id_koleksi"] ?? 0);
if ($idKoleksi <= 0) {
    header("Location: katalog.php");
    exit;
}

$dataLama = ambil_satu(
    "SELECT k.id_koleksi, k.nomor_inventaris, k.judul_koleksi, k.tahun_perolehan, k.kategori_koleksi,
            d.id_detail, d.deskripsi, d.peristiwa, d.tanggal_peristiwa, d.lokasi, d.format_digital, d.bahasa, d.pencipta, d.hak_akses
     FROM koleksi_arsip AS k
     LEFT JOIN detail_koleksi AS d ON d.id_koleksi = k.id_koleksi
     WHERE k.id_koleksi = ?",
    "i",
    [$idKoleksi]
);

if (!$dataLama) {
    header("Location: katalog.php");
    exit;
}

$galat = [];
$v = [
    "nomor_inventaris" => $dataLama["nomor_inventaris"] ?? "",
    "judul_koleksi"    => $dataLama["judul_koleksi"] ?? "",
    "tahun_perolehan"  => isset($dataLama["tahun_perolehan"]) && $dataLama["tahun_perolehan"] !== null ? (string) $dataLama["tahun_perolehan"] : "",
    "kategori_koleksi" => $dataLama["kategori_koleksi"] ?? "",
    "deskripsi"        => $dataLama["deskripsi"] ?? "",
    "peristiwa"        => $dataLama["peristiwa"] ?? "",
    "tanggal_peristiwa"=> $dataLama["tanggal_peristiwa"] ?? "",
    "lokasi"           => $dataLama["lokasi"] ?? "Gedung Merdeka, Bandung",
    "format_digital"   => $dataLama["format_digital"] ?? "",
    "bahasa"           => $dataLama["bahasa"] ?? "",
    "pencipta"         => $dataLama["pencipta"] ?? "",
    "hak_akses"        => $dataLama["hak_akses"] ?? "Terbuka untuk publik",
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrf_valid()) {
        $galat[] = "Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.";
    }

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

    if (empty($galat)) {
      
        $kembar = ambil_satu(
            "SELECT id_koleksi FROM koleksi_arsip WHERE nomor_inventaris = ? AND id_koleksi <> ?",
            "si",
            [$v["nomor_inventaris"], $idKoleksi]
        );
        if ($kembar) {
            $galat[] = "Nomor inventaris " . $v["nomor_inventaris"] . " sudah dipakai koleksi lain.";
        }
    }

    if (empty($galat)) {
      // Proses upload gambar baru jika dipilih
        $fileGambarBaru = null;
        if (!empty($_FILES["gambar_koleksi"]["name"]) && $_FILES["gambar_koleksi"]["error"] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES["gambar_koleksi"]["error"] !== UPLOAD_ERR_OK) {
                $galat[] = "Gagal mengunggah file gambar.";
            } elseif ($_FILES["gambar_koleksi"]["size"] > 5 * 1024 * 1024) {
                $galat[] = "Ukuran gambar maksimal 5 MB.";
            } else {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime  = finfo_file($finfo, $_FILES["gambar_koleksi"]["tmp_name"]);
                finfo_close($finfo);

                $izinkan = [
                    "image/jpeg" => "jpg",
                    "image/png"  => "png",
                    "image/webp" => "webp",
                ];
                if (!isset($izinkan[$mime])) {
                    $galat[] = "Format gambar harus JPG, PNG, atau WEBP.";
                } else {
                    $ekstensi = $izinkan[$mime];
                    $namaFileBaru = $v["nomor_inventaris"] . "." . $ekstensi;
                    $tujuanFile   = __DIR__ . "/" . $namaFileBaru;

                    if (!move_uploaded_file($_FILES["gambar_koleksi"]["tmp_name"], $tujuanFile)) {
                        $galat[] = "File gambar gagal dipindahkan ke folder proyek.";
                    } else {
                        $fileGambarBaru = $tujuanFile;
                    }
                }
            }
        }
      
        $bahasa   = $v["bahasa"] === "" ? null : $v["bahasa"];
        $pencipta = $v["pencipta"] === "" ? null : $v["pencipta"];

        try {
            mysqli_begin_transaction($koneksi);

            jalankan(
                "UPDATE koleksi_arsip
                 SET nomor_inventaris = ?, judul_koleksi = ?, tahun_perolehan = ?, kategori_koleksi = ?
                 WHERE id_koleksi = ?",
                "ssisi",
                [$v["nomor_inventaris"], $v["judul_koleksi"], $tahun_db, $v["kategori_koleksi"], $idKoleksi]
            );

            $cekDetail = ambil_satu("SELECT id_koleksi FROM detail_koleksi WHERE id_koleksi = ?", "i", [$idKoleksi]);
            if ($cekDetail) {
                jalankan(
                    "UPDATE detail_koleksi
                     SET deskripsi = ?, peristiwa = ?, tanggal_peristiwa = ?, lokasi = ?, format_digital = ?, bahasa = ?, pencipta = ?, hak_akses = ?
                     WHERE id_koleksi = ?",
                    "ssssssssi",
                    [$v["deskripsi"], $v["peristiwa"], $v["tanggal_peristiwa"], $v["lokasi"], $v["format_digital"], $bahasa, $pencipta, $v["hak_akses"], $idKoleksi]
                );
            } else {
                jalankan(
                    "INSERT INTO detail_koleksi (id_koleksi, deskripsi, peristiwa, tanggal_peristiwa, lokasi, format_digital, bahasa, pencipta, hak_akses)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    "issssssss",
                    [$idKoleksi, $v["deskripsi"], $v["peristiwa"], $v["tanggal_peristiwa"], $v["lokasi"], $v["format_digital"], $bahasa, $pencipta, $v["hak_akses"]]
                );
            }

            mysqli_commit($koneksi);
            header("Location: katalog.php?diupdate=" . urlencode($v["nomor_inventaris"]));
            exit;
        } catch (mysqli_sql_exception $ex) {
            mysqli_rollback($koneksi);
            $galat[] = "Koleksi gagal diperbarui: " . $ex->getMessage();
        }
    }
}

$judul_halaman = "Edit Koleksi - Museum KAA";
$menu_aktif    = "koleksi";
include __DIR__ . "/layout/header.php";
?>

  <div class="main-layout">
    <main>
      <h2 class="section-title">EDIT KOLEKSI</h2>
      <p class="form-hint">Halaman khusus admin untuk memperbarui data koleksi secara langsung.</p>

      <?php if (!empty($galat)): ?>
        <div class="ringkasan-error" role="alert">
          <strong>Perubahan belum tersimpan:</strong>
          <ul><?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>

      <form action="edit_koleksi.php?id=<?= $idKoleksi ?>" method="POST" enctype="multipart/form-data" class="form-pendaftaran">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="id_koleksi" value="<?= $idKoleksi ?>">

        <div class="form-group">
          <label for="nomor_inventaris">Nomor Inventaris <span class="required-mark">*</span></label>
          <input type="text" id="nomor_inventaris" name="nomor_inventaris" value="<?= e($v["nomor_inventaris"]) ?>"
                 pattern="KAA-[0-9]{4}-[0-9]{3}" maxlength="12" required>
        </div>

        <div class="form-group">
          <label for="judul_koleksi">Judul Koleksi <span class="required-mark">*</span></label>
          <input type="text" id="judul_koleksi" name="judul_koleksi" value="<?= e($v["judul_koleksi"]) ?>" maxlength="150" required>
        </div>

        <div class="form-group">
          <label for="tahun_perolehan">Tahun Perolehan</label>
          <input type="number" id="tahun_perolehan" name="tahun_perolehan" value="<?= e($v["tahun_perolehan"]) ?>" min="1900" max="<?= date("Y") ?>">
        </div>

        <div class="form-group">
          <label for="kategori_koleksi">Kategori Koleksi <span class="required-mark">*</span></label>
          <select id="kategori_koleksi" name="kategori_koleksi" required>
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
          <input type="text" id="peristiwa" name="peristiwa" value="<?= e($v["peristiwa"]) ?>" maxlength="100" required>
        </div>

        <div class="form-group">
          <label for="tanggal_peristiwa">Tanggal Peristiwa <span class="required-mark">*</span></label>
          <input type="text" id="tanggal_peristiwa" name="tanggal_peristiwa" value="<?= e($v["tanggal_peristiwa"]) ?>" maxlength="30" required>
        </div>

        <div class="form-group">
          <label for="lokasi">Lokasi <span class="required-mark">*</span></label>
          <input type="text" id="lokasi" name="lokasi" value="<?= e($v["lokasi"]) ?>" maxlength="100" required>
        </div>

        <div class="form-group">
          <label for="format_digital">Format Digital <span class="required-mark">*</span></label>
          <input type="text" id="format_digital" name="format_digital" value="<?= e($v["format_digital"]) ?>" maxlength="30" required>
        </div>

        <div class="form-group">
          <label for="bahasa">Bahasa</label>
          <input type="text" id="bahasa" name="bahasa" value="<?= e($v["bahasa"]) ?>" maxlength="20">
        </div>

        <div class="form-group">
          <label for="pencipta">Pencipta</label>
          <input type="text" id="pencipta" name="pencipta" value="<?= e($v["pencipta"]) ?>" maxlength="60">
        </div>

        <div class="form-group">
          <label for="hak_akses">Hak Akses <span class="required-mark">*</span></label>
          <select id="hak_akses" name="hak_akses" required>
            <?php foreach ($daftarAkses as $aks): ?>
              <option value="<?= e($aks) ?>"<?= $v["hak_akses"] === $aks ? " selected" : "" ?>><?= e($aks) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group form-actions">
          <div class="form-group">
  <label for="gambar_koleksi">Gambar Koleksi (Opsional)</label>
  <input type="file" id="gambar_koleksi" name="gambar_koleksi" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp">
  <span class="form-hint">Kosongkan jika tidak ingin mengganti gambar. Format PNG, JPG, atau WEBP (maksimal 5 MB).</span>
</div>
          <button type="submit" class="btn-primary">Simpan Perubahan</button>
          <a href="katalog.php" class="btn-secondary">Batal</a>
        </div>
      </form>
      </form>
    </main>
  </div>

<?php include __DIR__ . "/layout/footer.php"; ?>