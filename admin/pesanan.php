<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../includes/cek_akses.php';
/** @var mysqli $conn */

wajibAdmin();
autoBatalPesananTelat($conn);

$mode_jadwal = (($_GET['filter'] ?? '') === 'jadwal');
$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_status'])) {
    wajibCsrf();
    $id_p        = (int) ($_POST['id_pesanan'] ?? 0);
    $status_baru = $_POST['status_baru'] ?? '';
    $allowed     = ['Menunggu Bayar', 'Menunggu Konfirmasi', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'];

    if ($id_p > 0 && in_array($status_baru, $allowed, true)) {
        $stmt_up = mysqli_prepare($conn, "UPDATE pesanan SET status_pesanan = ? WHERE id_pesanan = ?");
        mysqli_stmt_bind_param($stmt_up, "si", $status_baru, $id_p);
        if (mysqli_stmt_execute($stmt_up)) {
            if (in_array($status_baru, ['Diproses', 'Dikirim', 'Selesai'], true)) {
                $stmt_pb = mysqli_prepare($conn, "UPDATE pembayaran SET status_verifikasi = 'Valid' WHERE id_pesanan = ?");
                mysqli_stmt_bind_param($stmt_pb, "i", $id_p);
                mysqli_stmt_execute($stmt_pb);
                mysqli_stmt_close($stmt_pb);
            }
            $pesan = "Status pesanan berhasil diperbarui menjadi $status_baru.";
        }
        mysqli_stmt_close($stmt_up);
    }
}

$where_sql = $mode_jadwal ? "WHERE p.status_pesanan NOT IN ('Dibatalkan', 'Selesai')" : "";
$order_sql = $mode_jadwal ? "ORDER BY p.tanggal_acara ASC, p.jam_kirim ASC" : "ORDER BY p.id_pesanan DESC";

$daftar_pesanan = [];
$q_pesanan = mysqli_query($conn, "SELECT p.*, u.nama_lengkap, u.no_whatsapp, pb.metode_bayar, pb.bukti_transfer, pb.status_verifikasi
        FROM pesanan p
        LEFT JOIN users u ON p.id_user = u.id_user
        LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
        $where_sql $order_sql");

if ($q_pesanan) {
    $stmt_det = mysqli_prepare($conn, "SELECT m.nama_menu, dp.jumlah_porsi FROM detail_pesanan dp LEFT JOIN menu m ON dp.id_menu = m.id_menu WHERE dp.id_pesanan = ?");
    while ($row = mysqli_fetch_assoc($q_pesanan)) {
        $id_p = (int) $row['id_pesanan'];
        $rincian_menu = [];

        mysqli_stmt_bind_param($stmt_det, "i", $id_p);
        mysqli_stmt_execute($stmt_det);
        $res_det = mysqli_stmt_get_result($stmt_det);
        while ($d = mysqli_fetch_assoc($res_det)) {
            $rincian_menu[] = ($d['nama_menu'] ?? 'Menu') . ' (' . (int) $d['jumlah_porsi'] . ' porsi)';
        }

        $file_bukti = basename($row['bukti_transfer'] ?? '');
        $row['daftar_item'] = !empty($rincian_menu) ? implode(', ', $rincian_menu) : '-';
        $row['url_bukti']   = ($file_bukti !== '' && is_file('../uploads/bukti_bayar/' . $file_bukti)) ? '../uploads/bukti_bayar/' . $file_bukti : '';
        $daftar_pesanan[]   = $row;
    }
    mysqli_stmt_close($stmt_det);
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
        .btn-lihat-bukti { display:inline-flex; align-items:center; gap:8px; padding:6px 10px; border-radius:10px; background:#FEF3C7; color:#92400E; border:1px solid #FDE68A; font-size:0.78rem; font-weight:700; cursor:pointer; }
        .modal-overlay { display:none; position:fixed; inset:0; background:rgba(35,31,32,0.72); z-index:9999; align-items:center; justify-content:center; padding:20px; }
        .modal-overlay.aktif { display:flex; }
        .modal-card { background:#FFFFFF; border-radius:16px; max-width:560px; width:100%; overflow:hidden; border:1px solid #E2DDD5; }
        .modal-header, .modal-footer { padding:14px 18px; display:flex; justify-content:space-between; align-items:center; }
        .modal-body { padding:18px; text-align:center; background:#F4F1EC; }
        .modal-body img { max-width:100%; max-height:65vh; border-radius:10px; object-fit:contain; }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <?php include '../includes/admin_sidebar.php'; ?>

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
                                <th>Tanggal & Jam Kirim</th>
                                <th>Menu & Porsi</th>
                                <th>Pelanggan & Alamat</th>
                                <?php if (!$mode_jadwal): ?>
                                    <th>Total</th>
                                    <th>Bukti Transfer</th>
                                <?php endif; ?>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($daftar_pesanan)): ?>
                                <?php foreach ($daftar_pesanan as $p): ?>
                                    <?php $st = $p['status_pesanan']; ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($p['no_nota']); ?></strong></td>
                                        <td>
                                            <strong><?php echo formatTanggalIndo($p['tanggal_acara']); ?></strong>
                                            <div style="font-size:0.8rem; color:#D95D39; font-weight:700;"><?php echo date('H:i', strtotime($p['jam_kirim'])); ?> WIB</div>
                                        </td>
                                        <td><strong><?php echo htmlspecialchars($p['daftar_item']); ?></strong></td>
                                        <td>
                                            <div><strong><?php echo htmlspecialchars($p['nama_lengkap'] ?? 'Pelanggan'); ?></strong></div>
                                            <div style="font-size:0.82rem; color:#6B6560;"><?php echo htmlspecialchars($p['alamat_pengiriman']); ?></div>
                                        </td>
                                        <?php if (!$mode_jadwal): ?>
                                            <td style="white-space:nowrap;"><strong><?php echo formatRupiah($p['total_bayar']); ?></strong></td>
                                            <td>
                                                <?php if (!empty($p['metode_bayar'])): ?>
                                                    <div style="font-size:0.78rem; font-weight:700; color:#3B6E5C; margin-bottom:5px;">💳 <?php echo htmlspecialchars($p['metode_bayar']); ?></div>
                                                <?php endif; ?>
                                                <?php if ($p['url_bukti'] !== ''): ?>
                                                    <button type="button" class="btn-lihat-bukti" onclick="bukaModalBukti('<?php echo htmlspecialchars($p['url_bukti'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($p['no_nota'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($p['metode_bayar'] ?? 'Transfer', ENT_QUOTES); ?>')">
                                                        <span>🔍 Lihat Bukti</span>
                                                    </button>
                                                <?php else: ?>
                                                    <span style="font-size:0.82rem; color:#6B6560;">Belum diunggah</span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endif; ?>
                                        <td>
                                            <span class="badge-status <?php echo in_array($st, ['Diproses', 'Dikirim', 'Selesai']) ? 'badge-sage' : ($st === 'Menunggu Konfirmasi' ? 'badge-amber' : ''); ?>">
                                                <?php echo htmlspecialchars($st); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" action="" style="display:flex; gap:6px; align-items:center; margin-bottom:6px;">
                                                <?php echo csrfField(); ?>
                                                <input type="hidden" name="id_pesanan" value="<?php echo (int) $p['id_pesanan']; ?>">
                                                <select name="status_baru" class="form-control" style="padding:6px 8px; font-size:0.82rem; width:auto;">
                                                    <?php foreach (['Menunggu Bayar', 'Menunggu Konfirmasi', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'] as $opt_st): ?>
                                                        <option value="<?php echo $opt_st; ?>" <?php echo ($st === $opt_st) ? 'selected' : ''; ?>><?php echo $opt_st; ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" name="ubah_status" class="btn btn-primary btn-sm">Simpan</button>
                                            </form>
                                            <a href="pesanan_detail.php?id=<?php echo (int) $p['id_pesanan']; ?>" class="link-all">Detail & Verifikasi →</a>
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

    <div class="modal-overlay" id="modalBukti" onclick="tutupModalBukti()">
        <div class="modal-card" onclick="event.stopPropagation()">
            <div class="modal-header">
                <strong id="judulModalBukti">Bukti Transfer</strong>
                <button type="button" onclick="tutupModalBukti()" style="border:none; background:none; font-size:1.2rem; cursor:pointer;">✕</button>
            </div>
            <div class="modal-body">
                <img id="imgModalBukti" src="" alt="Foto Bukti Transfer">
            </div>
            <div class="modal-footer">
                <span id="infoMetodeModal" style="font-size:0.85rem; font-weight:700; color:#3B6E5C;"></span>
                <button type="button" onclick="tutupModalBukti()" class="btn btn-primary btn-sm">Tutup</button>
            </div>
        </div>
    </div>

    <script>
        function bukaModalBukti(urlGambar, kodePesanan, metodeBayar) {
            document.getElementById('judulModalBukti').textContent = 'Bukti Transfer - ' + kodePesanan;
            document.getElementById('imgModalBukti').src = urlGambar;
            document.getElementById('infoMetodeModal').textContent = '💳 ' + metodeBayar;
            document.getElementById('modalBukti').classList.add('aktif');
        }
        function tutupModalBukti() {
            document.getElementById('modalBukti').classList.remove('aktif');
        }
    </script>
</body>
</html>