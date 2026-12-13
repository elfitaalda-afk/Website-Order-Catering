<?php
// === FILE: admin/profil_toko.php ===
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../includes/cek_akses.php';
/** @var mysqli $conn */

wajibAdmin();
$toko = getProfilToko($conn);

if (!$toko) {
    $id_admin = (int) $_SESSION['id_user'];
    $stmt_init = mysqli_prepare($conn, "INSERT INTO profil_toko (id_admin, nama_toko) VALUES (?, 'Njam Njam Kitchen')");
    mysqli_stmt_bind_param($stmt_init, "i", $id_admin);
    mysqli_stmt_execute($stmt_init);
    mysqli_stmt_close($stmt_init);
    $toko = getProfilToko($conn);
}

$id_toko = (int) $toko['id_toko'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_profil'])) {
    wajibCsrf();
    $nama_toko          = trim($_POST['nama_toko'] ?? '');
    $deskripsi_profil   = trim($_POST['deskripsi_profil'] ?? '');
    $alamat_lengkap     = trim($_POST['alamat_lengkap'] ?? '');
    $link_google_maps   = trim($_POST['link_google_maps'] ?? '');
    $jadwal_buka        = trim($_POST['jadwal_buka'] ?? '');
    $minimal_hari_pesan = max(0, (int) ($_POST['minimal_hari_pesan'] ?? 1));
    $kuota_porsi_harian = max(1, (int) ($_POST['kuota_porsi_harian'] ?? 100));
    $batas_jam_bayar    = max(1, (int) ($_POST['batas_jam_bayar'] ?? 2));
    $status_toko        = (($_POST['status_toko'] ?? 'Buka') === 'Tutup') ? 'Tutup' : 'Buka';

    if ($nama_toko === '' || $alamat_lengkap === '') {
        $_SESSION['pesan_error'] = "Nama toko dan alamat lengkap wajib diisi.";
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE profil_toko SET
                nama_toko = ?, deskripsi_profil = ?, alamat_lengkap = ?, link_google_maps = ?,
                jadwal_buka = ?, minimal_hari_pesan = ?, kuota_porsi_harian = ?, batas_jam_bayar = ?, status_toko = ?
                WHERE id_toko = ?");
        mysqli_stmt_bind_param($stmt, "sssssiiisi", $nama_toko, $deskripsi_profil, $alamat_lengkap, $link_google_maps, $jadwal_buka, $minimal_hari_pesan, $kuota_porsi_harian, $batas_jam_bayar, $status_toko, $id_toko);

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['pesan_sukses'] = "Profil toko dan aturan kapasitas dapur berhasil diperbarui!";
        } else {
            $_SESSION['pesan_error'] = "Gagal menyimpan perubahan.";
        }
        mysqli_stmt_close($stmt);
        header("Location: profil_toko.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Toko - Njam Njam Kitchen</title>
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
                    <h1>⚙️ Pengaturan Profil & Kapasitas Dapur</h1>
                    <p>Atur identitas toko, status buka/tutup, batas kuota masak harian, dan aturan H-1.</p>
                </div>
            </div>

            <?php if (isset($_SESSION['pesan_sukses'])) : ?>
                <div class="alert">✅ <?= htmlspecialchars($_SESSION['pesan_sukses']); unset($_SESSION['pesan_sukses']); ?></div>
            <?php endif; ?>

            <?php if (isset($_SESSION['pesan_error'])) : ?>
                <div class="alert alert-error">⚠️ <?= htmlspecialchars($_SESSION['pesan_error']); unset($_SESSION['pesan_error']); ?></div>
            <?php endif; ?>

            <div class="card">
                <form method="POST" action="profil_toko.php">
                    <?php echo csrfField(); ?>
                    <div class="dashboard-bottom-grid" style="grid-template-columns: 1fr 1fr;">
                        <div>
                            <div class="card-header"><span>1. Identitas & Lokasi Toko</span></div>
                            <div class="form-group">
                                <label class="form-label">Nama Katering / Toko</label>
                                <input type="text" name="nama_toko" class="form-control" required value="<?= htmlspecialchars($toko['nama_toko']); ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Deskripsi Singkat Profil</label>
                                <textarea name="deskripsi_profil" class="form-control" rows="3"><?= htmlspecialchars($toko['deskripsi_profil'] ?? ''); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Alamat Lengkap Dapur</label>
                                <textarea name="alamat_lengkap" class="form-control" rows="2" required><?= htmlspecialchars($toko['alamat_lengkap'] ?? ''); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Link Rute Google Maps</label>
                                <input type="url" name="link_google_maps" class="form-control" value="<?= htmlspecialchars($toko['link_google_maps'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Jadwal Operasional</label>
                                <input type="text" name="jadwal_buka" class="form-control" value="<?= htmlspecialchars($toko['jadwal_buka'] ?? ''); ?>">
                            </div>
                        </div>

                        <div>
                            <div class="card-header"><span>2. Aturan Pemesanan & Kapasitas Masak</span></div>
                            <div class="form-group">
                                <label class="form-label">Status Operasional Toko</label>
                                <select name="status_toko" class="form-control">
                                    <option value="Buka" <?= ($toko['status_toko'] === 'Buka') ? 'selected' : ''; ?>>🟢 Buka (Menerima Pesanan Baru)</option>
                                    <option value="Tutup" <?= ($toko['status_toko'] === 'Tutup') ? 'selected' : ''; ?>>🔴 Tutup Sementara</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Minimal Hari Pemesanan (H-?)</label>
                                <input type="number" name="minimal_hari_pesan" class="form-control" min="0" max="30" required value="<?= (int) $toko['minimal_hari_pesan']; ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Kuota Maksimal Porsi Masak per Hari</label>
                                <input type="number" name="kuota_porsi_harian" class="form-control" min="1" required value="<?= (int) $toko['kuota_porsi_harian']; ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Batas Waktu Pembayaran (Dalam Jam)</label>
                                <input type="number" name="batas_jam_bayar" class="form-control" min="1" max="72" required value="<?= (int) $toko['batas_jam_bayar']; ?>">
                            </div>
                        </div>
                    </div>

                    <button type="submit" name="simpan_profil" class="btn btn-primary">Simpan Pengaturan Toko</button>
                </form>
            </div>
        </main>
    </div>
</body>
</html>