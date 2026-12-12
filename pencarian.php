<?php
/* =========================================================
   pencarian.php | Pencarian Koleksi
   Museum Music Indonesian
   Mencari kata kunci (?q=) di tabel koleksi_musisi, karya,
   artikel, dan konser dengan LIKE. Hasil dikelompokkan per
   jenis. Jika tidak ada yang cocok, halaman menampilkan
   keterangan "Pencarian yang Anda cari tidak ada" beserta
   saran kata kunci.
   Contoh: pencarian.php?q=deftones&kategori=semua
   ========================================================= */

include "service/sesi.php";       // sesi login anggota dan petugas
include "service/database.php";   // koneksi MySQL
include "service/fungsi.php";     // fungsi bantu

// 1. Baca kata kunci dan kategori dari alamat
$kata  = trim($_GET["q"] ?? "");
$jenis = strtolower(trim($_GET["kategori"] ?? "semua"));
$nama_lama = ["autor" => "musisi", "lagu" => "karya"];   // pilihan dari versi sebelumnya
$jenis = $nama_lama[$jenis] ?? $jenis;
$nama_jenis = ["semua" => "semua", "musisi" => "musisi", "karya" => "album dan lagu", "artikel" => "artikel", "konser" => "konser"];
if (!isset($nama_jenis[$jenis])) {
    $jenis = "semua";
}

$hasil = ["musisi" => [], "karya" => [], "artikel" => [], "konser" => []];
$terlalu_pendek = ($kata != "" && mb_strlen($kata) < 2);

// 2. Jalankan pencarian
if ($kata != "" && !$terlalu_pendek) {
    // %, _, dan \ adalah karakter khusus LIKE. Diberi garis miring dulu agar dibaca
    // sebagai huruf biasa, lalu disanitasi dengan aman() sebelum masuk kueri.
    $cari = aman(addcslashes($kata, "\\%_"));
    $pola = "'%" . $cari . "%'";   // pola LIKE: mengandung kata kunci di posisi mana saja
    $hari_ini = date("Y-m-d");

    // a. Musisi: nama, asal, anggota, atau genre
    if ($jenis == "semua" || $jenis == "musisi") {
        $semua_musisi = ambil_semua("SELECT * FROM koleksi_musisi
                                     WHERE judul_koleksi LIKE $pola OR asal LIKE $pola OR anggota LIKE $pola
                                        OR genre_singkat LIKE $pola
                                        OR nomor_inventaris IN (SELECT koleksi_genre.nomor_inventaris FROM koleksi_genre
                                                                JOIN genre ON genre.id_genre = koleksi_genre.id_genre
                                                                WHERE genre.nama_genre LIKE $pola)
                                     ORDER BY judul_koleksi");
        // Nama yang sama persis dengan kata kunci tampil paling atas
        $persis = [];
        $lainnya = [];
        foreach ($semua_musisi as $musisi) {
            if (strcasecmp($musisi["judul_koleksi"], $kata) == 0) {
                $persis[] = $musisi;
            } else {
                $lainnya[] = $musisi;
            }
        }
        $hasil["musisi"] = array_merge($persis, $lainnya);
    }

    // b. Album dan lagu: judul, album, atau nama musisinya
    if ($jenis == "semua" || $jenis == "karya") {
        $hasil["karya"] = ambil_semua("SELECT karya.*, koleksi_musisi.judul_koleksi, koleksi_musisi.slug AS slug_musisi,
                                              koleksi_musisi.foto, koleksi_musisi.foto_kartu
                                       FROM karya
                                       JOIN koleksi_musisi ON koleksi_musisi.nomor_inventaris = karya.nomor_inventaris
                                       WHERE karya.judul LIKE $pola OR karya.album LIKE $pola OR koleksi_musisi.judul_koleksi LIKE $pola
                                       ORDER BY koleksi_musisi.judul_koleksi, karya.tahun, karya.urutan");
    }

    // c. Artikel: judul, ringkasan, musisi yang dibahas, atau genre yang dibahas
    if ($jenis == "semua" || $jenis == "artikel") {
        $hasil["artikel"] = ambil_semua("SELECT * FROM artikel
                                         WHERE judul LIKE $pola OR ringkasan LIKE $pola
                                            OR id_artikel IN (SELECT artikel_koleksi.id_artikel FROM artikel_koleksi
                                                              JOIN koleksi_musisi ON koleksi_musisi.nomor_inventaris = artikel_koleksi.nomor_inventaris
                                                              WHERE koleksi_musisi.judul_koleksi LIKE $pola)
                                            OR id_artikel IN (SELECT artikel_genre.id_artikel FROM artikel_genre
                                                              JOIN genre ON genre.id_genre = artikel_genre.id_genre
                                                              WHERE genre.nama_genre LIKE $pola)
                                         ORDER BY id_artikel");
    }

    // d. Konser mendatang: judul, deskripsi, musisi koleksi, atau musisi tamu yang tampil
    if ($jenis == "semua" || $jenis == "konser") {
        siapkan_kolom_musisi_tamu();   // basis data lama otomatis mendapat kolom musisi_tamu
        $hasil["konser"] = ambil_semua("SELECT * FROM konser
                                        WHERE tanggal >= '$hari_ini'
                                          AND (judul LIKE $pola OR deskripsi LIKE $pola OR musisi_tamu LIKE $pola
                                               OR kode_konser IN (SELECT konser_koleksi.kode_konser FROM konser_koleksi
                                                                  JOIN koleksi_musisi ON koleksi_musisi.nomor_inventaris = konser_koleksi.nomor_inventaris
                                                                  WHERE koleksi_musisi.judul_koleksi LIKE $pola))
                                        ORDER BY tanggal");
    }
}

$jumlah_hasil = count($hasil["musisi"]) + count($hasil["karya"]) + count($hasil["artikel"]) + count($hasil["konser"]);
$genre_musisi = genre_per_musisi();

// Jumlah karya setiap musisi untuk tombol di hasil teratas
$jumlah_karya = [];
foreach (ambil_semua("SELECT nomor_inventaris, COUNT(*) AS jumlah FROM karya GROUP BY nomor_inventaris") as $baris) {
    $jumlah_karya[$baris["nomor_inventaris"]] = $baris["jumlah"];
}

// 3. Saran kata kunci: nama musisi dan genre untuk tombol cepat
$saran_musisi = array_column(ambil_semua("SELECT judul_koleksi FROM koleksi_musisi ORDER BY id_koleksi"), "judul_koleksi");
$saran_genre  = array_column(ambil_semua("SELECT genre.nama_genre, COUNT(*) AS jumlah FROM genre
                                          JOIN koleksi_genre ON koleksi_genre.id_genre = genre.id_genre
                                          GROUP BY genre.id_genre, genre.nama_genre
                                          ORDER BY jumlah DESC, genre.nama_genre LIMIT 6"), "nama_genre");

// 4. "Maksud Anda": jika tidak ada hasil, cari nama yang ejaannya paling mirip (levenshtein)
$maksud = "";
if ($kata != "" && $jumlah_hasil == 0 && !$terlalu_pendek && $jenis == "semua") {
    $calon = array_merge($saran_musisi, $saran_genre,
                         array_column(ambil_semua("SELECT judul FROM karya"), "judul"),
                         array_column(ambil_semua("SELECT judul FROM artikel"), "judul"));
    $jarak_terkecil = 99;
    foreach ($calon as $teks) {
        $jarak = levenshtein(strtolower($kata), strtolower($teks));
        if ($jarak < $jarak_terkecil) {
            $jarak_terkecil = $jarak;
            $maksud = $teks;
        }
    }
    // Hanya dipakai jika perbedaannya kecil, misalnya "deftnes" dan "Deftones"
    if ($jarak_terkecil > max(2, intdiv(mb_strlen($kata), 3))) {
        $maksud = "";
    }
}

// Teks jenis yang ditemukan, contoh "musisi, album dan lagu, dan artikel"
$jenis_ditemukan = [];
foreach (["musisi" => "musisi", "karya" => "album dan lagu", "artikel" => "artikel", "konser" => "konser"] as $kunci => $label) {
    if (count($hasil[$kunci]) > 0) {
        $jenis_ditemukan[] = $label;
    }
}
$teks_jenis = implode(", ", $jenis_ditemukan);
$posisi_koma = strrpos($teks_jenis, ", ");
if ($posisi_koma !== false) {
    $teks_jenis = substr($teks_jenis, 0, $posisi_koma) . ", dan " . substr($teks_jenis, $posisi_koma + 2);
}

// Dipakai layout/cari.php agar kolom pencarian tetap berisi kata kunci
$cari_kata  = $kata;
$cari_jenis = $jenis;

$judul_halaman = ($kata != "" ? "Cari \"" . $kata . "\"" : "Pencarian") . " | Museum Music Indonesian";
$kelas_halaman = "page page--inner page--flow";   // kelas pembungkus halaman
$jenis_header  = "dalam";   // bentuk header: beranda, akun, atau dalam
$menu_aktif    = "";

// Panggil bagian atas halaman (head, logo, nama museum, menu)
include "layout/header.php";
?>

  <!-- ===================== PENCARIAN ===================== -->
  <main>
    <!-- Penanda tab. Tab yang dipilih ditandai lewat :target (lihat TAB di style.css) -->
    <span class="tanda" id="tab-musisi"></span>
    <span class="tanda" id="tab-karya"></span>
    <span class="tanda" id="tab-artikel"></span>
    <span class="tanda" id="tab-konser"></span>

    <h1 class="abs catalog-title"><a href="index.php">Beranda</a> / Pencarian</h1>
    <?php if ($kata == "") { ?>
    <p class="abs catalog-intro">Cari musisi, album, lagu, artikel, atau konser.<br>Ketik kata kunci di kolom pencarian.</p>
    <?php } elseif ($jumlah_hasil > 0) { ?>
    <p class="abs catalog-intro">Hasil pencarian untuk "<?= e($kata) ?>".<br><?= $jumlah_hasil ?> hasil ditemukan di <?= $teks_jenis ?>.</p>
    <?php } else { ?>
    <p class="abs catalog-intro">Hasil pencarian untuk "<?= e($kata) ?>".<br>Tidak ada koleksi yang cocok.</p>
    <?php } ?>

    <?php include "layout/cari.php"; ?>

    <hr class="rule rule--catalog">

    <div class="toolbar">
      <?php if ($jumlah_hasil > 0) { ?>
      <div class="tabs" role="group" aria-label="Pilih jenis">
        <a class="tab tab--semua" href="#semua">Semua <span class="tab__hitung"><?= $jumlah_hasil ?></span></a>
        <a class="tab <?= count($hasil["musisi"]) == 0 ? "tab--kosong" : "" ?>" href="#tab-musisi">Musisi <span class="tab__hitung"><?= count($hasil["musisi"]) ?></span></a>
        <a class="tab <?= count($hasil["karya"]) == 0 ? "tab--kosong" : "" ?>" href="#tab-karya">Album dan Lagu <span class="tab__hitung"><?= count($hasil["karya"]) ?></span></a>
        <a class="tab <?= count($hasil["artikel"]) == 0 ? "tab--kosong" : "" ?>" href="#tab-artikel">Artikel <span class="tab__hitung"><?= count($hasil["artikel"]) ?></span></a>
        <a class="tab <?= count($hasil["konser"]) == 0 ? "tab--kosong" : "" ?>" href="#tab-konser">Konser <span class="tab__hitung"><?= count($hasil["konser"]) ?></span></a>
      </div>
      <?php } else { ?>
      <div class="toolbar__filter">
        <p class="toolbar__hitung"><?= $kata == "" ? "Belum ada kata kunci" : "0 hasil" ?></p>
      </div>
      <?php } ?>
      <nav class="jelajah" aria-label="Kategori lain">
        <a href="katalog.php?kat=semua">Musisi</a>
        <a href="tiket.php">Konser</a>
        <a href="artikel.php">Artikel</a>
      </nav>
    </div>

    <div class="flow">
<?php if ($jumlah_hasil > 0) { ?>
      <!-- ========== DAFTAR HASIL ========== -->
      <ol class="hasil-daftar">
        <?php foreach ($hasil["musisi"] as $urutan => $musisi) {
            $utama = ($urutan == 0 && strcasecmp($musisi["judul_koleksi"], $kata) == 0);
            $genre = $genre_musisi[$musisi["nomor_inventaris"]] ?? [];
        ?>
        <li class="hasil hasil--musisi<?= $utama ? " hasil--utama" : "" ?>">
          <span class="hasil__tipe">Musisi</span>
          <div class="hasil__isi">
            <?php if ($utama) { ?><span class="hasil__lencana">Hasil teratas</span><br><?php } ?>
            <a class="hasil__judul" href="detail.php?id=<?= e($musisi["slug"]) ?>"><?= sorot($musisi["judul_koleksi"], $kata) ?></a>
            <p class="hasil__meta"><?= e($musisi["kategori_koleksi"]) ?> · <?= sorot(nama_genre($genre), $kata) ?> · <?= e($musisi["keterangan_tahun"]) ?> · <?= sorot($musisi["asal"], $kata) ?></p>
            <p class="hasil__cuplikan"><?= sorot(potong($musisi["biografi"], $utama ? 320 : 170), $kata) ?></p>
            <?php if ($utama) { ?>
            <div class="ext-aksi hasil__tombol">
              <a class="tombol-emas" href="detail.php?id=<?= e($musisi["slug"]) ?>">Buka profil lengkap</a>
              <a class="tombol-garis" href="detail.php?id=<?= e($musisi["slug"]) ?>#judul-karya">Dengarkan <?= $jumlah_karya[$musisi["nomor_inventaris"]] ?? 0 ?> karya</a>
            </div>
            <?php } ?>
          </div>
          <div class="hasil__aksi"><span class="slot hasil__gambar"><?php isi_slot($musisi["foto_kartu"] ?: $musisi["foto"], ""); ?></span></div>
        </li>
        <?php } ?>

        <?php foreach ($hasil["karya"] as $karya) { ?>
        <li class="hasil hasil--karya">
          <span class="hasil__tipe"><?= e($karya["jenis"]) ?></span>
          <div class="hasil__isi">
            <a class="hasil__judul" href="detail.php?id=<?= e($karya["slug_musisi"]) ?>#karya-<?= e($karya["slug"]) ?>"><?= sorot($karya["judul"], $kata) ?></a>
            <p class="hasil__meta"><?= e($karya["jenis"]) ?> · <?= sorot($karya["judul_koleksi"], $kata) ?> · <?= e($karya["tahun"]) ?></p>
            <p class="hasil__cuplikan"><?= $karya["jenis"] != "Lagu"
                ? e($karya["jenis"]) . " " . sorot($karya["judul_koleksi"], $kata) . ", dirilis tahun " . e($karya["tahun"]) . "."
                : "Lagu " . sorot($karya["judul_koleksi"], $kata) . ($karya["album"] ? " dari album " . sorot($karya["album"], $kata) : "") . ", dirilis tahun " . e($karya["tahun"]) . "." ?></p>
          </div>
          <div class="hasil__aksi"><?php tombol_putar($karya, $karya["judul_koleksi"]); ?></div>
        </li>
        <?php } ?>

        <?php foreach ($hasil["artikel"] as $artikel) { ?>
        <li class="hasil hasil--artikel">
          <span class="hasil__tipe">Artikel</span>
          <div class="hasil__isi">
            <a class="hasil__judul" href="artikel.php?id=<?= e($artikel["slug"]) ?>"><?= sorot($artikel["judul"], $kata) ?></a>
            <p class="hasil__meta"><?= e($artikel["topik"]) ?> · <?= e($artikel["menit_baca"]) ?> menit baca · <?= e($artikel["nomor_artikel"]) ?></p>
            <p class="hasil__cuplikan"><?= sorot($artikel["ringkasan"], $kata) ?></p>
          </div>
          <div class="hasil__aksi"></div>
        </li>
        <?php } ?>

        <?php foreach ($hasil["konser"] as $konser) { ?>
        <li class="hasil hasil--konser">
          <span class="hasil__tipe">Konser</span>
          <div class="hasil__isi">
            <a class="hasil__judul" href="tiket.php#konser-<?= e($konser["kode_konser"]) ?>"><?= sorot($konser["judul"], $kata) ?></a>
            <p class="hasil__meta"><?= tanggal_indo($konser["tanggal"]) ?> · <?= jam_indo($konser["jam"]) ?> · <?= e($konser["tempat"]) ?></p>
            <p class="hasil__cuplikan"><?= sorot($konser["deskripsi"], $kata) ?></p>
            <?php if (($konser["musisi_tamu"] ?? "") != "") { ?>
            <p class="hasil__meta">Musisi lain: <?= sorot($konser["musisi_tamu"], $kata) ?></p>
            <?php } ?>
          </div>
          <div class="hasil__aksi">
            <a class="tombol-emas" href="tiket.php?tampil=formulir&amp;konser=<?= e($konser["kode_konser"]) ?>">Beli Tiket</a>
            <span class="slot hasil__gambar"><?php isi_slot($konser["gambar"], ""); ?></span>
          </div>
        </li>
        <?php } ?>
      </ol>

<?php } else { ?>
      <!-- ========== TIDAK ADA HASIL ATAU BELUM MENCARI ========== -->
      <section class="kosong" aria-labelledby="judul-kosong">
        <!-- Ilustrasi piringan hitam dan kaca pembesar -->
        <svg class="kosong__ikon" viewBox="0 0 300 300" fill="none" aria-hidden="true">
          <circle cx="128" cy="128" r="112" stroke="currentColor" stroke-width="3"/>
          <circle cx="128" cy="128" r="92" stroke="currentColor" stroke-width="1.5" opacity="0.45"/>
          <circle cx="128" cy="128" r="72" stroke="currentColor" stroke-width="1.5" opacity="0.45"/>
          <circle cx="128" cy="128" r="34" fill="currentColor" opacity="0.25"/>
          <circle cx="128" cy="128" r="6" fill="currentColor"/>
          <circle cx="206" cy="206" r="50" stroke="currentColor" stroke-width="6" style="fill: var(--bg)"/>
          <line x1="242" y1="242" x2="286" y2="286" stroke="currentColor" stroke-width="12" stroke-linecap="round"/>
          <?php if ($kata != "") { ?>
          <line x1="188" y1="188" x2="224" y2="224" stroke="currentColor" stroke-width="5" stroke-linecap="round"/>
          <line x1="224" y1="188" x2="188" y2="224" stroke="currentColor" stroke-width="5" stroke-linecap="round"/>
          <?php } ?>
        </svg>
        <div>
          <?php if ($kata == "") { ?>
          <p class="kosong__kode">Pencarian koleksi</p>
          <h2 class="kosong__judul" id="judul-kosong">Mau mencari apa hari ini?</h2>
          <p class="kosong__teks">Ketik nama musisi, judul album atau lagu, judul artikel, atau nama konser di kolom pencarian. Contoh: Deftones, Mascara, atau Grunge.</p>
          <?php } elseif ($terlalu_pendek) { ?>
          <p class="kosong__kode">Kata kunci terlalu pendek</p>
          <h2 class="kosong__judul" id="judul-kosong">Ketik minimal 2 huruf</h2>
          <p class="kosong__teks">Kata kunci <span class="kosong__kata">"<?= e($kata) ?>"</span> terlalu pendek untuk dicari. Tambahkan beberapa huruf lagi.</p>
          <?php } else { ?>
          <p class="kosong__kode">0 hasil · <?= $jenis == "semua" ? "Semua kategori" : "Kategori " . $nama_jenis[$jenis] ?></p>
          <h2 class="kosong__judul" id="judul-kosong">Pencarian yang Anda cari tidak ada</h2>
          <p class="kosong__teks">Kata kunci <span class="kosong__kata">"<?= e($kata) ?>"</span> tidak ditemukan di <?= $jenis == "semua" ? "musisi, album, lagu, artikel, maupun konser" : $nama_jenis[$jenis] ?> dalam koleksi Museum Musik Indonesia.</p>
            <?php if ($jenis != "semua") { ?>
          <p class="kosong__maksud">Coba cari di <a href="pencarian.php?q=<?= urlencode($kata) ?>&amp;kategori=semua">semua kategori</a>.</p>
            <?php } elseif ($maksud != "") { ?>
          <p class="kosong__maksud">Maksud Anda: <a href="pencarian.php?q=<?= urlencode($maksud) ?>"><?= e($maksud) ?></a>?</p>
            <?php } ?>
          <?php } ?>

          <div class="kosong__kolom">
            <div class="poin">
              <h3 class="ext-label">Tips mencari</h3>
              <ol>
                <li>Periksa ejaan kata kunci.</li>
                <li>Pakai kata yang lebih umum, misalnya nama band atau nama genre.</li>
                <li>Pilih Semua pada kotak kategori di sebelah kolom pencarian.</li>
              </ol>
            </div>
            <div>
              <h3 class="ext-label">Coba kata kunci ini</h3>
              <ul class="chip-daftar">
                <?php foreach (array_merge(array_slice($saran_musisi, 0, 10), $saran_genre) as $saran) { ?>
                <li><a class="chip" href="pencarian.php?q=<?= urlencode($saran) ?>"><?= e($saran) ?></a></li>
                <?php } ?>
              </ul>
            </div>
          </div>
          <div class="ext-aksi">
            <a class="tombol-emas" href="katalog.php?kat=semua">Jelajahi Semua Musisi</a>
            <a class="tombol-garis" href="artikel.php">Baca Artikel</a>
            <a class="tombol-garis" href="tiket.php">Jadwal Konser</a>
          </div>
        </div>
      </section>
<?php } ?>
    </div>
  </main>

  <!-- Pemutar Spotify untuk album dan lagu di hasil pencarian (tampil lewat :target) -->
  <?php foreach ($hasil["karya"] as $karya) { pemutar($karya, $karya["judul_koleksi"], $karya["foto_kartu"] ?: $karya["foto"]); } ?>

<?php
// Panggil bagian bawah halaman (hak cipta, kontak, penutup </body></html>)
include "layout/footer.php";
?>
