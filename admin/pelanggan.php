<?php
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$daftar_pelanggan = [];
$query = @mysqli_query($conn, "SELECT * FROM users WHERE role = 'pelanggan' ORDER BY id_user DESC");
if ($query && mysqli_num_rows($query) > 0) {
    while ($row = mysqli_fetch_assoc($query)) {
        $daftar_pelanggan[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pelanggan - Aldaura Space</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <div class="admin-wrapper">
        <aside class="admin-sidebar">
            <div>
                <div class="sidebar-brand">
                    <div class="brand-text">
                        <strong>Aldaura Space</strong>
                        <span>Panel Pengelola &amp; Dapur</span>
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
                        <span>Kelola Menu Katering</span>
                    </a>
                    <a href="pesanan.php?filter=jadwal" class="admin-nav-link">
                        <span>📅</span>
                        <span>Jadwal Produksi &amp; Kirim</span>
                    </a>
                    <a href="pelanggan.php" class="admin-nav-link active">
                        <span>👥</span>
                        <span>Data Pelanggan (Aktif)</span>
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
            <div class="container">
                <div class="card">
                    <div class="card-header">👥 Data Pelanggan Terdaftar</div>
                    <div class="table-box">
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Pelanggan</th>
                                    <th>Email</th>
                                    <th>No. WhatsApp</th>
                                    <th>Alamat</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($daftar_pelanggan)): ?>
                                    <?php $no = 1; foreach ($daftar_pelanggan as $p): ?>
                                        <tr>
                                            <td><?php echo $no++; ?></td>
                                            <td><strong><?php echo htmlspecialchars($p['nama'] ?? '-'); ?></strong></td>
                                            <td><?php echo htmlspecialchars($p['email'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($p['no_whatsapp'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($p['alamat'] ?? '-'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" style="text-align:center;">Belum ada pelanggan yang mendaftar.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>