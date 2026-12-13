<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../includes/cek_akses.php';
/** @var mysqli $conn */

wajibPelanggan();

$id_user    = (int) $_SESSION['id_user'];
$id_pesanan = (int) ($_GET['id'] ?? 0);

if ($id_pesanan <= 0) {
    header("Location: pesanan_saya.php");
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT p.*, pb.metode_bayar, pb.bukti_transfer, pb.tanggal_bayar, pb.status_verifikasi
        FROM pesanan p
        LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
        WHERE p.id_pesanan = ? AND p.id_user = ?
        LIMIT 1");
mysqli_stmt_bind_param($stmt, "ii", $id_pesanan, $id_user);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$pesanan = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$pesanan) {
    header("Location: pesanan_saya.php");
    exit;
}

$error_upload = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['bukti_transfer'])) {
    wajibCsrf();
    $metode_dipilih = trim($_POST['metode_pembayaran'] ?? 'Transfer Bank BCA');

    if (in_array($pesanan['status_pesanan'], ['Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'], true)) {
        $error_upload = "Status pesanan ini tidak lagi menerima unggahan bukti transfer.";
    } else {
        $hasil_upload = uploadGambarAman($_FILES['bukti_transfer'], '../uploads/bukti_bayar', 'bukti_' . $id_pesanan);
        if (!$hasil_upload['sukses']) {
            $error_upload = $hasil_upload['pesan'];
        } else {
            $nama_file_bukti = $hasil_upload['nama_file'];
            $total_bayar     = (int) $pesanan['total_bayar'];

            if (!empty($pesanan['bukti_transfer'])) {
                $lama = '../uploads/bukti_bayar/' . basename($pesanan['bukti_transfer']);
                if (is_file($lama)) @unlink($lama);
            }

            mysqli_begin_transaction($conn);
            try {
                $stmt_pb = mysqli_prepare($conn, "UPDATE pembayaran SET metode_bayar = ?, bukti_transfer = ?, tanggal_bayar = NOW(), status_verifikasi = 'Menunggu Verifikasi' WHERE id_pesanan = ?");
                mysqli_stmt_bind_param($stmt_pb, "ssi", $metode_dipilih, $nama_file_bukti, $id_pesanan);
                mysqli_stmt_execute($stmt_pb);
                if (mysqli_stmt_affected_rows($stmt_pb) === 0) {
                    mysqli_stmt_close($stmt_pb);
                    $stmt_ins = mysqli_prepare($conn, "INSERT INTO pembayaran (id_pesanan, metode_bayar, jumlah_bayar, bukti_transfer, tanggal_bayar, status_verifikasi) VALUES (?, ?, ?, ?, NOW(), 'Menunggu Verifikasi')");
                    mysqli_stmt_bind_param($stmt_ins, "isis", $id_pesanan, $metode_dipilih, $total_bayar, $nama_file_bukti);
                    mysqli_stmt_execute($stmt_ins);
                    mysqli_stmt_close($stmt_ins);
                } else {
                    mysqli_stmt_close($stmt_pb);
                }

                $stmt_up = mysqli_prepare($conn, "UPDATE pesanan SET status_pesanan = 'Menunggu Konfirmasi' WHERE id_pesanan = ? AND id_user = ?");
                mysqli_stmt_bind_param($stmt_up, "ii", $id_pesanan, $id_user);
                mysqli_stmt_execute($stmt_up);
                mysqli_stmt_close($stmt_up);

                mysqli_commit($conn);
                $_SESSION['flash_sukses_bayar'] = "Bukti pembayaran berhasil dikirim! Pesanan Anda sedang menunggu konfirmasi Admin.";
                header("Location: detail_pesanan.php?id=" . $id_pesanan);
                exit;
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $error_upload = "Terjadi kesalahan saat menyimpan data pembayaran.";
            }
        }
    }
}

$items_pesanan = [];
$stmt_it = mysqli_prepare($conn, "SELECT dp.*, m.nama_menu FROM detail_pesanan dp LEFT JOIN menu m ON dp.id_menu = m.id_menu WHERE dp.id_pesanan = ?");
mysqli_stmt_bind_param($stmt_it, "i", $id_pesanan);
mysqli_stmt_execute($stmt_it);
$res_it = mysqli_stmt_get_result($stmt_it);
while ($it = mysqli_fetch_assoc($res_it)) {
    $items_pesanan[] = $it;
}
mysqli_stmt_close($stmt_it);

$file_bukti        = basename($pesanan['bukti_transfer'] ?? '');
$url_bukti         = ($file_bukti !== '' && is_file('../uploads/bukti_bayar/' . $file_bukti)) ? '../uploads/bukti_bayar/' . $file_bukti : '';
$status_verifikasi = $pesanan['status_verifikasi'] ?? 'Menunggu';
$metode_tersimpan  = $pesanan['metode_bayar'] ?? 'Transfer Bank BCA';
$waktu_upload      = !empty($pesanan['tanggal_bayar']) ? date('d/m/Y H:i', strtotime($pesanan['tanggal_bayar'])) : '';
$status_pesanan    = $pesanan['status_pesanan'];

$flash_sukses = $_SESSION['flash_sukses_bayar'] ?? '';
unset($_SESSION['flash_sukses_bayar']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail & Pembayaran - <?php echo htmlspecialchars($pesanan['no_nota']); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css?v=5">
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div style="max-width:920px; margin:0 auto; padding-bottom:32px;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:18px;">
        <div>
            <a href="pesanan_saya.php" style="font-size:0.85rem; font-weight:700; color:#D95D39; text-decoration:none;">← Kembali ke Pesanan Saya</a>
            <h1 style="margin:4px 0 0; font-size:1.5rem; color:#231F20;">Detail Pesanan #<?php echo htmlspecialchars($pesanan['no_nota']); ?></h1>
        </div>
        <a href="cetak_nota.php?id=<?php echo $id_pesanan; ?>" style="padding:9px 16px; border-radius:10px; border:1px solid #E2DDD5; background:#FFFFFF; color:#231F20; font-weight:700; font-size:0.85rem; text-decoration:none;">🖨️ Cetak Nota</a>
    </div>

    <?php if ($flash_sukses !== ''): ?>
        <div class="alert alert-success">✅ <?php echo htmlspecialchars($flash_sukses); ?></div>
    <?php endif; ?>

    <?php if ($error_upload !== ''): ?>
        <div class="alert alert-error">⚠️ <?php echo htmlspecialchars($error_upload); ?></div>
    <?php endif; ?>

    <div style="background:#FFFFFF; border:1px solid #E2DDD5; border-radius:18px; padding:22px; margin-bottom:20px;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; padding-bottom:14px; border-bottom:1px solid #EFECE6; margin-bottom:16px;">
            <strong style="font-size:1.05rem; color:#231F20;">Ringkasan Pesanan & Pengiriman</strong>
            <span style="padding:5px 12px; border-radius:999px; font-size:0.8rem; font-weight:700; background:#FDF0EC; color:#D95D39;">
                Status Pesanan: <?php echo htmlspecialchars($status_pesanan); ?>
            </span>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:14px; font-size:0.88rem; margin-bottom:18px;">
            <div>
                <span style="color:#6B6560; display:block;">Jadwal Acara / Kirim</span>
                <strong><?php echo formatTanggalIndo($pesanan['tanggal_acara']); ?> • Pukul <?php echo date('H:i', strtotime($pesanan['jam_kirim'])); ?> WIB</strong>
            </div>
            <div>
                <span style="color:#6B6560; display:block;">Pengiriman</span>
                <strong><?php echo htmlspecialchars($pesanan['metode_ambil']); ?></strong>
            </div>
            <div>
                <span style="color:#6B6560; display:block;">Alamat Tujuan</span>
                <strong><?php echo htmlspecialchars($pesanan['alamat_pengiriman']); ?></strong>
            </div>
        </div>

        <table style="width:100%; border-collapse:collapse; font-size:0.88rem;">
            <thead>
                <tr style="background:#FAF8F5; text-align:left; color:#6B6560;">
                    <th style="padding:10px 12px;">Menu</th>
                    <th style="padding:10px 12px;">Jumlah</th>
                    <th style="padding:10px 12px; text-align:right;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items_pesanan as $it): ?>
                    <tr style="border-bottom:1px solid #F2EFE9;">
                        <td style="padding:10px 12px; font-weight:600;"><?php echo htmlspecialchars($it['nama_menu'] ?? 'Menu Katering'); ?></td>
                        <td style="padding:10px 12px;"><?php echo (int) $it['jumlah_porsi']; ?> porsi</td>
                        <td style="padding:10px 12px; text-align:right; font-weight:700;"><?php echo formatRupiah($it['subtotal']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2" style="padding:14px 12px 4px; font-weight:800; font-size:1rem;">Total Pembayaran</td>
                    <td style="padding:14px 12px 4px; text-align:right; font-weight:800; font-size:1.1rem; color:#D95D39;">
                        <?php echo formatRupiah($pesanan['total_bayar']); ?>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div style="background:#FFFFFF; border:1px solid #E2DDD5; border-radius:18px; padding:22px;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
            <strong style="font-size:1.05rem; color:#231F20;">Pembayaran & Bukti Transfer</strong>
            <span style="padding:5px 12px; border-radius:999px; font-size:0.78rem; font-weight:700; background:<?php echo ($status_verifikasi === 'Valid') ? '#EAF4F0' : '#FEF3C7'; ?>; color:<?php echo ($status_verifikasi === 'Valid') ? '#244B3E' : '#92400E'; ?>;">
                Status Verifikasi: <?php echo htmlspecialchars($status_verifikasi); ?>
            </span>
        </div>

        <div style="background:#FAF8F5; border:1px solid #E2DDD5; border-radius:12px; padding:14px 16px; font-size:0.86rem; margin-bottom:18px;">
            <strong style="display:block; margin-bottom:6px; color:#231F20;">Rekening Pembayaran Njam-njam Kitchen:</strong>
            <ul style="margin:0; padding-left:18px; color:#4B4642; line-height:1.6;">
                <li><strong>BCA:</strong> 1234567890 a.n Njam Njam Kitchen</li>
                <li><strong>BRI:</strong> 0987654321 a.n Njam Njam Kitchen</li>
                <li><strong>Mandiri:</strong> 1122334455 a.n Njam Njam Kitchen</li>
            </ul>
        </div>

        <?php if ($url_bukti !== ''): ?>
            <div style="margin-bottom:16px;">
                <p style="font-size:0.85rem; color:#6B6560; margin-bottom:10px;">
                    Bukti transfer yang diunggah <?php echo $waktu_upload !== '' ? '(' . htmlspecialchars($waktu_upload) . ')' : ''; ?> via <strong><?php echo htmlspecialchars($metode_tersimpan); ?></strong>:
                </p>
                <div style="max-width:340px; border-radius:14px; overflow:hidden; border:1.5px solid #E2DDD5; background:#FAF8F5;">
                    <a href="<?php echo htmlspecialchars($url_bukti); ?>" target="_blank" rel="noopener">
                        <img src="<?php echo htmlspecialchars($url_bukti); ?>" alt="Bukti Transfer" style="width:100%; display:block; object-fit:cover;">
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!in_array($status_pesanan, ['Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'], true)): ?>
            <form method="POST" enctype="multipart/form-data">
                <?php echo csrfField(); ?>
                <div style="margin-bottom:12px;">
                    <label style="display:block; font-size:0.84rem; font-weight:700; margin-bottom:6px;">Metode Transfer yang Digunakan</label>
                    <select name="metode_pembayaran" class="form-control">
                        <option value="Transfer Bank BCA" <?php echo ($metode_tersimpan === 'Transfer Bank BCA') ? 'selected' : ''; ?>>Transfer Bank BCA</option>
                        <option value="Transfer Bank BRI" <?php echo ($metode_tersimpan === 'Transfer Bank BRI') ? 'selected' : ''; ?>>Transfer Bank BRI</option>
                        <option value="Transfer Bank Mandiri" <?php echo ($metode_tersimpan === 'Transfer Bank Mandiri') ? 'selected' : ''; ?>>Transfer Bank Mandiri</option>
                        <option value="QRIS" <?php echo ($metode_tersimpan === 'QRIS') ? 'selected' : ''; ?>>QRIS Njam Njam Kitchen</option>
                    </select>
                </div>

                <div style="margin-bottom:14px;">
                    <label style="display:block; font-size:0.84rem; font-weight:700; margin-bottom:6px;"><?php echo $url_bukti !== '' ? 'Ganti Foto Bukti Transfer' : 'Upload Foto Bukti Transfer'; ?> (JPG/PNG/WEBP, Maks 2MB)</label>
                    <input type="file" name="bukti_transfer" accept="image/jpeg,image/png,image/webp" required class="form-control">
                </div>

                <button type="submit" class="btn btn-primary btn-block">Kirim Bukti Pembayaran</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
</body>
</html>