<?php
/* =========================================================
   katalog.php | Katalog Musisi
   Museum Music Indonesian
   Satu file untuk Musisi Internasional dan Musisi Indonesia.
   katalog.php            musisi internasional
   katalog.php?kat=indonesia  musisi Indonesia
   katalog.php?kat=semua      semua musisi
   Kartu musisi dibaca dari tabel koleksi_musisi, jadi musisi
   baru dari formulir petugas langsung ikut tampil di sini.
   ========================================================= */

include "service/sesi.php";       // sesi login anggota dan petugas
include "service/database.php";   // koneksi MySQL
include "service/fungsi.php";     // fungsi bantu

// Ambil kategori dari alamat. Selain "indonesia" dan "semua", tampilkan internasional
$kat = $_GET["kat"] ?? "internasional";
if ($kat == "indonesia") {
    $judul_halaman = "Musisi Indonesia | Museum Music Indonesian";
} elseif ($kat == "semua") {
    $judul_halaman = "Semua Musisi | Museum Music Indonesian";
} else {
    $kat = "internasional";
    $judul_halaman = "Musisi Internasional | Museum Music Indonesian";
}

// 1. Semua musisi, urut sesuai waktu masuk koleksi
$daftar_musisi = ambil_semua("SELECT nomor_inventaris, slug, judul_koleksi, kategori_koleksi, genre_singkat,
                                     tahun_mulai_aktif, foto, foto_kartu
                              FROM koleksi_musisi
                              ORDER BY id_koleksi");
$genre_musisi  = genre_per_musisi();

// 2. Hitung jumlah musisi per kategori untuk teks di toolbar
$jumlah = ["internasional" => 0, "indonesia" => 0];
foreach ($daftar_musisi as $musisi) {
    $jumlah[$musisi["kategori_koleksi"] == "Musisi Indonesia" ? "indonesia" : "internasional"]++;
}

// 3. Pilihan filter genre: hanya genre yang dimiliki minimal satu musisi
$daftar_genre = ambil_semua("SELECT genre.nama_genre, genre.slug, COUNT(*) AS jumlah
                             FROM genre
                             JOIN koleksi_genre ON koleksi_genre.id_genre = genre.id_genre
                             GROUP BY genre.id_genre, genre.nama_genre, genre.slug
                             ORDER BY genre.nama_genre");

// 4. Pilihan filter dekade dari tahun mulai aktif, contoh 1994 masuk 1990-an
$daftar_dekade = [];
foreach ($daftar_musisi as $musisi) {
    if ($musisi["tahun_mulai_aktif"]) {
        $daftar_dekade[intdiv((int) $musisi["tahun_mulai_aktif"], 10) * 10] = true;
    }
}
ksort($daftar_dekade);

// 5. Aturan CSS filter dibuat dari data, karena genre dan dekade bisa bertambah.
//    Contoh hasil: .page:has(#f-genre option[value="rock"]:checked) .kartu-musisi:not(.g-rock)
$aturan = [];
foreach ($daftar_genre as $genre) {
    $aturan[] = '.page:has(#f-genre option[value="' . $genre["slug"] . '"]:checked) .kartu-musisi:not(.g-' . $genre["slug"] . ')';
}
foreach ($daftar_dekade as $dekade => $ada) {
    $aturan[] = '.page:has(#f-dekade option[value="' . $dekade . '"]:checked) .kartu-musisi:not(.dekade-' . $dekade . ')';
}
$gaya_tambahan = "    /* Filter genre dan dekade, dibuat oleh katalog.php */\n    "
               . implode(",\n    ", $aturan) . " {\n      display: none;\n    }";

$kelas_halaman = "page page--inner page--flow page--katalog";   // kelas pembungkus halaman
$jenis_header  = "dalam";   // bentuk header: beranda, akun, atau dalam
$menu_aktif    = "";   // garis bawah menu mengikuti pilihan kategori (lihat style.css)

// Panggil bagian atas halaman (head, logo, nama museum, menu)
include "layout/header.php";
?>

  <!-- ===================== KATALOG ===================== -->
  <main>
    <!-- Judul berganti sesuai pilihan kategori (lihat FILTER KATALOG di style.css) -->
    <h1 class="abs catalog-title"><a href="index.php">Beranda</a> / <span class="judul-pilihan judul-internasional">Musisi Internasional</span><span class="judul-pilihan judul-indonesia">Musisi Indonesia</span><span class="judul-pilihan judul-semua">Semua Musisi</span></h1>
    <p class="abs catalog-intro"><span class="judul-pilihan judul-internasional">Jelajahi profil band dan musisi internasional.<br>Pilih satu musisi untuk membaca biografi lengkapnya.</span><span class="judul-pilihan judul-indonesia">Jelajahi profil band dan musisi Indonesia.<br>Pilih satu musisi untuk membaca biografi lengkapnya.</span><span class="judul-pilihan judul-semua">Jelajahi seluruh koleksi musisi museum.<br>Gunakan filter untuk mempersempit hasil.</span></p>

    <?php include "layout/cari.php"; ?>

    <hr class="rule rule--catalog">

    <!-- Filter kategori, genre, dan tahun. Penyaringan dikerjakan CSS dengan :has() -->
    <div class="toolbar">
      <form class="toolbar__filter" aria-label="Filter koleksi musisi">
        <label class="pilih"><span class="sr">Kategori musisi</span>
          <select id="f-kat">
            <option value="semua" <?= $kat == "semua" ? "selected" : "" ?>>Semua kategori</option>
            <option value="internasional" <?= $kat == "internasional" ? "selected" : "" ?>>Musisi Internasional</option>
            <option value="indonesia" <?= $kat == "indonesia" ? "selected" : "" ?>>Musisi Indonesia</option>
          </select>
          <svg class="pilih__panah" viewBox="0 0 31 15" fill="none" aria-hidden="true"><polyline points="1.5,1.5 15.5,13 29.5,1.5" stroke="#000" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </label>
        <label class="pilih"><span class="sr">Genre</span>
          <select id="f-genre">
            <option value="" selected>Semua genre</option>
            <?php foreach ($daftar_genre as $genre) { ?>
            <option value="<?= e($genre["slug"]) ?>"><?= e($genre["nama_genre"]) ?> (<?= $genre["jumlah"] ?>)</option>
            <?php } ?>
          </select>
          <svg class="pilih__panah" viewBox="0 0 31 15" fill="none" aria-hidden="true"><polyline points="1.5,1.5 15.5,13 29.5,1.5" stroke="#000" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </label>
        <label class="pilih"><span class="sr">Tahun dibentuk atau mulai aktif</span>
          <select id="f-dekade">
            <option value="" selected>Semua tahun</option>
            <?php foreach ($daftar_dekade as $dekade => $ada) { ?>
            <option value="<?= $dekade ?>"><?= $dekade ?>-an</option>
            <?php } ?>
          </select>
          <svg class="pilih__panah" viewBox="0 0 31 15" fill="none" aria-hidden="true"><polyline points="1.5,1.5 15.5,13 29.5,1.5" stroke="#000" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </label>
        <p class="toolbar__hitung"><span class="judul-pilihan judul-internasional"><?= $jumlah["internasional"] ?> musisi internasional</span><span class="judul-pilihan judul-indonesia"><?= $jumlah["indonesia"] ?> musisi Indonesia</span><span class="judul-pilihan judul-semua"><?= count($daftar_musisi) ?> musisi dalam koleksi</span></p>
        <button type="reset" class="toolbar__reset">Atur ulang</button>
      </form>
      <nav class="jelajah" aria-label="Kategori lain">
        <?php if ($petugas_masuk) { ?>
        <a href="tambah_koleksi.php">Tambah Musisi</a>
        <?php } ?>
        <a href="tiket.php">Konser</a>
        <a href="artikel.php">Artikel</a>
      </nav>
    </div>

    <!-- Setiap kartu punya class kategori, genre (g-...), dan dekade untuk filter CSS -->
    <ul class="catalog-grid">
      <?php foreach ($daftar_musisi as $musisi) {
          $genre_kartu = $genre_musisi[$musisi["nomor_inventaris"]] ?? [];
          $kelas = ($musisi["kategori_koleksi"] == "Musisi Indonesia") ? "indonesia" : "internasional";
          foreach ($genre_kartu as $genre) {
              $kelas .= " g-" . $genre["slug"];
          }
          if ($musisi["tahun_mulai_aktif"]) {
              $kelas .= " dekade-" . intdiv((int) $musisi["tahun_mulai_aktif"], 10) * 10;
          }
      ?>
      <li class="kartu-musisi <?= e($kelas) ?>">
        <a class="card" href="detail.php?id=<?= e($musisi["slug"]) ?>">
          <!-- SLOT GAMBAR: foto musisi (299 x 369) -->
          <div class="slot card__photo">
            <?php isi_slot($musisi["foto_kartu"] ?: $musisi["foto"], "Foto " . $musisi["judul_koleksi"]); ?>
          </div>
          <div class="card__label">
            <span class="abs card__name"><?= e($musisi["judul_koleksi"]) ?></span>
            <span class="abs card__genre"><?= e($musisi["genre_singkat"]) ?></span>
          </div>
        </a>
      </li>
      <?php } ?>
    </ul>
  </main>

<?php
// Panggil bagian bawah halaman (hak cipta, kontak, penutup </body></html>)
include "layout/footer.php";
?>
