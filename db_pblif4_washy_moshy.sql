-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Waktu pembuatan: 08 Des 2026 pada 07.28
-- Versi server: 8.4.3
-- Versi PHP: 8.3.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Basis data: `db_pblif4_washy_moshy`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `layanan`
--

CREATE TABLE `layanan` (
  `id_layanan` int UNSIGNED NOT NULL,
  `nama_layanan` varchar(100) NOT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  `harga_per_kg` decimal(12,2) NOT NULL,
  `estimasi_hari` tinyint UNSIGNED NOT NULL DEFAULT '1',
  `aktif` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1 = Aktif, 0 = Nonaktif',
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diubah_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ;

--
-- Dumping data untuk tabel `layanan`
--

INSERT INTO `layanan` (`id_layanan`, `nama_layanan`, `deskripsi`, `harga_per_kg`, `estimasi_hari`, `aktif`, `dibuat_pada`, `diubah_pada`) VALUES
(1, 'Cuci Kering', 'Cuci bersih dan dikeringkan.', 6000.00, 2, 1, '2026-12-04 15:53:21', '2026-12-04 15:53:21'),
(2, 'Cuci Setrika', 'Cuci, kering, dan disetrika rapi.', 8000.00, 3, 1, '2026-12-04 15:53:21', '2026-12-04 15:53:21'),
(3, 'Setrika Saja', 'Khusus setrika pakaian bersih.', 5000.00, 2, 1, '2026-12-04 15:53:21', '2026-12-04 15:53:21'),
(4, 'Cuci Selimut, Seprei, dan Bedcover', 'Bersih, wangi dan bebas tungau.', 12000.00, 2, 1, '2026-12-04 15:53:21', '2026-12-04 15:53:21'),
(5, 'Cuci Kering Lipat', 'Cuci Kering Ekstra Lipat', 7000.00, 2, 1, '2026-12-04 16:11:41', '2026-12-04 16:11:41'),
(6, 'Cuci Express', 'Selesai 1 hari', 10000.00, 1, 1, '2026-12-08 06:34:41', '2026-12-08 06:34:41');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pelanggan`
--

CREATE TABLE `pelanggan` (
  `id_pelanggan` int UNSIGNED NOT NULL,
  `nama` varchar(100) NOT NULL,
  `telepon` varchar(20) NOT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diubah_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `pelanggan`
--

INSERT INTO `pelanggan` (`id_pelanggan`, `nama`, `telepon`, `alamat`, `aktif`, `dibuat_pada`, `diubah_pada`) VALUES
(1, 'Rina Wulandari', '0812-3456-7801', 'Batam Center', 0, '2026-12-04 16:34:37', '2026-12-08 06:35:35'),
(2, 'Budi Santoso', '0821-9876-5432', 'Mukakuning', 1, '2026-12-04 16:34:37', '2026-12-04 16:34:37'),
(3, 'Siti Aminah', '0857-1234-5678', 'Sei Panas', 1, '2026-12-04 16:34:37', '2026-12-04 16:34:37'),
(4, 'Dedi Kurniawan', '0813-7711-8888', 'Tiban', 1, '2026-12-04 16:34:37', '2026-12-04 16:34:37'),
(5, 'Maya Putri', '0877-2211-3344', 'Nagoya', 1, '2026-12-04 16:34:37', '2026-12-04 16:34:37'),
(6, 'Andi Pratama', '0896-5543-2100', 'Bengkong', 1, '2026-12-04 16:34:37', '2026-12-04 16:34:37'),
(7, 'Pelanggan Baru', '0812-9999-0000', 'Batam Center', 1, '2026-12-08 06:34:27', '2026-12-08 06:34:27');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id_pembayaran` int UNSIGNED NOT NULL,
  `id_pesanan` int UNSIGNED NOT NULL,
  `id_pengguna` int UNSIGNED DEFAULT NULL COMMENT 'petugas yang menandai lunas',
  `status_bayar` enum('Belum','Lunas') NOT NULL DEFAULT 'Belum',
  `jumlah_bayar` decimal(14,2) NOT NULL DEFAULT '0.00',
  `metode_bayar` enum('Tunai','Transfer','QRIS') DEFAULT NULL,
  `tanggal_bayar` date DEFAULT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diubah_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `pembayaran`
--

INSERT INTO `pembayaran` (`id_pembayaran`, `id_pesanan`, `id_pengguna`, `status_bayar`, `jumlah_bayar`, `metode_bayar`, `tanggal_bayar`, `dibuat_pada`, `diubah_pada`) VALUES
(1, 7, 2, 'Belum', 0.00, NULL, NULL, '2026-12-05 21:07:37', '2026-12-05 21:07:37'),
(2, 8, 2, 'Belum', 0.00, NULL, NULL, '2026-12-05 21:07:37', '2026-12-05 21:07:37'),
(3, 4, 2, 'Belum', 0.00, NULL, NULL, '2026-12-05 21:07:37', '2026-12-05 21:07:37'),
(4, 5, 2, 'Belum', 0.00, NULL, NULL, '2026-12-05 21:07:37', '2026-12-05 21:07:37'),
(5, 6, 2, 'Lunas', 24000.00, NULL, '2026-10-23', '2026-12-05 21:07:37', '2026-12-05 21:07:37'),
(6, 2, 2, 'Belum', 0.00, NULL, NULL, '2026-12-05 21:07:37', '2026-12-05 21:07:37'),
(7, 3, 1, 'Lunas', 36000.00, NULL, '2026-12-08', '2026-12-05 21:07:37', '2026-12-08 07:26:14'),
(8, 1, 2, 'Lunas', 30000.00, NULL, '2026-10-16', '2026-12-05 21:07:37', '2026-12-05 21:07:37');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengaturan`
--

CREATE TABLE `pengaturan` (
  `id_pengaturan` tinyint UNSIGNED NOT NULL DEFAULT '1',
  `nama_laundry` varchar(100) NOT NULL,
  `telepon` varchar(20) DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `diubah_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ;

--
-- Dumping data untuk tabel `pengaturan`
--

INSERT INTO `pengaturan` (`id_pengaturan`, `nama_laundry`, `telepon`, `alamat`, `diubah_pada`) VALUES
(1, 'Washy Moshy Laundry', '0812-0000-1234', 'Batam Center, Batam', '2026-12-04 15:53:21');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengguna`
--

CREATE TABLE `pengguna` (
  `id_pengguna` int UNSIGNED NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `kata_sandi` varchar(255) NOT NULL COMMENT 'hash dari password_hash() PHP, bukan teks biasa',
  `peran` enum('petugas','pemilik') NOT NULL DEFAULT 'petugas',
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diubah_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `pengguna`
--

INSERT INTO `pengguna` (`id_pengguna`, `nama_lengkap`, `username`, `email`, `kata_sandi`, `peran`, `aktif`, `dibuat_pada`, `diubah_pada`) VALUES
(1, 'Owner', 'owner', 'owner@washymoshy.id', '$2y$10$iJoSFh1mclI.UPJYCJLht.NhSGsBnY97la9gxje5W95N3/kYdQmyK', 'pemilik', 1, '2026-12-04 15:53:21', '2026-12-08 06:17:28'),
(2, 'Admin', 'admin', 'admin@washymoshy.id', '$2y$10$ZiCyIwZMZ3ZRwVU1OKi6QuazkKIgZIf2IlgWl.x1TWmBnvpnvgpse', 'petugas', 1, '2026-12-04 15:53:21', '2026-12-08 06:17:28');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pesanan`
--

CREATE TABLE `pesanan` (
  `id_pesanan` int UNSIGNED NOT NULL,
  `kode_pesanan` varchar(20) NOT NULL COMMENT 'contoh: LD-001, dibuat oleh backend',
  `id_pelanggan` int UNSIGNED NOT NULL,
  `id_layanan` int UNSIGNED NOT NULL,
  `id_pengguna` int UNSIGNED NOT NULL COMMENT 'petugas yang mencatat order',
  `tanggal_masuk` date NOT NULL,
  `berat_kg` decimal(6,2) NOT NULL,
  `harga_per_kg` decimal(12,2) NOT NULL,
  `total_harga` decimal(14,2) GENERATED ALWAYS AS ((`berat_kg` * `harga_per_kg`)) STORED,
  `status_pesanan` enum('Diterima','Dicuci','Selesai','Diambil') NOT NULL DEFAULT 'Diterima',
  `tanggal_diambil` date DEFAULT NULL,
  `catatan` varchar(255) DEFAULT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diubah_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ;

--
-- Dumping data untuk tabel `pesanan`
--

INSERT INTO `pesanan` (`id_pesanan`, `kode_pesanan`, `id_pelanggan`, `id_layanan`, `id_pengguna`, `tanggal_masuk`, `berat_kg`, `harga_per_kg`, `status_pesanan`, `tanggal_diambil`, `catatan`, `dibuat_pada`, `diubah_pada`) VALUES
(1, 'LD-003', 3, 4, 2, '2026-10-16', 2.50, 12000.00, 'Diambil', '2026-10-17', NULL, '2026-12-04 16:35:01', '2026-12-04 16:35:01'),
(2, 'LD-004', 4, 2, 2, '2026-10-17', 5.00, 8000.00, 'Selesai', NULL, NULL, '2026-12-04 16:35:01', '2026-12-04 16:35:01'),
(3, 'LD-005', 5, 1, 2, '2026-10-18', 6.00, 6000.00, 'Selesai', NULL, NULL, '2026-12-04 16:35:01', '2026-12-04 16:35:01'),
(4, 'LD-006', 6, 3, 2, '2026-10-18', 3.00, 5000.00, 'Dicuci', NULL, NULL, '2026-12-04 16:35:01', '2026-12-04 16:35:01'),
(5, 'LD-007', 1, 2, 2, '2026-10-19', 3.50, 8000.00, 'Dicuci', NULL, NULL, '2026-12-04 16:35:01', '2026-12-04 16:35:01'),
(6, 'LD-008', 2, 4, 2, '2026-10-19', 2.00, 12000.00, 'Dicuci', NULL, NULL, '2026-12-04 16:35:01', '2026-12-04 16:35:01'),
(7, 'LD-009', 3, 1, 2, '2026-10-20', 4.00, 6000.00, 'Diterima', NULL, NULL, '2026-12-04 16:35:01', '2026-12-04 16:35:01'),
(8, 'LD-010', 5, 2, 2, '2026-10-20', 7.00, 8000.00, 'Diterima', NULL, NULL, '2026-12-04 16:35:01', '2026-12-04 16:35:01');

-- --------------------------------------------------------

--
-- Stand-in struktur untuk tampilan `v_rekap_pesanan`
-- (Lihat di bawah untuk tampilan aktual)
--
CREATE TABLE `v_rekap_pesanan` (
`berat_kg` decimal(6,2)
,`id_pesanan` int unsigned
,`kode_pesanan` varchar(20)
,`nama_layanan` varchar(100)
,`nama_pelanggan` varchar(100)
,`status_bayar` enum('Belum','Lunas')
,`status_pesanan` enum('Diterima','Dicuci','Selesai','Diambil')
,`tanggal_bayar` date
,`tanggal_diambil` date
,`tanggal_masuk` date
,`total_harga` decimal(14,2)
);

--
-- Indeks untuk tabel yang dibuang
--

--
-- Indeks untuk tabel `layanan`
--
ALTER TABLE `layanan`
  ADD PRIMARY KEY (`id_layanan`),
  ADD UNIQUE KEY `uk_layanan_nama` (`nama_layanan`);

--
-- Indeks untuk tabel `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD PRIMARY KEY (`id_pelanggan`),
  ADD KEY `idx_pelanggan_nama` (`nama`),
  ADD KEY `idx_pelanggan_telepon` (`telepon`);

--
-- Indeks untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD UNIQUE KEY `uk_pembayaran_pesanan` (`id_pesanan`),
  ADD KEY `idx_pembayaran_status` (`status_bayar`),
  ADD KEY `fk_pembayaran_pengguna` (`id_pengguna`);

--
-- Indeks untuk tabel `pengaturan`
--
ALTER TABLE `pengaturan`
  ADD PRIMARY KEY (`id_pengaturan`);

--
-- Indeks untuk tabel `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id_pengguna`),
  ADD UNIQUE KEY `uk_pengguna_username` (`username`),
  ADD UNIQUE KEY `uk_pengguna_email` (`email`);

--
-- Indeks untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id_pesanan`),
  ADD UNIQUE KEY `uk_pesanan_kode` (`kode_pesanan`),
  ADD KEY `idx_pesanan_status` (`status_pesanan`),
  ADD KEY `idx_pesanan_tanggal` (`tanggal_masuk`),
  ADD KEY `idx_pesanan_pelanggan` (`id_pelanggan`),
  ADD KEY `idx_pesanan_layanan` (`id_layanan`),
  ADD KEY `idx_pesanan_pengguna` (`id_pengguna`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `layanan`
--
ALTER TABLE `layanan`
  MODIFY `id_layanan` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pelanggan`
--
ALTER TABLE `pelanggan`
  MODIFY `id_pelanggan` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id_pembayaran` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT untuk tabel `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id_pengguna` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `id_pesanan` int UNSIGNED NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Struktur untuk view `v_rekap_pesanan`
--
DROP TABLE IF EXISTS `v_rekap_pesanan`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_rekap_pesanan`  AS SELECT `p`.`id_pesanan` AS `id_pesanan`, `p`.`kode_pesanan` AS `kode_pesanan`, `p`.`tanggal_masuk` AS `tanggal_masuk`, `p`.`berat_kg` AS `berat_kg`, `p`.`total_harga` AS `total_harga`, `p`.`status_pesanan` AS `status_pesanan`, `p`.`tanggal_diambil` AS `tanggal_diambil`, `pl`.`nama` AS `nama_pelanggan`, `l`.`nama_layanan` AS `nama_layanan`, `pb`.`status_bayar` AS `status_bayar`, `pb`.`tanggal_bayar` AS `tanggal_bayar` FROM (((`pesanan` `p` join `pelanggan` `pl` on((`pl`.`id_pelanggan` = `p`.`id_pelanggan`))) join `layanan` `l` on((`l`.`id_layanan` = `p`.`id_layanan`))) left join `pembayaran` `pb` on((`pb`.`id_pesanan` = `p`.`id_pesanan`))) ;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `fk_pembayaran_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pembayaran_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `fk_pesanan_layanan` FOREIGN KEY (`id_layanan`) REFERENCES `layanan` (`id_layanan`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pesanan_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pesanan_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
