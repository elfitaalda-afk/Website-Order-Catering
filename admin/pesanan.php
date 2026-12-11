<?php
require_once '../config/koneksi.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$mode_jadwal = (($_GET['filter'] ?? '') === 'jadwal');

$kolom_pesanan = [];
$tipe_status = '';
$res_kp = mysqli_query($conn, "SHOW COLUMNS FROM pesanan");
if ($res_kp) {
    while ($c = mysqli_fetch_assoc($res_kp)) {
        $kolom_pesanan[] = $c['Field'];
        if (in_array($c['Field'], ['status_pesanan', 'status'])) {
            $tipe_status = $c['Type'];
        }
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

if ($col_status !== '' && stripos($tipe_status, 'enum(') === 0 && stripos($tipe_status, 'Menunggu Konfirmasi') === false) {
    @mysqli_query($conn, "ALTER TABLE pesanan MODIFY COLUMN $col_status ENUM('Menunggu Bayar','Menunggu Konfirmasi','Diproses','Dikirim','Selesai','Dibatalkan') DEFAULT 'Menunggu Bayar'");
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

$col_bukti_pesanan = '';
foreach (['bukti_pembayaran', 'bukti_transfer', 'bukti_bayar', 'foto_bukti', 'gambar_bukti', 'bukti'] as $k) {
    if (in_array($k, $kolom_pesanan)) {
        $col_bukti_pesanan = $k;
        break;
    }
}

$col_metode_pesanan = '';
foreach (['metode_pembayaran', 'metode_bayar', 'pembayaran', 'jenis_pembayaran', 'cara_bayar', 'bank'] as $k) {
    if (in_array($k, $kolom_pesanan)) {
        $col_metode_pesanan = $k;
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

$ada_tabel_pembayaran = false;
$kolom_pembayaran = [];
$cek_tbl_bayar = mysqli_query($conn, "SHOW TABLES LIKE 'pembayaran'");
if ($cek_tbl_bayar && mysqli_num_rows($cek_tbl_bayar) > 0) {
    $ada_tabel_pembayaran = true;
    $res_kb = mysqli_query($conn, "SHOW COLUMNS FROM pembayaran");
    if ($res_kb) {
        while ($cb = mysqli_fetch_assoc($res_kb)) {
            $kolom_pembayaran[] = $cb['Field'];
        }
    }
}

function cariUrlBuktiBayar($nama_file)
{
    if (empty($nama_file)) {
        return '';
    }
    if (preg_match('/^https?:\/\//i', $nama_file)) {
        return $nama_file;
    }

    $bersih = ltrim(str_replace('\\', '/', $nama_file), '/');
    $basename = basename($bersih);

    $kandidat = [
        '../' . $bersih,
        '../uploads/bukti_transfer/' . $basename,
        '../uploads/bukti_pembayaran/' . $basename,
        '../uploads/bukti_bayar/' . $basename,
        '../uploads/pembayaran/' . $basename,
        '../uploads/bukti/' . $basename,
        '../uploads/' . $basename,
        '../assets/uploads/' . $basename,
        '../assets/img/bukti_transfer/' . $basename,
        '../assets/img/pembayaran/' . $basename,
        '../assets/img/bukti/' . $basename,
        '../assets/img/' . $basename,
        '../' . $basename
    ];

    foreach ($kandidat as $path) {
        if (file_exists($path) && is_file($path)) {
            return $path;
        }
    }

    $root_dir = realpath(__DIR__ . '/..');
    if ($root_dir !== false && is_dir($root_dir)) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root_dir, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getFilename() === $basename) {
                $full = str_replace('\\', '/', $file->getPathname());
                $base = str_replace('\\', '/', $root_dir);
                $rel  = ltrim(substr($full, strlen($base)), '/');
                return '../' . $rel;
            }
        }
    }

    return '../uploads/bukti_transfer/' . $basename;
}

$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_status'])) {
    $id_p = (int) ($_POST['id_pesanan'] ?? 0);
    $status_baru = mysqli_real_escape_string($conn, $_POST['status_baru'] ?? '');
    if ($id_p > 0 && $status_baru !== '' && $col_status !== '') {
        if (mysqli_query($conn, "UPDATE pesanan SET $col_status = '$status_baru' WHERE id_pesanan = $id_p")) {
            if ($ada_tabel_pembayaran && in_array($status_baru, ['Diproses', 'Dikirim', 'Selesai'])) {
                foreach (['status_pembayaran', 'status_verifikasi', 'status'] as $ks_bayar) {
                    if (in_array($ks_bayar, $kolom_pembayaran)) {
                        @mysqli_query($conn, "UPDATE pembayaran SET $ks_bayar = 'Terverifikasi' WHERE id_pesanan = $id_p");
                        break;
                    }
                }
            }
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

        $file_bukti = '';
        $metode_bayar = '';

        if ($col_bukti_pesanan !== '' && !empty($row[$col_bukti_pesanan])) {
            $file_bukti = trim($row[$col_bukti_pesanan]);
        }
        if ($col_metode_pesanan !== '' && !empty($row[$col_metode_pesanan])) {
            $metode_bayar = trim($row[$col_metode_pesanan]);
        }

        if ($ada_tabel_pembayaran) {
            $q_pb = mysqli_query($conn, "SELECT * FROM pembayaran WHERE id_pesanan = $id_p ORDER BY 1 DESC LIMIT 1");
            if ($q_pb && $r_pb = mysqli_fetch_assoc($q_pb)) {
                if ($file_bukti === '') {
                    foreach (['bukti_pembayaran', 'bukti_transfer', 'bukti_bayar', 'foto_bukti', 'gambar_bukti', 'bukti', 'file_bukti'] as $kb_file) {
                        if (!empty($r_pb[$kb_file])) {
                            $file_bukti = trim($r_pb[$kb_file]);
                            break;
                        }
                    }
                }
                if ($metode_bayar === '') {
                    foreach (['metode_pembayaran', 'metode', 'jenis_pembayaran', 'bank', 'nama_bank', 'cara_bayar'] as $kb_met) {
                        if (!empty($r_pb[$kb_met])) {
                            $metode_bayar = trim($r_pb[$kb_met]);
                            break;
                        }
                    }
                }
            }
        }

        $row['daftar_item']  = !empty($rincian_menu) ? implode(', ', $rincian_menu) : '-';
        $row['url_bukti']    = cariUrlBuktiBayar($file_bukti);
        $row['nama_bukti']   = $file_bukti;
        $row['metode_bayar'] = $metode_bayar;
        $daftar_pesanan[]    = $row;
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
    <style>
        .btn-lihat-bukti {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 10px;
            border-radius: 10px;
            background-color: #FEF3C7;
            color: #92400E;
            border: 1px solid #FDE68A;
            font-size: 0.78rem;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .btn-lihat-bukti:hover {
            background-color: #FDE68A;
            transform: translateY(-1px);
        }
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(35, 31, 32, 0.72);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .modal-overlay.aktif {
            display: flex;
        }
        .modal-card {
            background: #FFFFFF;
            border-radius: 16px;
            max-width: 560px;
            width: 100%;
            overflow: hidden;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.25);
            border: 1px solid #E2DDD5;
        }
        .modal-header {
            padding: 14px 18px;
            background: #FAF8F5;
            border-bottom: 1px solid #E2DDD5;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .modal-body {
            padding: 18px;
            text-align: center;
            background: #F4F1EC;
        }
        .modal-body img {
            max-width: 100%;
            max-height: 65vh;
            border-radius: 10px;
            object-fit: contain;
            background: #FFFFFF;
            border: 1px solid #E2DDD5;
        }
        .modal-footer {
            padding: 12px 18px;
            background: #FFFFFF;
            border-top: 1px solid #E2DDD5;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
    </style>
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
                    <p><?php echo $mode_jadwal ? 'Daftar menu yang harus dimasak dan dikirim sesuai tanggal serta jam acara.' : 'Cek bukti transfer pelanggan, konfirmasi pembayaran, dan perbarui status pesanan.'; ?></p>
                </div>
            </div>

            <?php if ($pesan !== ''): ?>
                <div class="alert">✅ <?php echo htmlspecialchars($pesan); ?></div>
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
                                <th>Menu &amp; Porsi</th>
                                <th>Pelanggan &amp; Alamat</th>
                                <?php if (!$mode_jadwal): ?>
                                    <th>Total</th>
                                    <th>Bukti Transfer</th>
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
                                        $total_tampil  = ($col_total !== '') ? (float) ($p[$col_total] ?? 0) : 0;
                                        $st            = ($col_status !== '') ? ($p[$col_status] ?? 'Menunggu Bayar') : 'Menunggu Bayar';
                                        $ada_bukti     = ($p['nama_bukti'] !== '');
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
                                            <td style="white-space:nowrap;"><strong>Rp <?php echo number_format($total_tampil, 0, ',', '.'); ?></strong></td>
                                            <td>
                                                <?php if ($p['metode_bayar'] !== ''): ?>
                                                    <div style="font-size:0.78rem; font-weight:700; color:#3B6E5C; margin-bottom:5px;">
                                                        💳 <?php echo htmlspecialchars($p['metode_bayar']); ?>
                                                    </div>
                                                <?php endif; ?>

                                                <?php if ($ada_bukti): ?>
                                                    <button type="button"
                                                            class="btn-lihat-bukti"
                                                            onclick="bukaModalBukti('<?php echo htmlspecialchars($p['url_bukti'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($kode, ENT_QUOTES); ?>', '<?php echo htmlspecialchars($p['metode_bayar'] !== '' ? $p['metode_bayar'] : 'Transfer', ENT_QUOTES); ?>')">
                                                        <img src="<?php echo htmlspecialchars($p['url_bukti']); ?>" alt="" style="width:32px; height:32px; object-fit:cover; border-radius:6px;" onerror="this.style.display='none'">
                                                        <span>🔍 Lihat Foto Bukti</span>
                                                    </button>
                                                <?php else: ?>
                                                    <span style="font-size:0.82rem; color:#6B6560;">Belum diunggah</span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endif; ?>
                                        <td>
                                            <?php if ($st === 'Menunggu Bayar' && $ada_bukti): ?>
                                                <span class="badge-status badge-amber">Menunggu Konfirmasi</span>
                                            <?php elseif (in_array($st, ['Diproses', 'Dikirim', 'Selesai'])): ?>
                                                <span class="badge-status badge-sage"><?php echo htmlspecialchars($st); ?></span>
                                            <?php else: ?>
                                                <span class="badge-status"><?php echo htmlspecialchars($st); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <form method="POST" action="" style="display:flex; gap:6px; align-items:center;">
                                                <input type="hidden" name="id_pesanan" value="<?php echo (int) $p['id_pesanan']; ?>">
                                                <select name="status_baru" class="form-control" style="padding:6px 8px; font-size:0.82rem; width:auto;">
                                                    <option value="Menunggu Bayar" <?php echo ($st === 'Menunggu Bayar') ? 'selected' : ''; ?>>Menunggu Bayar</option>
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
                                    <td colspan="8" style="text-align:center; color:#6B6560;">Belum ada pesanan untuk ditampilkan.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <div class="modal-overlay" id="modalBukti" onclick="tutupModalBukti(event)">
        <div class="modal-card" onclick="event.stopPropagation()">
            <div class="modal-header">
                <strong id="judulModalBukti">Bukti Transfer</strong>
                <button type="button" onclick="tutupModalBukti()" style="border:none; background:none; font-size:1.2rem; cursor:pointer; color:#6B6560;">✕</button>
            </div>
            <div class="modal-body">
                <img id="imgModalBukti" src="" alt="Foto Bukti Transfer">
            </div>
            <div class="modal-footer">
                <span id="infoMetodeModal" style="font-size:0.85rem; font-weight:700; color:#3B6E5C;"></span>
                <div style="display:flex; gap:8px;">
                    <a id="linkTabBaruBukti" href="#" target="_blank" rel="noopener" class="btn btn-sage btn-sm">Buka Ukuran Penuh ↗</a>
                    <button type="button" onclick="tutupModalBukti()" class="btn btn-primary btn-sm">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function bukaModalBukti(urlGambar, kodePesanan, metodeBayar) {
            const modal = document.getElementById('modalBukti');
            document.getElementById('judulModalBukti').textContent = 'Bukti Transfer - ' + kodePesanan;
            document.getElementById('imgModalBukti').src = urlGambar;
            document.getElementById('linkTabBaruBukti').href = urlGambar;
            document.getElementById('infoMetodeModal').textContent = '💳 ' + metodeBayar;
            modal.classList.add('aktif');
        }

        function tutupModalBukti() {
            document.getElementById('modalBukti').classList.remove('aktif');
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                tutupModalBukti();
            }
        });
    </script>
</body>
</html>