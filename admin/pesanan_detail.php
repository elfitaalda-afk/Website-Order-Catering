<?php
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';
require_once '../includes/cek_akses.php';

wajibAdmin();
$page_title = "Detail & Verifikasi Pesanan";
$extra_css = "admin.css";

$id_pesanan = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$sql = "SELECT p.*, u.nama_lengkap, u.email, u.no_whatsapp,
               pb.id_pembayaran, pb.metode_bayar, pb.jumlah_bayar, pb.bukti_transfer, pb.tanggal_bayar, pb.status_verifikasi
        FROM pesanan p
        JOIN users u ON p.id_user = u.id_user
        LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
        WHERE p.id_pesanan = $id_pesanan
        LIMIT 1";
$q = mysqli_query($conn, $sql);
$pesanan = mysqli_fetch_assoc($q);

if (!$pesanan) {
    $_SESSION['pesan_error'] = "Data pesanan tidak ditemukan.";
    header("Location: " . BASE_URL . "/admin/pesanan.php");
    exit;
}

// Proses 1: Validasi Bukti Pembayaran (Valid / Ditolak)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verifikasi_pembayaran'])) {
    $status_verif = in_array($_POST['status_verifikasi'], ['Valid', 'Ditolak', 'Menunggu']) ? $_POST['status_verifikasi'] : 'Menunggu';

    mysqli_query($conn, "UPDATE pembayaran SET status_verifikasi = '$status_verif' WHERE id_pesanan = $id_pesanan");

    // Jika pembayaran dinyatakan Valid dan status pesanan masih Menunggu Bayar, otomatis lanjut ke Diproses
    if ($status_verif === 'Valid' && $pesanan['status_pesanan'] === 'Menunggu Bayar') {
        mysqli_query($conn, "UPDATE pesanan SET status_pesanan = 'Diproses' WHERE id_pesanan = $id_pesanan");
        $_SESSION['pesan_sukses'] = "Pembayaran divalidasi! Status pesanan otomatis diperbarui menjadi 'Diproses' untuk dimasak dapur.";
    } else {
        $_SESSION['pesan_sukses'] = "Status verifikasi pembayaran berhasil diubah menjadi '$status_verif'.";
    }

    header("Location: " . BASE_URL . "/admin/pesanan_detail.php?id=" . $id_pesanan);
    exit;
}

// Proses 2: Pembaruan Status Pesanan (Diproses -> Dikirim -> Selesai / Dibatalkan)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_status_pesanan'])) {
    $status_baru = $_POST['status_pesanan'];
    $alasan_batal = trim($_POST['alasan_batal'] ?? '');
    $allowed_status = ['Menunggu Bayar', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'];

    if (!in_array($status_baru, $allowed_status)) {
        $_SESSION['pesan_error'] = "Pilihan status pesanan tidak valid.";
    } elseif ($status_baru === 'Dibatalkan' && empty($alasan_batal)) {
        $_SESSION['pesan_error'] = "Harap tuliskan alasan pembatalan pesanan.";
    } else {
        $alasan_esc = mysqli_real_escape_string($conn, $alasan_batal);
        $sql_up = "UPDATE pesanan SET status_pesanan = '$status_baru', alasan_batal = '$alasan_esc' WHERE id_pesanan = $id_pesanan";
        mysqli_query($conn, $sql_up);

        $_SESSION['pesan_sukses'] = "Status pesanan berhasil diperbarui menjadi '$status_baru'.";
    }

    header("Location: " . BASE_URL . "/admin/pesanan_detail.php?id=" . $id_pesanan);
    exit;
}

// Ambil rincian item menu
$q_detail = mysqli_query($conn, "SELECT dp.*, m.nama_menu FROM detail_pesanan dp JOIN menu m ON dp.id_menu = m.id_menu WHERE dp.id_pesanan = $id_pesanan");

include '../includes/header.php';
include '../includes/navbar.php';
?>

<main class="main-content">
    <div class="container">
        <div class="admin-header">
            <div>
                <h1>🧾 Kelola Pesanan: <?= htmlspecialchars($pesanan['no_nota']); ?></h1>
                <p class="text-muted">Pemesan: <strong><?= htmlspecialchars($pesanan['nama_lengkap']); ?></strong> (<?= htmlspecialchars($pesanan['no_whatsapp']); ?>)</p>
            </div>
            <div style="display: flex; gap: 8px;">
                <a href="pesanan.php" class="btn btn-secondary btn-sm">← Kembali</a>
                <a href="<?= BASE_URL; ?>/pelanggan/cetak_nota.php?id=<?= $id_pesanan; ?>" class="btn btn-outline btn-sm">🖨️ Cetak Nota</a>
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

        <div class="grid-2">
            <!-- KOLOM KIRI: DATA ACARA & ITEM MENU -->
            <div class="card">
                <h3 class="mb-2">Informasi Pengiriman & Acara</h3>
                <table class="table mb-2">
                    <tr>
                        <th style="width: 38%;">Tanggal Acara</th>
                        <td><strong><?= formatTanggalIndo($pesanan['tanggal_acara']); ?></strong></td>
                    </tr>
                    <tr>
                        <th>Jam Kirim</th>
                        <td><strong><?= date('H:i', strtotime($pesanan['jam_kirim'])); ?> WIB</strong></td>
                    </tr>
                    <tr>
                        <th>Metode Ambil</th>
                        <td><?= htmlspecialchars($pesanan['metode_ambil']); ?></td>
                    </tr>
                    <tr>
                        <th>Alamat Lokasi</th>
                        <td><?= nl2br(htmlspecialchars($pesanan['alamat_pengiriman'])); ?></td>
                    </tr>
                    <tr>
                        <th>Catatan Acara</th>
                        <td><?= nl2br(htmlspecialchars($pesanan['catatan_acara'] ?: '-')); ?></td>
                    </tr>
                    <?php if ($pesanan['status_pesanan'] === 'Dibatalkan') : ?>
                        <tr>
                            <th>Alasan Batal</th>
                            <td style="color: var(--danger-text);"><?= htmlspecialchars($pesanan['alasan_batal']); ?></td>
                        </tr>
                    <?php endif; ?>
                </table>

                <h3 class="mb-1 mt-2">Rincian Paket Dipesan</h3>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th>Porsi</th>
                            <th class="text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $subtotal = 0;
                        while ($it = mysqli_fetch_assoc($q_detail)) :
                            $subtotal += (int) $it['subtotal'];
                        ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($it['nama_menu']); ?></strong><br>
                                    <small class="text-muted"><?= formatRupiah($it['harga_saat_pesan']); ?> / porsi</small>
                                </td>
                                <td><strong><?= $it['jumlah_porsi']; ?> porsi</strong></td>
                                <td class="text-right"><?= formatRupiah($it['subtotal']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>

                <div class="summary-box">
                    <div class="summary-row">
                        <span>Subtotal Menu</span>
                        <span><?= formatRupiah($subtotal); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Diskon Voucher</span>
                        <span>- <?= formatRupiah($pesanan['diskon_voucher']); ?></span>
                    </div>
                    <div class="summary-total">
                        <span>Total Tagihan</span>
                        <span><?= formatRupiah($pesanan['total_bayar']); ?></span>
                    </div>
                </div>
            </div>

            <!-- KOLOM KANAN: CEK BUKTI BAYAR & UPDATE STATUS -->
            <div>
                <div class="card mb-3">
                    <h3 class="mb-2">1. Verifikasi Bukti Transfer</h3>
                    <p class="mb-1"><strong>Metode Pembayaran:</strong> <?= htmlspecialchars($pesanan['metode_bayar'] ?? '-'); ?></p>
                    <p class="mb-2">
                        <strong>Status Saat Ini:</strong>
                        <?php if ($pesanan['status_verifikasi'] === 'Valid') : ?>
                            <span class="badge badge-valid">Valid</span>
                        <?php elseif ($pesanan['status_verifikasi'] === 'Ditolak') : ?>
                            <span class="badge badge-ditolak">Ditolak</span>
                        <?php else : ?>
                            <span class="badge badge-menunggu">Menunggu</span>
                        <?php endif; ?>
                    </p>

                    <?php if (!empty($pesanan['bukti_transfer']) && file_exists("../uploads/bukti_bayar/" . $pesanan['bukti_transfer'])) : ?>
                        <div>
                            <small class="text-muted">Diunggah pada <?= date('d/m/Y H:i', strtotime($pesanan['tanggal_bayar'])); ?> WIB:</small>
                            <a href="<?= BASE_URL; ?>/uploads/bukti_bayar/<?= htmlspecialchars($pesanan['bukti_transfer']); ?>" target="_blank">
                                <img src="<?= BASE_URL; ?>/uploads/bukti_bayar/<?= htmlspecialchars($pesanan['bukti_transfer']); ?>" class="proof-img" alt="Bukti Transfer">
                            </a>
                        </div>
                    <?php else : ?>
                        <div class="alert alert-warning">Pelanggan belum mengunggah foto bukti transfer.</div>
                    <?php endif; ?>

                    <form method="POST" action="pesanan_detail.php?id=<?= $id_pesanan; ?>" class="mt-2">
                        <div class="form-group">
                            <label class="form-label">Keputusan Verifikasi Pembayaran</label>
                            <select name="status_verifikasi" class="form-control">
                                <option value="Menunggu" <?= ($pesanan['status_verifikasi'] === 'Menunggu') ? 'selected' : ''; ?>>Menunggu Pengecekan</option>
                                <option value="Valid" <?= ($pesanan['status_verifikasi'] === 'Valid') ? 'selected' : ''; ?>>✅ Valid (Terima Pembayaran & Mulai Proses)</option>
                                <option value="Ditolak" <?= ($pesanan['status_verifikasi'] === 'Ditolak') ? 'selected' : ''; ?>>❌ Ditolak (Bukti Tidak Sesuai / Buram)</option>
                            </select>
                        </div>
                        <button type="submit" name="verifikasi_pembayaran" class="btn btn-success btn-block">Simpan Status Pembayaran</button>
                    </form>
                </div>

                <div class="card">
                    <h3 class="mb-2">2. Perbarui Progres Pesanan</h3>
                    <form method="POST" action="pesanan_detail.php?id=<?= $id_pesanan; ?>">
                        <div class="form-group">
                            <label class="form-label">Status Pesanan</label>
                            <select name="status_pesanan" id="selectStatusPesanan" class="form-control" onchange="toggleAlasanBatalAdmin()">
                                <?php
                                $opsi_st = ['Menunggu Bayar', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'];
                                foreach ($opsi_st as $s) :
                                ?>
                                    <option value="<?= $s; ?>" <?= ($pesanan['status_pesanan'] === $s) ? 'selected' : ''; ?>><?= $s; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group" id="grupAlasanBatal" style="display: <?= ($pesanan['status_pesanan'] === 'Dibatalkan') ? 'block' : 'none'; ?>;">
                            <label class="form-label">Alasan Pembatalan</label>
                            <textarea name="alasan_batal" class="form-control" rows="2" placeholder="Wajib diisi jika status diubah menjadi Dibatalkan..."><?= htmlspecialchars($pesanan['alasan_batal'] ?? ''); ?></textarea>
                        </div>

                        <button type="submit" name="ubah_status_pesanan" class="btn btn-primary btn-block">Perbarui Status Pesanan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
function toggleAlasanBatalAdmin() {
    const status = document.getElementById('selectStatusPesanan').value;
    const grup = document.getElementById('grupAlasanBatal');
    grup.style.display = (status === 'Dibatalkan') ? 'block' : 'none';
}
</script>

<?php include '../includes/footer.php'; ?>