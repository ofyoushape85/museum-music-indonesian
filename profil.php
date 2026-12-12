<?php
/* =========================================================
   profil.php | Profil Anggota
   Museum Music Indonesian
   Halaman khusus anggota yang sudah masuk. Isinya:
   1. kartu anggota dan ringkasan angka
   2. koleksi favorit (musisi, album dan lagu, artikel)
   3. tiket saya: e-tiket terdekat dan riwayat pesanan
   4. rekomendasi musisi dan konser dari genre favorit
   5. pengaturan: ubah nama, email, dan kata sandi
   ========================================================= */

include "service/sesi.php";       // sesi login anggota
include "service/database.php";   // koneksi MySQL
include "service/fungsi.php";     // fungsi bantu

// Hanya untuk anggota. Pengunjung lain dibawa ke halaman masuk
if (!$anggota_masuk) {
    header("Location: akun.php");
    exit;
}

$nomor     = aman($anggota_masuk["nomor"]);
$galat_data  = [];
$galat_sandi = [];

/* ---------- Pengaturan akun (formulir di bagian bawah) ---------- */
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $aksi = $_POST["aksi"] ?? "";

    // Ubah nama dan email
    if ($aksi == "ubah_data") {
        $nama_baru  = trim($_POST["nama"] ?? "");
        $email_baru = trim($_POST["email"] ?? "");
        if ($nama_baru == "" || mb_strlen($nama_baru) > 100) {
            $galat_data[] = "Nama lengkap wajib diisi (paling banyak 100 huruf).";
        }
        if (!filter_var($email_baru, FILTER_VALIDATE_EMAIL)) {
            $galat_data[] = "Format email belum benar.";
        } elseif (ambil_satu("SELECT nomor_anggota FROM anggota WHERE email = '" . aman($email_baru) . "' AND nomor_anggota <> '$nomor'")) {
            $galat_data[] = "Email ini sudah dipakai anggota lain.";
        }
        if (count($galat_data) == 0) {
            jalankan("UPDATE anggota SET nama = '" . aman($nama_baru) . "', email = '" . aman($email_baru) . "' WHERE nomor_anggota = '$nomor'");
            $_SESSION["anggota"]["nama"]  = $nama_baru;
            $_SESSION["anggota"]["email"] = $email_baru;
            pesan_kilat("Data akun berhasil diperbarui.");
            header("Location: profil.php#pengaturan");
            exit;
        }
    }

    // Ganti kata sandi
    if ($aksi == "ubah_sandi") {
        $lama  = $_POST["lama"] ?? "";
        $baru  = $_POST["baru"] ?? "";
        $ulang = $_POST["ulang"] ?? "";
        $akun  = ambil_satu("SELECT kata_sandi FROM anggota WHERE nomor_anggota = '$nomor'");
        if (!password_verify($lama, $akun["kata_sandi"])) {
            $galat_sandi[] = "Kata sandi lama salah.";
        } elseif (strlen($baru) < 6) {
            $galat_sandi[] = "Kata sandi baru minimal 6 karakter.";
        } elseif ($baru != $ulang) {
            $galat_sandi[] = "Ulangi kata sandi baru dengan isi yang sama.";
        }
        if (count($galat_sandi) == 0) {
            jalankan("UPDATE anggota SET kata_sandi = '" . password_hash($baru, PASSWORD_DEFAULT) . "' WHERE nomor_anggota = '$nomor'");
            pesan_kilat("Kata sandi berhasil diganti.");
            header("Location: profil.php#pengaturan");
            exit;
        }
    }
}

/* ---------- 1. Data anggota ---------- */
$anggota = ambil_satu("SELECT * FROM anggota WHERE nomor_anggota = '$nomor'");

/* ---------- 2. Favorit ---------- */
$fav_musisi = ambil_semua("SELECT koleksi_musisi.*
                           FROM favorit_koleksi
                           JOIN koleksi_musisi ON koleksi_musisi.nomor_inventaris = favorit_koleksi.nomor_inventaris
                           WHERE favorit_koleksi.nomor_anggota = '$nomor'
                           ORDER BY favorit_koleksi.tanggal DESC");

$fav_karya = ambil_semua("SELECT karya.*, koleksi_musisi.judul_koleksi, koleksi_musisi.slug AS slug_musisi,
                                 koleksi_musisi.foto, koleksi_musisi.foto_kartu
                          FROM favorit_karya
                          JOIN karya ON karya.id_karya = favorit_karya.id_karya
                          JOIN koleksi_musisi ON koleksi_musisi.nomor_inventaris = karya.nomor_inventaris
                          WHERE favorit_karya.nomor_anggota = '$nomor'
                          ORDER BY favorit_karya.tanggal DESC");

$fav_artikel = ambil_semua("SELECT artikel.*
                            FROM favorit_artikel
                            JOIN artikel ON artikel.id_artikel = favorit_artikel.id_artikel
                            WHERE favorit_artikel.nomor_anggota = '$nomor'
                            ORDER BY favorit_artikel.tanggal DESC");

/* ---------- 3. Tiket saya ---------- */
$daftar_pesanan = ambil_semua("SELECT pesanan.*, konser.judul, konser.tanggal, konser.jam, konser.tempat
                               FROM pesanan
                               JOIN konser ON konser.kode_konser = pesanan.kode_konser
                               WHERE pesanan.nomor_anggota = '$nomor'
                               ORDER BY konser.tanggal, pesanan.tanggal_pesan");
$hari_ini     = date("Y-m-d");
$tiket_dekat  = null;   // konser terdekat yang belum lewat
foreach ($daftar_pesanan as $pesanan) {
    if ($pesanan["tanggal"] >= $hari_ini) {
        $tiket_dekat = $pesanan;
        break;
    }
}

/* ---------- 4. Rekomendasi ---------- */
// Musisi favorit, termasuk pemilik lagu atau album favorit
$sql_musisi_suka = "SELECT nomor_inventaris FROM favorit_koleksi WHERE nomor_anggota = '$nomor'
                    UNION
                    SELECT karya.nomor_inventaris FROM favorit_karya
                    JOIN karya ON karya.id_karya = favorit_karya.id_karya
                    WHERE favorit_karya.nomor_anggota = '$nomor'";

// Musisi lain yang genrenya sama dengan musisi favorit. Skor = jumlah genre yang sama
$rekomendasi = ambil_semua("SELECT koleksi_musisi.slug, koleksi_musisi.judul_koleksi, koleksi_musisi.genre_singkat,
                                   koleksi_musisi.tahun_mulai_aktif, COUNT(*) AS skor
                            FROM koleksi_musisi
                            JOIN koleksi_genre ON koleksi_genre.nomor_inventaris = koleksi_musisi.nomor_inventaris
                            WHERE koleksi_genre.id_genre IN (SELECT id_genre FROM koleksi_genre WHERE nomor_inventaris IN ($sql_musisi_suka))
                              AND koleksi_musisi.nomor_inventaris NOT IN ($sql_musisi_suka)
                            GROUP BY koleksi_musisi.nomor_inventaris, koleksi_musisi.slug, koleksi_musisi.judul_koleksi,
                                     koleksi_musisi.genre_singkat, koleksi_musisi.tahun_mulai_aktif
                            ORDER BY skor DESC, koleksi_musisi.judul_koleksi
                            LIMIT 4");
$judul_rekomendasi = "Musisi yang Mungkin Anda Suka";
if (count($rekomendasi) == 0) {
    $judul_rekomendasi = "Koleksi Terbaru Museum";
    $rekomendasi = ambil_semua("SELECT slug, judul_koleksi, genre_singkat, tahun_mulai_aktif FROM koleksi_musisi ORDER BY id_koleksi DESC LIMIT 4");
}

// Konser yang menampilkan musisi favorit. Jika belum ada, tampilkan konser terdekat
$konser_saran = ambil_semua("SELECT DISTINCT konser.kode_konser, konser.judul, konser.tanggal, konser.jam
                             FROM konser
                             JOIN konser_koleksi ON konser_koleksi.kode_konser = konser.kode_konser
                             WHERE konser.tanggal >= '$hari_ini' AND konser_koleksi.nomor_inventaris IN ($sql_musisi_suka)
                             ORDER BY konser.tanggal LIMIT 3");
$judul_konser = "Konser dari Musisi Favorit";
if (count($konser_saran) == 0) {
    $judul_konser = "Konser Terdekat";
    $konser_saran = ambil_semua("SELECT kode_konser, judul, tanggal, jam FROM konser WHERE tanggal >= '$hari_ini' ORDER BY tanggal LIMIT 3");
}

// Isian formulir pengaturan
$isian_nama  = $_POST["nama"] ?? $anggota["nama"];
$isian_email = $_POST["email"] ?? $anggota["email"];

$judul_halaman = "Profil " . $anggota["nama"] . " | Museum Music Indonesian";
$kelas_halaman = "page page--akun page--flow";   // kelas pembungkus halaman
$jenis_header  = "akun";   // bentuk header: beranda, akun, atau dalam
$menu_aktif    = "";

// Panggil bagian atas halaman (head, logo, nama museum, menu)
include "layout/header.php";
?>

  <!-- ===================== PROFIL ANGGOTA ===================== -->
  <main>
    <h1 class="abs catalog-title"><a href="index.php">Beranda</a> / Profil Anggota</h1>
    <p class="abs catalog-intro">Halo, <?= e($anggota["nama"]) ?>.<br>Favorit, tiket, dan data akun Anda ada di halaman ini.</p>

    <hr class="rule rule--catalog">

    <div class="toolbar">
      <nav class="tabs" aria-label="Bagian profil">
        <a class="tab" href="#ringkasan">Ringkasan</a>
        <a class="tab" href="#favorit">Favorit <span class="tab__hitung"><?= count($fav_musisi) + count($fav_karya) + count($fav_artikel) ?></span></a>
        <a class="tab" href="#tiket">Tiket Saya <span class="tab__hitung"><?= count($daftar_pesanan) ?></span></a>
        <a class="tab" href="#rekomendasi">Rekomendasi</a>
        <a class="tab" href="#pengaturan">Pengaturan</a>
      </nav>
      <nav class="jelajah" aria-label="Tautan akun">
        <a href="tiket.php">Beli Tiket</a>
        <a href="keluar.php">Keluar</a>
      </nav>
    </div>
  </main>

  <div class="flow">

    <!-- 1. Kartu anggota, angka ringkas, dan data akun -->
    <section class="ext-bagian ext-bagian--pertama ext-dua" id="ringkasan" aria-label="Ringkasan akun">
      <div class="profil-atas">
        <div class="member-card" aria-label="Kartu anggota">
          <p class="abs member-card__kind">Kartu Anggota</p>
          <p class="abs member-card__brand">Museum Musik Indonesia</p>
          <p class="abs member-card__name"><?= e($anggota["nama"]) ?></p>
          <p class="abs member-card__number"><?= e($anggota["nomor_anggota"]) ?></p>
          <p class="abs member-card__since">Bergabung <?= tanggal_indo($anggota["tanggal_daftar"], false) ?></p>
        </div>
        <ul class="statistik">
          <li><a class="statistik__kotak" href="#favorit"><span class="statistik__angka"><?= count($fav_musisi) ?></span><span class="statistik__label">Musisi favorit</span></a></li>
          <li><a class="statistik__kotak" href="#favorit-karya"><span class="statistik__angka"><?= count($fav_karya) ?></span><span class="statistik__label">Album dan lagu favorit</span></a></li>
          <li><a class="statistik__kotak" href="#favorit-artikel"><span class="statistik__angka"><?= count($fav_artikel) ?></span><span class="statistik__label">Artikel disimpan</span></a></li>
          <li><a class="statistik__kotak" href="#tiket"><span class="statistik__angka"><?= array_sum(array_column($daftar_pesanan, "jumlah_tiket")) ?></span><span class="statistik__label">Tiket konser dibeli</span></a></li>
        </ul>
      </div>
      <div class="member-side">
        <h2 class="member-side__label">Data Anggota</h2>
        <dl class="member-data">
          <div class="member-data__row"><dt>Nama</dt><dd><?= e($anggota["nama"]) ?></dd></div>
          <div class="member-data__row"><dt>Email</dt><dd><?= e($anggota["email"]) ?></dd></div>
          <div class="member-data__row"><dt>Nomor anggota</dt><dd><?= e($anggota["nomor_anggota"]) ?></dd></div>
          <div class="member-data__row"><dt>Potongan tiket konser</dt><dd>10%</dd></div>
        </dl>
        <div class="member-tombol">
          <a class="member-logout" href="tiket.php?tampil=formulir">Beli Tiket Konser</a>
          <a class="member-logout" href="#pengaturan">Ubah Data</a>
        </div>
      </div>
    </section>

    <!-- 2. Koleksi favorit dari tabel favorit_koleksi, favorit_karya, favorit_artikel -->
    <section class="ext-bagian" id="favorit" aria-labelledby="judul-favorit">
      <h2 class="ext-label" id="judul-favorit">Koleksi Favorit</h2>

      <h3 class="subjudul">Musisi <span class="subjudul__hitung"><?= count($fav_musisi) ?></span></h3>
      <?php if (count($fav_musisi) == 0) { ?>
      <p class="kosong-kecil">Belum ada musisi favorit. Buka <a href="katalog.php?kat=semua">katalog musisi</a>, pilih satu musisi, lalu tekan Simpan ke favorit.</p>
      <?php } else { ?>
      <ul class="kartu-mini-grid">
        <?php foreach ($fav_musisi as $musisi) { ?>
        <li class="kartu-mini">
          <a class="card" href="detail.php?id=<?= e($musisi["slug"]) ?>">
            <div class="slot card__photo"><?php isi_slot($musisi["foto_kartu"] ?: $musisi["foto"], "Foto " . $musisi["judul_koleksi"]); ?></div>
            <div class="card__label">
              <span class="abs card__name"><?= e($musisi["judul_koleksi"]) ?></span>
              <span class="abs card__genre"><?= e($musisi["genre_singkat"]) ?></span>
            </div>
          </a>
          <form class="form-hapus" action="favorit.php" method="post">
            <input type="hidden" name="jenis" value="koleksi">
            <input type="hidden" name="kode" value="<?= e($musisi["nomor_inventaris"]) ?>">
            <input type="hidden" name="kembali" value="profil.php#favorit">
            <button class="tombol-garis tombol-kecil" type="submit">Hapus dari favorit</button>
          </form>
        </li>
        <?php } ?>
      </ul>
      <?php } ?>

      <h3 class="subjudul" id="favorit-karya">Album dan Lagu <span class="subjudul__hitung"><?= count($fav_karya) ?></span></h3>
      <?php if (count($fav_karya) == 0) { ?>
      <p class="kosong-kecil">Belum ada album atau lagu favorit. Tekan ikon simpan di daftar Karya Terkait pada halaman musisi.</p>
      <?php } else { ?>
      <ul class="favorit-daftar">
        <?php foreach ($fav_karya as $karya) { ?>
        <li class="favorit">
          <span class="favorit__tipe"><?= e($karya["jenis"]) ?></span>
          <a class="favorit__judul" href="detail.php?id=<?= e($karya["slug_musisi"]) ?>#karya-<?= e($karya["slug"]) ?>"><?= e($karya["judul"]) ?></a>
          <span class="favorit__meta"><?= e($karya["judul_koleksi"]) ?> · <?= e($karya["tahun"]) ?></span>
          <span class="favorit__aksi">
            <?php tombol_putar($karya, $karya["judul_koleksi"]); ?>
            <form class="form-hapus" action="favorit.php" method="post">
              <input type="hidden" name="jenis" value="karya">
              <input type="hidden" name="kode" value="<?= e($karya["id_karya"]) ?>">
              <input type="hidden" name="kembali" value="profil.php#favorit-karya">
              <button class="tombol-garis tombol-kecil" type="submit">Hapus</button>
            </form>
          </span>
        </li>
        <?php } ?>
      </ul>
      <?php } ?>

      <h3 class="subjudul" id="favorit-artikel">Artikel <span class="subjudul__hitung"><?= count($fav_artikel) ?></span></h3>
      <?php if (count($fav_artikel) == 0) { ?>
      <p class="kosong-kecil">Belum ada artikel yang disimpan. <a href="artikel.php">Baca artikel</a>, lalu tekan Simpan ke favorit.</p>
      <?php } else { ?>
      <ul class="favorit-daftar">
        <?php foreach ($fav_artikel as $artikel) { ?>
        <li class="favorit">
          <span class="favorit__tipe">Artikel</span>
          <a class="favorit__judul" href="artikel.php?id=<?= e($artikel["slug"]) ?>"><?= e($artikel["judul"]) ?></a>
          <span class="favorit__meta"><?= e($artikel["topik"]) ?> · <?= e($artikel["menit_baca"]) ?> menit baca</span>
          <span class="favorit__aksi">
            <form class="form-hapus" action="favorit.php" method="post">
              <input type="hidden" name="jenis" value="artikel">
              <input type="hidden" name="kode" value="<?= e($artikel["id_artikel"]) ?>">
              <input type="hidden" name="kembali" value="profil.php#favorit-artikel">
              <button class="tombol-garis tombol-kecil" type="submit">Hapus</button>
            </form>
          </span>
        </li>
        <?php } ?>
      </ul>
      <?php } ?>
    </section>

    <!-- 3. Tiket saya dari tabel pesanan -->
    <section class="ext-bagian" id="tiket" aria-labelledby="judul-tiket">
      <h2 class="ext-label" id="judul-tiket">Tiket Saya</h2>
      <?php if (count($daftar_pesanan) == 0) { ?>
      <p class="kosong-kecil">Belum ada tiket. Pesanan yang memakai nomor anggota <?= e($anggota["nomor_anggota"]) ?> akan tampil di sini. <a href="tiket.php">Lihat jadwal konser</a>.</p>
      <?php } else { ?>
        <?php if ($tiket_dekat) { ?>
      <h3 class="subjudul">Konser terdekat</h3>
      <div class="e-tiket tiket-terdekat">
        <div class="e-tiket__utama">
          <p>E-Tiket · Museum Musik Indonesia</p>
          <h3 class="e-tiket__judul"><?= e($tiket_dekat["judul"]) ?></h3>
          <p><?= tanggal_indo($tiket_dekat["tanggal"]) ?> · <?= jam_indo($tiket_dekat["jam"]) ?> · <?= e($tiket_dekat["tempat"]) ?></p>
          <p>Atas nama: <?= e($tiket_dekat["nama_pemesan"]) ?> · Kategori: <?= $tiket_dekat["jenis_tiket"] == "vip" ? "VIP" : "Reguler" ?> · Jumlah: <?= e($tiket_dekat["jumlah_tiket"]) ?> tiket</p>
          <p>Kode pesanan: <?= e($tiket_dekat["kode_pesanan"]) ?></p>
        </div>
        <div class="e-tiket__sobek">TIKET MASUK</div>
      </div>
        <?php } ?>
      <h3 class="subjudul">Riwayat pesanan</h3>
      <div class="banding-gulir">
        <table class="tabel-koleksi">
          <thead>
            <tr><th>Kode pesanan</th><th>Konser</th><th>Jadwal</th><th>Tiket</th><th>Total bayar</th><th></th></tr>
          </thead>
          <tbody>
            <?php foreach ($daftar_pesanan as $pesanan) {
                $subtotal = $pesanan["harga_satuan"] * $pesanan["jumlah_tiket"];
                $total    = $subtotal - ($subtotal * $pesanan["potongan_persen"] / 100);
            ?>
            <tr>
              <td><?= e($pesanan["kode_pesanan"]) ?></td>
              <td><a href="tiket.php#konser-<?= e($pesanan["kode_konser"]) ?>"><?= e($pesanan["judul"]) ?></a></td>
              <td><?= tanggal_indo($pesanan["tanggal"], false) ?>, <?= jam_indo($pesanan["jam"]) ?></td>
              <td><?= e($pesanan["jumlah_tiket"]) ?> <?= $pesanan["jenis_tiket"] == "vip" ? "VIP" : "Reguler" ?></td>
              <td><?= rupiah($total) ?></td>
              <td><a href="layanan.php?kode=<?= urlencode($pesanan["kode_pesanan"]) ?>">E-tiket</a></td>
            </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
      <?php } ?>
    </section>

    <!-- 4. Rekomendasi dari genre musisi favorit -->
    <section class="ext-bagian ext-dua" id="rekomendasi" aria-label="Rekomendasi">
      <div>
        <h2 class="ext-label"><?= $judul_rekomendasi ?></h2>
        <ul class="serupa">
          <?php foreach ($rekomendasi as $musisi) { ?>
          <li><a href="detail.php?id=<?= e($musisi["slug"]) ?>"><?= e($musisi["judul_koleksi"]) ?></a><span class="ext-kecil"><?= e($musisi["genre_singkat"]) ?> · <?= e($musisi["tahun_mulai_aktif"]) ?></span></li>
          <?php } ?>
        </ul>
        <p class="ext-kecil ext-catatan">Rekomendasi dihitung dari genre musisi dan karya yang Anda simpan.</p>
      </div>
      <div class="ext-samping">
        <h2 class="ext-label"><?= $judul_konser ?></h2>
        <?php if (count($konser_saran) == 0) { ?>
        <p class="ext-teks">Belum ada jadwal konser mendatang.</p>
        <?php } else { ?>
        <ul class="artikel-mini">
          <?php foreach ($konser_saran as $konser) { ?>
          <li><p class="ext-kecil"><?= tanggal_indo($konser["tanggal"]) ?> · <?= jam_indo($konser["jam"]) ?></p><a class="artikel-mini__judul" href="tiket.php#konser-<?= e($konser["kode_konser"]) ?>"><?= e($konser["judul"]) ?></a><p class="ext-teks"><a href="tiket.php?tampil=formulir&amp;konser=<?= e($konser["kode_konser"]) ?>">Beli tiket dengan potongan 10%</a></p></li>
          <?php } ?>
        </ul>
        <?php } ?>
      </div>
    </section>

    <!-- 5. Pengaturan akun -->
    <section class="ext-bagian ext-dua" id="pengaturan" aria-label="Pengaturan akun">
      <form class="member-form form-tiket" action="profil.php#pengaturan" method="post">
        <h2 class="ext-label">Ubah Data Akun</h2>
        <?php foreach ($galat_data as $pesan) { ?>
        <p class="kotak-galat"><?= e($pesan) ?></p>
        <?php } ?>
        <input type="hidden" name="aksi" value="ubah_data">
        <label class="member-label" for="p-nama">Nama lengkap</label>
        <input class="member-input" id="p-nama" name="nama" type="text" maxlength="100" value="<?= e($isian_nama) ?>" required>
        <label class="member-label" for="p-email">Email</label>
        <input class="member-input" id="p-email" name="email" type="email" maxlength="100" value="<?= e($isian_email) ?>" required>
        <button class="member-button" type="submit">Simpan Data</button>
      </form>
      <form class="member-form ext-samping" action="profil.php#pengaturan" method="post">
        <h2 class="ext-label">Ganti Kata Sandi</h2>
        <?php foreach ($galat_sandi as $pesan) { ?>
        <p class="kotak-galat"><?= e($pesan) ?></p>
        <?php } ?>
        <input type="hidden" name="aksi" value="ubah_sandi">
        <label class="member-label" for="p-lama">Kata sandi lama</label>
        <input class="member-input" id="p-lama" name="lama" type="password" autocomplete="current-password" required>
        <label class="member-label" for="p-baru">Kata sandi baru</label>
        <input class="member-input" id="p-baru" name="baru" type="password" autocomplete="new-password" minlength="6" required>
        <label class="member-label" for="p-ulang">Ulangi kata sandi baru</label>
        <input class="member-input" id="p-ulang" name="ulang" type="password" autocomplete="new-password" minlength="6" required>
        <button class="member-button" type="submit">Ganti Kata Sandi</button>
      </form>
    </section>
  </div>

  <!-- Pemutar Spotify untuk album dan lagu favorit (tampil lewat :target) -->
  <?php foreach ($fav_karya as $karya) { pemutar($karya, $karya["judul_koleksi"], $karya["foto_kartu"] ?: $karya["foto"]); } ?>

<?php
// Panggil bagian bawah halaman (hak cipta, kontak, penutup </body></html>)
include "layout/footer.php";
?>
