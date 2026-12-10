<?php
// Hitung jumlah jenis item di keranjang belanja
$jumlah_keranjang = 0;
if (isset($_SESSION['keranjang']) && is_array($_SESSION['keranjang'])) {
    $jumlah_keranjang = count($_SESSION['keranjang']);
}

$role_user = $_SESSION['role'] ?? 'tamu';
$nama_user = $_SESSION['nama_lengkap'] ?? '';
?>

<nav class="navbar">
    <div class="container navbar-container">
        <a href="<?= ($role_user === 'admin') ? BASE_URL . '/admin/dashboard.php' : BASE_URL . '/index.php'; ?>" class="navbar-brand">
            🍱 <span>Njam Njam Kitchen</span>
        </a>

        <button class="navbar-toggle" id="navbarToggle" aria-label="Buka Menu">☰</button>

        <ul class="navbar-menu" id="navbarMenu">
            <?php if ($role_user === 'admin') : ?>
                <!-- Menu Navigasi Admin -->
                <li><a href="<?= BASE_URL; ?>/admin/dashboard.php">Dashboard</a></li>
                <li><a href="<?= BASE_URL; ?>/admin/pesanan.php">Pesanan</a></li>
                <li><a href="<?= BASE_URL; ?>/admin/menu.php">Menu</a></li>
                <li><a href="<?= BASE_URL; ?>/admin/laporan.php">Laporan</a></li>
                <li><a href="<?= BASE_URL; ?>/admin/ulasan.php">Ulasan</a></li>
                <li><a href="<?= BASE_URL; ?>/admin/profil_toko.php">Profil Toko</a></li>
                <li><a href="<?= BASE_URL; ?>/logout.php" class="btn-nav-logout" onclick="return confirm('Yakin ingin keluar dari akun Admin?')">Keluar</a></li>

            <?php elseif ($role_user === 'pelanggan') : ?>
                <!-- Menu Navigasi Pelanggan -->
                <li><a href="<?= BASE_URL; ?>/index.php">Beranda & Menu</a></li>
                <li>
                    <a href="<?= BASE_URL; ?>/pelanggan/keranjang.php" class="nav-cart-link">
                        Keranjang 
                        <?php if ($jumlah_keranjang > 0) : ?>
                            <span class="badge-cart"><?= $jumlah_keranjang; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li><a href="<?= BASE_URL; ?>/pelanggan/pesanan_saya.php">Pesanan Saya</a></li>
                <li class="nav-user-info">Halo, <strong><?= htmlspecialchars(explode(' ', $nama_user)[0]); ?></strong></li>
                <li><a href="<?= BASE_URL; ?>/logout.php" class="btn-nav-logout" onclick="return confirm('Yakin ingin keluar?')">Keluar</a></li>

            <?php else : ?>
                <!-- Menu Navigasi Pengunjung (Belum Login) -->
                <li><a href="<?= BASE_URL; ?>/index.php">Beranda</a></li>
                <li><a href="<?= BASE_URL; ?>/index.php#katalog-menu">Katalog Menu</a></li>
                <li><a href="<?= BASE_URL; ?>/index.php#ulasan-pelanggan">Ulasan</a></li>
                <li><a href="<?= BASE_URL; ?>/login.php" class="btn-nav-login">Masuk</a></li>
                <li><a href="<?= BASE_URL; ?>/register.php" class="btn-nav-register">Daftar</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>