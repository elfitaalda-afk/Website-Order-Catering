<?php
$halaman_aktif = basename($_SERVER['PHP_SELF']);
$total_keranjang = 0;

if (!empty($_SESSION['keranjang']) && is_array($_SESSION['keranjang'])) {
    foreach ($_SESSION['keranjang'] as $item) {
        if (is_array($item)) {
            $total_keranjang += (int) ($item['jumlah'] ?? ($item['qty'] ?? 1));
        } else {
            $total_keranjang += (int) $item;
        }
    }
}
?>
<aside class="sidebar">
    <div>
        <div class="brand-box">
            <div class="brand-flower" aria-hidden="true">
                <svg viewBox="0 0 64 64" width="44" height="44">
                    <circle cx="32" cy="14" r="10" fill="#F9A8D4" stroke="#1E293B" stroke-width="2.5"/>
                    <circle cx="48" cy="24" r="10" fill="#F9A8D4" stroke="#1E293B" stroke-width="2.5"/>
                    <circle cx="44" cy="43" r="10" fill="#F9A8D4" stroke="#1E293B" stroke-width="2.5"/>
                    <circle cx="20" cy="43" r="10" fill="#F9A8D4" stroke="#1E293B" stroke-width="2.5"/>
                    <circle cx="16" cy="24" r="10" fill="#F9A8D4" stroke="#1E293B" stroke-width="2.5"/>
                    <circle cx="32" cy="31" r="9" fill="#FDE047" stroke="#1E293B" stroke-width="2.5"/>
                </svg>
            </div>
            <div class="brand-title">
                <span>Aldaura</span>
                <span>Space</span>
            </div>
        </div>

        <nav class="nav-list">
            <a href="<?php echo BASE_URL; ?>/index.php" class="nav-item <?php echo ($halaman_aktif === 'index.php') ? 'active' : ''; ?>">
                <span class="nav-icon">🏠</span>
                <span>Beranda<?php echo ($halaman_aktif === 'index.php') ? ' (Aktif)' : ''; ?></span>
            </a>

            <a href="<?php echo BASE_URL; ?>/pelanggan/keranjang.php" class="nav-item <?php echo ($halaman_aktif === 'keranjang.php' || $halaman_aktif === 'checkout.php') ? 'active' : ''; ?>">
                <span class="nav-icon">🛒</span>
                <span>Keranjang</span>
                <?php if ($total_keranjang > 0): ?>
                    <span class="badge-count"><?php echo $total_keranjang; ?></span>
                <?php endif; ?>
            </a>

            <a href="<?php echo BASE_URL; ?>/pelanggan/pesanan_saya.php" class="nav-item <?php echo ($halaman_aktif === 'pesanan_saya.php' || $halaman_aktif === 'detail_pesanan.php' || $halaman_aktif === 'beri_ulasan.php') ? 'active' : ''; ?>">
                <span class="nav-icon">📦</span>
                <span>Pesanan Saya</span>
            </a>

            <a href="<?php echo BASE_URL; ?>/index.php#lokasi-dapur" class="nav-item" onclick="if(typeof sorotLokasiDapur === 'function'){ sorotLokasiDapur(); }">
                <span class="nav-icon">📍</span>
                <span class="nav-text-stack">
                    <strong>Lokasi Dapur</strong>
                    <small>(Aktif &amp; Jelas)</small>
                </span>
            </a>

            <a href="<?php echo BASE_URL; ?>/pelanggan/pesanan_saya.php" class="nav-item">
                <span class="nav-icon">📅</span>
                <span>Jadwal</span>
            </a>

            <a href="<?php echo BASE_URL; ?>/pelanggan/profil.php" class="nav-item <?php echo ($halaman_aktif === 'profil.php') ? 'active' : ''; ?>">
                <span class="nav-icon">👤</span>
                <span>Profil</span>
            </a>
        </nav>
    </div>

    <?php if (isset($_SESSION['user_id'])): ?>
        <a href="<?php echo BASE_URL; ?>/logout.php" class="btn-keluar">
            <span>🚪</span>
            <span>Keluar</span>
        </a>
    <?php else: ?>
        <a href="<?php echo BASE_URL; ?>/login.php" class="btn-keluar">
            <span>🔑</span>
            <span>Masuk</span>
        </a>
    <?php endif; ?>
</aside>
<main class="main-content">