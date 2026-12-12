<?php
/* =========================================================
   favorit.php | Menyimpan dan menghapus favorit
   Museum Music Indonesian
   Tombol "Simpan ke favorit" di semua halaman mengirim
   formulir POST ke file ini. Halaman ini tidak punya tampilan:
   1. Pengunjung yang belum masuk dialihkan ke akun.php.
      Item yang ingin disimpan diingat di sesi, lalu langsung
      disimpan setelah login berhasil.
   2. Anggota yang sudah masuk: item disimpan, atau dihapus
      jika sudah ada (tombol bekerja bolak-balik).
   ========================================================= */

include "service/sesi.php";       // sesi login anggota
include "service/database.php";   // koneksi MySQL
include "service/fungsi.php";     // ubah_favorit() dan pesan_kilat()

// Hanya menerima formulir POST
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: index.php");
    exit;
}

$jenis   = $_POST["jenis"] ?? "";     // koleksi, karya, atau artikel
$kode    = $_POST["kode"] ?? "";      // nomor inventaris, id karya, atau id artikel
$kembali = $_POST["kembali"] ?? "index.php";

// Alamat kembali harus halaman di website ini (contoh detail.php?id=slank),
// bukan alamat website lain
if (!preg_match("/^[a-z_]+\.php/", $kembali)) {
    $kembali = "index.php";
}

// 1. Belum masuk: ingat item ini, lalu minta login
if (!$anggota_masuk) {
    $_SESSION["favorit_tertunda"] = ["jenis" => $jenis, "kode" => $kode, "kembali" => $kembali];
    header("Location: akun.php?perlu=favorit");
    exit;
}

// 2. Sudah masuk: simpan atau hapus
$hasil = ubah_favorit($anggota_masuk["nomor"], $jenis, $kode);
if ($hasil["status"] == "disimpan") {
    pesan_kilat($hasil["judul"] . " tersimpan di favorit.", "profil.php#favorit", "Lihat profil");
} elseif ($hasil["status"] == "dihapus") {
    pesan_kilat($hasil["judul"] . " dihapus dari favorit.");
} else {
    pesan_kilat("Item tidak ditemukan di koleksi.");
}

header("Location: " . $kembali);
exit;
