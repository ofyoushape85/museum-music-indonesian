<?php
/* =========================================================
   layout/footer.php
   Bagian bawah setiap halaman: logo, hak cipta, kontak,
   saran pencarian dari basis data, lalu penutup
   </div></body></html>.
   ========================================================= */

// Saran kata kunci untuk kolom pencarian, diambil dari tabel koleksi
$saran_cari = [];
if (isset($koneksi)) {
    foreach (["SELECT judul_koleksi AS teks FROM koleksi_musisi ORDER BY judul_koleksi",
              "SELECT judul AS teks FROM karya WHERE jenis = 'Album' ORDER BY judul",
              "SELECT judul AS teks FROM artikel ORDER BY judul",
              "SELECT judul AS teks FROM konser ORDER BY tanggal"] as $sql_saran) {
        $hasil_saran = mysqli_query($koneksi, $sql_saran);
        if (!$hasil_saran) {
            continue;
        }
        while ($baris_saran = mysqli_fetch_assoc($hasil_saran)) {
            $saran_cari[$baris_saran["teks"]] = true;   // kunci array mencegah saran ganda
        }
    }
}
?>
  <footer class="kaki">
    <hr class="rule rule--footer-top">

    <!-- SLOT GAMBAR: logo footer (145 x 111) -->
    <div class="slot slot--logo footer-logo">
      <img src="images/logo.png" alt="Logo Museum Musik Indonesia">
    </div>
    <p class="abs footer-name">Museum Musik Indonesia</p>
    <p class="abs footer-tagline">Lembaga Musik &amp; Kreatif Indonesia</p>

    <h3 class="abs footer-head footer-head--copy">HAK CIPTA</h3>
    <!-- Tahun dicetak otomatis oleh PHP -->
    <p class="abs footer-line footer-line--copy-1"><?= date("Y") ?> Museum Musik Indonesia</p>
    <p class="abs footer-line footer-line--copy-2">Seluruh hak cipta dilindungi undang-undang.</p>

    <h3 class="abs footer-head footer-head--contact">KONTAK KAMI</h3>
    <a class="abs footer-line footer-line--phone" href="tel:+6281216673856">(+62)81216673856</a>
    <a class="abs footer-line footer-line--email" href="mailto:ndotzed@gmail.com">ndotzed@gmail.com</a>

    <hr class="rule rule--footer-bottom">
    <p class="abs footer-credit">Kepemilikan Resmi: Museum Musik Indonesia - Grantino Sentanu Maha Tamtama - NIM:250911724588</p>
  </footer>

  <!-- Saran kata kunci untuk kolom pencarian (atribut list="saran-cari") -->
  <datalist id="saran-cari">
  <?php foreach ($saran_cari as $teks_saran => $ada) { ?>
  <option value="<?= htmlspecialchars($teks_saran) ?>"></option>
  <?php } ?>
  </datalist>

</div>
</body>
</html>
