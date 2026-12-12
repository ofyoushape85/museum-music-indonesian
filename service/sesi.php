<?php
/* =========================================================
   service/sesi.php | Sesi login anggota dan petugas
   Museum Music Indonesian
   Dipanggil di baris paling atas setiap halaman.
   Isinya memulai session satu kali, lalu menyiapkan dua
   variabel yang dipakai header dan halaman lain:
   $anggota_masuk  data anggota yang sedang masuk (atau null)
   $petugas_masuk  true jika petugas koleksi sedang masuk
   ========================================================= */

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Diisi akun.php saat anggota berhasil masuk: nomor, nama, email
$anggota_masuk = $_SESSION["anggota"] ?? null;

// Diisi masuk.php saat petugas berhasil masuk
$petugas_masuk = isset($_SESSION["petugas_nama"]);
