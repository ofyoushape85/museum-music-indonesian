<?php
/* =========================================================
   layanan.php | Pesanan Tiket (logika back-end)
   Museum Music Indonesian
   Data formulir tiket.php dikirim ke sini. PHP memeriksa
   isian, menghitung total harga, menyimpan pesanan ke tabel
   pesanan, lalu menampilkan ringkasan dan e-tiket.
   Pemesanan khusus anggota yang sudah masuk. Nomor anggota
   diambil dari sesi login dan mendapat potongan 10%.
   Struktur logika: Sequence, Selection, Iteration (Langer, 2008)
   ========================================================= */

/* =========================================================
   PSEUDOCODE (Langer, 2008)
   Skenario: Perhitungan Total Harga Tiket Konser dengan
   Validasi Nomor Anggota (Potongan 10%)
   Struktur kontrol: Sequence, Selection, dan Iteration.
   Kode PHP di bawah mengikuti urutan pseudocode ini.

   BEGIN HitungTotalTiketKonser
       // SEQUENCE: inisialisasi data dan aturan
       INITIALIZE daftar_konser = konser mendatang dari tabel konser
       INITIALIZE daftar_anggota = nomor anggota dari tabel anggota
       INITIALIZE potongan_anggota = 10
       INITIALIZE batas_tiket = 6
       INITIALIZE pesanan_berhasil = FALSE

       // SEQUENCE: pembacaan input formulir
       IF pengunjung belum masuk sebagai anggota THEN
           ARAHKAN ke halaman masuk (akun.php), pesanan tidak diproses
       ENDIF
       INPUT konser_dipilih, kategori, jumlah_tiket, nama_pemesan,
             email, telepon, metode_bayar
       nomor_anggota = nomor anggota dari sesi login

       // SELECTION 1: memeriksa syarat pesanan
       IF konser_dipilih tidak ada dalam daftar_konser THEN
           DISPLAY "Pilih konser terlebih dahulu."
       ELSE IF jumlah_tiket < 1 OR jumlah_tiket > batas_tiket THEN
           DISPLAY "Jumlah tiket harus 1 sampai 6 tiket."
       ELSE IF nama_pemesan, email, telepon, atau metode_bayar kosong THEN
           DISPLAY "Nama, email, telepon, dan metode pembayaran wajib diisi."
       ELSE
           // SELECTION 2: harga satuan sesuai kategori
           IF kategori = "vip" THEN
               harga_satuan = harga VIP konser_dipilih
           ELSE
               harga_satuan = harga Reguler konser_dipilih
           ENDIF

           subtotal = harga_satuan * jumlah_tiket

           // SELECTION 3: potongan untuk anggota terdaftar
           IF nomor_anggota kosong THEN
               status_pemesan = "Pengunjung umum"
               potongan = 0
           ELSE IF nomor_anggota ada dalam daftar_anggota THEN
               status_pemesan = "Anggota terdaftar"
               potongan = subtotal * potongan_anggota / 100
           ELSE
               status_pemesan = "Nomor anggota tidak terdaftar"
               potongan = 0
           ENDIF

           total_bayar = subtotal - potongan
           kode_pesanan = "MMI-" + tanggal dan jam pemesanan
           SIMPAN pesanan ke tabel pesanan

           // ITERATION: satu kode e-tiket untuk setiap tiket
           FOR i = 1 TO jumlah_tiket
               kode_etiket[i] = kode_pesanan + "-" + i
           ENDFOR

           pesanan_berhasil = TRUE
           DISPLAY ringkasan pesanan, total_bayar, dan daftar kode_etiket
       ENDIF
   END
   ========================================================= */

include "service/sesi.php";       // sesi login anggota
include "service/database.php";   // koneksi MySQL
include "service/fungsi.php";     // fungsi bantu, termasuk rupiah()

// Pemesanan tiket khusus anggota yang sudah masuk. Kiriman formulir dari tamu
// (misalnya dikirim langsung tanpa membuka tiket.php) ditolak dan diarahkan ke halaman masuk.
if ($_SERVER["REQUEST_METHOD"] == "POST" && !$anggota_masuk) {
    $_SESSION["tiket_tertunda"] = "tiket.php?tampil=formulir&konser=" . urlencode($_POST["konser"] ?? "");
    header("Location: akun.php");
    exit;
}

/* ---------- SEQUENCE 1: data konser, anggota, dan aturan bisnis ---------- */
$daftar_konser = [];
$hari_ini      = date("Y-m-d");
foreach (ambil_semua("SELECT * FROM konser WHERE tanggal >= '$hari_ini'") as $baris) {
    $daftar_konser[$baris["kode_konser"]] = $baris;
}

// Nomor anggota yang terdaftar diambil dari tabel anggota
$daftar_anggota = array_column(ambil_semua("SELECT nomor_anggota FROM anggota"), "nomor_anggota");

// Nama metode pembayaran untuk ditampilkan
$daftar_metode = [
    "transfer" => "Transfer bank",
    "qris"     => "QRIS",
    "dompet"   => "Dompet digital",
    "kartu"    => "Kartu kredit",
];

$potongan_anggota = 10;   // persen
$batas_tiket      = 6;    // jumlah tiket paling banyak per pesanan


/* ---------- SEQUENCE 2: nilai awal ---------- */
$pesan_galat      = "";
$pesanan_berhasil = false;


/* ---------- SEQUENCE 3: membaca input dari formulir tiket.php ---------- */
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $konser_dipilih = $_POST["konser"] ?? "";
    $kategori       = ($_POST["kategori"] ?? "") == "vip" ? "vip" : "reguler";
    $jumlah_tiket   = (int) ($_POST["jumlah"] ?? 0);
    $nama_pemesan   = trim($_POST["nama"] ?? "");
    $email          = trim($_POST["email"] ?? "");
    $telepon        = trim($_POST["telepon"] ?? "");
    $nomor_anggota  = $anggota_masuk["nomor"];   // dari sesi login, bukan dari isian formulir
    $metode_bayar   = $_POST["bayar"] ?? "";

    /* ---------- SELECTION 1: memeriksa syarat pesanan ---------- */
    if (!isset($daftar_konser[$konser_dipilih])) {
        $pesan_galat = "Pilih konser terlebih dahulu.";
    } elseif ($jumlah_tiket < 1 || $jumlah_tiket > $batas_tiket) {
        $pesan_galat = "Jumlah tiket harus 1 sampai " . $batas_tiket . " tiket.";
    } elseif ($nama_pemesan == "" || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match("/^[0-9+]{10,15}$/", $telepon) || !isset($daftar_metode[$metode_bayar])) {
        $pesan_galat = "Nama, email, telepon (10 sampai 15 angka), dan metode pembayaran wajib diisi dengan benar.";
    } else {
        $konser = $daftar_konser[$konser_dipilih];

        /* ---------- SELECTION 2: harga satuan sesuai kategori ---------- */
        if ($kategori == "vip") {
            $harga_satuan = $konser["harga_vip"];
        } else {
            $harga_satuan = $konser["harga_reguler"];
        }

        $subtotal = $harga_satuan * $jumlah_tiket;

        /* ---------- SELECTION 3: potongan untuk anggota terdaftar ---------- */
        if ($nomor_anggota == "") {
            $status_pemesan = "Pengunjung umum";
            $persen         = 0;
        } elseif (in_array($nomor_anggota, $daftar_anggota)) {
            $status_pemesan = "Anggota terdaftar";
            $persen         = $potongan_anggota;
        } else {
            $status_pemesan = "Nomor anggota tidak terdaftar";
            $persen         = 0;
        }

        $potongan    = $subtotal * $persen / 100;
        $total_bayar = $subtotal - $potongan;

        /* ---------- Simpan pesanan ke tabel pesanan ---------- */
        $kode_pesanan = "MMI-" . date("ymd-His");
        $anggota_sql  = ($persen > 0) ? "'" . aman($nomor_anggota) . "'" : "NULL";
        $sql = "INSERT INTO pesanan
                    (kode_pesanan, kode_konser, nomor_anggota, nama_pemesan, email_pemesan, telepon_pemesan,
                     jenis_tiket, jumlah_tiket, harga_satuan, potongan_persen, metode_bayar)
                VALUES
                    ('" . aman($kode_pesanan) . "', '" . aman($konser_dipilih) . "', $anggota_sql, '" . aman($nama_pemesan) . "',
                     '" . aman($email) . "', '" . aman($telepon) . "', '$kategori', $jumlah_tiket, $harga_satuan, $persen,
                     '" . aman($metode_bayar) . "')";

        if (jalankan($sql)) {
            // Pola Post/Redirect/Get: muat ulang halaman tidak membuat pesanan ganda
            $_SESSION["pesanan_saya"][$kode_pesanan] = $status_pemesan;
            header("Location: layanan.php?kode=" . urlencode($kode_pesanan));
            exit;
        }
        $pesan_galat = "Pesanan gagal disimpan: " . mysqli_error($koneksi);
    }
} elseif (isset($_GET["kode"])) {
    /* ---------- Menampilkan pesanan yang sudah tersimpan ---------- */
    $kode    = aman($_GET["kode"]);
    $pesanan = ambil_satu("SELECT pesanan.*, konser.judul, konser.tanggal, konser.jam, konser.tempat
                           FROM pesanan
                           JOIN konser ON konser.kode_konser = pesanan.kode_konser
                           WHERE pesanan.kode_pesanan = '$kode'");

    // Pesanan hanya boleh dilihat pemiliknya: anggota yang sama, atau pemesan di sesi ini
    $milik_saya = $pesanan && (isset($_SESSION["pesanan_saya"][$pesanan["kode_pesanan"]])
                  || ($anggota_masuk && $pesanan["nomor_anggota"] == $anggota_masuk["nomor"]));

    if (!$milik_saya) {
        $pesan_galat = "Pesanan tidak ditemukan. Anggota dapat melihat semua pesanannya di halaman profil.";
    } else {
        $kode_pesanan   = $pesanan["kode_pesanan"];
        $nama_pemesan   = $pesanan["nama_pemesan"];
        $email          = $pesanan["email_pemesan"];
        $jumlah_tiket   = (int) $pesanan["jumlah_tiket"];
        $harga_satuan   = (int) $pesanan["harga_satuan"];
        $persen         = (int) $pesanan["potongan_persen"];
        $metode_bayar   = $pesanan["metode_bayar"];
        $subtotal       = $harga_satuan * $jumlah_tiket;
        $potongan       = $subtotal * $persen / 100;
        $total_bayar    = $subtotal - $potongan;
        $status_pemesan = $_SESSION["pesanan_saya"][$kode_pesanan] ?? ($pesanan["nomor_anggota"] ? "Anggota terdaftar" : "Pengunjung umum");
        $konser         = $pesanan;

        /* ---------- ITERATION: satu kode e-tiket untuk setiap tiket ---------- */
        $daftar_etiket = [];
        for ($i = 1; $i <= $jumlah_tiket; $i++) {
            $daftar_etiket[] = $kode_pesanan . "-" . $i;
        }

        $pesanan_berhasil = true;
    }
} else {
    // Halaman dibuka langsung tanpa mengisi formulir
    $pesan_galat = "Belum ada data pesanan. Isi formulir Beli Tiket terlebih dahulu.";
}


/* ---------- Pengaturan halaman ---------- */
if ($pesanan_berhasil) {
    $judul_halaman = "Pesanan Diterima | Museum Music Indonesian";
} else {
    $judul_halaman = "Pesanan Belum Diproses | Museum Music Indonesian";
}
$kelas_halaman = "page page--inner page--flow";   // kelas pembungkus halaman
$jenis_header  = "dalam";   // bentuk header: beranda, akun, atau dalam
$menu_aktif    = "";        // menu yang diberi garis bawah

// Panggil bagian atas halaman (head, logo, nama museum, menu)
include "layout/header.php";
?>

  <!-- ===================== PESANAN DITERIMA ===================== -->
  <main>
    <h1 class="abs catalog-title"><a href="index.php">Beranda</a> / <a href="tiket.php">Konser</a> / Pesanan</h1>
    <?php if ($pesanan_berhasil) { ?>
    <p class="abs catalog-intro">Pesanan tiket diterima, <?= e($nama_pemesan) ?>.<br>Berikut ringkasan pesanan dan e-tiket Anda.</p>
    <?php } else { ?>
    <p class="abs catalog-intro">Pesanan tiket belum dapat diproses.<br>Periksa kembali isian formulir.</p>
    <?php } ?>

    <?php include "layout/cari.php"; ?>

    <hr class="rule rule--catalog">

    <div class="toolbar">
      <div class="toolbar__filter">
        <p class="toolbar__hitung"><?= $pesanan_berhasil ? "Kode pesanan " . e($kode_pesanan) : "Pesanan belum diproses" ?></p>
      </div>
      <nav class="jelajah" aria-label="Kategori lain">
        <a href="katalog.php">Musisi</a>
        <a href="tiket.php" class="is-active" aria-current="page">Konser</a>
        <a href="artikel.php">Artikel</a>
      </nav>
    </div>

    <div class="flow">
<?php if ($pesanan_berhasil) { ?>
      <!-- ========== HASIL PEMROSESAN (dibaca dari tabel pesanan) ========== -->
      <div class="ext-dua">
        <div>
          <h2 class="ext-label">Ringkasan Pesanan</h2>
          <dl class="meta">
            <div class="meta__baris"><dt>Kode pesanan</dt><dd><?= e($kode_pesanan) ?></dd></div>
            <div class="meta__baris"><dt>Nama pemesan</dt><dd><?= e($nama_pemesan) ?></dd></div>
            <div class="meta__baris"><dt>Email</dt><dd><?= e($email) ?></dd></div>
            <div class="meta__baris"><dt>Konser</dt><dd><a href="tiket.php#konser-<?= e($konser["kode_konser"]) ?>"><?= e($konser["judul"]) ?></a></dd></div>
            <div class="meta__baris"><dt>Jadwal</dt><dd><?= tanggal_indo($konser["tanggal"]) ?> · <?= jam_indo($konser["jam"]) ?> · <?= e($konser["tempat"]) ?></dd></div>
            <div class="meta__baris"><dt>Kategori tiket</dt><dd><?= $pesanan["jenis_tiket"] == "vip" ? "VIP" : "Reguler" ?></dd></div>
            <div class="meta__baris"><dt>Harga satuan</dt><dd><?= rupiah($harga_satuan) ?></dd></div>
            <div class="meta__baris"><dt>Jumlah tiket</dt><dd><?= $jumlah_tiket ?> tiket</dd></div>
            <div class="meta__baris"><dt>Subtotal</dt><dd><?= rupiah($subtotal) ?></dd></div>
            <div class="meta__baris"><dt>Status pemesan</dt><dd><?= e($status_pemesan) ?></dd></div>
            <div class="meta__baris"><dt>Potongan anggota</dt><dd><?= $potongan > 0 ? $persen . "% (" . rupiah($potongan) . ")" : "Tidak ada" ?></dd></div>
            <div class="meta__baris meta__baris--total"><dt>Total bayar</dt><dd><?= rupiah($total_bayar) ?></dd></div>
            <div class="meta__baris"><dt>Metode pembayaran</dt><dd><?= e($daftar_metode[$metode_bayar] ?? $metode_bayar) ?></dd></div>
          </dl>

          <h2 class="ext-label ext-label--jarak">E-Tiket</h2>
          <!-- E-tiket memakai warna emas yang sama dengan kartu anggota -->
          <div class="e-tiket">
            <div class="e-tiket__utama">
              <p>E-Tiket · Museum Musik Indonesia</p>
              <h3 class="e-tiket__judul"><?= e($konser["judul"]) ?></h3>
              <p><?= tanggal_indo($konser["tanggal"]) ?> · <?= jam_indo($konser["jam"]) ?> · <?= e($konser["tempat"]) ?></p>
              <p>Atas nama: <?= e($nama_pemesan) ?> · Kategori: <?= $pesanan["jenis_tiket"] == "vip" ? "VIP" : "Reguler" ?> · Jumlah: <?= $jumlah_tiket ?> tiket</p>
              <p>Kode pesanan: <?= e($kode_pesanan) ?></p>
            </div>
            <div class="e-tiket__sobek">TIKET MASUK</div>
          </div>
          <p class="ext-kecil ext-catatan">Pesanan tersimpan di basis data (tabel pesanan).<?= $pesanan["nomor_anggota"] ? " E-tiket ini juga tampil di halaman profil anggota." : "" ?></p>
        </div>
        <aside class="ext-samping">
          <h2 class="ext-label">Daftar Kode E-Tiket</h2>
          <!-- Daftar ini berasal dari perulangan for (ITERATION) -->
          <ul class="serupa">
<?php foreach ($daftar_etiket as $nomor => $kode) { ?>
            <li><span>Tiket <?= $nomor + 1 ?></span><span class="ext-kecil"><?= e($kode) ?></span></li>
<?php } ?>
          </ul>
          <div class="poin ext-aksi--jarak">
            <h2 class="ext-label">Langkah Berikutnya</h2>
            <ol>
              <li>Selesaikan pembayaran sebesar <?= rupiah($total_bayar) ?> dalam 24 jam.</li>
              <li>E-tiket dikirim ke <?= e($email) ?> setelah pembayaran diterima.</li>
              <li>Tunjukkan e-tiket di pintu masuk paling lambat 30 menit sebelum acara.</li>
            </ol>
          </div>
          <div class="ext-aksi ext-aksi--jarak">
            <?php if ($anggota_masuk) { ?>
            <a class="tombol-emas" href="profil.php#tiket">Lihat Tiket Saya</a>
            <?php } else { ?>
            <a class="tombol-emas" href="tiket.php">Kembali ke Jadwal Konser</a>
            <?php } ?>
            <a class="tombol-garis" href="tiket.php?tampil=formulir">Pesan Tiket Lain</a>
          </div>
          <p class="member-side__note">Prototipe tugas. Tidak ada pembayaran yang diproses.</p>
        </aside>
      </div>

<?php } else { ?>
      <!-- ========== PESAN GALAT (hasil SELECTION 1) ========== -->
      <div class="ext-dua">
        <div>
          <h2 class="ext-label">Pesan dari Server</h2>
          <p class="member-error kotak-galat"><?= e($pesan_galat) ?></p>
          <div class="ext-aksi ext-aksi--jarak">
            <a class="tombol-emas" href="tiket.php?tampil=formulir">Kembali ke Formulir</a>
            <a class="tombol-garis" href="tiket.php">Lihat Jadwal Konser</a>
          </div>
        </div>
        <aside class="ext-samping">
          <div class="poin">
            <h2 class="ext-label">Ketentuan</h2>
            <ol>
              <li>Satu pesanan berisi 1 sampai <?= $batas_tiket ?> tiket.</li>
              <li>Potongan <?= $potongan_anggota ?>% berlaku untuk nomor anggota yang terdaftar.</li>
              <li>Nama, email, telepon, dan metode pembayaran wajib diisi.</li>
            </ol>
          </div>
        </aside>
      </div>
<?php } ?>
    </div>
  </main>

<?php
// Panggil bagian bawah halaman (hak cipta, kontak, penutup </body></html>)
include "layout/footer.php";
?>
