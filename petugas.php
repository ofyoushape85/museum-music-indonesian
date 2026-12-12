<?php
/* =========================================================
   petugas.php | Panel Petugas
   Museum Music Indonesian
   Halaman awal petugas setelah masuk. Isinya ringkasan
   jumlah data, tombol menuju empat formulir tambah data,
   data terbaru, dan karya yang belum punya pemutar Spotify.
   ========================================================= */

include "service/cek_login.php";  // hanya petugas yang sudah masuk
include "service/database.php";   // koneksi MySQL
include "service/fungsi.php";     // fungsi bantu

// 1. Jumlah data di setiap tabel utama
$hari_ini = date("Y-m-d");
$jumlah = [
    "Musisi"           => hitung("SELECT COUNT(*) FROM koleksi_musisi"),
    "Album dan lagu"   => hitung("SELECT COUNT(*) FROM karya"),
    "Konser mendatang" => hitung("SELECT COUNT(*) FROM konser WHERE tanggal >= '$hari_ini'"),
    "Artikel"          => hitung("SELECT COUNT(*) FROM artikel"),
    "Anggota"          => hitung("SELECT COUNT(*) FROM anggota"),
    "Pesanan tiket"    => hitung("SELECT COUNT(*) FROM pesanan"),
];

// 2. Data terbaru
$musisi_baru  = ambil_semua("SELECT slug, judul_koleksi, nomor_inventaris, kategori_koleksi FROM koleksi_musisi ORDER BY id_koleksi DESC LIMIT 5");
$pesanan_baru = ambil_semua("SELECT pesanan.kode_pesanan, pesanan.nama_pemesan, pesanan.jumlah_tiket, konser.judul
                             FROM pesanan JOIN konser ON konser.kode_konser = pesanan.kode_konser
                             ORDER BY pesanan.tanggal_pesan DESC LIMIT 5");

// 3. Karya yang belum punya ID Spotify (tombolnya masih membuka pencarian Spotify)
$tanpa_spotify = ambil_semua("SELECT karya.id_karya, karya.slug, karya.judul, karya.jenis, karya.tahun, koleksi_musisi.slug AS slug_musisi, koleksi_musisi.judul_koleksi
                              FROM karya JOIN koleksi_musisi ON koleksi_musisi.nomor_inventaris = karya.nomor_inventaris
                              WHERE karya.spotify_id IS NULL OR karya.spotify_id = ''
                              ORDER BY koleksi_musisi.judul_koleksi, karya.tahun");

$judul_halaman = "Panel Petugas | Museum Music Indonesian";
$kelas_halaman = "page page--inner page--flow";   // kelas pembungkus halaman
$jenis_header  = "dalam";   // bentuk header: beranda, akun, atau dalam
$menu_aktif    = "";

// Panggil bagian atas halaman (head, logo, nama museum, menu)
include "layout/header.php";
?>

  <!-- ===================== PANEL PETUGAS ===================== -->
  <main>
    <h1 class="abs catalog-title"><a href="index.php">Beranda</a> / Panel Petugas</h1>
    <p class="abs catalog-intro">Masuk sebagai <?= e($_SESSION["petugas_nama"]) ?>.<br>Semua data yang ditambahkan di sini langsung tampil di website.</p>

    <hr class="rule rule--catalog">

    <div class="toolbar">
      <div class="toolbar__filter">
        <p class="toolbar__hitung">Tanggal hari ini: <?= tanggal_indo($hari_ini) ?></p>
      </div>
      <nav class="jelajah" aria-label="Menu petugas">
        <a href="daftar_koleksi.php">Data Koleksi</a>
        <a href="katalog.php?kat=semua">Lihat Website</a>
        <a href="keluar.php">Keluar</a>
      </nav>
    </div>
  </main>

  <div class="flow">
    <!-- Ringkasan jumlah data -->
    <section class="ext-bagian ext-bagian--pertama" aria-labelledby="judul-ringkas">
      <h2 class="ext-label" id="judul-ringkas">Isi Basis Data</h2>
      <ul class="statistik statistik--enam">
        <?php foreach ($jumlah as $label => $angka) { ?>
        <li><span class="statistik__kotak"><span class="statistik__angka"><?= $angka ?></span><span class="statistik__label"><?= $label ?></span></span></li>
        <?php } ?>
      </ul>
    </section>

    <!-- Empat formulir tambah data -->
    <section class="ext-bagian" aria-labelledby="judul-tambah">
      <h2 class="ext-label" id="judul-tambah">Tambah, Edit, dan Hapus Data</h2>
      <ul class="aksi-grid">
        <li class="aksi-kartu">
          <h3 class="aksi-kartu__judul">Musisi</h3>
          <p class="ext-teks">Profil lengkap: foto, biografi, genre, anggota, dan album atau lagu pertama. Halaman profil dan kartu katalog terbit otomatis.</p>
          <div class="ext-aksi"><a class="tombol-emas" href="tambah_koleksi.php">Tambah Musisi</a><a class="tombol-garis" href="daftar_koleksi.php#data-musisi">Edit atau Hapus</a></div>
        </li>
        <li class="aksi-kartu">
          <h3 class="aksi-kartu__judul">Album dan Lagu</h3>
          <p class="ext-teks">Tambahkan karya ke musisi yang sudah ada. Tempel tautan Spotify agar tombol putar langsung berfungsi.</p>
          <div class="ext-aksi"><a class="tombol-emas" href="tambah_karya.php">Tambah Karya</a><a class="tombol-garis" href="daftar_koleksi.php#data-karya">Edit atau Hapus</a></div>
        </li>
        <li class="aksi-kartu">
          <h3 class="aksi-kartu__judul">Konser</h3>
          <p class="ext-teks">Jadwal, harga Reguler dan VIP, foto, dan musisi yang tampil. Konser langsung bisa dipesan di halaman tiket.</p>
          <div class="ext-aksi"><a class="tombol-emas" href="tambah_konser.php">Tambah Konser</a><a class="tombol-garis" href="daftar_koleksi.php#data-konser">Edit atau Hapus</a></div>
        </li>
        <li class="aksi-kartu">
          <h3 class="aksi-kartu__judul">Artikel</h3>
          <p class="ext-teks">Tulis artikel lengkap dengan ringkasan, poin penting, musisi, dan genre terkait.</p>
          <div class="ext-aksi"><a class="tombol-emas" href="tambah_artikel.php">Tulis Artikel</a><a class="tombol-garis" href="daftar_koleksi.php#data-artikel">Edit atau Hapus</a></div>
        </li>
      </ul>
    </section>

    <!-- Data terbaru -->
    <section class="ext-bagian ext-dua" aria-label="Data terbaru">
      <div>
        <h2 class="ext-label">Musisi Terbaru</h2>
        <ul class="serupa">
          <?php foreach ($musisi_baru as $musisi) { ?>
          <li><a href="detail.php?id=<?= e($musisi["slug"]) ?>"><?= e($musisi["judul_koleksi"]) ?></a><span class="ext-kecil"><?= e($musisi["nomor_inventaris"]) ?> · <?= e($musisi["kategori_koleksi"]) ?></span></li>
          <?php } ?>
        </ul>
        <p class="ext-teks ext-tautan"><a href="daftar_koleksi.php">Lihat semua data koleksi</a></p>
      </div>
      <div class="ext-samping">
        <h2 class="ext-label">Pesanan Tiket Terbaru</h2>
        <?php if (count($pesanan_baru) == 0) { ?>
        <p class="ext-teks">Belum ada pesanan.</p>
        <?php } else { ?>
        <ul class="serupa">
          <?php foreach ($pesanan_baru as $pesanan) { ?>
          <li><span><?= e($pesanan["nama_pemesan"]) ?></span><span class="ext-kecil"><?= e($pesanan["jumlah_tiket"]) ?> tiket · <?= e($pesanan["judul"]) ?></span></li>
          <?php } ?>
        </ul>
        <?php } ?>
      </div>
    </section>

    <!-- Karya tanpa pemutar -->
    <section class="ext-bagian" aria-labelledby="judul-spotify">
      <h2 class="ext-label" id="judul-spotify">Karya Belum Punya Pemutar Spotify</h2>
      <?php if (count($tanpa_spotify) == 0) { ?>
      <p class="ext-teks">Semua album dan lagu sudah punya pemutar Spotify.</p>
      <?php } else { ?>
      <p class="ext-kecil ext-petunjuk">Karya di bawah ini belum tersedia di Spotify atau belum ditemukan versi resminya. Tombol putarnya membuka pencarian Spotify sampai ID Spotify diisi.</p>
      <ul class="favorit-daftar">
        <?php foreach ($tanpa_spotify as $karya) { ?>
        <li class="favorit">
          <span class="favorit__tipe"><?= e($karya["jenis"]) ?></span>
          <a class="favorit__judul" href="detail.php?id=<?= e($karya["slug_musisi"]) ?>#karya-<?= e($karya["slug"]) ?>"><?= e($karya["judul"]) ?></a>
          <span class="favorit__meta"><?= e($karya["judul_koleksi"]) ?> · <?= e($karya["tahun"]) ?></span>
          <span class="favorit__aksi"><a class="tombol-garis tombol-kecil" href="tambah_karya.php?edit=<?= (int) $karya["id_karya"] ?>">Isi Spotify</a></span>
        </li>
        <?php } ?>
      </ul>
      <?php } ?>
    </section>
  </div>

<?php
// Panggil bagian bawah halaman (hak cipta, kontak, penutup </body></html>)
include "layout/footer.php";
?>
