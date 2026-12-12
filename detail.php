<?php
/* =========================================================
   detail.php | Profil Musisi
   Museum Music Indonesian
   Satu file untuk semua musisi. Isi halaman dibaca dari
   basis data sesuai slug di alamat, contoh detail.php?id=slank.
   Musisi yang ditambahkan petugas lewat tambah_koleksi.php
   langsung punya halaman lengkap dengan bentuk yang sama.
   ========================================================= */

include "service/sesi.php";       // sesi login anggota dan petugas
include "service/database.php";   // koneksi MySQL
include "service/fungsi.php";     // fungsi bantu

// 1. Ambil slug dari alamat. Tanpa ?id= tampil Deftones seperti versi sebelumnya
$id     = $_GET["id"] ?? "deftones";
$slug   = aman($id);
$musisi = ambil_satu("SELECT * FROM koleksi_musisi WHERE slug = '$slug'");

if ($musisi) {
    $nomor     = aman($musisi["nomor_inventaris"]);
    $nama      = $musisi["judul_koleksi"];
    $indonesia = ($musisi["kategori_koleksi"] == "Musisi Indonesia");
    $tautan_kategori = $indonesia ? "katalog.php?kat=indonesia" : "katalog.php";

    // 2. Genre musisi beserta keterangannya, sesuai urutan tampil
    $daftar_genre = ambil_semua("SELECT genre.nama_genre, genre.deskripsi
                                 FROM koleksi_genre
                                 JOIN genre ON genre.id_genre = koleksi_genre.id_genre
                                 WHERE koleksi_genre.nomor_inventaris = '$nomor'
                                 ORDER BY koleksi_genre.urutan");

    // 3. Semua karya, urut tahun rilis lalu urutan masuk koleksi
    $daftar_karya = ambil_semua("SELECT * FROM karya WHERE nomor_inventaris = '$nomor' ORDER BY tahun, urutan");
    $daftar_album = [];
    $jumlah_lagu  = 0;
    $tahun_karya  = [];
    foreach ($daftar_karya as $karya) {
        if ($karya["jenis"] != "Lagu") {   // Album dan Mixtape dihitung sebagai album
            $daftar_album[] = $karya;
        } else {
            $jumlah_lagu++;
        }
        if ($karya["tahun"]) {
            $tahun_karya[] = (int) $karya["tahun"];
        }
    }

    // Diskografi terpilih: album yang diberi nomor urut oleh petugas.
    // Jika belum ada, pakai empat album pertama.
    $diskografi = [];
    foreach ($daftar_album as $album) {
        if ($album["urutan_diskografi"]) {
            $diskografi[(int) $album["urutan_diskografi"]] = $album;
        }
    }
    ksort($diskografi);
    if (count($diskografi) == 0) {
        $diskografi = array_slice($daftar_album, 0, 4);
    }

    // 4. Konser mendatang yang menampilkan musisi ini
    $hari_ini      = date("Y-m-d");
    $daftar_konser = ambil_semua("SELECT konser.*
                                  FROM konser
                                  JOIN konser_koleksi ON konser_koleksi.kode_konser = konser.kode_konser
                                  WHERE konser_koleksi.nomor_inventaris = '$nomor' AND konser.tanggal >= '$hari_ini'
                                  ORDER BY konser.tanggal");
    $musisi_konser = musisi_per_konser();

    // 5. Artikel yang membahas musisi ini
    $daftar_artikel = ambil_semua("SELECT artikel.slug, artikel.judul, artikel.topik, artikel.menit_baca, artikel.ringkasan
                                   FROM artikel
                                   JOIN artikel_koleksi ON artikel_koleksi.id_artikel = artikel.id_artikel
                                   WHERE artikel_koleksi.nomor_inventaris = '$nomor'
                                   ORDER BY artikel.tanggal_terbit");

    // 6. Musisi lain dari kategori yang sama
    $kategori    = aman($musisi["kategori_koleksi"]);
    $musisi_lain = ambil_semua("SELECT slug, judul_koleksi, genre_singkat, tahun_mulai_aktif
                                FROM koleksi_musisi
                                WHERE kategori_koleksi = '$kategori' AND nomor_inventaris <> '$nomor'
                                ORDER BY nomor_inventaris LIMIT 4");

    // Biografi dipisah per paragraf (baris kosong di formulir)
    $paragraf_bio = preg_split("/\R\s*\R/", trim($musisi["biografi"]));
    $sampul       = $musisi["foto_kartu"] ?: $musisi["foto"];

    $judul_halaman = $nama . " | Museum Music Indonesian";
    $menu_aktif    = $indonesia ? "indo" : "intl";
} else {
    $judul_halaman = "Musisi Tidak Ditemukan | Museum Music Indonesian";
    $menu_aktif    = "";
}

$kelas_halaman = "page page--inner page--flow page--detail";   // kelas pembungkus halaman
$jenis_header  = "dalam";   // bentuk header: beranda, akun, atau dalam

// Panggil bagian atas halaman (head, logo, nama museum, menu)
include "layout/header.php";
?>

<?php if (!$musisi) { ?>
  <!-- ===================== MUSISI TIDAK DITEMUKAN ===================== -->
  <main>
    <?php include "layout/cari.php"; ?>
    <p class="abs detail-crumb"><a href="index.php">Beranda</a> / <a href="katalog.php">Musisi</a></p>
    <h1 class="abs detail-name">Musisi tidak ditemukan</h1>
    <hr class="rule rule--detail">
  </main>
  <div class="flow flow--detail-alir">
    <p class="kosong-kecil">Profil dengan alamat "<?= e($id) ?>" belum ada di koleksi. Buka <a href="katalog.php?kat=semua">katalog musisi</a> atau cari lewat kolom pencarian di atas.</p>
  </div>

<?php } else { ?>
  <!-- ===================== DETAIL MUSISI ===================== -->
  <main>
    <?php include "layout/cari.php"; ?>

    <!-- SLOT GAMBAR: foto musisi (306 x 305) -->
    <div class="slot detail-photo">
      <?php isi_slot($musisi["foto"], "Foto " . $nama); ?>
    </div>
    <?php if ($musisi["kredit_foto"]) { ?>
    <p class="abs detail-kredit">Foto: <?= e($musisi["kredit_foto"]) ?>.<?php if ($musisi["kredit_url"]) { ?> <a href="<?= e($musisi["kredit_url"]) ?>"><?= strpos($musisi["kredit_url"], "wikimedia") ? "Wikimedia Commons" : "Sumber foto" ?></a><?php } ?></p>
    <?php } ?>

    <p class="abs detail-crumb"><a href="index.php">Beranda</a> / <a href="<?= $tautan_kategori ?>"><?= e($musisi["kategori_koleksi"]) ?></a> / <?= e($nama) ?></p>
    <h1 class="abs detail-name"><?= e($nama) ?></h1>
    <p class="abs detail-info"><?= e($musisi["keterangan_tahun"]) ?>. <?= e($musisi["asal"]) ?></p>

    <!-- Label genre. Tekan label untuk mencari musisi lain dengan genre yang sama -->
    <ul class="tags tags--auto">
      <?php foreach ($daftar_genre as $genre) { ?>
      <li class="tag"><a href="pencarian.php?q=<?= urlencode($genre["nama_genre"]) ?>&amp;kategori=musisi"><?= e($genre["nama_genre"]) ?></a></li>
      <?php } ?>
    </ul>

    <hr class="rule rule--detail">
  </main>

  <div class="flow flow--detail-alir">

    <!-- Biografi dan diskografi terpilih. Panjang biografi menyesuaikan isi dari basis data -->
    <section class="ext-bagian ext-bagian--pertama ext-dua" aria-labelledby="judul-bio">
      <div>
        <h2 class="ext-label" id="judul-bio">Biografi</h2>
        <?php foreach ($paragraf_bio as $paragraf) { ?>
        <p class="bio-alir"><?= nl2br(e($paragraf)) ?></p>
        <?php } ?>
      </div>
      <div class="ext-samping">
        <h2 class="ext-label">Diskografi Terpilih</h2>
        <?php if (count($diskografi) > 0) { ?>
        <ul class="disc disc--alir">
          <?php foreach ($diskografi as $album) { ?>
          <li class="disc__item"><span class="disc__title"><a href="#karya-<?= e($album["slug"]) ?>"><?= e($album["judul"]) ?></a></span><span class="disc__year"><?= e($album["tahun"]) ?></span></li>
          <?php } ?>
        </ul>
        <?php } else { ?>
        <p class="ext-kecil">Belum ada album dalam koleksi.</p>
        <?php } ?>
      </div>
    </section>

    <!-- Metadata koleksi -->
    <section class="ext-bagian ext-dua" aria-labelledby="judul-meta">
      <div>
        <h2 class="ext-label" id="judul-meta">Metadata Koleksi</h2>
        <dl class="meta">
          <div class="meta__baris"><dt>Nomor koleksi</dt><dd><?= e($musisi["nomor_inventaris"]) ?></dd></div>
          <div class="meta__baris"><dt>Kategori</dt><dd><a href="<?= $tautan_kategori ?>"><?= e($musisi["kategori_koleksi"]) ?></a></dd></div>
          <div class="meta__baris"><dt>Jenis</dt><dd><?= e($musisi["jenis_musisi"]) ?></dd></div>
          <div class="meta__baris"><dt>Genre</dt><dd><?= e(nama_genre($daftar_genre)) ?></dd></div>
          <div class="meta__baris"><dt>Tahun</dt><dd><?= e($musisi["keterangan_tahun"]) ?></dd></div>
          <div class="meta__baris"><dt>Asal</dt><dd><?= e($musisi["asal"]) ?></dd></div>
          <div class="meta__baris"><dt>Anggota / nama lahir</dt><dd><?= e($musisi["anggota"] ?: "-") ?><?php if ($musisi["anggota_catatan"]) { ?> <span class="ext-kecil">(<?= e($musisi["anggota_catatan"]) ?>)</span><?php } ?></dd></div>
          <div class="meta__baris"><dt>Karya dalam koleksi</dt><dd><?= count($daftar_karya) > 0 ? count($daftar_album) . " album, " . $jumlah_lagu . " lagu" : "Belum ada karya" ?></dd></div>
          <div class="meta__baris"><dt>Rentang tahun karya</dt><dd><?= count($tahun_karya) > 0 ? (min($tahun_karya) == max($tahun_karya) ? min($tahun_karya) : min($tahun_karya) . " sampai " . max($tahun_karya)) : "-" ?></dd></div>
          <?php if (count($daftar_album) > 0) { $album_awal = $daftar_album[0]; $album_akhir = end($daftar_album); ?>
          <div class="meta__baris"><dt>Album pertama dalam koleksi</dt><dd><a href="#karya-<?= e($album_awal["slug"]) ?>"><?= e($album_awal["judul"]) ?></a> (<?= e($album_awal["tahun"]) ?>)</dd></div>
          <div class="meta__baris"><dt>Album terbaru dalam koleksi</dt><dd><a href="#karya-<?= e($album_akhir["slug"]) ?>"><?= e($album_akhir["judul"]) ?></a> (<?= e($album_akhir["tahun"]) ?>)</dd></div>
          <?php } ?>
          <div class="meta__baris"><dt>Konser mendatang</dt><dd><?php
            if (count($daftar_konser) == 0) { echo "-"; }
            foreach ($daftar_konser as $i => $konser) {
                echo ($i > 0 ? ", " : "") . '<a href="tiket.php#konser-' . e($konser["kode_konser"]) . '">' . e($konser["judul"]) . '</a>';
            } ?></dd></div>
          <div class="meta__baris"><dt>Artikel terkait</dt><dd><?php
            if (count($daftar_artikel) == 0) { echo "-"; }
            foreach ($daftar_artikel as $i => $artikel) {
                echo ($i > 0 ? ", " : "") . '<a href="artikel.php?id=' . e($artikel["slug"]) . '">' . e($artikel["judul"]) . '</a>';
            } ?></dd></div>
        </dl>
      </div>
      <div class="ext-samping">
        <?php if ($petugas_masuk) { ?>
        <!-- Hanya tampil untuk petugas yang sudah masuk -->
        <h2 class="ext-label">Kelola Data (Petugas)</h2>
        <div class="ext-aksi">
          <a class="tombol-garis" href="tambah_koleksi.php?edit=<?= urlencode($musisi["nomor_inventaris"]) ?>">Edit musisi</a>
          <a class="tombol-garis" href="tambah_karya.php?musisi=<?= urlencode($musisi["nomor_inventaris"]) ?>">Tambah karya</a>
          <a class="tombol-garis tombol-hapus" href="hapus.php?jenis=musisi&amp;kode=<?= urlencode($musisi["nomor_inventaris"]) ?>">Hapus</a>
        </div>
        <?php } ?>
        <h2 class="ext-label<?= $petugas_masuk ? " ext-label--jarak" : "" ?>">Simpan dan Kutip</h2>
        <div class="ext-aksi">
          <?php tombol_favorit("koleksi", $musisi["nomor_inventaris"], $nama); ?>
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
            <p class="kutip__teks kutip__teks--apa">Museum Musik Indonesia. (<?= date("Y") ?>). <i><?= e($nama) ?></i>. Diakses pada (tanggal akses), dari (alamat halaman ini)</p>
            <p class="kutip__teks kutip__teks--mla">&ldquo;<?= e($nama) ?>.&rdquo; <i>Museum Musik Indonesia</i>, <?= date("Y") ?>, (alamat halaman ini). Diakses (tanggal akses).</p>
            <p class="kutip__status">Blok teks kutipan, lalu tekan Ctrl+C untuk menyalin.</p>
          </div>
        </details>
        <h2 class="ext-label ext-label--jarak">Genre</h2>
        <ul class="genre-daftar">
          <?php foreach ($daftar_genre as $genre) { ?>
          <li><span class="genre-daftar__nama"><?= e($genre["nama_genre"]) ?></span><?php if ($genre["deskripsi"]) { ?><span class="ext-kecil"><?= e($genre["deskripsi"]) ?></span><?php } ?></li>
          <?php } ?>
        </ul>
      </div>
    </section>

    <!-- Karya terkait: tombol putar membuka pemutar Spotify di bawah layar -->
    <section class="ext-bagian" aria-labelledby="judul-karya">
      <h2 class="ext-label" id="judul-karya">Karya Terkait</h2>
      <p class="ext-kecil ext-petunjuk">Tekan tombol putar untuk membuka pemutar Spotify di bagian bawah layar. Album diputar lengkap dengan daftar lagunya. Pemutar membutuhkan koneksi internet.</p>
      <?php if (count($daftar_karya) == 0) { ?>
      <p class="kosong-kecil">Belum ada album atau lagu untuk musisi ini.<?php if ($petugas_masuk) { ?> <a href="tambah_karya.php?musisi=<?= urlencode($musisi["nomor_inventaris"]) ?>">Tambahkan karya pertama</a>.<?php } ?></p>
      <?php } else { ?>
      <ul class="karya-daftar">
        <li class="karya karya--kepala" aria-hidden="true"><span></span><span>Judul</span><span>Jenis</span><span>Album</span><span>Tahun</span><span></span></li>
        <?php foreach ($daftar_karya as $karya) { ?>
        <li class="karya" id="karya-<?= e($karya["slug"]) ?>">
          <span class="karya__putar"><?php tombol_putar($karya, $nama); ?></span>
          <span class="karya__judul"><?= e($karya["judul"]) ?></span>
          <span class="karya__jenis"><?= e($karya["jenis"]) ?></span>
          <span class="karya__album"><?= e($karya["album"] ?: "-") ?></span>
          <span class="karya__tahun"><?= e($karya["tahun"]) ?></span>
          <span class="karya__fav"><?php
            if ($petugas_masuk) {
                // Petugas mendapat tombol edit di tempat tombol favorit
                echo '<a class="fav fav--ikon" href="tambah_karya.php?edit=' . (int) $karya["id_karya"] . '" title="Edit ' . e($karya["judul"]) . '">' . IKON_EDIT . '<span class="fav__teks">Edit ' . e($karya["judul"]) . '</span></a>';
            } else {
                tombol_favorit("karya", $karya["id_karya"], $karya["judul"], "karya-" . $karya["slug"], "ikon");
            }
          ?></span>
        </li>
        <?php } ?>
      </ul>
      <?php } ?>
      <?php if ($petugas_masuk && count($daftar_karya) > 0) { ?>
      <p class="ext-teks ext-tautan"><a href="tambah_karya.php?musisi=<?= urlencode($musisi["nomor_inventaris"]) ?>">Tambah karya untuk <?= e($nama) ?></a></p>
      <?php } ?>
    </section>

    <!-- Konser mendatang dari musisi ini -->
    <section class="ext-bagian" aria-labelledby="judul-konser">
      <h2 class="ext-label" id="judul-konser">Konser Mendatang</h2>
      <?php if (count($daftar_konser) == 0) { ?>
      <p class="ext-teks">Belum ada jadwal konser untuk musisi ini.</p>
      <p class="ext-teks ext-tautan"><a href="tiket.php">Lihat semua jadwal konser</a></p>
      <?php } else { ?>
      <ul class="konser-grid">
        <?php foreach ($daftar_konser as $konser) { kartu_konser($konser, $musisi_konser[$konser["kode_konser"]] ?? [], "h3"); } ?>
      </ul>
      <?php } ?>
    </section>

    <section class="ext-bagian ext-dua" aria-labelledby="judul-artikel">
      <div>
        <h2 class="ext-label" id="judul-artikel">Artikel Terkait</h2>
        <?php if (count($daftar_artikel) == 0) { ?>
        <p class="ext-teks">Belum ada artikel yang membahas musisi ini.</p>
        <p class="ext-teks ext-tautan"><a href="artikel.php">Baca artikel lainnya</a></p>
        <?php } else { ?>
        <ul class="artikel-mini">
          <?php foreach ($daftar_artikel as $artikel) { ?>
          <li><p class="ext-kecil"><?= e($artikel["topik"]) ?> · <?= e($artikel["menit_baca"]) ?> menit baca</p><a class="artikel-mini__judul" href="artikel.php?id=<?= e($artikel["slug"]) ?>"><?= e($artikel["judul"]) ?></a><p class="ext-teks"><?= e($artikel["ringkasan"]) ?></p></li>
          <?php } ?>
        </ul>
        <?php } ?>
      </div>
      <div class="ext-samping">
        <h2 class="ext-label"><?= e($musisi["kategori_koleksi"]) ?> Lainnya</h2>
        <ul class="serupa">
          <?php foreach ($musisi_lain as $lain) { ?>
          <li><a href="detail.php?id=<?= e($lain["slug"]) ?>"><?= e($lain["judul_koleksi"]) ?></a><span class="ext-kecil"><?= e($lain["genre_singkat"]) ?> · <?= e($lain["tahun_mulai_aktif"]) ?></span></li>
          <?php } ?>
        </ul>
      </div>
    </section>
  </div>

  <!-- ===================== PEMUTAR LAGU DAN ALBUM =====================
       Kotak di bawah ini tersembunyi. Tombol putar adalah tautan
       ke #putar-slug, sehingga kotak dengan id itu tampil (:target). -->
  <?php foreach ($daftar_karya as $karya) { pemutar($karya, $nama, $sampul); } ?>
<?php } ?>

<?php
// Panggil bagian bawah halaman (hak cipta, kontak, penutup </body></html>)
include "layout/footer.php";
?>
