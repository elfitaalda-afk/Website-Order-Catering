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

<header class="top-header">
    <div class="greeting-box">
        <span class="greeting-tag">📦 Riwayat & Status Order</span>
        <h1>Pesanan Saya</h1>
        <p>Pantau status pembayaran, proses dapur, dan cetak nota pesanan Anda.</p>
    </div>

    <a href="<?= BASE_URL; ?>/index.php" class="btn btn-primary">+ Pesan Lagi</a>
</header>

<?php if (isset($_SESSION['pesan_sukses'])) : ?>
    <div class="alert alert-success">
        ✅ <?= htmlspecialchars($_SESSION['pesan_sukses']); unset($_SESSION['pesan_sukses']); ?>
    </div>
<?php endif; ?>

<?php if ($daftar_pesanan && mysqli_num_rows($daftar_pesanan) > 0) : ?>
    <section class="card">
        <div class="card-header">Daftar Riwayat Pesanan (<?= mysqli_num_rows($daftar_pesanan); ?>)</div>
        <div style="width: 100%; overflow-x: auto;">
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
                        <?php
                            $st_verif = $p['status_verifikasi'] ?? '';
                            if ($st_verif === 'Valid') {
                                $badge_bayar = 'background-color: #EAF4F0; color: #3B6E5C;';
                                $teks_bayar  = 'Lunas (Valid)';
                            } elseif ($st_verif === 'Ditolak') {
                                $badge_bayar = 'background-color: #FEE2E2; color: #991B1B;';
                                $teks_bayar  = 'Bukti Ditolak';
                            } elseif (!empty($p['bukti_transfer'])) {
                                $badge_bayar = 'background-color: #FEF6E7; color: #92400E;';
                                $teks_bayar  = 'Menunggu Verifikasi';
                            } else {
                                $badge_bayar = 'background-color: #FEE2E2; color: #991B1B;';
                                $teks_bayar  = 'Belum Upload Bukti';
                            }

                            $st = $p['status_pesanan'] ?? 'Menunggu Konfirmasi';
                            $badge_order = 'background-color: #FEF6E7; color: #92400E;';
                            if ($st === 'Diproses' || $st === 'Dikirim') {
                                $badge_order = 'background-color: #FDF2EE; color: #B84726;';
                            } elseif ($st === 'Selesai') {
                                $badge_order = 'background-color: #EAF4F0; color: #3B6E5C;';
                            } elseif ($st === 'Dibatalkan') {
                                $badge_order = 'background-color: #FEE2E2; color: #991B1B;';
                            }
                        ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($p['no_nota']); ?></strong><br>
                                <small style="color: #6B6560;">Dipesan: <?= date('d/m/Y H:i', strtotime($p['tanggal_pesan'])); ?></small>
                            </td>
                            <td>
                                <strong><?= formatTanggalIndo($p['tanggal_acara']); ?></strong><br>
                                <small style="color: #6B6560;">Pukul <?= date('H:i', strtotime($p['jam_kirim'])); ?> WIB (<?= htmlspecialchars($p['metode_ambil']); ?>)</small>
                            </td>
                            <td><strong><?= formatRupiah($p['total_bayar']); ?></strong></td>
                            <td>
                                <span class="badge" style="<?= $badge_bayar; ?>"><?= $teks_bayar; ?></span>
                            </td>
                            <td>
                                <span class="badge" style="<?= $badge_order; ?>"><?= htmlspecialchars($st); ?></span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                    <a href="detail_pesanan.php?id=<?= (int) $p['id_pesanan']; ?>" class="btn btn-primary btn-sm">Detail</a>
                                    <a href="cetak_nota.php?id=<?= (int) $p['id_pesanan']; ?>" class="btn btn-sm">Nota</a>
                                    <?php if ($st === 'Selesai' && empty($p['id_ulasan'])) : ?>
                                        <a href="beri_ulasan.php?id=<?= (int) $p['id_pesanan']; ?>" class="btn btn-warning btn-sm">★ Ulas</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php else : ?>
    <section class="card text-center" style="padding: 36px 20px;">
        <p style="font-size: 1rem; font-weight: 700; margin-bottom: 6px;">Belum ada riwayat pesanan katering</p>
        <p style="color: #6B6560; font-size: 0.9rem; margin-bottom: 18px;">Anda belum memiliki riwayat pesanan katering saat ini.</p>
        <a href="<?= BASE_URL; ?>/index.php" class="btn btn-primary">Mulai Pesan Sekarang</a>
    </section>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>