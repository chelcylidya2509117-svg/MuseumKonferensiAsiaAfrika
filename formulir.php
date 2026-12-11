<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// formulir.php - Controller + View pendaftaran anggota.
// Data dari formulir (POST) divalidasi ulang di server lalu disimpan ke tabel anggota (INSERT).
require_once __DIR__ . "/fungsi.php";

$daftarAnggota = ["Pengunjung", "Umum"];
$daftarInstansi = ["Universitas/Perguruan Tinggi", "Sekolah", "Lembaga Pemerintah", "Media/Pers", "Umum", "Lainnya"];
$daftarMinat    = ["Naskah & Dokumen", "Foto & Visual", "Audio-Visual", "Artefak"];

$galat = [];
$v = [ // nilai isian, dipakai ulang agar tidak hilang saat ada kesalahan
    "nama" => "", "email" => "", "username" => "", "telepon" => "", "tanggal_lahir" => "",
    "keanggotaan" => "", "instansi" => "", "tujuan" => "", "minat" => [],
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // sanitasi: buang spasi berlebih dan tag HTML
    $v["nama"]          = trim(preg_replace("/\s+/", " ", strip_tags($_POST["nama"] ?? "")));
    $v["email"]         = strtolower(trim($_POST["email"] ?? ""));
    $v["username"]      = strtolower(trim($_POST["username"] ?? ""));
    $v["telepon"]       = trim($_POST["telepon"] ?? "");
    $v["tanggal_lahir"] = trim($_POST["tanggal_lahir"] ?? "");
    $v["keanggotaan"]   = trim($_POST["keanggotaan"] ?? "");
    $v["instansi"]      = trim($_POST["instansi"] ?? "");
    $v["tujuan"]        = trim(strip_tags($_POST["tujuan"] ?? ""));
    $minat = isset($_POST["minat"]) && is_array($_POST["minat"]) ? $_POST["minat"] : [];
    $v["minat"]         = array_values(array_intersect($minat, $daftarMinat));
    $sandi  = $_POST["kata_sandi"] ?? "";
    $sandi2 = $_POST["kata_sandi2"] ?? "";
    $setuju = ($_POST["setuju"] ?? "") === "ya";

    if (!preg_match("/^[\p{L}\s'.]{3,60}$/u", $v["nama"])) {
        $galat[] = "Nama hanya boleh berisi huruf dan spasi (3 sampai 60 karakter).";
    }
    if (!filter_var($v["email"], FILTER_VALIDATE_EMAIL) || strlen($v["email"]) > 100) {
        $galat[] = "Format alamat email tidak valid.";
    }
    if (!preg_match("/^[a-z0-9_]{4,20}$/", $v["username"])) {
        $galat[] = "Username 4 sampai 20 karakter: huruf kecil, angka, atau garis bawah.";
    }
    if (strlen($sandi) < 8) {
        $galat[] = "Kata sandi minimal 8 karakter.";
    } elseif ($sandi !== $sandi2) {
        $galat[] = "Konfirmasi kata sandi tidak sama.";
    }
    if (!preg_match("/^08[0-9]{8,11}$/", $v["telepon"])) {
        $galat[] = "Nomor telepon harus diawali 08 dan berisi 10 sampai 13 angka.";
    }
    $tgl = DateTime::createFromFormat("Y-m-d", $v["tanggal_lahir"]);
    if (!$tgl || $tgl->format("Y-m-d") !== $v["tanggal_lahir"]) {
        $galat[] = "Format tanggal lahir tidak valid.";
    } elseif ($tgl > new DateTime("today") || $tgl < new DateTime("1920-01-01")) {
        $galat[] = "Tanggal lahir harus antara 1920 dan hari ini.";
    }
    if (!in_array($v["keanggotaan"], $daftarAnggota, true)) {
        $galat[] = "Pilih salah satu jenis keanggotaan.";
    }
    if (!in_array($v["instansi"], $daftarInstansi, true)) {
        $galat[] = "Pilih salah satu instansi asal.";
    }
    if (mb_strlen($v["tujuan"]) > 200) {
        $galat[] = "Tujuan mengakses arsip maksimal 200 karakter.";
    }
    if (!$setuju) {
        $galat[] = "Pernyataan persetujuan wajib dicentang.";
    }

    // pemeriksaan ke basis data: username / email tidak boleh kembar
    if (empty($galat)) {
        if (ambil_satu("SELECT id_anggota FROM anggota WHERE username = ?", "s", [$v["username"]])) {
            $galat[] = "Username sudah dipakai. Pilih username lain.";
        }
        if (ambil_satu("SELECT id_anggota FROM anggota WHERE email = ?", "s", [$v["email"]])) {
            $galat[] = "Email sudah terdaftar.";
        }
    }

    if (empty($galat)) {
        $id_jenis_target = 3;
        $jenis = ambil_satu("SELECT id_jenis FROM jenis_keanggotaan WHERE id_jenis = ?", "i", [$id_jenis_target]);
        if (!$jenis) {
            $galat[] = "Jenis keanggotaan tidak ditemukan di basis data.";
        } else {
            // nomor pendaftaran unik, contoh: KAA-20261123-0042
            do {
                $nomor = "KAA-" . date("Ymd") . "-" . str_pad((string) random_int(1, 9999), 4, "0", STR_PAD_LEFT);
            } while (ambil_satu("SELECT id_anggota FROM anggota WHERE nomor_pendaftaran = ?", "s", [$nomor]));

            $hash       = password_hash($sandi, PASSWORD_DEFAULT); // sandi tidak disimpan sebagai teks polos
            $minat_teks = implode(", ", $v["minat"]);
            $id_jenis   = (int) $jenis["id_jenis"];
            $tujuan     = $v["tujuan"] === "" ? null : $v["tujuan"];
            $minat_db   = $minat_teks === "" ? null : $minat_teks;

            try {
                jalankan(
                    "INSERT INTO anggota (nomor_pendaftaran, nama_lengkap, email, username, kata_sandi, telepon, tanggal_lahir, instansi, id_jenis, tujuan, minat)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    "ssssssssiss",
                    [$nomor, $v["nama"], $v["email"], $v["username"], $hash, $v["telepon"], $v["tanggal_lahir"], $v["instansi"], $id_jenis, $tujuan, $minat_db]
                );
                header("Location: login.php?daftar=sukses");
                exit;
            } catch (mysqli_sql_exception $ex) {
                if ($ex->getCode() == 1062) {
                    $galat[] = "Username atau email sudah terdaftar.";
                } else {
                    $galat[] = "Data gagal disimpan ke basis data. Pastikan skrip migrasi tugas 13 sudah dijalankan.";
                }
            }
        }
    }
}

$judul_halaman = "Formulir Pendaftaran - Museum KAA";
$menu_aktif    = "daftar";
$pakai_validasi = true;
include __DIR__ . "/layout/header.php";

function dipilih($a, $b) { return $a === $b ? " selected" : ""; }
function dicentang($a, $b) { return $a === $b ? " checked" : ""; }
?>

  <section class="intro-section">
    <div class="intro-container">
      <div class="intro-text">
        <h2>Formulir Pendaftaran Anggota Baru</h2>
        <p>Daftarkan diri Anda untuk mendapatkan akses penuh ke repositori digital arsip Konferensi Asia Afrika. Data yang dikirim akan langsung tersimpan di basis data.</p>
        <p class="catatan-wajib">Kolom bertanda <span class="required-mark">*</span> wajib diisi.</p>
      </div>
    </div>
  </section>

  <div class="main-layout">
    <main>
      <h2 class="section-title">DATA PENDAFTARAN ANGGOTA</h2>

      <div id="ringkasan-error" class="ringkasan-error" role="alert"<?= empty($galat) ? " hidden" : "" ?>>
        <?php if (!empty($galat)): ?>
          <strong>Pendaftaran belum berhasil:</strong>
          <ul><?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
      </div>

      <form action="formulir.php" method="POST" class="form-pendaftaran" id="form-daftar">

        <div class="form-group">
          <label for="nama">Nama Lengkap <span class="required-mark">*</span></label>
          <input type="text" id="nama" name="nama" value="<?= e($v["nama"]) ?>" placeholder="Contoh: Chelcy Lidya Mirta"
                 pattern="[A-Za-zÀ-ÿ\s'.]{3,60}" title="Nama hanya boleh berisi huruf dan spasi, 3 sampai 60 karakter"
                 autocomplete="name" aria-describedby="hint-nama err-nama" required>
          <span class="form-hint" id="hint-nama">Minimal 3 karakter, hanya huruf dan spasi.</span>
          <span class="error-msg" id="err-nama" aria-live="polite"></span>
        </div>

        <div class="form-group">
          <label for="email">Alamat Email <span class="required-mark">*</span></label>
          <input type="email" id="email" name="email" value="<?= e($v["email"]) ?>" placeholder="nama@contoh.com"
                 autocomplete="email" aria-describedby="hint-email err-email" required>
          <span class="form-hint" id="hint-email">Gunakan email aktif, contoh: nama@contoh.com</span>
          <span class="error-msg" id="err-email" aria-live="polite"></span>
        </div>

        <div class="form-group">
          <label for="username">Username <span class="required-mark">*</span></label>
          <input type="text" id="username" name="username" value="<?= e($v["username"]) ?>" placeholder="Contoh: chelcy_lidya"
                 pattern="[a-z0-9_]{4,20}" title="4 sampai 20 karakter: huruf kecil, angka, atau garis bawah"
                 autocomplete="username" aria-describedby="hint-username err-username" required>
          <span class="form-hint" id="hint-username">Dipakai untuk masuk. 4-20 karakter: huruf kecil, angka, garis bawah.</span>
          <span class="error-msg" id="err-username" aria-live="polite"></span>
        </div>

        <div class="form-group">
          <label for="kata_sandi">Kata Sandi <span class="required-mark">*</span></label>
          <input type="password" id="kata_sandi" name="kata_sandi" minlength="8" autocomplete="new-password"
                 aria-describedby="hint-sandi err-kata_sandi" required>
          <span class="form-hint" id="hint-sandi">Minimal 8 karakter.</span>
          <span class="error-msg" id="err-kata_sandi" aria-live="polite"></span>
        </div>

        <div class="form-group">
          <label for="kata_sandi2">Ulangi Kata Sandi <span class="required-mark">*</span></label>
          <input type="password" id="kata_sandi2" name="kata_sandi2" minlength="8" autocomplete="new-password"
                 aria-describedby="err-kata_sandi2" required>
          <span class="error-msg" id="err-kata_sandi2" aria-live="polite"></span>
        </div>

        <div class="form-group">
          <label for="telepon">Nomor Telepon / WhatsApp <span class="required-mark">*</span></label>
          <input type="tel" id="telepon" name="telepon" value="<?= e($v["telepon"]) ?>" placeholder="Contoh: 081234567890"
                 pattern="08[0-9]{8,11}" title="Diawali 08, lalu 8 sampai 11 angka (tanpa spasi atau tanda hubung)"
                 inputmode="numeric" autocomplete="tel" aria-describedby="hint-telepon err-telepon" required>
          <span class="form-hint" id="hint-telepon">Diawali 08, total 10 sampai 13 angka.</span>
          <span class="error-msg" id="err-telepon" aria-live="polite"></span>
        </div>

        <div class="form-group">
          <label for="tanggal_lahir">Tanggal Lahir <span class="required-mark">*</span></label>
          <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="<?= e($v["tanggal_lahir"]) ?>" min="1920-01-01"
                 aria-describedby="hint-tanggal err-tanggal_lahir" required>
          <span class="form-hint" id="hint-tanggal">Pilih tanggal lewat kalender atau ketik hari / bulan / tahun.</span>
          <span class="error-msg" id="err-tanggal_lahir" aria-live="polite"></span>
        </div>

        <fieldset class="form-group" id="grup-keanggotaan">
          <legend>Jenis Keanggotaan <span class="required-mark">*</span></legend>
          <div class="radio-option">
            <input type="radio" id="pengunjung" name="keanggotaan" value="Pengunjung"<?= dicentang($v["keanggotaan"], "Pengunjung") ?> required>
            <label for="pengunjung">Pengunjung</label>
          </div>
          
          <span class="error-msg" id="err-keanggotaan" aria-live="polite"></span>
        </fieldset>

        <fieldset class="form-group">
          <legend>Minat Kategori Koleksi (boleh lebih dari satu)</legend>
          <?php
          $idMinat = ["Naskah & Dokumen" => "naskah", "Foto & Visual" => "foto", "Audio-Visual" => "audiovisual", "Artefak" => "artefak"];
          foreach ($idMinat as $nilai => $id): ?>
          <div class="checkbox-option">
            <input type="checkbox" id="<?= $id ?>" name="minat[]" value="<?= e($nilai) ?>"<?= in_array($nilai, $v["minat"], true) ? " checked" : "" ?>>
            <label for="<?= $id ?>"><?= e($nilai) ?></label>
          </div>
          <?php endforeach; ?>
        </fieldset>

        <div class="form-group">
          <label for="instansi">Instansi / Lembaga Asal <span class="required-mark">*</span></label>
          <select id="instansi" name="instansi" aria-describedby="err-instansi" required>
            <option value="" disabled<?= $v["instansi"] === "" ? " selected" : "" ?>>-- Pilih instansi asal --</option>
            <option value="Universitas/Perguruan Tinggi"<?= dipilih($v["instansi"], "Universitas/Perguruan Tinggi") ?>>Universitas / Perguruan Tinggi</option>
            <option value="Sekolah"<?= dipilih($v["instansi"], "Sekolah") ?>>Sekolah (SD/SMP/SMA)</option>
            <option value="Lembaga Pemerintah"<?= dipilih($v["instansi"], "Lembaga Pemerintah") ?>>Lembaga Pemerintah</option>
            <option value="Media/Pers"<?= dipilih($v["instansi"], "Media/Pers") ?>>Media / Pers</option>
            <option value="Umum"<?= dipilih($v["instansi"], "Umum") ?>>Umum / Tidak Berafiliasi</option>
            <option value="Lainnya"<?= dipilih($v["instansi"], "Lainnya") ?>>Lainnya</option>
          </select>
          <span class="error-msg" id="err-instansi" aria-live="polite"></span>
        </div>

        <div class="form-group">
          <label for="tujuan">Tujuan Mengakses Arsip (opsional)</label>
          <textarea id="tujuan" name="tujuan" rows="4" maxlength="200"
                    placeholder="Contoh: Mencari referensi untuk tugas akhir tentang Dasa Sila Bandung"
                    aria-describedby="hitung-tujuan"><?= e($v["tujuan"]) ?></textarea>
          <span class="form-hint" id="hitung-tujuan"><span id="jumlah-karakter">0</span> / 200 karakter</span>
        </div>

        <div class="form-group">
          <div class="checkbox-option">
            <input type="checkbox" id="setuju" name="setuju" value="ya" aria-describedby="err-setuju" required>
            <label for="setuju">Saya menyatakan data di atas benar dan bersedia mematuhi tata tertib penggunaan arsip digital Museum KAA. <span class="required-mark">*</span></label>
          </div>
          <span class="error-msg" id="err-setuju" aria-live="polite"></span>
        </div>

        <div class="form-group form-actions">
          <button type="submit" class="btn-primary">Kirim Pendaftaran</button>
          <button type="reset" class="btn-secondary">Atur Ulang</button>
        </div>
      </form>
    </main>

    <aside class="sidebar-purple">
      <div class="sidebar-block">
        <a href="https://maps.google.com/?q=Museum+Konferensi+Asia+Afrika+Bandung" target="_blank" rel="noopener noreferrer">GMAPS LENGKAP</a>
        <div style="margin-top: 10px; border-radius: 6px; overflow: hidden;">
          <iframe
            src="https://www.google.com/maps?q=Museum+Konferensi+Asia+Afrika+Bandung&output=embed"
            width="100%"
            height="190"
            style="border:0;"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
            title="Peta Lokasi Museum KAA">
          </iframe>
        </div>
      </div>

      <div class="sidebar-block">
        <strong>CONTACT PERSON</strong>
        <p style="margin-top: 8px; font-size: 0.9rem; line-height: 1.45;">
          Jl. Asia Afrika No. 65, Braga, Kec. Sumur Bandung, Kota Bandung<br>
          Email: <a href="mailto:humas@museumkaa.id">humas@museumkaa.id</a><br>
          Telepon: (022) 4233564
        </p>
      </div>

      <div class="sidebar-block">
        <strong>SARAN</strong>
        <?php if (!empty($_GET["saran"]) && $_GET["saran"] === "terkirim"): ?>
          <p class="pesan pesan-sukses" style="margin-top: 8px;">Terima kasih, saran Anda sudah terkirim.</p>
        <?php endif; ?>
        <form method="POST" action="proses_saran.php" style="margin-top: 8px; display: flex; flex-direction: column; gap: 8px;">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="text" name="nama_pengirim" placeholder="Nama Anda" required style="padding: 6px 8px; border-radius: 4px; border: 1px solid #ccc;">
          <textarea name="isi_saran" rows="3" placeholder="Tulis saran untuk Museum KAA..." required style="padding: 6px 8px; border-radius: 4px; border: 1px solid #ccc;"></textarea>
          <button type="submit" class="btn-primary">Kirim Saran</button>
        </form>
      </div>
    </aside>
  </div>

<?php include __DIR__ . "/layout/footer.php"; ?>
