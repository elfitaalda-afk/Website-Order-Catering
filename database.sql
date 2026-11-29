CREATE DATABASE IF NOT EXISTS db_njam_njam_kitchen;
USE db_njam_njam_kitchen;

-- 1. Tabel users (Manajemen Akun & Keamanan)
CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    no_whatsapp VARCHAR(20),
    pertanyaan_keamanan VARCHAR(150) COMMENT 'Untuk fitur Lupa Password',
    jawaban_keamanan VARCHAR(100),
    role ENUM('pelanggan', 'admin') DEFAULT 'pelanggan'
) ENGINE=InnoDB;

-- 2. Tabel profil_toko (Identitas & Aturan Kapasitas Dapur)
CREATE TABLE profil_toko (
    id_toko INT AUTO_INCREMENT PRIMARY KEY,
    id_admin INT NOT NULL,
    nama_toko VARCHAR(100) DEFAULT 'Njam Njam Kitchen',
    deskripsi_profil TEXT,
    alamat_lengkap TEXT,
    link_google_maps VARCHAR(255),
    jadwal_buka VARCHAR(100),
    minimal_hari_pesan INT DEFAULT 1 COMMENT 'Aturan order minimal H-1',
    kuota_porsi_harian INT DEFAULT 100 COMMENT 'Batas maksimal porsi masak per hari',
    batas_jam_bayar INT DEFAULT 2 COMMENT 'Batas waktu bayar sebelum otomatis batal',
    status_toko ENUM('Buka', 'Tutup') DEFAULT 'Buka',
    FOREIGN KEY (id_admin) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. Tabel menu (Katalog Paket Katering)
CREATE TABLE menu (
    id_menu INT AUTO_INCREMENT PRIMARY KEY,
    id_toko INT NOT NULL,
    nama_menu VARCHAR(100) NOT NULL,
    kategori VARCHAR(50),
    deskripsi TEXT,
    minimal_porsi INT DEFAULT 10,
    harga_satuan INT NOT NULL,
    foto_menu VARCHAR(255),
    status_menu ENUM('Tersedia', 'Habis') DEFAULT 'Tersedia',
    FOREIGN KEY (id_toko) REFERENCES profil_toko(id_toko) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Tabel pesanan (Transaksi Utama & Logistik Acara)
CREATE TABLE pesanan (
    id_pesanan INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    no_nota VARCHAR(30) NOT NULL UNIQUE,
    tanggal_pesan DATETIME NOT NULL,
    batas_waktu_bayar DATETIME NOT NULL COMMENT 'Mencegah kuota ketahan pesanan belum bayar',
    tanggal_acara DATE NOT NULL,
    jam_kirim TIME NOT NULL,
    metode_ambil ENUM('Diantar Kurir', 'Ambil di Toko') NOT NULL,
    alamat_pengiriman TEXT,
    catatan_acara TEXT,
    diskon_voucher INT DEFAULT 0,
    total_bayar INT NOT NULL,
    status_pesanan ENUM('Menunggu Bayar', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan') DEFAULT 'Menunggu Bayar',
    alasan_batal TEXT COMMENT 'Diisi jika pesanan dibatalkan sebelum diproses',
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Tabel detail_pesanan (Rincian Item per Transaksi)
CREATE TABLE detail_pesanan (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_pesanan INT NOT NULL,
    id_menu INT NOT NULL,
    jumlah_porsi INT NOT NULL,
    harga_saat_pesan INT NOT NULL,
    subtotal INT NOT NULL,
    FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE,
    FOREIGN KEY (id_menu) REFERENCES menu(id_menu) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 6. Tabel pembayaran (Verifikasi Bukti Transfer)
CREATE TABLE pembayaran (
    id_pembayaran INT AUTO_INCREMENT PRIMARY KEY,
    id_pesanan INT NOT NULL UNIQUE,
    metode_bayar VARCHAR(50),
    jumlah_bayar INT NOT NULL,
    bukti_transfer VARCHAR(255),
    tanggal_bayar DATETIME,
    status_verifikasi ENUM('Menunggu', 'Valid', 'Ditolak') DEFAULT 'Menunggu',
    FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. Tabel ulasan (Testimoni Terverifikasi & Moderasi Admin)
CREATE TABLE ulasan (
    id_ulasan INT AUTO_INCREMENT PRIMARY KEY,
    id_pesanan INT NOT NULL UNIQUE,
    id_user INT NOT NULL,
    rating_makanan INT NOT NULL,
    rating_pelayanan INT NOT NULL,
    komentar TEXT,
    tanggal_ulasan DATETIME NOT NULL,
    balasan_admin TEXT,
    status_tampil ENUM('Tampil', 'Disembunyikan') DEFAULT 'Tampil',
    FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==========================================================
-- DATA AWAL (Agar Admin, Profil Toko, & Katalog Langsung Siap)
-- ==========================================================

-- Akun Admin Default (Email: admin@njamnjam.com | Password: password)
INSERT INTO users (nama_lengkap, email, password, no_whatsapp, pertanyaan_keamanan, jawaban_keamanan, role) VALUES
('Admin Njam Njam', 'admin@njamnjam.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081234567890', 'Apa nama katering ini?', 'njam njam kitchen', 'admin');

-- Profil Toko Default
INSERT INTO profil_toko (id_admin, nama_toko, deskripsi_profil, alamat_lengkap, link_google_maps, jadwal_buka, minimal_hari_pesan, kuota_porsi_harian, batas_jam_bayar, status_toko) VALUES
(1, 'Njam Njam Kitchen', 'Layanan katering rumahan higienis dan lezat untuk acara syukuran, rapat kantor, ulang tahun, hingga kumpul keluarga besar.', 'Jl. Prof. Dr. Hamka No. 45, Air Tawar, Padang', 'https://maps.google.com', 'Senin - Minggu (07.00 - 20.00 WIB)', 1, 100, 2, 'Buka');

-- Contoh Data Menu Awal
INSERT INTO menu (id_toko, nama_menu, kategori, deskripsi, minimal_porsi, harga_satuan, foto_menu, status_menu) VALUES
(1, 'Paket Nasi Kotak Ayam Bakar Madu', 'Nasi Kotak', 'Nasi putih pulen, ayam bakar madu ukuran besar, sambal terasi, lalapan segar, tempe orek, dan kerupuk.', 10, 25000, '', 'Tersedia'),
(1, 'Paket Prasmanan Nusantara Hemat', 'Prasmanan', 'Menu lengkap prasmanan: Nasi putih, rendang daging/ayam gulai, capcay sayur, perkedel kentang, kerupuk, dan buah potong.', 25, 38000, '', 'Tersedia'),
(1, 'Healthy Bento Diet Rendah Kalori', 'Healthy', 'Nasi merah organik, dada ayam panggang herb, brokoli rebus, jagung manis, dan saus wijen sangrai.', 10, 30000, '', 'Tersedia'),
(1, 'Snack Box Acara Rapat (3 Kue + Air)', 'Snack Box', 'Isi 3 kue pilihan (risoles mayo, brownies kukus, lemper ayam) ditambah air mineral gelas dalam kotak eksklusif.', 15, 15000, '', 'Tersedia');