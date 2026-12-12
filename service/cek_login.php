<?php
/* =========================================================
   service/cek_login.php | Penjaga halaman petugas
   Museum Music Indonesian
   Halaman yang hanya boleh dibuka petugas memanggil file ini
   di baris paling atas. Tanpa sesi login petugas, pengunjung
   dialihkan ke masuk.php.
   ========================================================= */

include __DIR__ . "/sesi.php";

if (!$petugas_masuk) {
    header("Location: masuk.php");
    exit;
}
