<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_name('NJAM_NJAM_SESSION');
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

define('BASE_URL', 'http://localhost/Website-Order-Catering');

$host     = "127.0.0.1";
$username = "root";
$password = "";
$database = "db_njam_njam_kitchen";
$port     = 3306;

$conn = mysqli_connect($host, $username, $password, $database, $port);

if (!$conn) {
    die("Koneksi ke database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");
?>