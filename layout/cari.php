<?php
/* =========================================================
   layout/cari.php | Kolom pencarian
   Dipakai di semua halaman agar bentuk dan isinya sama.
   Variabel yang bisa diisi halaman sebelum include:
   $cari_kelas  "search--home" (beranda) atau "search--compact"
   $cari_kata   kata kunci yang sedang dicari (pencarian.php)
   $cari_jenis  pilihan kategori yang sedang dipakai
   ========================================================= */

$cari_kelas = $cari_kelas ?? "search--compact";
$cari_kata  = $cari_kata ?? "";
$cari_jenis = $cari_jenis ?? "semua";

// value dikirim ke pencarian.php, teks tampil di kotak pilihan
$pilihan_cari = [
    "semua"   => "Semua",
    "musisi"  => "Musisi",
    "karya"   => "Karya",
    "artikel" => "Artikel",
    "konser"  => "Konser",
];
?>
    <!-- Pencarian: hasilnya ada di pencarian.php -->
    <form class="search <?= $cari_kelas ?>" action="pencarian.php" method="get" role="search">
      <input class="search__input" type="search" name="q" list="saran-cari" value="<?= htmlspecialchars($cari_kata) ?>" placeholder="Cari musisi, lagu, artikel, atau konser" aria-label="Kata kunci pencarian">
      <span class="search__divider" aria-hidden="true"></span>
      <select class="search__select" name="kategori" aria-label="Cari di">
        <?php foreach ($pilihan_cari as $nilai => $teks) { ?>
        <option value="<?= $nilai ?>" <?= $cari_jenis == $nilai ? "selected" : "" ?>><?= $teks ?></option>
        <?php } ?>
      </select>
      <svg class="search__chevron" viewBox="0 0 31 15" fill="none" aria-hidden="true"><polyline points="1.5,1.5 15.5,13 29.5,1.5" stroke="#000" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <button class="search__button" type="submit" aria-label="Cari">
        <svg viewBox="0 0 39 39" fill="none" aria-hidden="true"><circle cx="16.5" cy="16.5" r="13" stroke="#000" stroke-width="2.6"/><line x1="26.2" y1="26.2" x2="37" y2="37" stroke="#000" stroke-width="2.6" stroke-linecap="round"/></svg>
      </button>
    </form>
