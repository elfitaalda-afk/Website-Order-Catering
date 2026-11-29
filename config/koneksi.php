<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "njamnjam_db";

// Membuat koneksi ke database
$conn = mysqli_connect($host, $user, $pass, $db);

// Mengecek koneksi
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>