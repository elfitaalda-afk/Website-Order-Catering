<?php
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';
require_once '../includes/cek_akses.php';

wajibAdmin();
$page_title = "Moderasi Ulasan Pelanggan";
$extra_css = "admin.css";

// 1. Simpan Balasan Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_balasan'])) {
    $id_ulasan = (int) $_POST['id_ulasan'];
    $balasan = trim($_POST['balasan_admin']);
    $balasan_esc = mysqli_real_escape_string($conn, $balasan);

    mysqli_query($conn, "UPDATE ulasan SET balasan_admin = '$balasan_esc' WHERE id_ulasan = $id_ulasan");
    $_SESSION['pesan_sukses'] = "Balasan admin berhasil disimpan.";
    header("Location: " . BASE_URL . "/admin/ulasan.php");
    exit;
}

// 2. Sembunyikan / Tampilkan Ulasan
if (isset($_GET['toggle'])) {
    $id_ulasan = (int) $_GET['toggle'];
    $q = mysqli_query($conn, "SELECT status_tampil FROM ulasan WHERE id_ulasan = $id_ulasan LIMIT 1");
    $u = mysqli_fetch_assoc($q);

    if ($u) {
        $status_baru = ($u['status_tampil'] === 'Tampil') ? 'Disembunyikan' : 'Tampil';
        mysqli_query($conn, "UPDATE ulasan SET status_tampil = '$status_baru' WHERE id_ulasan = $id_ulasan");
        $_SESSION['pesan_sukses'] = "Visibilitas ulasan diubah menjadi '$status_baru'.";
    }
    header("Location: " . BASE_URL . "/admin/ulasan.php");
    exit;
}

// 3. Hapus Permanen Ulasan (Untuk spam atau kata kasar)
if (isset($_GET['hapus'])) {
    $id_ulasan = (int) $_GET['hapus'];
    mysqli_query($conn, "DELETE FROM ulasan WHERE id_ulasan = $id_ulasan");
    $_SESSION['pesan_sukses'] = "Ulasan berhasil dihapus permanen.";
    header("Location: " . BASE_URL . "/admin/ulasan.php");
    exit;
}

$sql_ulasan = "SELECT u.*, us.nama_lengkap, p.no_nota
               FROM ulasan u
               JOIN users us ON u.id_user = us.id_user
               JOIN pesanan p ON u.id_pesanan = p.id_pesanan
               ORDER BY u.tanggal_ulasan DESC";
$daftar_ulasan = mysqli_query($conn, $sql_ulasan);

include '../includes/header.php';
include '../includes/navbar.php';
?>

<main class="main-content">
    <div class="container">
        <div class="admin-header">
            <div>
                <h1>💬 Moderasi Ulasan Pelanggan</h1>
                <p class="text-muted">Balas testimoni pelanggan atau sembunyikan/hapus ulasan yang mengandung spam maupun kata kasar.</p>
            </div>
        </div>

        <?php if (isset($_SESSION['pesan_sukses'])) : ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($_SESSION['pesan_sukses']); unset($_SESSION['pesan_sukses']); ?>
            </div>
        <?php endif; ?>

        <?php if (mysqli_num_rows($daftar_ulasan) > 0) : ?>
            <div class="grid-2">
                <?php while ($u = mysqli_fetch_assoc($daftar_ulasan)) : ?>
                    <div class="card">
                        <div class="review-header">
                            <div>
                                <strong><?= htmlspecialchars($u['nama_lengkap']); ?></strong>
                                <div class="text-muted" style="font-size: 0.8rem;">
                                    Nota: <?= htmlspecialchars($u['no_nota']); ?> • <?= formatTanggalIndo($u['tanggal_ulasan']); ?>
                                </div>
                            </div>
                            <div>
                                <?php if ($u['status_tampil'] === 'Tampil') : ?>
                                    <span class="badge badge-valid">Tampil di Beranda</span>
                                <?php else : ?>
                                    <span class="badge badge-habis">Disembunyikan</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="review-stars mb-1">
                            🍽️ Makanan: <?= (int) $u['rating_makanan']; ?>/5  |  🚚 Pelayanan: <?= (int) $u['rating_pelayanan']; ?>/5
                        </div>

                        <p class="mb-2" style="font-size: 0.92rem;"><?= nl2br(htmlspecialchars($u['komentar'])); ?></p>

                        <!-- Form Balas Ulasan -->
                        <form method="POST" action="ulasan.php" class="mb-2">
                            <input type="hidden" name="id_ulasan" value="<?= $u['id_ulasan']; ?>">
                            <div class="form-group mb-1">
                                <label class="form-label" style="font-size: 0.82rem;">Balasan Resmi Admin:</label>
                                <textarea name="balasan_admin" class="form-control" rows="2" placeholder="Tulis balasan untuk pelanggan..."><?= htmlspecialchars($u['balasan_admin'] ?? ''); ?></textarea>
                            </div>
                            <button type="submit" name="kirim_balasan" class="btn btn-primary btn-sm">Simpan Balasan</button>
                        </form>

                        <!-- Tombol Moderasi -->
                        <div style="display: flex; gap: 8px; padding-top: 10px; border-top: 1px dashed var(--border-color);">
                            <a href="ulasan.php?toggle=<?= $u['id_ulasan']; ?>" class="btn btn-warning btn-sm">
                                <?= ($u['status_tampil'] === 'Tampil') ? 'Sembunyikan' : 'Tampilkan Kembali'; ?>
                            </a>
                            <a href="ulasan.php?hapus=<?= $u['id_ulasan']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus permanen ulasan ini?')">Hapus Permanen</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else : ?>
            <div class="card text-center">
                <p class="text-muted">Belum ada ulasan dari pelanggan.</p>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include '../includes/footer.php'; ?>