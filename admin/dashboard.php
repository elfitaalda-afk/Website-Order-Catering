<?php
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';
require_once '../includes/cek_akses.php';

wajibAdmin();
$page_title = "Dashboard Admin";
$extra_css = "admin.css";

// Pastikan pesanan kedaluwarsa dibatalkan otomatis terlebih dahulu
autoBatalPesananTelat($conn);

$toko = getProfilToko($conn);
$hari_ini = date('Y-m-d');

// 1. Hitung Total Omset Otomatis (khusus pembayaran Valid & tidak dibatalkan)
$q_omset = mysqli_query($conn, "SELECT COALESCE(SUM(p.total_bayar), 0) AS total_omset 
                                FROM pesanan p 
                                JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan 
                                WHERE pb.status_verifikasi = 'Valid' AND p.status_pesanan != 'Dibatalkan'");
$total_omset = mysqli_fetch_assoc($q_omset)['total_omset'] ?? 0;

// 2. Hitung Pesanan yang Butuh Verifikasi Pembayaran
$q_verif = mysqli_query($conn, "SELECT COUNT(*) AS jml 
                                FROM pesanan p 
                                JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan 
                                WHERE p.status_pesanan = 'Menunggu Bayar' 
                                  AND pb.status_verifikasi = 'Menunggu' 
                                  AND pb.bukti_transfer IS NOT NULL 
                                  AND pb.bukti_transfer != ''");
$perlu_verifikasi = mysqli_fetch_assoc($q_verif)['jml'] ?? 0;

// 3. Hitung Pesanan Aktif (Diproses & Dikirim)
$q_aktif = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM pesanan WHERE status_pesanan IN ('Diproses', 'Dikirim')");
$pesanan_aktif = mysqli_fetch_assoc($q_aktif)['jml'] ?? 0;

// 4. Hitung Porsi Masak Hari Ini
$porsi_hari_ini = hitungKuotaTerpakai($conn, $hari_ini);
$kuota_harian = (int) ($toko['kuota_porsi_harian'] ?? 100);

// 5. Ambil Daftar Jadwal Masak & Pengiriman Hari Ini
$sql_jadwal = "SELECT p.*, u.nama_lengkap, u.no_whatsapp,
               (SELECT COALESCE(SUM(jumlah_porsi), 0) FROM detail_pesanan WHERE id_pesanan = p.id_pesanan) AS total_porsi
               FROM pesanan p
               JOIN users u ON p.id_user = u.id_user
               WHERE p.tanggal_acara = '$hari_ini'
                 AND p.status_pesanan IN ('Menunggu Bayar', 'Diproses', 'Dikirim')
               ORDER BY p.jam_kirim ASC";
$jadwal_hari_ini = mysqli_query($conn, $sql_jadwal);

// 6. Ambil 5 Pesanan Terbaru Masuk
$sql_terbaru = "SELECT p.*, u.nama_lengkap, pb.status_verifikasi, pb.bukti_transfer
                FROM pesanan p
                JOIN users u ON p.id_user = u.id_user
                LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
                ORDER BY p.tanggal_pesan DESC LIMIT 5";
$pesanan_terbaru = mysqli_query($conn, $sql_terbaru);

include '../includes/header.php';
include '../includes/navbar.php';
?>

<main class="main-content">
    <div class="container">
        <div class="admin-header">
            <div>
                <h1>Dashboard Pengelola</h1>
                <p class="text-muted">Ringkasan operasional dapur <?= htmlspecialchars($toko['nama_toko'] ?? 'Njam Njam Kitchen'); ?> hari ini (<?= formatTanggalIndo($hari_ini); ?>).</p>
            </div>
            <div style="display: flex; gap: 8px;">
                <a href="menu_tambah.php" class="btn btn-primary btn-sm">+ Tambah Menu</a>
                <a href="profil_toko.php" class="btn btn-outline btn-sm">⚙️ Pengaturan Toko</a>
            </div>
        </div>

        <!-- KARTU STATISTIK UTAMA -->
        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-info">
                    <span>Total Omset (Valid)</span>
                    <strong><?= formatRupiah($total_omset); ?></strong>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">🧾</div>
                <div class="stat-info">
                    <span>Perlu Cek Transfer</span>
                    <strong><?= $perlu_verifikasi; ?> Pesanan</strong>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">🔥</div>
                <div class="stat-info">
                    <span>Sedang Diproses / Dikirim</span>
                    <strong><?= $pesanan_aktif; ?> Pesanan</strong>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">🍱</div>
                <div class="stat-info">
                    <span>Porsi Acara Hari Ini</span>
                    <strong><?= $porsi_hari_ini; ?> / <?= $kuota_harian; ?></strong>
                </div>
            </div>
        </div>

        <!-- BAGIAN 1: JADWAL MASAK & PENGIRIMAN HARI INI -->
        <div class="card mb-3">
            <div class="section-header">
                <h2>🍳 Jadwal Masak & Pengiriman Hari Ini</h2>
                <a href="laporan.php" class="btn btn-outline btn-sm">Lihat Semua Jadwal →</a>
            </div>

            <?php if (mysqli_num_rows($jadwal_hari_ini) > 0) : ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Jam Kirim</th>
                                <th>No. Nota</th>
                                <th>Pemesan</th>
                                <th>Total Porsi</th>
                                <th>Metode & Lokasi</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($j = mysqli_fetch_assoc($jadwal_hari_ini)) : ?>
                                <tr>
                                    <td><strong><?= date('H:i', strtotime($j['jam_kirim'])); ?> WIB</strong></td>
                                    <td><?= htmlspecialchars($j['no_nota']); ?></td>
                                    <td>
                                        <?= htmlspecialchars($j['nama_lengkap']); ?><br>
                                        <small class="text-muted"><?= htmlspecialchars($j['no_whatsapp']); ?></small>
                                    </td>
                                    <td><strong><?= (int) $j['total_porsi']; ?> porsi</strong></td>
                                    <td>
                                        <span class="badge badge-info"><?= htmlspecialchars($j['metode_ambil']); ?></span><br>
                                        <small class="text-muted"><?= htmlspecialchars($j['alamat_pengiriman']); ?></small>
                                    </td>
                                    <td><span class="badge badge-diproses"><?= htmlspecialchars($j['status_pesanan']); ?></span></td>
                                    <td>
                                        <a href="pesanan_detail.php?id=<?= $j['id_pesanan']; ?>" class="btn btn-primary btn-sm">Kelola</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else : ?>
                <p class="text-muted text-center">Tidak ada jadwal pengiriman atau acara katering untuk hari ini.</p>
            <?php endif; ?>
        </div>

        <!-- BAGIAN 2: PESANAN TERBARU MASUK -->
        <div class="card">
            <div class="section-header">
                <h2>📥 Pesanan Terbaru Masuk</h2>
                <a href="pesanan.php" class="btn btn-outline btn-sm">Semua Pesanan →</a>
            </div>

            <?php if (mysqli_num_rows($pesanan_terbaru) > 0) : ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>No. Nota</th>
                                <th>Pelanggan</th>
                                <th>Tanggal Acara</th>
                                <th>Total Tagihan</th>
                                <th>Bukti Bayar</th>
                                <th>Status Pesanan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($pt = mysqli_fetch_assoc($pesanan_terbaru)) : ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($pt['no_nota']); ?></strong><br>
                                        <small class="text-muted"><?= date('d/m/Y H:i', strtotime($pt['tanggal_pesan'])); ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($pt['nama_lengkap']); ?></td>
                                    <td><?= formatTanggalIndo($pt['tanggal_acara']); ?></td>
                                    <td><strong><?= formatRupiah($pt['total_bayar']); ?></strong></td>
                                    <td>
                                        <?php if ($pt['status_verifikasi'] === 'Valid') : ?>
                                            <span class="badge badge-valid">Valid</span>
                                        <?php elseif ($pt['status_verifikasi'] === 'Ditolak') : ?>
                                            <span class="badge badge-ditolak">Ditolak</span>
                                        <?php elseif (!empty($pt['bukti_transfer'])) : ?>
                                            <span class="badge badge-menunggu">Perlu Dicek</span>
                                        <?php else : ?>
                                            <span class="badge badge-danger">Belum Upload</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $st = $pt['status_pesanan'];
                                        $cls = 'badge-menunggu';
                                        if ($st === 'Diproses' || $st === 'Dikirim') $cls = 'badge-diproses';
                                        elseif ($st === 'Selesai') $cls = 'badge-selesai';
                                        elseif ($st === 'Dibatalkan') $cls = 'badge-batal';
                                        ?>
                                        <span class="badge <?= $cls; ?>"><?= htmlspecialchars($st); ?></span>
                                    </td>
                                    <td>
                                        <a href="pesanan_detail.php?id=<?= $pt['id_pesanan']; ?>" class="btn btn-primary btn-sm">Detail</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else : ?>
                <p class="text-muted text-center">Belum ada transaksi pesanan masuk.</p>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>