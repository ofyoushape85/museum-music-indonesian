<?php
/* =========================================================
   artikel.php | Artikel
   Museum Music Indonesian
   Satu file untuk daftar artikel dan halaman baca.
   artikel.php              daftar artikel
   artikel.php?id=hip-hop   isi satu artikel
   Semua artikel dibaca dari tabel artikel, jadi artikel baru
   dari panel petugas langsung tampil di sini.
   ========================================================= */

include "service/sesi.php";       // sesi login anggota dan petugas
include "service/database.php";   // koneksi MySQL
include "service/fungsi.php";     // fungsi bantu

// Topik artikel: nilai ENUM di tabel => id tab di halaman
$daftar_topik = [
    "Genre musik"     => "topik-genre-musik",
    "Musik Indonesia" => "topik-musik-indonesia",
    "Sejarah rekaman" => "topik-sejarah-rekaman",
];

// Ambil id dari alamat. Jika kosong atau tidak dikenal, tampilkan daftar artikel
$id      = $_GET["id"] ?? "";
$artikel = null;
if ($id != "") {
    $artikel = ambil_satu("SELECT * FROM artikel WHERE slug = '" . aman($id) . "'");
}

// Musisi yang dibahas setiap artikel: [id_artikel => [musisi, ...]]
$musisi_artikel = [];
$sql_musisi = "SELECT artikel_koleksi.id_artikel, koleksi_musisi.slug, koleksi_musisi.judul_koleksi,
                      koleksi_musisi.genre_singkat, koleksi_musisi.tahun_mulai_aktif
               FROM artikel_koleksi
               JOIN koleksi_musisi ON koleksi_musisi.nomor_inventaris = artikel_koleksi.nomor_inventaris
               ORDER BY koleksi_musisi.nomor_inventaris";
foreach (ambil_semua($sql_musisi) as $baris) {
    $musisi_artikel[$baris["id_artikel"]][] = $baris;
}

if ($artikel) {
    $id_artikel = (int) $artikel["id_artikel"];
    $genre_artikel = ambil_semua("SELECT genre.nama_genre FROM artikel_genre
                                  JOIN genre ON genre.id_genre = artikel_genre.id_genre
                                  WHERE artikel_genre.id_artikel = $id_artikel
                                  ORDER BY genre.nama_genre");
    $topik = aman($artikel["topik"]);
    $artikel_lain = ambil_semua("SELECT slug, judul, topik FROM artikel
                                 WHERE id_artikel <> $id_artikel
                                 ORDER BY (topik = '$topik') DESC, id_artikel LIMIT 3");
    // Isi artikel: paragraf dipisah baris kosong, baris berawalan ## menjadi subjudul
    $paragraf = preg_split("/\R\s*\R/", trim($artikel["isi"]));
    $poin     = array_filter(array_map("trim", preg_split("/\R/", (string) $artikel["poin"])));
    $judul_halaman = $artikel["judul"] . " | Museum Music Indonesian";
} else {
    $daftar_artikel = ambil_semua("SELECT * FROM artikel ORDER BY id_artikel");
    $judul_halaman  = "Artikel | Museum Music Indonesian";
}

$kelas_halaman = "page page--inner page--flow";   // kelas pembungkus halaman
$jenis_header  = "dalam";   // bentuk header: beranda, akun, atau dalam
$menu_aktif    = "";        // menu yang diberi garis bawah

// Panggil bagian atas halaman (head, logo, nama museum, menu)
include "layout/header.php";
?>

<?php if (!$artikel) { ?>
<!-- ======================================================
     DAFTAR ARTIKEL  (artikel.php)
     ====================================================== -->
  <main>
    <!-- Penanda tab. Tab yang dipilih ditandai lewat :target (lihat TAB di style.css) -->
    <?php foreach ($daftar_topik as $id_tab) { ?>
    <span class="tanda" id="<?= $id_tab ?>"></span>
    <?php } ?>

    <h1 class="abs catalog-title"><a href="index.php">Beranda</a> / Artikel</h1>
    <p class="abs catalog-intro">Bacaan singkat tentang genre, sejarah, dan musisi.<br>Cocok untuk pengunjung umum dan bahan tugas siswa.</p>

    <?php include "layout/cari.php"; ?>

    <hr class="rule rule--catalog">

    <div class="toolbar">
      <div class="tabs" role="group" aria-label="Pilih topik">
        <a class="tab tab--semua" href="#semua">Semua</a>
        <?php foreach ($daftar_topik as $nama_topik => $id_tab) { ?>
        <a class="tab" href="#<?= $id_tab ?>"><?= $nama_topik ?></a>
        <?php } ?>
      </div>
      <nav class="jelajah" aria-label="Kategori lain">
        <?php if ($petugas_masuk) { ?>
        <a href="tambah_artikel.php">Tulis Artikel</a>
        <?php } ?>
        <a href="katalog.php">Musisi</a>
        <a href="tiket.php">Konser</a>
        <a href="artikel.php" class="is-active" aria-current="page">Artikel</a>
      </nav>
    </div>

    <div class="flow">
      <?php if ($id != "") { ?>
      <p class="kotak-galat">Artikel "<?= e($id) ?>" tidak ditemukan. Berikut semua artikel yang tersedia.</p>
      <?php } ?>
      <ul class="artikel-grid">
        <?php foreach ($daftar_artikel as $item) { $musisi = $musisi_artikel[$item["id_artikel"]] ?? []; ?>
        <li class="artikel-kartu <?= $daftar_topik[$item["topik"]] ?? "" ?>">
          <p class="ext-kecil"><?= e($item["topik"]) ?> · <?= e($item["menit_baca"]) ?> menit baca</p>
          <h2 class="artikel-kartu__judul"><a href="artikel.php?id=<?= e($item["slug"]) ?>"><?= e($item["judul"]) ?></a></h2>
          <p class="ext-teks"><?= e($item["ringkasan"]) ?></p>
          <?php if (count($musisi) > 0) { ?>
          <p class="ext-kecil">Musisi: <?= e(implode(", ", array_column($musisi, "judul_koleksi"))) ?></p>
          <?php } ?>
        </li>
        <?php } ?>
      </ul>
    </div>
  </main>

<?php } else { ?>
<!-- ======================================================
     BACA ARTIKEL  (artikel.php?id=...)
     ====================================================== -->
  <main>
    <h1 class="abs catalog-title"><a href="index.php">Beranda</a> / <a href="artikel.php">Artikel</a></h1>
    <p class="abs catalog-intro"><?= e($artikel["topik"]) ?> · <?= e($artikel["menit_baca"]) ?> menit baca<br><?= e($artikel["nomor_artikel"]) ?> · Terbit <?= tanggal_indo($artikel["tanggal_terbit"], false) ?></p>

    <?php include "layout/cari.php"; ?>

    <hr class="rule rule--catalog">

    <div class="toolbar">
      <div class="tabs" role="group" aria-label="Topik">
        <a class="tab" href="artikel.php">Semua</a>
        <?php foreach ($daftar_topik as $nama_topik => $id_tab) { ?>
        <a class="tab" href="artikel.php#<?= $id_tab ?>" <?= $artikel["topik"] == $nama_topik ? 'aria-current="true"' : "" ?>><?= $nama_topik ?></a>
        <?php } ?>
      </div>
      <nav class="jelajah" aria-label="Kategori lain">
        <a href="katalog.php">Musisi</a>
        <a href="tiket.php">Konser</a>
        <a href="artikel.php" class="is-active" aria-current="page">Artikel</a>
      </nav>
    </div>

    <div class="flow">
      <div class="ext-dua">
        <article class="baca">
          <h1 class="baca__judul"><?= e($artikel["judul"]) ?></h1>
          <p class="baca__ringkas"><?= e($artikel["ringkasan"]) ?></p>
          <?php foreach ($paragraf as $isi) { ?>
            <?php if (substr($isi, 0, 3) == "## ") { ?>
          <h2 class="baca__sub"><?= e(substr($isi, 3)) ?></h2>
            <?php } else { ?>
          <p><?= nl2br(e($isi)) ?></p>
            <?php } ?>
          <?php } ?>
        </article>
        <aside class="ext-samping">
          <?php if ($petugas_masuk) { ?>
          <!-- Hanya tampil untuk petugas yang sudah masuk -->
          <h2 class="ext-label">Kelola Data (Petugas)</h2>
          <div class="ext-aksi">
            <a class="tombol-garis" href="tambah_artikel.php?edit=<?= (int) $artikel["id_artikel"] ?>">Edit artikel</a>
            <a class="tombol-garis tombol-hapus" href="hapus.php?jenis=artikel&amp;kode=<?= (int) $artikel["id_artikel"] ?>">Hapus</a>
          </div>
          <?php } ?>
          <?php if (count($poin) > 0) { ?>
          <div class="poin">
            <h2 class="ext-label">Poin Penting</h2>
            <ol>
              <?php foreach ($poin as $baris_poin) { ?>
              <li><?= e($baris_poin) ?></li>
              <?php } ?>
            </ol>
          </div>
          <?php } ?>
          <?php $musisi = $musisi_artikel[$artikel["id_artikel"]] ?? []; if (count($musisi) > 0) { ?>
          <h2 class="ext-label ext-label--jarak">Musisi Terkait</h2>
          <ul class="serupa">
            <?php foreach ($musisi as $m) { ?>
            <li><a href="detail.php?id=<?= e($m["slug"]) ?>"><?= e($m["judul_koleksi"]) ?></a><span class="ext-kecil"><?= e($m["genre_singkat"]) ?> · <?= e($m["tahun_mulai_aktif"]) ?></span></li>
            <?php } ?>
          </ul>
          <?php } ?>
          <?php if (count($genre_artikel) > 0) { ?>
          <h2 class="ext-label ext-label--jarak">Genre</h2>
          <ul class="chip-daftar">
            <?php foreach ($genre_artikel as $genre) { ?>
            <li><a class="chip" href="pencarian.php?q=<?= urlencode($genre["nama_genre"]) ?>"><?= e($genre["nama_genre"]) ?></a></li>
            <?php } ?>
          </ul>
          <?php } ?>
          <div class="ext-aksi ext-aksi--jarak">
            <?php tombol_favorit("artikel", $artikel["id_artikel"], $artikel["judul"]); ?>
          </div>
          <?php if (!$anggota_masuk) { ?>
          <p class="ext-kecil fav__catatan">Favorit tersimpan di profil anggota. <a href="akun.php">Masuk</a> atau <a href="akun.php#daftar">daftar</a> dulu.</p>
          <?php } ?>
          <details class="kutip">
            <summary>Kutip untuk tugas</summary>
            <div class="kutip__isi">
              <div class="kutip__format">
                <input class="sr" type="radio" name="format-kutip" id="kutip-apa" checked>
                <label for="kutip-apa">APA</label>
                <input class="sr" type="radio" name="format-kutip" id="kutip-mla">
                <label for="kutip-mla">MLA</label>
              </div>
              <p class="kutip__teks kutip__teks--apa">Museum Musik Indonesia. (<?= date("Y", strtotime($artikel["tanggal_terbit"])) ?>). <i><?= e($artikel["judul"]) ?></i>. Diakses pada (tanggal akses), dari (alamat halaman ini)</p>
              <p class="kutip__teks kutip__teks--mla">&ldquo;<?= e($artikel["judul"]) ?>.&rdquo; <i>Museum Musik Indonesia</i>, <?= date("Y", strtotime($artikel["tanggal_terbit"])) ?>, (alamat halaman ini). Diakses (tanggal akses).</p>
              <p class="kutip__status">Blok teks kutipan, lalu tekan Ctrl+C untuk menyalin.</p>
            </div>
          </details>
          <h2 class="ext-label ext-label--jarak">Artikel Lainnya</h2>
          <ul class="artikel-mini">
            <?php foreach ($artikel_lain as $lain) { ?>
            <li><p class="ext-kecil"><?= e($lain["topik"]) ?></p><a class="artikel-mini__judul" href="artikel.php?id=<?= e($lain["slug"]) ?>"><?= e($lain["judul"]) ?></a></li>
            <?php } ?>
          </ul>
        </aside>
      </div>
    </div>
  </main>

<?php } ?>


<?php
// Panggil bagian bawah halaman (hak cipta, kontak, penutup </body></html>)
include "layout/footer.php";
?>
