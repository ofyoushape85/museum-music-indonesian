<?php
/* =========================================================
   tambah_konser.php | Tambah dan Edit Konser (khusus petugas)
   Museum Music Indonesian
   tambah_konser.php                tambah konser baru (INSERT)
   tambah_konser.php?edit=slank     ubah konser berkode slank (UPDATE)
   Konser disimpan di tabel konser, musisi yang tampil di tabel
   konser_koleksi. Musisi yang belum ada di koleksi ditulis manual
   di kolom Musisi lain dan disimpan di kolom konser.musisi_tamu.
   Hasilnya langsung tampil di tiket.php,
   formulir beli tiket, profil musisi, dan pencarian.
   Harga tiket pada pesanan lama tidak ikut berubah karena
   pesanan menyimpan harga_satuan sendiri.
   ========================================================= */

include "service/cek_login.php";  // hanya petugas yang sudah masuk
include "service/database.php";   // koneksi MySQL
include "service/fungsi.php";     // fungsi bantu

siapkan_kolom_musisi_tamu();      // basis data lama otomatis mendapat kolom musisi_tamu

// Daftar musisi untuk dicentang
$daftar_musisi      = [];
$nomor_menurut_nama = [];   // "slank" => "MMI-MUS-008", untuk mencocokkan nama yang diketik
foreach (ambil_semua("SELECT nomor_inventaris, judul_koleksi, foto_kartu, foto FROM koleksi_musisi ORDER BY judul_koleksi") as $baris) {
    $daftar_musisi[$baris["nomor_inventaris"]] = $baris;
    $nomor_menurut_nama[mb_strtolower($baris["judul_koleksi"])] = $baris["nomor_inventaris"];
}

/* ---------- Mode edit: ambil data lama dari tabel ---------- */
$lama = null;
if (isset($_GET["edit"])) {
    $lama = ambil_satu("SELECT * FROM konser WHERE kode_konser = '" . aman($_GET["edit"]) . "'");
    if (!$lama) {
        pesan_kilat("Konser yang ingin diedit tidak ditemukan.");
        header("Location: daftar_koleksi.php#data-konser");
        exit;
    }
}
$mode_edit = ($lama != null);

// Nilai awal formulir
$isian = [
    "judul"         => "",
    "tanggal"       => "",
    "jam"           => "19:30",
    "tempat"        => "Auditorium Museum Musik Indonesia",
    "deskripsi"     => "",
    "harga_reguler" => "",
    "harga_vip"     => "",
    "gambar_url"    => "",
    "musisi_tamu"   => "",
];
$musisi_dipilih = [];
if ($mode_edit) {
    $isian = [
        "judul"         => $lama["judul"],
        "tanggal"       => $lama["tanggal"],
        "jam"           => substr($lama["jam"], 0, 5),
        "tempat"        => $lama["tempat"],
        "deskripsi"     => $lama["deskripsi"],
        "harga_reguler" => $lama["harga_reguler"],
        "harga_vip"     => $lama["harga_vip"],
        "gambar_url"    => preg_match("~^https?://~i", (string) $lama["gambar"]) ? $lama["gambar"] : "",
        "musisi_tamu"   => (string) ($lama["musisi_tamu"] ?? ""),
    ];
    $kode_lama = aman($lama["kode_konser"]);
    $musisi_dipilih = array_column(ambil_semua("SELECT nomor_inventaris FROM konser_koleksi WHERE kode_konser = '$kode_lama'"), "nomor_inventaris");
    $jumlah_pesanan = hitung("SELECT COUNT(*) FROM pesanan WHERE kode_konser = '$kode_lama'");
}
$galat = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Ambil isian formulir
    foreach ($isian as $kolom => $nilai) {
        $isian[$kolom] = trim($_POST[$kolom] ?? "");
    }
    $musisi_dipilih = [];
    foreach ($_POST["musisi"] ?? [] as $nomor) {
        if (isset($daftar_musisi[$nomor])) {
            $musisi_dipilih[] = $nomor;
        }
    }
    // Musisi yang diketik manual, dipisah koma. Nama yang ternyata sudah ada
    // di koleksi ikut dicentang, sisanya disimpan sebagai musisi tamu.
    $musisi_tamu = [];
    foreach (pisah_musisi_tamu($isian["musisi_tamu"]) as $nama) {
        $kunci = mb_strtolower($nama);
        if (isset($nomor_menurut_nama[$kunci])) {
            if (!in_array($nomor_menurut_nama[$kunci], $musisi_dipilih)) {
                $musisi_dipilih[] = $nomor_menurut_nama[$kunci];
            }
        } elseif (!isset($musisi_tamu[$kunci])) {
            $musisi_tamu[$kunci] = $nama;   // nama yang sama tidak dicatat dua kali
        }
    }
    $isian["musisi_tamu"] = implode(", ", $musisi_tamu);
    $reguler = (int) $isian["harga_reguler"];
    $vip     = (int) $isian["harga_vip"];

    // 2. Periksa isian
    if ($isian["judul"] == "" || mb_strlen($isian["judul"]) > 150) {
        $galat[] = "Judul konser wajib diisi (paling banyak 150 huruf).";
    }
    $tanggal_valid = DateTime::createFromFormat("Y-m-d", $isian["tanggal"]);
    if (!$tanggal_valid) {
        $galat[] = "Tanggal konser wajib diisi.";
    } elseif (!$mode_edit && $isian["tanggal"] < date("Y-m-d")) {
        $galat[] = "Tanggal konser baru tidak boleh sebelum hari ini.";
    }
    if (!preg_match("/^([01][0-9]|2[0-3]):[0-5][0-9]$/", $isian["jam"])) {
        $galat[] = "Jam mulai harus berformat 19:30.";
    }
    if ($isian["tempat"] == "" || mb_strlen($isian["tempat"]) > 150) {
        $galat[] = "Tempat konser wajib diisi.";
    }
    if ($isian["deskripsi"] == "" || mb_strlen($isian["deskripsi"]) > 500) {
        $galat[] = "Deskripsi wajib diisi (paling banyak 500 karakter).";
    }
    if ($reguler < 10000 || $vip < $reguler) {
        $galat[] = "Harga Reguler minimal Rp10.000 dan harga VIP tidak boleh lebih murah dari Reguler.";
    }
    if (count($musisi_dipilih) == 0 && count($musisi_tamu) == 0) {
        $galat[] = "Isi minimal satu musisi yang tampil. Centang dari koleksi atau tulis namanya di kolom Musisi lain.";
    }
    if (mb_strlen($isian["musisi_tamu"]) > 255) {
        $galat[] = "Kolom Musisi lain paling banyak 255 karakter.";
    }
    if (!url_gambar_valid($isian["gambar_url"]) || mb_strlen($isian["gambar_url"]) > 255) {
        $galat[] = "Alamat foto harus diawali http:// atau https://.";
    }

    // 3. Foto: file unggahan, alamat URL, foto lama (edit), foto musisi pertama,
    //    atau foto umum museum jika yang tampil hanya musisi tamu
    $gambar = $isian["gambar_url"];
    if (count($galat) == 0) {
        $hasil_unggah = unggah_gambar("gambar_file", "konser-" . buat_slug($isian["judul"]), $galat);
        if ($hasil_unggah) {
            $gambar = $hasil_unggah;
        }
        if ($gambar == "" && $mode_edit) {
            $gambar = $lama["gambar"];
        }
        if ($gambar == "" && count($musisi_dipilih) > 0) {
            $pertama = $daftar_musisi[$musisi_dipilih[0]];
            $gambar  = $pertama["foto_kartu"] ?: $pertama["foto"];
        }
        if ($gambar == "") {
            $gambar = "images/mainpicture.png";
        }
    }

    // 4. Simpan ke tabel konser dan konser_koleksi
    if (count($galat) == 0) {
        $isi = "judul = '" . aman($isian["judul"]) . "', tanggal = '" . aman($isian["tanggal"]) . "',
                jam = '" . aman($isian["jam"]) . ":00', tempat = '" . aman($isian["tempat"]) . "',
                deskripsi = '" . aman($isian["deskripsi"]) . "', musisi_tamu = " . teks_atau_null($isian["musisi_tamu"]) . ",
                harga_reguler = $reguler, harga_vip = $vip, gambar = " . teks_atau_null($gambar);

        if ($mode_edit) {
            // UPDATE: kode konser tetap, karena dipakai tabel pesanan
            $kode = $lama["kode_konser"];
            $sql  = "UPDATE konser SET $isi WHERE kode_konser = '" . aman($kode) . "'";
        } else {
            $kode = slug_unik("konser", buat_slug($isian["judul"]), "kode_konser");
            $sql  = "INSERT INTO konser (kode_konser, judul, tanggal, jam, tempat, deskripsi, musisi_tamu, harga_reguler, harga_vip, gambar)
                     VALUES ('" . aman($kode) . "', '" . aman($isian["judul"]) . "', '" . aman($isian["tanggal"]) . "',
                             '" . aman($isian["jam"]) . ":00', '" . aman($isian["tempat"]) . "', '" . aman($isian["deskripsi"]) . "',
                             " . teks_atau_null($isian["musisi_tamu"]) . ", $reguler, $vip, " . teks_atau_null($gambar) . ")";
        }

        if (jalankan($sql)) {
            // Musisi yang tampil: hapus susunan lama, lalu simpan ulang
            jalankan("DELETE FROM konser_koleksi WHERE kode_konser = '" . aman($kode) . "'");
            foreach ($musisi_dipilih as $nomor) {
                jalankan("INSERT INTO konser_koleksi (kode_konser, nomor_inventaris) VALUES ('" . aman($kode) . "', '" . aman($nomor) . "')");
            }
            if ($mode_edit && $gambar != $lama["gambar"]) {
                hapus_file_unggahan($lama["gambar"]);
            }
            if ($mode_edit) {
                pesan_kilat("Perubahan " . $isian["judul"] . " tersimpan.", "daftar_koleksi.php#data-konser", "Kembali ke Data Koleksi");
            } else {
                pesan_kilat($isian["judul"] . " tersimpan dan sudah bisa dipesan.", "tiket.php?tampil=formulir&konser=" . urlencode($kode), "Coba pesan");
            }
            header("Location: tiket.php#konser-" . $kode);
            exit;
        }
        $galat[] = "Data gagal disimpan: " . mysqli_error($koneksi);
    }
}

$judul_halaman = ($mode_edit ? "Edit Konser" : "Tambah Konser") . " | Museum Music Indonesian";
$kelas_halaman = "page page--inner page--flow";   // kelas pembungkus halaman
$jenis_header  = "dalam";   // bentuk header: beranda, akun, atau dalam
$menu_aktif    = "";

// Panggil bagian atas halaman (head, logo, nama museum, menu)
include "layout/header.php";
?>

  <!-- ===================== TAMBAH ATAU EDIT KONSER ===================== -->
  <main>
    <?php if ($mode_edit) { ?>
    <h1 class="abs catalog-title"><a href="index.php">Beranda</a> / <a href="daftar_koleksi.php#data-konser">Data Koleksi</a> / Edit Konser</h1>
    <p class="abs catalog-intro">Ubah jadwal, harga, atau musisi <?= e($lama["judul"]) ?>.<br>Perubahan langsung tampil di halaman Konser, formulir tiket, dan profil musisi.</p>
    <?php } else { ?>
    <h1 class="abs catalog-title"><a href="index.php">Beranda</a> / <a href="petugas.php">Panel Petugas</a> / Tambah Konser</h1>
    <p class="abs catalog-intro">Isi jadwal, harga, dan musisi yang tampil.<br>Konser langsung tampil di halaman Konser dan bisa dipesan.</p>
    <?php } ?>

    <hr class="rule rule--catalog">

    <div class="toolbar">
      <div class="toolbar__filter">
        <p class="toolbar__hitung">Masuk sebagai <?= e($_SESSION["petugas_nama"]) ?></p>
      </div>
      <nav class="jelajah" aria-label="Menu petugas">
        <a href="petugas.php">Panel Petugas</a>
        <a href="daftar_koleksi.php#data-konser">Data Konser</a>
        <a href="keluar.php">Keluar</a>
      </nav>
    </div>
  </main>

  <div class="flow">
    <form class="member-form form-lebar" action="tambah_konser.php<?= $mode_edit ? "?edit=" . urlencode($lama["kode_konser"]) : "" ?>" method="post" enctype="multipart/form-data">
      <?php foreach ($galat as $pesan) { ?>
      <p class="kotak-galat"><?= e($pesan) ?></p>
      <?php } ?>
      <?php if ($mode_edit && $jumlah_pesanan > 0) { ?>
      <p class="kotak-berhasil">Konser ini sudah punya <?= $jumlah_pesanan ?> pesanan tiket. Harga baru hanya berlaku untuk pesanan berikutnya.</p>
      <?php } ?>

      <div class="isian-bagian">
        <h2 class="ext-label">1. Jadwal Konser</h2>
        <label class="member-label" for="c-judul">Judul konser (wajib)</label>
        <input class="member-input" id="c-judul" name="judul" type="text" maxlength="150" placeholder="Barasuara: Malam Taifun" value="<?= e($isian["judul"]) ?>" required>
        <div class="isian-tiga">
          <div>
            <label class="member-label" for="c-tanggal">Tanggal (wajib)</label>
            <input class="member-input" id="c-tanggal" name="tanggal" type="date" <?= $mode_edit ? "" : 'min="' . date("Y-m-d") . '"' ?> value="<?= e($isian["tanggal"]) ?>" required>
          </div>
          <div>
            <label class="member-label" for="c-jam">Jam mulai (wajib)</label>
            <input class="member-input" id="c-jam" name="jam" type="time" value="<?= e($isian["jam"]) ?>" required>
          </div>
          <div>
            <label class="member-label" for="c-tempat">Tempat (wajib)</label>
            <input class="member-input" id="c-tempat" name="tempat" type="text" maxlength="150" value="<?= e($isian["tempat"]) ?>" required>
          </div>
        </div>
        <label class="member-label" for="c-desk">Deskripsi singkat (wajib, paling banyak 500 karakter)</label>
        <textarea class="member-input member-input--area" id="c-desk" name="deskripsi" rows="4" maxlength="500" required placeholder="Lagu atau album yang dibawakan, tamu, dan suasana konser."><?= e($isian["deskripsi"]) ?></textarea>
      </div>

      <div class="isian-bagian">
        <h2 class="ext-label">2. Harga Tiket</h2>
        <div class="isian-dua">
          <div>
            <label class="member-label" for="c-reguler">Harga Reguler dalam rupiah (wajib)</label>
            <input class="member-input" id="c-reguler" name="harga_reguler" type="number" min="10000" step="1000" placeholder="250000" value="<?= e($isian["harga_reguler"]) ?>" required>
          </div>
          <div>
            <label class="member-label" for="c-vip">Harga VIP dalam rupiah (wajib)</label>
            <input class="member-input" id="c-vip" name="harga_vip" type="number" min="10000" step="1000" placeholder="500000" value="<?= e($isian["harga_vip"]) ?>" required>
          </div>
        </div>
      </div>

      <div class="isian-bagian">
        <h2 class="ext-label">3. Musisi yang Tampil (wajib, centang atau tulis nama)</h2>
        <div class="pilihan-cek">
          <?php foreach ($daftar_musisi as $nomor => $musisi) { ?>
          <label><input type="checkbox" name="musisi[]" value="<?= e($nomor) ?>" <?= in_array($nomor, $musisi_dipilih) ? "checked" : "" ?>><?= e($musisi["judul_koleksi"]) ?></label>
          <?php } ?>
        </div>
        <label class="member-label" for="c-tamu">Musisi lain yang belum ada di koleksi (pisahkan dengan koma)</label>
        <input class="member-input" id="c-tamu" name="musisi_tamu" type="text" maxlength="255" placeholder="Barasuara, Hindia, Nadin Amizah" value="<?= e($isian["musisi_tamu"]) ?>">
        <p class="ext-kecil">Boleh hanya mencentang, hanya menulis, atau keduanya. Nama yang sudah ada di koleksi otomatis ikut dicentang.</p>
      </div>

      <div class="isian-bagian">
        <h2 class="ext-label">4. Foto Konser (tidak wajib)</h2>
        <?php if ($mode_edit && $lama["gambar"]) { ?>
        <div class="foto-sekarang">
          <span class="slot foto-sekarang__gambar foto-sekarang__gambar--lebar"><img src="<?= e($lama["gambar"]) ?>" alt="Foto konser saat ini"></span>
          <p class="ext-kecil">Foto saat ini. Biarkan kedua kolom di bawah kosong agar tetap memakai foto ini.</p>
        </div>
        <?php } else { ?>
        <p class="ext-kecil ext-petunjuk">Jika dikosongkan, kartu konser memakai foto musisi pertama yang dicentang, atau foto umum museum jika hanya ada musisi lain.</p>
        <?php } ?>
        <div class="isian-dua">
          <div>
            <label class="member-label" for="c-foto">Unggah file foto</label>
            <input class="member-input member-input--file" id="c-foto" name="gambar_file" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
          </div>
          <div>
            <label class="member-label" for="c-foto-url">Atau alamat foto (URL)</label>
            <input class="member-input" id="c-foto-url" name="gambar_url" type="url" maxlength="255" placeholder="https://..." value="<?= e($isian["gambar_url"]) ?>">
          </div>
        </div>
      </div>

      <div class="form-kirim">
        <button class="member-button" type="submit"><?= $mode_edit ? "Simpan Perubahan" : "Simpan Konser" ?></button>
        <?php if ($mode_edit) { ?>
        <a class="member-link" href="daftar_koleksi.php#data-konser">Batal</a>
        <a class="tombol-garis tombol-hapus" href="hapus.php?jenis=konser&amp;kode=<?= urlencode($lama["kode_konser"]) ?>">Hapus konser ini</a>
        <?php } else { ?>
        <a class="member-link" href="petugas.php">Batal</a>
        <?php } ?>
      </div>
    </form>
  </div>

<?php
// Panggil bagian bawah halaman (hak cipta, kontak, penutup </body></html>)
include "layout/footer.php";
?>
