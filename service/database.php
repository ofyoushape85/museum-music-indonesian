<?php
/* =========================================================
   service/database.php | Koneksi basis data terpusat
   Museum Music Indonesian
   Setiap halaman yang membaca atau menyimpan data MySQL
   memanggil file ini dengan include "service/database.php".
   ========================================================= */

// Kredensial server MySQL bawaan XAMPP
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "db_glam_museummusik";

// Sejak PHP 8.1, koneksi yang gagal langsung menghentikan halaman dengan exception.
// Laporan otomatis dimatikan agar galat ditangani sendiri di bawah.
mysqli_report(MYSQLI_REPORT_OFF);

// Membuka koneksi ke MySQL
$koneksi = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

// Jika koneksi gagal, hentikan halaman dan tampilkan penyebabnya
if (!$koneksi) {
    die("Koneksi ke basis data gagal: " . mysqli_connect_error());
}

// Huruf dikirim dalam UTF-8 agar sama dengan collation tabel
mysqli_set_charset($koneksi, "utf8mb4");

// Zona waktu Indonesia bagian barat untuk tanggal pesanan dan favorit
date_default_timezone_set("Asia/Jakarta");
