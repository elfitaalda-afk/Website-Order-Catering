<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../includes/cek_akses.php';
/** @var mysqli $conn */

wajibLogin();

$id_user    = (int) $_SESSION['id_user'];
$role_user  = $_SESSION['role'] ?? 'pelanggan';
$id_pesanan = (int) ($_GET['id'] ?? 0);

if ($id_pesanan <= 0) {
    header("Location: pesanan_saya.php");
    exit;
}

if ($role_user === 'admin') {
    $stmt = mysqli_prepare($conn, "SELECT p.*, u.nama_lengkap, u.email, u.no_whatsapp, pb.metode_bayar, pb.status_verifikasi
            FROM pesanan p
            JOIN users u ON p.id_user = u.id_user
            LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
            WHERE p.id_pesanan = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $id_pesanan);
} else {
    $stmt = mysqli_prepare($conn, "SELECT p.*, u.nama_lengkap, u.email, u.no_whatsapp, pb.metode_bayar, pb.status_verifikasi
            FROM pesanan p
            JOIN users u ON p.id_user = u.id_user
            LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
            WHERE p.id_pesanan = ? AND p.id_user = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "ii", $id_pesanan, $id_user);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$pesanan = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$pesanan) {
    header("Location: pesanan_saya.php");
    exit;
}

$items_pesanan  = [];
$subtotal_items = 0;
$stmt_it = mysqli_prepare($conn, "SELECT dp.*, m.nama_menu FROM detail_pesanan dp LEFT JOIN menu m ON dp.id_menu = m.id_menu WHERE dp.id_pesanan = ?");
mysqli_stmt_bind_param($stmt_it, "i", $id_pesanan);
mysqli_stmt_execute($stmt_it);
$res_it = mysqli_stmt_get_result($stmt_it);
while ($it = mysqli_fetch_assoc($res_it)) {
    $subtotal_items += (int) $it['subtotal'];
    $items_pesanan[] = $it;
}
mysqli_stmt_close($stmt_it);

$status_bayar = $pesanan['status_verifikasi'] ?? 'Menunggu';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota Pesanan - <?php echo htmlspecialchars($pesanan['no_nota']); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css?v=8">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/nota.css">
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div class="nota-wrapper">
    <div class="no-print" style="display:flex; justify-content:space-between; margin-bottom:18px; gap:10px;">
        <a href="<?php echo $role_user === 'admin' ? '../admin/pesanan_detail.php?id=' . $id_pesanan : 'pesanan_saya.php'; ?>" class="btn btn-sm">← Kembali</a>
        <button type="button" onclick="window.print()" class="btn btn-primary btn-sm">🖨️ Cetak / Simpan PDF</button>
    </div>

    <div class="nota-header">
        <div class="nota-brand">
            <h2>🍲 Njam-njam Kitchen</h2>
            <p>Jl. Prof. Dr. Hamka No. 45, Air Tawar, Padang</p>
            <p>Senin – Minggu (07.00 – 20.00 WIB)</p>
        </div>
        <div class="nota-title">
            <h3>INVOICE / NOTA</h3>
            <p><strong><?php echo htmlspecialchars($pesanan['no_nota']); ?></strong></p>
            <p style="font-size:0.82rem; color:#6B6560;">Tgl Pesan: <?php echo date('d/m/Y H:i', strtotime($pesanan['tanggal_pesan'])); ?> WIB</p>
        </div>
    </div>

    <div class="nota-meta">
        <div>
            <strong>Data Pemesan:</strong><br>
            <?php echo htmlspecialchars($pesanan['nama_lengkap']); ?><br>
            WA: <?php echo htmlspecialchars($pesanan['no_whatsapp'] ?? '-'); ?><br>
            Email: <?php echo htmlspecialchars($pesanan['email']); ?>
        </div>
        <div>
            <strong>Pelaksanaan Acara:</strong><br>
            Tanggal: <?php echo formatTanggalIndo($pesanan['tanggal_acara']); ?> • <?php echo date('H:i', strtotime($pesanan['jam_kirim'])); ?> WIB<br>
            Metode: <?php echo htmlspecialchars($pesanan['metode_ambil']); ?><br>
            Lokasi: <?php echo htmlspecialchars($pesanan['alamat_pengiriman']); ?>
        </div>
    </div>

    <table class="table" style="margin-bottom:18px;">
        <thead>
            <tr>
                <th>No</th>
                <th>Paket Menu</th>
                <th style="text-align:right;">Harga Satuan</th>
                <th style="text-align:center;">Porsi</th>
                <th style="text-align:right;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items_pesanan as $idx => $item): ?>
                <tr>
                    <td><?php echo $idx + 1; ?></td>
                    <td><strong><?php echo htmlspecialchars($item['nama_menu'] ?? 'Menu'); ?></strong></td>
                    <td style="text-align:right;"><?php echo formatRupiah($item['harga_saat_pesan']); ?></td>
                    <td style="text-align:center;"><?php echo (int) $item['jumlah_porsi']; ?> porsi</td>
                    <td style="text-align:right;"><strong><?php echo formatRupiah($item['subtotal']); ?></strong></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="nota-meta" style="background:#FAF8F5; padding:16px; border-radius:12px; border:1px solid #E2DDD5;">
        <div>
            <strong>Info Pembayaran:</strong><br>
            Metode: <?php echo htmlspecialchars($pesanan['metode_bayar'] ?? 'Transfer Bank'); ?><br>
            Status Bayar: <strong><?php echo htmlspecialchars($status_bayar); ?></strong><br>
            Status Order: <strong><?php echo htmlspecialchars($pesanan['status_pesanan']); ?></strong><br>
            <small style="color:#6B6560;">BCA: 1234567890 | BRI: 0987654321 | Mandiri: 1122334455</small>
        </div>
        <div style="text-align:right;">
            <div>Subtotal: <strong><?php echo formatRupiah($subtotal_items); ?></strong></div>
            <div>Diskon Voucher: <strong>- <?php echo formatRupiah($pesanan['diskon_voucher']); ?></strong></div>
            <div style="font-size:1.15rem; font-weight:800; color:#D95D39; margin-top:8px;">
                TOTAL: <?php echo formatRupiah($pesanan['total_bayar']); ?>
            </div>
        </div>
    </div>

    <div class="nota-footer">
        <span>Terima kasih telah memesan di Njam-njam Kitchen!</span>
        <span>Bukti transaksi sah diterbitkan sistem.</span>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
</body>
</html>