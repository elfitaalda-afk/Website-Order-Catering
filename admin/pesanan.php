<?php
require_once '../config/koneksi.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$mode_jadwal = (($_GET['filter'] ?? '') === 'jadwal');

$kolom_pesanan = [];
$res_kp = mysqli_query($conn, "SHOW COLUMNS FROM pesanan");
if ($res_kp) {
    while ($c = mysqli_fetch_assoc($res_kp)) {
        $kolom_pesanan[] = $c['Field'];
    }
}

$kolom_detail = [];
$res_kd = mysqli_query($conn, "SHOW COLUMNS FROM detail_pesanan");
if ($res_kd) {
    while ($c = mysqli_fetch_assoc($res_kd)) {
        $kolom_detail[] = $c['Field'];
    }
}

$col_total = '';
foreach (['total_harga', 'total_bayar', 'total', 'grand_total'] as $k) {
    if (in_array($k, $kolom_pesanan)) {
        $col_total = $k;
        break;
    }
}

$col_status = '';
foreach (['status_pesanan', 'status'] as $k) {
    if (in_array($k, $kolom_pesanan)) {
        $col_status = $k;
        break;
    }
}

$col_acara = '';
foreach (['tanggal_acara', 'tgl_acara', 'tanggal_kirim', 'tgl_kirim', 'tanggal_pengiriman', 'created_at', 'tanggal_pesan', 'tgl_pesan'] as $k) {
    if (in_array($k, $kolom_pesanan)) {
        $col_acara = $k;
        break;
    }
}

$col_jam = '';
foreach (['jam_acara', 'waktu_acara', 'jam_kirim', 'waktu_kirim', 'jam_pengiriman', 'waktu_pengiriman'] as $k) {
    if (in_array($k, $kolom_pesanan)) {
        $col_jam = $k;
        break;
    }
}

$col_alamat = '';
foreach (['alamat_pengiriman', 'alamat_kirim', 'alamat_acara', 'alamat'] as $k) {
    if (in_array($k, $kolom_pesanan)) {
        $col_alamat = $k;
        break;
    }
}

$col_qty = '';
foreach (['jumlah', 'qty', 'porsi', 'jumlah_porsi'] as $k) {
    if (in_array($k, $kolom_detail)) {
        $col_qty = $k;
        break;
    }
}

$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_status'])) {
    $id_p = (int) ($_POST['id_pesanan'] ?? 0);
    $status_baru = mysqli_real_escape_string($conn, $_POST['status_baru'] ?? '');
    if ($id_p > 0 && $status_baru !== '' && $col_status !== '') {
        if (mysqli_query($conn, "UPDATE pesanan SET $col_status = '$status_baru' WHERE id_pesanan = $id_p")) {
            $pesan = "Status pesanan berhasil diperbarui menjadi $status_baru.";
        }
    }
}

$where_sql = ($mode_jadwal && $col_status !== '') ? "WHERE p.$col_status NOT IN ('Dibatalkan', 'Selesai')" : "";

if ($mode_jadwal) {
    $order_parts = [];
    if ($col_acara !== '') {
        $order_parts[] = "p.$col_acara ASC";
    }
    if ($col_jam !== '') {
        $order_parts[] = "p.$col_jam ASC";
    }
    $order_parts[] = "p.id_pesanan ASC";
    $order_sql = "ORDER BY " . implode(', ', $order_parts);
} else {
    $order_sql = "ORDER BY p.id_pesanan DESC";
}

$daftar_pesanan = [];
$q_pesanan = mysqli_query($conn, "SELECT p.*, u.nama_lengkap, u.no_whatsapp FROM pesanan p LEFT JOIN users u ON p.id_user = u.id_user $where_sql $order_sql");
if ($q_pesanan) {
    while ($row = mysqli_fetch_assoc($q_pesanan)) {
        $id_p = (int) $row['id_pesanan'];
        $rincian_menu = [];
        $select_qty = ($col_qty !== '') ? "dp.$col_qty AS porsi" : "1 AS porsi";
        $q_det = mysqli_query($conn, "SELECT m.nama_menu, $select_qty FROM detail_pesanan dp LEFT JOIN menu m ON dp.id_menu = m.id_menu WHERE dp.id_pesanan = $id_p");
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
                        <span>Jadwal Produksi &amp; Kirim</span>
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
                                <th>Tanggal &amp; Jam Kirim</th>
                                <th>Menu &amp; Jumlah Porsi</th>
                                <th>Pelanggan &amp; Alamat</th>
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
                                        $tgl_kirim = '-';
                                        $jam_kirim = '';
                                        if ($col_acara !== '' && !empty($p[$col_acara])) {
                                            $ts = strtotime($p[$col_acara]);
                                            if ($ts !== false) {
                                                $tgl_kirim = date('d M Y', $ts);
                                                $jam_dari_tgl = date('H:i', $ts);
                                                if ($col_jam === '' && $jam_dari_tgl !== '00:00') {
                                                    $jam_kirim = $jam_dari_tgl . ' WIB';
                                                }
                                            }
                                        }
                                        if ($col_jam !== '' && !empty($p[$col_jam])) {
                                            $jam_kirim = substr($p[$col_jam], 0, 5) . ' WIB';
                                        }
                                        $alamat_tampil = ($col_alamat !== '' && !empty($p[$col_alamat])) ? $p[$col_alamat] : '-';
                                        $total_tampil = ($col_total !== '') ? (float) ($p[$col_total] ?? 0) : 0;
                                        $st = ($col_status !== '') ? ($p[$col_status] ?? 'Diproses') : 'Diproses';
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
                                            <div style="font-size:0.82rem; color:#6B6560;"><?php echo htmlspecialchars($alamat_tampil); ?></div>
                                        </td>
                                        <?php if (!$mode_jadwal): ?>
                                            <td>Rp <?php echo number_format($total_tampil, 0, ',', '.'); ?></td>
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
                                    <td colspan="7" style="text-align:center; color:#6B6560;">Belum ada jadwal produksi atau pengiriman.</td>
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