-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 26 Des 2026 pada 18.03
-- Versi server: 10.11.19-MariaDB
-- Versi PHP: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Basis data: `wms_database`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `barang`
--

CREATE TABLE `barang` (
  `id_barang` int(11) NOT NULL,
  `id_packing` int(11) DEFAULT NULL,
  `id_rak` int(11) DEFAULT NULL,
  `nama_box` varchar(100) DEFAULT NULL,
  `kategori` varchar(100) DEFAULT NULL,
  `id_detail` int(11) DEFAULT NULL,
  `stok` int(11) DEFAULT 0,
  `stok_minimum` int(11) DEFAULT 0,
  `bertransaksi` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `barang`
--

INSERT INTO `barang` (`id_barang`, `id_packing`, `id_rak`, `nama_box`, `kategori`, `id_detail`, `stok`, `stok_minimum`, `bertransaksi`) VALUES
(1, NULL, 1, 'Gelas kaca', 'Mudah pecah', NULL, 10, 5, NULL),
(5, NULL, 2, 'Kabel HDMI', 'Elektronik', NULL, 17, 5, NULL),
(6, NULL, 3, 'Pulpen', 'Alat Tulis', NULL, 17, 5, NULL),
(7, NULL, 4, 'Piring Kaca', 'Mudah Pecah', NULL, 15, 5, NULL),
(8, NULL, 5, 'Kapas', 'KSR', NULL, 17, 5, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `cctv`
--

CREATE TABLE `cctv` (
  `id_cctv` int(11) NOT NULL,
  `nama_kamera` varchar(100) DEFAULT NULL,
  `lokasi` varchar(150) DEFAULT NULL,
  `status` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_opname`
--

CREATE TABLE `detail_opname` (
  `id_detail_opname` int(11) NOT NULL,
  `id_opname` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `jumlah_fisik` int(11) DEFAULT NULL,
  `jumlah_sistem` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `detail_opname`
--

INSERT INTO `detail_opname` (`id_detail_opname`, `id_opname`, `id_barang`, `jumlah_fisik`, `jumlah_sistem`) VALUES
(1, 1, 1, 10, 15);

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_pesanan`
--

CREATE TABLE `detail_pesanan` (
  `id_detail_pesanan` int(11) NOT NULL,
  `id_order` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `jumlah` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `detail_pesanan`
--

INSERT INTO `detail_pesanan` (`id_detail_pesanan`, `id_order`, `id_barang`, `jumlah`) VALUES
(4, 4, 5, 3),
(5, 4, 7, 5),
(6, 5, 6, 3),
(7, 5, 8, 3),
(8, 6, 1, 5);

-- --------------------------------------------------------

--
-- Struktur dari tabel `log_scan`
--

CREATE TABLE `log_scan` (
  `id_log` int(11) NOT NULL,
  `kode_tag` varchar(50) NOT NULL,
  `id_scanner` int(11) NOT NULL,
  `arah` varchar(30) DEFAULT NULL,
  `waktu` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `orders`
--

CREATE TABLE `orders` (
  `id_order` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_picking` int(11) DEFAULT NULL,
  `id_packing` int(11) DEFAULT NULL,
  `nama_order` varchar(100) DEFAULT NULL,
  `nama_user` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `orders`
--

INSERT INTO `orders` (`id_order`, `id_user`, `id_picking`, `id_packing`, `nama_order`, `nama_user`) VALUES
(4, 6, 4, 1, 'Cinta', 'Fajar'),
(5, 6, 5, 2, 'Malik', 'Fajar'),
(6, 6, 6, 3, 'Syifa', 'Fajar');

-- --------------------------------------------------------

--
-- Struktur dari tabel `packing`
--

CREATE TABLE `packing` (
  `id_packing` int(11) NOT NULL,
  `waktu_mulai` datetime DEFAULT NULL,
  `waktu_selesai` datetime DEFAULT NULL,
  `status` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `packing`
--

INSERT INTO `packing` (`id_packing`, `waktu_mulai`, `waktu_selesai`, `status`) VALUES
(1, '2026-12-21 17:40:06', '2026-12-21 17:40:07', 'selesai'),
(2, '2026-12-21 17:46:38', '2026-12-21 17:48:33', 'selesai'),
(3, '2026-12-22 08:01:31', '2026-12-22 08:01:35', 'selesai');

-- --------------------------------------------------------

--
-- Struktur dari tabel `picking`
--

CREATE TABLE `picking` (
  `id_picking` int(11) NOT NULL,
  `waktu_mulai` datetime DEFAULT NULL,
  `waktu_selesai` datetime DEFAULT NULL,
  `status` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `picking`
--

INSERT INTO `picking` (`id_picking`, `waktu_mulai`, `waktu_selesai`, `status`) VALUES
(4, '2026-12-21 17:40:04', '2026-12-21 17:40:05', 'selesai'),
(5, '2026-12-21 17:44:28', '2026-12-21 17:45:31', 'selesai'),
(6, '2026-12-22 08:00:47', '2026-12-22 08:01:09', 'selesai');

-- --------------------------------------------------------

--
-- Struktur dari tabel `rak`
--

CREATE TABLE `rak` (
  `id_rak` int(11) NOT NULL,
  `nama_rak` varchar(50) DEFAULT NULL,
  `klasifikasi` varchar(100) DEFAULT NULL,
  `jumlah_tingkat` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `rak`
--

INSERT INTO `rak` (`id_rak`, `nama_rak`, `klasifikasi`, `jumlah_tingkat`) VALUES
(1, 'Rak A', 'Mudah pecah', NULL),
(2, 'Rak B', 'Elektronik', NULL),
(3, 'Rak C', 'Alat tulis', NULL),
(4, 'Rak D', 'Makanan kemasan', NULL),
(5, 'Rak E', 'Umum', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `rak_cctv`
--

CREATE TABLE `rak_cctv` (
  `id_rak` int(11) NOT NULL,
  `id_cctv` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `rak_slot`
--

CREATE TABLE `rak_slot` (
  `id_slot` int(11) NOT NULL,
  `id_rak` int(11) NOT NULL,
  `id_tingkat` int(11) NOT NULL,
  `nomor` tinyint(4) NOT NULL,
  `kode` varchar(10) NOT NULL,
  `id_barang` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `rak_slot`
--

INSERT INTO `rak_slot` (`id_slot`, `id_rak`, `id_tingkat`, `nomor`, `kode`, `id_barang`) VALUES
(1, 1, 1, 1, '1A', NULL),
(2, 1, 1, 2, '2A', NULL),
(3, 1, 1, 3, '3A', NULL),
(4, 1, 1, 4, '4A', NULL),
(5, 1, 1, 5, '5A', NULL),
(6, 1, 2, 1, '1B', NULL),
(7, 1, 2, 2, '2B', NULL),
(8, 1, 2, 3, '3B', NULL),
(9, 1, 2, 4, '4B', NULL),
(10, 1, 2, 5, '5B', NULL),
(11, 1, 3, 1, '1C', 1),
(12, 1, 3, 2, '2C', 1),
(13, 1, 3, 3, '3C', 1),
(14, 1, 3, 4, '4C', 1),
(15, 1, 3, 5, '5C', 1),
(16, 1, 4, 1, '1D', 1),
(17, 1, 4, 2, '2D', 1),
(18, 1, 4, 3, '3D', 1),
(19, 1, 4, 4, '4D', 1),
(20, 1, 4, 5, '5D', 1),
(21, 2, 5, 1, '1A', NULL),
(22, 2, 5, 2, '2A', NULL),
(23, 2, 5, 3, '3A', NULL),
(24, 2, 5, 4, '4A', 5),
(25, 2, 5, 5, '5A', 5),
(26, 2, 6, 1, '1B', 5),
(27, 2, 6, 2, '2B', 5),
(28, 2, 6, 3, '3B', 5),
(29, 2, 6, 4, '4B', 5),
(30, 2, 6, 5, '5B', 5),
(31, 2, 7, 1, '1C', 5),
(32, 2, 7, 2, '2C', 5),
(33, 2, 7, 3, '3C', 5),
(34, 2, 7, 4, '4C', 5),
(35, 2, 7, 5, '5C', 5),
(36, 2, 8, 1, '1D', 5),
(37, 2, 8, 2, '2D', 5),
(38, 2, 8, 3, '3D', 5),
(39, 2, 8, 4, '4D', 5),
(40, 2, 8, 5, '5D', 5),
(41, 3, 9, 1, '1A', NULL),
(42, 3, 9, 2, '2A', NULL),
(43, 3, 9, 3, '3A', NULL),
(44, 3, 9, 4, '4A', 6),
(45, 3, 9, 5, '5A', 6),
(46, 3, 10, 1, '1B', 6),
(47, 3, 10, 2, '2B', 6),
(48, 3, 10, 3, '3B', 6),
(49, 3, 10, 4, '4B', 6),
(50, 3, 10, 5, '5B', 6),
(51, 3, 11, 1, '1C', 6),
(52, 3, 11, 2, '2C', 6),
(53, 3, 11, 3, '3C', 6),
(54, 3, 11, 4, '4C', 6),
(55, 3, 11, 5, '5C', 6),
(56, 3, 12, 1, '1D', 6),
(57, 3, 12, 2, '2D', 6),
(58, 3, 12, 3, '3D', 6),
(59, 3, 12, 4, '4D', 6),
(60, 3, 12, 5, '5D', 6),
(61, 4, 13, 1, '1A', NULL),
(62, 4, 13, 2, '2A', NULL),
(63, 4, 13, 3, '3A', NULL),
(64, 4, 13, 4, '4A', NULL),
(65, 4, 13, 5, '5A', NULL),
(66, 4, 14, 1, '1B', 7),
(67, 4, 14, 2, '2B', 7),
(68, 4, 14, 3, '3B', 7),
(69, 4, 14, 4, '4B', 7),
(70, 4, 14, 5, '5B', 7),
(71, 4, 15, 1, '1C', 7),
(72, 4, 15, 2, '2C', 7),
(73, 4, 15, 3, '3C', 7),
(74, 4, 15, 4, '4C', 7),
(75, 4, 15, 5, '5C', 7),
(76, 4, 16, 1, '1D', 7),
(77, 4, 16, 2, '2D', 7),
(78, 4, 16, 3, '3D', 7),
(79, 4, 16, 4, '4D', 7),
(80, 4, 16, 5, '5D', 7),
(81, 5, 17, 1, '1A', NULL),
(82, 5, 17, 2, '2A', NULL),
(83, 5, 17, 3, '3A', NULL),
(84, 5, 17, 4, '4A', 8),
(85, 5, 17, 5, '5A', 8),
(86, 5, 18, 1, '1B', 8),
(87, 5, 18, 2, '2B', 8),
(88, 5, 18, 3, '3B', 8),
(89, 5, 18, 4, '4B', 8),
(90, 5, 18, 5, '5B', 8),
(91, 5, 19, 1, '1C', 8),
(92, 5, 19, 2, '2C', 8),
(93, 5, 19, 3, '3C', 8),
(94, 5, 19, 4, '4C', 8),
(95, 5, 19, 5, '5C', 8),
(96, 5, 20, 1, '1D', 8),
(97, 5, 20, 2, '2D', 8),
(98, 5, 20, 3, '3D', 8),
(99, 5, 20, 4, '4D', 8),
(100, 5, 20, 5, '5D', 8);

-- --------------------------------------------------------

--
-- Struktur dari tabel `rfid_tag`
--

CREATE TABLE `rfid_tag` (
  `kode_tag` varchar(50) NOT NULL,
  `id_transaksi` int(11) DEFAULT NULL,
  `id_tingkat` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `scanner`
--

CREATE TABLE `scanner` (
  `id_scanner` int(11) NOT NULL,
  `nama_scanner` varchar(100) DEFAULT NULL,
  `lokasi` varchar(150) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `scanner`
--

INSERT INTO `scanner` (`id_scanner`, `nama_scanner`, `lokasi`) VALUES
(1, 'Scan 1', 'Meja Scanner');

-- --------------------------------------------------------

--
-- Struktur dari tabel `stock`
--

CREATE TABLE `stock` (
  `id_transaksi` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_order` int(11) NOT NULL,
  `waktu` datetime DEFAULT NULL,
  `jenis` varchar(30) DEFAULT NULL,
  `jumlah` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `stock`
--

INSERT INTO `stock` (`id_transaksi`, `id_user`, `id_order`, `waktu`, `jenis`, `jumlah`) VALUES
(1, 6, 4, '2026-12-21 17:40:05', 'keluar', 8),
(2, 6, 5, '2026-12-21 17:45:31', 'keluar', 6),
(3, 6, 6, '2026-12-22 08:01:09', 'keluar', 5);

-- --------------------------------------------------------

--
-- Struktur dari tabel `stock_opname`
--

CREATE TABLE `stock_opname` (
  `id_opname` int(11) NOT NULL,
  `tanggal` date DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `status` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `stock_opname`
--

INSERT INTO `stock_opname` (`id_opname`, `tanggal`, `catatan`, `status`) VALUES
(1, '2026-12-22', NULL, 'selesai');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tingkat_rak`
--

CREATE TABLE `tingkat_rak` (
  `id_tingkat` int(11) NOT NULL,
  `id_rak` int(11) NOT NULL,
  `nomor_tingkat` varchar(20) DEFAULT NULL,
  `kapasitas_box` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tingkat_rak`
--

INSERT INTO `tingkat_rak` (`id_tingkat`, `id_rak`, `nomor_tingkat`, `kapasitas_box`) VALUES
(1, 1, '1', 5),
(2, 1, '2', 5),
(3, 1, '3', 5),
(4, 1, '4', 5),
(5, 2, '1', 5),
(6, 2, '2', 5),
(7, 2, '3', 5),
(8, 2, '4', 5),
(9, 3, '1', 5),
(10, 3, '2', 5),
(11, 3, '3', 5),
(12, 3, '4', 5),
(13, 4, '1', 5),
(14, 4, '2', 5),
(15, 4, '3', 5),
(16, 4, '4', 5),
(17, 5, '1', 5),
(18, 5, '2', 5),
(19, 5, '3', 5),
(20, 5, '4', 5);

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('admin','developer') NOT NULL DEFAULT 'admin'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id_user`, `nama`, `username`, `password`, `role`) VALUES
(6, 'Fajar', 'fjrrzky', '$2y$10$qXrSP1TfZe4q.A9rq/.lDOhWGu6EwXfsmEXspEcNFQctuGPStV7Fu', 'developer'),
(8, 'Fajar Rizky', 'fjrrzky22', '$2y$12$HeKmDhNLjYjfxkT0RJokbe1Tp/g6adSeF7VV0FAGIpW7kym9jQxiq', 'admin');

--
-- Indeks untuk tabel yang dibuang
--

--
-- Indeks untuk tabel `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`id_barang`),
  ADD KEY `id_packing` (`id_packing`),
  ADD KEY `id_rak` (`id_rak`);

--
-- Indeks untuk tabel `cctv`
--
ALTER TABLE `cctv`
  ADD PRIMARY KEY (`id_cctv`);

--
-- Indeks untuk tabel `detail_opname`
--
ALTER TABLE `detail_opname`
  ADD PRIMARY KEY (`id_detail_opname`),
  ADD KEY `id_opname` (`id_opname`),
  ADD KEY `id_barang` (`id_barang`);

--
-- Indeks untuk tabel `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD PRIMARY KEY (`id_detail_pesanan`),
  ADD KEY `id_order` (`id_order`),
  ADD KEY `id_barang` (`id_barang`);

--
-- Indeks untuk tabel `log_scan`
--
ALTER TABLE `log_scan`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `kode_tag` (`kode_tag`),
  ADD KEY `id_scanner` (`id_scanner`);

--
-- Indeks untuk tabel `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id_order`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_picking` (`id_picking`),
  ADD KEY `id_packing` (`id_packing`);

--
-- Indeks untuk tabel `packing`
--
ALTER TABLE `packing`
  ADD PRIMARY KEY (`id_packing`);

--
-- Indeks untuk tabel `picking`
--
ALTER TABLE `picking`
  ADD PRIMARY KEY (`id_picking`);

--
-- Indeks untuk tabel `rak`
--
ALTER TABLE `rak`
  ADD PRIMARY KEY (`id_rak`);

--
-- Indeks untuk tabel `rak_cctv`
--
ALTER TABLE `rak_cctv`
  ADD PRIMARY KEY (`id_rak`,`id_cctv`),
  ADD KEY `id_cctv` (`id_cctv`);

--
-- Indeks untuk tabel `rak_slot`
--
ALTER TABLE `rak_slot`
  ADD PRIMARY KEY (`id_slot`),
  ADD UNIQUE KEY `uniq_tingkat_nomor` (`id_tingkat`,`nomor`),
  ADD KEY `id_rak` (`id_rak`),
  ADD KEY `id_barang` (`id_barang`);

--
-- Indeks untuk tabel `rfid_tag`
--
ALTER TABLE `rfid_tag`
  ADD PRIMARY KEY (`kode_tag`),
  ADD UNIQUE KEY `id_transaksi` (`id_transaksi`),
  ADD KEY `id_tingkat` (`id_tingkat`);

--
-- Indeks untuk tabel `scanner`
--
ALTER TABLE `scanner`
  ADD PRIMARY KEY (`id_scanner`);

--
-- Indeks untuk tabel `stock`
--
ALTER TABLE `stock`
  ADD PRIMARY KEY (`id_transaksi`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_order` (`id_order`);

--
-- Indeks untuk tabel `stock_opname`
--
ALTER TABLE `stock_opname`
  ADD PRIMARY KEY (`id_opname`);

--
-- Indeks untuk tabel `tingkat_rak`
--
ALTER TABLE `tingkat_rak`
  ADD PRIMARY KEY (`id_tingkat`),
  ADD KEY `id_rak` (`id_rak`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `barang`
--
ALTER TABLE `barang`
  MODIFY `id_barang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `cctv`
--
ALTER TABLE `cctv`
  MODIFY `id_cctv` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `detail_opname`
--
ALTER TABLE `detail_opname`
  MODIFY `id_detail_opname` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  MODIFY `id_detail_pesanan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `log_scan`
--
ALTER TABLE `log_scan`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `orders`
--
ALTER TABLE `orders`
  MODIFY `id_order` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `packing`
--
ALTER TABLE `packing`
  MODIFY `id_packing` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `picking`
--
ALTER TABLE `picking`
  MODIFY `id_picking` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `rak`
--
ALTER TABLE `rak`
  MODIFY `id_rak` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `rak_slot`
--
ALTER TABLE `rak_slot`
  MODIFY `id_slot` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=101;

--
-- AUTO_INCREMENT untuk tabel `scanner`
--
ALTER TABLE `scanner`
  MODIFY `id_scanner` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `stock`
--
ALTER TABLE `stock`
  MODIFY `id_transaksi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `stock_opname`
--
ALTER TABLE `stock_opname`
  MODIFY `id_opname` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `tingkat_rak`
--
ALTER TABLE `tingkat_rak`
  MODIFY `id_tingkat` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `barang`
--
ALTER TABLE `barang`
  ADD CONSTRAINT `barang_ibfk_1` FOREIGN KEY (`id_packing`) REFERENCES `packing` (`id_packing`),
  ADD CONSTRAINT `barang_ibfk_2` FOREIGN KEY (`id_rak`) REFERENCES `rak` (`id_rak`);

--
-- Ketidakleluasaan untuk tabel `detail_opname`
--
ALTER TABLE `detail_opname`
  ADD CONSTRAINT `detail_opname_ibfk_1` FOREIGN KEY (`id_opname`) REFERENCES `stock_opname` (`id_opname`),
  ADD CONSTRAINT `detail_opname_ibfk_2` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`);

--
-- Ketidakleluasaan untuk tabel `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD CONSTRAINT `detail_pesanan_ibfk_1` FOREIGN KEY (`id_order`) REFERENCES `orders` (`id_order`),
  ADD CONSTRAINT `detail_pesanan_ibfk_2` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`);

--
-- Ketidakleluasaan untuk tabel `log_scan`
--
ALTER TABLE `log_scan`
  ADD CONSTRAINT `log_scan_ibfk_1` FOREIGN KEY (`kode_tag`) REFERENCES `rfid_tag` (`kode_tag`),
  ADD CONSTRAINT `log_scan_ibfk_2` FOREIGN KEY (`id_scanner`) REFERENCES `scanner` (`id_scanner`);

--
-- Ketidakleluasaan untuk tabel `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`),
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`id_picking`) REFERENCES `picking` (`id_picking`),
  ADD CONSTRAINT `orders_ibfk_3` FOREIGN KEY (`id_packing`) REFERENCES `packing` (`id_packing`);

--
-- Ketidakleluasaan untuk tabel `rak_cctv`
--
ALTER TABLE `rak_cctv`
  ADD CONSTRAINT `rak_cctv_ibfk_1` FOREIGN KEY (`id_rak`) REFERENCES `rak` (`id_rak`),
  ADD CONSTRAINT `rak_cctv_ibfk_2` FOREIGN KEY (`id_cctv`) REFERENCES `cctv` (`id_cctv`);

--
-- Ketidakleluasaan untuk tabel `rak_slot`
--
ALTER TABLE `rak_slot`
  ADD CONSTRAINT `rak_slot_ibfk_1` FOREIGN KEY (`id_rak`) REFERENCES `rak` (`id_rak`),
  ADD CONSTRAINT `rak_slot_ibfk_2` FOREIGN KEY (`id_tingkat`) REFERENCES `tingkat_rak` (`id_tingkat`),
  ADD CONSTRAINT `rak_slot_ibfk_3` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`);

--
-- Ketidakleluasaan untuk tabel `rfid_tag`
--
ALTER TABLE `rfid_tag`
  ADD CONSTRAINT `rfid_tag_ibfk_1` FOREIGN KEY (`id_transaksi`) REFERENCES `stock` (`id_transaksi`),
  ADD CONSTRAINT `rfid_tag_ibfk_2` FOREIGN KEY (`id_tingkat`) REFERENCES `tingkat_rak` (`id_tingkat`);

--
-- Ketidakleluasaan untuk tabel `stock`
--
ALTER TABLE `stock`
  ADD CONSTRAINT `stock_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`),
  ADD CONSTRAINT `stock_ibfk_2` FOREIGN KEY (`id_order`) REFERENCES `orders` (`id_order`);

--
-- Ketidakleluasaan untuk tabel `tingkat_rak`
--
ALTER TABLE `tingkat_rak`
  ADD CONSTRAINT `tingkat_rak_ibfk_1` FOREIGN KEY (`id_rak`) REFERENCES `rak` (`id_rak`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
