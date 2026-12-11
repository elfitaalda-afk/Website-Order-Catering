<?php
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';
require_once '../includes/cek_akses.php';

wajibLogin();
$page_title = "Cetak Nota Pesanan";
$extra_css = "nota.css";

$id_pesanan = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$id_user = (int) $_SESSION['id_user'];
$role = $_SESSION['role'];

// Pelanggan hanya boleh buka notanya sendiri; Admin boleh buka semua nota
$filter_user = ($role === 'pelanggan') ? "AND p.id_user = $id_user" : "";

$sql = "SELECT p.*, u.nama_lengkap, u.no_whatsapp, u.email, pb.metode_bayar, pb.status_verifikasi
        FROM pesanan p
        JOIN users u ON p.id_user = u.id_user
        LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
        WHERE p.id_pesanan = $id_pesanan $filter_user
        LIMIT 1";
$q = mysqli_query($conn, $sql);
$nota = mysqli_fetch_assoc($q);

if (!$nota) {
    header("Location: " . BASE_URL . "/index.php");
    exit;
}

$toko = getProfilToko($conn);
$q_item = mysqli_query($conn, "SELECT dp.*, m.nama_menu FROM detail_pesanan dp JOIN menu m ON dp.id_menu = m.id_menu WHERE dp.id_pesanan = $id_pesanan");

include '../includes/header.php';
include '../includes/navbar.php';
?>

<main class="main-content">
    <div class="container">
        <div class="no-print text-center mb-2">
            <button onclick="window.print()" class="btn btn-primary">🖨️ Cetak / Simpan PDF Nota</button>
            <a href="<?= ($role === 'admin') ? BASE_URL . '/admin/pesanan_detail.php?id=' . $id_pesanan : 'detail_pesanan.php?id=' . $id_pesanan; ?>" class="btn btn-secondary">← Kembali</a>
        </div>

        <div class="nota-wrapper">
            <div class="nota-header">
                <div class="nota-brand">
                    <h2>🍱 <?= htmlspecialchars($toko['nama_toko'] ?? 'Njam Njam Kitchen'); ?></h2>
                    <p><?= htmlspecialchars($toko['alamat_lengkap'] ?? ''); ?></p>
                    <p>Jadwal: <?= htmlspecialchars($toko['jadwal_buka'] ?? ''); ?></p>
                </div>
                <div class="nota-title">
                    <h3>INVOICE / NOTA</h3>
                    <p><strong><?= htmlspecialchars($nota['no_nota']); ?></strong></p>
                    <p style="font-size: 0.82rem; color: var(--text-muted);">Tgl Pesan: <?= date('d/m/Y H:i', strtotime($nota['tanggal_pesan'])); ?></p>
                </div>
            </div>

            <div class="nota-meta">
                <div>
                    <strong>Data Pemesan:</strong><br>
                    <?= htmlspecialchars($nota['nama_lengkap']); ?><br>
                    WA: <?= htmlspecialchars($nota['no_whatsapp']); ?><br>
                    Email: <?= htmlspecialchars($nota['email']); ?>
                </div>
                <div>
                    <strong>Detail Pelaksanaan Acara:</strong><br>
                    Tanggal: <?= formatTanggalIndo($nota['tanggal_acara']); ?> (<?= date('H:i', strtotime($nota['jam_kirim'])); ?> WIB)<br>
                    Metode: <?= htmlspecialchars($nota['metode_ambil']); ?><br>
                    Lokasi: <?= htmlspecialchars($nota['alamat_pengiriman']); ?>
                </div>
            </div>

            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Paket Menu</th>
                        <th>Harga Satuan</th>
                        <th>Jumlah</th>
                        <th class="text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = 1;
                    $subtotal_awal = 0;
                    while ($item = mysqli_fetch_assoc($q_item)) :
                        $subtotal_awal += (int) $item['subtotal'];
                    ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><?= htmlspecialchars($item['nama_menu']); ?></td>
                            <td><?= formatRupiah($item['harga_saat_pesan']); ?></td>
                            <td><?= $item['jumlah_porsi']; ?> porsi</td>
                            <td class="text-right"><?= formatRupiah($item['subtotal']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <div class="summary-box">
                <div class="summary-row">
                    <span>Subtotal Pesanan</span>
                    <span><?= formatRupiah($subtotal_awal); ?></span>
                </div>
                <div class="summary-row">
                    <span>Diskon Voucher</span>
                    <span>- <?= formatRupiah($nota['diskon_voucher']); ?></span>
                </div>
                <div class="summary-total">
                    <span>TOTAL PEMBAYARAN</span>
                    <span><?= formatRupiah($nota['total_bayar']); ?></span>
                </div>
            </div>

            <div class="nota-footer">
                <div>
                    <strong>Metode Bayar:</strong> <?= htmlspecialchars($nota['metode_bayar'] ?? '-'); ?><br>
                    <strong>Status Pembayaran:</strong> <?= htmlspecialchars($nota['status_verifikasi'] ?? 'Menunggu'); ?> | <strong>Status Pesanan:</strong> <?= htmlspecialchars($nota['status_pesanan']); ?>
                </div>
                <div class="text-right">
                    Terima kasih telah memesan di<br>
                    <strong>Njam Njam Kitchen</strong>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>