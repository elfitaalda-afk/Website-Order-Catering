<?php
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';
require_once '../includes/cek_akses.php';

wajibPelanggan();
$page_title = "Pesanan Saya";
$id_user = (int) $_SESSION['id_user'];

include '../includes/header.php';
include '../includes/navbar.php';

$sql = "SELECT p.*, pb.status_verifikasi, pb.bukti_transfer, u.id_ulasan
        FROM pesanan p
        LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
        LEFT JOIN ulasan u ON p.id_pesanan = u.id_pesanan
        WHERE p.id_user = $id_user
        ORDER BY p.tanggal_pesan DESC";
$daftar_pesanan = mysqli_query($conn, $sql);
?>

<main class="main-content">
    <div class="container">
        <div class="section-header">
            <h2>📦 Riwayat Pesanan Saya</h2>
            <a href="<?= BASE_URL; ?>/index.php#katalog-menu" class="btn btn-primary btn-sm">+ Pesan Lagi</a>
        </div>

        <?php if (isset($_SESSION['pesan_sukses'])) : ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($_SESSION['pesan_sukses']); unset($_SESSION['pesan_sukses']); ?>
            </div>
        <?php endif; ?>

        <?php if (mysqli_num_rows($daftar_pesanan) > 0) : ?>
            <div class="card">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>No. Nota</th>
                                <th>Jadwal Acara</th>
                                <th>Total Bayar</th>
                                <th>Status Pembayaran</th>
                                <th>Status Pesanan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($p = mysqli_fetch_assoc($daftar_pesanan)) : ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($p['no_nota']); ?></strong><br>
                                        <small class="text-muted">Dipesan: <?= date('d/m/Y H:i', strtotime($p['tanggal_pesan'])); ?></small>
                                    </td>
                                    <td>
                                        <?= formatTanggalIndo($p['tanggal_acara']); ?><br>
                                        <small class="text-muted">Pukul <?= date('H:i', strtotime($p['jam_kirim'])); ?> WIB (<?= htmlspecialchars($p['metode_ambil']); ?>)</small>
                                    </td>
                                    <td><strong><?= formatRupiah($p['total_bayar']); ?></strong></td>
                                    <td>
                                        <?php if ($p['status_verifikasi'] === 'Valid') : ?>
                                            <span class="badge badge-valid">Lunas (Valid)</span>
                                        <?php elseif ($p['status_verifikasi'] === 'Ditolak') : ?>
                                            <span class="badge badge-ditolak">Bukti Ditolak</span>
                                        <?php elseif (!empty($p['bukti_transfer'])) : ?>
                                            <span class="badge badge-menunggu">Menunggu Verifikasi</span>
                                        <?php else : ?>
                                            <span class="badge badge-danger">Belum Upload Bukti</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $st = $p['status_pesanan'];
                                        $cls = 'badge-menunggu';
                                        if ($st === 'Diproses' || $st === 'Dikirim') $cls = 'badge-diproses';
                                        elseif ($st === 'Selesai') $cls = 'badge-selesai';
                                        elseif ($st === 'Dibatalkan') $cls = 'badge-batal';
                                        ?>
                                        <span class="badge <?= $cls; ?>"><?= htmlspecialchars($st); ?></span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                            <a href="detail_pesanan.php?id=<?= $p['id_pesanan']; ?>" class="btn btn-primary btn-sm">Detail</a>
                                            <a href="cetak_nota.php?id=<?= $p['id_pesanan']; ?>" class="btn btn-outline btn-sm">Nota</a>
                                            <?php if ($st === 'Selesai' && empty($p['id_ulasan'])) : ?>
                                                <a href="beri_ulasan.php?id=<?= $p['id_pesanan']; ?>" class="btn btn-warning btn-sm">★ Ulas</a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php else : ?>
            <div class="card text-center">
                <p class="text-muted mb-2">Anda belum memiliki riwayat pesanan katering.</p>
                <a href="<?= BASE_URL; ?>/index.php#katalog-menu" class="btn btn-primary">Mulai Pesan Sekarang</a>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include '../includes/footer.php'; ?>