<?php
/* =========================================================
   daftar_koleksi.php | Data Koleksi
   Museum Music Indonesian
   View: membaca empat tabel utama dengan SELECT, lalu mencetak
   setiap baris dengan perulangan dan mysqli_fetch_assoc().
   Tab Musisi, Karya, Konser, dan Artikel dipilih lewat :target
   (tanpa JavaScript). Petugas yang sudah masuk mendapat tombol
   Edit dan Hapus di setiap baris.
   ========================================================= */

include "service/sesi.php";        // untuk mengetahui apakah petugas sudah masuk
include "service/database.php";    // koneksi MySQL
include "service/fungsi.php";      // fungsi bantu

// 1. Musisi beserta genre dan jumlah karyanya (data terbaru paling atas)
$sql = "SELECT
            koleksi_musisi.nomor_inventaris,
            koleksi_musisi.slug,
            koleksi_musisi.judul_koleksi,
            koleksi_musisi.kategori_koleksi,
            koleksi_musisi.jenis_musisi,
            koleksi_musisi.asal,
            koleksi_musisi.tahun_mulai_aktif,
            GROUP_CONCAT(genre.nama_genre ORDER BY genre.nama_genre SEPARATOR ', ') AS daftar_genre,
            (SELECT COUNT(*) FROM karya WHERE karya.nomor_inventaris = koleksi_musisi.nomor_inventaris) AS jumlah_karya
        FROM koleksi_musisi
        LEFT JOIN koleksi_genre ON koleksi_genre.nomor_inventaris = koleksi_musisi.nomor_inventaris
        LEFT JOIN genre ON genre.id_genre = koleksi_genre.id_genre
        GROUP BY koleksi_musisi.id_koleksi
        ORDER BY koleksi_musisi.id_koleksi DESC";
$hasil = mysqli_query($koneksi, $sql);
if (!$hasil) {
    die("Kueri gagal: " . mysqli_error($koneksi));
}
$jumlah = mysqli_num_rows($hasil);

// 2. Karya, konser, dan artikel
$daftar_karya   = ambil_semua("SELECT karya.*, koleksi_musisi.judul_koleksi, koleksi_musisi.slug AS slug_musisi
                               FROM karya JOIN koleksi_musisi ON koleksi_musisi.nomor_inventaris = karya.nomor_inventaris
                               ORDER BY koleksi_musisi.judul_koleksi, karya.tahun, karya.urutan");
$daftar_konser  = ambil_semua("SELECT konser.*, (SELECT COUNT(*) FROM pesanan WHERE pesanan.kode_konser = konser.kode_konser) AS jumlah_pesanan
                               FROM konser ORDER BY konser.tanggal");
$daftar_artikel = ambil_semua("SELECT * FROM artikel ORDER BY id_artikel DESC");
$musisi_konser  = musisi_per_konser();

// Nomor inventaris yang baru disimpan (baris diberi warna emas)
$baru = $_GET["baru"] ?? "";

$judul_halaman = "Data Koleksi | Museum Music Indonesian";
$kelas_halaman = "page page--inner page--flow";   // kelas pembungkus halaman
$jenis_header  = "dalam";   // bentuk header: beranda, akun, atau dalam
$menu_aktif    = "";   // menu yang diberi garis bawah

// Panggil bagian atas halaman (head, logo, nama museum, menu)
include "layout/header.php";
?>

  <!-- ===================== DATA KOLEKSI ===================== -->
  <main>
    <!-- Penanda tab. Tab yang dipilih ditandai lewat :target (lihat DATA KOLEKSI di style.css) -->
    <span class="tanda" id="data-karya"></span>
    <span class="tanda" id="data-konser"></span>
    <span class="tanda" id="data-artikel"></span>

    <h1 class="abs catalog-title"><a href="index.php">Beranda</a> / Data Koleksi</h1>
    <p class="abs catalog-intro">Seluruh data koleksi di basis data museum.<br><?= $petugas_masuk ? "Pilih Edit atau Hapus di setiap baris untuk mengelola data." : "Data dibaca langsung dari MySQL setiap kali halaman dibuka." ?></p>

    <hr class="rule rule--catalog">

    <div class="toolbar">
      <div class="tabs" role="group" aria-label="Pilih jenis data">
        <a class="tab tab--semua" href="#data-musisi">Musisi <span class="tab__hitung"><?= $jumlah ?></span></a>
        <a class="tab" href="#data-karya">Karya <span class="tab__hitung"><?= count($daftar_karya) ?></span></a>
        <a class="tab" href="#data-konser">Konser <span class="tab__hitung"><?= count($daftar_konser) ?></span></a>
        <a class="tab" href="#data-artikel">Artikel <span class="tab__hitung"><?= count($daftar_artikel) ?></span></a>
      </div>
      <nav class="jelajah" aria-label="Kategori lain">
        <?php if ($petugas_masuk) { ?>
        <a href="petugas.php">Panel Petugas</a>
        <?php } else { ?>
        <a href="masuk.php">Masuk Petugas</a>
        <?php } ?>
        <a href="katalog.php?kat=semua">Musisi</a>
      </nav>
    </div>
  </main>

  <div class="flow">
    <?php if ($baru != "") { ?>
    <p class="kotak-berhasil">Koleksi <?= e($baru) ?> berhasil disimpan ke basis data.</p>
    <?php } ?>

    <!-- ========== TAB MUSISI ========== -->
    <section class="data-bagian data-bagian--musisi" id="data-musisi" aria-label="Data musisi">
      <?php if ($petugas_masuk) { ?>
      <p class="ext-aksi"><a class="tombol-emas" href="tambah_koleksi.php">Tambah Musisi</a></p>
      <?php } ?>
      <div class="banding-gulir">
        <table class="tabel-koleksi">
          <thead>
            <tr>
              <th>No. Inventaris</th>
              <th>Nama Musisi</th>
              <th>Kategori</th>
              <th>Jenis</th>
              <th>Genre</th>
              <th>Asal</th>
              <th>Mulai Aktif</th>
              <th>Karya</th>
              <?php if ($petugas_masuk) { ?><th>Aksi</th><?php } ?>
            </tr>
          </thead>
          <tbody>
            <?php while ($baris = mysqli_fetch_assoc($hasil)) { ?>
            <tr class="<?= $baris["nomor_inventaris"] == $baru ? "baris-baru" : "" ?>">
              <td><?= e($baris["nomor_inventaris"]) ?></td>
              <td><a href="detail.php?id=<?= urlencode($baris["slug"]) ?>"><?= e($baris["judul_koleksi"]) ?></a></td>
              <td><?= e($baris["kategori_koleksi"]) ?></td>
              <td><?= e($baris["jenis_musisi"]) ?></td>
              <td><?= e($baris["daftar_genre"] ?? "-") ?></td>
              <td><?= e($baris["asal"]) ?></td>
              <td><?= e($baris["tahun_mulai_aktif"] ?? "-") ?></td>
              <td><?= $baris["jumlah_karya"] ?></td>
              <?php if ($petugas_masuk) { ?>
              <td class="tabel-aksi">
                <a class="tombol-garis tombol-kecil" href="tambah_koleksi.php?edit=<?= urlencode($baris["nomor_inventaris"]) ?>">Edit</a>
                <a class="tombol-garis tombol-kecil tombol-hapus" href="hapus.php?jenis=musisi&amp;kode=<?= urlencode($baris["nomor_inventaris"]) ?>">Hapus</a>
              </td>
              <?php } ?>
            </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </section>

    <!-- ========== TAB KARYA ========== -->
    <section class="data-bagian data-bagian--karya" aria-label="Data karya">
      <?php if ($petugas_masuk) { ?>
      <p class="ext-aksi"><a class="tombol-emas" href="tambah_karya.php">Tambah Karya</a></p>
      <?php } ?>
      <div class="banding-gulir">
        <table class="tabel-koleksi">
          <thead>
            <tr>
              <th>Musisi</th>
              <th>Judul</th>
              <th>Jenis</th>
              <th>Album</th>
              <th>Tahun</th>
              <th>Spotify</th>
              <?php if ($petugas_masuk) { ?><th>Aksi</th><?php } ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($daftar_karya as $karya) { ?>
            <tr>
              <td><?= e($karya["judul_koleksi"]) ?></td>
              <td><a href="detail.php?id=<?= urlencode($karya["slug_musisi"]) ?>#karya-<?= e($karya["slug"]) ?>"><?= e($karya["judul"]) ?></a></td>
              <td><?= e($karya["jenis"]) ?><?= $karya["urutan_diskografi"] ? " · Diskografi " . $karya["urutan_diskografi"] : "" ?></td>
              <td><?= e($karya["album"] ?: "-") ?></td>
              <td><?= e($karya["tahun"]) ?></td>
              <td><?= $karya["spotify_id"] ? "Ada" : "Belum" ?></td>
              <?php if ($petugas_masuk) { ?>
              <td class="tabel-aksi">
                <a class="tombol-garis tombol-kecil" href="tambah_karya.php?edit=<?= (int) $karya["id_karya"] ?>">Edit</a>
                <a class="tombol-garis tombol-kecil tombol-hapus" href="hapus.php?jenis=karya&amp;kode=<?= (int) $karya["id_karya"] ?>">Hapus</a>
              </td>
              <?php } ?>
            </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </section>

    <!-- ========== TAB KONSER ========== -->
    <section class="data-bagian data-bagian--konser" aria-label="Data konser">
      <?php if ($petugas_masuk) { ?>
      <p class="ext-aksi"><a class="tombol-emas" href="tambah_konser.php">Tambah Konser</a></p>
      <?php } ?>
      <div class="banding-gulir">
        <table class="tabel-koleksi">
          <thead>
            <tr>
              <th>Kode</th>
              <th>Judul</th>
              <th>Jadwal</th>
              <th>Musisi</th>
              <th>Harga</th>
              <th>Pesanan</th>
              <?php if ($petugas_masuk) { ?><th>Aksi</th><?php } ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($daftar_konser as $konser) { ?>
            <tr>
              <td><?= e($konser["kode_konser"]) ?></td>
              <td><a href="tiket.php#konser-<?= e($konser["kode_konser"]) ?>"><?= e($konser["judul"]) ?></a></td>
              <td><?= tanggal_indo($konser["tanggal"], false) ?>, <?= jam_indo($konser["jam"]) ?><?= $konser["tanggal"] < date("Y-m-d") ? " (sudah lewat)" : "" ?></td>
              <td><?= e(implode(", ", array_merge(array_column($musisi_konser[$konser["kode_konser"]] ?? [], "judul_koleksi"), pisah_musisi_tamu($konser["musisi_tamu"] ?? ""))) ?: "-") ?></td>
              <td><?= rupiah($konser["harga_reguler"]) ?> / <?= rupiah($konser["harga_vip"]) ?></td>
              <td><?= $konser["jumlah_pesanan"] ?></td>
              <?php if ($petugas_masuk) { ?>
              <td class="tabel-aksi">
                <a class="tombol-garis tombol-kecil" href="tambah_konser.php?edit=<?= urlencode($konser["kode_konser"]) ?>">Edit</a>
                <a class="tombol-garis tombol-kecil tombol-hapus" href="hapus.php?jenis=konser&amp;kode=<?= urlencode($konser["kode_konser"]) ?>">Hapus</a>
              </td>
              <?php } ?>
            </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </section>

    <!-- ========== TAB ARTIKEL ========== -->
    <section class="data-bagian data-bagian--artikel" aria-label="Data artikel">
      <?php if ($petugas_masuk) { ?>
      <p class="ext-aksi"><a class="tombol-emas" href="tambah_artikel.php">Tulis Artikel</a></p>
      <?php } ?>
      <div class="banding-gulir">
        <table class="tabel-koleksi">
          <thead>
            <tr>
              <th>Nomor</th>
              <th>Judul</th>
              <th>Topik</th>
              <th>Lama Baca</th>
              <th>Terbit</th>
              <?php if ($petugas_masuk) { ?><th>Aksi</th><?php } ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($daftar_artikel as $artikel) { ?>
            <tr>
              <td><?= e($artikel["nomor_artikel"]) ?></td>
              <td><a href="artikel.php?id=<?= urlencode($artikel["slug"]) ?>"><?= e($artikel["judul"]) ?></a></td>
              <td><?= e($artikel["topik"]) ?></td>
              <td><?= e($artikel["menit_baca"]) ?> menit</td>
              <td><?= tanggal_indo($artikel["tanggal_terbit"], false) ?></td>
              <?php if ($petugas_masuk) { ?>
              <td class="tabel-aksi">
                <a class="tombol-garis tombol-kecil" href="tambah_artikel.php?edit=<?= (int) $artikel["id_artikel"] ?>">Edit</a>
                <a class="tombol-garis tombol-kecil tombol-hapus" href="hapus.php?jenis=artikel&amp;kode=<?= (int) $artikel["id_artikel"] ?>">Hapus</a>
              </td>
              <?php } ?>
            </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>

<?php
// Panggil bagian bawah halaman (hak cipta, kontak, penutup </body></html>)
include "layout/footer.php";
?>
