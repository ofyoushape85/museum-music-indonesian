<?php
/* =========================================================
   keluar.php | Keluar (anggota dan petugas)
   Museum Music Indonesian
   Menghapus sesi login, lalu kembali ke beranda dengan
   pesan singkat.
   ========================================================= */

session_start();
session_unset();
session_destroy();

// Sesi baru hanya untuk membawa pesan "sudah keluar" ke halaman berikutnya
session_start();
$_SESSION["pesan_kilat"] = ["teks" => "Anda sudah keluar. Sampai jumpa lagi.", "tautan" => "", "label" => ""];

header("Location: index.php");
exit;
