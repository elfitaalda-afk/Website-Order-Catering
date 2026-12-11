<?php
$halaman_aktif = basename($_SERVER['PHP_SELF']);
$halaman_auth  = ['login.php', 'register.php', 'lupa_password.php'];

if (!in_array($halaman_aktif, $halaman_auth)) :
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
                    <circle cx="32" cy="14" r="10" fill="#FDBA74" stroke="#431407" stroke-width="2.5"/>
                    <circle cx="48" cy="24" r="10" fill="#FDBA74" stroke="#431407" stroke-width="2.5"/>
                    <circle cx="44" cy="43" r="10" fill="#FDBA74" stroke="#431407" stroke-width="2.5"/>
                    <circle cx="20" cy="43" r="10" fill="#FDBA74" stroke="#431407" stroke-width="2.5"/>
                    <circle cx="16" cy="24" r="10" fill="#FDBA74" stroke="#431407" stroke-width="2.5"/>
                    <circle cx="32" cy="31" r="9" fill="#FDE047" stroke="#431407" stroke-width="2.5"/>
                </svg>
            </div>
            <div class="brand-title">
                <span>Aldaura</span>
                <span>Space</span>
                <small class="brand-sub">Catering & Kitchen</small>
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
                    <small>(Aktif & Jelas)</small>
                </span>
            </a>

            <a href="<?php echo BASE_URL; ?>/pelanggan/pesanan_saya.php" class="nav-item">
                <span class="nav-icon">📅</span>
                <span>Jadwal Acara</span>
            </a>

            <a href="<?php echo BASE_URL; ?>/pelanggan/profil.php" class="nav-item <?php echo ($halaman_aktif === 'profil.php') ? 'active' : ''; ?>">
                <span class="nav-icon">👤</span>
                <span>Profil Saya</span>
            </a>
        </nav>
    </div>

    <?php if (isset($_SESSION['id_user'])): ?>
        <a href="<?php echo BASE_URL; ?>/logout.php" class="btn-keluar" onclick="return confirm('Yakin ingin keluar dari akun?')">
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
<?php endif; ?>
<main class="main-content">