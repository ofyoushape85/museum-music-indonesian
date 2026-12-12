<?php
/* =========================================================
   tentang.php | Tentang Kami
   Museum Music Indonesian
   ========================================================= */

include "service/sesi.php";       // sesi login anggota dan petugas
include "service/database.php";   // koneksi MySQL
include "service/fungsi.php";     // fungsi bantu

// Jumlah koleksi untuk daftar layanan
$jumlah_musisi  = hitung("SELECT COUNT(*) FROM koleksi_musisi");
$jumlah_karya   = hitung("SELECT COUNT(*) FROM karya");
$jumlah_konser  = hitung("SELECT COUNT(*) FROM konser WHERE tanggal >= '" . date("Y-m-d") . "'");
$jumlah_artikel = hitung("SELECT COUNT(*) FROM artikel");

$judul_halaman = "Tentang Kami | Museum Music Indonesian";
$kelas_halaman = "page page--inner page--flow";   // kelas pembungkus halaman
$jenis_header  = "dalam";   // bentuk header: beranda, akun, atau dalam
$menu_aktif    = "about";   // menu yang diberi garis bawah: intl, indo, atau about

// Panggil bagian atas halaman (head, logo, nama museum, menu)
include "layout/header.php";
?>

  <!-- ===================== TENTANG KAMI ===================== -->
  <main>
    <h1 class="abs catalog-title"><a href="index.php">Beranda</a> / Tentang Kami</h1>
    <p class="abs catalog-intro">Museum Musik Indonesia adalah museum digital<br>untuk mengenal musisi, karya, dan sejarah musik.</p>

    <?php include "layout/cari.php"; ?>

    <hr class="rule rule--catalog">

    <div class="toolbar">
      <div class="toolbar__filter">
        <p class="toolbar__hitung">Museum musik digital</p>
      </div>
      <nav class="jelajah" aria-label="Kategori lain">
        <a href="katalog.php">Musisi</a>
        <a href="tiket.php">Konser</a>
        <a href="artikel.php">Artikel</a>
      </nav>
    </div>

    <div class="flow">
      <div class="ext-dua">
        <div>
          <h2 class="ext-label">Tentang Museum</h2>
          <p class="ext-teks">Museum Musik Indonesia mengumpulkan informasi tentang musisi Indonesia dan internasional, lengkap dengan biografi, daftar karya, lagu yang bisa diputar, dan artikel pendukung. Koleksi disusun dengan metadata yang seragam agar mudah dibaca, dibandingkan, dan dikutip untuk tugas.</p>
          <p class="ext-teks">Selain koleksi digital, museum menyelenggarakan konser di Auditorium Museum Musik Indonesia. Tiket dapat dibeli langsung di website ini, dan anggota mendapat potongan harga.</p>
          <h2 class="ext-label ext-label--jarak">Layanan</h2>
          <ul class="serupa">
          <li><a href="katalog.php">Katalog musisi</a><span class="ext-kecil"><?= $jumlah_musisi ?> musisi, <?= $jumlah_karya ?> karya</span></li>
          <li><a href="tiket.php">Konser dan tiket</a><span class="ext-kecil"><?= $jumlah_konser ?> konser</span></li>
          <li><a href="akun.php">Keanggotaan</a><span class="ext-kecil">favorit, riwayat tiket, potongan 10%</span></li>
          <li><a href="artikel.php">Artikel untuk belajar</a><span class="ext-kecil"><?= $jumlah_artikel ?> artikel</span></li>
          </ul>
        </div>
        <aside class="ext-samping">
          <h2 class="ext-label">Penyusun Prototipe</h2>
          <dl class="meta">
            <div class="meta__baris"><dt>Nama</dt><dd>Grantino Sentanu Maha Tamtama</dd></div>
            <div class="meta__baris"><dt>NIM</dt><dd>250911724588</dd></div>
            <div class="meta__baris"><dt>Teknologi</dt><dd>HTML, CSS, PHP, dan MySQL</dd></div>
          </dl>
          <h2 class="ext-label ext-label--jarak">Kontak</h2>
          <dl class="meta">
            <div class="meta__baris"><dt>Telepon</dt><dd><a href="tel:+6281216673856">(+62)81216673856</a></dd></div>
            <div class="meta__baris"><dt>Email</dt><dd><a href="mailto:ndotzed@gmail.com">ndotzed@gmail.com</a></dd></div>
          </dl>
        </aside>
      </div>
    </div>
  </main>

<?php
// Panggil bagian bawah halaman (hak cipta, kontak, penutup </body></html>)
include "layout/footer.php";
?>
