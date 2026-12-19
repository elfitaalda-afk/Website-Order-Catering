-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 19 Des 2026 pada 07.25
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_njam_njam_kitchen`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_pesanan`
--

CREATE TABLE `detail_pesanan` (
  `id_detail` int(11) NOT NULL,
  `id_pesanan` int(11) NOT NULL,
  `id_menu` int(11) NOT NULL,
  `jumlah_porsi` int(11) NOT NULL,
  `harga_saat_pesan` int(11) NOT NULL,
  `subtotal` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `detail_pesanan`
--

INSERT INTO `detail_pesanan` (`id_detail`, `id_pesanan`, `id_menu`, `jumlah_porsi`, `harga_saat_pesan`, `subtotal`) VALUES
(7, 7, 4, 15, 15000, 225000),
(8, 8, 1, 20, 20000, 400000);

-- --------------------------------------------------------

--
-- Struktur dari tabel `menu`
--

CREATE TABLE `menu` (
  `id_menu` int(11) NOT NULL,
  `id_toko` int(11) NOT NULL,
  `nama_menu` varchar(100) NOT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `minimal_porsi` int(11) DEFAULT 10,
  `harga_satuan` int(11) NOT NULL,
  `foto_menu` varchar(255) DEFAULT NULL,
  `status_menu` enum('Tersedia','Habis') DEFAULT 'Tersedia'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `menu`
--

INSERT INTO `menu` (`id_menu`, `id_toko`, `nama_menu`, `kategori`, `deskripsi`, `minimal_porsi`, `harga_satuan`, `foto_menu`, `status_menu`) VALUES
(1, 1, 'Paket Nasi Kotak Ayam Bakar Madu', 'Nasi Kotak', 'Nasi putih, ayam bakar, sambal, lalapan segar, tempe orek, dan kerupuk.', 20, 20000, 'menu_1797060594_523.jpg', 'Tersedia'),
(2, 1, 'Paket Prasmanan Nusantara Hemat', 'Prasmanan', 'Menu lengkap prasmanan: Nasi putih, rendang daging/ayam gulai, capcay sayur, perkedel kentang, kerupuk, dan buah potong. (bisa request makanan lain)', 10, 60000, 'menu_1797060318_675.jpg', 'Tersedia'),
(3, 1, 'Paket Bento', 'Healthy', 'Nasi, ayam katsu, mie goreng, buah segar, dissert, dan scack.', 10, 35000, 'menu_1796978622_284.jpg', 'Tersedia'),
(4, 1, 'Snack Box Acara Rapat (3 Kue + Air)', 'Snack Box', 'Isi 3 kue pilihan (kue sus, puding buah, kue pastel) + air mineral gelas dalam kotak eksklusif.', 15, 15000, 'menu_1796978242_939.jpg', 'Tersedia'),
(6, 1, 'Paket Nasi Ayam Bawang Putih', 'Nasi Kotak', 'nasi putih / nasi daun jeruk, ayam bawang putih, lalapan, sambal.', 20, 20000, 'menu_1797061458_226.jpg', 'Tersedia');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id_pembayaran` int(11) NOT NULL,
  `id_pesanan` int(11) NOT NULL,
  `metode_bayar` varchar(50) DEFAULT NULL,
  `jumlah_bayar` int(11) NOT NULL,
  `bukti_transfer` varchar(255) DEFAULT NULL,
  `tanggal_bayar` datetime DEFAULT NULL,
  `status_verifikasi` enum('Menunggu','Valid','Ditolak') DEFAULT 'Menunggu',
  `metode_pembayaran` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pembayaran`
--

INSERT INTO `pembayaran` (`id_pembayaran`, `id_pesanan`, `metode_bayar`, `jumlah_bayar`, `bukti_transfer`, `tanggal_bayar`, `status_verifikasi`, `metode_pembayaran`) VALUES
(7, 7, 'Transfer Bank BCA', 210000, 'bukti_7_1797074241.jpg', '2026-12-12 18:17:21', '', 'Transfer Bank BRI'),
(8, 8, 'QRIS', 385000, 'bukti_8_1797135824.png', '2026-12-13 11:23:44', '', 'Transfer Bank BRI');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pesanan`
--

CREATE TABLE `pesanan` (
  `id_pesanan` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `no_nota` varchar(30) NOT NULL,
  `tanggal_pesan` datetime NOT NULL,
  `batas_waktu_bayar` datetime NOT NULL COMMENT 'Mencegah kuota ketahan pesanan belum bayar',
  `tanggal_acara` date NOT NULL,
  `jam_kirim` time NOT NULL,
  `metode_ambil` enum('Diantar Kurir','Ambil di Toko') NOT NULL,
  `alamat_pengiriman` text DEFAULT NULL,
  `catatan_acara` text DEFAULT NULL,
  `diskon_voucher` int(11) DEFAULT 0,
  `total_bayar` int(11) NOT NULL,
  `status_pesanan` enum('Menunggu Bayar','Menunggu Konfirmasi','Diproses','Dikirim','Selesai','Dibatalkan') DEFAULT 'Menunggu Bayar',
  `alasan_batal` text DEFAULT NULL COMMENT 'Diisi jika pesanan dibatalkan sebelum diproses'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pesanan`
--

INSERT INTO `pesanan` (`id_pesanan`, `id_user`, `no_nota`, `tanggal_pesan`, `batas_waktu_bayar`, `tanggal_acara`, `jam_kirim`, `metode_ambil`, `alamat_pengiriman`, `catatan_acara`, `diskon_voucher`, `total_bayar`, `status_pesanan`, `alasan_batal`) VALUES
(7, 6, 'NNK-20261212-001', '2026-12-12 18:17:04', '2026-12-12 20:17:04', '2026-12-13', '08:00:00', 'Diantar Kurir', 'Tunggul hitam', '', 15000, 210000, 'Selesai', NULL),
(8, 7, 'NNK-20261213-001', '2026-12-13 11:23:29', '2026-12-13 13:23:29', '2026-12-14', '11:00:00', 'Diantar Kurir', 'jam gadang', 'acara bersama', 15000, 385000, 'Selesai', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `profil_toko`
--

CREATE TABLE `profil_toko` (
  `id_toko` int(11) NOT NULL,
  `id_admin` int(11) NOT NULL,
  `nama_toko` varchar(100) DEFAULT 'Njam Njam Kitchen',
  `deskripsi_profil` text DEFAULT NULL,
  `alamat_lengkap` text DEFAULT NULL,
  `link_google_maps` varchar(255) DEFAULT NULL,
  `jadwal_buka` varchar(100) DEFAULT NULL,
  `minimal_hari_pesan` int(11) DEFAULT 1 COMMENT 'Aturan order minimal H-1',
  `kuota_porsi_harian` int(11) DEFAULT 100 COMMENT 'Batas maksimal porsi masak per hari',
  `batas_jam_bayar` int(11) DEFAULT 2 COMMENT 'Batas waktu bayar sebelum otomatis batal',
  `status_toko` enum('Buka','Tutup') DEFAULT 'Buka',
  `tagline` varchar(150) NOT NULL DEFAULT 'Catering & Kitchen',
  `logo_toko` varchar(255) DEFAULT NULL,
  `no_whatsapp` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `profil_toko`
--

INSERT INTO `profil_toko` (`id_toko`, `id_admin`, `nama_toko`, `deskripsi_profil`, `alamat_lengkap`, `link_google_maps`, `jadwal_buka`, `minimal_hari_pesan`, `kuota_porsi_harian`, `batas_jam_bayar`, `status_toko`, `tagline`, `logo_toko`, `no_whatsapp`) VALUES
(1, 1, 'Njam Njam Kitchen', 'Layanan katering rumahan higienis dan lezat untuk acara syukuran, rapat kantor, ulang tahun, hingga kumpul keluarga besar.', 'Jl. Prof. Dr. Hamka No. 45, Air Tawar, Padang', 'https://maps.google.com', 'Senin - Minggu (07.00 - 20.00 WIB)', 1, 100, 2, 'Buka', 'Catering', 'logo_toko_1797065643.jpg', '081234567890');

-- --------------------------------------------------------

--
-- Struktur dari tabel `ulasan`
--

CREATE TABLE `ulasan` (
  `id_ulasan` int(11) NOT NULL,
  `id_pesanan` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `rating_makanan` int(11) NOT NULL,
  `rating_pelayanan` int(11) NOT NULL,
  `komentar` text DEFAULT NULL,
  `tanggal_ulasan` datetime NOT NULL,
  `balasan_admin` text DEFAULT NULL,
  `status_tampil` enum('Tampil','Disembunyikan') DEFAULT 'Tampil'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `ulasan`
--

INSERT INTO `ulasan` (`id_ulasan`, `id_pesanan`, `id_user`, `rating_makanan`, `rating_pelayanan`, `komentar`, `tanggal_ulasan`, `balasan_admin`, `status_tampil`) VALUES
(1, 8, 7, 5, 5, 'makanannya enak dan higenis', '2026-12-19 13:23:40', NULL, 'Tampil');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `no_whatsapp` varchar(20) DEFAULT NULL,
  `pertanyaan_keamanan` varchar(150) DEFAULT NULL COMMENT 'Untuk fitur Lupa Password',
  `jawaban_keamanan` varchar(100) DEFAULT NULL,
  `role` enum('pelanggan','admin') DEFAULT 'pelanggan',
  `alamat` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id_user`, `nama_lengkap`, `email`, `password`, `no_whatsapp`, `pertanyaan_keamanan`, `jawaban_keamanan`, `role`, `alamat`) VALUES
(1, 'Admin Njam Njam', 'admin@njamnjam.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081234567890', 'Apa nama katering ini?', 'njam njam kitchen', 'admin', NULL),
(6, 'Hana', 'hanabi@gmail.com', '$2y$10$.WqvQ68pXU6QkfkwoqXSP.TVl/rfpT0u3fFT/Fesrc23vKoYGspC6', '081287654321', 'Apa makanan favorit Anda?', 'ikan goreng', 'pelanggan', 'Tunggul Hitam'),
(7, 'Alda', 'alda@gmail.com', '$2y$10$FlpdWZGeSPLosqmF6s/mWe/GgmcDirMDc9/DEuzfhQNKL4mmg85m6', '081277803158', 'Di kota mana Anda lahir?', 'kamang', 'pelanggan', 'Patenggangan');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_pesanan` (`id_pesanan`),
  ADD KEY `id_menu` (`id_menu`);

--
-- Indeks untuk tabel `menu`
--
ALTER TABLE `menu`
  ADD PRIMARY KEY (`id_menu`),
  ADD KEY `id_toko` (`id_toko`);

--
-- Indeks untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD UNIQUE KEY `id_pesanan` (`id_pesanan`);

--
-- Indeks untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id_pesanan`),
  ADD UNIQUE KEY `no_nota` (`no_nota`),
  ADD KEY `id_user` (`id_user`);

--
-- Indeks untuk tabel `profil_toko`
--
ALTER TABLE `profil_toko`
  ADD PRIMARY KEY (`id_toko`),
  ADD KEY `id_admin` (`id_admin`);

--
-- Indeks untuk tabel `ulasan`
--
ALTER TABLE `ulasan`
  ADD PRIMARY KEY (`id_ulasan`),
  ADD UNIQUE KEY `id_pesanan` (`id_pesanan`),
  ADD KEY `id_user` (`id_user`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `menu`
--
ALTER TABLE `menu`
  MODIFY `id_menu` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id_pembayaran` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `id_pesanan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `profil_toko`
--
ALTER TABLE `profil_toko`
  MODIFY `id_toko` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `ulasan`
--
ALTER TABLE `ulasan`
  MODIFY `id_ulasan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD CONSTRAINT `detail_pesanan_ibfk_1` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE,
  ADD CONSTRAINT `detail_pesanan_ibfk_2` FOREIGN KEY (`id_menu`) REFERENCES `menu` (`id_menu`);

--
-- Ketidakleluasaan untuk tabel `menu`
--
ALTER TABLE `menu`
  ADD CONSTRAINT `menu_ibfk_1` FOREIGN KEY (`id_toko`) REFERENCES `profil_toko` (`id_toko`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `pembayaran_ibfk_1` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `pesanan_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `profil_toko`
--
ALTER TABLE `profil_toko`
  ADD CONSTRAINT `profil_toko_ibfk_1` FOREIGN KEY (`id_admin`) REFERENCES `users` (`id_user`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `ulasan`
--
ALTER TABLE `ulasan`
  ADD CONSTRAINT `ulasan_ibfk_1` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE,
  ADD CONSTRAINT `ulasan_ibfk_2` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
