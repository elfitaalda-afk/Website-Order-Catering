<?php
require_once '../config/koneksi.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$daftar_pelanggan = [];
$q = mysqli_query($conn, "SELECT u.*, (SELECT COUNT(*) FROM pesanan p WHERE p.id_user = u.id_user) AS jumlah_order FROM users u WHERE u.role = 'pelanggan' ORDER BY u.id_user DESC");
if ($q) {
    while ($row = mysqli_fetch_assoc($q)) {
        $daftar_pelanggan[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pelanggan - Njam Njam Kitchen</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css?v=3">
</head>
<body>
    <div class="admin-wrapper">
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
                    <a href="dashboard.php" class="admin-nav-link">
                        <span>📊</span>
                        <span>Dashboard</span>
                    </a>
                    <a href="pesanan.php" class="admin-nav-link">
                        <span>🛍️</span>
                        <span>Pesanan Masuk</span>
                    </a>
                    <a href="menu.php" class="admin-nav-link">
                        <span>🍱</span>
                        <span>Kelola Menu</span>
                    </a>
                    <a href="pesanan.php?filter=jadwal" class="admin-nav-link">
                        <span>📅</span>
                        <span>Jadwal Produksi & Kirim</span>
                    </a>
                    <a href="pelanggan.php" class="admin-nav-link active">
                        <span>👥</span>
                        <span>Data Pelanggan</span>
                    </a>
                    <a href="laporan.php" class="admin-nav-link">
                        <span>💰</span>
                        <span>Laporan Keuangan</span>
                    </a>
                </nav>
            </div>

            <a href="../logout.php" class="btn-admin-logout">
                <span>🚪</span>
                <span>Keluar</span>
            </a>
        </aside>

        <main class="admin-main">
            <div class="page-topbar">
                <div>
                    <h1>Data Pelanggan</h1>
                    <p>Daftar pelanggan yang terdaftar di Njam Njam Kitchen.</p>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <span>Pelanggan Terdaftar (<?php echo count($daftar_pelanggan); ?>)</span>
                </div>

                <div class="table-wrap">
                    <table class="orders-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Lengkap</th>
                                <th>Email</th>
                                <th>No. WhatsApp</th>
                                <th>Total Pesanan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($daftar_pelanggan)): ?>
                                <?php $no = 1; foreach ($daftar_pelanggan as $p): ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td><strong><?php echo htmlspecialchars($p['nama_lengkap'] ?? '-'); ?></strong></td>
                                        <td><?php echo htmlspecialchars($p['email'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($p['no_whatsapp'] ?? '-'); ?></td>
                                        <td><span class="badge-status badge-sage"><?php echo (int) ($p['jumlah_order'] ?? 0); ?> Pesanan</span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align:center; color:#6B6560;">Belum ada pelanggan yang mendaftar.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>