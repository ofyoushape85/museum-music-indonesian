<?php
/* =========================================================
   hapus.php | Hapus Data (khusus petugas)
   Museum Music Indonesian
   Satu file untuk menghapus musisi, karya, konser, atau artikel.
   hapus.php?jenis=musisi&kode=MMI-MUS-011   (method GET)
       menampilkan halaman konfirmasi beserta data lain yang
       ikut terhapus. Tanpa JavaScript, konfirmasi dibuat sebagai
       halaman tersendiri.
   Tombol "Ya, hapus permanen"                (method POST)
       menjalankan DELETE FROM. Data turunan (karya, favorit,
       relasi genre, dan lain-lain) ikut terhapus otomatis lewat
       FOREIGN KEY ... ON DELETE CASCADE di basis data.
   ========================================================= */

include "service/cek_login.php";  // hanya petugas yang sudah masuk
include "service/database.php";   // koneksi MySQL
include "service/fungsi.php";     // fungsi bantu

// Jenis data: [tabel, kolom kunci, kolom judul, halaman kembali, nama]
$jenis_data = [
    "musisi"  => ["koleksi_musisi", "nomor_inventaris", "judul_koleksi", "daftar_koleksi.php#data-musisi", "Musisi"],
    "karya"   => ["karya", "id_karya", "judul", "daftar_koleksi.php#data-karya", "Karya"],
    "konser"  => ["konser", "kode_konser", "judul", "daftar_koleksi.php#data-konser", "Konser"],
    "artikel" => ["artikel", "id_artikel", "judul", "daftar_koleksi.php#data-artikel", "Artikel"],
];

// 1. Baca jenis dan kode dari alamat (GET) atau formulir (POST)
$jenis = $_POST["jenis"] ?? ($_GET["jenis"] ?? "");
$kode  = $_POST["kode"] ?? ($_GET["kode"] ?? "");
if (!isset($jenis_data[$jenis])) {
    header("Location: daftar_koleksi.php");
    exit;
}
[$tabel, $kolom, $kolom_judul, $kembali, $nama_jenis] = $jenis_data[$jenis];

// 2. Ambil data yang akan dihapus
$kode_aman = aman($kode);
$data = ambil_satu("SELECT * FROM $tabel WHERE $kolom = '$kode_aman'");
if (!$data) {
    pesan_kilat($nama_jenis . " tersebut sudah tidak ada di basis data.");
    header("Location: " . $kembali);
    exit;
}
$judul = $data[$kolom_judul];

// 3. Hitung data lain yang ikut terhapus, untuk ditampilkan sebelum petugas setuju
$dampak         = [];
$jumlah_pesanan = 0;
if ($jenis == "musisi") {
    $jumlah_karya   = hitung("SELECT COUNT(*) FROM karya WHERE nomor_inventaris = '$kode_aman'");
    $jumlah_favorit = hitung("SELECT COUNT(*) FROM favorit_koleksi WHERE nomor_inventaris = '$kode_aman'")
                    + hitung("SELECT COUNT(*) FROM favorit_karya JOIN karya ON karya.id_karya = favorit_karya.id_karya WHERE karya.nomor_inventaris = '$kode_aman'");
    $jumlah_konser  = hitung("SELECT COUNT(*) FROM konser_koleksi WHERE nomor_inventaris = '$kode_aman'");
    $jumlah_artikel = hitung("SELECT COUNT(*) FROM artikel_koleksi WHERE nomor_inventaris = '$kode_aman'");
    $dampak[] = $jumlah_karya . " album dan lagu milik " . $judul . " ikut terhapus.";
    $dampak[] = $jumlah_favorit . " simpanan favorit anggota ikut terhapus dari halaman profil mereka.";
    $dampak[] = "Nama " . $judul . " dilepas dari " . $jumlah_konser . " jadwal konser. Konsernya tetap ada.";
    $dampak[] = "Nama " . $judul . " dilepas dari " . $jumlah_artikel . " artikel. Artikelnya tetap ada.";
    $dampak[] = "Kartu di katalog, halaman profil, dan hasil pencarian hilang.";
    $gambar   = $data["foto_kartu"] ?: $data["foto"];
    $tautan   = "detail.php?id=" . urlencode($data["slug"]);
} elseif ($jenis == "karya") {
    $musisi   = ambil_satu("SELECT slug, judul_koleksi FROM koleksi_musisi WHERE nomor_inventaris = '" . aman($data["nomor_inventaris"]) . "'");
    $dampak[] = hitung("SELECT COUNT(*) FROM favorit_karya WHERE id_karya = " . (int) $data["id_karya"]) . " simpanan favorit anggota ikut terhapus.";
    $dampak[] = "Baris karya dan tombol putarnya hilang dari halaman " . $musisi["judul_koleksi"] . " dan hasil pencarian.";
    if ($data["urutan_diskografi"]) {
        $dampak[] = "Album ini keluar dari Diskografi Terpilih.";
    }
    $gambar   = "";
    $tautan   = "detail.php?id=" . urlencode($musisi["slug"]) . "#karya-" . $data["slug"];
} elseif ($jenis == "konser") {
    $jumlah_pesanan = hitung("SELECT COUNT(*) FROM pesanan WHERE kode_konser = '$kode_aman'");
    $dampak[] = "Kartu konser hilang dari halaman Konser, formulir beli tiket, profil musisi, dan pencarian.";
    if ($jumlah_pesanan > 0) {
        $dampak[] = $jumlah_pesanan . " pesanan tiket konser ini ikut terhapus, termasuk e-tiket di profil anggota.";
    }
    $gambar   = $data["gambar"];
    $tautan   = "tiket.php#konser-" . $data["kode_konser"];
} else {
    $dampak[] = hitung("SELECT COUNT(*) FROM favorit_artikel WHERE id_artikel = " . (int) $data["id_artikel"]) . " simpanan favorit anggota ikut terhapus.";
    $dampak[] = "Artikel hilang dari daftar artikel, profil musisi terkait, dan pencarian.";
    $gambar   = "";
    $tautan   = "artikel.php?id=" . urlencode($data["slug"]);
}

// 4. Petugas menekan "Ya, hapus permanen"
$galat = [];
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Konser yang sudah dipesan wajib dicentang persetujuannya
    if ($jenis == "konser" && $jumlah_pesanan > 0 && !isset($_POST["setuju"])) {
        $galat[] = "Centang persetujuan bahwa " . $jumlah_pesanan . " pesanan tiket ikut terhapus.";
    }

    if (count($galat) == 0) {
        if ($jenis == "konser") {
            // Pesanan memakai ON DELETE RESTRICT agar tidak terhapus tanpa sengaja,
            // jadi pesanan dihapus lebih dulu setelah petugas setuju
            jalankan("DELETE FROM pesanan WHERE kode_konser = '$kode_aman'");
        }

        if (jalankan("DELETE FROM $tabel WHERE $kolom = '$kode_aman'")) {
            // Bersihkan file foto unggahan yang sudah tidak dipakai
            if ($jenis == "musisi") {
                hapus_file_unggahan($data["foto"]);
                hapus_file_unggahan($data["foto_kartu"]);
            }
            if ($jenis == "konser") {
                hapus_file_unggahan($data["gambar"]);
            }
            if ($jenis == "karya") {
                rapikan_diskografi($data["nomor_inventaris"]);
            }
            pesan_kilat($nama_jenis . " \"" . $judul . "\" sudah dihapus dari semua halaman.");
            header("Location: " . $kembali);
            exit;
        }
        $galat[] = "Data gagal dihapus: " . mysqli_error($koneksi);
    }
}

$judul_halaman = "Hapus " . $nama_jenis . " | Museum Music Indonesian";
$kelas_halaman = "page page--inner page--flow";   // kelas pembungkus halaman
$jenis_header  = "dalam";   // bentuk header: beranda, akun, atau dalam
$menu_aktif    = "";

// Panggil bagian atas halaman (head, logo, nama museum, menu)
include "layout/header.php";
?>

  <!-- ===================== KONFIRMASI HAPUS ===================== -->
  <main>
    <h1 class="abs catalog-title"><a href="index.php">Beranda</a> / <a href="<?= $kembali ?>">Data Koleksi</a> / Hapus <?= $nama_jenis ?></h1>
    <p class="abs catalog-intro">Periksa dulu sebelum menghapus.<br>Data yang sudah dihapus tidak bisa dikembalikan.</p>

    <hr class="rule rule--catalog">

    <div class="toolbar">
      <div class="toolbar__filter">
        <p class="toolbar__hitung">Masuk sebagai <?= e($_SESSION["petugas_nama"]) ?></p>
      </div>
      <nav class="jelajah" aria-label="Menu petugas">
        <a href="petugas.php">Panel Petugas</a>
        <a href="<?= $kembali ?>">Data Koleksi</a>
        <a href="keluar.php">Keluar</a>
      </nav>
    </div>
  </main>

  <div class="flow">
    <div class="ext-dua">
      <form class="hapus-kotak" action="hapus.php" method="post">
        <?php foreach ($galat as $pesan) { ?>
        <p class="kotak-galat"><?= e($pesan) ?></p>
        <?php } ?>
        <p class="ext-label">Hapus <?= strtolower($nama_jenis) ?> · <?= e($kode) ?></p>
        <h2 class="hapus-kotak__judul"><?= e($judul) ?></h2>
        <p class="ext-teks"><a href="<?= e($tautan) ?>">Lihat halamannya dulu</a></p>

        <div class="poin ext-aksi--jarak">
          <h3 class="ext-label">Yang terjadi setelah dihapus</h3>
          <ol>
            <?php foreach ($dampak as $baris) { ?>
            <li><?= e($baris) ?></li>
            <?php } ?>
          </ol>
        </div>

        <input type="hidden" name="jenis" value="<?= e($jenis) ?>">
        <input type="hidden" name="kode" value="<?= e($kode) ?>">
        <?php if ($jenis == "konser" && $jumlah_pesanan > 0) { ?>
        <label class="setuju ext-aksi--jarak"><input type="checkbox" name="setuju" value="ya" required><span>Saya mengerti <?= $jumlah_pesanan ?> pesanan tiket ikut terhapus.</span></label>
        <?php } ?>

        <div class="form-kirim ext-aksi--jarak">
          <button class="member-button tombol-merah" type="submit">Ya, hapus permanen</button>
          <a class="member-link" href="<?= $kembali ?>">Batal</a>
        </div>
      </form>
      <?php if ($gambar) { ?>
      <aside class="ext-samping">
        <span class="slot hapus-kotak__gambar"><img src="<?= e($gambar) ?>" alt=""></span>
      </aside>
      <?php } ?>
    </div>
  </div>

<?php
// Panggil bagian bawah halaman (hak cipta, kontak, penutup </body></html>)
include "layout/footer.php";
?>
