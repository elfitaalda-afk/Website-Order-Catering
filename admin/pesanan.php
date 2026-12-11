<?php
require_once '../config/koneksi.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$mode_jadwal = (($_GET['filter'] ?? '') === 'jadwal');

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
$col_acara  = in_array('tanggal_acara', $kolom_pesanan) ? 'tanggal_acara' : 'tgl_acara';
$col_jam    = in_array('jam_acara', $kolom_pesanan) ? 'jam_acara' : 'waktu_acara';
$col_alamat = in_array('alamat_pengiriman', $kolom_pesanan) ? 'alamat_pengiriman' : 'alamat_kirim';
$col_qty    = in_array('jumlah', $kolom_detail) ? 'jumlah' : 'qty';

$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_status'])) {
    $id_p = (int) ($_POST['id_pesanan'] ?? 0);
    $status_baru = mysqli_real_escape_string($conn, $_POST['status_baru'] ?? '');
    if ($id_p > 0 && $status_baru !== '') {
        if (mysqli_query($conn, "UPDATE pesanan SET $col_status = '$status_baru' WHERE id_pesanan = $id_p")) {
            $pesan = "Status pesanan berhasil diperbarui menjadi $status_baru.";
        }
    }
}

$daftar_pesanan = [];
$where_sql = $mode_jadwal ? "WHERE p.$col_status NOT IN ('Dibatalkan', 'Selesai')" : "";
$order_sql = $mode_jadwal ? "ORDER BY p.$col_acara ASC, p.$col_jam ASC" : "ORDER BY p.id_pesanan DESC";

$q_pesanan = mysqli_query($conn, "SELECT p.*, u.nama_lengkap, u.no_whatsapp FROM pesanan p LEFT JOIN users u ON p.id_user = u.id_user $where_sql $order_sql");
if ($q_pesanan) {
    while ($row = mysqli_fetch_assoc($q_pesanan)) {
        $id_p = (int) $row['id_pesanan'];
        $rincian_menu = [];
        $q_det = mysqli_query($conn, "SELECT m.nama_menu, dp.$col_qty AS porsi FROM detail_pesanan dp LEFT JOIN menu m ON dp.id_menu = m.id_menu WHERE dp.id_pesanan = $id_p");
        if ($q_det) {
            while ($d = mysqli_fetch_assoc($q_det)) {
                $rincian_menu[] = ($d['nama_menu'] ?? 'Menu') . ' (' . (int) ($d['porsi'] ?? 0) . ' porsi)';
            }
        }
        $row['daftar_item'] = !empty($rincian_menu) ? implode(', ', $rincian_menu) : '-';
        $daftar_pesanan[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $mode_jadwal ? 'Jadwal Produksi & Kirim' : 'Pesanan Masuk'; ?> - Njam Njam Kitchen</title>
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
                    <a href="pesanan.php" class="admin-nav-link <?php echo !$mode_jadwal ? 'active' : ''; ?>">
                        <span>🛍️</span>
                        <span>Pesanan Masuk</span>
                    </a>
                    <a href="menu.php" class="admin-nav-link">
                        <span>🍱</span>
                        <span>Kelola Menu</span>
                    </a>
                    <a href="pesanan.php?filter=jadwal" class="admin-nav-link <?php echo $mode_jadwal ? 'active' : ''; ?>">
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
                    <h1><?php echo $mode_jadwal ? 'Jadwal Produksi & Pengiriman' : 'Pesanan Masuk'; ?></h1>
                    <p><?php echo $mode_jadwal ? 'Daftar menu yang harus dimasak dan dikirim sesuai tanggal serta jam acara.' : 'Kelola konfirmasi pesanan masuk dan perbarui progres dapur.'; ?></p>
                </div>
            </div>

            <?php if ($pesan !== ''): ?>
                <div class="alert"><?php echo htmlspecialchars($pesan); ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <span><?php echo $mode_jadwal ? 'Antrean Produksi & Kirim (' . count($daftar_pesanan) . ')' : 'Semua Pesanan (' . count($daftar_pesanan) . ')'; ?></span>
                </div>

                <div class="table-wrap">
                    <table class="orders-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Tanggal & Jam Kirim</th>
                                <th>Menu & Jumlah Porsi</th>
                                <th>Pelanggan & Alamat</th>
                                <?php if (!$mode_jadwal): ?>
                                    <th>Total</th>
                                <?php endif; ?>
                                <th>Status</th>
                                <th>Ubah Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($daftar_pesanan)): ?>
                                <?php foreach ($daftar_pesanan as $p): ?>
                                    <?php
                                        $kode = $p['kode_pesanan'] ?? ('ORD-' . str_pad((int) $p['id_pesanan'], 4, '0', STR_PAD_LEFT));
                                        $tgl_kirim = !empty($p[$col_acara]) ? date('d M Y', strtotime($p[$col_acara])) : '-';
                                        $jam_kirim = !empty($p[$col_jam]) ? substr($p[$col_jam], 0, 5) . ' WIB' : '';
                                        $st = $p[$col_status] ?? 'Diproses';
                                    ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($kode); ?></strong></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($tgl_kirim); ?></strong>
                                            <?php if ($jam_kirim !== ''): ?>
                                                <div style="font-size:0.8rem; color:#D95D39; font-weight:700;"><?php echo htmlspecialchars($jam_kirim); ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong><?php echo htmlspecialchars($p['daftar_item']); ?></strong></td>
                                        <td>
                                            <div><strong><?php echo htmlspecialchars($p['nama_lengkap'] ?? 'Pelanggan'); ?></strong></div>
                                            <div style="font-size:0.82rem; color:#6B6560;"><?php echo htmlspecialchars($p[$col_alamat] ?? '-'); ?></div>
                                        </td>
                                        <?php if (!$mode_jadwal): ?>
                                            <td>Rp <?php echo number_format((float) ($p[$col_total] ?? 0), 0, ',', '.'); ?></td>
                                        <?php endif; ?>
                                        <td><span class="badge-status"><?php echo htmlspecialchars($st); ?></span></td>
                                        <td>
                                            <form method="POST" action="" style="display:flex; gap:6px; align-items:center;">
                                                <input type="hidden" name="id_pesanan" value="<?php echo (int) $p['id_pesanan']; ?>">
                                                <select name="status_baru" class="form-control" style="padding:6px 8px; font-size:0.82rem; width:auto;">
                                                    <option value="Menunggu Konfirmasi" <?php echo ($st === 'Menunggu Konfirmasi') ? 'selected' : ''; ?>>Menunggu Konfirmasi</option>
                                                    <option value="Diproses" <?php echo ($st === 'Diproses') ? 'selected' : ''; ?>>Diproses</option>
                                                    <option value="Dikirim" <?php echo ($st === 'Dikirim') ? 'selected' : ''; ?>>Dikirim</option>
                                                    <option value="Selesai" <?php echo ($st === 'Selesai') ? 'selected' : ''; ?>>Selesai</option>
                                                    <option value="Dibatalkan" <?php echo ($st === 'Dibatalkan') ? 'selected' : ''; ?>>Dibatalkan</option>
                                                </select>
                                                <button type="submit" name="ubah_status" class="btn btn-primary btn-sm">Simpan</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align:center; color:#6B6560;">Belum ada data untuk ditampilkan.</td>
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