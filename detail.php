<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . "/fungsi.php";
wajib_login();

$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
$data = null;
if ($id > 0) {
    $data = ambil_satu(
        "SELECT k.id_koleksi, k.nomor_inventaris, k.judul_koleksi, k.tahun_perolehan,
                k.kategori_koleksi, d.deskripsi, d.peristiwa, d.tanggal_peristiwa,
                d.lokasi, d.format_digital, d.bahasa, d.pencipta, d.hak_akses
         FROM koleksi_arsip AS k
         LEFT JOIN detail_koleksi AS d ON d.id_koleksi = k.id_koleksi
         WHERE k.id_koleksi = ? LIMIT 1",
        "i",
        [$id]
    );
}

$judul_halaman = $data ? ($data["judul_koleksi"] . " - Museum KAA") : "Detail Koleksi - Museum KAA";
$menu_aktif    = "koleksi";
include __DIR__ . "/layout/header.php";
?>

  <div class="main-layout">
    <main>
      <h2 class="section-title">DETAIL KOLEKSI ARSIP</h2>

      <?php if (!$data): ?>
        <p class="pesan pesan-gagal">Data detail koleksi tidak ditemukan.</p>
        <p><a href="katalog.php" class="btn-primary">Kembali ke Katalog</a></p>
      <?php else: ?>
        <div class="detail-info-card" style="margin-top: 20px; padding: 20px; border-radius: 10px; background: #fff; border: 1px solid #e5dfd5; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
          <div style="margin-bottom: 18px; text-align: center; background: #faf7f2; padding: 12px; border-radius: 8px; border: 1px solid #eee6dc;">
        <img
          src="<?= e(gambar_koleksi($data["nomor_inventaris"] ?? "", $data["kategori_koleksi"] ?? "", (int) ($data["id_koleksi"] ?? 0))) ?>"
          alt="<?= e($data["judul_koleksi"] ?? "Gambar Koleksi") ?>"
          style="max-width: 100%; max-height: 360px; width: auto; height: auto; border-radius: 6px; display: inline-block;">
      </div>
  <h3 style="margin-top: 0; margin-bottom: 10px; font-size: 1.35rem; color: #2b1e16;">
    <?= e($data["judul_koleksi"] ?? "") ?>
  </h3>

  <p style="margin-top: 0; margin-bottom: 18px; line-height: 1.65; color: #3d332c;">
    <?= nl2br(e($data["deskripsi"] ?? "")) ?>
  </p>

  <table class="detail-meta-table" style="width: 100%; border-collapse: collapse; font-size: 0.95rem;">
    <tbody>
      <tr>
        <td style="padding: 9px 12px; border-top: 1px solid #eee6dc; font-weight: 600; width: 210px; color: #5c2d16;">Nomor Inventaris</td>
        <td style="padding: 9px 12px; border-top: 1px solid #eee6dc;"><?= e($data["nomor_inventaris"] ?? "-") ?></td>
      </tr>
      <tr>
        <td style="padding: 9px 12px; border-top: 1px solid #eee6dc; font-weight: 600; color: #5c2d16;">Kategori</td>
        <td style="padding: 9px 12px; border-top: 1px solid #eee6dc;"><?= e($data["kategori_koleksi"] ?? "-") ?></td>
      </tr>
      <tr>
        <td style="padding: 9px 12px; border-top: 1px solid #eee6dc; font-weight: 600; color: #5c2d16;">Tahun Perolehan</td>
        <td style="padding: 9px 12px; border-top: 1px solid #eee6dc;"><?= e($data["tahun_perolehan"] ?? "-") ?></td>
      </tr>
      <tr>
        <td style="padding: 9px 12px; border-top: 1px solid #eee6dc; font-weight: 600; color: #5c2d16;">Peristiwa</td>
        <td style="padding: 9px 12px; border-top: 1px solid #eee6dc;"><?= e($data["peristiwa"] ?? "-") ?></td>
      </tr>
      <tr>
        <td style="padding: 9px 12px; border-top: 1px solid #eee6dc; font-weight: 600; color: #5c2d16;">Tanggal Peristiwa</td>
        <td style="padding: 9px 12px; border-top: 1px solid #eee6dc;"><?= e($data["tanggal_peristiwa"] ?? "-") ?></td>
      </tr>
      <tr>
        <td style="padding: 9px 12px; border-top: 1px solid #eee6dc; font-weight: 600; color: #5c2d16;">Lokasi</td>
        <td style="padding: 9px 12px; border-top: 1px solid #eee6dc;"><?= e($data["lokasi"] ?? "-") ?></td>
      </tr>
      <tr>
        <td style="padding: 9px 12px; border-top: 1px solid #eee6dc; font-weight: 600; color: #5c2d16;">Format Digital</td>
        <td style="padding: 9px 12px; border-top: 1px solid #eee6dc;"><?= e($data["format_digital"] ?? "-") ?></td>
      </tr>
      <tr>
        <td style="padding: 9px 12px; border-top: 1px solid #eee6dc; font-weight: 600; color: #5c2d16;">Bahasa</td>
        <td style="padding: 9px 12px; border-top: 1px solid #eee6dc;"><?= e($data["bahasa"] ?: "-") ?></td>
      </tr>
      <tr>
        <td style="padding: 9px 12px; border-top: 1px solid #eee6dc; font-weight: 600; color: #5c2d16;">Pencipta</td>
        <td style="padding: 9px 12px; border-top: 1px solid #eee6dc;"><?= e($data["pencipta"] ?: "-") ?></td>
      </tr>
      <tr>
        <td style="padding: 9px 12px; border-top: 1px solid #eee6dc; border-bottom: 1px solid #eee6dc; font-weight: 600; color: #5c2d16;">Hak Akses</td>
        <td style="padding: 9px 12px; border-top: 1px solid #eee6dc; border-bottom: 1px solid #eee6dc;"><?= e($data["hak_akses"] ?? "-") ?></td>
      </tr>
    </tbody>
  </table>
</div>
      <?php endif; ?>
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