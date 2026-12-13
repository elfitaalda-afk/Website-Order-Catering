<?php
$halaman_sekarang = basename($_SERVER['PHP_SELF']);
$filter_sekarang  = $_GET['filter'] ?? '';
?>
<aside class="admin-sidebar">
    <div>
        <div class="sidebar-brand">
            <div class="brand-badge">🍲</div>
            <div class="brand-text">
                <strong>Njam Njam</strong>
                <span>Panel Admin Dapur</span>
            </div>
        </div>

        <nav class="admin-nav">
            <a href="dashboard.php" class="admin-nav-link <?php echo $halaman_sekarang === 'dashboard.php' ? 'active' : ''; ?>">
                📊 Dashboard
            </a>
            <a href="pesanan.php" class="admin-nav-link <?php echo ($halaman_sekarang === 'pesanan.php' && $filter_sekarang !== 'jadwal') || $halaman_sekarang === 'pesanan_detail.php' ? 'active' : ''; ?>">
                📋 Pesanan Masuk
            </a>
            <a href="menu.php" class="admin-nav-link <?php echo $halaman_sekarang === 'menu.php' ? 'active' : ''; ?>">
                🍱 Kelola Menu
            </a>
            <a href="pesanan.php?filter=jadwal" class="admin-nav-link <?php echo ($halaman_sekarang === 'pesanan.php' && $filter_sekarang === 'jadwal') ? 'active' : ''; ?>">
                📅 Jadwal Produksi &amp; Kirim
            </a>
            <a href="pelanggan.php" class="admin-nav-link <?php echo $halaman_sekarang === 'pelanggan.php' ? 'active' : ''; ?>">
                👥 Data Pelanggan
            </a>
            <a href="ulasan.php" class="admin-nav-link <?php echo $halaman_sekarang === 'ulasan.php' ? 'active' : ''; ?>">
                💬 Moderasi Ulasan
            </a>
            <a href="laporan.php" class="admin-nav-link <?php echo $halaman_sekarang === 'laporan.php' ? 'active' : ''; ?>">
                💰 Laporan Keuangan
            </a>
            <a href="profil_toko.php" class="admin-nav-link <?php echo $halaman_sekarang === 'profil_toko.php' ? 'active' : ''; ?>">
                ⚙️ Pengaturan Toko
            </a>
        </nav>
    </div>

    <a href="../logout.php" class="btn-admin-logout">🚪 Keluar</a>
</aside>