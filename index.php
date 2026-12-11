<?php
// index.php - Beranda. Koleksi unggulan dibaca dari MySQL (3 koleksi publik terurut nomor inventaris).
require_once __DIR__ . "/fungsi.php";

$stmt = jalankan(
    "SELECT k.id_koleksi, k.nomor_inventaris, k.judul_koleksi, k.tahun_perolehan, k.kategori_koleksi,
            d.peristiwa, d.tanggal_peristiwa, d.lokasi, d.deskripsi
     FROM koleksi_arsip AS k
     INNER JOIN detail_koleksi AS d ON k.id_koleksi = d.id_koleksi
     WHERE d.hak_akses = ?
       AND (k.kategori_koleksi = ? OR k.kategori_koleksi = ?)
     ORDER BY k.nomor_inventaris ASC
     LIMIT 3",
    "sss",
    ["Terbuka untuk publik", "Naskah & Dokumen", "Foto & Visual"]
);
$unggulan = mysqli_stmt_get_result($stmt);

$judul_halaman = "Museum KAA - Repositori Digital";
$menu_aktif    = "beranda";
include __DIR__ . "/layout/header.php";
?>

  <section class="intro-section">
    <div class="intro-container">
      <div class="intro-text">
        <h2>Selamat Datang Di Museum Konferensi Asia Afrika (KAA)</h2>
        <p>Konferensi Asia Afrika (KAA) adalah pertemuan tingkat tinggi yang diselenggarakan pada 18–24 April 1955 di Gedung Merdeka, Bandung.</p>
        <p>Platform ini bertujuan untuk menyimpan arsip dan koleksi bersejarah mengenai Konferensi Asia Afrika secara digital dan dapat diakses secara fleksibel.</p>
        <br>
        <a href="katalog.php" class="btn-primary">JELAJAHI ARSIP</a>
      </div>
      <div class="intro-image">
        <img src="banner.jpg" alt="Foto Gedung Merdeka KAA">
      </div>
    </div>
  </section>

  <div class="main-layout">

    <main>
      <h2 class="section-title">KOLEKSI ARSIP UNGGULAN</h2>

      <div class="koleksi-list">
        <?php while ($u = mysqli_fetch_assoc($unggulan)): ?>
        <article class="koleksi-item">
          <div class="item-image">
            <img src="<?= e(gambar_koleksi($u["nomor_inventaris"], $u["kategori_koleksi"] ?? "", (int) $u["id_koleksi"])) ?>" alt="<?= e($u["judul_koleksi"]) ?>">
          </div>
          <div class="item-content">
            <h3><?= e(strtoupper($u["judul_koleksi"])) ?></h3>
            <p><?= e(mb_strimwidth($u["deskripsi"], 0, 120, "...")) ?></p>
            <br>
            <a href="detail.php?id=<?= (int) $u["id_koleksi"] ?>" class="btn-primary">Lihat Detail &gt;</a>
          </div>
        </article>
        <?php endwhile; ?>
      </div>
    </main>

    <aside class="sidebar-purple" style="position: relative; z-index: 999;">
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
          Telepon: 089668237319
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
