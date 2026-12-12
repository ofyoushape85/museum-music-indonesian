<?php
/* =========================================================
   tambah_artikel.php | Tulis dan Edit Artikel (khusus petugas)
   Museum Music Indonesian
   tambah_artikel.php           tulis artikel baru (INSERT)
   tambah_artikel.php?edit=3    ubah artikel dengan id_artikel 3 (UPDATE)
   Artikel disimpan di tabel artikel, musisi dan genre yang
   dibahas di tabel artikel_koleksi dan artikel_genre. Hasilnya
   langsung tampil di artikel.php, profil musisi, dan pencarian.
   ========================================================= */

include "service/cek_login.php";  // hanya petugas yang sudah masuk
include "service/database.php";   // koneksi MySQL
include "service/fungsi.php";     // fungsi bantu

// Pilihan untuk formulir
$pilihan_topik = ["Genre musik", "Musik Indonesia", "Sejarah rekaman"];
$daftar_musisi = [];
foreach (ambil_semua("SELECT nomor_inventaris, judul_koleksi FROM koleksi_musisi ORDER BY judul_koleksi") as $baris) {
    $daftar_musisi[$baris["nomor_inventaris"]] = $baris["judul_koleksi"];
}
$daftar_genre = [];
foreach (ambil_semua("SELECT id_genre, nama_genre FROM genre ORDER BY nama_genre") as $baris) {
    $daftar_genre[$baris["id_genre"]] = $baris["nama_genre"];
}

/* ---------- Mode edit: ambil data lama dari tabel ---------- */
$lama = null;
if (isset($_GET["edit"])) {
    $lama = ambil_satu("SELECT * FROM artikel WHERE id_artikel = " . (int) $_GET["edit"]);
    if (!$lama) {
        pesan_kilat("Artikel yang ingin diedit tidak ditemukan.");
        header("Location: daftar_koleksi.php#data-artikel");
        exit;
    }
}
$mode_edit = ($lama != null);

// Nilai awal formulir
$isian = ["judul" => "", "topik" => "", "ringkasan" => "", "isi" => "", "poin" => ""];
$musisi_dipilih = [];
$genre_dipilih  = [];
if ($mode_edit) {
    foreach ($isian as $kolom => $nilai) {
        $isian[$kolom] = $lama[$kolom] ?? "";
    }
    $id_lama = (int) $lama["id_artikel"];
    $musisi_dipilih = array_column(ambil_semua("SELECT nomor_inventaris FROM artikel_koleksi WHERE id_artikel = $id_lama"), "nomor_inventaris");
    $genre_dipilih  = array_map("intval", array_column(ambil_semua("SELECT id_genre FROM artikel_genre WHERE id_artikel = $id_lama"), "id_genre"));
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
    $genre_dipilih = [];
    foreach ($_POST["genre"] ?? [] as $id) {
        if (isset($daftar_genre[$id])) {
            $genre_dipilih[] = (int) $id;
        }
    }

    // 2. Periksa isian
    if ($isian["judul"] == "" || mb_strlen($isian["judul"]) > 200) {
        $galat[] = "Judul wajib diisi (paling banyak 200 huruf).";
    }
    if (!in_array($isian["topik"], $pilihan_topik)) {
        $galat[] = "Pilih topik artikel.";
    }
    if ($isian["ringkasan"] == "" || mb_strlen($isian["ringkasan"]) > 400) {
        $galat[] = "Ringkasan wajib diisi (paling banyak 400 karakter).";
    }
    if (str_word_count($isian["isi"]) < 60) {
        $galat[] = "Isi artikel minimal 60 kata.";
    }

    // 3. Simpan ke tabel artikel
    if (count($galat) == 0) {
        $slug = slug_unik("artikel", buat_slug($isian["judul"]), "slug", $lama["slug"] ?? "");
        // Lama baca dihitung otomatis: sekitar 200 kata per menit
        $menit_baca = max(1, (int) ceil(str_word_count($isian["isi"]) / 200));

        if ($mode_edit) {
            $id_artikel    = (int) $lama["id_artikel"];
            $nomor_artikel = $lama["nomor_artikel"];
            $sql = "UPDATE artikel SET
                        slug = '" . aman($slug) . "', judul = '" . aman($isian["judul"]) . "', topik = '" . aman($isian["topik"]) . "',
                        menit_baca = $menit_baca, ringkasan = '" . aman($isian["ringkasan"]) . "',
                        isi = '" . aman($isian["isi"]) . "', poin = " . teks_atau_null($isian["poin"]) . "
                    WHERE id_artikel = $id_artikel";
        } else {
            $nomor_artikel = nomor_berikutnya("artikel", "nomor_artikel", "MMI-ART-", 3);
            $sql = "INSERT INTO artikel (nomor_artikel, slug, judul, topik, menit_baca, ringkasan, isi, poin, tanggal_terbit)
                    VALUES ('$nomor_artikel', '" . aman($slug) . "', '" . aman($isian["judul"]) . "', '" . aman($isian["topik"]) . "',
                            $menit_baca, '" . aman($isian["ringkasan"]) . "', '" . aman($isian["isi"]) . "',
                            " . teks_atau_null($isian["poin"]) . ", '" . date("Y-m-d") . "')";
        }

        if (jalankan($sql)) {
            if (!$mode_edit) {
                $id_artikel = mysqli_insert_id($koneksi);
            }
            // Musisi dan genre: hapus susunan lama, lalu simpan ulang
            jalankan("DELETE FROM artikel_koleksi WHERE id_artikel = $id_artikel");
            jalankan("DELETE FROM artikel_genre WHERE id_artikel = $id_artikel");
            foreach ($musisi_dipilih as $nomor) {
                jalankan("INSERT INTO artikel_koleksi (id_artikel, nomor_inventaris) VALUES ($id_artikel, '" . aman($nomor) . "')");
            }
            foreach ($genre_dipilih as $id_genre) {
                jalankan("INSERT INTO artikel_genre (id_artikel, id_genre) VALUES ($id_artikel, $id_genre)");
            }
            if ($mode_edit) {
                pesan_kilat("Perubahan artikel " . $nomor_artikel . " tersimpan.", "daftar_koleksi.php#data-artikel", "Kembali ke Data Koleksi");
            } else {
                pesan_kilat("Artikel " . $nomor_artikel . " terbit.", "artikel.php", "Lihat daftar artikel");
            }
            header("Location: artikel.php?id=" . urlencode($slug));
            exit;
        }
        $galat[] = "Data gagal disimpan: " . mysqli_error($koneksi);
    }
}

$judul_halaman = ($mode_edit ? "Edit Artikel" : "Tulis Artikel") . " | Museum Music Indonesian";
$kelas_halaman = "page page--inner page--flow";   // kelas pembungkus halaman
$jenis_header  = "dalam";   // bentuk header: beranda, akun, atau dalam
$menu_aktif    = "";

// Panggil bagian atas halaman (head, logo, nama museum, menu)
include "layout/header.php";
?>

  <!-- ===================== TULIS ATAU EDIT ARTIKEL ===================== -->
  <main>
    <?php if ($mode_edit) { ?>
    <h1 class="abs catalog-title"><a href="index.php">Beranda</a> / <a href="daftar_koleksi.php#data-artikel">Data Koleksi</a> / Edit Artikel</h1>
    <p class="abs catalog-intro">Ubah artikel <?= e($lama["nomor_artikel"]) ?>.<br>Perubahan langsung tampil di daftar artikel, profil musisi, dan pencarian.</p>
    <?php } else { ?>
    <h1 class="abs catalog-title"><a href="index.php">Beranda</a> / <a href="petugas.php">Panel Petugas</a> / Tulis Artikel</h1>
    <p class="abs catalog-intro">Tulis artikel untuk pengunjung dan siswa.<br>Nomor artikel dan lama baca dibuat otomatis.</p>
    <?php } ?>

    <hr class="rule rule--catalog">

    <div class="toolbar">
      <div class="toolbar__filter">
        <p class="toolbar__hitung">Masuk sebagai <?= e($_SESSION["petugas_nama"]) ?></p>
      </div>
      <nav class="jelajah" aria-label="Menu petugas">
        <a href="petugas.php">Panel Petugas</a>
        <a href="daftar_koleksi.php#data-artikel">Data Artikel</a>
        <a href="keluar.php">Keluar</a>
      </nav>
    </div>
  </main>

  <div class="flow">
    <form class="member-form form-lebar" action="tambah_artikel.php<?= $mode_edit ? "?edit=" . (int) $lama["id_artikel"] : "" ?>" method="post">
      <?php foreach ($galat as $pesan) { ?>
      <p class="kotak-galat"><?= e($pesan) ?></p>
      <?php } ?>

      <div class="isian-bagian">
        <h2 class="ext-label">1. Judul dan Ringkasan</h2>
        <div class="isian-dua">
          <div>
            <label class="member-label" for="a-judul">Judul (wajib)</label>
            <input class="member-input" id="a-judul" name="judul" type="text" maxlength="200" value="<?= e($isian["judul"]) ?>" required>
          </div>
          <div>
            <label class="member-label" for="a-topik">Topik (wajib)</label>
            <div class="pilih pilih--penuh">
              <select id="a-topik" name="topik" required>
                <option value="">Pilih topik</option>
                <?php foreach ($pilihan_topik as $topik) { ?>
                <option value="<?= $topik ?>" <?= $isian["topik"] == $topik ? "selected" : "" ?>><?= $topik ?></option>
                <?php } ?>
              </select>
              <svg class="pilih__panah" viewBox="0 0 31 15" fill="none" aria-hidden="true"><polyline points="1.5,1.5 15.5,13 29.5,1.5" stroke="#000" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
          </div>
        </div>
        <label class="member-label" for="a-ringkas">Ringkasan satu atau dua kalimat (wajib)</label>
        <textarea class="member-input member-input--area" id="a-ringkas" name="ringkasan" rows="3" maxlength="400" required><?= e($isian["ringkasan"]) ?></textarea>
      </div>

      <div class="isian-bagian">
        <h2 class="ext-label">2. Isi Artikel</h2>
        <p class="ext-kecil ext-petunjuk">Pisahkan paragraf dengan satu baris kosong. Baris yang diawali ## (contoh: ## Awal Mula) tampil sebagai subjudul.</p>
        <label class="member-label" for="a-isi">Isi (wajib, minimal 60 kata)</label>
        <textarea class="member-input member-input--area" id="a-isi" name="isi" rows="14" required><?= e($isian["isi"]) ?></textarea>
        <label class="member-label" for="a-poin">Poin penting, satu poin per baris (tidak wajib)</label>
        <textarea class="member-input member-input--area" id="a-poin" name="poin" rows="4"><?= e($isian["poin"]) ?></textarea>
      </div>

      <div class="isian-bagian">
        <h2 class="ext-label">3. Musisi yang Dibahas</h2>
        <div class="pilihan-cek">
          <?php foreach ($daftar_musisi as $nomor => $nama) { ?>
          <label><input type="checkbox" name="musisi[]" value="<?= e($nomor) ?>" <?= in_array($nomor, $musisi_dipilih) ? "checked" : "" ?>><?= e($nama) ?></label>
          <?php } ?>
        </div>
      </div>

      <div class="isian-bagian">
        <h2 class="ext-label">4. Genre yang Dibahas</h2>
        <div class="pilihan-cek">
          <?php foreach ($daftar_genre as $id => $nama) { ?>
          <label><input type="checkbox" name="genre[]" value="<?= $id ?>" <?= in_array($id, $genre_dipilih) ? "checked" : "" ?>><?= e($nama) ?></label>
          <?php } ?>
        </div>
      </div>

      <div class="form-kirim">
        <button class="member-button" type="submit"><?= $mode_edit ? "Simpan Perubahan" : "Terbitkan Artikel" ?></button>
        <?php if ($mode_edit) { ?>
        <a class="member-link" href="artikel.php?id=<?= urlencode($lama["slug"]) ?>">Batal</a>
        <a class="tombol-garis tombol-hapus" href="hapus.php?jenis=artikel&amp;kode=<?= (int) $lama["id_artikel"] ?>">Hapus artikel ini</a>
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
