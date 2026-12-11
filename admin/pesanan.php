<?php
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';
require_once '../includes/cek_akses.php';

wajibAdmin();
$page_title = "Kelola Pesanan Pelanggan";
$extra_css = "admin.css";

autoBatalPesananTelat($conn);

$filter_status = isset($_GET['status']) ? trim($_GET['status']) : '';
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';

$where = [];
if ($filter_status !== '') {
    $st_esc = mysqli_real_escape_string($conn, $filter_status);
    $where[] = "p.status_pesanan = '$st_esc'";
}
if ($cari !== '') {
    $cari_esc = mysqli_real_escape_string($conn, $cari);
    $where[] = "(p.no_nota LIKE '%$cari_esc%' OR u.nama_lengkap LIKE '%$cari_esc%')";
}

$sql = "SELECT p.*, u.nama_lengkap, u.no_whatsapp, pb.status_verifikasi, pb.bukti_transfer
        FROM pesanan p
        JOIN users u ON p.id_user = u.id_user
        LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY p.tanggal_pesan DESC";

$daftar_pesanan = mysqli_query($conn, $sql);

include '../includes/header.php';
include '../includes/navbar.php';
?>

<main class="main-content">
    <div class="container">
        <div class="admin-header">
            <div>
                <h1>📦 Daftar Pesanan Pelanggan</h1>
                <p class="text-muted">Verifikasi bukti transfer dan perbarui progres masak hingga pengiriman selesai.</p>
            </div>
        </div>

        <!-- Filter Status & Pencarian -->
        <form method="GET" action="pesanan.php" class="filter-bar">
            <input type="text" name="cari" class="form-control" style="max-width: 260px;" placeholder="Cari No. Nota atau Nama..." value="<?= htmlspecialchars($cari); ?>">
            <select name="status" class="form-control" style="max-width: 220px;">
                <option value="">Semua Status Pesanan</option>
                <?php
                $list_status = ['Menunggu Bayar', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'];
                foreach ($list_status as $st) :
                ?>
                    <option value="<?= $st; ?>" <?= ($filter_status === $st) ? 'selected' : ''; ?>><?= $st; ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">Filter</button>
            <?php if ($filter_status !== '' || $cari !== '') : ?>
                <a href="pesanan.php" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </form>

        <div class="card">
            <?php if (mysqli_num_rows($daftar_pesanan) > 0) : ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>No. Nota</th>
                                <th>Pelanggan</th>
                                <th>Jadwal Acara</th>
                                <th>Total Bayar</th>
                                <th>Status Transfer</th>
                                <th>Status Pesanan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($p = mysqli_fetch_assoc($daftar_pesanan)) : ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($p['no_nota']); ?></strong><br>
                                        <small class="text-muted"><?= date('d/m/Y H:i', strtotime($p['tanggal_pesan'])); ?></small>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($p['nama_lengkap']); ?><br>
                                        <small class="text-muted"><?= htmlspecialchars($p['no_whatsapp']); ?></small>
                                    </td>
                                    <td>
                                        <?= formatTanggalIndo($p['tanggal_acara']); ?><br>
                                        <small class="text-muted"><?= date('H:i', strtotime($p['jam_kirim'])); ?> WIB (<?= htmlspecialchars($p['metode_ambil']); ?>)</small>
                                    </td>
                                    <td><strong><?= formatRupiah($p['total_bayar']); ?></strong></td>
                                    <td>
                                        <?php if ($p['status_verifikasi'] === 'Valid') : ?>
                                            <span class="badge badge-valid">Valid</span>
                                        <?php elseif ($p['status_verifikasi'] === 'Ditolak') : ?>
                                            <span class="badge badge-ditolak">Ditolak</span>
                                        <?php elseif (!empty($p['bukti_transfer'])) : ?>
                                            <span class="badge badge-menunggu">Perlu Dicek</span>
                                        <?php else : ?>
                                            <span class="badge badge-danger">Belum Upload</span>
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
                                        <a href="pesanan_detail.php?id=<?= $p['id_pesanan']; ?>" class="btn btn-primary btn-sm">Proses</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else : ?>
                <p class="text-muted text-center">Tidak ada data pesanan yang sesuai dengan filter.</p>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>