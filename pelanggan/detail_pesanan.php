<?php
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';
require_once '../includes/cek_akses.php';

wajibPelanggan();
$page_title = "Detail & Pembayaran Pesanan";
$id_user = (int) $_SESSION['id_user'];
$id_pesanan = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Jalankan pengecekan auto-batal dulu sebelum memuat data
autoBatalPesananTelat($conn);

// Ambil data pesanan milik pelanggan yang sedang login
$sql = "SELECT p.*, pb.id_pembayaran, pb.metode_bayar, pb.jumlah_bayar, pb.bukti_transfer, pb.tanggal_bayar, pb.status_verifikasi, u.id_ulasan
        FROM pesanan p
        LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
        LEFT JOIN ulasan u ON p.id_pesanan = u.id_pesanan
        WHERE p.id_pesanan = $id_pesanan AND p.id_user = $id_user
        LIMIT 1";
$q_pesanan = mysqli_query($conn, $sql);
$pesanan = mysqli_fetch_assoc($q_pesanan);

if (!$pesanan) {
    $_SESSION['pesan_error'] = "Data pesanan tidak ditemukan.";
    header("Location: " . BASE_URL . "/pelanggan/pesanan_saya.php");
    exit;
}

// Proses 1: Upload Bukti Transfer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_bukti'])) {
    if ($pesanan['status_pesanan'] !== 'Menunggu Bayar') {
        $_SESSION['pesan_error'] = "Bukti pembayaran tidak dapat diunggah karena status pesanan sudah " . $pesanan['status_pesanan'] . ".";
    } elseif (!isset($_FILES['bukti_transfer']) || $_FILES['bukti_transfer']['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['pesan_error'] = "Silakan pilih file gambar bukti transfer terlebih dahulu.";
    } else {
        $file = $_FILES['bukti_transfer'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];

        if (!in_array($ext, $allowed)) {
            $_SESSION['pesan_error'] = "Format file harus berupa gambar (JPG, JPEG, PNG, atau WEBP).";
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $_SESSION['pesan_error'] = "Ukuran file maksimal 2 MB.";
        } else {
            $nama_file_baru = "bukti_" . $pesanan['no_nota'] . "_" . time() . "." . $ext;
            $tujuan = "../uploads/bukti_bayar/" . $nama_file_baru;

            if (move_uploaded_file($file['tmp_name'], $tujuan)) {
                // Hapus file bukti lama jika sebelumnya ditolak dan diupload ulang
                if (!empty($pesanan['bukti_transfer']) && file_exists("../uploads/bukti_bayar/" . $pesanan['bukti_transfer'])) {
                    unlink("../uploads/bukti_bayar/" . $pesanan['bukti_transfer']);
                }

                $metode_esc = mysqli_real_escape_string($conn, $_POST['metode_bayar']);
                $tgl_bayar = date('Y-m-d H:i:s');

                $sql_up = "UPDATE pembayaran 
                           SET metode_bayar = '$metode_esc',
                               bukti_transfer = '$nama_file_baru',
                               tanggal_bayar = '$tgl_bayar',
                               status_verifikasi = 'Menunggu'
                           WHERE id_pesanan = $id_pesanan";
                mysqli_query($conn, $sql_up);

                $_SESSION['pesan_sukses'] = "Bukti transfer berhasil diunggah! Mohon tunggu admin memverifikasi pembayaran Anda.";
            } else {
                $_SESSION['pesan_error'] = "Gagal mengunggah file ke server.";
            }
        }
    }

    header("Location: " . BASE_URL . "/pelanggan/detail_pesanan.php?id=" . $id_pesanan);
    exit;
}

// Proses 2: Batalkan Pesanan (Hanya berlaku sebelum status Diproses)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['batalkan_pesanan'])) {
    $alasan_batal = trim($_POST['alasan_batal']);

    if ($pesanan['status_pesanan'] !== 'Menunggu Bayar') {
        $_SESSION['pesan_error'] = "Pesanan yang sudah diproses dapur tidak dapat dibatalkan.";
    } elseif (empty($alasan_batal)) {
        $_SESSION['pesan_error'] = "Harap tuliskan alasan pembatalan pesanan.";
    } else {
        $alasan_esc = mysqli_real_escape_string($conn, $alasan_batal);
        mysqli_query($conn, "UPDATE pesanan SET status_pesanan = 'Dibatalkan', alasan_batal = '$alasan_esc' WHERE id_pesanan = $id_pesanan");

        $_SESSION['pesan_sukses'] = "Pesanan " . $pesanan['no_nota'] . " telah berhasil dibatalkan.";
    }

    header("Location: " . BASE_URL . "/pelanggan/detail_pesanan.php?id=" . $id_pesanan);
    exit;
}

// Ambil rincian item menu
$q_detail = mysqli_query($conn, "SELECT dp.*, m.nama_menu, m.kategori FROM detail_pesanan dp JOIN menu m ON dp.id_menu = m.id_menu WHERE dp.id_pesanan = $id_pesanan");

$subtotal_menu = 0;
$items = [];
while ($row = mysqli_fetch_assoc($q_detail)) {
    $items[] = $row;
    $subtotal_menu += (int) $row['subtotal'];
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<main class="main-content">
    <div class="container">
        <div class="section-header">
            <h2>🧾 Detail Pesanan: <?= htmlspecialchars($pesanan['no_nota']); ?></h2>
            <div style="display: flex; gap: 8px;">
                <a href="pesanan_saya.php" class="btn btn-secondary btn-sm">← Kembali</a>
                <a href="cetak_nota.php?id=<?= $id_pesanan; ?>" class="btn btn-outline btn-sm">🖨️ Cetak Nota</a>
                <?php if ($pesanan['status_pesanan'] === 'Selesai' && empty($pesanan['id_ulasan'])) : ?>
                    <a href="beri_ulasan.php?id=<?= $id_pesanan; ?>" class="btn btn-warning btn-sm">★ Beri Ulasan</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if (isset($_SESSION['pesan_sukses'])) : ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($_SESSION['pesan_sukses']); unset($_SESSION['pesan_sukses']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['pesan_error'])) : ?>
            <div class="alert alert-error">
                <?= htmlspecialchars($_SESSION['pesan_error']); unset($_SESSION['pesan_error']); ?>
            </div>
        <?php endif; ?>

        <?php if ($pesanan['status_pesanan'] === 'Menunggu Bayar' && empty($pesanan['bukti_transfer'])) : ?>
            <div class="alert alert-warning">
                ⏳ <strong>Batas Waktu Pembayaran:</strong> Harap unggah bukti transfer sebelum <strong><?= date('d/m/Y H:i', strtotime($pesanan['batas_waktu_bayar'])); ?> WIB</strong> agar pesanan tidak otomatis dibatalkan sistem.
            </div>
        <?php endif; ?>

        <?php if ($pesanan['status_pesanan'] === 'Dibatalkan') : ?>
            <div class="alert alert-error">
                ❌ <strong>Pesanan Dibatalkan</strong><br>
                Alasan: <?= htmlspecialchars($pesanan['alasan_batal'] ?: '-'); ?>
            </div>
        <?php endif; ?>

        <div class="grid-2">
            <!-- KOLOM KIRI: INFORMASI ACARA & RINCIAN MENU -->
            <div class="card">
                <h3 class="mb-2">Informasi Acara & Pengiriman</h3>
                <table class="table mb-2">
                    <tr>
                        <th style="width: 40%;">Status Pesanan</th>
                        <td><strong><?= htmlspecialchars($pesanan['status_pesanan']); ?></strong></td>
                    </tr>
                    <tr>
                        <th>Tanggal & Jam Acara</th>
                        <td><?= formatTanggalIndo($pesanan['tanggal_acara']); ?> pukul <?= date('H:i', strtotime($pesanan['jam_kirim'])); ?> WIB</td>
                    </tr>
                    <tr>
                        <th>Metode Pengambilan</th>
                        <td><?= htmlspecialchars($pesanan['metode_ambil']); ?></td>
                    </tr>
                    <tr>
                        <th>Alamat Pengiriman</th>
                        <td><?= nl2br(htmlspecialchars($pesanan['alamat_pengiriman'])); ?></td>
                    </tr>
                    <tr>
                        <th>Catatan Acara</th>
                        <td><?= nl2br(htmlspecialchars($pesanan['catatan_acara'] ?: '-')); ?></td>
                    </tr>
                </table>

                <h3 class="mb-1 mt-2">Rincian Paket Menu</h3>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Menu</th>
                                <th>Harga</th>
                                <th>Porsi</th>
                                <th class="text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $it) : ?>
                                <tr>
                                    <td><?= htmlspecialchars($it['nama_menu']); ?></td>
                                    <td><?= formatRupiah($it['harga_saat_pesan']); ?></td>
                                    <td><?= $it['jumlah_porsi']; ?></td>
                                    <td class="text-right"><?= formatRupiah($it['subtotal']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="summary-box">
                    <div class="summary-row">
                        <span>Subtotal Menu</span>
                        <span><?= formatRupiah($subtotal_menu); ?></span>
                    </div>
                    <div class="summary-row" style="color: var(--success-text);">
                        <span>Diskon Voucher</span>
                        <span>- <?= formatRupiah($pesanan['diskon_voucher']); ?></span>
                    </div>
                    <div class="summary-total">
                        <span>Total Tagihan</span>
                        <span><?= formatRupiah($pesanan['total_bayar']); ?></span>
                    </div>
                </div>
            </div>

            <!-- KOLOM KANAN: PEMBAYARAN & PEMBATALAN -->
            <div>
                <div class="card mb-3">
                    <h3 class="mb-2">Pembayaran & Verifikasi</h3>

                    <div class="alert alert-info" style="font-size: 0.85rem;">
                        <strong>Rekening Resmi Njam Njam Kitchen:</strong><br>
                        • BCA: 1234567890 a.n Njam Njam Kitchen<br>
                        • BRI: 0987654321 a.n Njam Njam Kitchen<br>
                        • Mandiri: 1122334455 a.n Njam Njam Kitchen
                    </div>

                    <p class="mb-1">
                        <strong>Status Verifikasi:</strong>
                        <?php if ($pesanan['status_verifikasi'] === 'Valid') : ?>
                            <span class="badge badge-valid">Valid (Pembayaran Diterima)</span>
                        <?php elseif ($pesanan['status_verifikasi'] === 'Ditolak') : ?>
                            <span class="badge badge-ditolak">Ditolak (Silakan Upload Ulang Bukti Valid)</span>
                        <?php else : ?>
                            <span class="badge badge-menunggu">Menunggu Pengecekan Admin</span>
                        <?php endif; ?>
                    </p>

                    <?php if (!empty($pesanan['bukti_transfer']) && file_exists("../uploads/bukti_bayar/" . $pesanan['bukti_transfer'])) : ?>
                        <div class="mb-2">
                            <small class="text-muted">Bukti transfer yang diunggah (<?= date('d/m/Y H:i', strtotime($pesanan['tanggal_bayar'])); ?>):</small>
                            <img src="<?= BASE_URL; ?>/uploads/bukti_bayar/<?= htmlspecialchars($pesanan['bukti_transfer']); ?>" alt="Bukti Transfer" class="preview-img">
                        </div>
                    <?php endif; ?>

                    <?php if ($pesanan['status_pesanan'] === 'Menunggu Bayar' && $pesanan['status_verifikasi'] !== 'Valid') : ?>
                        <form method="POST" action="detail_pesanan.php?id=<?= $id_pesanan; ?>" enctype="multipart/form-data" class="mt-2">
                            <div class="form-group">
                                <label class="form-label">Metode Transfer yang Digunakan</label>
                                <select name="metode_bayar" class="form-control" required>
                                    <option value="Transfer Bank BCA" <?= ($pesanan['metode_bayar'] === 'Transfer Bank BCA') ? 'selected' : ''; ?>>Transfer Bank BCA</option>
                                    <option value="Transfer Bank BRI" <?= ($pesanan['metode_bayar'] === 'Transfer Bank BRI') ? 'selected' : ''; ?>>Transfer Bank BRI</option>
                                    <option value="Transfer Bank Mandiri" <?= ($pesanan['metode_bayar'] === 'Transfer Bank Mandiri') ? 'selected' : ''; ?>>Transfer Bank Mandiri</option>
                                    <option value="QRIS" <?= ($pesanan['metode_bayar'] === 'QRIS') ? 'selected' : ''; ?>>QRIS</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Upload Foto Bukti Transfer (JPG/PNG, Maks 2MB)</label>
                                <input type="file" name="bukti_transfer" class="form-control" accept="image/*" required onchange="previewGambar(this, 'previewBukti')">
                                <img id="previewBukti" class="preview-img" style="display: none;" alt="Pratinjau Bukti">
                            </div>

                            <button type="submit" name="upload_bukti" class="btn btn-primary btn-block">Kirim Bukti Pembayaran</button>
                        </form>
                    <?php endif; ?>
                </div>

                <!-- FITUR BATALKAN PESANAN (Hanya sebelum Diproses) -->
                <?php if ($pesanan['status_pesanan'] === 'Menunggu Bayar') : ?>
                    <div class="card">
                        <h3 class="mb-1" style="color: var(--danger-text);">Batalkan Pesanan</h3>
                        <p class="text-muted mb-2" style="font-size: 0.86rem;">
                            Anda dapat membatalkan pesanan selama dapur belum mulai memasak (sebelum status berubah menjadi <strong>Diproses</strong>).
                        </p>

                        <form method="POST" action="detail_pesanan.php?id=<?= $id_pesanan; ?>" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pesanan ini?');">
                            <div class="form-group">
                                <label class="form-label">Alasan Pembatalan</label>
                                <textarea name="alasan_batal" class="form-control" rows="2" required placeholder="Contoh: Perubahan jadwal acara / salah memilih paket menu"></textarea>
                            </div>
                            <button type="submit" name="batalkan_pesanan" class="btn btn-danger btn-block">Batalkan Pesanan Ini</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>