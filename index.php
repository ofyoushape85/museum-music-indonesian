<?php
/* =========================================================
   index.php | Beranda
   Museum Music Indonesian
   Jumlah di navigasi kategori dihitung dari basis data.
   ========================================================= */

include "service/sesi.php";       // sesi login anggota dan petugas
include "service/database.php";   // koneksi MySQL
include "service/fungsi.php";     // fungsi bantu

// Jumlah koleksi untuk navigasi kategori
$hari_ini           = date("Y-m-d");
$jumlah_intl        = hitung("SELECT COUNT(*) FROM koleksi_musisi WHERE kategori_koleksi = 'Musisi Internasional'");
$jumlah_indo        = hitung("SELECT COUNT(*) FROM koleksi_musisi WHERE kategori_koleksi = 'Musisi Indonesia'");
$jumlah_konser      = hitung("SELECT COUNT(*) FROM konser WHERE tanggal >= '$hari_ini'");
$jumlah_artikel     = hitung("SELECT COUNT(*) FROM artikel");

$judul_halaman = "Museum Music Indonesian | Beranda";
$kelas_halaman = "page page--home";   // kelas pembungkus halaman
$jenis_header  = "beranda";   // bentuk header: beranda, akun, atau dalam
$menu_aktif    = "";   // menu yang diberi garis bawah: intl, indo, atau about

// Panggil bagian atas halaman (head, logo, nama museum, menu)
include "layout/header.php";
?>

  <!-- ===================== TRENDING ===================== -->
  <main>
    <a class="album album--1" href="detail.php?id=deftones#karya-deftones-mascara">
      <!-- SLOT GAMBAR: cover album (400 x 400) -->
      <div class="slot album__cover">
        <img src="images/indexdeftones.png" alt="Cover Mascara">
      </div>
      <span class="abs album__title">Mascara</span>
      <span class="abs album__artist">Deftones</span>
    </a>

    <a class="album album--2" href="detail.php?id=creed#karya-creed-one-last-breath">
      <!-- SLOT GAMBAR: cover album (400 x 400) -->
      <div class="slot album__cover">
        <img src="images/indexcreed.png" alt="Cover One Last Breath">
      </div>
      <span class="abs album__title">One Last Breath</span>
      <span class="abs album__artist">Creed</span>
    </a>

    <a class="album album--3" href="detail.php?id=pearl-jam#karya-pearl-jam-even-flow">
      <!-- SLOT GAMBAR: cover album (400 x 400) -->
      <div class="slot album__cover">
        <img src="images/indexpearljam.png" alt="Cover Even Flow">
      </div>
      <span class="abs album__title">Even Flow</span>
      <span class="abs album__artist">Pearl Jam</span>
    </a>

    <a class="album album--4" href="detail.php?id=nickelback#karya-nickelback-how-you-remind-me">
      <!-- SLOT GAMBAR: cover album (400 x 400) -->
      <div class="slot album__cover">
        <img src="images/indexnickel.png" alt="Cover How You Remind Me">
      </div>
      <span class="abs album__title">How You Remind Me</span>
      <span class="abs album__artist">Nickelback</span>
    </a>

    <h2 class="abs trending-title">TRENDING NOW</h2>
    <p class="abs trending-text">Temukan lagu dan musisi yang sedang banyak dibicarakan.<br>Dari rilisan terbaru hingga lagu yang kembali populer, lihat<br>perkembangan musik yang sedang menarik perhatian<br>pendengar.</p>

    <!-- Navigasi kategori untuk pengunjung umum dan siswa -->
    <nav class="kategori-nav" aria-labelledby="judul-kategori">
      <h2 class="kategori-nav__judul" id="judul-kategori">JELAJAHI KATEGORI</h2>
      <ul class="kategori-nav__daftar">
        <li><a href="katalog.php">Musisi Internasional <span class="kategori-nav__hitung"><?= $jumlah_intl ?> musisi</span></a></li>
        <li><a href="katalog.php?kat=indonesia">Musisi Indonesia <span class="kategori-nav__hitung"><?= $jumlah_indo ?> musisi</span></a></li>
        <li><a href="tiket.php">Konser dan Tiket <span class="kategori-nav__hitung"><?= $jumlah_konser ?> konser</span></a></li>
        <li><a href="artikel.php">Artikel untuk Belajar <span class="kategori-nav__hitung"><?= $jumlah_artikel ?> artikel</span></a></li>
      </ul>
    </nav>
  </main>

<?php
// Panggil bagian bawah halaman (hak cipta, kontak, penutup </body></html>)
include "layout/footer.php";
?>
