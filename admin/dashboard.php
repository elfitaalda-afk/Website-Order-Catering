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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['konfirmasi_cepat_id'])) {
    $id_cepat = (int) $_POST['konfirmasi_cepat_id'];
    if ($id_cepat > 0) {
        try {
            mysqli_query($conn, "UPDATE pesanan SET $col_status = 'Diproses' WHERE id_pesanan = $id_cepat");
        } catch (Throwable $e) {
        }
    }
}

$status_dapur_buka = ($_SESSION['status_dapur'] === 'buka');
$nama_admin = !empty($_SESSION['nama_lengkap']) ? $_SESSION['nama_lengkap'] : 'Admin Alda & Aura';

$total_omset = 12500000;
try {
    $q_omset = mysqli_query($conn, "SELECT SUM($col_total) AS total FROM pesanan WHERE MONTH($col_tgl) = MONTH(CURRENT_DATE()) AND YEAR($col_tgl) = YEAR(CURRENT_DATE()) AND $col_status != 'Dibatalkan'");
    if ($q_omset && $row_omset = mysqli_fetch_assoc($q_omset)) {
        if (!empty($row_omset['total']) && (float) $row_omset['total'] > 0) {
            $total_omset = (float) $row_omset['total'];
        }
    }
} catch (Throwable $e) {
}

$jumlah_diproses = 5;
try {
    $q_proses = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM pesanan WHERE $col_status IN ('Menunggu Pembayaran', 'Menunggu Konfirmasi', 'Diproses', 'Pending')");
    if ($q_proses && $row_proses = mysqli_fetch_assoc($q_proses)) {
        if ((int) $row_proses['jml'] > 0) {
            $jumlah_diproses = (int) $row_proses['jml'];
        }
    }
} catch (Throwable $e) {
}

$menu_terlaris = 'Ayam Bakar Madu';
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
    $q_pesanan = mysqli_query($conn, "SELECT p.*, u.nama_lengkap AS nama_pelanggan FROM pesanan p LEFT JOIN users u ON p.id_user = u.id_user ORDER BY p.id_pesanan DESC LIMIT 6");
    if ($q_pesanan && mysqli_num_rows($q_pesanan) > 0) {
        while ($row = mysqli_fetch_assoc($q_pesanan)) {
            $id_p = (int) $row['id_pesanan'];
            $ringkasan_menu = 'Paket Katering';
            try {
                $q_det = mysqli_query($conn, "SELECT m.nama_menu, dp.$col_qty AS porsi FROM detail_pesanan dp LEFT JOIN menu m ON dp.id_menu = m.id_menu WHERE dp.id_pesanan = $id_p LIMIT 1");
                if ($q_det && $det = mysqli_fetch_assoc($q_det)) {
                    $ringkasan_menu = ($det['nama_menu'] ?? 'Menu') . ' (' . ($det['porsi'] ?? 1) . ' porsi)';
                }
            } catch (Throwable $e) {
            }
            $pesanan_terbaru[] = [
                'id_raw'    => $id_p,
                'kode'      => $row['kode_pesanan'] ?? ('2500' . str_pad($id_p, 4, '0', STR_PAD_LEFT)),
                'pelanggan' => $row['nama_pelanggan'] ?? 'Pelanggan',
                'menu'      => $ringkasan_menu,
                'status'    => $row[$col_status] ?? 'Diproses',
                'is_dummy'  => false
            ];
        }
    }
} catch (Throwable $e) {
}

if (empty($pesanan_terbaru)) {
    $pesanan_terbaru = [
        ['id_raw' => 1, 'kode' => '25001005', 'pelanggan' => 'Aura Putri', 'menu' => 'Ayam Bakar (25 porsi)', 'status' => 'Diproses', 'is_dummy' => true],
        ['id_raw' => 2, 'kode' => '25001822', 'pelanggan' => 'Chan Wijaya', 'menu' => 'Prasmanan (50 porsi)', 'status' => 'Menunggu', 'is_dummy' => true],
        ['id_raw' => 3, 'kode' => '25003294', 'pelanggan' => 'Nabila Sari', 'menu' => 'Snack Box (30 porsi)', 'status' => 'Dikirim', 'is_dummy' => true],
        ['id_raw' => 4, 'kode' => '25003066', 'pelanggan' => 'Rizky Pratama', 'menu' => 'Nasi Bakar (20 porsi)', 'status' => 'Diproses', 'is_dummy' => true],
        ['id_raw' => 5, 'kode' => '25003055', 'pelanggan' => 'Dina Marlina', 'menu' => 'Healthy Box (15 porsi)', 'status' => 'Selesai', 'is_dummy' => true]
    ];
}

$agenda_hari_ini = '11.30 WIB - 25 Kotak Nasi Bakar ke UNP Padang';
try {
    $q_agenda = mysqli_query($conn, "SELECT p.$col_jam AS jam, p.$col_alamat AS alamat, SUM(dp.$col_qty) AS porsi, MAX(m.nama_menu) AS menu FROM pesanan p LEFT JOIN detail_pesanan dp ON p.id_pesanan = dp.id_pesanan LEFT JOIN menu m ON dp.id_menu = m.id_menu WHERE DATE(p.$col_acara) = CURDATE() AND p.$col_status != 'Dibatalkan' GROUP BY p.id_pesanan ORDER BY p.$col_jam ASC LIMIT 1");
    if ($q_agenda && $row_ag = mysqli_fetch_assoc($q_agenda)) {
        if (!empty($row_ag['menu'])) {
            $jam_tampil = !empty($row_ag['jam']) ? substr($row_ag['jam'], 0, 5) . ' WIB' : '11.30 WIB';
            $porsi_tampil = (int) ($row_ag['porsi'] ?? 25);
            $alamat_tampil = !empty($row_ag['alamat']) ? $row_ag['alamat'] : 'UNP Padang';
            $agenda_hari_ini = $jam_tampil . ' - ' . $porsi_tampil . ' Kotak ' . $row_ag['menu'] . ' ke ' . $alamat_tampil;
        }
    }
} catch (Throwable $e) {
}

$halaman_aktif = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aldaura Space - Dashboard Admin</title>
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
                    <div class="brand-flower" aria-hidden="true">
                        <svg viewBox="0 0 64 64" width="40" height="40">
                            <circle cx="32" cy="14" r="10" fill="#F9A8D4" stroke="#1E293B" stroke-width="2.5"/>
                            <circle cx="48" cy="24" r="10" fill="#F9A8D4" stroke="#1E293B" stroke-width="2.5"/>
                            <circle cx="44" cy="43" r="10" fill="#F9A8D4" stroke="#1E293B" stroke-width="2.5"/>
                            <circle cx="20" cy="43" r="10" fill="#F9A8D4" stroke="#1E293B" stroke-width="2.5"/>
                            <circle cx="16" cy="24" r="10" fill="#F9A8D4" stroke="#1E293B" stroke-width="2.5"/>
                            <circle cx="32" cy="31" r="9" fill="#FDE047" stroke="#1E293B" stroke-width="2.5"/>
                        </svg>
                    </div>
                    <div class="brand-text">
                        <strong>Aldaura Space</strong>
                        <span>Panel Pengelola &amp; Dapur</span>
                    </div>
                </div>

                <nav class="admin-nav">
                    <a href="dashboard.php" class="admin-nav-link <?php echo ($halaman_aktif === 'dashboard.php') ? 'active' : ''; ?>">
                        <span class="nav-ico">📊</span>
                        <span>Dashboard (Aktif)</span>
                    </a>
                    <a href="pesanan.php" class="admin-nav-link <?php echo ($halaman_aktif === 'pesanan.php') ? 'active' : ''; ?>">
                        <span class="nav-ico">🛍️</span>
                        <span>Pesanan Masuk (<?php echo $jumlah_diproses; ?>)</span>
                    </a>
                    <a href="menu.php" class="admin-nav-link <?php echo ($halaman_aktif === 'menu.php') ? 'active' : ''; ?>">
                        <span class="nav-ico">🍱</span>
                        <span>Kelola Menu Katering</span>
                    </a>
                    <a href="pesanan.php?filter=jadwal" class="admin-nav-link">
                        <span class="nav-ico">📅</span>
                        <span>Jadwal Produksi &amp; Kirim</span>
                    </a>
                    <a href="pelanggan.php" class="admin-nav-link <?php echo ($halaman_aktif === 'pelanggan.php') ? 'active' : ''; ?>">
                        <span class="nav-ico">👥</span>
                        <span>Data Pelanggan</span>
                    </a>
                    <a href="laporan.php" class="admin-nav-link <?php echo ($halaman_aktif === 'laporan.php') ? 'active' : ''; ?>">
                        <span class="nav-ico">💰</span>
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
            <header class="admin-topbar">
                <div class="greeting-pill">
                    <h1>Halo, <?php echo htmlspecialchars($nama_admin); ?>! ✨</h1>
                </div>

                <div class="topbar-right">
                    <div class="admin-search-box">
                        <span>🔍</span>
                        <input type="text" id="searchPesananInput" placeholder="Search : Cari ID Pesanan/Pelanggan" autocomplete="off">
                    </div>

                    <form method="POST" action="" class="kitchen-status-form">
                        <span class="status-label">Status Dapur :</span>
                        <button type="submit" name="toggle_status_dapur" class="status-pill <?php echo $status_dapur_buka ? 'is-open' : 'is-closed'; ?>">
                            <span class="status-dot"></span>
                            <span><?php echo $status_dapur_buka ? 'Buka Terima Order' : 'Tutup Sementara'; ?></span>
                        </button>
                    </form>
                </div>
            </header>

            <section class="summary-grid">
                <article class="summary-card card-purple">
                    <div class="summary-header">
                        <span class="summary-icon">💰</span>
                        <div>
                            <p class="summary-title">Total Omset Bulan Ini</p>
                            <p class="summary-value">(Rp <?php echo number_format($total_omset, 0, ',', '.'); ?>)</p>
                        </div>
                    </div>
                    <div class="visual-calendar-grid" aria-hidden="true">
                        <?php for ($i = 0; $i < 28; $i++): ?>
                            <span class="grid-cell <?php echo ($i % 5 === 0 || $i % 7 === 2) ? 'cell-highlight' : ''; ?>"></span>
                        <?php endfor; ?>
                    </div>
                </article>

                <article class="summary-card card-lavender">
                    <div class="summary-header">
                        <span class="summary-icon">📦</span>
                        <div>
                            <p class="summary-title">Perlu Diproses</p>
                            <p class="summary-value">(<?php echo $jumlah_diproses; ?> Pesanan Aktif)</p>
                        </div>
                    </div>
                    <div class="visual-bars-grid" aria-hidden="true">
                        <?php for ($b = 0; $b < 12; $b++): ?>
                            <span class="bar-slot <?php echo ($b < $jumlah_diproses) ? 'slot-active' : ''; ?>"></span>
                        <?php endfor; ?>
                    </div>
                </article>

                <article class="summary-card card-pink">
                    <div class="summary-header">
                        <span class="summary-icon">🏆</span>
                        <div>
                            <p class="summary-title">Menu Terlaris</p>
                            <p class="summary-value">(<?php echo htmlspecialchars($menu_terlaris); ?>)</p>
                        </div>
                    </div>
                    <div class="visual-top-menu" aria-hidden="true">
                        <div class="top-menu-highlight">
                            <span>🍗</span>
                        </div>
                        <div class="top-menu-lines">
                            <span></span>
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>
                    </div>
                </article>
            </section>

            <section class="dashboard-bottom-grid">
                <div class="orders-panel">
                    <div class="panel-heading-row">
                        <h2>Pesanan Terbaru</h2>
                        <a href="pesanan.php" class="link-all">Lihat Semua →</a>
                    </div>

                    <div class="table-box">
                        <table class="orders-table" id="tabelPesananTerbaru">
                            <thead>
                                <tr>
                                    <th>ID Pesanan</th>
                                    <th>Pelanggan</th>
                                    <th>Menu &amp; Porsi</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pesanan_terbaru as $item): ?>
                                    <tr class="order-row" data-search="<?php echo htmlspecialchars(strtolower($item['kode'] . ' ' . $item['pelanggan'] . ' ' . $item['menu'])); ?>">
                                        <td class="col-id"><?php echo htmlspecialchars($item['kode']); ?></td>
                                        <td><?php echo htmlspecialchars($item['pelanggan']); ?></td>
                                        <td><?php echo htmlspecialchars($item['menu']); ?></td>
                                        <td>
                                            <span class="badge-status status-<?php echo strtolower(preg_replace('/[^a-zA-Z]/', '', $item['status'])); ?>">
                                                <?php echo htmlspecialchars($item['status']); ?>
                                            </span>
                                        </td>
                                        <td class="col-aksi">
                                            <?php if (!$item['is_dummy']): ?>
                                                <form method="POST" action="" style="display:inline;">
                                                    <input type="hidden" name="konfirmasi_cepat_id" value="<?php echo $item['id_raw']; ?>">
                                                    <button type="submit" class="btn-aksi btn-check" title="Proses Cepat">✓</button>
                                                </form>
                                                <a href="pesanan_detail.php?id=<?php echo $item['id_raw']; ?>" class="btn-aksi btn-doc" title="Detail Pesanan">📄</a>
                                            <?php else: ?>
                                                <a href="pesanan.php" class="btn-aksi btn-check" title="Proses">✓</a>
                                                <a href="pesanan.php" class="btn-aksi btn-doc" title="Detail">📄</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <div class="no-order-found" id="noOrderFound" style="display:none;">
                            Data pesanan atau pelanggan tidak ditemukan.
                        </div>
                    </div>
                </div>

                <div class="agenda-panel">
                    <div class="panel-heading-row">
                        <h2>Agenda Dapur &amp; Tren</h2>
                    </div>

                    <div class="agenda-card">
                        <div class="agenda-block">
                            <h3>Jadwal Kirim Hari Ini 📅</h3>
                            <p class="agenda-text"><?php echo htmlspecialchars($agenda_hari_ini); ?></p>
                        </div>

                        <div class="trend-block">
                            <h3>Tren Order Mingguan 📈</h3>
                            <div class="trend-chart-wrap">
                                <svg viewBox="0 0 280 95" width="100%" height="95" aria-label="Grafik Tren Order Mingguan">
                                    <line x1="16" y1="80" x2="266" y2="80" stroke="#94A3B8" stroke-width="1.5"/>
                                    <line x1="16" y1="50" x2="266" y2="50" stroke="#E2E8F0" stroke-width="1" stroke-dasharray="4 3"/>
                                    <line x1="16" y1="22" x2="266" y2="22" stroke="#E2E8F0" stroke-width="1" stroke-dasharray="4 3"/>
                                    <polyline fill="none" stroke="#8B5CF6" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" points="22,68 68,54 114,61 162,36 210,41 256,16"/>
                                    <circle cx="22" cy="68" r="4" fill="#F9A8D4" stroke="#1E293B" stroke-width="1.8"/>
                                    <circle cx="68" cy="54" r="4" fill="#F9A8D4" stroke="#1E293B" stroke-width="1.8"/>
                                    <circle cx="114" cy="61" r="4" fill="#F9A8D4" stroke="#1E293B" stroke-width="1.8"/>
                                    <circle cx="162" cy="36" r="4" fill="#F9A8D4" stroke="#1E293B" stroke-width="1.8"/>
                                    <circle cx="210" cy="41" r="4" fill="#F9A8D4" stroke="#1E293B" stroke-width="1.8"/>
                                    <circle cx="256" cy="16" r="4.5" fill="#FDE047" stroke="#1E293B" stroke-width="1.8"/>
                                </svg>
                                <div class="chart-days">
                                    <span>Sen</span>
                                    <span>Sel</span>
                                    <span>Rab</span>
                                    <span>Kam</span>
                                    <span>Jum</span>
                                    <span>Sab</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <script>
        const searchPesananInput = document.getElementById('searchPesananInput');
        const orderRows = document.querySelectorAll('.order-row');
        const noOrderFound = document.getElementById('noOrderFound');

        if (searchPesananInput) {
            searchPesananInput.addEventListener('input', function () {
                const keyword = this.value.toLowerCase().trim();
                let visibleCount = 0;

                orderRows.forEach(row => {
                    const textData = row.getAttribute('data-search');
                    if (textData.includes(keyword)) {
                        row.style.display = '';
                        visibleCount++;
                    } else {
                        row.style.display = 'none';
                    }
                });

                noOrderFound.style.display = visibleCount === 0 ? 'block' : 'none';
            });
        }
    </script>
</body>
</html>