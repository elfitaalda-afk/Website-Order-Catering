<?php
require_once '../config/koneksi.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];

$kolom_pesanan = [];
$res_kp = mysqli_query($conn, "SHOW COLUMNS FROM pesanan");
if ($res_kp) {
    while ($c = mysqli_fetch_assoc($res_kp)) {
        $kolom_pesanan[] = $c['Field'];
    }
}

$col_kode       = in_array('kode_pesanan', $kolom_pesanan) ? 'kode_pesanan' : (in_array('no_nota', $kolom_pesanan) ? 'no_nota' : 'id_pesanan');
$col_total      = in_array('total_harga', $kolom_pesanan) ? 'total_harga' : (in_array('total_bayar', $kolom_pesanan) ? 'total_bayar' : 'total');
$col_status     = in_array('status_pesanan', $kolom_pesanan) ? 'status_pesanan' : 'status';
$col_sbayar     = in_array('status_pembayaran', $kolom_pesanan) ? 'status_pembayaran' : '';
$col_acara      = in_array('tanggal_acara', $kolom_pesanan) ? 'tanggal_acara' : (in_array('tgl_acara', $kolom_pesanan) ? 'tgl_acara' : 'tanggal_kirim');
$col_waktu      = in_array('waktu_acara', $kolom_pesanan) ? 'waktu_acara' : (in_array('jam_acara', $kolom_pesanan) ? 'jam_acara' : '');
$col_pengiriman = in_array('metode_pengiriman', $kolom_pesanan) ? 'metode_pengiriman' : (in_array('jenis_pengiriman', $kolom_pesanan) ? 'jenis_pengiriman' : '');
$col_tgl_pesan  = in_array('created_at', $kolom_pesanan) ? 'created_at' : (in_array('tanggal_pesan', $kolom_pesanan) ? 'tanggal_pesan' : '');

$cek_pb = mysqli_query($conn, "SHOW TABLES LIKE 'pembayaran'");
$ada_pb = ($cek_pb && mysqli_num_rows($cek_pb) > 0);
$col_pb_status = '';
if ($ada_pb) {
    $res_kpb = mysqli_query($conn, "SHOW COLUMNS FROM pembayaran");
    if ($res_kpb) {
        while ($cp = mysqli_fetch_assoc($res_kpb)) {
            if (in_array($cp['Field'], ['status_verifikasi', 'status_pembayaran', 'status_bayar', 'status'])) {
                $col_pb_status = $cp['Field'];
                break;
            }
        }
    }
}

$daftar_pesanan = [];
$q_list = mysqli_query($conn, "SELECT * FROM pesanan WHERE id_user = $id_user ORDER BY id_pesanan DESC");
if ($q_list) {
    while ($row = mysqli_fetch_assoc($q_list)) {
        $id_p = (int) $row['id_pesanan'];
        $status_bayar = ($col_sbayar !== '' && !empty($row[$col_sbayar])) ? $row[$col_sbayar] : 'Belum Bayar';

        if ($ada_pb) {
            $q_pb = mysqli_query($conn, "SELECT * FROM pembayaran WHERE id_pesanan = $id_p ORDER BY 1 DESC LIMIT 1");
            if ($q_pb && $r_pb = mysqli_fetch_assoc($q_pb)) {
                $status_bayar = $r_pb['status_verifikasi'] ?? $r_pb['status_pembayaran'] ?? $r_pb['status'] ?? 'Menunggu Verifikasi';
            }
        }

        $status_order = $row[$col_status] ?? 'Menunggu Bayar';
        if ($status_bayar === 'Menunggu Verifikasi' && in_array($status_order, ['Menunggu Bayar', 'Belum Bayar'])) {
            $status_order = 'Menunggu Konfirmasi';
        }

        // Otomatis tandai pembayaran Terverifikasi jika pesanan sudah Diproses, Dikirim, atau Selesai
        if (in_array($status_order, ['Diproses', 'Dikirim', 'Selesai']) && !in_array($status_bayar, ['Terverifikasi', 'Lunas'])) {
            $status_bayar = 'Terverifikasi';
            if ($ada_pb && $col_pb_status !== '') {
                @mysqli_query($conn, "UPDATE pembayaran SET $col_pb_status = 'Terverifikasi' WHERE id_pesanan = $id_p");
            }
            if ($col_sbayar !== '') {
                @mysqli_query($conn, "UPDATE pesanan SET $col_sbayar = 'Terverifikasi' WHERE id_pesanan = $id_p");
            }
        }

        $row['_status_bayar_tampil'] = $status_bayar;
        $row['_status_order_tampil'] = $status_order;
        $daftar_pesanan[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya - Njam-njam Kitchen</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css?v=3">
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:20px;">
    <div>
        <span style="display:inline-block; padding:5px 12px; border-radius:999px; background:#FDF0EC; color:#D95D39; font-size:0.78rem; font-weight:700; margin-bottom:6px;">
            📦 Riwayat & Status Order
        </span>
        <h1 style="margin:0; font-size:1.65rem; color:#231F20;">Pesanan Saya</h1>
        <p style="margin:4px 0 0; color:#6B6560; font-size:0.9rem;">Pantau status pembayaran, proses dapur, dan cetak nota pesanan Anda.</p>
    </div>
    <a href="../index.php" style="padding:11px 18px; border-radius:12px; background:#D95D39; color:#FFFFFF; font-weight:700; font-size:0.88rem; text-decoration:none;">
        + Pesan Lagi
    </a>
</div>

<div style="background:#FFFFFF; border:1px solid #E2DDD5; border-radius:18px; padding:22px;">
    <h2 style="margin:0 0 16px; font-size:1.05rem; color:#231F20;">Daftar Riwayat Pesanan (<?php echo count($daftar_pesanan); ?>)</h2>

    <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse; font-size:0.88rem;">
            <thead>
                <tr style="background:#FAF8F5; color:#6B6560; text-align:left;">
                    <th style="padding:12px 14px; border-radius:10px 0 0 10px;">No. Nota</th>
                    <th style="padding:12px 14px;">Jadwal Acara</th>
                    <th style="padding:12px 14px;">Total Bayar</th>
                    <th style="padding:12px 14px;">Status Pembayaran</th>
                    <th style="padding:12px 14px;">Status Pesanan</th>
                    <th style="padding:12px 14px; border-radius:0 10px 10px 0;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($daftar_pesanan)): ?>
                    <?php foreach ($daftar_pesanan as $p): ?>
                        <?php
                            $id_p   = (int) $p['id_pesanan'];
                            $kode   = $p[$col_kode] ?? ('NNK-' . str_pad($id_p, 4, '0', STR_PAD_LEFT));
                            $sbayar = $p['_status_bayar_tampil'];
                            $sorder = $p['_status_order_tampil'];
                        ?>
                        <tr style="border-bottom:1px solid #F2EFE9;">
                            <td style="padding:14px;">
                                <strong style="display:block; color:#231F20;"><?php echo htmlspecialchars($kode); ?></strong>
                                <?php if ($col_tgl_pesan !== '' && !empty($p[$col_tgl_pesan])): ?>
                                    <small style="color:#6B6560;">Dipesan: <?php echo date('d/m/Y H:i', strtotime($p[$col_tgl_pesan])); ?></small>
                                <?php endif; ?>
                            </td>
                            <td style="padding:14px;">
                                <strong style="display:block; color:#231F20;">
                                    <?php echo !empty($p[$col_acara]) ? date('d F Y', strtotime($p[$col_acara])) : '-'; ?>
                                </strong>
                                <small style="color:#6B6560;">
                                    <?php echo ($col_waktu !== '' && !empty($p[$col_waktu])) ? 'Pukul ' . htmlspecialchars($p[$col_waktu]) : ''; ?>
                                    <?php echo ($col_pengiriman !== '' && !empty($p[$col_pengiriman])) ? ' (' . htmlspecialchars($p[$col_pengiriman]) . ')' : ''; ?>
                                </small>
                            </td>
                            <td style="padding:14px; font-weight:800; color:#231F20;">
                                Rp <?php echo number_format((float) ($p[$col_total] ?? 0), 0, ',', '.'); ?>
                            </td>
                            <td style="padding:14px;">
                                <span style="display:inline-block; padding:5px 12px; border-radius:999px; font-size:0.78rem; font-weight:700; background:<?php echo in_array($sbayar, ['Terverifikasi', 'Lunas']) ? '#EAF4F0' : '#FEF3C7'; ?>; color:<?php echo in_array($sbayar, ['Terverifikasi', 'Lunas']) ? '#244B3E' : '#92400E'; ?>;">
                                    <?php echo htmlspecialchars($sbayar); ?>
                                </span>
                            </td>
                            <td style="padding:14px;">
                                <span style="display:inline-block; padding:5px 12px; border-radius:999px; font-size:0.78rem; font-weight:700; background:<?php echo in_array($sorder, ['Diproses', 'Dikirim', 'Selesai']) ? '#EAF4F0' : '#FDF0EC'; ?>; color:<?php echo in_array($sorder, ['Diproses', 'Dikirim', 'Selesai']) ? '#244B3E' : '#D95D39'; ?>;">
                                    <?php echo htmlspecialchars($sorder); ?>
                                </span>
                            </td>
                            <td style="padding:14px; white-space:nowrap;">
                                <a href="detail_pesanan.php?id=<?php echo $id_p; ?>" style="display:inline-block; padding:7px 13px; border-radius:8px; background:#D95D39; color:#FFFFFF; font-weight:700; font-size:0.8rem; text-decoration:none; margin-right:4px;">Detail</a>
                                <a href="cetak_nota.php?id=<?php echo $id_p; ?>" style="display:inline-block; padding:7px 13px; border-radius:8px; border:1px solid #E2DDD5; background:#FFFFFF; color:#231F20; font-weight:700; font-size:0.8rem; text-decoration:none;">Nota</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="padding:24px; text-align:center; color:#6B6560;">Belum ada riwayat pesanan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
</body>
</html>