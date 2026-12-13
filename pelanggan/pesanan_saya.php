<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../includes/cek_akses.php';
/** @var mysqli $conn */

wajibPelanggan();
autoBatalPesananTelat($conn);

$id_user = (int) $_SESSION['id_user'];
$daftar_pesanan = [];

$stmt = mysqli_prepare($conn, "SELECT p.*, pb.status_verifikasi, u.id_ulasan
        FROM pesanan p
        LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
        LEFT JOIN ulasan u ON p.id_pesanan = u.id_pesanan
        WHERE p.id_user = ?
        ORDER BY p.id_pesanan DESC");
mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($res)) {
    $daftar_pesanan[] = $row;
}
mysqli_stmt_close($stmt);

$pesan_sukses = $_SESSION['pesan_sukses'] ?? '';
$pesan_error  = $_SESSION['pesan_error'] ?? '';
unset($_SESSION['pesan_sukses'], $_SESSION['pesan_error']);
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

<?php if ($pesan_sukses !== ''): ?>
    <div class="alert alert-success">✅ <?php echo htmlspecialchars($pesan_sukses); ?></div>
<?php endif; ?>

<?php if ($pesan_error !== ''): ?>
    <div class="alert alert-error">⚠️ <?php echo htmlspecialchars($pesan_error); ?></div>
<?php endif; ?>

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
                            $sbayar = $p['status_verifikasi'] ?? 'Menunggu';
                            $sorder = $p['status_pesanan'];
                        ?>
                        <tr style="border-bottom:1px solid #F2EFE9;">
                            <td style="padding:14px;">
                                <strong style="display:block; color:#231F20;"><?php echo htmlspecialchars($p['no_nota']); ?></strong>
                                <small style="color:#6B6560;">Dipesan: <?php echo date('d/m/Y H:i', strtotime($p['tanggal_pesan'])); ?></small>
                            </td>
                            <td style="padding:14px;">
                                <strong style="display:block; color:#231F20;">
                                    <?php echo formatTanggalIndo($p['tanggal_acara']); ?>
                                </strong>
                                <small style="color:#6B6560;">
                                    Pukul <?php echo date('H:i', strtotime($p['jam_kirim'])); ?> WIB (<?php echo htmlspecialchars($p['metode_ambil']); ?>)
                                </small>
                            </td>
                            <td style="padding:14px; font-weight:800; color:#231F20;">
                                <?php echo formatRupiah($p['total_bayar']); ?>
                            </td>
                            <td style="padding:14px;">
                                <span style="display:inline-block; padding:5px 12px; border-radius:999px; font-size:0.78rem; font-weight:700; background:<?php echo ($sbayar === 'Valid') ? '#EAF4F0' : '#FEF3C7'; ?>; color:<?php echo ($sbayar === 'Valid') ? '#244B3E' : '#92400E'; ?>;">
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
                                <a href="cetak_nota.php?id=<?php echo $id_p; ?>" style="display:inline-block; padding:7px 13px; border-radius:8px; border:1px solid #E2DDD5; background:#FFFFFF; color:#231F20; font-weight:700; font-size:0.8rem; text-decoration:none; margin-right:4px;">Nota</a>
                                <?php if ($sorder === 'Selesai' && empty($p['id_ulasan'])): ?>
                                    <a href="beri_ulasan.php?id=<?php echo $id_p; ?>" style="display:inline-block; padding:7px 13px; border-radius:8px; background:#3B6E5C; color:#FFFFFF; font-weight:700; font-size:0.8rem; text-decoration:none;">★ Ulas</a>
                                <?php endif; ?>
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