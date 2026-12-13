<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../includes/cek_akses.php';
/** @var mysqli $conn */

wajibAdmin();
autoBatalPesananTelat($conn);

$toko = getProfilToko($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status_dapur'])) {
    wajibCsrf();
    $status_baru = (($toko['status_toko'] ?? 'Buka') === 'Buka') ? 'Tutup' : 'Buka';
    $stmt_st = mysqli_prepare($conn, "UPDATE profil_toko SET status_toko = ?");
    mysqli_stmt_bind_param($stmt_st, "s", $status_baru);
    mysqli_stmt_execute($stmt_st);
    mysqli_stmt_close($stmt_st);
    header("Location: dashboard.php");
    exit;
}

$status_dapur_buka = (($toko['status_toko'] ?? 'Buka') === 'Buka');
$nama_admin = !empty($_SESSION['nama_lengkap']) ? $_SESSION['nama_lengkap'] : 'Admin Njam Njam';

$q_omset = mysqli_query($conn, "SELECT COALESCE(SUM(total_bayar), 0) AS total FROM pesanan WHERE MONTH(tanggal_pesan) = MONTH(CURRENT_DATE()) AND YEAR(tanggal_pesan) = YEAR(CURRENT_DATE()) AND status_pesanan != 'Dibatalkan'");
$total_omset = (int) (mysqli_fetch_assoc($q_omset)['total'] ?? 0);

$q_proses = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM pesanan WHERE status_pesanan IN ('Menunggu Bayar', 'Menunggu Konfirmasi', 'Diproses')");
$jumlah_diproses = (int) (mysqli_fetch_assoc($q_proses)['jml'] ?? 0);

$menu_terlaris = 'Belum ada data';
$q_laris = mysqli_query($conn, "SELECT m.nama_menu, SUM(dp.jumlah_porsi) AS total_porsi
        FROM detail_pesanan dp
        JOIN pesanan p ON dp.id_pesanan = p.id_pesanan
        JOIN menu m ON dp.id_menu = m.id_menu
        WHERE p.status_pesanan != 'Dibatalkan'
        GROUP BY dp.id_menu
        ORDER BY total_porsi DESC LIMIT 1");
if ($q_laris && $row_laris = mysqli_fetch_assoc($q_laris)) {
    if (!empty($row_laris['nama_menu'])) {
        $menu_terlaris = $row_laris['nama_menu'] . ' (' . (int) $row_laris['total_porsi'] . ' porsi)';
    }
}

$pesanan_terbaru = [];
$q_pesanan = mysqli_query($conn, "SELECT p.no_nota, p.total_bayar, p.status_pesanan, u.nama_lengkap AS nama_pelanggan
        FROM pesanan p
        LEFT JOIN users u ON p.id_user = u.id_user
        ORDER BY p.id_pesanan DESC LIMIT 5");
if ($q_pesanan) {
    while ($row = mysqli_fetch_assoc($q_pesanan)) {
        $pesanan_terbaru[] = $row;
    }
}

$agenda_hari_ini = 'Belum ada jadwal pengiriman untuk hari ini.';
$q_agenda = mysqli_query($conn, "SELECT p.jam_kirim, p.alamat_pengiriman, SUM(dp.jumlah_porsi) AS porsi, MIN(m.nama_menu) AS menu
        FROM pesanan p
        JOIN detail_pesanan dp ON p.id_pesanan = dp.id_pesanan
        JOIN menu m ON dp.id_menu = m.id_menu
        WHERE p.tanggal_acara = CURDATE() AND p.status_pesanan != 'Dibatalkan'
        GROUP BY p.id_pesanan
        ORDER BY p.jam_kirim ASC LIMIT 1");
if ($q_agenda && $row_ag = mysqli_fetch_assoc($q_agenda)) {
    if (!empty($row_ag['menu'])) {
        $jam_tampil = date('H:i', strtotime($row_ag['jam_kirim'])) . ' WIB';
        $agenda_hari_ini = $jam_tampil . ' — ' . (int) $row_ag['porsi'] . ' Porsi ' . $row_ag['menu'] . ' ke ' . $row_ag['alamat_pengiriman'];
    }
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
        <?php include '../includes/admin_sidebar.php'; ?>

        <main class="admin-main">
            <div class="page-topbar">
                <div>
                    <h1>Halo, <?php echo htmlspecialchars($nama_admin); ?></h1>
                    <p>Ringkasan aktivitas dapur dan katering bulan ini.</p>
                </div>

                <form method="POST" action="dashboard.php">
                    <?php echo csrfField(); ?>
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
                        <div class="summary-value"><?php echo formatRupiah($total_omset); ?></div>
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
                                            <td><strong><?php echo htmlspecialchars($item['no_nota']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($item['nama_pelanggan'] ?? 'Pelanggan'); ?></td>
                                            <td><?php echo formatRupiah($item['total_bayar']); ?></td>
                                            <td><span class="badge-status"><?php echo htmlspecialchars($item['status_pesanan']); ?></span></td>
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