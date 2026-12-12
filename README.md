# Museum Music Indonesian

Sistem informasi GLAM untuk Museum Musik Indonesia, dibuat dengan PHP Native dan MySQL di XAMPP.
Proyek akhir mata kuliah DKPD236013 Pemrograman Web.

Penyusun: Grantino Sentanu Maha Tamtama (250911724588), Offering B.

## Fitur

- Katalog musisi Indonesia dan internasional, halaman detail, diskografi, dan pemutar Spotify
- Pencarian musisi, karya (album dan lagu), artikel, dan konser
- Keanggotaan: daftar, masuk, simpan favorit, dan pesan tiket konser (khusus anggota, potongan 10%)
- Panel petugas: tambah, edit, dan hapus musisi, karya, konser, dan artikel, termasuk unggah foto
- Tampilan memakai HTML dan CSS saja, tanpa JavaScript

## Menjalankan di komputer sendiri

1. Salin folder ini ke `htdocs` XAMPP (macOS: `/Applications/XAMPP/xamppfiles/htdocs`, Windows: `C:\xampp\htdocs`).
2. Jalankan Apache dan MySQL dari XAMPP.
3. Buka `http://localhost/phpmyadmin`, tab Import, pilih `database/db_glam_museummusik_lengkap.sql`, lalu klik Import.
   Skrip ini membuat basis data `db_glam_museummusik` beserta 15 tabel dan isinya.
4. Agar petugas bisa mengunggah foto di macOS, jalankan `chmod 777 images/unggahan` dari dalam folder proyek.
5. Buka `http://localhost/<nama-folder>/` di peramban.

## Akun contoh

| Peran   | Email                  | Kata sandi  |
|---------|------------------------|-------------|
| Petugas | petugas@museummusik.id | museum2026  |
| Anggota | rina@contoh.id         | anggota2026 |

Petugas masuk lewat `masuk.php`. Anggota masuk lewat menu Keanggotaan.

## Struktur folder

- `layout/` header, footer, dan kolom cari yang dipakai semua halaman
- `service/` koneksi basis data, sesi login, penjaga halaman petugas, dan fungsi bantu
- `database/` skrip SQL lengkap
- `images/` gambar situs, `images/unggahan/` untuk foto hasil unggah petugas
- `CEKLIS_UJI_BLACKBOX.txt` skenario pengujian black-box

GitHub Pages hanya melayani situs statis, jadi situs PHP ini dijalankan lewat XAMPP atau hosting yang mendukung PHP dan MySQL.
