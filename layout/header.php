<?php
/* =========================================================
   layout/header.php
   Bagian atas setiap halaman: <head>, logo, nama museum,
   menu navigasi, tautan akun, dan pesan singkat.

   Variabel yang diisi halaman sebelum include:
   $judul_halaman  judul di tab browser
   $kelas_halaman  kelas pembungkus halaman (.page)
   $jenis_header   "beranda", "akun", atau "dalam"
   $menu_aktif     menu yang diberi garis bawah
   $gaya_tambahan  CSS tambahan dari halaman (tidak wajib)
   ========================================================= */

// Nilai bawaan jika halaman tidak mengisi variabel
$judul_halaman = $judul_halaman ?? "Museum Music Indonesian";
$kelas_halaman = $kelas_halaman ?? "page page--inner page--flow";
$jenis_header  = $jenis_header ?? "dalam";
$menu_aktif    = $menu_aktif ?? "";
$gaya_tambahan = $gaya_tambahan ?? "";
$anggota_masuk = $anggota_masuk ?? null;
$petugas_masuk = $petugas_masuk ?? false;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($judul_halaman) ?></title>
  <link rel="stylesheet" href="style.css">
<?php if ($gaya_tambahan != "") { ?>
  <style>
<?= $gaya_tambahan ?>
  </style>
<?php } ?>
</head>
<body>
<div class="<?= $kelas_halaman ?>">

<?php if ($jenis_header == "beranda") { ?>
  <!-- ===================== HERO ===================== -->
  <header>
    <!-- SLOT GAMBAR: background hero (1920 x 961) -->
    <div class="slot hero-bg">
      <img src="images/mainpicture.png" alt="">
    </div>

    <!-- SLOT GAMBAR: logo (145 x 111) -->
    <a class="slot slot--logo logo" href="index.php" aria-label="Beranda">
      <img src="images/logo.png" alt="Logo Museum Musik Indonesia">
    </a>

    <nav aria-label="Navigasi utama">
      <a class="nav-link nav-link--intl" href="katalog.php">Musisi Internasional</a>
      <a class="nav-link nav-link--indo" href="katalog.php?kat=indonesia">Musisi Indonesia</a>
      <a class="nav-link nav-link--about" href="tentang.php">Tentang Kami</a>
      <a class="nav-link nav-link--member" href="akun.php">Keanggotaan</a>
      <a class="nav-link nav-link--konser" href="tiket.php">Konser</a>
    </nav>

    <h1 class="abs hero-title">Museum Music Indonesian</h1>

    <?php $cari_kelas = "search--home"; include "layout/cari.php"; ?>
  </header>

<?php } elseif ($jenis_header == "akun") { ?>
  <!-- ===================== HEADER ===================== -->
  <!-- Posisi logo dan menu sama dengan index.php -->
  <header>
    <!-- SLOT GAMBAR: logo (145 x 111) -->
    <a class="slot slot--logo logo" href="index.php" aria-label="Beranda">
      <img src="images/logo.png" alt="Logo Museum Musik Indonesia">
    </a>

    <nav aria-label="Navigasi utama">
      <a class="nav-link nav-link--intl" href="katalog.php">Musisi Internasional</a>
      <a class="nav-link nav-link--indo" href="katalog.php?kat=indonesia">Musisi Indonesia</a>
      <a class="nav-link nav-link--about" href="tentang.php">Tentang Kami</a>
      <a class="nav-link nav-link--member is-active" href="akun.php" aria-current="page">Keanggotaan</a>
      <a class="nav-link nav-link--konser" href="tiket.php">Konser</a>
    </nav>
    <hr class="rule rule--header">
  </header>

<?php } else { ?>
  <!-- ===================== HEADER ===================== -->
  <header>
    <!-- SLOT GAMBAR: logo (145 x 111) -->
    <a class="slot slot--logo logo" href="index.php" aria-label="Beranda">
      <img src="images/logo.png" alt="Logo Museum Musik Indonesia">
    </a>
    <a class="abs brand-title" href="index.php">Museum Music Indonesian</a>

    <!-- Menu yang sama dengan $menu_aktif diberi class is-active (garis bawah) -->
    <nav aria-label="Navigasi utama">
      <a class="nav-link nav-link--intl <?= $menu_aktif == "intl" ? "is-active" : "" ?>" href="katalog.php">Musisi Internasional</a>
      <a class="nav-link nav-link--indo <?= $menu_aktif == "indo" ? "is-active" : "" ?>" href="katalog.php?kat=indonesia">Musisi Indonesia</a>
      <a class="nav-link nav-link--about <?= $menu_aktif == "about" ? "is-active" : "" ?>" href="tentang.php">Tentang Kami</a>
    </nav>
    <hr class="rule rule--header">
  </header>

<?php } ?>

  <!-- Tautan akun di kanan atas: berubah sesuai siapa yang sedang masuk -->
  <div class="abs akun-mini">
    <?php if ($petugas_masuk) { ?>
    <a href="petugas.php">Panel Petugas</a>
    <?php } ?>
    <?php if ($anggota_masuk) { ?>
    <a class="akun-mini__profil" href="profil.php"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M4 20c1.5-4 4.5-6 8-6s6.5 2 8 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>Profil <?= htmlspecialchars(explode(" ", $anggota_masuk["nama"])[0]) ?></a>
    <?php } ?>
    <?php if ($anggota_masuk || $petugas_masuk) { ?>
    <a href="keluar.php">Keluar</a>
    <?php } else { ?>
    <a href="akun.php">Masuk</a>
    <a href="akun.php#daftar">Daftar Anggota</a>
    <?php } ?>
  </div>

<?php if (!empty($_SESSION["pesan_kilat"])) { $kilat = $_SESSION["pesan_kilat"]; unset($_SESSION["pesan_kilat"]); ?>
  <!-- Pesan singkat setelah menyimpan sesuatu. Hilang sendiri setelah beberapa detik (animasi CSS) -->
  <div class="pesan-kilat" role="status">
    <p><?= htmlspecialchars($kilat["teks"]) ?></p>
    <?php if ($kilat["tautan"] != "") { ?><a href="<?= htmlspecialchars($kilat["tautan"]) ?>"><?= htmlspecialchars($kilat["label"]) ?></a><?php } ?>
  </div>
<?php } ?>
