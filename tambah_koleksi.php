<?php
/* =========================================================
   tambah_koleksi.php | Tambah dan Edit Musisi (khusus petugas)
   Museum Music Indonesian
   Satu formulir untuk dua pekerjaan:
   tambah_koleksi.php                  tambah musisi baru (INSERT)
   tambah_koleksi.php?edit=MMI-MUS-003  ubah data musisi (UPDATE)
   Controller: menerima formulir (method POST), memeriksa dan
   membersihkan isian, mengunggah foto, lalu menyimpan ke tabel
   koleksi_musisi, genre, koleksi_genre, dan karya (Model).
   View: formulir HTML di bagian bawah file.
   Semua halaman membaca dari tabel yang sama, sehingga hasil
   tambah atau edit langsung tampil di katalog, detail, dan pencarian.
   ========================================================= */

include "service/cek_login.php";  // hanya petugas yang sudah masuk
include "service/database.php";   // koneksi MySQL
include "service/fungsi.php";     // fungsi bantu

// Pilihan genre untuk formulir, diambil dari tabel genre
$daftar_genre = [];
foreach (ambil_semua("SELECT id_genre, nama_genre FROM genre ORDER BY nama_genre") as $genre) {
    $daftar_genre[$genre["id_genre"]] = $genre["nama_genre"];
}

// Pilihan yang sama persis dengan ENUM di tabel
$pilihan_kategori = ["Musisi Internasional", "Musisi Indonesia"];
$pilihan_jenis    = ["Band", "Musisi solo"];
$pilihan_catatan  = ["anggota pendiri", "formasi yang paling dikenal", "formasi saat ini", "nama lahir"];
$jumlah_baris_karya = 6;   // baris isian album dan lagu (khusus tambah)

/* ---------- Mode edit: ambil data lama dari tabel ---------- */
$lama = null;
if (isset($_GET["edit"])) {
    $lama = ambil_satu("SELECT * FROM koleksi_musisi WHERE nomor_inventaris = '" . aman($_GET["edit"]) . "'");
    if (!$lama) {
        pesan_kilat("Musisi yang ingin diedit tidak ditemukan.");
        header("Location: daftar_koleksi.php");
        exit;
    }
}
$mode_edit = ($lama != null);

// Nilai awal formulir: kosong untuk tambah, data lama untuk edit
$isian = [
    "nomor_inventaris"  => nomor_berikutnya("koleksi_musisi", "nomor_inventaris", "MMI-MUS-", 3),
    "judul_koleksi"     => "",
    "kategori_koleksi"  => "",
    "jenis_musisi"      => "",
    "asal"              => "",
    "tahun_mulai_aktif" => "",
    "tahun_perolehan"   => date("Y"),
    "id_genre"          => "",
    "genre_baru"        => "",
    "genre_baru_ket"    => "",
    "genre_singkat"     => "",
    "anggota"           => "",
    "anggota_catatan"   => "",
    "biografi"          => "",
    "foto_url"          => "",
    "kredit_foto"       => "",
    "kredit_url"        => "",
];
$genre_tambahan = [];   // id genre yang dicentang
$karya_musisi   = [];   // karya yang sudah ada (mode edit)

if ($mode_edit) {
    foreach ($isian as $kolom => $nilai) {
        $isian[$kolom] = $lama[$kolom] ?? "";
    }
    // Foto dari folder website tidak ditampilkan di kolom URL, cukup sebagai pratinjau
    $isian["foto_url"] = preg_match("~^https?://~i", (string) $lama["foto"]) ? $lama["foto"] : "";
    $nomor_lama = aman($lama["nomor_inventaris"]);
    $genre_lama = ambil_semua("SELECT id_genre FROM koleksi_genre WHERE nomor_inventaris = '$nomor_lama' ORDER BY urutan");
    foreach ($genre_lama as $posisi => $baris) {
        if ($posisi == 0) {
            $isian["id_genre"] = $baris["id_genre"];
        } else {
            $genre_tambahan[] = (int) $baris["id_genre"];
        }
    }
    $karya_musisi = ambil_semua("SELECT * FROM karya WHERE nomor_inventaris = '$nomor_lama' ORDER BY tahun, urutan");
}

$karya_isian = [];   // baris album dan lagu baru (mode tambah)
for ($i = 0; $i < $jumlah_baris_karya; $i++) {
    $karya_isian[$i] = ["jenis" => $i < 2 ? "Album" : "Lagu", "judul" => "", "album" => "", "tahun" => "", "spotify" => ""];
}
$galat = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Ambil isian formulir dan buang spasi di awal dan akhir
    foreach ($isian as $kolom => $nilai) {
        $isian[$kolom] = trim($_POST[$kolom] ?? "");
    }
    if ($mode_edit) {
        $isian["nomor_inventaris"] = $lama["nomor_inventaris"];   // nomor inventaris tidak boleh diubah
    }
    $genre_tambahan = [];
    foreach ($_POST["genre_tambahan"] ?? [] as $id) {
        if (isset($daftar_genre[$id]) && $id != $isian["id_genre"]) {
            $genre_tambahan[] = (int) $id;
        }
    }
    foreach ($karya_isian as $i => $baris) {
        foreach ($baris as $kolom => $nilai) {
            $karya_isian[$i][$kolom] = trim($_POST["karya"][$i][$kolom] ?? "");
        }
    }
    $tahun_aktif = (int) $isian["tahun_mulai_aktif"];
    $tahun_oleh  = (int) $isian["tahun_perolehan"];

    // 2. Periksa isian
    if (!preg_match("/^MMI-MUS-[0-9]{3}$/", $isian["nomor_inventaris"])) {
        $galat[] = "Nomor inventaris harus berformat MMI-MUS-011.";
    }
    if ($isian["judul_koleksi"] == "" || mb_strlen($isian["judul_koleksi"]) > 150) {
        $galat[] = "Nama musisi wajib diisi (paling banyak 150 huruf).";
    } else {
        // Nama tidak boleh sama dengan musisi lain (mencegah data ganda).
        // Saat edit, nama milik data itu sendiri tidak dihitung.
        $nama_cek  = aman($isian["judul_koleksi"]);
        $nomor_cek = aman($isian["nomor_inventaris"]);
        $kembar = ambil_satu("SELECT nomor_inventaris FROM koleksi_musisi
                              WHERE LOWER(judul_koleksi) = LOWER('$nama_cek')
                                AND nomor_inventaris != '$nomor_cek'");
        if ($kembar) {
            $galat[] = "Musisi bernama " . $isian["judul_koleksi"] . " sudah ada di koleksi ("
                     . $kembar["nomor_inventaris"] . "). Gunakan Edit untuk mengubah datanya.";
        }
    }
    if (!in_array($isian["kategori_koleksi"], $pilihan_kategori)) {
        $galat[] = "Pilih kategori musisi.";
    }
    if (!in_array($isian["jenis_musisi"], $pilihan_jenis)) {
        $galat[] = "Pilih jenis musisi.";
    }
    if ($isian["asal"] == "" || mb_strlen($isian["asal"]) > 100) {
        $galat[] = "Asal musisi wajib diisi (paling banyak 100 huruf).";
    }
    if ($tahun_aktif < 1901 || $tahun_aktif > 2155 || $tahun_oleh < 1901 || $tahun_oleh > 2155) {
        $galat[] = "Tahun harus di antara 1901 dan 2155.";
    }
    if (!isset($daftar_genre[$isian["id_genre"]])) {
        $galat[] = "Pilih genre utama.";
    }
    if (mb_strlen($isian["genre_baru"]) > 50 || mb_strlen($isian["genre_baru_ket"]) > 255 || mb_strlen($isian["genre_singkat"]) > 60) {
        $galat[] = "Nama genre baru paling banyak 50 huruf dan label kartu paling banyak 60 huruf.";
    }
    if (mb_strlen($isian["biografi"]) < 80) {
        $galat[] = "Biografi wajib diisi, minimal 80 karakter (sekitar dua kalimat).";
    }
    if (mb_strlen($isian["anggota"]) > 255) {
        $galat[] = "Isian anggota paling banyak 255 huruf.";
    }
    if ($isian["anggota_catatan"] != "" && !in_array($isian["anggota_catatan"], $pilihan_catatan)) {
        $galat[] = "Pilih keterangan anggota dari daftar.";
    }
    $ada_file_foto = isset($_FILES["foto_file"]) && $_FILES["foto_file"]["error"] != UPLOAD_ERR_NO_FILE;
    $punya_foto_lama = $mode_edit && $lama["foto"];
    if (!$ada_file_foto && $isian["foto_url"] == "" && !$punya_foto_lama) {
        $galat[] = "Foto wajib diisi: unggah file foto atau tempel alamat foto (URL).";
    }
    if (!url_gambar_valid($isian["foto_url"]) || !url_gambar_valid($isian["kredit_url"]) || mb_strlen($isian["foto_url"]) > 255) {
        $galat[] = "Alamat foto dan sumber foto harus diawali http:// atau https:// (paling banyak 255 karakter).";
    }

    // Baris karya (khusus tambah): baris tanpa judul dilewati
    $karya_siap = [];
    if (!$mode_edit) {
        foreach ($karya_isian as $i => $baris) {
            if ($baris["judul"] == "") {
                continue;
            }
            $nomor_baris = $i + 1;
            $tahun_karya = (int) $baris["tahun"];
            if (!in_array($baris["jenis"], ["Album", "Lagu"])) {
                $galat[] = "Karya baris $nomor_baris: pilih jenis Album atau Lagu.";
            }
            if ($tahun_karya < 1901 || $tahun_karya > 2155) {
                $galat[] = "Karya baris $nomor_baris: isi tahun rilis.";
            }
            $spotify = "";
            if ($baris["spotify"] != "") {
                $spotify = ambil_id_spotify($baris["spotify"], $baris["jenis"] == "Album" ? "album" : "track");
                if ($spotify == "") {
                    $galat[] = "Karya baris $nomor_baris: tautan Spotify harus tautan " . ($baris["jenis"] == "Album" ? "album (open.spotify.com/album/...)" : "lagu (open.spotify.com/track/...)") . ".";
                }
            }
            $karya_siap[] = $baris + ["tahun_angka" => $tahun_karya, "spotify_id" => $spotify];
        }
    }

    // 3. Unggah foto hanya jika isian lain sudah benar
    $alamat_foto = $isian["foto_url"];
    if (count($galat) == 0 && $ada_file_foto) {
        $hasil_unggah = unggah_gambar("foto_file", buat_slug($isian["judul_koleksi"]), $galat);
        if ($hasil_unggah) {
            $alamat_foto = $hasil_unggah;
        }
    }

    // 4. Jika tidak ada galat, sanitasi lalu simpan ke MySQL
    if (count($galat) == 0) {
        $nomor      = aman($isian["nomor_inventaris"]);
        $slug       = slug_unik("koleksi_musisi", buat_slug($isian["judul_koleksi"]), "slug", $lama["slug"] ?? "");
        $keterangan = ($isian["jenis_musisi"] == "Band" ? "Dibentuk tahun " : "Aktif sejak ") . $tahun_aktif;
        $label      = $isian["genre_singkat"] != "" ? $isian["genre_singkat"] : $daftar_genre[$isian["id_genre"]];

        // Foto: pakai foto baru jika ada, jika tidak tetap memakai foto lama (mode edit)
        $foto       = $alamat_foto;
        $foto_kartu = $alamat_foto;
        if ($mode_edit && $alamat_foto == "") {
            $foto       = $lama["foto"];
            $foto_kartu = $lama["foto_kartu"];
        }

        // Pasangan kolom => nilai yang sudah aman untuk SQL
        $data = [
            "slug"              => "'" . aman($slug) . "'",
            "judul_koleksi"     => "'" . aman($isian["judul_koleksi"]) . "'",
            "kategori_koleksi"  => "'" . aman($isian["kategori_koleksi"]) . "'",
            "jenis_musisi"      => "'" . aman($isian["jenis_musisi"]) . "'",
            "genre_singkat"     => "'" . aman($label) . "'",
            "asal"              => "'" . aman($isian["asal"]) . "'",
            "tahun_mulai_aktif" => $tahun_aktif,
            "keterangan_tahun"  => "'" . aman($keterangan) . "'",
            "tahun_perolehan"   => $tahun_oleh,
            "anggota"           => teks_atau_null($isian["anggota"]),
            "anggota_catatan"   => teks_atau_null($isian["anggota_catatan"]),
            "biografi"          => "'" . aman($isian["biografi"]) . "'",
            "foto"              => teks_atau_null($foto),
            "foto_kartu"        => teks_atau_null($foto_kartu),
            "kredit_foto"       => teks_atau_null($isian["kredit_foto"]),
            "kredit_url"        => teks_atau_null($isian["kredit_url"]),
        ];

        if ($mode_edit) {
            // UPDATE: ubah baris musisi yang nomornya sama
            $pasangan = [];
            foreach ($data as $kolom => $nilai) {
                $pasangan[] = "$kolom = $nilai";
            }
            $sql = "UPDATE koleksi_musisi SET " . implode(", ", $pasangan) . " WHERE nomor_inventaris = '$nomor'";
        } else {
            // INSERT: tambah baris baru
            $data["nomor_inventaris"] = "'$nomor'";
            $sql = "INSERT INTO koleksi_musisi (" . implode(", ", array_keys($data)) . ") VALUES (" . implode(", ", $data) . ")";
        }

        if (jalankan($sql)) {
            // a. Genre: hapus susunan lama, lalu simpan ulang. Utama di urutan 1,
            //    lalu genre tambahan, lalu genre baru
            jalankan("DELETE FROM koleksi_genre WHERE nomor_inventaris = '$nomor'");
            $urutan_genre = array_merge([(int) $isian["id_genre"]], $genre_tambahan);
            if ($isian["genre_baru"] != "") {
                $nama_baru = aman($isian["genre_baru"]);
                $sudah_ada = ambil_satu("SELECT id_genre FROM genre WHERE nama_genre = '$nama_baru'");
                if ($sudah_ada) {
                    $urutan_genre[] = (int) $sudah_ada["id_genre"];
                } else {
                    $slug_genre = slug_unik("genre", buat_slug($isian["genre_baru"]));
                    jalankan("INSERT INTO genre (nama_genre, slug, deskripsi)
                              VALUES ('$nama_baru', '" . aman($slug_genre) . "', " . teks_atau_null($isian["genre_baru_ket"]) . ")");
                    $urutan_genre[] = mysqli_insert_id($koneksi);
                }
            }
            foreach (array_values(array_unique($urutan_genre)) as $posisi => $id_genre) {
                jalankan("INSERT INTO koleksi_genre (nomor_inventaris, id_genre, urutan) VALUES ('$nomor', $id_genre, " . ($posisi + 1) . ")");
            }

            // b. Album dan lagu baru (khusus tambah). Empat album pertama masuk Diskografi Terpilih
            $nomor_album = 0;
            foreach ($karya_siap as $urutan => $karya) {
                $slug_karya = slug_unik("karya", $slug . "-" . buat_slug($karya["judul"]));
                $diskografi = "NULL";
                if ($karya["jenis"] == "Album" && $nomor_album < 4) {
                    $nomor_album++;
                    $diskografi = $nomor_album;
                }
                $album = teks_atau_null($karya["album"]);   // disimpan untuk semua jenis, kosong menjadi NULL
                jalankan("INSERT INTO karya (slug, nomor_inventaris, judul, jenis, album, tahun, spotify_id, urutan, urutan_diskografi)
                          VALUES ('" . aman($slug_karya) . "', '$nomor', '" . aman($karya["judul"]) . "', '" . aman($karya["jenis"]) . "',
                                  $album, " . $karya["tahun_angka"] . ", " . teks_atau_null($karya["spotify_id"]) . ", " . ($urutan + 1) . ", $diskografi)");
            }

            // c. Foto lama yang sudah diganti dihapus dari folder unggahan
            if ($mode_edit && $alamat_foto != "") {
                hapus_file_unggahan($lama["foto"]);
                hapus_file_unggahan($lama["foto_kartu"]);
            }

            // d. Pindah ke halaman profil musisi
            if ($mode_edit) {
                pesan_kilat("Perubahan data " . $isian["judul_koleksi"] . " tersimpan.", "daftar_koleksi.php", "Kembali ke Data Koleksi");
            } else {
                pesan_kilat($isian["judul_koleksi"] . " tersimpan dan sudah tampil di katalog.", "tambah_karya.php?musisi=" . urlencode($isian["nomor_inventaris"]), "Tambah karya");
            }
            header("Location: detail.php?id=" . urlencode($slug));
            exit;
        } elseif (mysqli_errno($koneksi) == 1062) {
            $galat[] = "Nomor inventaris " . $isian["nomor_inventaris"] . " sudah dipakai koleksi lain.";
        } else {
            $galat[] = "Data gagal disimpan: " . mysqli_error($koneksi);
        }
    }
}

$judul_halaman = ($mode_edit ? "Edit Musisi" : "Tambah Musisi") . " | Museum Music Indonesian";
$kelas_halaman = "page page--inner page--flow";   // kelas pembungkus halaman
$jenis_header  = "dalam";   // bentuk header: beranda, akun, atau dalam
$menu_aktif    = "";   // menu yang diberi garis bawah

// Panggil bagian atas halaman (head, logo, nama museum, menu)
include "layout/header.php";
?>

  <!-- ===================== TAMBAH ATAU EDIT MUSISI ===================== -->
  <main>
    <?php if ($mode_edit) { ?>
    <h1 class="abs catalog-title"><a href="index.php">Beranda</a> / <a href="daftar_koleksi.php">Data Koleksi</a> / Edit Musisi</h1>
    <p class="abs catalog-intro">Ubah data <?= e($lama["judul_koleksi"]) ?> (<?= e($lama["nomor_inventaris"]) ?>).<br>Perubahan langsung tampil di katalog, profil, konser, artikel, dan pencarian.</p>
    <?php } else { ?>
    <h1 class="abs catalog-title"><a href="index.php">Beranda</a> / <a href="petugas.php">Panel Petugas</a> / Tambah Musisi</h1>
    <p class="abs catalog-intro">Isi profil musisi selengkap halaman musisi lain.<br>Setelah disimpan, profil langsung tampil di katalog, detail, dan pencarian.</p>
    <?php } ?>

    <hr class="rule rule--catalog">

    <div class="toolbar">
      <div class="toolbar__filter">
        <p class="toolbar__hitung">Masuk sebagai <?= e($_SESSION["petugas_nama"]) ?></p>
      </div>
      <nav class="jelajah" aria-label="Menu petugas">
        <a href="petugas.php">Panel Petugas</a>
        <a href="daftar_koleksi.php">Data Koleksi</a>
        <a href="keluar.php">Keluar</a>
      </nav>
    </div>
  </main>

  <div class="flow">
    <!-- enctype multipart/form-data wajib agar file foto ikut terkirim -->
    <form class="member-form form-lebar" action="tambah_koleksi.php<?= $mode_edit ? "?edit=" . urlencode($lama["nomor_inventaris"]) : "" ?>" method="post" enctype="multipart/form-data">
      <?php foreach ($galat as $pesan) { ?>
      <p class="kotak-galat"><?= e($pesan) ?></p>
      <?php } ?>
      <?php if (count($galat) > 0) { ?>
      <p class="kotak-galat">Jika tadi memilih file foto, pilih ulang file tersebut sebelum menekan Simpan.</p>
      <?php } ?>

      <!-- 1. IDENTITAS -->
      <div class="isian-bagian">
        <h2 class="ext-label">1. Identitas Musisi</h2>
        <div class="isian-dua">
          <div>
            <label class="member-label" for="k-nomor">Nomor inventaris <?= $mode_edit ? "(tidak bisa diubah)" : "(wajib)" ?></label>
            <input class="member-input" id="k-nomor" name="nomor_inventaris" type="text" pattern="MMI-MUS-[0-9]{3}" value="<?= e($isian["nomor_inventaris"]) ?>" <?= $mode_edit ? "readonly" : "" ?> required>
          </div>
          <div>
            <label class="member-label" for="k-judul">Nama musisi atau band (wajib)</label>
            <input class="member-input" id="k-judul" name="judul_koleksi" type="text" maxlength="150" placeholder="Barasuara" value="<?= e($isian["judul_koleksi"]) ?>" required>
          </div>
          <div>
            <label class="member-label" for="k-kategori">Kategori (wajib)</label>
            <div class="pilih pilih--penuh">
              <select id="k-kategori" name="kategori_koleksi" required>
                <option value="">Pilih kategori</option>
                <?php foreach ($pilihan_kategori as $k) { ?>
                <option value="<?= $k ?>" <?= $isian["kategori_koleksi"] == $k ? "selected" : "" ?>><?= $k ?></option>
                <?php } ?>
              </select>
              <svg class="pilih__panah" viewBox="0 0 31 15" fill="none" aria-hidden="true"><polyline points="1.5,1.5 15.5,13 29.5,1.5" stroke="#000" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
          </div>
          <fieldset class="isian-grup">
            <legend class="member-label">Jenis musisi (wajib)</legend>
            <div class="pilihan-kartu">
              <?php foreach ($pilihan_jenis as $j) { ?>
              <label><input type="radio" name="jenis_musisi" value="<?= $j ?>" <?= $isian["jenis_musisi"] == $j ? "checked" : "" ?> required><span><?= $j ?><small><?= $j == "Band" ? "Tahun tampil sebagai Dibentuk tahun ..." : "Tahun tampil sebagai Aktif sejak ..." ?></small></span></label>
              <?php } ?>
            </div>
          </fieldset>
          <div>
            <label class="member-label" for="k-asal">Asal (wajib)</label>
            <input class="member-input" id="k-asal" name="asal" type="text" maxlength="100" placeholder="Jakarta" value="<?= e($isian["asal"]) ?>" required>
          </div>
          <div class="isian-dua">
            <div>
              <label class="member-label" for="k-aktif">Tahun mulai aktif (wajib)</label>
              <input class="member-input" id="k-aktif" name="tahun_mulai_aktif" type="number" min="1901" max="2155" value="<?= e($isian["tahun_mulai_aktif"]) ?>" required>
            </div>
            <div>
              <label class="member-label" for="k-oleh">Tahun masuk koleksi (wajib)</label>
              <input class="member-input" id="k-oleh" name="tahun_perolehan" type="number" min="1901" max="2155" value="<?= e($isian["tahun_perolehan"]) ?>" required>
            </div>
          </div>
        </div>
      </div>

      <!-- 2. GENRE -->
      <div class="isian-bagian">
        <h2 class="ext-label">2. Genre</h2>
        <div class="isian-dua">
          <div>
            <label class="member-label" for="k-genre">Genre utama (wajib)</label>
            <div class="pilih pilih--penuh">
              <select id="k-genre" name="id_genre" required>
                <option value="">Pilih genre</option>
                <?php foreach ($daftar_genre as $id => $nama) { ?>
                <option value="<?= $id ?>" <?= $isian["id_genre"] == $id ? "selected" : "" ?>><?= e($nama) ?></option>
                <?php } ?>
              </select>
              <svg class="pilih__panah" viewBox="0 0 31 15" fill="none" aria-hidden="true"><polyline points="1.5,1.5 15.5,13 29.5,1.5" stroke="#000" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
          </div>
          <div>
            <label class="member-label" for="k-label">Label di kartu katalog (tidak wajib)</label>
            <input class="member-input" id="k-label" name="genre_singkat" type="text" maxlength="60" placeholder="Kosongkan agar sama dengan genre utama" value="<?= e($isian["genre_singkat"]) ?>">
          </div>
        </div>
        <p class="member-label">Genre tambahan (boleh lebih dari satu)</p>
        <div class="pilihan-cek">
          <?php foreach ($daftar_genre as $id => $nama) { ?>
          <label><input type="checkbox" name="genre_tambahan[]" value="<?= $id ?>" <?= in_array($id, $genre_tambahan) ? "checked" : "" ?>><?= e($nama) ?></label>
          <?php } ?>
        </div>
        <div class="isian-dua">
          <div>
            <label class="member-label" for="k-genre-baru">Genre baru jika belum ada di daftar (tidak wajib)</label>
            <input class="member-input" id="k-genre-baru" name="genre_baru" type="text" maxlength="50" placeholder="Contoh: Indie Rock" value="<?= e($isian["genre_baru"]) ?>">
          </div>
          <div>
            <label class="member-label" for="k-genre-ket">Keterangan singkat genre baru</label>
            <input class="member-input" id="k-genre-ket" name="genre_baru_ket" type="text" maxlength="255" placeholder="Tampil di samping profil, di bawah nama genre" value="<?= e($isian["genre_baru_ket"]) ?>">
          </div>
        </div>
      </div>

      <!-- 3. PROFIL -->
      <div class="isian-bagian">
        <h2 class="ext-label">3. Anggota dan Biografi</h2>
        <div class="isian-dua">
          <div>
            <label class="member-label" for="k-anggota">Anggota band atau nama lahir</label>
            <input class="member-input" id="k-anggota" name="anggota" type="text" maxlength="255" placeholder="Iga Massardi, Asteriska, Gerald Situmorang" value="<?= e($isian["anggota"]) ?>">
          </div>
          <div>
            <label class="member-label" for="k-catatan">Keterangan anggota</label>
            <div class="pilih pilih--penuh">
              <select id="k-catatan" name="anggota_catatan">
                <option value="">Tanpa keterangan</option>
                <?php foreach ($pilihan_catatan as $c) { ?>
                <option value="<?= $c ?>" <?= $isian["anggota_catatan"] == $c ? "selected" : "" ?>><?= ucfirst($c) ?></option>
                <?php } ?>
              </select>
              <svg class="pilih__panah" viewBox="0 0 31 15" fill="none" aria-hidden="true"><polyline points="1.5,1.5 15.5,13 29.5,1.5" stroke="#000" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
          </div>
        </div>
        <label class="member-label" for="k-bio">Biografi (wajib, minimal 80 karakter)</label>
        <textarea class="member-input member-input--area" id="k-bio" name="biografi" rows="8" required placeholder="Tulis sejarah singkat musisi. Pisahkan paragraf dengan satu baris kosong."><?= e($isian["biografi"]) ?></textarea>
      </div>

      <!-- 4. FOTO -->
      <div class="isian-bagian">
        <h2 class="ext-label">4. Foto</h2>
        <?php if ($mode_edit && $lama["foto"]) { ?>
        <div class="foto-sekarang">
          <span class="slot foto-sekarang__gambar"><img src="<?= e($lama["foto"]) ?>" alt="Foto <?= e($lama["judul_koleksi"]) ?> saat ini"></span>
          <p class="ext-kecil">Foto saat ini. Biarkan kedua kolom di bawah kosong agar tetap memakai foto ini, atau isi salah satunya untuk mengganti foto.</p>
        </div>
        <?php } else { ?>
        <p class="ext-kecil ext-petunjuk">Isi salah satu: unggah file foto (JPG, PNG, WEBP, paling besar 2 MB) atau tempel alamat foto dari internet. Foto dipakai di kartu katalog, profil, dan pemutar.</p>
        <?php } ?>
        <div class="isian-dua">
          <div>
            <label class="member-label" for="k-foto">Unggah file foto</label>
            <input class="member-input member-input--file" id="k-foto" name="foto_file" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
          </div>
          <div>
            <label class="member-label" for="k-foto-url">Atau alamat foto (URL)</label>
            <input class="member-input" id="k-foto-url" name="foto_url" type="url" maxlength="255" placeholder="https://..." value="<?= e($isian["foto_url"]) ?>">
          </div>
          <div>
            <label class="member-label" for="k-kredit">Keterangan foto (tidak wajib)</label>
            <input class="member-input" id="k-kredit" name="kredit_foto" type="text" maxlength="200" placeholder="Barasuara saat tampil di Jakarta, 2019" value="<?= e($isian["kredit_foto"]) ?>">
          </div>
          <div>
            <label class="member-label" for="k-kredit-url">Sumber foto (tidak wajib)</label>
            <input class="member-input" id="k-kredit-url" name="kredit_url" type="url" maxlength="255" placeholder="https://commons.wikimedia.org/wiki/File:..." value="<?= e($isian["kredit_url"]) ?>">
          </div>
        </div>
      </div>

      <!-- 5. KARYA -->
      <div class="isian-bagian">
        <?php if ($mode_edit) { ?>
        <h2 class="ext-label">5. Album dan Lagu Musisi Ini</h2>
        <p class="ext-kecil ext-petunjuk">Album dan lagu diubah satu per satu lewat tombol Edit di bawah.</p>
        <?php if (count($karya_musisi) == 0) { ?>
        <p class="kosong-kecil">Belum ada karya.</p>
        <?php } else { ?>
        <ul class="favorit-daftar">
          <?php foreach ($karya_musisi as $karya) { ?>
          <li class="favorit">
            <span class="favorit__tipe"><?= e($karya["jenis"]) ?></span>
            <span><?= e($karya["judul"]) ?></span>
            <span class="favorit__meta"><?= e($karya["tahun"]) ?> · <?= $karya["spotify_id"] ? "Ada pemutar Spotify" : "Belum ada Spotify" ?></span>
            <span class="favorit__aksi">
              <a class="tombol-garis tombol-kecil" href="tambah_karya.php?edit=<?= (int) $karya["id_karya"] ?>">Edit</a>
              <a class="tombol-garis tombol-kecil tombol-hapus" href="hapus.php?jenis=karya&amp;kode=<?= (int) $karya["id_karya"] ?>">Hapus</a>
            </span>
          </li>
          <?php } ?>
        </ul>
        <?php } ?>
        <p class="ext-teks ext-tautan"><a href="tambah_karya.php?musisi=<?= urlencode($lama["nomor_inventaris"]) ?>">Tambah album atau lagu</a></p>
        <?php } else { ?>
        <h2 class="ext-label">5. Album dan Lagu (tidak wajib, bisa ditambah nanti)</h2>
        <p class="ext-kecil ext-petunjuk">Baris tanpa judul dilewati. Buka album atau lagu di Spotify, pilih Bagikan lalu Salin tautan, kemudian tempel di kolom Spotify. Album memakai tautan album, lagu memakai tautan lagu. Empat album pertama tampil di Diskografi Terpilih.</p>
        <div class="karya-isian karya-isian--kepala" aria-hidden="true"><span>No</span><span>Jenis</span><span>Judul</span><span>Kolom Album (tidak wajib)</span><span>Tahun</span><span>Tautan Spotify</span></div>
        <?php foreach ($karya_isian as $i => $baris) { ?>
        <div class="karya-isian">
          <span class="karya-isian__no"><?= $i + 1 ?></span>
          <div class="pilih pilih--penuh pilih--baris">
            <select name="karya[<?= $i ?>][jenis]" aria-label="Jenis karya <?= $i + 1 ?>">
              <option value="Album" <?= $baris["jenis"] == "Album" ? "selected" : "" ?>>Album</option>
              <option value="Lagu" <?= $baris["jenis"] == "Lagu" ? "selected" : "" ?>>Lagu</option>
            </select>
            <svg class="pilih__panah" viewBox="0 0 31 15" fill="none" aria-hidden="true"><polyline points="1.5,1.5 15.5,13 29.5,1.5" stroke="#000" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </div>
          <input class="member-input" name="karya[<?= $i ?>][judul]" type="text" maxlength="150" aria-label="Judul karya <?= $i + 1 ?>" value="<?= e($baris["judul"]) ?>">
          <input class="member-input" name="karya[<?= $i ?>][album]" type="text" maxlength="150" aria-label="Kolom album karya <?= $i + 1 ?>" value="<?= e($baris["album"]) ?>">
          <input class="member-input" name="karya[<?= $i ?>][tahun]" type="number" min="1901" max="2155" aria-label="Tahun karya <?= $i + 1 ?>" value="<?= e($baris["tahun"]) ?>">
          <input class="member-input" name="karya[<?= $i ?>][spotify]" type="text" aria-label="Tautan Spotify karya <?= $i + 1 ?>" placeholder="https://open.spotify.com/..." value="<?= e($baris["spotify"]) ?>">
        </div>
        <?php } ?>
        <?php } ?>
      </div>

      <div class="form-kirim">
        <button class="member-button" type="submit"><?= $mode_edit ? "Simpan Perubahan" : "Simpan Musisi" ?></button>
        <?php if ($mode_edit) { ?>
        <a class="member-link" href="detail.php?id=<?= urlencode($lama["slug"]) ?>">Batal</a>
        <a class="tombol-garis tombol-hapus" href="hapus.php?jenis=musisi&amp;kode=<?= urlencode($lama["nomor_inventaris"]) ?>">Hapus musisi ini</a>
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
