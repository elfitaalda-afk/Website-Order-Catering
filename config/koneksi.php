<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_name('NJAM_NJAM_SESSION');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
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
    die("Koneksi ke basis data gagal. Silakan periksa konfigurasi server.");
}

mysqli_set_charset($conn, "utf8mb4");
$GLOBALS['conn'] = $conn;
?>