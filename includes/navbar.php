<?php
$halaman_sekarang = basename($_SERVER['PHP_SELF']);
$jumlah_keranjang = 0;

if (!empty($_SESSION['keranjang']) && is_array($_SESSION['keranjang'])) {
    foreach ($_SESSION['keranjang'] as $item_k) {
        if (is_array($item_k)) {
            $jumlah_keranjang += (int) ($item_k['jumlah'] ?? $item_k['qty'] ?? 1);
        } else {
            $jumlah_keranjang += (int) $item_k;
        }
    }
}
?>

<?php if (isset($_SESSION['id_user'])): ?>
<div class="app-frame">
    <aside class="sidebar">
        <div>
            <div class="brand-box">
                <div class="brand-logo" aria-hidden="true">🍲</div>
                <div class="brand-title">
                    <span>Njam-njam Kitchen</span>
                    <small>Alda & Aura &amp; space</small>
                </div>
            </div>

            <nav class="nav-list">
                <a href="<?php echo BASE_URL; ?>/index.php" class="nav-item <?php echo ($halaman_sekarang === 'index.php') ? 'active' : ''; ?>">
                    <span>🏠</span>
                    <span>Beranda</span>
                </a>

                <a href="<?php echo BASE_URL; ?>/pelanggan/keranjang.php" class="nav-item <?php echo ($halaman_sekarang === 'keranjang.php') ? 'active' : ''; ?>">
                    <span>🛒</span>
                    <span>Keranjang</span>
                    <?php if ($jumlah_keranjang > 0): ?>
                        <span class="badge-count"><?php echo $jumlah_keranjang; ?></span>
                    <?php endif; ?>
                </a>

                <a href="<?php echo BASE_URL; ?>/pelanggan/pesanan_saya.php" class="nav-item <?php echo in_array($halaman_sekarang, ['pesanan_saya.php', 'detail_pesanan.php', 'cetak_nota.php', 'beri_ulasan.php']) ? 'active' : ''; ?>">
                    <span>📦</span>
                    <span>Pesanan Saya</span>
                </a>

                <a href="<?php echo BASE_URL; ?>/pelanggan/lokasi.php" class="nav-item <?php echo ($halaman_sekarang === 'lokasi.php') ? 'active' : ''; ?>">
                    <span>📍</span>
                    <span>Lokasi Dapur</span>
                </a>

                <a href="<?php echo BASE_URL; ?>/pelanggan/profil.php" class="nav-item <?php echo ($halaman_sekarang === 'profil.php') ? 'active' : ''; ?>">
                    <span>👤</span>
                    <span>Profil Saya</span>
                </a>
            </nav>
        </div>

        <a href="<?php echo BASE_URL; ?>/logout.php" class="btn-keluar">
            <span>🚪</span>
            <span>Keluar</span>
        </a>
    </aside>

    <main class="main-content">
<?php else: ?>
<nav class="navbar">
    <a href="<?php echo BASE_URL; ?>/login.php" style="font-size:1.1rem; font-weight:800; color:#D95D39;">🍲 Njam-njam Kitchen</a>
    <div style="display:flex; gap:16px;">
        <a href="<?php echo BASE_URL; ?>/login.php">Masuk</a>
        <a href="<?php echo BASE_URL; ?>/register.php">Daftar</a>
    </div>
</nav>
<?php endif; ?>