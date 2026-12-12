<?php
/* =========================================================
   tiket.php | Konser dan Tiket
   Museum Music Indonesian
   Satu file untuk jadwal konser dan formulir beli tiket.
   tiket.php                   jadwal konser
   tiket.php?tampil=formulir   formulir beli tiket (khusus anggota yang sudah masuk)
   Jadwal dan harga dibaca dari tabel konser, sehingga konser
   baru dari panel petugas langsung tampil di sini.
   ========================================================= */

include "service/sesi.php";       // sesi login anggota dan petugas
include "service/database.php";   // koneksi MySQL
include "service/fungsi.php";     // fungsi bantu

// Ambil tampilan dari alamat. Selain "formulir", tampilkan jadwal konser
$tampil = $_GET["tampil"] ?? "jadwal";
if ($tampil == "formulir") {
    $judul_halaman = "Beli Tiket | Museum Music Indonesian";
} else {
    $tampil = "jadwal";
    $judul_halaman = "Konser dan Tiket | Museum Music Indonesian";
}

// Pemesanan tiket khusus anggota. Tamu dibawa ke halaman masuk lebih dulu,
// lalu otomatis kembali ke formulir ini setelah berhasil masuk atau mendaftar.
if ($tampil == "formulir" && !$anggota_masuk) {
    $_SESSION["tiket_tertunda"] = "tiket.php?tampil=formulir" . (isset($_GET["konser"]) ? "&konser=" . urlencode($_GET["konser"]) : "");
    header("Location: akun.php");
    exit;
}

// Konser yang belum lewat, urut dari yang paling dekat
$hari_ini      = date("Y-m-d");
$daftar_konser = ambil_semua("SELECT * FROM konser WHERE tanggal >= '$hari_ini' ORDER BY tanggal, jam");
$musisi_konser = musisi_per_konser();

// Formulir: konser yang dipilih dari tombol Beli Tiket, dan data anggota yang sedang masuk
$konser_pilihan = $_GET["konser"] ?? "";
$isian_nama     = $anggota_masuk["nama"] ?? "";
$isian_email    = $anggota_masuk["email"] ?? "";
$isian_anggota  = $anggota_masuk["nomor"] ?? "";

$kelas_halaman = "page page--inner page--flow";   // kelas pembungkus halaman
$jenis_header  = "dalam";   // bentuk header: beranda, akun, atau dalam
$menu_aktif    = "";   // menu yang diberi garis bawah: intl, indo, atau about

// Panggil bagian atas halaman (head, logo, nama museum, menu)
include "layout/header.php";
?>

<?php if ($tampil == "jadwal") { ?>
<!-- ======================================================
     JADWAL KONSER  (tiket.php)
     ====================================================== -->
  <main>
    <h1 class="abs catalog-title"><a href="index.php">Beranda</a> / Konser dan Tiket</h1>
    <p class="abs catalog-intro">Jadwal konser di Auditorium Museum Musik Indonesia.<br>Pilih konser, lalu beli tiket langsung di website ini.</p>

    <?php include "layout/cari.php"; ?>

    <hr class="rule rule--catalog">

    <div class="toolbar">
      <div class="toolbar__filter">
        <p class="toolbar__hitung"><?= count($daftar_konser) ?> konser mendatang</p>
      </div>
      <nav class="jelajah" aria-label="Kategori lain">
        <?php if ($petugas_masuk) { ?>
        <a href="tambah_konser.php">Tambah Konser</a>
        <?php } ?>
        <a href="katalog.php">Musisi</a>
        <a href="tiket.php" class="is-active" aria-current="page">Konser</a>
        <a href="artikel.php">Artikel</a>
      </nav>
    </div>

    <div class="flow">
      <!-- Jadwal konser dari tabel konser -->
      <?php if (count($daftar_konser) == 0) { ?>
      <p class="kosong-kecil">Belum ada jadwal konser mendatang. Pantau halaman ini untuk jadwal berikutnya.</p>
      <?php } else { ?>
      <ul class="konser-grid">
        <?php foreach ($daftar_konser as $konser) { kartu_konser($konser, $musisi_konser[$konser["kode_konser"]] ?? []); } ?>
      </ul>
      <?php } ?>

      <!-- Cara membeli tiket, nomor langkah dibuat otomatis oleh CSS (counter) -->
      <section class="ext-bagian" aria-labelledby="judul-cara">
        <h2 class="ext-label" id="judul-cara">Cara Membeli Tiket</h2>
        <ol class="langkah">
          <li>Pilih konser di halaman ini, lalu tekan tombol Beli Tiket. Pemesanan khusus anggota, jadi masuk atau daftar lebih dulu.</li>
          <li>Isi data pemesan, kategori tiket, dan metode pembayaran. Setiap pesanan anggota mendapat potongan 10%.</li>
          <li>Selesaikan pembayaran, lalu tunjukkan e-tiket di pintu masuk. Anggota bisa membuka e-tiket kapan saja di halaman profil.</li>
        </ol>
      </section>

      <section class="ext-bagian ext-dua" aria-labelledby="judul-harga">
        <div>
          <h2 class="ext-label" id="judul-harga">Daftar Harga Tiket</h2>
          <table class="banding">
            <thead>
            <tr>
              <th scope="col">Konser</th>
              <th scope="col">Tanggal</th>
              <th scope="col">Reguler</th>
              <th scope="col">VIP</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($daftar_konser as $konser) { ?>
            <tr>
              <th scope="row"><a href="#konser-<?= e($konser["kode_konser"]) ?>"><?= e($konser["judul"]) ?></a></th>
              <td><?= tanggal_indo($konser["tanggal"], false) ?></td>
              <td><?= rupiah($konser["harga_reguler"]) ?></td>
              <td><?= rupiah($konser["harga_vip"]) ?></td>
            </tr>
            <?php } ?>
            </tbody>
          </table>
        </div>
        <div class="ext-samping">
          <h2 class="ext-label">Tanya Jawab</h2>
          <!-- details dan summary: bisa dibuka dan ditutup tanpa JavaScript -->
          <div class="tanya">
            <details>
              <summary>Di mana lokasi konser?</summary>
              <p>Lokasi tertulis di setiap kartu konser. Sebagian besar konser diadakan di Auditorium Museum Musik Indonesia.</p>
            </details>
            <details>
              <summary>Apakah harus menjadi anggota untuk membeli tiket?</summary>
              <p>Ya. Pemesanan tiket khusus anggota yang sudah masuk. Pendaftaran gratis, dan setiap pesanan anggota mendapat potongan 10%.</p>
            </details>
            <details>
              <summary>Berapa tiket yang bisa dibeli sekaligus?</summary>
              <p>Satu pesanan berisi paling banyak 6 tiket.</p>
            </details>
            <details>
              <summary>Apa beda tiket Reguler dan VIP?</summary>
              <p>Tiket Reguler berupa area berdiri. Tiket VIP berupa kursi bernomor di depan panggung.</p>
            </details>
          </div>
          <p class="ext-teks ext-tautan"><a href="tiket.php?tampil=formulir">Beli tiket sekarang</a></p>
        </div>
      </section>
    </div>
  </main>

<?php } else { ?>
<!-- ======================================================
     FORMULIR BELI TIKET  (tiket.php?tampil=formulir)
     ====================================================== -->
  <main>
    <h1 class="abs catalog-title"><a href="index.php">Beranda</a> / <a href="tiket.php">Konser</a> / Beli Tiket</h1>
    <p class="abs catalog-intro">Isi formulir berikut untuk memesan tiket.<br>Pesanan anggota mendapat potongan 10%.</p>

    <?php include "layout/cari.php"; ?>

    <hr class="rule rule--catalog">

    <div class="toolbar">
      <div class="toolbar__filter">
        <p class="toolbar__hitung">Data anggota sudah terisi otomatis</p>
      </div>
      <nav class="jelajah" aria-label="Kategori lain">
        <a href="katalog.php">Musisi</a>
        <a href="tiket.php" class="is-active" aria-current="page">Konser</a>
        <a href="artikel.php">Artikel</a>
      </nav>
    </div>

    <div class="flow">
      <div class="ext-dua">
        <!-- Formulir pemesanan. Browser memeriksa isian lewat atribut required, type, min, max, dan pattern.
             Data dikirim ke layanan.php untuk dihitung dan disimpan ke tabel pesanan (method post) -->
        <form class="member-form form-tiket" action="layanan.php" method="post">
          <label class="member-label" for="t-konser">Konser (wajib)</label>
          <div class="pilih pilih--penuh">
            <select id="t-konser" name="konser" required>
              <option value="" <?= $konser_pilihan == "" ? "selected" : "" ?> disabled>Pilih konser</option>
              <?php foreach ($daftar_konser as $konser) { ?>
              <option value="<?= e($konser["kode_konser"]) ?>" <?= $konser_pilihan == $konser["kode_konser"] ? "selected" : "" ?>><?= e($konser["judul"]) ?> (<?= tanggal_indo($konser["tanggal"], false) ?>)</option>
              <?php } ?>
            </select>
            <svg class="pilih__panah" viewBox="0 0 31 15" fill="none" aria-hidden="true"><polyline points="1.5,1.5 15.5,13 29.5,1.5" stroke="#000" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </div>

          <fieldset class="isian-grup">
            <legend class="member-label">Kategori tiket (wajib)</legend>
            <div class="pilihan-kartu">
              <label><input type="radio" name="kategori" value="reguler" required checked><span>Reguler<small>Area berdiri di depan panggung</small></span></label>
              <label><input type="radio" name="kategori" value="vip"><span>VIP<small>Kursi bernomor di barisan depan</small></span></label>
            </div>
          </fieldset>

          <label class="member-label" for="t-jumlah">Jumlah tiket (wajib)</label>
          <input class="member-input member-input--pendek" id="t-jumlah" name="jumlah" type="number" min="1" max="6" value="1" required>
          <p class="member-petunjuk">Paling banyak 6 tiket untuk satu pesanan.</p>

          <label class="member-label" for="t-nama">Nama lengkap (wajib)</label>
          <input class="member-input" id="t-nama" name="nama" type="text" autocomplete="name" maxlength="100" value="<?= e($isian_nama) ?>" required>

          <label class="member-label" for="t-email">Email (wajib)</label>
          <input class="member-input" id="t-email" name="email" type="email" autocomplete="email" maxlength="100" placeholder="nama@email.com" value="<?= e($isian_email) ?>" required>

          <label class="member-label" for="t-telepon">Nomor telepon (wajib)</label>
          <input class="member-input" id="t-telepon" name="telepon" type="tel" pattern="[0-9+]{10,15}" placeholder="081234567890" required>
          <p class="member-petunjuk">10 sampai 15 angka.</p>

          <label class="member-label" for="t-anggota">Nomor anggota (otomatis)</label>
          <input class="member-input" id="t-anggota" name="anggota" type="text" value="<?= e($isian_anggota) ?>" readonly>
          <p class="member-petunjuk">Nomor diambil dari akun yang sedang masuk. Pesanan akan tampil di halaman profil.</p>

          <fieldset class="isian-grup">
            <legend class="member-label">Metode pembayaran (wajib)</legend>
            <div class="pilihan-kartu">
              <label><input type="radio" name="bayar" value="transfer" required><span>Transfer bank<small>Nomor rekening tampil setelah pemesanan</small></span></label>
              <label><input type="radio" name="bayar" value="qris"><span>QRIS<small>Pindai kode dengan aplikasi pembayaran</small></span></label>
              <label><input type="radio" name="bayar" value="dompet"><span>Dompet digital<small>Bayar lewat aplikasi dompet digital</small></span></label>
              <label><input type="radio" name="bayar" value="kartu"><span>Kartu kredit<small>Visa atau Mastercard</small></span></label>
            </div>
          </fieldset>

          <label class="setuju"><input type="checkbox" name="setuju" required><span>Saya sudah membaca ketentuan pembelian tiket.</span></label>

          <button class="member-button" type="submit">Pesan Tiket</button>
        </form>

        <aside class="ext-samping">
          <h2 class="ext-label">Daftar Harga</h2>
          <dl class="meta">
            <?php foreach ($daftar_konser as $konser) { ?>
            <div class="meta__baris"><dt><?= e($konser["judul"]) ?></dt><dd>Reguler <?= rupiah($konser["harga_reguler"]) ?><br>VIP <?= rupiah($konser["harga_vip"]) ?></dd></div>
            <?php } ?>
          </dl>
          <div class="poin ext-aksi--jarak">
            <h2 class="ext-label">Ketentuan</h2>
            <ol>
              <li>Satu e-tiket berlaku untuk satu orang.</li>
              <li>Tunjukkan e-tiket di pintu masuk paling lambat 30 menit sebelum acara.</li>
              <li>Potongan 10% berlaku untuk nomor anggota yang terdaftar.</li>
            </ol>
          </div>
          <p class="member-side__note">Prototipe tugas. Tidak ada pembayaran yang diproses.</p>
        </aside>
      </div>
    </div>
  </main>

<?php } ?>


<?php
// Panggil bagian bawah halaman (hak cipta, kontak, penutup </body></html>)
include "layout/footer.php";
?>
