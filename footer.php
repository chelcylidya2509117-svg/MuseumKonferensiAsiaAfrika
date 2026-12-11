<?php
// layout/footer.php - Komponen footer: hak cipta dan penutup dokumen HTML
// Jika halaman pemanggil menetapkan $pakai_validasi = true, skrip validasi.js dimuat.
?>

  <!-- Footer -->
  <footer class="site-footer">
    <p>&copy; <?= date('Y') ?> Museum Konferensi Asia Afrika. Seluruh Hak Cipta Dilindungi.</p>
    <p>Jl. Asia Afrika No.65, Braga, Kec. Sumur Bandung, Kota Bandung, Jawa Barat 40111</p>
    <p><strong>chelcy lidya mirta 250911719730</strong></p>
  </footer>

<?php if (!empty($pakai_validasi)) : ?>
  <script src="validasi.js"></script>
<?php endif; ?>

</body>
</html>
