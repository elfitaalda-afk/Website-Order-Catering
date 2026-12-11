<?php
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';
require_once '../includes/cek_akses.php';

wajibAdmin();
$page_title = "Laporan Omset & Jadwal Masak";
$extra_css = "admin.css";

// Default rentang tanggal: awal bulan ini s.d. akhir bulan depan agar jadwal acara mendatang langsung terlihat
$tgl_awal = isset($_GET['dari']) && $_GET['dari'] !== '' ? $_GET['dari'] : date('Y-m-01');
$tgl_akhir = isset($_GET['sampai']) && $_GET['sampai'] !== '' ? $_GET['sampai'] : date('Y-m-t', strtotime('+1 month'));

$awal_esc = mysqli_real_escape_string($conn, $tgl_awal);
$akhir_esc = mysqli_real_escape_string($conn, $tgl_akhir);

// 1. Ringkasan Omset Valid pada periode terpilih
$sql_ringkas = "SELECT COUNT(DISTINCT p.id_pesanan) AS jumlah_transaksi,
                       COALESCE(SUM(p.total_bayar), 0) AS total_omset
                FROM pesanan p
                JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
                WHERE pb.status_verifikasi = 'Valid'
                  AND p.status_pesanan != 'Dibatalkan'
                  AND p.tanggal_acara BETWEEN '$awal_esc' AND '$akhir_esc'";
$ringkas = mysqli_fetch_assoc(mysqli_query($conn, $sql_ringkas));

// 2. Rekapitulasi Jadwal Masak per Tanggal Acara (mengelompokkan jumlah porsi per menu)
$sql_masak = "SELECT p.tanggal_acara, m.nama_menu, m.kategori, SUM(dp.jumlah_porsi) AS total_porsi
              FROM detail_pesanan dp
              JOIN pesanan p ON dp.id_pesanan = p.id_pesanan
              JOIN menu m ON dp.id_menu = m.id_menu
              WHERE p.status_pesanan IN ('Menunggu Bayar', 'Diproses', 'Dikirim', 'Selesai')
                AND p.tanggal_acara BETWEEN '$awal_esc' AND '$akhir_esc'
              GROUP BY p.tanggal_acara, m.id_menu
              ORDER BY p.tanggal_acara ASC, total_porsi DESC";
$jadwal_masak = mysqli_query($conn, $sql_masak);

// 3. Rincian Transaksi Omset Valid pada periode terpilih
$sql_omset_detail = "SELECT p.*, u.nama_lengkap, pb.metode_bayar, pb.tanggal_bayar
                     FROM pesanan p
                     JOIN users u ON p.id_user = u.id_user
                     JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
                     WHERE pb.status_verifikasi = 'Valid'
                       AND p.status_pesanan != 'Dibatalkan'
                       AND p.tanggal_acara BETWEEN '$awal_esc' AND '$akhir_esc'
                     ORDER BY p.tanggal_acara ASC";
$rincian_omset = mysqli_query($conn, $sql_omset_detail);

include '../includes/header.php';
include '../includes/navbar.php';
?>

<main class="main-content">
    <div class="container">
        <div class="admin-header">
            <div>
                <h1>📊 Laporan Omset & Jadwal Masak Dapur</h1>
                <p class="text-muted">Omset dihitung otomatis dari transaksi dengan verifikasi pembayaran <strong>Valid</strong>.</p>
            </div>
        </div>

        <!-- Filter Rentang Tanggal Acara -->
        <form method="GET" action="laporan.php" class="filter-bar">
            <div>
                <label style="font-size: 0.78rem; display: block;" class="text-muted">Dari Tanggal Acara</label>
                <input type="date" name="dari" class="form-control" value="<?= htmlspecialchars($tgl_awal); ?>" required>
            </div>
            <div>
                <label style="font-size: 0.78rem; display: block;" class="text-muted">Sampai Tanggal Acara</label>
                <input type="date" name="sampai" class="form-control" value="<?= htmlspecialchars($tgl_akhir); ?>" required>
            </div>
            <div style="align-self: flex-end;">
                <button type="submit" class="btn btn-primary">Tampilkan Laporan</button>
            </div>
        </form>

        <!-- Ringkasan Periode -->
        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-info">
                    <span>Omset Valid (Periode Ini)</span>
                    <strong><?= formatRupiah($ringkas['total_omset'] ?? 0); ?></strong>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🧾</div>
                <div class="stat-info">
                    <span>Transaksi Lunas (Valid)</span>
                    <strong><?= (int) ($ringkas['jumlah_transaksi'] ?? 0); ?> Pesanan</strong>
                </div>
            </div>
        </div>

        <!-- TABEL 1: JADWAL MASAK DAPUR PER TANGGAL -->
        <div class="card mb-3">
            <h2 class="mb-2">🍳 Rekap Jadwal Masak Dapur (<?= formatTanggalIndo($tgl_awal); ?> - <?= formatTanggalIndo($tgl_akhir); ?>)</h2>

            <?php if (mysqli_num_rows($jadwal_masak) > 0) : ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Tanggal Acara</th>
                                <th>Paket Menu yang Dimasak</th>
                                <th>Kategori</th>
                                <th>Total Porsi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($jm = mysqli_fetch_assoc($jadwal_masak)) : ?>
                                <tr>
                                    <td><strong><?= formatTanggalIndo($jm['tanggal_acara']); ?></strong></td>
                                    <td><?= htmlspecialchars($jm['nama_menu']); ?></td>
                                    <td><span class="badge badge-info"><?= htmlspecialchars($jm['kategori']); ?></span></td>
                                    <td><strong><?= (int) $jm['total_porsi']; ?> porsi</strong></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else : ?>
                <p class="text-muted text-center">Belum ada jadwal masak pada rentang tanggal yang dipilih.</p>
            <?php endif; ?>
        </div>

        <!-- TABEL 2: RINCIAN TRANSAKSI OMSET VALID -->
        <div class="card">
            <h2 class="mb-2">💵 Rincian Pemasukan Terverifikasi (Valid)</h2>

            <?php if (mysqli_num_rows($rincian_omset) > 0) : ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>No. Nota</th>
                                <th>Tanggal Acara</th>
                                <th>Pemesan</th>
                                <th>Metode Bayar</th>
                                <th>Status Pesanan</th>
                                <th class="text-right">Nominal Valid</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($ro = mysqli_fetch_assoc($rincian_omset)) : ?>
                                <tr>
                                    <td><a href="pesanan_detail.php?id=<?= $ro['id_pesanan']; ?>" style="color: var(--primary); font-weight: 600;"><?= htmlspecialchars($ro['no_nota']); ?></a></td>
                                    <td><?= formatTanggalIndo($ro['tanggal_acara']); ?></td>
                                    <td><?= htmlspecialchars($ro['nama_lengkap']); ?></td>
                                    <td><?= htmlspecialchars($ro['metode_bayar']); ?></td>
                                    <td><span class="badge badge-valid"><?= htmlspecialchars($ro['status_pesanan']); ?></span></td>
                                    <td class="text-right"><strong><?= formatRupiah($ro['total_bayar']); ?></strong></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else : ?>
                <p class="text-muted text-center">Belum ada pemasukan terverifikasi pada periode ini.</p>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>