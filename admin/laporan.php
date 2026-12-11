<?php
require_once '../config/koneksi.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$kolom_pesanan = [];
try {
    $res_kp = mysqli_query($conn, "SHOW COLUMNS FROM pesanan");
    if ($res_kp) {
        while ($c = mysqli_fetch_assoc($res_kp)) {
            $kolom_pesanan[] = $c['Field'];
        }
    }
} catch (Throwable $e) {
}

$col_total  = in_array('total_harga', $kolom_pesanan) ? 'total_harga' : (in_array('total_bayar', $kolom_pesanan) ? 'total_bayar' : 'total');
$col_status = in_array('status_pesanan', $kolom_pesanan) ? 'status_pesanan' : 'status';
$col_tgl    = in_array('created_at', $kolom_pesanan) ? 'created_at' : (in_array('tanggal_pesan', $kolom_pesanan) ? 'tanggal_pesan' : 'tgl_pesan');

$tanggal_pilih = $_GET['tanggal'] ?? date('Y-m-d');
$tanggal_esc = mysqli_real_escape_string($conn, $tanggal_pilih);

$transaksi_harian = [];
$total_pendapatan_hari = 0;

$q_lap = mysqli_query($conn, "SELECT p.*, u.nama_lengkap FROM pesanan p LEFT JOIN users u ON p.id_user = u.id_user WHERE DATE(p.$col_tgl) = '$tanggal_esc' AND p.$col_status != 'Dibatalkan' ORDER BY p.id_pesanan DESC");
if ($q_lap) {
    while ($row = mysqli_fetch_assoc($q_lap)) {
        $nominal = (float) ($row[$col_total] ?? 0);
        $total_pendapatan_hari += $nominal;
        $transaksi_harian[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan - Njam Njam Kitchen</title>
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
                    <a href="pelanggan.php" class="admin-nav-link">
                        <span>👥</span>
                        <span>Data Pelanggan</span>
                    </a>
                    <a href="laporan.php" class="admin-nav-link active">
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
                    <h1>Laporan Keuangan Harian</h1>
                    <p>Total penghasilan berdasarkan seluruh pendapatan katering pada tanggal dipilih.</p>
                </div>

                <form method="GET" action="laporan.php" style="display:flex; gap:8px; align-items:center;">
                    <input type="date" name="tanggal" class="form-control" value="<?php echo htmlspecialchars($tanggal_pilih); ?>">
                    <button type="submit" class="btn btn-primary">Tampilkan</button>
                </form>
            </div>

            <section class="summary-grid" style="grid-template-columns: repeat(2, minmax(0, 1fr));">
                <div class="summary-card">
                    <div class="summary-icon-box sage">💵</div>
                    <div>
                        <div class="summary-title">Total Pendapatan (<?php echo date('d M Y', strtotime($tanggal_pilih)); ?>)</div>
                        <div class="summary-value">Rp <?php echo number_format($total_pendapatan_hari, 0, ',', '.'); ?></div>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon-box">🧾</div>
                    <div>
                        <div class="summary-title">Jumlah Transaksi Masuk</div>
                        <div class="summary-value"><?php echo count($transaksi_harian); ?> Pesanan</div>
                    </div>
                </div>
            </section>

            <div class="card">
                <div class="card-header">
                    <span>Rincian Pendapatan Tanggal <?php echo date('d M Y', strtotime($tanggal_pilih)); ?></span>
                </div>

                <div class="table-wrap">
                    <table class="orders-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kode Pesanan</th>
                                <th>Pelanggan</th>
                                <th>Status</th>
                                <th>Pendapatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($transaksi_harian)): ?>
                                <?php $no = 1; foreach ($transaksi_harian as $t): ?>
                                    <?php $kode = $t['kode_pesanan'] ?? ('ORD-' . str_pad((int) $t['id_pesanan'], 4, '0', STR_PAD_LEFT)); ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td><strong><?php echo htmlspecialchars($kode); ?></strong></td>
                                        <td><?php echo htmlspecialchars($t['nama_lengkap'] ?? 'Pelanggan'); ?></td>
                                        <td><span class="badge-status badge-sage"><?php echo htmlspecialchars($t[$col_status] ?? '-'); ?></span></td>
                                        <td><strong>Rp <?php echo number_format((float) ($t[$col_total] ?? 0), 0, ',', '.'); ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align:center; color:#6B6560;">Belum ada pendapatan masuk pada tanggal <?php echo date('d M Y', strtotime($tanggal_pilih)); ?>.</td>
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