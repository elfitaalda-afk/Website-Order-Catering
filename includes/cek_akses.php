<?php
// Pastikan user sudah login
function wajibLogin() {
    if (!isset($_SESSION['id_user'])) {
        $_SESSION['pesan_error'] = "Silakan login terlebih dahulu untuk mengakses halaman ini.";
        header("Location: " . BASE_URL . "/login.php");
        exit;
    }
}

// Khusus halaman Pelanggan
function wajibPelanggan() {
    wajibLogin();
    if ($_SESSION['role'] !== 'pelanggan') {
        header("Location: " . BASE_URL . "/admin/dashboard.php");
        exit;
    }
}

// Khusus halaman Admin
function wajibAdmin() {
    wajibLogin();
    if ($_SESSION['role'] !== 'admin') {
        header("Location: " . BASE_URL . "/index.php");
        exit;
    }
}
?>