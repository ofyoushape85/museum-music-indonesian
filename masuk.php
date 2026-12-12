<?php
/* =========================================================
   masuk.php | Masuk Petugas
   Museum Music Indonesian
   Petugas koleksi masuk dengan email dan kata sandi dari
   tabel petugas. Jika cocok, PHP menyimpan sesi login lalu
   membuka panel petugas (petugas.php).
   ========================================================= */

include "service/sesi.php";       // sesi login
include "service/database.php";   // koneksi MySQL

// Petugas yang sudah masuk langsung dibawa ke panel petugas
if ($petugas_masuk) {
    header("Location: petugas.php");
    exit;
}

$pesan_galat = "";
$email_isian = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email_isian = trim($_POST["email"] ?? "");
    $sandi       = $_POST["sandi"] ?? "";

    // Sanitasi: tanda kutip pada email di-escape sebelum masuk kueri
    $email = mysqli_real_escape_string($koneksi, $email_isian);
    $hasil = mysqli_query($koneksi, "SELECT nama_petugas, kata_sandi FROM petugas WHERE email = '$email' LIMIT 1");

    if (!$hasil) {
        $pesan_galat = "Kueri gagal: " . mysqli_error($koneksi);
    } else {
        $petugas = mysqli_fetch_assoc($hasil);
        // Kata sandi di tabel tersimpan sebagai hash, dicocokkan dengan password_verify
        if ($petugas && password_verify($sandi, $petugas["kata_sandi"])) {
            session_regenerate_id(true);
            $_SESSION["petugas_nama"] = $petugas["nama_petugas"];
            header("Location: petugas.php");
            exit;
        }
        $pesan_galat = "Email atau kata sandi salah.";
    }
}

$judul_halaman = "Masuk Petugas | Museum Music Indonesian";
$kelas_halaman = "page page--inner page--flow";   // kelas pembungkus halaman
$jenis_header  = "dalam";   // bentuk header: beranda, akun, atau dalam
$menu_aktif    = "";   // menu yang diberi garis bawah

// Panggil bagian atas halaman (head, logo, nama museum, menu)
include "layout/header.php";
?>

  <!-- ===================== MASUK PETUGAS ===================== -->
  <main>
    <h1 class="abs catalog-title"><a href="index.php">Beranda</a> / Masuk Petugas</h1>
    <p class="abs catalog-intro">Halaman khusus petugas koleksi museum.<br>Masuk untuk menambah musisi, karya, konser, dan artikel.</p>

    <hr class="rule rule--catalog">

    <div class="toolbar">
      <div class="toolbar__filter">
        <p class="toolbar__hitung">Akses terbatas untuk petugas</p>
      </div>
      <nav class="jelajah" aria-label="Kategori lain">
        <a href="daftar_koleksi.php">Data Koleksi</a>
        <a href="katalog.php">Musisi</a>
      </nav>
    </div>

    <div class="flow">
      <form class="member-form form-tiket" action="masuk.php" method="post">
        <?php if ($pesan_galat != "") { ?>
        <p class="kotak-galat"><?= htmlspecialchars($pesan_galat) ?></p>
        <?php } ?>

        <label class="member-label" for="m-email">Email petugas</label>
        <input class="member-input" id="m-email" name="email" type="email" value="<?= htmlspecialchars($email_isian) ?>" placeholder="petugas@museummusik.id" required>

        <label class="member-label" for="m-sandi">Kata sandi</label>
        <input class="member-input" id="m-sandi" name="sandi" type="password" required>

        <button class="member-button" type="submit">Masuk</button>
        <p class="member-switch">Pengunjung umum? <a class="member-link" href="akun.php">Masuk sebagai anggota</a></p>
      </form>
    </div>
  </main>

<?php
// Panggil bagian bawah halaman (hak cipta, kontak, penutup </body></html>)
include "layout/footer.php";
?>
