<?php
// === FILE: admin/laporan.php ===
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../includes/cek_akses.php';
/** @var mysqli $conn */

wajibAdmin();

$tanggal_pilih = $_GET['tanggal'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_pilih)) {
    $tanggal_pilih = date('Y-m-d');
}

$transaksi_harian = [];
$total_pendapatan_hari = 0;

$stmt = mysqli_prepare($conn, "SELECT p.no_nota, p.total_bayar, p.status_pesanan, u.nama_lengkap
        FROM pesanan p
        LEFT JOIN users u ON p.id_user = u.id_user
        WHERE DATE(p.tanggal_pesan) = ? AND p.status_pesanan != 'Dibatalkan'
        ORDER BY p.id_pesanan DESC");
mysqli_stmt_bind_param($stmt, "s", $tanggal_pilih);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($res)) {
    $total_pendapatan_hari += (int) $row['total_bayar'];
    $transaksi_harian[] = $row;
}
mysqli_stmt_close($stmt);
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
        <?php include '../includes/admin_sidebar.php'; ?>

        <main class="admin-main">
            <div class="page-topbar">
                <div>
                    <h1>Laporan Keuangan Harian</h1>
                    <p>Total penghasilan katering pada tanggal dipilih.</p>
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
                        <div class="summary-title">Total Pendapatan (<?php echo formatTanggalIndo($tanggal_pilih); ?>)</div>
                        <div class="summary-value"><?php echo formatRupiah($total_pendapatan_hari); ?></div>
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
                    <span>Rincian Pendapatan Tanggal <?php echo formatTanggalIndo($tanggal_pilih); ?></span>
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
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td><strong><?php echo htmlspecialchars($t['no_nota']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($t['nama_lengkap'] ?? 'Pelanggan'); ?></td>
                                        <td><span class="badge-status badge-sage"><?php echo htmlspecialchars($t['status_pesanan']); ?></span></td>
                                        <td><strong><?php echo formatRupiah($t['total_bayar']); ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align:center; color:#6B6560;">Belum ada pendapatan masuk pada tanggal <?php echo formatTanggalIndo($tanggal_pilih); ?>.</td>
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