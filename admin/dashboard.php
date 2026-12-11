<?php
require_once '../config/koneksi.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

if (!isset($_SESSION['status_dapur'])) {
    $_SESSION['status_dapur'] = 'buka';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status_dapur'])) {
    $_SESSION['status_dapur'] = ($_SESSION['status_dapur'] === 'buka') ? 'tutup' : 'buka';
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

$kolom_detail = [];
try {
    $res_kd = mysqli_query($conn, "SHOW COLUMNS FROM detail_pesanan");
    if ($res_kd) {
        while ($c = mysqli_fetch_assoc($res_kd)) {
            $kolom_detail[] = $c['Field'];
        }
    }
} catch (Throwable $e) {
}

$col_total  = in_array('total_harga', $kolom_pesanan) ? 'total_harga' : (in_array('total_bayar', $kolom_pesanan) ? 'total_bayar' : 'total');
$col_status = in_array('status_pesanan', $kolom_pesanan) ? 'status_pesanan' : 'status';
$col_tgl    = in_array('created_at', $kolom_pesanan) ? 'created_at' : (in_array('tanggal_pesan', $kolom_pesanan) ? 'tanggal_pesan' : 'tgl_pesan');
$col_acara  = in_array('tanggal_acara', $kolom_pesanan) ? 'tanggal_acara' : 'tgl_acara';
$col_jam    = in_array('jam_acara', $kolom_pesanan) ? 'jam_acara' : 'waktu_acara';
$col_alamat = in_array('alamat_pengiriman', $kolom_pesanan) ? 'alamat_pengiriman' : 'alamat_kirim';
$col_qty    = in_array('jumlah', $kolom_detail) ? 'jumlah' : 'qty';

$status_dapur_buka = ($_SESSION['status_dapur'] === 'buka');
$nama_admin = !empty($_SESSION['nama_lengkap']) ? $_SESSION['nama_lengkap'] : 'Admin Njam Njam';

$total_omset = 0;
try {
    $q_omset = mysqli_query($conn, "SELECT SUM($col_total) AS total FROM pesanan WHERE MONTH($col_tgl) = MONTH(CURRENT_DATE()) AND YEAR($col_tgl) = YEAR(CURRENT_DATE()) AND $col_status != 'Dibatalkan'");
    if ($q_omset && $row_omset = mysqli_fetch_assoc($q_omset)) {
        $total_omset = (float) ($row_omset['total'] ?? 0);
    }
} catch (Throwable $e) {
}

$jumlah_diproses = 0;
try {
    $q_proses = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM pesanan WHERE $col_status IN ('Menunggu Pembayaran', 'Menunggu Konfirmasi', 'Diproses', 'Pending')");
    if ($q_proses && $row_proses = mysqli_fetch_assoc($q_proses)) {
        $jumlah_diproses = (int) ($row_proses['jml'] ?? 0);
    }
} catch (Throwable $e) {
}

$menu_terlaris = 'Belum ada data';
try {
    $q_laris = mysqli_query($conn, "SELECT m.nama_menu, SUM(dp.$col_qty) AS total_porsi FROM detail_pesanan dp JOIN menu m ON dp.id_menu = m.id_menu GROUP BY dp.id_menu ORDER BY total_porsi DESC LIMIT 1");
    if ($q_laris && $row_laris = mysqli_fetch_assoc($q_laris)) {
        if (!empty($row_laris['nama_menu'])) {
            $menu_terlaris = $row_laris['nama_menu'];
        }
    }
} catch (Throwable $e) {
}

$pesanan_terbaru = [];
try {
    $q_pesanan = mysqli_query($conn, "SELECT p.*, u.nama_lengkap AS nama_pelanggan FROM pesanan p LEFT JOIN users u ON p.id_user = u.id_user ORDER BY p.id_pesanan DESC LIMIT 5");
    if ($q_pesanan && mysqli_num_rows($q_pesanan) > 0) {
        while ($row = mysqli_fetch_assoc($q_pesanan)) {
            $id_p = (int) $row['id_pesanan'];
            $pesanan_terbaru[] = [
                'kode'      => $row['kode_pesanan'] ?? ('ORD-' . str_pad($id_p, 4, '0', STR_PAD_LEFT)),
                'pelanggan' => $row['nama_pelanggan'] ?? 'Pelanggan',
                'total'     => (float) ($row[$col_total] ?? 0),
                'status'    => $row[$col_status] ?? 'Diproses'
            ];
        }
    }
} catch (Throwable $e) {
}

$agenda_hari_ini = 'Belum ada jadwal pengiriman untuk hari ini.';
try {
    $q_agenda = mysqli_query($conn, "SELECT p.$col_jam AS jam, p.$col_alamat AS alamat, SUM(dp.$col_qty) AS porsi, MAX(m.nama_menu) AS menu FROM pesanan p LEFT JOIN detail_pesanan dp ON p.id_pesanan = dp.id_pesanan LEFT JOIN menu m ON dp.id_menu = m.id_menu WHERE DATE(p.$col_acara) = CURDATE() AND p.$col_status != 'Dibatalkan' GROUP BY p.id_pesanan ORDER BY p.$col_jam ASC LIMIT 1");
    if ($q_agenda && $row_ag = mysqli_fetch_assoc($q_agenda)) {
        if (!empty($row_ag['menu'])) {
            $jam_tampil = !empty($row_ag['jam']) ? substr($row_ag['jam'], 0, 5) . ' WIB' : '-';
            $porsi_tampil = (int) ($row_ag['porsi'] ?? 0);
            $alamat_tampil = !empty($row_ag['alamat']) ? $row_ag['alamat'] : '-';
            $agenda_hari_ini = $jam_tampil . ' — ' . $porsi_tampil . ' Porsi ' . $row_ag['menu'] . ' ke ' . $alamat_tampil;
        }
    }
} catch (Throwable $e) {
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Njam Njam Kitchen</title>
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
                    <a href="dashboard.php" class="admin-nav-link active">
                        <span>📊</span>
                        <span>Dashboard</span>
                    </a>
                    <a href="pesanan.php" class="admin-nav-link">
                        <span>🛍️</span>
                        <span>Pesanan Masuk (<?php echo $jumlah_diproses; ?>)</span>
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
                    <h1>Halo, <?php echo htmlspecialchars($nama_admin); ?></h1>
                    <p>Ringkasan aktivitas dapur dan katering bulan ini.</p>
                </div>

                <form method="POST" action="">
                    <button type="submit" name="toggle_status_dapur" class="status-pill <?php echo $status_dapur_buka ? 'is-open' : 'is-closed'; ?>">
                        <span><?php echo $status_dapur_buka ? '● Dapur Buka Terima Order' : '● Dapur Tutup Sementara'; ?></span>
                    </button>
                </form>
            </div>

            <section class="summary-grid">
                <div class="summary-card">
                    <div class="summary-icon-box">💰</div>
                    <div>
                        <div class="summary-title">Omset Bulan Ini</div>
                        <div class="summary-value">Rp <?php echo number_format($total_omset, 0, ',', '.'); ?></div>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon-box amber">📦</div>
                    <div>
                        <div class="summary-title">Pesanan Perlu Diproses</div>
                        <div class="summary-value"><?php echo $jumlah_diproses; ?> Pesanan</div>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon-box sage">🏆</div>
                    <div>
                        <div class="summary-title">Menu Terlaris</div>
                        <div class="summary-value"><?php echo htmlspecialchars($menu_terlaris); ?></div>
                    </div>
                </div>
            </section>

            <section class="dashboard-bottom-grid">
                <div class="card">
                    <div class="card-header">
                        <span>Ringkasan Pesanan Terbaru</span>
                        <a href="pesanan.php" class="link-all">Lihat Semua →</a>
                    </div>
                    <div class="table-wrap">
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Pelanggan</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($pesanan_terbaru)): ?>
                                    <?php foreach ($pesanan_terbaru as $item): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($item['kode']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($item['pelanggan']); ?></td>
                                            <td>Rp <?php echo number_format($item['total'], 0, ',', '.'); ?></td>
                                            <td><span class="badge-status"><?php echo htmlspecialchars($item['status']); ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" style="text-align:center; color:#6B6560;">Belum ada pesanan masuk.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <span>Jadwal Kirim Hari Ini</span>
                        <a href="pesanan.php?filter=jadwal" class="link-all">Detail Jadwal →</a>
                    </div>
                    <div class="agenda-highlight">
                        <h3>Agenda Dapur Hari Ini</h3>
                        <p><?php echo htmlspecialchars($agenda_hari_ini); ?></p>
                    </div>
                </div>
            </section>
        </main>
    </div>
</body>
</html>