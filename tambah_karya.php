<?php
/* =========================================================
   tambah_karya.php | Tambah dan Edit Album atau Lagu (khusus petugas)
   Museum Music Indonesian
   tambah_karya.php            tambah karya baru (INSERT)
   tambah_karya.php?edit=12    ubah karya dengan id_karya 12 (UPDATE)
   Petugas menempel tautan Spotify, lalu PHP mengambil ID-nya
   agar tombol putar di halaman musisi langsung berfungsi.
   ========================================================= */

include "service/cek_login.php";  // hanya petugas yang sudah masuk
include "service/database.php";   // koneksi MySQL
include "service/fungsi.php";     // fungsi bantu

// Daftar musisi untuk pilihan formulir
$daftar_musisi = [];
foreach (ambil_semua("SELECT nomor_inventaris, slug, judul_koleksi FROM koleksi_musisi ORDER BY judul_koleksi") as $baris) {
    $daftar_musisi[$baris["nomor_inventaris"]] = $baris;
}
$pilihan_jenis = ["Album", "Lagu", "Mixtape"];   // sama dengan ENUM kolom jenis

// Judul album yang sudah ada, untuk saran kolom Album
$saran_album = array_column(ambil_semua("SELECT DISTINCT judul FROM karya WHERE jenis = 'Album' ORDER BY judul"), "judul");

/* ---------- Mode edit: ambil data lama dari tabel ---------- */
$lama = null;
if (isset($_GET["edit"])) {
    $lama = ambil_satu("SELECT * FROM karya WHERE id_karya = " . (int) $_GET["edit"]);
    if (!$lama) {
        pesan_kilat("Karya yang ingin diedit tidak ditemukan.");
        header("Location: daftar_koleksi.php#data-karya");
        exit;
    }
}
$mode_edit = ($lama != null);

// Nilai awal formulir. ?musisi= dari tombol "Tambah karya" di halaman musisi
$isian = [
    "nomor_inventaris" => $_GET["musisi"] ?? "",
    "jenis"            => "Lagu",
    "judul"            => "",
    "album"            => "",
    "tahun"            => "",
    "spotify"          => "",
    "diskografi"       => "",
];
if ($mode_edit) {
    $isian = [
        "nomor_inventaris" => $lama["nomor_inventaris"],
        "jenis"            => $lama["jenis"],
        "judul"            => $lama["judul"],
        "album"            => $lama["album"] ?? "",
        "tahun"            => $lama["tahun"],
        "spotify"          => tautan_spotify($lama),
        "diskografi"       => $lama["urutan_diskografi"] ? "ya" : "",
    ];
}
$galat = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Ambil isian formulir
    foreach ($isian as $kolom => $nilai) {
        $isian[$kolom] = trim($_POST[$kolom] ?? "");
    }
    $tahun = (int) $isian["tahun"];

    // 2. Periksa isian
    if (!isset($daftar_musisi[$isian["nomor_inventaris"]])) {
        $galat[] = "Pilih musisi pemilik karya.";
    }
    if (!in_array($isian["jenis"], $pilihan_jenis)) {
        $galat[] = "Pilih jenis karya.";
    }
    if ($isian["judul"] == "" || mb_strlen($isian["judul"]) > 150 || mb_strlen($isian["album"]) > 150) {
        $galat[] = "Judul wajib diisi (paling banyak 150 huruf).";
    }
    if ($tahun < 1901 || $tahun > 2155) {
        $galat[] = "Tahun rilis harus di antara 1901 dan 2155.";
    }
    // Album dan Mixtape memakai tautan album, Lagu memakai tautan track
    $jenis_spotify = ($isian["jenis"] == "Lagu") ? "track" : "album";
    $spotify_id    = ambil_id_spotify($isian["spotify"], $jenis_spotify);
    $boleh_kosong  = $mode_edit && $isian["spotify"] == "";   // saat edit, Spotify boleh dikosongkan
    if ($spotify_id == "" && !$boleh_kosong) {
        $galat[] = $jenis_spotify == "album"
            ? "Tempel tautan album Spotify, contoh https://open.spotify.com/album/7o4UsmV37Sg5It2Eb7vHzu"
            : "Tempel tautan lagu Spotify, contoh https://open.spotify.com/track/4cLdpErILMO8Db8pQVAVcZ";
    }

    // Diskografi Terpilih: paling banyak 4 album untuk satu musisi
    $diskografi = "NULL";
    if (count($galat) == 0 && $isian["jenis"] != "Lagu" && $isian["diskografi"] == "ya") {
        $nomor_pilih = aman($isian["nomor_inventaris"]);
        $kecuali     = $mode_edit ? " AND id_karya <> " . (int) $lama["id_karya"] : "";
        $terpakai    = hitung("SELECT COUNT(*) FROM karya WHERE nomor_inventaris = '$nomor_pilih' AND urutan_diskografi IS NOT NULL" . $kecuali);
        if ($mode_edit && $lama["urutan_diskografi"] && $lama["nomor_inventaris"] == $isian["nomor_inventaris"]) {
            $diskografi = (int) $lama["urutan_diskografi"];   // posisi lama dipertahankan
        } elseif ($terpakai >= 4) {
            $galat[] = "Diskografi Terpilih musisi ini sudah berisi 4 album. Hapus centang di album lain dulu.";
        } else {
            $diskografi = $terpakai + 1;
        }
    }

    // 3. Simpan ke tabel karya
    if (count($galat) == 0) {
        $musisi = $daftar_musisi[$isian["nomor_inventaris"]];
        $nomor  = aman($musisi["nomor_inventaris"]);
        $album  = teks_atau_null($isian["album"]);   // disimpan untuk semua jenis, kosong menjadi NULL

        // Slug tetap sama jika judul dan musisi tidak berubah, agar tautan #karya-... tidak putus
        if ($mode_edit && $isian["judul"] == $lama["judul"] && $isian["nomor_inventaris"] == $lama["nomor_inventaris"]) {
            $slug   = $lama["slug"];
            $urutan = (int) $lama["urutan"];
        } else {
            $slug   = slug_unik("karya", $musisi["slug"] . "-" . buat_slug($isian["judul"]), "slug", $lama["slug"] ?? "");
            $urutan = hitung("SELECT COUNT(*) FROM karya WHERE nomor_inventaris = '$nomor'") + 1;
        }

        if ($mode_edit) {
            $sql = "UPDATE karya SET
                        slug = '" . aman($slug) . "', nomor_inventaris = '$nomor', judul = '" . aman($isian["judul"]) . "',
                        jenis = '" . aman($isian["jenis"]) . "', album = $album, tahun = $tahun,
                        spotify_id = " . teks_atau_null($spotify_id) . ", urutan = $urutan, urutan_diskografi = $diskografi
                    WHERE id_karya = " . (int) $lama["id_karya"];
        } else {
            $sql = "INSERT INTO karya (slug, nomor_inventaris, judul, jenis, album, tahun, spotify_id, urutan, urutan_diskografi)
                    VALUES ('" . aman($slug) . "', '$nomor', '" . aman($isian["judul"]) . "', '" . aman($isian["jenis"]) . "',
                            $album, $tahun, " . teks_atau_null($spotify_id) . ", $urutan, $diskografi)";
        }

        if (jalankan($sql)) {
            // Nomor Diskografi Terpilih dirapikan menjadi 1, 2, 3, 4
            rapikan_diskografi($musisi["nomor_inventaris"]);
            if ($mode_edit && $lama["nomor_inventaris"] != $musisi["nomor_inventaris"]) {
                rapikan_diskografi($lama["nomor_inventaris"]);
            }
            pesan_kilat($isian["judul"] . ($mode_edit ? " berhasil diubah." : " tersimpan. Tekan tombol putar untuk mencoba pemutarnya."));
            header("Location: detail.php?id=" . urlencode($musisi["slug"]) . "#karya-" . $slug);
            exit;
        }
        $galat[] = "Data gagal disimpan: " . mysqli_error($koneksi);
    }
}

$judul_halaman = ($mode_edit ? "Edit Karya" : "Tambah Karya") . " | Museum Music Indonesian";
$kelas_halaman = "page page--inner page--flow";   // kelas pembungkus halaman
$jenis_header  = "dalam";   // bentuk header: beranda, akun, atau dalam
$menu_aktif    = "";

// Panggil bagian atas halaman (head, logo, nama museum, menu)
include "layout/header.php";
?>

  <!-- ===================== TAMBAH ATAU EDIT KARYA ===================== -->
  <main>
    <?php if ($mode_edit) { ?>
    <h1 class="abs catalog-title"><a href="index.php">Beranda</a> / <a href="daftar_koleksi.php#data-karya">Data Koleksi</a> / Edit Karya</h1>
    <p class="abs catalog-intro">Ubah data <?= e($lama["judul"]) ?>.<br>Perubahan langsung tampil di halaman musisi, profil anggota, dan pencarian.</p>
    <?php } else { ?>
    <h1 class="abs catalog-title"><a href="index.php">Beranda</a> / <a href="petugas.php">Panel Petugas</a> / Tambah Karya</h1>
    <p class="abs catalog-intro">Tambahkan album atau lagu beserta tautan Spotify-nya.<br>Karya langsung tampil di halaman musisi dengan tombol putar.</p>
    <?php } ?>

    <hr class="rule rule--catalog">

    <div class="toolbar">
      <div class="toolbar__filter">
        <p class="toolbar__hitung">Masuk sebagai <?= e($_SESSION["petugas_nama"]) ?></p>
      </div>
      <nav class="jelajah" aria-label="Menu petugas">
        <a href="petugas.php">Panel Petugas</a>
        <a href="daftar_koleksi.php#data-karya">Data Karya</a>
        <a href="keluar.php">Keluar</a>
      </nav>
    </div>
  </main>

  <div class="flow">
    <div class="ext-dua">
      <form class="member-form form-tiket" action="tambah_karya.php<?= $mode_edit ? "?edit=" . (int) $lama["id_karya"] : "" ?>" method="post">
        <?php foreach ($galat as $pesan) { ?>
        <p class="kotak-galat"><?= e($pesan) ?></p>
        <?php } ?>

        <label class="member-label" for="r-musisi">Musisi (wajib)</label>
        <div class="pilih pilih--penuh">
          <select id="r-musisi" name="nomor_inventaris" required>
            <option value="">Pilih musisi</option>
            <?php foreach ($daftar_musisi as $nomor => $musisi) { ?>
            <option value="<?= e($nomor) ?>" <?= $isian["nomor_inventaris"] == $nomor ? "selected" : "" ?>><?= e($musisi["judul_koleksi"]) ?> (<?= e($nomor) ?>)</option>
            <?php } ?>
          </select>
          <svg class="pilih__panah" viewBox="0 0 31 15" fill="none" aria-hidden="true"><polyline points="1.5,1.5 15.5,13 29.5,1.5" stroke="#000" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </div>

        <fieldset class="isian-grup">
          <legend class="member-label">Jenis karya (wajib)</legend>
          <div class="pilihan-kartu">
            <label><input type="radio" name="jenis" value="Album" <?= $isian["jenis"] == "Album" ? "checked" : "" ?> required><span>Album<small>Pemutar memutar seluruh album</small></span></label>
            <label><input type="radio" name="jenis" value="Lagu" <?= $isian["jenis"] == "Lagu" ? "checked" : "" ?>><span>Lagu<small>Pemutar memutar satu lagu</small></span></label>
            <label><input type="radio" name="jenis" value="Mixtape" <?= $isian["jenis"] == "Mixtape" ? "checked" : "" ?>><span>Mixtape<small>Diputar seperti album</small></span></label>
          </div>
        </fieldset>

        <label class="member-label" for="r-judul">Judul (wajib)</label>
        <input class="member-input" id="r-judul" name="judul" type="text" maxlength="150" value="<?= e($isian["judul"]) ?>" required>

        <label class="member-label" for="r-album">Kolom Album (tidak wajib)</label>
        <input class="member-input" id="r-album" name="album" type="text" maxlength="150" list="saran-album" value="<?= e($isian["album"]) ?>">
        <p class="member-petunjuk">Untuk lagu, isi nama album asal lagu. Untuk album, isi keterangan jika perlu (contoh: Album studio kedua). Kosongkan agar tampil tanda "-".</p>
        <datalist id="saran-album">
          <?php foreach ($saran_album as $judul_album) { ?>
          <option value="<?= e($judul_album) ?>"></option>
          <?php } ?>
        </datalist>

        <label class="member-label" for="r-tahun">Tahun rilis (wajib)</label>
        <input class="member-input member-input--pendek" id="r-tahun" name="tahun" type="number" min="1901" max="2155" value="<?= e($isian["tahun"]) ?>" required>

        <label class="member-label" for="r-spotify">Tautan Spotify <?= $mode_edit ? "(kosongkan jika belum ada di Spotify)" : "(wajib)" ?></label>
        <input class="member-input" id="r-spotify" name="spotify" type="text" placeholder="https://open.spotify.com/album/..." value="<?= e($isian["spotify"]) ?>" <?= $mode_edit ? "" : "required" ?>>
        <p class="member-petunjuk">Album dan mixtape memakai tautan album, lagu memakai tautan lagu (track).</p>

        <label class="setuju"><input type="checkbox" name="diskografi" value="ya" <?= $isian["diskografi"] == "ya" ? "checked" : "" ?>><span>Tampilkan album ini di Diskografi Terpilih (paling banyak 4 album)</span></label>

        <div class="form-kirim">
          <button class="member-button" type="submit"><?= $mode_edit ? "Simpan Perubahan" : "Simpan Karya" ?></button>
          <?php if ($mode_edit) { ?>
          <a class="member-link" href="daftar_koleksi.php#data-karya">Batal</a>
          <a class="tombol-garis tombol-hapus" href="hapus.php?jenis=karya&amp;kode=<?= (int) $lama["id_karya"] ?>">Hapus karya ini</a>
          <?php } else { ?>
          <a class="member-link" href="petugas.php">Batal</a>
          <?php } ?>
        </div>
      </form>

      <aside class="ext-samping">
        <div class="poin">
          <h2 class="ext-label">Cara Mengambil Tautan Spotify</h2>
          <ol>
            <li>Buka album atau lagu di aplikasi atau situs Spotify.</li>
            <li>Tekan tombol titik tiga, pilih Bagikan, lalu Salin tautan.</li>
            <li>Tempel di kolom Tautan Spotify. Tanda ?si=... di belakang tautan boleh ikut tertempel.</li>
          </ol>
        </div>
        <p class="member-side__note">PHP mengambil 22 karakter ID dari tautan, contoh 7o4UsmV37Sg5It2Eb7vHzu, lalu menyimpannya di kolom spotify_id pada tabel karya.</p>
      </aside>
    </div>
  </div>

<?php
// Panggil bagian bawah halaman (hak cipta, kontak, penutup </body></html>)
include "layout/footer.php";
?>
