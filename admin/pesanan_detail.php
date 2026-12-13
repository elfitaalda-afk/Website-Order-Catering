<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../includes/cek_akses.php';
/** @var mysqli $conn */

wajibAdmin();
$id_pesanan = (int) ($_GET['id'] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT p.*, u.nama_lengkap, u.email, u.no_whatsapp,
               pb.id_pembayaran, pb.metode_bayar, pb.jumlah_bayar, pb.bukti_transfer, pb.tanggal_bayar, pb.status_verifikasi
        FROM pesanan p
        JOIN users u ON p.id_user = u.id_user
        LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
        WHERE p.id_pesanan = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id_pesanan);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$pesanan = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$pesanan) {
    header("Location: pesanan.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajibCsrf();

    if (isset($_POST['verifikasi_pembayaran'])) {
        $allowed_v    = ['Menunggu', 'Menunggu Verifikasi', 'Valid', 'Ditolak'];
        $status_verif = in_array($_POST['status_verifikasi'] ?? '', $allowed_v, true) ? $_POST['status_verifikasi'] : 'Menunggu';

        $stmt_v = mysqli_prepare($conn, "UPDATE pembayaran SET status_verifikasi = ? WHERE id_pesanan = ?");
        mysqli_stmt_bind_param($stmt_v, "si", $status_verif, $id_pesanan);
        mysqli_stmt_execute($stmt_v);
        mysqli_stmt_close($stmt_v);

        if ($status_verif === 'Valid' && in_array($pesanan['status_pesanan'], ['Menunggu Bayar', 'Menunggu Konfirmasi'], true)) {
            $stmt_p = mysqli_prepare($conn, "UPDATE pesanan SET status_pesanan = 'Diproses' WHERE id_pesanan = ?");
            mysqli_stmt_bind_param($stmt_p, "i", $id_pesanan);
            mysqli_stmt_execute($stmt_p);
            mysqli_stmt_close($stmt_p);
            $_SESSION['pesan_sukses'] = "Pembayaran divalidasi! Status pesanan diperbarui menjadi 'Diproses'.";
        } else {
            $_SESSION['pesan_sukses'] = "Status verifikasi pembayaran diubah menjadi '$status_verif'.";
        }

        header("Location: pesanan_detail.php?id=" . $id_pesanan);
        exit;
    }

    if (isset($_POST['ubah_status_pesanan'])) {
        $status_baru    = $_POST['status_pesanan'] ?? '';
        $alasan_batal   = trim($_POST['alasan_batal'] ?? '');
        $allowed_status = ['Menunggu Bayar', 'Menunggu Konfirmasi', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'];

        if (!in_array($status_baru, $allowed_status, true)) {
            $_SESSION['pesan_error'] = "Pilihan status pesanan tidak valid.";
        } elseif ($status_baru === 'Dibatalkan' && $alasan_batal === '') {
            $_SESSION['pesan_error'] = "Harap tuliskan alasan pembatalan pesanan.";
        } else {
            $stmt_up = mysqli_prepare($conn, "UPDATE pesanan SET status_pesanan = ?, alasan_batal = ? WHERE id_pesanan = ?");
            mysqli_stmt_bind_param($stmt_up, "ssi", $status_baru, $alasan_batal, $id_pesanan);
            mysqli_stmt_execute($stmt_up);
            mysqli_stmt_close($stmt_up);
            $_SESSION['pesan_sukses'] = "Status pesanan berhasil diperbarui menjadi '$status_baru'.";
        }

        header("Location: pesanan_detail.php?id=" . $id_pesanan);
        exit;
    }
}

$items_detail = [];
$stmt_d = mysqli_prepare($conn, "SELECT dp.*, m.nama_menu FROM detail_pesanan dp JOIN menu m ON dp.id_menu = m.id_menu WHERE dp.id_pesanan = ?");
mysqli_stmt_bind_param($stmt_d, "i", $id_pesanan);
mysqli_stmt_execute($stmt_d);
$res_d = mysqli_stmt_get_result($stmt_d);
while ($it = mysqli_fetch_assoc($res_d)) {
    $items_detail[] = $it;
}
mysqli_stmt_close($stmt_d);

$file_bukti = basename($pesanan['bukti_transfer'] ?? '');
$url_bukti  = ($file_bukti !== '' && is_file('../uploads/bukti_bayar/' . $file_bukti)) ? '../uploads/bukti_bayar/' . $file_bukti : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan - <?php echo htmlspecialchars($pesanan['no_nota']); ?></title>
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
                    <h1>🧾 Kelola Pesanan: <?= htmlspecialchars($pesanan['no_nota']); ?></h1>
                    <p>Pemesan: <strong><?= htmlspecialchars($pesanan['nama_lengkap']); ?></strong> (<?= htmlspecialchars($pesanan['no_whatsapp'] ?? '-'); ?>)</p>
                </div>
                <div style="display:flex; gap:8px;">
                    <a href="pesanan.php" class="btn btn-sm">← Kembali</a>
                    <a href="../pelanggan/cetak_nota.php?id=<?= $id_pesanan; ?>" class="btn btn-primary btn-sm">🖨️ Cetak Nota</a>
                </div>
            </div>

            <?php if (isset($_SESSION['pesan_sukses'])) : ?>
                <div class="alert">✅ <?= htmlspecialchars($_SESSION['pesan_sukses']); unset($_SESSION['pesan_sukses']); ?></div>
            <?php endif; ?>

            <?php if (isset($_SESSION['pesan_error'])) : ?>
                <div class="alert alert-error">⚠️ <?= htmlspecialchars($_SESSION['pesan_error']); unset($_SESSION['pesan_error']); ?></div>
            <?php endif; ?>

            <div class="dashboard-bottom-grid">
                <div class="card">
                    <div class="card-header"><span>Informasi Pengiriman & Rincian Paket</span></div>
                    <table class="orders-table" style="margin-bottom:16px;">
                        <tr><th style="width:35%;">Tanggal Acara</th><td><strong><?= formatTanggalIndo($pesanan['tanggal_acara']); ?></strong></td></tr>
                        <tr><th>Jam Kirim</th><td><strong><?= date('H:i', strtotime($pesanan['jam_kirim'])); ?> WIB</strong></td></tr>
                        <tr><th>Metode Ambil</th><td><?= htmlspecialchars($pesanan['metode_ambil']); ?></td></tr>
                        <tr><th>Alamat Lokasi</th><td><?= nl2br(htmlspecialchars($pesanan['alamat_pengiriman'])); ?></td></tr>
                        <tr><th>Catatan Acara</th><td><?= nl2br(htmlspecialchars($pesanan['catatan_acara'] ?: '-')); ?></td></tr>
                    </table>

                    <table class="orders-table">
                        <thead>
                            <tr><th>Menu</th><th>Porsi</th><th style="text-align:right;">Subtotal</th></tr>
                        </thead>
                        <tbody>
                            <?php $subtotal = 0; foreach ($items_detail as $it) : $subtotal += (int) $it['subtotal']; ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($it['nama_menu']); ?></strong><br><small><?= formatRupiah($it['harga_saat_pesan']); ?>/porsi</small></td>
                                    <td><?= (int) $it['jumlah_porsi']; ?> porsi</td>
                                    <td style="text-align:right;"><?= formatRupiah($it['subtotal']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div style="margin-top:14px; padding-top:12px; border-top:1px dashed #E2DDD5; text-align:right;">
                        <div>Subtotal: <strong><?= formatRupiah($subtotal); ?></strong></div>
                        <div>Diskon Voucher: <strong>- <?= formatRupiah($pesanan['diskon_voucher']); ?></strong></div>
                        <div style="font-size:1.1rem; font-weight:800; color:#D95D39; margin-top:4px;">Total Tagihan: <?= formatRupiah($pesanan['total_bayar']); ?></div>
                    </div>
                </div>

                <div>
                    <div class="card" style="margin-bottom:18px;">
                        <div class="card-header"><span>1. Verifikasi Bukti Transfer</span></div>
                        <p style="margin-bottom:6px;"><strong>Metode:</strong> <?= htmlspecialchars($pesanan['metode_bayar'] ?? '-'); ?></p>
                        <p style="margin-bottom:12px;"><strong>Status:</strong> <span class="badge-status badge-amber"><?= htmlspecialchars($pesanan['status_verifikasi'] ?? 'Menunggu'); ?></span></p>

                        <?php if ($url_bukti !== '') : ?>
                            <a href="<?= htmlspecialchars($url_bukti); ?>" target="_blank" rel="noopener">
                                <img src="<?= htmlspecialchars($url_bukti); ?>" style="width:100%; max-height:240px; object-fit:contain; border-radius:10px; border:1px solid #E2DDD5; margin-bottom:12px;" alt="Bukti Transfer">
                            </a>
                        <?php else : ?>
                            <div class="alert alert-error" style="margin-bottom:12px;">Pelanggan belum mengunggah bukti transfer.</div>
                        <?php endif; ?>

                        <form method="POST" action="pesanan_detail.php?id=<?= $id_pesanan; ?>">
                            <?php echo csrfField(); ?>
                            <div class="form-group">
                                <label class="form-label">Keputusan Verifikasi</label>
                                <select name="status_verifikasi" class="form-control">
                                    <?php foreach (['Menunggu', 'Menunggu Verifikasi', 'Valid', 'Ditolak'] as $sv): ?>
                                        <option value="<?= $sv; ?>" <?= (($pesanan['status_verifikasi'] ?? '') === $sv) ? 'selected' : ''; ?>><?= $sv; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" name="verifikasi_pembayaran" class="btn btn-sage btn-block">Simpan Verifikasi</button>
                        </form>
                    </div>

                    <div class="card">
                        <div class="card-header"><span>2. Progres Pesanan</span></div>
                        <form method="POST" action="pesanan_detail.php?id=<?= $id_pesanan; ?>">
                            <?php echo csrfField(); ?>
                            <div class="form-group">
                                <label class="form-label">Status Pesanan</label>
                                <select name="status_pesanan" id="selectStatusPesanan" class="form-control" onchange="toggleAlasanBatalAdmin()">
                                    <?php foreach (['Menunggu Bayar', 'Menunggu Konfirmasi', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'] as $s) : ?>
                                        <option value="<?= $s; ?>" <?= ($pesanan['status_pesanan'] === $s) ? 'selected' : ''; ?>><?= $s; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group" id="grupAlasanBatal" style="display: <?= ($pesanan['status_pesanan'] === 'Dibatalkan') ? 'block' : 'none'; ?>;">
                                <label class="form-label">Alasan Pembatalan</label>
                                <textarea name="alasan_batal" class="form-control" rows="2"><?= htmlspecialchars($pesanan['alasan_batal'] ?? ''); ?></textarea>
                            </div>

                            <button type="submit" name="ubah_status_pesanan" class="btn btn-primary btn-block">Perbarui Status Pesanan</button>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script>
    function toggleAlasanBatalAdmin() {
        const status = document.getElementById('selectStatusPesanan').value;
        document.getElementById('grupAlasanBatal').style.display = (status === 'Dibatalkan') ? 'block' : 'none';
    }
    </script>
</body>
</html>