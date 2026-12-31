
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `favorit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `favorit` (
  `user_id` bigint(20) unsigned NOT NULL,
  `menu_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`user_id`,`menu_id`),
  KEY `favorit_menu_id_foreign` (`menu_id`),
  CONSTRAINT `favorit_menu_id_foreign` FOREIGN KEY (`menu_id`) REFERENCES `menu` (`id`) ON DELETE CASCADE,
  CONSTRAINT `favorit_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `favorit` DISABLE KEYS */;
/*!40000 ALTER TABLE `favorit` ENABLE KEYS */;
DROP TABLE IF EXISTS `kios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kios` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `nama` varchar(60) NOT NULL,
  `kode` varchar(2) NOT NULL,
  `deskripsi` varchar(150) DEFAULT NULL,
  `lokasi` varchar(80) DEFAULT NULL,
  `warna` varchar(10) NOT NULL DEFAULT 'biru',
  `qris` varchar(255) DEFAULT NULL,
  `buka` tinyint(1) NOT NULL DEFAULT 1,
  `ikut_jadwal` tinyint(1) NOT NULL DEFAULT 0,
  `menit_masak` smallint(5) unsigned NOT NULL DEFAULT 10,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kios_user_id_unique` (`user_id`),
  UNIQUE KEY `kios_kode_unique` (`kode`),
  CONSTRAINT `kios_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `kios` DISABLE KEYS */;
/*!40000 ALTER TABLE `kios` ENABLE KEYS */;
DROP TABLE IF EXISTS `kios_jadwal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kios_jadwal` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `kios_id` bigint(20) unsigned NOT NULL,
  `hari` tinyint(3) unsigned NOT NULL,
  `buka` time NOT NULL,
  `tutup` time NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kios_jadwal_kios_id_hari_unique` (`kios_id`,`hari`),
  CONSTRAINT `kios_jadwal_kios_id_foreign` FOREIGN KEY (`kios_id`) REFERENCES `kios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `kios_jadwal` DISABLE KEYS */;
/*!40000 ALTER TABLE `kios_jadwal` ENABLE KEYS */;
DROP TABLE IF EXISTS `menu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `menu` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `kios_id` bigint(20) unsigned NOT NULL,
  `nama` varchar(80) NOT NULL,
  `kategori` enum('makanan','minuman','camilan') NOT NULL,
  `harga` int(10) unsigned NOT NULL,
  `deskripsi` varchar(150) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `tersedia` tinyint(1) NOT NULL DEFAULT 1,
  `stok` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `menu_kios_id_foreign` (`kios_id`),
  CONSTRAINT `menu_kios_id_foreign` FOREIGN KEY (`kios_id`) REFERENCES `kios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `menu` DISABLE KEYS */;
/*!40000 ALTER TABLE `menu` ENABLE KEYS */;
DROP TABLE IF EXISTS `menu_grup`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `menu_grup` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `menu_id` bigint(20) unsigned NOT NULL,
  `nama` varchar(40) NOT NULL,
  `jenis` enum('satu','banyak') NOT NULL,
  PRIMARY KEY (`id`),
  KEY `menu_grup_menu_id_foreign` (`menu_id`),
  CONSTRAINT `menu_grup_menu_id_foreign` FOREIGN KEY (`menu_id`) REFERENCES `menu` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `menu_grup` DISABLE KEYS */;
/*!40000 ALTER TABLE `menu_grup` ENABLE KEYS */;
DROP TABLE IF EXISTS `menu_pilihan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `menu_pilihan` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `grup_id` bigint(20) unsigned NOT NULL,
  `nama` varchar(40) NOT NULL,
  `harga` int(10) unsigned NOT NULL DEFAULT 0,
  `tersedia` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `menu_pilihan_grup_id_foreign` (`grup_id`),
  CONSTRAINT `menu_pilihan_grup_id_foreign` FOREIGN KEY (`grup_id`) REFERENCES `menu_grup` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `menu_pilihan` DISABLE KEYS */;
/*!40000 ALTER TABLE `menu_pilihan` ENABLE KEYS */;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES
(1,'2019_12_14_000001_create_personal_access_tokens_table',1),
(2,'2026_12_31_000001_buat_tabel_kantin',1),
(3,'2027_01_01_000001_tambah_pembayaran_otomatis',1),
(4,'2027_01_02_000001_lengkapi_fitur_kantin',1),
(5,'2027_01_03_000001_tambah_ulasan_promo_favorit',1),
(6,'2027_01_04_000000_ganti_gambar_contoh',1),
(7,'2027_01_05_000001_perbaiki_batal_dan_stok',2),
(8,'2027_01_06_000001_tambah_akun_nonaktif',3);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
DROP TABLE IF EXISTS `permintaan_sandi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `permintaan_sandi` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permintaan_sandi_user_id_unique` (`user_id`),
  CONSTRAINT `permintaan_sandi_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `permintaan_sandi` DISABLE KEYS */;
/*!40000 ALTER TABLE `permintaan_sandi` ENABLE KEYS */;
DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `personal_access_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `personal_access_tokens` ENABLE KEYS */;
DROP TABLE IF EXISTS `pesanan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pesanan` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `kios_id` bigint(20) unsigned NOT NULL,
  `tanggal` date NOT NULL,
  `nomor` int(10) unsigned NOT NULL,
  `status` enum('menunggu','diproses','siap','selesai','batal') NOT NULL DEFAULT 'menunggu',
  `metode` enum('tunai','qris') NOT NULL,
  `otomatis` tinyint(1) NOT NULL DEFAULT 0,
  `midtrans_id` varchar(60) DEFAULT NULL,
  `midtrans_qr` varchar(255) DEFAULT NULL,
  `status_bayar` enum('belum','diperiksa','lunas') NOT NULL DEFAULT 'belum',
  `bukti_bayar` varchar(255) DEFAULT NULL,
  `sidik_bukti` char(64) DEFAULT NULL,
  `total` int(10) unsigned NOT NULL,
  `catatan` varchar(200) DEFAULT NULL,
  `alasan_batal` varchar(150) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `siap_pada` timestamp NULL DEFAULT NULL,
  `tidak_diambil` tinyint(1) NOT NULL DEFAULT 0,
  `pengembalian` enum('perlu','selesai') DEFAULT NULL,
  `cara_pengembalian` enum('tunai','transfer','tidak_masuk') DEFAULT NULL,
  `catatan_pengembalian` varchar(150) DEFAULT NULL,
  `dikembalikan_pada` timestamp NULL DEFAULT NULL,
  `promo_id` bigint(20) unsigned DEFAULT NULL,
  `promo_kode` varchar(15) DEFAULT NULL,
  `subtotal` int(10) unsigned NOT NULL DEFAULT 0,
  `diskon` int(10) unsigned NOT NULL DEFAULT 0,
  `diproses_pada` timestamp NULL DEFAULT NULL,
  `selesai_pada` timestamp NULL DEFAULT NULL,
  `dibatalkan_pada` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pesanan_kios_id_tanggal_nomor_unique` (`kios_id`,`tanggal`,`nomor`),
  UNIQUE KEY `pesanan_midtrans_id_unique` (`midtrans_id`),
  KEY `pesanan_user_id_foreign` (`user_id`),
  KEY `pesanan_kios_id_status_index` (`kios_id`,`status`),
  KEY `pesanan_sidik_bukti_index` (`sidik_bukti`),
  KEY `pesanan_pengembalian_index` (`pengembalian`),
  KEY `pesanan_promo_id_foreign` (`promo_id`),
  CONSTRAINT `pesanan_kios_id_foreign` FOREIGN KEY (`kios_id`) REFERENCES `kios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pesanan_promo_id_foreign` FOREIGN KEY (`promo_id`) REFERENCES `promo` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pesanan_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `pesanan` DISABLE KEYS */;
/*!40000 ALTER TABLE `pesanan` ENABLE KEYS */;
DROP TABLE IF EXISTS `pesanan_item`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pesanan_item` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `pesanan_id` bigint(20) unsigned NOT NULL,
  `menu_id` bigint(20) unsigned DEFAULT NULL,
  `nama_menu` varchar(80) NOT NULL,
  `opsi` varchar(255) DEFAULT NULL,
  `harga` int(10) unsigned NOT NULL,
  `jumlah` int(10) unsigned NOT NULL,
  `subtotal` int(10) unsigned NOT NULL,
  `kunci` varchar(200) DEFAULT NULL,
  `potong_stok` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `pesanan_item_pesanan_id_foreign` (`pesanan_id`),
  KEY `pesanan_item_menu_id_foreign` (`menu_id`),
  CONSTRAINT `pesanan_item_menu_id_foreign` FOREIGN KEY (`menu_id`) REFERENCES `menu` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pesanan_item_pesanan_id_foreign` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `pesanan_item` DISABLE KEYS */;
/*!40000 ALTER TABLE `pesanan_item` ENABLE KEYS */;
DROP TABLE IF EXISTS `promo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `promo` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `kios_id` bigint(20) unsigned NOT NULL,
  `kode` varchar(15) NOT NULL,
  `jenis` enum('persen','nominal') NOT NULL,
  `nilai` int(10) unsigned NOT NULL,
  `maks_diskon` int(10) unsigned DEFAULT NULL,
  `minimal` int(10) unsigned NOT NULL,
  `mulai` date NOT NULL,
  `sampai` date NOT NULL,
  `kuota` int(10) unsigned DEFAULT NULL,
  `sekali` tinyint(1) NOT NULL DEFAULT 0,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `promo_kios_id_kode_unique` (`kios_id`,`kode`),
  CONSTRAINT `promo_kios_id_foreign` FOREIGN KEY (`kios_id`) REFERENCES `kios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `promo` DISABLE KEYS */;
/*!40000 ALTER TABLE `promo` ENABLE KEYS */;
DROP TABLE IF EXISTS `ulasan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ulasan` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `pesanan_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `kios_id` bigint(20) unsigned NOT NULL,
  `bintang` tinyint(3) unsigned NOT NULL,
  `komentar` varchar(300) DEFAULT NULL,
  `balasan` varchar(300) DEFAULT NULL,
  `disembunyikan` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ulasan_pesanan_id_unique` (`pesanan_id`),
  KEY `ulasan_user_id_foreign` (`user_id`),
  KEY `ulasan_kios_id_disembunyikan_index` (`kios_id`,`disembunyikan`),
  CONSTRAINT `ulasan_kios_id_foreign` FOREIGN KEY (`kios_id`) REFERENCES `kios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ulasan_pesanan_id_foreign` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ulasan_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `ulasan` DISABLE KEYS */;
/*!40000 ALTER TABLE `ulasan` ENABLE KEYS */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `nim` varchar(30) DEFAULT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `harus_ganti_sandi` tinyint(1) NOT NULL DEFAULT 0,
  `peran` enum('mahasiswa','penjual','admin') NOT NULL DEFAULT 'mahasiswa',
  `nonaktif` tinyint(1) NOT NULL DEFAULT 0,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_nim_unique` (`nim`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,'Admin Kantin',NULL,'admin@kantin.test','$2y$10$P2K6qJ.Vzqy0A5.PyZxJqeglvv9LwLUbXEsbpGnfHsDT25MOXgq1u',0,'admin',0,NULL,'2026-12-31 16:40:40','2026-12-31 16:40:40');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

