<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . "/fungsi.php";

$daftarKategori = ["Naskah & Dokumen", "Foto & Visual", "Audio-Visual", "Artefak"];
$q        = trim($_GET["q"] ?? "");
$kategori = trim($_GET["kategori"] ?? "");
$baru     = trim($_GET["baru"] ?? "");
$diupdate = trim($_GET["diupdate"] ?? "");
$dihapus  = trim($_GET["dihapus"] ?? "");
$galatGet = trim($_GET["galat"] ?? "");
$isAdmin  = adalah_admin();

if (!in_array($kategori, $daftarKategori, true)) {
    $kategori = "";
}

$sql = "SELECT k.id_koleksi, k.nomor_inventaris, k.judul_koleksi, k.tahun_perolehan,
               k.kategori_koleksi, d.deskripsi, d.hak_akses
        FROM koleksi_arsip AS k
        LEFT JOIN detail_koleksi AS d ON d.id_koleksi = k.id_koleksi
        WHERE 1 = 1";
$tipe  = "";
$param = [];

if ($q !== "") {
    $sql    .= " AND (k.judul_koleksi LIKE ? OR k.nomor_inventaris LIKE ? OR d.deskripsi LIKE ?)";
    $tipe   .= "sss";
    $like    = "%" . $q . "%";
    $param[] = $like;
    $param[] = $like;
    $param[] = $like;
}

if ($kategori !== "") {
    $sql    .= " AND k.kategori_koleksi = ?";
    $tipe   .= "s";
    $param[] = $kategori;
}

$sql .= " ORDER BY k.id_koleksi DESC";
$stmt  = jalankan($sql, $tipe, $param);
$res   = mysqli_stmt_get_result($stmt);
$koleksiList = [];
while ($row = mysqli_fetch_assoc($res)) {
    $koleksiList[] = $row;
}

$sudahLogin    = sudah_login();
$judul_halaman = "Koleksi Digital - Museum KAA";
$menu_aktif    = "koleksi";
include __DIR__ . "/layout/header.php";
?>

  <div class="main-layout">
    <main>
      <h2 class="section-title">KOLEKSI DIGITAL MUSEUM KAA</h2>

      <?php if ($baru !== ""): ?>
        <p class="pesan pesan-sukses">Koleksi <strong><?= e($baru) ?></strong> berhasil ditambahkan ke katalog.</p>
      <?php endif; ?>
      <?php if ($diupdate !== ""): ?>
        <p class="pesan pesan-sukses">Koleksi <strong><?= e($diupdate) ?></strong> berhasil diperbarui.</p>
      <?php endif; ?>
      <?php if ($dihapus !== ""): ?>
        <p class="pesan pesan-sukses">Koleksi <strong><?= e($dihapus) ?></strong> berhasil dihapus.</p>
      <?php endif; ?>
      <?php if ($galatGet === "hapus"): ?>
        <p class="pesan pesan-gagal">Koleksi gagal dihapus karena masih terkait data lain.</p>
      <?php endif; ?>

      <?php if (!$sudahLogin): ?>
        <p class="form-hint">Untuk membuka halaman <strong>Lihat Detail &gt;</strong> koleksi, silakan <a href="login.php?perlu=login">masuk terlebih dahulu</a>.</p>
      <?php endif; ?>

      <form method="GET" action="katalog.php" class="katalog-filter">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari judul, nomor inventaris, atau kata kunci...">
        <select name="kategori">
          <option value="">Semua Kategori</option>
          <?php foreach ($daftarKategori as $kat): ?>
            <option value="<?= e($kat) ?>"<?= $kategori === $kat ? " selected" : "" ?>><?= e($kat) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-primary">Cari</button>
        <?php if ($q !== "" || $kategori !== ""): ?>
          <a href="katalog.php" class="btn-secondary">Reset</a>
        <?php endif; ?>
      </form>

      <div class="katalog-scroll-box">
        <?php if (empty($koleksiList)): ?>
          <p class="pesan pesan-gagal">Koleksi tidak ditemukan.</p>
        <?php else: ?>
          <?php foreach ($koleksiList as $item): ?>
            <?php
              $idKoleksi = (int) $item["id_koleksi"];
              $linkDetail = $sudahLogin
                ? "detail.php?id=" . $idKoleksi
                : "login.php?perlu=login";
              $imgFile = gambar_koleksi(
                $item["nomor_inventaris"],
                $item["kategori_koleksi"] ?? "",
                $idKoleksi
              );
              $ringkasan = $item["deskripsi"] ?? ("Koleksi " . $item["kategori_koleksi"] . " nomor " . $item["nomor_inventaris"]);
            ?>
            <article class="koleksi-card">
              <img src="<?= e($imgFile) ?>" alt="<?= e($item["judul_koleksi"]) ?>" class="koleksi-thumb">
              <div class="koleksi-body">
                <h3><?= e(strtoupper($item["judul_koleksi"])) ?></h3>
                <p class="koleksi-meta"><?= e($item["nomor_inventaris"]) ?> &bull; <?= e($item["kategori_koleksi"]) ?><?= !empty($item["tahun_perolehan"]) ? " &bull; " . e($item["tahun_perolehan"]) : "" ?></p>
                <p class="koleksi-desc"><?= e(mb_strimwidth($ringkasan, 0, 140, "...")) ?></p>
                <a href="<?= e($linkDetail) ?>" class="btn-detail">Lihat Detail &gt;</a>
                <?php if ($isAdmin): ?>
                  <a href="edit_koleksi.php?id=<?= $idKoleksi ?>" class="btn-secondary">Edit</a>
                  <form method="POST" action="hapus_koleksi.php" style="display:inline;" onsubmit="return confirm('Yakin hapus koleksi <?= e($item["nomor_inventaris"]) ?>?');">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="id_koleksi" value="<?= $idKoleksi ?>">
                    <button type="submit" class="btn-danger">Hapus</button>
                  </form>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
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

<?php include __DIR__ . "/layout/footer.php"; ?>