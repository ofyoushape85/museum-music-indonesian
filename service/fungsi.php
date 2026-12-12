<?php
/* =========================================================
   service/fungsi.php | Kumpulan fungsi bantu
   Museum Music Indonesian
   Dipanggil setelah service/sesi.php dan service/database.php.
   Isinya fungsi kecil yang dipakai berulang di banyak halaman:
   1. keamanan teks       5. favorit anggota
   2. membaca data MySQL  6. tombol putar dan pemutar Spotify
   3. format tampilan     7. kartu konser dan foto
   4. nomor dan slug      8. unggah foto
   ========================================================= */


/* ---------- Ikon SVG yang dipakai berulang ---------- */
const IKON_PUTAR  = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13l11-6.5z" fill="currentColor"/></svg>';
const IKON_SIMPAN = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.5 3.5h11v17l-5.5-4-5.5 4z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>';
const IKON_CARI   = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="2"/><line x1="15.5" y1="15.5" x2="20.5" y2="20.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
const IKON_EDIT   = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><line x1="13.5" y1="6.5" x2="17.5" y2="10.5" stroke="currentColor" stroke-width="1.8"/></svg>';
const IKON_TUTUP  = '<svg viewBox="0 0 24 24" aria-hidden="true"><line x1="4" y1="4" x2="20" y2="20" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><line x1="20" y1="4" x2="4" y2="20" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>';


/* =========================================================
   1. KEAMANAN TEKS
   ========================================================= */

// Mencetak teks ke HTML dengan aman (mencegah XSS). e = escape.
function e($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, "UTF-8");
}

// Membersihkan isian sebelum masuk ke kueri SQL (mencegah SQL injection)
function aman($teks)
{
    global $koneksi;
    return mysqli_real_escape_string($koneksi, trim((string) $teks));
}

// Isian kosong disimpan sebagai NULL, isian lain diberi tanda kutip
function teks_atau_null($teks)
{
    $teks = trim((string) $teks);
    if ($teks == "") {
        return "NULL";
    }
    return "'" . aman($teks) . "'";
}


/* =========================================================
   2. MEMBACA DATA DARI MYSQL
   ========================================================= */

// Menjalankan SELECT dan mengembalikan semua baris dalam array
function ambil_semua($sql)
{
    global $koneksi;
    $hasil = mysqli_query($koneksi, $sql);
    if (!$hasil) {
        die("Kueri gagal: " . mysqli_error($koneksi));
    }
    $data = [];
    while ($baris = mysqli_fetch_assoc($hasil)) {
        $data[] = $baris;
    }
    return $data;
}

// Menjalankan SELECT dan mengembalikan baris pertama saja (atau null)
function ambil_satu($sql)
{
    $data = ambil_semua($sql);
    return $data[0] ?? null;
}

// Menjalankan SELECT COUNT(*) dan mengembalikan angkanya
function hitung($sql)
{
    $baris = ambil_satu($sql);
    return $baris ? (int) reset($baris) : 0;
}

// Menjalankan INSERT, UPDATE, atau DELETE. Mengembalikan true jika berhasil
function jalankan($sql)
{
    global $koneksi;
    return mysqli_query($koneksi, $sql);
}

// Kolom konser.musisi_tamu ditambahkan setelah laporan Tugas 14. Basis data yang
// diimpor sebelumnya belum punya kolom ini, jadi kolom dibuat otomatis sekali saja.
// Dengan begitu tidak perlu impor ulang dan data lama tetap aman.
function siapkan_kolom_musisi_tamu()
{
    global $koneksi;
    if (!mysqli_query($koneksi, "SELECT musisi_tamu FROM konser LIMIT 1")) {
        jalankan("ALTER TABLE konser ADD COLUMN musisi_tamu VARCHAR(255) NULL AFTER deskripsi");
    }
}

// Genre setiap musisi: [nomor_inventaris => [[nama_genre, slug], ...]]
function genre_per_musisi()
{
    $hasil = [];
    $sql = "SELECT koleksi_genre.nomor_inventaris, genre.nama_genre, genre.slug
            FROM koleksi_genre
            JOIN genre ON genre.id_genre = koleksi_genre.id_genre
            ORDER BY koleksi_genre.nomor_inventaris, koleksi_genre.urutan";
    foreach (ambil_semua($sql) as $baris) {
        $hasil[$baris["nomor_inventaris"]][] = $baris;
    }
    return $hasil;
}

// Daftar nama genre dipisah koma, contoh "Alternative Metal, Nu Metal"
function nama_genre($daftar)
{
    return implode(", ", array_column($daftar, "nama_genre"));
}


/* =========================================================
   3. FORMAT TAMPILAN
   ========================================================= */

// 350000 menjadi Rp350.000
function rupiah($angka)
{
    return "Rp" . number_format($angka, 0, ",", ".");
}

// 2026-12-12 menjadi "Sabtu, 12 Desember 2026"
function tanggal_indo($tanggal, $pakai_hari = true)
{
    $hari  = ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"];
    $bulan = [1 => "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli",
              "Agustus", "September", "Oktober", "November", "Desember"];
    $waktu = strtotime($tanggal);
    $teks  = date("j", $waktu) . " " . $bulan[(int) date("n", $waktu)] . " " . date("Y", $waktu);
    if ($pakai_hari) {
        $teks = $hari[(int) date("w", $waktu)] . ", " . $teks;
    }
    return $teks;
}

// 19:30:00 menjadi "19.30 WIB"
function jam_indo($jam)
{
    return substr($jam, 0, 2) . "." . substr($jam, 3, 2) . " WIB";
}

// Memotong teks panjang untuk cuplikan
function potong($teks, $batas = 170)
{
    $teks = trim((string) $teks);
    if (mb_strlen($teks) <= $batas) {
        return $teks;
    }
    return rtrim(mb_substr($teks, 0, $batas)) . "...";
}

// Menandai kata kunci pencarian dengan <mark>. Teks sudah aman dari XSS.
function sorot($teks, $kata)
{
    $teks_aman = e($teks);
    if ($kata == "") {
        return $teks_aman;
    }
    return preg_replace("/" . preg_quote(e($kata), "/") . "/iu", '<mark class="sorot">$0</mark>', $teks_aman);
}

// Alamat halaman yang sedang dibuka, contoh detail.php?id=deftones#karya-x
function alamat_ini($jangkar = "")
{
    $parameter = $_GET;
    unset($parameter["baru"]);   // banner "data baru" tidak perlu diulang
    $alamat = basename($_SERVER["PHP_SELF"]);
    if (count($parameter) > 0) {
        $alamat .= "?" . http_build_query($parameter);
    }
    if ($jangkar != "") {
        $alamat .= "#" . $jangkar;
    }
    return $alamat;
}

// Pesan singkat yang tampil satu kali di halaman berikutnya (lihat layout/header.php)
function pesan_kilat($teks, $tautan = "", $label_tautan = "")
{
    $_SESSION["pesan_kilat"] = ["teks" => $teks, "tautan" => $tautan, "label" => $label_tautan];
}


/* =========================================================
   4. NOMOR DAN SLUG
   ========================================================= */

// "A$AP Rocky" menjadi "asap-rocky" untuk alamat halaman
function buat_slug($teks)
{
    $teks = strtolower(trim($teks));
    $teks = str_replace(["$", "&"], ["s", " dan "], $teks);
    $teks = preg_replace("/[^a-z0-9]+/", "-", $teks);
    return trim($teks, "-");
}

// Slug yang belum dipakai di tabel. Jika "barasuara" sudah ada, hasilnya "barasuara-2"
// $kolom diisi "kode_konser" untuk tabel konser.
// $slug_lama dipakai saat edit: slug milik data itu sendiri boleh dipakai lagi.
function slug_unik($tabel, $slug, $kolom = "slug", $slug_lama = "")
{
    $dasar = ($slug == "") ? "data" : $slug;
    $slug  = $dasar;
    $angka = 2;
    while ($slug != $slug_lama && ambil_satu("SELECT $kolom FROM $tabel WHERE $kolom = '" . aman($slug) . "'")) {
        $slug = $dasar . "-" . $angka;
        $angka++;
    }
    return $slug;
}

// Nomor urut berikutnya, contoh nomor_berikutnya("koleksi_musisi", "nomor_inventaris", "MMI-MUS-", 3)
// menghasilkan MMI-MUS-011 jika nomor terakhir MMI-MUS-010
function nomor_berikutnya($tabel, $kolom, $awalan, $digit)
{
    $baris = ambil_satu("SELECT $kolom AS nomor FROM $tabel WHERE $kolom LIKE '$awalan%' ORDER BY $kolom DESC LIMIT 1");
    $angka = $baris ? (int) substr($baris["nomor"], strlen($awalan)) + 1 : 1;
    return $awalan . str_pad($angka, $digit, "0", STR_PAD_LEFT);
}

// Mengambil ID Spotify dari tautan yang disalin petugas.
// https://open.spotify.com/album/7o4UsmV37Sg5It2Eb7vHzu?si=abc  menjadi  7o4UsmV37Sg5It2Eb7vHzu
// $jenis: "album" untuk Album, "track" untuk Lagu. Hasil "" berarti tautan tidak cocok.
function ambil_id_spotify($tautan, $jenis)
{
    $tautan = trim($tautan);
    if (preg_match("~^[A-Za-z0-9]{22}$~", $tautan)) {
        return $tautan;
    }
    if (preg_match("~open\.spotify\.com/(?:intl-[a-z-]+/)?(?:embed/)?" . $jenis . "/([A-Za-z0-9]{22})~", $tautan, $cocok)) {
        return $cocok[1];
    }
    if (preg_match("~^spotify:" . $jenis . ":([A-Za-z0-9]{22})$~", $tautan, $cocok)) {
        return $cocok[1];
    }
    return "";
}


// Tautan Spotify lengkap dari ID yang tersimpan (untuk mengisi formulir edit)
function tautan_spotify($karya)
{
    if (!$karya["spotify_id"]) {
        return "";
    }
    return "https://open.spotify.com/" . ($karya["jenis"] == "Lagu" ? "track" : "album") . "/" . $karya["spotify_id"];
}

// Menomori ulang Diskografi Terpilih satu musisi menjadi 1, 2, 3, 4 tanpa lompatan.
// Dipanggil setelah album diedit atau dihapus.
function rapikan_diskografi($nomor_inventaris)
{
    $nomor  = aman($nomor_inventaris);
    $daftar = ambil_semua("SELECT id_karya FROM karya
                           WHERE nomor_inventaris = '$nomor' AND urutan_diskografi IS NOT NULL
                           ORDER BY urutan_diskografi, tahun");
    foreach ($daftar as $posisi => $baris) {
        jalankan("UPDATE karya SET urutan_diskografi = " . ($posisi + 1) . " WHERE id_karya = " . (int) $baris["id_karya"]);
    }
}


/* =========================================================
   5. FAVORIT ANGGOTA
   ========================================================= */

// Tabel favorit untuk setiap jenis: [tabel favorit, kolom kunci, tabel asal, kolom judul]
const TABEL_FAVORIT = [
    "koleksi" => ["favorit_koleksi", "nomor_inventaris", "koleksi_musisi", "judul_koleksi"],
    "karya"   => ["favorit_karya", "id_karya", "karya", "judul"],
    "artikel" => ["favorit_artikel", "id_artikel", "artikel", "judul"],
];

// Semua favorit milik anggota yang sedang masuk, dipakai untuk mewarnai tombol favorit
function muat_favorit_saya()
{
    global $anggota_masuk;
    $daftar = ["koleksi" => [], "karya" => [], "artikel" => []];
    if (!$anggota_masuk) {
        return $daftar;
    }
    $nomor = aman($anggota_masuk["nomor"]);
    foreach (TABEL_FAVORIT as $jenis => $info) {
        $baris_favorit = ambil_semua("SELECT $info[1] AS kode FROM $info[0] WHERE nomor_anggota = '$nomor'");
        foreach ($baris_favorit as $baris) {
            $daftar[$jenis][$baris["kode"]] = true;
        }
    }
    return $daftar;
}

// Menyimpan atau menghapus satu favorit.
// $hanya_simpan true dipakai setelah login: item disimpan tanpa ditukar.
// Mengembalikan ["status" => "disimpan" | "dihapus" | "gagal", "judul" => judul item]
function ubah_favorit($nomor_anggota, $jenis, $kode, $hanya_simpan = false)
{
    if (!array_key_exists($jenis, TABEL_FAVORIT)) {
        return ["status" => "gagal", "judul" => ""];
    }
    [$tabel, $kolom, $tabel_asal, $kolom_judul] = TABEL_FAVORIT[$jenis];
    $nomor = aman($nomor_anggota);
    $kode  = aman($kode);

    // Pastikan item yang disimpan memang ada di koleksi
    $item = ambil_satu("SELECT $kolom_judul AS judul FROM $tabel_asal WHERE $kolom = '$kode'");
    if (!$item) {
        return ["status" => "gagal", "judul" => ""];
    }

    $sudah_ada = ambil_satu("SELECT $kolom FROM $tabel WHERE nomor_anggota = '$nomor' AND $kolom = '$kode'");
    if ($sudah_ada && !$hanya_simpan) {
        jalankan("DELETE FROM $tabel WHERE nomor_anggota = '$nomor' AND $kolom = '$kode'");
        return ["status" => "dihapus", "judul" => $item["judul"]];
    }
    if (!$sudah_ada) {
        jalankan("INSERT INTO $tabel (nomor_anggota, $kolom) VALUES ('$nomor', '$kode')");
    }
    return ["status" => "disimpan", "judul" => $item["judul"]];
}

// Tombol Simpan ke favorit. Berupa formulir POST ke favorit.php,
// sehingga server bisa memeriksa apakah pengunjung sudah masuk.
// $bentuk: "besar" (tombol dengan tulisan) atau "ikon" (kotak kecil di daftar karya)
function tombol_favorit($jenis, $kode, $judul, $jangkar = "", $bentuk = "besar")
{
    global $favorit_saya, $anggota_masuk;
    $sudah = isset($favorit_saya[$jenis][$kode]);
    $kelas = "fav" . ($bentuk == "ikon" ? " fav--ikon" : "") . ($sudah ? " is-tersimpan" : "");
    if (!$anggota_masuk) {
        $keterangan = "Masuk sebagai anggota untuk menyimpan " . $judul;
    } elseif ($sudah) {
        $keterangan = "Hapus " . $judul . " dari favorit";
    } else {
        $keterangan = "Simpan " . $judul . " ke favorit";
    }
    ?>
<form class="form-fav" action="favorit.php" method="post">
              <input type="hidden" name="jenis" value="<?= e($jenis) ?>">
              <input type="hidden" name="kode" value="<?= e($kode) ?>">
              <input type="hidden" name="kembali" value="<?= e(alamat_ini($jangkar)) ?>">
              <button class="<?= $kelas ?>" type="submit" title="<?= e($keterangan) ?>"><?= IKON_SIMPAN ?><span class="fav__teks"><?= $sudah ? "Tersimpan di favorit" : "Simpan ke favorit" ?><?= $bentuk == "ikon" ? ": " . e($judul) : "" ?></span></button>
            </form><?php
}


/* =========================================================
   6. TOMBOL PUTAR DAN PEMUTAR SPOTIFY
   ========================================================= */

// Tombol bulat di daftar karya. Album dan lagu yang punya ID Spotify
// membuka pemutar (#putar-slug). Jika belum punya, tombol membuka
// pencarian Spotify di tab baru, jadi tidak ada karya tanpa tombol putar.
function tombol_putar($karya, $nama_musisi, $alamat_halaman = "")
{
    if ($karya["spotify_id"]) {
        echo '<a class="putar" href="' . e($alamat_halaman) . '#putar-' . e($karya["slug"]) . '" aria-label="Putar ' . e($karya["judul"]) . '">' . IKON_PUTAR . '</a>';
    } else {
        $cari = "https://open.spotify.com/search/" . rawurlencode($nama_musisi . " " . $karya["judul"]);
        echo '<a class="putar putar--cari" href="' . e($cari) . '" target="_blank" rel="noopener" aria-label="Cari ' . e($karya["judul"]) . ' di Spotify" title="Buka pencarian Spotify">' . IKON_CARI . '</a>';
    }
}

// Kotak pemutar Spotify yang tersembunyi di bawah layar (tampil lewat :target)
function pemutar($karya, $nama_musisi, $sampul)
{
    if (!$karya["spotify_id"]) {
        return;
    }
    $jenis_embed = ($karya["jenis"] == "Lagu") ? "track" : "album";   // Album dan Mixtape memakai embed album
    $keterangan  = ($karya["jenis"] == "Lagu") ? ($karya["album"] ?: "Single") : $karya["jenis"];
    ?>
  <div class="pemutar<?= $jenis_embed == "album" ? " pemutar--album" : "" ?>" id="putar-<?= e($karya["slug"]) ?>" role="region" aria-label="Pemutar <?= e($karya["judul"]) ?>">
    <div class="slot pemutar__sampul">
      <?php if ($sampul) { ?><img src="<?= e($sampul) ?>" alt=""><?php } ?>
    </div>
    <div class="pemutar__info">
      <p class="pemutar__judul"><?= e($karya["judul"]) ?></p>
      <p class="pemutar__meta"><?= e($nama_musisi) ?> · <?= e($keterangan) ?> (<?= e($karya["tahun"]) ?>) · Spotify</p>
    </div>
    <iframe class="pemutar__spotify" src="https://open.spotify.com/embed/<?= $jenis_embed ?>/<?= e($karya["spotify_id"]) ?>?utm_source=generator&amp;theme=0" title="<?= e($karya["judul"]) ?> oleh <?= e($nama_musisi) ?> di Spotify" allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture" loading="lazy"></iframe>
    <a class="pemutar__tutup" href="#tutup" aria-label="Tutup pemutar"><?= IKON_TUTUP ?></a>
  </div>
<?php
}


/* =========================================================
   7. KARTU KONSER DAN FOTO
   ========================================================= */

// Isi kotak foto: gambar jika ada, tulisan penanda jika belum ada
function isi_slot($alamat, $alt)
{
    if ($alamat) {
        echo '<img src="' . e($alamat) . '" alt="' . e($alt) . '">';
    } else {
        echo '<span class="slot-label">Foto belum tersedia</span>';
    }
}

// Mengubah isian "Barasuara, Hindia" menjadi ["Barasuara", "Hindia"]
function pisah_musisi_tamu($teks)
{
    $hasil = [];
    foreach (explode(",", (string) $teks) as $nama) {
        $nama = trim(preg_replace("/\s+/u", " ", $nama));
        if ($nama != "") {
            $hasil[] = $nama;
        }
    }
    return $hasil;
}

// Satu kartu konser (dipakai di tiket.php, detail.php, dan profil.php)
// $musisi: daftar musisi koleksi yang tampil, setiap baris berisi slug dan judul_koleksi
// Musisi tamu (belum ada di koleksi) dibaca dari kolom musisi_tamu dan tampil tanpa tautan
function kartu_konser($konser, $musisi, $tag_judul = "h2")
{
    $tautan_musisi = [];
    foreach ($musisi as $m) {
        $tautan_musisi[] = '<a href="detail.php?id=' . e($m["slug"]) . '">' . e($m["judul_koleksi"]) . '</a>';
    }
    $musisi_tamu = pisah_musisi_tamu($konser["musisi_tamu"] ?? "");
    $teks_tamu   = "";
    if (count($musisi_tamu) > 0) {
        $teks_tamu = (count($tautan_musisi) > 0 ? " · Tampil juga " : " · Menampilkan ") . e(implode(", ", $musisi_tamu));
    }
    ?>
        <li class="konser-kartu" id="konser-<?= e($konser["kode_konser"]) ?>">
          <!-- SLOT GAMBAR: foto konser (16 : 10) -->
          <div class="slot konser-kartu__gambar">
            <?php isi_slot($konser["gambar"], "Foto " . $konser["judul"]); ?>
          </div>
          <p class="ext-kecil konser-kartu__waktu"><?= tanggal_indo($konser["tanggal"]) ?> · <?= jam_indo($konser["jam"]) ?></p>
          <<?= $tag_judul ?> class="konser-kartu__judul"><?= e($konser["judul"]) ?></<?= $tag_judul ?>>
          <p class="ext-teks"><?= e($konser["deskripsi"]) ?></p>
          <p class="ext-kecil"><?= e($konser["tempat"]) ?><?= count($tautan_musisi) > 0 ? " · Profil " . implode(" dan ", $tautan_musisi) : "" ?><?= $teks_tamu ?></p>
          <p class="konser-kartu__harga">Reguler <?= rupiah($konser["harga_reguler"]) ?> · VIP <?= rupiah($konser["harga_vip"]) ?></p>
          <div class="ext-aksi">
            <a class="tombol-emas" href="tiket.php?tampil=formulir&amp;konser=<?= e($konser["kode_konser"]) ?>">Beli Tiket</a>
            <?php if ($GLOBALS["petugas_masuk"] ?? false) { ?>
            <a class="tombol-garis" href="tambah_konser.php?edit=<?= urlencode($konser["kode_konser"]) ?>">Edit</a>
            <a class="tombol-garis tombol-hapus" href="hapus.php?jenis=konser&amp;kode=<?= urlencode($konser["kode_konser"]) ?>">Hapus</a>
            <?php } ?>
          </div>
        </li>
<?php
}

// Musisi yang tampil di setiap konser: [kode_konser => [musisi, ...]]
function musisi_per_konser()
{
    $hasil = [];
    $sql = "SELECT konser_koleksi.kode_konser, koleksi_musisi.slug, koleksi_musisi.judul_koleksi
            FROM konser_koleksi
            JOIN koleksi_musisi ON koleksi_musisi.nomor_inventaris = konser_koleksi.nomor_inventaris
            ORDER BY koleksi_musisi.judul_koleksi";
    foreach (ambil_semua($sql) as $baris) {
        $hasil[$baris["kode_konser"]][] = $baris;
    }
    return $hasil;
}


/* =========================================================
   8. UNGGAH FOTO
   ========================================================= */

// Menyimpan foto dari <input type="file" name="$nama_kolom"> ke folder images/unggahan.
// Hasil: alamat foto (images/unggahan/barasuara-1764300000.jpg),
// "" jika tidak ada file dipilih, atau false jika gagal (pesan masuk ke $galat).
function unggah_gambar($nama_kolom, $nama_dasar, &$galat)
{
    if (!isset($_FILES[$nama_kolom]) || $_FILES[$nama_kolom]["error"] == UPLOAD_ERR_NO_FILE) {
        return "";
    }
    $berkas = $_FILES[$nama_kolom];
    if ($berkas["error"] != UPLOAD_ERR_OK || $berkas["size"] > 2 * 1024 * 1024) {
        $galat[] = "Foto gagal diunggah. Ukuran foto paling besar 2 MB.";
        return false;
    }
    $ekstensi = strtolower(pathinfo($berkas["name"], PATHINFO_EXTENSION));
    if (!in_array($ekstensi, ["jpg", "jpeg", "png", "webp", "gif"]) || @getimagesize($berkas["tmp_name"]) === false) {
        $galat[] = "File foto harus berupa gambar JPG, PNG, WEBP, atau GIF.";
        return false;
    }
    $folder = "images/unggahan";
    if (!is_dir($folder)) {
        @mkdir($folder, 0777, true);
    }
    if (!is_writable($folder)) {
        $galat[] = "Folder images/unggahan belum bisa ditulisi server. Jalankan chmod 777 pada folder itu, atau isi kolom alamat foto (URL).";
        return false;
    }
    $tujuan = $folder . "/" . ($nama_dasar ?: "foto") . "-" . time() . "." . $ekstensi;
    if (!move_uploaded_file($berkas["tmp_name"], $tujuan)) {
        $galat[] = "Foto gagal dipindahkan ke folder images/unggahan.";
        return false;
    }
    return $tujuan;
}

// Menghapus file foto di images/unggahan jika sudah tidak dipakai data mana pun.
// Foto dari internet (URL) dan foto bawaan di folder images tidak disentuh.
function hapus_file_unggahan($alamat)
{
    if (strpos((string) $alamat, "images/unggahan/") !== 0 || !is_file($alamat)) {
        return;
    }
    $teks = aman($alamat);
    $masih_dipakai = hitung("SELECT COUNT(*) FROM koleksi_musisi WHERE foto = '$teks' OR foto_kartu = '$teks'")
                   + hitung("SELECT COUNT(*) FROM konser WHERE gambar = '$teks'");
    if ($masih_dipakai == 0) {
        @unlink($alamat);
    }
}

// Memeriksa alamat foto dari internet. Kosong boleh, selain itu harus diawali http
function url_gambar_valid($alamat)
{
    return $alamat == "" || (filter_var($alamat, FILTER_VALIDATE_URL) && preg_match("~^https?://~i", $alamat));
}


// Favorit anggota yang sedang masuk, dipakai oleh tombol_favorit()
$favorit_saya = muat_favorit_saya();
