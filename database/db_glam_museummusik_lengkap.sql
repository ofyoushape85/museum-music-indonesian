-- =========================================================
-- db_glam_museummusik_lengkap.sql
-- Basis data lengkap Museum Musik Indonesia (perbaikan sebelum Tugas 14)
-- Grantino Sentanu Maha Tamtama (250911724588), Offering B
--
-- Isi: 15 tabel. Koleksi musisi, genre, karya, konser, artikel,
-- anggota, pesanan tiket, tiga tabel favorit, dan petugas,
-- beserta seluruh isi website dari Tugas 9 sampai 13.
--
-- Cara pakai: phpMyAdmin, pilih basis data db_glam_museummusik,
-- tab Import, pilih file ini, klik Import.
-- PERHATIAN: tabel lama dengan nama yang sama dihapus dulu,
-- termasuk data yang pernah ditambahkan lewat formulir.
--
-- Akun contoh
--   Petugas : petugas@museummusik.id / museum2026
--   Anggota : rina@contoh.id  / anggota2026  (MMI-2026-0001)
--             bagus@contoh.id / anggota2026  (MMI-2026-0002)
--             sari@contoh.id  / anggota2026  (MMI-2026-0003)
-- =========================================================

CREATE DATABASE IF NOT EXISTS db_glam_museummusik CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE db_glam_museummusik;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS petugas;
DROP TABLE IF EXISTS favorit_artikel;
DROP TABLE IF EXISTS favorit_karya;
DROP TABLE IF EXISTS favorit_koleksi;
DROP TABLE IF EXISTS pesanan;
DROP TABLE IF EXISTS anggota;
DROP TABLE IF EXISTS artikel_genre;
DROP TABLE IF EXISTS artikel_koleksi;
DROP TABLE IF EXISTS artikel;
DROP TABLE IF EXISTS konser_koleksi;
DROP TABLE IF EXISTS konser;
DROP TABLE IF EXISTS karya;
DROP TABLE IF EXISTS koleksi_genre;
DROP TABLE IF EXISTS koleksi_musisi;
DROP TABLE IF EXISTS genre;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------- 1. genre ----------
-- Daftar genre beserta keterangan singkat (tampil di samping profil musisi).
CREATE TABLE genre (
  id_genre    SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_genre  VARCHAR(50)  NOT NULL,
  slug        VARCHAR(60)  NOT NULL,
  deskripsi   VARCHAR(255) NULL,
  PRIMARY KEY (id_genre),
  UNIQUE KEY nama_genre (nama_genre),
  UNIQUE KEY slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- 2. koleksi_musisi ----------
-- Tabel utama: satu baris = satu koleksi profil musisi.
CREATE TABLE koleksi_musisi (
  id_koleksi         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nomor_inventaris   VARCHAR(30)  NOT NULL,
  slug               VARCHAR(80)  NOT NULL,
  judul_koleksi      VARCHAR(150) NOT NULL,
  kategori_koleksi   ENUM('Musisi Internasional','Musisi Indonesia') NOT NULL,
  jenis_musisi       ENUM('Band','Musisi solo') NOT NULL,
  genre_singkat      VARCHAR(60)  NOT NULL,
  asal               VARCHAR(100) NOT NULL,
  tahun_mulai_aktif  YEAR NULL,
  keterangan_tahun   VARCHAR(60)  NOT NULL,
  tahun_perolehan    YEAR NULL,
  anggota            VARCHAR(255) NULL,
  anggota_catatan    VARCHAR(60)  NULL,
  biografi           TEXT NOT NULL,
  foto               VARCHAR(255) NULL,
  foto_kartu         VARCHAR(255) NULL,
  kredit_foto        VARCHAR(200) NULL,
  kredit_url         VARCHAR(255) NULL,
  tanggal_input      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_koleksi),
  UNIQUE KEY nomor_inventaris (nomor_inventaris),
  UNIQUE KEY slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- 3. koleksi_genre ----------
-- Entitas asosiatif M:N musisi dan genre. urutan = urutan tampil genre.
CREATE TABLE koleksi_genre (
  nomor_inventaris  VARCHAR(30) NOT NULL,
  id_genre          SMALLINT UNSIGNED NOT NULL,
  urutan            TINYINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (nomor_inventaris, id_genre),
  KEY id_genre (id_genre),
  CONSTRAINT fk_kg_koleksi FOREIGN KEY (nomor_inventaris) REFERENCES koleksi_musisi (nomor_inventaris) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_kg_genre FOREIGN KEY (id_genre) REFERENCES genre (id_genre) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- 4. karya ----------
-- Album dan lagu milik setiap musisi. spotify_id: track untuk Lagu, album untuk Album.
CREATE TABLE karya (
  id_karya           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug               VARCHAR(120) NOT NULL,
  nomor_inventaris   VARCHAR(30)  NOT NULL,
  judul              VARCHAR(150) NOT NULL,
  jenis              ENUM('Album','Mixtape','Lagu') NOT NULL,
  album              VARCHAR(150) NULL,
  tahun              YEAR NULL,
  spotify_id         VARCHAR(40)  NULL,
  urutan             SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  urutan_diskografi  TINYINT UNSIGNED NULL,
  PRIMARY KEY (id_karya),
  UNIQUE KEY slug (slug),
  KEY nomor_inventaris (nomor_inventaris),
  CONSTRAINT fk_karya_koleksi FOREIGN KEY (nomor_inventaris) REFERENCES koleksi_musisi (nomor_inventaris) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- 5. konser ----------
-- Jadwal konser di tiket.php.
CREATE TABLE konser (
  kode_konser    VARCHAR(60)  NOT NULL,
  judul          VARCHAR(150) NOT NULL,
  tanggal        DATE NOT NULL,
  jam            TIME NOT NULL,
  tempat         VARCHAR(150) NOT NULL,
  deskripsi      VARCHAR(500) NOT NULL,
  musisi_tamu    VARCHAR(255) NULL,   -- musisi di luar koleksi, ditulis manual dan dipisah koma
  harga_reguler  INT UNSIGNED NOT NULL,
  harga_vip      INT UNSIGNED NOT NULL,
  gambar         VARCHAR(255) NULL,
  tanggal_input  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (kode_konser)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- 6. konser_koleksi ----------
-- Entitas asosiatif M:N konser dan musisi yang ditampilkan.
CREATE TABLE konser_koleksi (
  kode_konser       VARCHAR(60) NOT NULL,
  nomor_inventaris  VARCHAR(30) NOT NULL,
  PRIMARY KEY (kode_konser, nomor_inventaris),
  KEY nomor_inventaris (nomor_inventaris),
  CONSTRAINT fk_kk_konser FOREIGN KEY (kode_konser) REFERENCES konser (kode_konser) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_kk_koleksi FOREIGN KEY (nomor_inventaris) REFERENCES koleksi_musisi (nomor_inventaris) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- 7. artikel ----------
-- Artikel bacaan. isi: paragraf dipisah baris kosong, baris berawalan ## menjadi subjudul.
CREATE TABLE artikel (
  id_artikel      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nomor_artikel   VARCHAR(20)  NOT NULL,
  slug            VARCHAR(120) NOT NULL,
  judul           VARCHAR(200) NOT NULL,
  topik           ENUM('Genre musik','Musik Indonesia','Sejarah rekaman') NOT NULL,
  menit_baca      TINYINT UNSIGNED NOT NULL DEFAULT 3,
  ringkasan       VARCHAR(400) NOT NULL,
  isi             TEXT NOT NULL,
  poin            TEXT NULL,
  tanggal_terbit  DATE NOT NULL,
  tanggal_input   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_artikel),
  UNIQUE KEY nomor_artikel (nomor_artikel),
  UNIQUE KEY slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- 8. artikel_koleksi ----------
-- Musisi yang dibahas setiap artikel (M:N).
CREATE TABLE artikel_koleksi (
  id_artikel        INT UNSIGNED NOT NULL,
  nomor_inventaris  VARCHAR(30)  NOT NULL,
  PRIMARY KEY (id_artikel, nomor_inventaris),
  KEY nomor_inventaris (nomor_inventaris),
  CONSTRAINT fk_ak_artikel FOREIGN KEY (id_artikel) REFERENCES artikel (id_artikel) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_ak_koleksi FOREIGN KEY (nomor_inventaris) REFERENCES koleksi_musisi (nomor_inventaris) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- 9. artikel_genre ----------
-- Genre yang dibahas setiap artikel (M:N).
CREATE TABLE artikel_genre (
  id_artikel  INT UNSIGNED NOT NULL,
  id_genre    SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (id_artikel, id_genre),
  KEY id_genre (id_genre),
  CONSTRAINT fk_ag_artikel FOREIGN KEY (id_artikel) REFERENCES artikel (id_artikel) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_ag_genre FOREIGN KEY (id_genre) REFERENCES genre (id_genre) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- 10. anggota ----------
-- Akun anggota. kata_sandi disimpan sebagai hash password_hash().
CREATE TABLE anggota (
  nomor_anggota   VARCHAR(20)  NOT NULL,
  nama            VARCHAR(100) NOT NULL,
  email           VARCHAR(100) NOT NULL,
  kata_sandi      VARCHAR(255) NOT NULL,
  tanggal_daftar  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (nomor_anggota),
  UNIQUE KEY email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- 11. pesanan ----------
-- Pesanan tiket dari layanan.php. harga_satuan disimpan agar pesanan lama tidak berubah saat harga konser diubah. Total bayar tidak disimpan karena bisa dihitung (3NF).
CREATE TABLE pesanan (
  kode_pesanan     VARCHAR(30)  NOT NULL,
  kode_konser      VARCHAR(60)  NOT NULL,
  nomor_anggota    VARCHAR(20)  NULL,
  nama_pemesan     VARCHAR(100) NOT NULL,
  email_pemesan    VARCHAR(100) NOT NULL,
  telepon_pemesan  VARCHAR(20)  NOT NULL,
  jenis_tiket      ENUM('reguler','vip') NOT NULL,
  jumlah_tiket     TINYINT UNSIGNED NOT NULL,
  harga_satuan     INT UNSIGNED NOT NULL,
  potongan_persen  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  metode_bayar     VARCHAR(30)  NOT NULL,
  tanggal_pesan    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (kode_pesanan),
  KEY kode_konser (kode_konser),
  KEY nomor_anggota (nomor_anggota),
  CONSTRAINT fk_pesanan_konser FOREIGN KEY (kode_konser) REFERENCES konser (kode_konser) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pesanan_anggota FOREIGN KEY (nomor_anggota) REFERENCES anggota (nomor_anggota) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- 12. favorit_koleksi ----------
-- Musisi favorit anggota (M:N anggota dan koleksi).
CREATE TABLE favorit_koleksi (
  nomor_anggota     VARCHAR(20) NOT NULL,
  nomor_inventaris  VARCHAR(30) NOT NULL,
  tanggal           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (nomor_anggota, nomor_inventaris),
  KEY nomor_inventaris (nomor_inventaris),
  CONSTRAINT fk_fk_anggota FOREIGN KEY (nomor_anggota) REFERENCES anggota (nomor_anggota) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_fk_koleksi FOREIGN KEY (nomor_inventaris) REFERENCES koleksi_musisi (nomor_inventaris) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- 13. favorit_karya ----------
-- Karya favorit anggota (M:N anggota dan karya).
CREATE TABLE favorit_karya (
  nomor_anggota  VARCHAR(20) NOT NULL,
  id_karya       INT UNSIGNED NOT NULL,
  tanggal        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (nomor_anggota, id_karya),
  KEY id_karya (id_karya),
  CONSTRAINT fk_fka_anggota FOREIGN KEY (nomor_anggota) REFERENCES anggota (nomor_anggota) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_fka_karya FOREIGN KEY (id_karya) REFERENCES karya (id_karya) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- 14. favorit_artikel ----------
-- Artikel favorit anggota (M:N anggota dan artikel).
CREATE TABLE favorit_artikel (
  nomor_anggota  VARCHAR(20) NOT NULL,
  id_artikel     INT UNSIGNED NOT NULL,
  tanggal        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (nomor_anggota, id_artikel),
  KEY id_artikel (id_artikel),
  CONSTRAINT fk_far_anggota FOREIGN KEY (nomor_anggota) REFERENCES anggota (nomor_anggota) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_far_artikel FOREIGN KEY (id_artikel) REFERENCES artikel (id_artikel) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- 15. petugas ----------
-- Akun petugas koleksi untuk panel petugas.
CREATE TABLE petugas (
  id_petugas    TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email         VARCHAR(100) NOT NULL,
  nama_petugas  VARCHAR(100) NOT NULL,
  kata_sandi    VARCHAR(255) NOT NULL,
  PRIMARY KEY (id_petugas),
  UNIQUE KEY email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- =========================================================
-- DATA
-- =========================================================

-- genre (14 baris)
INSERT INTO genre (id_genre, nama_genre, slug, deskripsi) VALUES
  (1, 'Alternative Metal', 'alternative-metal', 'Metal yang menyerap unsur rock alternatif dan eksperimen bunyi.'),
  (2, 'Alternative Rock', 'alternative-rock', 'Rock di luar arus utama yang berkembang dari kancah independen.'),
  (3, 'Balada', 'balada', 'Lagu bertempo lambat yang menuturkan kisah atau perasaan.'),
  (4, 'Blues Rock', 'blues-rock', 'Rock yang berakar pada pola dan nuansa musik blues.'),
  (5, 'Folk', 'folk', 'Musik bertumpu pada gitar akustik dan lirik bercerita.'),
  (6, 'Grunge', 'grunge', 'Rock bergitar distorsi berat dari Seattle, populer di awal 1990-an.'),
  (7, 'Hard Rock', 'hard-rock', 'Rock dengan riff gitar keras dan ketukan drum yang tegas.'),
  (8, 'Hip Hop', 'hip-hop', 'Musik berbasis ritme dan rap yang lahir di Bronx, New York.'),
  (9, 'Nu Metal', 'nu-metal', 'Perpaduan riff metal dengan ritme dan vokal bergaya hip hop.'),
  (10, 'Pop', 'pop', 'Musik populer dengan struktur lagu yang ringkas dan melodi kuat.'),
  (11, 'Pop Rock', 'pop-rock', 'Rock dengan melodi pop yang mudah diingat.'),
  (12, 'Post-Grunge', 'post-grunge', 'Penerus grunge yang lebih melodis dan ramah radio.'),
  (13, 'Rock', 'rock', 'Musik berbasis gitar listrik, bas, dan drum.'),
  (14, 'Shoegaze', 'shoegaze', 'Gitar berlapis dan efek suara yang membentuk dinding bunyi.');

-- koleksi_musisi (10 baris)
INSERT INTO koleksi_musisi (id_koleksi, nomor_inventaris, slug, judul_koleksi, kategori_koleksi, jenis_musisi, genre_singkat, asal, tahun_mulai_aktif, keterangan_tahun, tahun_perolehan, anggota, anggota_catatan, biografi, foto, foto_kartu, kredit_foto, kredit_url) VALUES
  (1, 'MMI-MUS-001', 'creed', 'Creed', 'Musisi Internasional', 'Band', 'Post-Grunge', 'Tallahassee, Florida, AS', 1994, 'Dibentuk tahun 1994', 2026, 'Scott Stapp, Mark Tremonti, Brian Marshall, Scott Phillips', 'anggota pendiri', 'Creed adalah grup rock Amerika yang dibentuk di Tallahassee, Florida, pada tahun 1994. Formasi awalnya terdiri dari Scott Stapp (vokal), Mark Tremonti (gitar), Brian Marshall (bass), dan Scott Phillips (drum). Album debut My Own Prison (1997) membawa mereka ke radio rock, lalu Human Clay (1999) dan Weathered (2001) menjadikan Creed salah satu band post-grunge paling populer di akhir 1990-an dan awal 2000-an. Lagu seperti "With Arms Wide Open", "Higher", dan "One Last Breath" dikenal luas karena melodi yang besar dan lirik yang reflektif.', 'images/katalog-01.png', 'images/katalog-01.png', NULL, NULL),
  (2, 'MMI-MUS-002', 'pearl-jam', 'Pearl Jam', 'Musisi Internasional', 'Band', 'Grunge / Alt Rock', 'Seattle, Washington, AS', 1990, 'Dibentuk tahun 1990', 2026, 'Eddie Vedder, Jeff Ament, Stone Gossard, Mike McCready, Dave Krusen', 'anggota pendiri', 'Pearl Jam adalah grup rock Amerika yang dibentuk di Seattle, Washington, pada tahun 1990. Pendirinya adalah Eddie Vedder (vokal), Jeff Ament (bass), Stone Gossard (gitar), Mike McCready (gitar), dan Dave Krusen (drum). Album debut Ten (1991) memuat lagu "Alive", "Even Flow", dan "Jeremy", lalu menjadi salah satu album terpenting gelombang grunge Seattle. Pearl Jam dikenal lewat konser yang panjang dan sikap independen terhadap industri musik. Katalog rekaman mereka terus bertambah, termasuk album Gigaton (2020).', 'images/katalog-02.png', 'images/katalog-02.png', NULL, NULL),
  (3, 'MMI-MUS-003', 'deftones', 'Deftones', 'Musisi Internasional', 'Band', 'Alternative Metal', 'Sacramento, California, AS', 1988, 'Dibentuk tahun 1988', 2026, 'Chino Moreno, Stephen Carpenter, Abe Cunningham, Dominic Garcia', 'anggota pendiri', 'Deftones adalah grup musik metal alternatif Amerika yang dibentuk di Sacramento, California pada tahun 1988. Itu dibentuk oleh Chino Moreno (vokal, gitar ritme), Stephen Carpenter (gitar), Abe Cunningham (drum), dan Dominic Garcia (bass). Selama lima tahun pertama mereka, formasi band berubah beberapa kali, tetapi stabil pada tahun 1993 ketika Cunningham bergabung kembali setelah kepergiannya pada tahun 1990; saat ini, Chi Cheng adalah bassis. Lineup tetap stabil selama lima belas tahun, dengan pengecualian keyboardist dan turntablist Frank Delgado yang ditambahkan pada tahun 1999. Band ini dikenal sebagai salah satu grup paling eksperimental yang berasal dari scene metal alternatif.', 'images/detaildeftones.jpg', 'images/katalog-03.png', NULL, NULL),
  (4, 'MMI-MUS-004', 'nickelback', 'Nickelback', 'Musisi Internasional', 'Band', 'Post-Grunge', 'Hanna, Alberta, Kanada', 1995, 'Dibentuk tahun 1995', 2026, 'Chad Kroeger, Mike Kroeger, Ryan Peake, Brandon Kroeger', 'anggota pendiri', 'Nickelback adalah grup rock asal Kanada yang dibentuk di Hanna, Alberta, pada tahun 1995. Formasi awalnya terdiri dari Chad Kroeger (vokal, gitar), Mike Kroeger (bass), Ryan Peake (gitar), dan Brandon Kroeger (drum). Lagu "How You Remind Me" dari album Silver Side Up (2001) mencapai posisi pertama Billboard Hot 100 di Amerika Serikat. Album All the Right Reasons (2005) melanjutkan kesuksesan itu lewat "Photograph" dan "Rockstar". Nickelback menjadi salah satu nama yang paling dikenal dalam post-grunge dan hard rock 2000-an.', 'images/katalog-04.png', 'images/katalog-04.png', NULL, NULL),
  (5, 'MMI-MUS-005', 'asap-rocky', 'A$AP Rocky', 'Musisi Internasional', 'Musisi solo', 'Hip Hop', 'Harlem, New York, AS', 2007, 'Aktif sejak 2007', 2026, 'Rakim Athelaston Mayers (lahir 3 Oktober 1988)', 'nama lahir', 'A$AP Rocky adalah rapper, penulis lagu, dan produser asal Harlem, New York. Nama lahirnya Rakim Athelaston Mayers dan ia lahir pada 3 Oktober 1988. Ia dikenal sebagai bagian dari kolektif A$AP Mob. Mixtape Live. Love. A$AP (2011) menarik perhatian luas, lalu album studio pertamanya, Long. Live. A$AP (2013), langsung menempati posisi pertama Billboard 200. Album At. Long. Last. A$AP (2015) dan Testing (2018) memperlihatkan eksperimen bunyi yang memadukan hip hop dengan unsur rock psikedelik.', 'images/katalog-05.png', 'images/katalog-05.png', NULL, NULL),
  (6, 'MMI-MUS-006', 'koes-plus', 'Koes Plus', 'Musisi Indonesia', 'Band', 'Pop / Rock', 'Tuban, Jawa Timur', 1969, 'Dibentuk tahun 1969', 2026, 'Tonny Koeswoyo, Yon Koeswoyo, Yok Koeswoyo, Murry', 'formasi koes plus', 'Koes Plus adalah grup musik Indonesia yang berasal dari keluarga Koeswoyo di Tuban, Jawa Timur. Sebelumnya mereka dikenal sebagai Koes Bersaudara. Pada tahun 1969 Murry bergabung sebagai drummer menggantikan Nomo, sehingga nama grup berubah menjadi Koes Plus. Formasinya adalah Tonny Koeswoyo, Yon Koeswoyo, Yok Koeswoyo, dan Murry. Album Dheg Dheg Plas (1969) membuka perjalanan mereka, disusul belasan album bernomor volume sepanjang 1970-an. Lagu "Kolam Susu" (1973) masih dikenal lintas generasi.', 'https://commons.wikimedia.org/wiki/Special:FilePath/Koes_Bersaudara_(Jakarta_1958)_Majalah_AKTUIL_Edisi_11_Tahun_1968.png?width=640', 'https://commons.wikimedia.org/wiki/Special:FilePath/Koes_Bersaudara_(Jakarta_1958)_Majalah_AKTUIL_Edisi_11_Tahun_1968.png?width=640', 'Koes Bersaudara, 1958, cikal bakal Koes Plus', 'https://commons.wikimedia.org/wiki/File:Koes_Bersaudara_(Jakarta_1958)_Majalah_AKTUIL_Edisi_11_Tahun_1968.png'),
  (7, 'MMI-MUS-007', 'iwan-fals', 'Iwan Fals', 'Musisi Indonesia', 'Musisi solo', 'Folk / Balada', 'Jakarta', 1975, 'Aktif sejak 1975', 2026, 'Virgiawan Listanto (lahir 3 September 1961)', 'nama lahir', 'Iwan Fals adalah penyanyi dan penulis lagu Indonesia dengan nama lahir Virgiawan Listanto. Ia lahir di Jakarta pada 3 September 1961 dan aktif bermusik sejak 1975. Lagu-lagunya dikenal karena lirik yang dekat dengan kehidupan sehari-hari dan kritik sosial, misalnya "Guru Oemar Bakrie" dari album Sarjana Muda (1981). Selain berkarier solo, ia terlibat dalam proyek Swami dan Kantata Takwa. Album Ethiopia (1986), 1910 (1988), dan Mata Dewa (1989) termasuk karya pentingnya pada dekade 1980-an.', 'https://commons.wikimedia.org/wiki/Special:FilePath/Iwan_Fals_during_Performance.jpg?width=640', 'https://commons.wikimedia.org/wiki/Special:FilePath/Iwan_Fals_during_Performance.jpg?width=640', 'Iwan Fals saat tampil', 'https://commons.wikimedia.org/wiki/File:Iwan_Fals_during_Performance.jpg'),
  (8, 'MMI-MUS-008', 'slank', 'Slank', 'Musisi Indonesia', 'Band', 'Rock / Blues Rock', 'Gang Potlot, Jakarta', 1983, 'Dibentuk tahun 1983', 2026, 'Kaka, Bimbim, Pay, Bongky, Indra', 'formasi yang paling dikenal', 'Slank adalah grup rock Indonesia yang lahir pada tahun 1983 di Gang Potlot, Jakarta. Formasi yang paling dikenal terdiri dari Kaka (vokal), Bimbim (drum), Pay (gitar), Bongky (bass), dan Indra (keyboard). Album debut Suit-Suit...He-He (1990) disusul Kampungan (1991) yang memuat "Mawar Merah" dan "Terlalu Manis". Album Generasi Biru (1994) memuat "Kamu Harus Pulang" dan memperkuat kedekatan Slank dengan para penggemarnya. Musik mereka memadukan rock, blues, dan rock and roll dengan lirik yang lugas.', 'https://commons.wikimedia.org/wiki/Special:FilePath/Bim-Bim_Slank.JPG?width=640', 'https://commons.wikimedia.org/wiki/Special:FilePath/Bim-Bim_Slank.JPG?width=640', 'Bimbim, drummer dan pendiri Slank', 'https://commons.wikimedia.org/wiki/File:Bim-Bim_Slank.JPG'),
  (9, 'MMI-MUS-009', 'dewa-19', 'Dewa 19', 'Musisi Indonesia', 'Band', 'Pop Rock', 'Surabaya, Jawa Timur', 1986, 'Dibentuk tahun 1986', 2026, 'Ahmad Dhani, Erwin Prasetya, Wawan Juniarso, Andra', 'anggota pendiri', 'Dewa 19 adalah grup rock Indonesia yang dibentuk di Surabaya pada tahun 1986 oleh empat siswa SMAN 2 Surabaya: Ahmad Dhani (keyboard, vokal), Erwin Prasetya (bass), Wawan Juniarso (drum), dan Andra (gitar). Album pertama mereka, Dewa 19 (1992), melahirkan lagu "Kangen". Album Pandawa Lima (1997) memuat "Kirana", sedangkan Bintang Lima (2000) memuat "Separuh Nafas". Dewa 19 dikenal dengan aransemen pop rock yang megah dan lirik yang puitis.', 'https://commons.wikimedia.org/wiki/Special:FilePath/Dewa_19_montage.jpg?width=640', 'https://commons.wikimedia.org/wiki/Special:FilePath/Dewa_19_montage.jpg?width=640', 'Montase foto Dewa 19', 'https://commons.wikimedia.org/wiki/File:Dewa_19_montage.jpg'),
  (10, 'MMI-MUS-010', 'sheila-on-7', 'Sheila on 7', 'Musisi Indonesia', 'Band', 'Pop Rock', 'Yogyakarta', 1996, 'Dibentuk tahun 1996', 2026, 'Duta, Sakti, Eross Candra, Adam, Anton', 'anggota pendiri', 'Sheila on 7 adalah grup pop rock Indonesia yang dibentuk di Yogyakarta pada 6 Mei 1996. Formasi awalnya terdiri dari Duta (vokal), Sakti (gitar), Eross Candra (gitar), Adam (bass), dan Anton (drum). Album debut Sheila on 7 (1999) terjual lebih dari 1,3 juta kopi dan memuat lagu "Dan...". Album Kisah Klasik untuk Masa Depan (2000) memuat "Sephia", lalu 07 Des (2002) dan Pejantan Tangguh (2004) menambah deretan lagu yang akrab bagi pendengar musik Indonesia.', 'https://commons.wikimedia.org/wiki/Special:FilePath/Duta_Sheila_On_7,_2018.jpg?width=640', 'https://commons.wikimedia.org/wiki/Special:FilePath/Duta_Sheila_On_7,_2018.jpg?width=640', 'Duta, vokalis Sheila on 7, 2018', 'https://commons.wikimedia.org/wiki/File:Duta_Sheila_On_7,_2018.jpg');

-- koleksi_genre (22 baris)
INSERT INTO koleksi_genre (nomor_inventaris, id_genre, urutan) VALUES
  ('MMI-MUS-001', 12, 1),
  ('MMI-MUS-001', 7, 2),
  ('MMI-MUS-002', 6, 1),
  ('MMI-MUS-002', 2, 2),
  ('MMI-MUS-003', 1, 1),
  ('MMI-MUS-003', 9, 2),
  ('MMI-MUS-003', 14, 3),
  ('MMI-MUS-004', 12, 1),
  ('MMI-MUS-004', 7, 2),
  ('MMI-MUS-004', 11, 3),
  ('MMI-MUS-005', 8, 1),
  ('MMI-MUS-006', 10, 1),
  ('MMI-MUS-006', 13, 2),
  ('MMI-MUS-007', 5, 1),
  ('MMI-MUS-007', 3, 2),
  ('MMI-MUS-007', 10, 3),
  ('MMI-MUS-008', 13, 1),
  ('MMI-MUS-008', 4, 2),
  ('MMI-MUS-009', 11, 1),
  ('MMI-MUS-009', 13, 2),
  ('MMI-MUS-010', 11, 1),
  ('MMI-MUS-010', 2, 2);

-- karya (71 baris)
INSERT INTO karya (id_karya, slug, nomor_inventaris, judul, jenis, album, tahun, spotify_id, urutan, urutan_diskografi) VALUES
  (1, 'creed-my-own-prison', 'MMI-MUS-001', 'My Own Prison', 'Album', NULL, 1997, '50EmY7MXVsXoUEdwieYbud', 1, 1),
  (2, 'creed-human-clay', 'MMI-MUS-001', 'Human Clay', 'Album', NULL, 1999, '3Nyjm9NBEdiaiWr2BEaV46', 2, 2),
  (3, 'creed-higher', 'MMI-MUS-001', 'Higher', 'Lagu', 'Human Clay', 1999, '0BbCGuWsPBir4U28bqJZpP', 3, NULL),
  (4, 'creed-with-arms-wide-open', 'MMI-MUS-001', 'With Arms Wide Open', 'Lagu', 'Human Clay', 1999, '39bzo17GFEswXRSTucGIig', 4, NULL),
  (5, 'creed-weathered', 'MMI-MUS-001', 'Weathered', 'Album', NULL, 2001, '2ENlJXygQX6en4iziijet6', 5, 3),
  (6, 'creed-my-sacrifice', 'MMI-MUS-001', 'My Sacrifice', 'Lagu', 'Weathered', 2001, '2VSbEXqs6NbNiZSTcHlIDR', 6, NULL),
  (7, 'creed-one-last-breath', 'MMI-MUS-001', 'One Last Breath', 'Lagu', 'Weathered', 2001, '2YiILuKWjV80iUMNNJRNyQ', 7, NULL),
  (8, 'creed-full-circle', 'MMI-MUS-001', 'Full Circle', 'Album', NULL, 2009, '6WyTCA7lMWZOHy2xSQWq6e', 8, 4),
  (9, 'pearl-jam-ten', 'MMI-MUS-002', 'Ten', 'Album', NULL, 1991, '5B4PYA7wNN4WdEXdIJu58a', 1, 1),
  (10, 'pearl-jam-alive', 'MMI-MUS-002', 'Alive', 'Lagu', 'Ten', 1991, '6JUX0m9A4fdWgVDVpSsUIj', 2, NULL),
  (11, 'pearl-jam-even-flow', 'MMI-MUS-002', 'Even Flow', 'Lagu', 'Ten', 1991, '6WAerOuiLIApXmGhjMPA65', 3, NULL),
  (12, 'pearl-jam-black', 'MMI-MUS-002', 'Black', 'Lagu', 'Ten', 1991, '5Xak5fmy089t0FYmh3VJiY', 4, NULL),
  (13, 'pearl-jam-vs', 'MMI-MUS-002', 'Vs.', 'Album', NULL, 1993, '3BSOiAas8BpJOii3kCPyjV', 5, 2),
  (14, 'pearl-jam-daughter', 'MMI-MUS-002', 'Daughter', 'Lagu', 'Vs.', 1993, '1N6ufONdqo8Lltpq7F4tcz', 6, NULL),
  (15, 'pearl-jam-vitalogy', 'MMI-MUS-002', 'Vitalogy', 'Album', NULL, 1994, '5pd9B3KQWKshHw4lnsSLNy', 7, 3),
  (16, 'pearl-jam-gigaton', 'MMI-MUS-002', 'Gigaton', 'Album', NULL, 2020, '5bTixyz2GHx1YUqNUdzfut', 8, 4),
  (17, 'deftones-around-the-fur', 'MMI-MUS-003', 'Around the Fur', 'Album', NULL, 1997, '7o4UsmV37Sg5It2Eb7vHzu', 1, 2),
  (18, 'deftones-my-own-summer', 'MMI-MUS-003', 'My Own Summer (Shove It)', 'Lagu', 'Around the Fur', 1997, '4sBBgQ1T33FObW8CYDq8pS', 2, NULL),
  (19, 'deftones-mascara', 'MMI-MUS-003', 'Mascara', 'Lagu', 'Around the Fur', 1997, '4cLdpErILMO8Db8pQVAVcZ', 3, NULL),
  (20, 'deftones-white-pony', 'MMI-MUS-003', 'White Pony', 'Album', NULL, 2000, '5LEXck3kfixFaA3CqVE7bC', 4, 1),
  (21, 'deftones-change', 'MMI-MUS-003', 'Change (In the House of Flies)', 'Lagu', 'White Pony', 2000, '51c94ac31swyDQj9B3Lzs3', 5, NULL),
  (22, 'deftones-diamond-eyes', 'MMI-MUS-003', 'Diamond Eyes', 'Album', NULL, 2010, '1GjjBpY2iDwSQs5bykQI5e', 6, 3),
  (23, 'deftones-diamond-eyes-lagu', 'MMI-MUS-003', 'Diamond Eyes', 'Lagu', 'Diamond Eyes', 2010, '0N6VXzkdINUzVhD45407UF', 7, NULL),
  (24, 'deftones-ohms', 'MMI-MUS-003', 'Ohms', 'Album', NULL, 2020, '0VEFy5MsBiq0u2lWL0OwOd', 8, 4),
  (25, 'nickelback-silver-side-up', 'MMI-MUS-004', 'Silver Side Up', 'Album', NULL, 2001, '5fKL7vMTXvhR9tov8Kqt3u', 1, 1),
  (26, 'nickelback-how-you-remind-me', 'MMI-MUS-004', 'How You Remind Me', 'Lagu', 'Silver Side Up', 2001, '6FKLNhZqjY5D0dw4wc6lUn', 2, NULL),
  (27, 'nickelback-the-long-road', 'MMI-MUS-004', 'The Long Road', 'Album', NULL, 2003, '4fygErqiNgFUic5hU42Z3E', 3, 2),
  (28, 'nickelback-someday', 'MMI-MUS-004', 'Someday', 'Lagu', 'The Long Road', 2003, '6DUgwRqUbCbor7XGt3KzE2', 4, NULL),
  (29, 'nickelback-all-the-right-reasons', 'MMI-MUS-004', 'All the Right Reasons', 'Album', NULL, 2005, '3eZd2XbhLyPcgbgcsLTZh3', 5, 3),
  (30, 'nickelback-photograph', 'MMI-MUS-004', 'Photograph', 'Lagu', 'All the Right Reasons', 2005, '4jTZUmGUChTc3QE0z6CG9B', 6, NULL),
  (31, 'nickelback-rockstar', 'MMI-MUS-004', 'Rockstar', 'Lagu', 'All the Right Reasons', 2005, '33xBFQeopiF9HDknJj1WFL', 7, NULL),
  (32, 'nickelback-dark-horse', 'MMI-MUS-004', 'Dark Horse', 'Album', NULL, 2008, '0GQ9AZBJSj109gmSdSrviC', 8, 4),
  (33, 'asap-live-love-asap', 'MMI-MUS-005', 'Live. Love. A$AP', 'Mixtape', NULL, 2011, '4l6EPpP9hjQrLb8qNB9eC5', 1, 1),
  (34, 'asap-long-live-asap', 'MMI-MUS-005', 'Long. Live. A$AP', 'Album', NULL, 2013, '3JOwVvS1RUY8SKPZy7Bu7K', 2, 2),
  (35, 'asap-goldie', 'MMI-MUS-005', 'Goldie', 'Lagu', 'Long. Live. A$AP', 2013, '3VpdIi5XK2m8AaCXSVW320', 3, NULL),
  (36, 'asap-at-long-last-asap', 'MMI-MUS-005', 'At. Long. Last. A$AP', 'Album', NULL, 2015, '3arNdjotCvtiiLFfjKngMc', 4, 3),
  (37, 'asap-lsd', 'MMI-MUS-005', 'L$D', 'Lagu', 'At. Long. Last. A$AP', 2015, '2kpOQDPeV6kFGJky9FNV7Q', 5, NULL),
  (38, 'asap-testing', 'MMI-MUS-005', 'Testing', 'Album', NULL, 2018, '3MATDdrpHmQCmuOcozZjDa', 6, 4),
  (39, 'asap-praise-the-lord', 'MMI-MUS-005', 'Praise the Lord (Da Shine)', 'Lagu', 'Testing', 2018, '7ycWLEP1GsNjVvcjawXz3z', 7, NULL),
  (40, 'koes-dheg-dheg-plas', 'MMI-MUS-006', 'Dheg Dheg Plas', 'Album', NULL, 1969, '2bt6x4pQQS2fFvLjs5o41o', 1, 1),
  (41, 'koes-volume-2', 'MMI-MUS-006', 'Koes Plus Volume 2', 'Album', NULL, 1970, NULL, 2, 2),
  (42, 'koes-volume-4', 'MMI-MUS-006', 'Koes Plus Volume 4: Bunga di Tepi Jalan', 'Album', NULL, 1972, '5bXRIddbTGckJ3TcarYTMH', 3, 3),
  (43, 'koes-bunga-di-tepi-jalan', 'MMI-MUS-006', 'Bunga di Tepi Jalan', 'Lagu', 'Koes Plus Volume 4: Bunga di Tepi Jalan', 1972, '7kzaONTTVlx8K1Zt8ZJtq4', 4, NULL),
  (44, 'koes-volume-8', 'MMI-MUS-006', 'Koes Plus Volume 8', 'Album', NULL, 1973, '2BypnXC4Lp3z4h90xos2bX', 5, 4),
  (45, 'koes-kolam-susu', 'MMI-MUS-006', 'Kolam Susu', 'Lagu', 'Single', 1973, '0LXQYgZEAVHqFw2EBOmVJm', 6, NULL),
  (46, 'iwan-sarjana-muda', 'MMI-MUS-007', 'Sarjana Muda', 'Album', NULL, 1981, '4dwAqXUxBon4hhWrQIVg9v', 1, 1),
  (47, 'iwan-guru-oemar-bakrie', 'MMI-MUS-007', 'Guru Oemar Bakrie', 'Lagu', 'Sarjana Muda', 1981, '17LDXevtzP0vMFk2QEr4a4', 2, NULL),
  (48, 'iwan-sarjana-muda-lagu', 'MMI-MUS-007', 'Sarjana Muda', 'Lagu', 'Sarjana Muda', 1981, '1DaPgzltXo20T2AR5t0tpo', 3, NULL),
  (49, 'iwan-ethiopia', 'MMI-MUS-007', 'Ethiopia', 'Album', NULL, 1986, '5DbmzbxD6UtasX9HP3prdZ', 4, 2),
  (50, 'iwan-1910', 'MMI-MUS-007', '1910', 'Album', NULL, 1988, '0Op6WFbEPJSARmFMhHBShg', 5, 3),
  (51, 'iwan-mata-dewa', 'MMI-MUS-007', 'Mata Dewa', 'Album', NULL, 1989, NULL, 6, 4),
  (52, 'slank-suit-suit', 'MMI-MUS-008', 'Suit-Suit...He-He', 'Album', NULL, 1990, '4RKBbxwB7Qns1ioV2vXU22', 1, 1),
  (53, 'slank-kampungan', 'MMI-MUS-008', 'Kampungan', 'Album', NULL, 1991, '3YHW7wiCcVAScnPcqCfrYv', 2, 2),
  (54, 'slank-mawar-merah', 'MMI-MUS-008', 'Mawar Merah', 'Lagu', 'Kampungan', 1991, '7suq0FFag5QEiQnyihDAhu', 3, NULL),
  (55, 'slank-terlalu-manis', 'MMI-MUS-008', 'Terlalu Manis', 'Lagu', 'Kampungan', 1991, '0gooEh4mOf97A81I9UyMq6', 4, NULL),
  (56, 'slank-piss', 'MMI-MUS-008', 'Piss', 'Album', NULL, 1993, '3vBPaSx02OmbglcNB9hQGY', 5, 3),
  (57, 'slank-generasi-biru', 'MMI-MUS-008', 'Generasi Biru', 'Album', NULL, 1994, '6bV1ccdNIdHtQdhMsa0bxL', 6, 4),
  (58, 'slank-kamu-harus-pulang', 'MMI-MUS-008', 'Kamu Harus Pulang', 'Lagu', 'Generasi Biru', 1994, '1mj8Bd8pX0HYjBVaCmfi5H', 7, NULL),
  (59, 'dewa-19-album', 'MMI-MUS-009', 'Dewa 19', 'Album', NULL, 1992, '4Pcz4fmsSgomu0FdbZBT2n', 1, 1),
  (60, 'dewa-kangen', 'MMI-MUS-009', 'Kangen', 'Lagu', 'Dewa 19', 1992, '5LqanqJSmZwbwPtIi2RwTb', 2, NULL),
  (61, 'dewa-format-masa-depan', 'MMI-MUS-009', 'Format Masa Depan', 'Album', NULL, 1994, '4eEU7HKuOnfbovQM9mISBy', 3, 2),
  (62, 'dewa-pandawa-lima', 'MMI-MUS-009', 'Pandawa Lima', 'Album', NULL, 1997, '1aYiNBH11asv0vNU653O44', 4, 3),
  (63, 'dewa-kirana', 'MMI-MUS-009', 'Kirana', 'Lagu', 'Pandawa Lima', 1997, '0TGdH3oXfkEhEZEx3OjQS9', 5, NULL),
  (64, 'dewa-bintang-lima', 'MMI-MUS-009', 'Bintang Lima', 'Album', NULL, 2000, '3LRdN6TlxSk6DJqpSWwdFQ', 6, 4),
  (65, 'dewa-separuh-nafas', 'MMI-MUS-009', 'Separuh Nafas', 'Lagu', 'Bintang Lima', 2000, '7cEiPsmPbdwcYxHAYqtW5v', 7, NULL),
  (66, 'so7-sheila-on-7', 'MMI-MUS-010', 'Sheila on 7', 'Album', NULL, 1999, '1hrJXgaVEGovpLl9dFdqz7', 1, 1),
  (67, 'so7-dan', 'MMI-MUS-010', 'Dan...', 'Lagu', 'Sheila on 7', 1999, '3wXYeQ7i8YkjE9CFrqr2P1', 2, NULL),
  (68, 'so7-kisah-klasik', 'MMI-MUS-010', 'Kisah Klasik untuk Masa Depan', 'Album', NULL, 2000, '4bPUtZdWsvU1eTPmJFuvwm', 3, 2),
  (69, 'so7-sephia', 'MMI-MUS-010', 'Sephia', 'Lagu', 'Kisah Klasik untuk Masa Depan', 2000, '5thgHGul9rRRbvoVEkwqsB', 4, NULL),
  (70, 'so7-07-des', 'MMI-MUS-010', '07 Des', 'Album', NULL, 2002, '59MdGM9vovHOEqp40fpthI', 5, 3),
  (71, 'so7-pejantan-tangguh', 'MMI-MUS-010', 'Pejantan Tangguh', 'Album', NULL, 2004, '5XDIG1UnNJ4jLVwsCFbc7l', 6, 4);

-- konser (6 baris)
INSERT INTO konser (kode_konser, judul, tanggal, jam, tempat, deskripsi, harga_reguler, harga_vip, gambar) VALUES
  ('sheila-on-7', 'Sheila on 7: Malam Kisah Klasik', '2026-12-12', '19:30:00', 'Auditorium Museum Musik Indonesia', 'Sheila on 7 membawakan lagu dari album Sheila on 7 (1999) dan Kisah Klasik untuk Masa Depan (2000).', 350000, 750000, 'https://commons.wikimedia.org/wiki/Special:FilePath/Duta_Sheila_On_7,_2018.jpg?width=640'),
  ('dewa-19', 'Dewa 19: Malam Pandawa Lima', '2027-01-09', '19:30:00', 'Auditorium Museum Musik Indonesia', 'Dewa 19 menghadirkan kembali lagu dari Pandawa Lima (1997) dan Bintang Lima (2000).', 400000, 900000, 'https://commons.wikimedia.org/wiki/Special:FilePath/Dewa_19_montage.jpg?width=640'),
  ('slank', 'Slank: Generasi Biru Live', '2027-01-30', '20:00:00', 'Auditorium Museum Musik Indonesia', 'Slank memainkan lagu dari Kampungan (1991) dan Generasi Biru (1994).', 300000, 650000, 'https://commons.wikimedia.org/wiki/Special:FilePath/Bim-Bim_Slank.JPG?width=640'),
  ('iwan-fals', 'Iwan Fals: Panggung Akustik', '2027-02-20', '19:30:00', 'Auditorium Museum Musik Indonesia', 'Pertunjukan akustik dengan lagu dari Sarjana Muda (1981) sampai Mata Dewa (1989).', 300000, 600000, 'https://commons.wikimedia.org/wiki/Special:FilePath/Iwan_Fals_during_Performance.jpg?width=640'),
  ('tribut-koes-plus', 'Malam Tribut Koes Plus', '2027-03-06', '19:00:00', 'Auditorium Museum Musik Indonesia', 'Musisi tamu membawakan lagu Koes Plus, termasuk "Kolam Susu" dan "Bunga di Tepi Jalan".', 150000, 300000, 'https://commons.wikimedia.org/wiki/Special:FilePath/Koes_Bersaudara_(Jakarta_1958)_Majalah_AKTUIL_Edisi_11_Tahun_1968.png?width=640'),
  ('tribut-post-grunge', 'Malam Tribut Post-Grunge', '2027-03-27', '19:30:00', 'Auditorium Museum Musik Indonesia', 'Band tribut membawakan lagu Creed dan Nickelback dari era post-grunge.', 150000, 300000, 'images/mainpicture.png');

-- konser_koleksi (7 baris)
INSERT INTO konser_koleksi (kode_konser, nomor_inventaris) VALUES
  ('sheila-on-7', 'MMI-MUS-010'),
  ('dewa-19', 'MMI-MUS-009'),
  ('slank', 'MMI-MUS-008'),
  ('iwan-fals', 'MMI-MUS-007'),
  ('tribut-koes-plus', 'MMI-MUS-006'),
  ('tribut-post-grunge', 'MMI-MUS-001'),
  ('tribut-post-grunge', 'MMI-MUS-004');

-- artikel (6 baris)
INSERT INTO artikel (id_artikel, nomor_artikel, slug, judul, topik, menit_baca, ringkasan, isi, poin, tanggal_terbit) VALUES
  (1, 'MMI-ART-001', 'grunge-seattle', 'Mengenal Grunge: Suara Seattle di Awal 1990-an', 'Genre musik', 3, 'Grunge lahir dari kancah musik Seattle dan menjadi salah satu gelombang rock paling berpengaruh di awal 1990-an.', 'Grunge adalah gaya rock yang berkembang di kawasan Seattle, Washington, sejak pertengahan 1980-an. Bunyinya memadukan distorsi gitar yang berat dari punk dan heavy metal dengan lirik yang muram dan personal.

Label independen Sub Pop dari Seattle berperan besar memperkenalkan band-band setempat. Pada 1991, album Nevermind dari Nirvana dan Ten dari Pearl Jam membawa grunge ke arus utama dan ke radio di banyak negara.

Pearl Jam dibentuk di Seattle pada 1990. Album Ten memuat lagu "Alive", "Even Flow", dan "Black" yang hingga kini sering dijadikan contoh bunyi grunge. Band ini juga dikenal karena memilih jalan yang lebih independen terhadap industri musik.

Selain gitar yang tebal, grunge juga dikenali dari penampilan para musisinya yang sederhana, misalnya kemeja flanel dan celana jin. Gaya ini ikut memengaruhi mode anak muda pada masanya.', 'Grunge berkembang di Seattle sejak pertengahan 1980-an.
Album Nevermind (Nirvana) dan Ten (Pearl Jam) membawa grunge ke arus utama pada 1991.
Cirinya gitar berdistorsi berat dan lirik yang personal.', '2026-10-01'),
  (2, 'MMI-ART-002', 'post-grunge', 'Post-Grunge: Rock Radio di Akhir 1990-an', 'Genre musik', 3, 'Setelah gelombang grunge, muncul band yang mempertahankan gitar berat dengan melodi yang lebih mudah diterima radio.', 'Post-grunge adalah sebutan untuk band rock yang muncul pada pertengahan hingga akhir 1990-an dan meneruskan bunyi gitar berat ala grunge. Bedanya, lagu post-grunge biasanya lebih melodis dan dibuat ramah untuk diputar di radio.

Creed dari Tallahassee, Florida, menjadi salah satu contoh paling populer. Album Human Clay (1999) memuat "Higher" dan "With Arms Wide Open", sedangkan Weathered (2001) memuat "My Sacrifice" dan "One Last Breath".

Nickelback dari Hanna, Alberta, Kanada, meraih sukses besar lewat "How You Remind Me" dari album Silver Side Up (2001). Lagu ini mencapai posisi pertama tangga lagu Billboard Hot 100 di Amerika Serikat.

Lagu post-grunge biasanya memakai struktur bait dan reff yang jelas, vokal yang kuat, serta produksi yang bersih. Gaya ini banyak terdengar di radio rock pada awal 2000-an.', 'Post-grunge muncul pada pertengahan hingga akhir 1990-an.
Creed dan Nickelback menjadi contoh yang paling dikenal.
"How You Remind Me" mencapai posisi pertama Billboard Hot 100.', '2026-10-02'),
  (3, 'MMI-ART-003', 'nu-metal', 'Alternative Metal, Nu Metal, dan Jalan Deftones', 'Genre musik', 3, 'Deftones berangkat dari kancah nu metal akhir 1990-an, lalu mengembangkan bunyi yang lebih atmosferik.', 'Alternative metal adalah gaya metal yang menyerap unsur rock alternatif, misalnya struktur lagu yang tidak biasa dan bunyi yang lebih eksperimental. Pada akhir 1990-an muncul nu metal, yang memadukan riff metal yang berat dengan unsur hip hop seperti ritme yang menghentak dan vokal rap.

Deftones dibentuk di Sacramento, California, pada 1988. Album Around the Fur (1997) memuat "My Own Summer (Shove It)" dan "Mascara", dan sering dikaitkan dengan masa awal nu metal.

Album White Pony (2000) memperlihatkan arah baru yang lebih atmosferik. Lagu "Elite" dari album ini memenangi Grammy untuk kategori Best Metal Performance pada 2001.

Gitar yang berlapis dan vokal Chino Moreno yang bergeser dari bisikan ke teriakan membuat Deftones sering dibandingkan dengan musik shoegaze. Pengaruh itu terdengar lagi di Diamond Eyes (2010) dan Ohms (2020).', 'Nu metal memadukan riff metal dengan unsur hip hop.
Deftones dibentuk di Sacramento pada 1988.
Lagu "Elite" memenangi Grammy Best Metal Performance pada 2001.', '2026-10-03'),
  (4, 'MMI-ART-004', 'hip-hop', 'Hip Hop: Dari Pesta Bronx ke Panggung Dunia', 'Genre musik', 3, 'Hip hop lahir dari pesta lingkungan di Bronx pada 1970-an dan kini menjadi salah satu genre terbesar di dunia.', 'Hip hop lahir di Bronx, New York, pada 1970-an. Salah satu tonggak yang sering disebut adalah pesta yang digelar DJ Kool Herc pada Agustus 1973, ketika ia memutar bagian instrumental lagu secara berulang agar penari bisa terus bergerak.

Budaya hip hop umumnya dijelaskan lewat empat unsur: DJ, MC atau rap, breakdance, dan grafiti. Dari pesta lingkungan, hip hop berkembang menjadi industri musik global.

A$AP Rocky lahir di Harlem, New York, pada 1988 dan dikenal sebagai bagian dari kolektif A$AP Mob. Album studio pertamanya, Long. Live. A$AP (2013), langsung menempati posisi pertama tangga album Billboard 200.

Karya A$AP Rocky memperlihatkan bagaimana hip hop terus menyerap gaya lain. Album At. Long. Last. A$AP (2015) memasukkan unsur rock psikedelik, sedangkan Testing (2018) bermain dengan bunyi yang lebih eksperimental.', 'Hip hop lahir di Bronx, New York, pada 1970-an.
Empat unsurnya: DJ, MC atau rap, breakdance, dan grafiti.
Long. Live. A$AP (2013) menempati posisi pertama Billboard 200.', '2026-10-04'),
  (5, 'MMI-ART-005', 'musik-indonesia', 'Rock dan Pop Indonesia dari Masa ke Masa', 'Musik Indonesia', 4, 'Dari Koes Plus hingga Sheila on 7, lima nama ini menandai perjalanan rock dan pop Indonesia selama empat dekade.', 'Koes Bersaudara, keluarga musisi asal Tuban, Jawa Timur, menjadi salah satu pelopor musik pop dan rock Indonesia. Pada 1965 mereka sempat ditahan karena memainkan lagu-lagu The Beatles, musik yang saat itu dianggap tidak sejalan dengan kebijakan pemerintah. Setelah Murry bergabung pada 1969, grup ini dikenal sebagai Koes Plus.

Pada 1980-an, Iwan Fals menulis lagu tentang kehidupan sehari-hari dan ketidakadilan sosial. Lagu "Guru Oemar Bakrie" dari album Sarjana Muda (1981) menjadi contoh lirik yang dekat dengan pengalaman masyarakat.

Slank lahir di Gang Potlot, Jakarta, pada 1983, sedangkan Dewa 19 dibentuk oleh empat siswa SMAN 2 Surabaya pada 1986. Keduanya menjadi nama besar rock Indonesia pada 1990-an.

Sheila on 7 dari Yogyakarta, yang dibentuk pada 1996, menutup dekade itu dengan album debut yang terjual lebih dari 1,3 juta kopi. Lagu seperti "Dan..." dan "Sephia" masih dikenal luas hingga sekarang.', 'Koes Bersaudara sempat ditahan pada 1965 karena memainkan lagu bergaya The Beatles.
Iwan Fals dikenal lewat lagu bertema kritik sosial.
Album debut Sheila on 7 (1999) terjual lebih dari 1,3 juta kopi.', '2026-10-05'),
  (6, 'MMI-ART-006', 'format-rekaman', 'Dari Piringan Hitam ke Streaming', 'Sejarah rekaman', 3, 'Cara orang mendengarkan musik berubah dari piringan hitam, kaset, dan CD hingga layanan streaming.', 'Piringan hitam berformat long play (LP) diperkenalkan Columbia Records pada 1948. Satu sisi LP 12 inci yang diputar pada kecepatan 33⅓ putaran per menit dapat memuat sekitar 20 menit musik, sehingga satu album bisa disimpan dalam satu piringan.

Pada 1963 Philips memperkenalkan kaset kompak. Ukurannya kecil dan mudah dibawa, sehingga musik bisa didengarkan di mobil atau lewat pemutar portabel. Di Indonesia, kaset menjadi media utama peredaran album selama beberapa dekade.

Cakram padat (CD) mulai dijual pada 1982 dan menawarkan suara digital tanpa desis pita. Memasuki 2000-an, berkas digital seperti MP3 dan toko musik daring, termasuk iTunes Store yang dibuka pada 2003, mengubah cara orang membeli lagu.

Layanan streaming seperti Spotify, yang diluncurkan pada 2008, memungkinkan pendengar mengakses jutaan lagu dengan berlangganan. Meski begitu, piringan hitam kembali diminati kolektor karena sampul berukuran besar dan pengalaman mendengarkan yang khas.', 'Piringan hitam LP diperkenalkan Columbia Records pada 1948.
Kaset kompak diperkenalkan Philips pada 1963, CD mulai dijual pada 1982.
iTunes Store dibuka pada 2003 dan Spotify diluncurkan pada 2008.', '2026-10-06');

-- artikel_koleksi (10 baris)
INSERT INTO artikel_koleksi (id_artikel, nomor_inventaris) VALUES
  (1, 'MMI-MUS-002'),
  (2, 'MMI-MUS-001'),
  (2, 'MMI-MUS-004'),
  (3, 'MMI-MUS-003'),
  (4, 'MMI-MUS-005'),
  (5, 'MMI-MUS-006'),
  (5, 'MMI-MUS-007'),
  (5, 'MMI-MUS-008'),
  (5, 'MMI-MUS-009'),
  (5, 'MMI-MUS-010');

-- artikel_genre (11 baris)
INSERT INTO artikel_genre (id_artikel, id_genre) VALUES
  (1, 6),
  (1, 2),
  (2, 12),
  (2, 7),
  (3, 1),
  (3, 9),
  (3, 14),
  (4, 8),
  (5, 13),
  (5, 10),
  (5, 11);

-- anggota (3 baris)
INSERT INTO anggota (nomor_anggota, nama, email, kata_sandi, tanggal_daftar) VALUES
  ('MMI-2026-0001', 'Rina Pratiwi', 'rina@contoh.id', '$2y$10$3XsCTCEpem0R1xPRStesuuGShabN.58WaGNMT.p.qW31H9iMQydxC', '2026-09-02 10:15:00'),
  ('MMI-2026-0002', 'Bagus Prasetyo', 'bagus@contoh.id', '$2y$10$3XsCTCEpem0R1xPRStesuuGShabN.58WaGNMT.p.qW31H9iMQydxC', '2026-09-18 14:40:00'),
  ('MMI-2026-0003', 'Sari Wulandari', 'sari@contoh.id', '$2y$10$3XsCTCEpem0R1xPRStesuuGShabN.58WaGNMT.p.qW31H9iMQydxC', '2026-10-05 09:05:00');

-- pesanan (1 baris)
INSERT INTO pesanan (kode_pesanan, kode_konser, nomor_anggota, nama_pemesan, email_pemesan, telepon_pemesan, jenis_tiket, jumlah_tiket, harga_satuan, potongan_persen, metode_bayar, tanggal_pesan) VALUES
  ('MMI-261110-093015', 'tribut-post-grunge', 'MMI-2026-0001', 'Rina Pratiwi', 'rina@contoh.id', '081234567890', 'vip', 2, 300000, 10, 'qris', '2026-11-10 09:30:15');

-- favorit_koleksi (1 baris)
INSERT INTO favorit_koleksi (nomor_anggota, nomor_inventaris, tanggal) VALUES
  ('MMI-2026-0001', 'MMI-MUS-003', '2026-11-20 20:10:00');

-- favorit_karya (1 baris)
INSERT INTO favorit_karya (nomor_anggota, id_karya, tanggal) VALUES
  ('MMI-2026-0001', 19, '2026-11-20 20:12:00');

-- favorit_artikel (1 baris)
INSERT INTO favorit_artikel (nomor_anggota, id_artikel, tanggal) VALUES
  ('MMI-2026-0001', 4, '2026-11-21 08:30:00');

-- petugas (1 baris)
INSERT INTO petugas (id_petugas, email, nama_petugas, kata_sandi) VALUES
  (1, 'petugas@museummusik.id', 'Petugas Koleksi', '$2y$10$JReWkih5NYXt590vF0yGGezrMzvKCQC6nV95O83QkpS0gmTQTf4sy');
