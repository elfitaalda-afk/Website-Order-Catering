<?php
// Memulai session jika belum aktif (untuk login & keranjang belanja)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Mengatur zona waktu ke WIB agar perhitungan jam bayar & jadwal acara akurat
date_default_timezone_set('Asia/Jakarta');

// URL utama website (sesuaikan jika nama folder di htdocs berbeda)
define('BASE_URL', 'http://localhost/Website-Order-Catering');

// Konfigurasi koneksi database MySQL XAMPP
$host     = "localhost";
$username = "root";
$password = "";
$database = "db_njam_njam_kitchen";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Koneksi ke database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");
?>