<?php
// === FILE: admin/ulasan.php ===
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../includes/cek_akses.php';
/** @var mysqli $conn */

wajibAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajibCsrf();
    $id_ulasan = (int) ($_POST['id_ulasan'] ?? 0);

    if ($id_ulasan > 0 && isset($_POST['kirim_balasan'])) {
        $balasan = trim($_POST['balasan_admin'] ?? '');
        $stmt = mysqli_prepare($conn, "UPDATE ulasan SET balasan_admin = ? WHERE id_ulasan = ?");
        mysqli_stmt_bind_param($stmt, "si", $balasan, $id_ulasan);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $_SESSION['pesan_sukses'] = "Balasan admin berhasil disimpan.";
    } elseif ($id_ulasan > 0 && isset($_POST['toggle_ulasan'])) {
        $status_saat_ini = $_POST['status_tampil'] ?? 'Tampil';
        $status_baru = ($status_saat_ini === 'Tampil') ? 'Disembunyikan' : 'Tampil';
        $stmt = mysqli_prepare($conn, "UPDATE ulasan SET status_tampil = ? WHERE id_ulasan = ?");
        mysqli_stmt_bind_param($stmt, "si", $status_baru, $id_ulasan);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $_SESSION['pesan_sukses'] = "Visibilitas ulasan diubah menjadi '$status_baru'.";
    } elseif ($id_ulasan > 0 && isset($_POST['hapus_ulasan'])) {
        $stmt = mysqli_prepare($conn, "DELETE FROM ulasan WHERE id_ulasan = ?");
        mysqli_stmt_bind_param($stmt, "i", $id_ulasan);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $_SESSION['pesan_sukses'] = "Ulasan berhasil dihapus permanen.";
    }

    header("Location: ulasan.php");
    exit;
}

$daftar_ulasan = mysqli_query($conn, "SELECT u.*, us.nama_lengkap, p.no_nota
        FROM ulasan u
        JOIN users us ON u.id_user = us.id_user
        JOIN pesanan p ON u.id_pesanan = p.id_pesanan
        ORDER BY u.tanggal_ulasan DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moderasi Ulasan - Njam Njam Kitchen</title>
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
                    <h1>💬 Moderasi Ulasan Pelanggan</h1>
                    <p>Balas testimoni pelanggan atau sembunyikan/hapus ulasan yang tidak sesuai.</p>
                </div>
            </div>

            <?php if (isset($_SESSION['pesan_sukses'])) : ?>
                <div class="alert">✅ <?= htmlspecialchars($_SESSION['pesan_sukses']); unset($_SESSION['pesan_sukses']); ?></div>
            <?php endif; ?>

            <?php if ($daftar_ulasan && mysqli_num_rows($daftar_ulasan) > 0) : ?>
                <div class="dashboard-bottom-grid" style="grid-template-columns: repeat(2, minmax(0, 1fr));">
                    <?php while ($u = mysqli_fetch_assoc($daftar_ulasan)) : ?>
                        <div class="card">
                            <div class="card-header">
                                <div>
                                    <strong><?= htmlspecialchars($u['nama_lengkap']); ?></strong>
                                    <div style="font-size:0.78rem; color:#6B6560; font-weight:500;">
                                        Nota: <?= htmlspecialchars($u['no_nota']); ?> • <?= formatTanggalIndo($u['tanggal_ulasan']); ?>
                                    </div>
                                </div>
                                <span class="badge-status <?= $u['status_tampil'] === 'Tampil' ? 'badge-sage' : 'badge-danger'; ?>">
                                    <?= htmlspecialchars($u['status_tampil']); ?>
                                </span>
                            </div>

                            <div style="font-size:0.86rem; font-weight:700; margin-bottom:8px;">
                                🍽️ Makanan: <?= (int) $u['rating_makanan']; ?>/5  |  🚚 Pelayanan: <?= (int) $u['rating_pelayanan']; ?>/5
                            </div>

                            <p style="font-size:0.9rem; margin-bottom:14px;"><?= nl2br(htmlspecialchars($u['komentar'])); ?></p>

                            <form method="POST" action="ulasan.php" style="margin-bottom:12px;">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="id_ulasan" value="<?= (int) $u['id_ulasan']; ?>">
                                <div class="form-group">
                                    <label class="form-label">Balasan Resmi Admin:</label>
                                    <textarea name="balasan_admin" class="form-control" rows="2" placeholder="Tulis balasan untuk pelanggan..."><?= htmlspecialchars($u['balasan_admin'] ?? ''); ?></textarea>
                                </div>
                                <button type="submit" name="kirim_balasan" class="btn btn-primary btn-sm">Simpan Balasan</button>
                            </form>

                            <div style="display:flex; gap:8px; padding-top:10px; border-top:1px dashed #E2DDD5;">
                                <form method="POST" action="ulasan.php">
                                    <?php echo csrfField(); ?>
                                    <input type="hidden" name="id_ulasan" value="<?= (int) $u['id_ulasan']; ?>">
                                    <input type="hidden" name="status_tampil" value="<?= htmlspecialchars($u['status_tampil']); ?>">
                                    <button type="submit" name="toggle_ulasan" class="btn btn-sm">
                                        <?= ($u['status_tampil'] === 'Tampil') ? 'Sembunyikan' : 'Tampilkan Kembali'; ?>
                                    </button>
                                </form>

                                <form method="POST" action="ulasan.php" onsubmit="return confirm('Hapus permanen ulasan ini?');">
                                    <?php echo csrfField(); ?>
                                    <input type="hidden" name="id_ulasan" value="<?= (int) $u['id_ulasan']; ?>">
                                    <button type="submit" name="hapus_ulasan" class="btn btn-danger btn-sm">Hapus Permanen</button>
                                </form>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else : ?>
                <div class="card" style="text-align:center; color:#6B6560;">Belum ada ulasan dari pelanggan.</div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>