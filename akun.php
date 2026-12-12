<?php
/* =========================================================
   akun.php | Keanggotaan (masuk dan daftar anggota)
   Museum Music Indonesian
   Satu file untuk formulir Masuk dan formulir Daftar.
   Data anggota disimpan di tabel anggota. Kata sandi disimpan
   sebagai hash (password_hash) dan dicocokkan dengan
   password_verify. Setelah berhasil, anggota dibawa ke
   profil.php, atau kembali ke halaman asal jika tadi menekan
   tombol Simpan ke favorit atau Beli Tiket sebelum login.
   ========================================================= */

include "service/sesi.php";       // sesi login anggota
include "service/database.php";   // koneksi MySQL
include "service/fungsi.php";     // fungsi bantu

// Anggota yang sudah masuk tidak perlu melihat formulir ini
if ($anggota_masuk) {
    header("Location: profil.php");
    exit;
}

// Menyimpan data anggota ke sesi, menyimpan favorit yang tertunda, lalu pindah halaman
function masukkan_anggota($anggota, $sambutan)
{
    session_regenerate_id(true);   // nomor sesi baru setelah login (mencegah session fixation)
    $_SESSION["anggota"] = [
        "nomor" => $anggota["nomor_anggota"],
        "nama"  => $anggota["nama"],
        "email" => $anggota["email"],
    ];

    $tujuan = "profil.php";
    if (isset($_SESSION["favorit_tertunda"])) {
        $tunda = $_SESSION["favorit_tertunda"];
        unset($_SESSION["favorit_tertunda"]);
        $hasil = ubah_favorit($anggota["nomor_anggota"], $tunda["jenis"], $tunda["kode"], true);
        if ($hasil["status"] == "disimpan") {
            $sambutan .= " " . $hasil["judul"] . " sudah tersimpan di favorit.";
        }
        $tujuan = $tunda["kembali"];
    }
    // Tadi menekan Beli Tiket sebelum login: kembali ke formulir beli tiket
    if (isset($_SESSION["tiket_tertunda"])) {
        $tujuan = $_SESSION["tiket_tertunda"];
        unset($_SESSION["tiket_tertunda"]);
        $sambutan .= " Silakan lanjutkan pemesanan tiket.";
    }
    pesan_kilat($sambutan, "profil.php", "Buka profil");
    header("Location: " . $tujuan);
    exit;
}

$galat_masuk  = [];
$galat_daftar = [];
$isian = ["email_masuk" => "", "nama" => "", "email_daftar" => ""];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $aksi = $_POST["aksi"] ?? "";

    /* ---------- MASUK ---------- */
    if ($aksi == "masuk") {
        $isian["email_masuk"] = trim($_POST["email"] ?? "");
        $sandi   = $_POST["sandi"] ?? "";
        $email   = aman($isian["email_masuk"]);
        $anggota = ambil_satu("SELECT * FROM anggota WHERE email = '$email'");

        if ($anggota && password_verify($sandi, $anggota["kata_sandi"])) {
            masukkan_anggota($anggota, "Selamat datang kembali, " . $anggota["nama"] . ".");
        }
        $galat_masuk[] = "Email atau kata sandi salah.";
    }

    /* ---------- DAFTAR ---------- */
    if ($aksi == "daftar") {
        $isian["nama"]         = trim($_POST["nama"] ?? "");
        $isian["email_daftar"] = trim($_POST["email"] ?? "");
        $sandi = $_POST["sandi"] ?? "";
        $ulang = $_POST["ulang"] ?? "";

        if ($isian["nama"] == "" || mb_strlen($isian["nama"]) > 100) {
            $galat_daftar[] = "Nama lengkap wajib diisi (paling banyak 100 huruf).";
        }
        if (!filter_var($isian["email_daftar"], FILTER_VALIDATE_EMAIL)) {
            $galat_daftar[] = "Format email belum benar.";
        } elseif (ambil_satu("SELECT nomor_anggota FROM anggota WHERE email = '" . aman($isian["email_daftar"]) . "'")) {
            $galat_daftar[] = "Email ini sudah terdaftar. Silakan masuk.";
        }
        if (strlen($sandi) < 6) {
            $galat_daftar[] = "Kata sandi minimal 6 karakter.";
        } elseif ($sandi != $ulang) {
            $galat_daftar[] = "Ulangi kata sandi dengan isi yang sama.";
        }

        if (count($galat_daftar) == 0) {
            // Nomor anggota otomatis, contoh MMI-2026-0004
            $nomor = nomor_berikutnya("anggota", "nomor_anggota", "MMI-" . date("Y") . "-", 4);
            $hash  = password_hash($sandi, PASSWORD_DEFAULT);
            $sql   = "INSERT INTO anggota (nomor_anggota, nama, email, kata_sandi)
                      VALUES ('$nomor', '" . aman($isian["nama"]) . "', '" . aman($isian["email_daftar"]) . "', '$hash')";
            if (jalankan($sql)) {
                $anggota = ambil_satu("SELECT * FROM anggota WHERE nomor_anggota = '$nomor'");
                masukkan_anggota($anggota, "Pendaftaran berhasil. Nomor anggota Anda " . $nomor . ".");
            }
            $galat_daftar[] = "Pendaftaran gagal disimpan: " . mysqli_error($koneksi);
        }
    }
}

// Pengunjung datang dari tombol Simpan ke favorit atau Beli Tiket
$perlu_favorit = isset($_SESSION["favorit_tertunda"]);
$perlu_tiket   = isset($_SESSION["tiket_tertunda"]);

$judul_halaman = "Keanggotaan | Museum Music Indonesian";
$kelas_halaman = "page page--akun page--flow";   // kelas pembungkus halaman
$jenis_header  = "akun";   // bentuk header: beranda, akun, atau dalam
$menu_aktif    = "";

// Panggil bagian atas halaman (head, logo, nama museum, menu)
include "layout/header.php";
?>

<!-- ======================================================
     MASUK DAN DAFTAR  (akun.php dan akun.php#daftar)
     Tautan "Daftar di sini" menuju #daftar, lalu CSS (:target)
     menyembunyikan Masuk dan menampilkan Daftar.
     ====================================================== -->
  <main>
    <h1 class="abs catalog-title"><a href="index.php">Beranda</a> / Keanggotaan</h1>

    <!-- Tampilan 1: Masuk -->
    <section class="member-view" id="masuk">
      <p class="abs catalog-intro">Masuk dengan email dan kata sandi<br>untuk membuka profil dan koleksi favorit Anda.</p>
      <div class="akun-grid akun-grid--alir">
        <form class="member-form" action="akun.php" method="post">
          <?php if ($perlu_favorit) { ?>
          <p class="kotak-berhasil">Masuk dulu untuk menyimpan favorit. Setelah masuk, item tadi langsung tersimpan di profil Anda.</p>
          <?php } ?>
          <?php if ($perlu_tiket) { ?>
          <p class="kotak-berhasil">Pemesanan tiket khusus anggota. Masuk dulu, lalu Anda langsung kembali ke formulir beli tiket.</p>
          <?php } ?>
          <?php foreach ($galat_masuk as $pesan) { ?>
          <p class="kotak-galat"><?= e($pesan) ?></p>
          <?php } ?>
          <input type="hidden" name="aksi" value="masuk">
          <label class="member-label" for="masuk-email">Email</label>
          <input class="member-input" id="masuk-email" name="email" type="email" autocomplete="email" placeholder="nama@email.com" value="<?= e($isian["email_masuk"]) ?>" required>
          <label class="member-label" for="masuk-sandi">Kata sandi</label>
          <input class="member-input" id="masuk-sandi" name="sandi" type="password" autocomplete="current-password" minlength="6" required>
          <button class="member-button" type="submit">Masuk</button>
          <p class="member-switch">Belum menjadi anggota? <a class="member-link" href="#daftar">Daftar di sini</a></p>
        </form>
        <aside class="member-side">
          <h2 class="member-side__label">Keuntungan anggota</h2>
          <div class="poin">
            <ol>
              <li>Simpan musisi, lagu, album, dan artikel favorit di profil.</li>
              <li>Riwayat pesanan dan e-tiket konser tersimpan rapi.</li>
              <li>Potongan 10% untuk setiap tiket konser.</li>
              <li>Rekomendasi musisi dan konser sesuai selera Anda.</li>
            </ol>
          </div>
          <p class="member-side__note">Akun contoh untuk mencoba: rina@contoh.id dengan kata sandi anggota2026.<br>Petugas museum? <a class="member-link" href="masuk.php">Masuk sebagai petugas</a>.</p>
        </aside>
      </div>
    </section>

    <!-- Tampilan 2: Daftar (tampil saat alamat berakhiran #daftar) -->
    <section class="member-view" id="daftar">
      <p class="abs catalog-intro">Isi data berikut untuk menjadi anggota.<br>Nomor anggota langsung terbit setelah pendaftaran.</p>
      <div class="akun-grid akun-grid--alir">
        <!-- action berakhiran #daftar agar tampilan Daftar tetap terbuka jika ada galat -->
        <form class="member-form" action="akun.php#daftar" method="post">
          <?php if ($perlu_favorit) { ?>
          <p class="kotak-berhasil">Daftar dulu untuk menyimpan favorit. Setelah mendaftar, item tadi langsung tersimpan di profil Anda.</p>
          <?php } ?>
          <?php if ($perlu_tiket) { ?>
          <p class="kotak-berhasil">Pemesanan tiket khusus anggota. Setelah mendaftar, Anda langsung kembali ke formulir beli tiket.</p>
          <?php } ?>
          <?php foreach ($galat_daftar as $pesan) { ?>
          <p class="kotak-galat"><?= e($pesan) ?></p>
          <?php } ?>
          <input type="hidden" name="aksi" value="daftar">
          <label class="member-label" for="daftar-nama">Nama lengkap</label>
          <input class="member-input" id="daftar-nama" name="nama" type="text" autocomplete="name" maxlength="100" value="<?= e($isian["nama"]) ?>" required>
          <label class="member-label" for="daftar-email">Email</label>
          <input class="member-input" id="daftar-email" name="email" type="email" autocomplete="email" maxlength="100" placeholder="nama@email.com" value="<?= e($isian["email_daftar"]) ?>" required>
          <label class="member-label" for="daftar-sandi">Kata sandi (minimal 6 karakter)</label>
          <input class="member-input" id="daftar-sandi" name="sandi" type="password" autocomplete="new-password" minlength="6" required>
          <label class="member-label" for="daftar-ulang">Ulangi kata sandi</label>
          <input class="member-input" id="daftar-ulang" name="ulang" type="password" autocomplete="new-password" minlength="6" required>
          <button class="member-button" type="submit">Daftar</button>
          <p class="member-switch">Sudah menjadi anggota? <a class="member-link" href="#masuk">Masuk di sini</a></p>
        </form>
        <aside class="member-side">
          <h2 class="member-side__label">Tentang keanggotaan</h2>
          <p class="member-side__text">Setelah mendaftar, Anda langsung masuk dan menerima nomor anggota. Pemesanan tiket konser khusus anggota, dan setiap pesanan mendapat potongan 10%. Semua favorit dan tiket tersimpan di halaman profil.</p>
          <p class="member-side__note">Kata sandi disimpan dalam bentuk hash, sehingga petugas pun tidak bisa membacanya.</p>
        </aside>
      </div>
    </section>

    <hr class="rule rule--catalog">
  </main>


<?php
// Panggil bagian bawah halaman (hak cipta, kontak, penutup </body></html>)
include "layout/footer.php";
?>
