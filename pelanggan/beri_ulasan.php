<?php
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';
require_once '../includes/cek_akses.php';

wajibPelanggan();
$page_title = "Beri Ulasan Pesanan";
$id_user = (int) $_SESSION['id_user'];
$id_pesanan = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Pastikan pesanan milik user ini, sudah Selesai, dan belum pernah diulas
$sql = "SELECT p.*, u.id_ulasan 
        FROM pesanan p
        LEFT JOIN ulasan u ON p.id_pesanan = u.id_pesanan
        WHERE p.id_pesanan = $id_pesanan AND p.id_user = $id_user
        LIMIT 1";
$q = mysqli_query($conn, $sql);
$pesanan = mysqli_fetch_assoc($q);

if (!$pesanan || $pesanan['status_pesanan'] !== 'Selesai' || !empty($pesanan['id_ulasan'])) {
    $_SESSION['pesan_error'] = "Ulasan hanya dapat diberikan satu kali untuk pesanan yang berstatus Selesai.";
    header("Location: " . BASE_URL . "/pelanggan/pesanan_saya.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_ulasan'])) {
    $rating_makanan = (int) $_POST['rating_makanan'];
    $rating_pelayanan = (int) $_POST['rating_pelayanan'];
    $komentar = trim($_POST['komentar']);

    if ($rating_makanan < 1 || $rating_makanan > 5 || $rating_pelayanan < 1 || $rating_pelayanan > 5) {
        $error = "Nilai rating harus antara 1 sampai 5 bintang.";
    } elseif (empty($komentar)) {
        $error = "Silakan tuliskan komentar pengalaman Anda.";
    } else {
        $komentar_esc = mysqli_real_escape_string($conn, $komentar);
        $tgl_ulasan = date('Y-m-d H:i:s');

        $sql_insert = "INSERT INTO ulasan (id_pesanan, id_user, rating_makanan, rating_pelayanan, komentar, tanggal_ulasan, status_tampil)
                       VALUES ($id_pesanan, $id_user, $rating_makanan, $rating_pelayanan, '$komentar_esc', '$tgl_ulasan', 'Tampil')";

        if (mysqli_query($conn, $sql_insert)) {
            $_SESSION['pesan_sukses'] = "Terima kasih! Ulasan Anda telah berhasil dikirim dan tampil di halaman utama.";
            header("Location: " . BASE_URL . "/pelanggan/pesanan_saya.php");
            exit;
        } else {
            $error = "Gagal menyimpan ulasan: " . mysqli_error($conn);
        }
    }
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<main class="main-content">
    <div class="container">
        <div class="auth-wrapper card" style="max-width: 540px;">
            <h1 class="auth-title">★ Beri Penilaian Pesanan</h1>
            <p class="auth-subtitle">Nota: <strong><?= htmlspecialchars($pesanan['no_nota']); ?></strong> (Acara <?= formatTanggalIndo($pesanan['tanggal_acara']); ?>)</p>

            <?php if ($error !== '') : ?>
                <div class="alert alert-error"><?= htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="beri_ulasan.php?id=<?= $id_pesanan; ?>">
                <div class="form-group">
                    <label class="form-label">🍽️ Rating Rasa & Kualitas Makanan</label>
                    <select name="rating_makanan" class="form-control" required>
                        <option value="5">★★★★★ (5 - Sangat Enak & Memuaskan)</option>
                        <option value="4">★★★★☆ (4 - Enak)</option>
                        <option value="3">★★★☆☆ (3 - Cukup)</option>
                        <option value="2">★★☆☆☆ (2 - Kurang)</option>
                        <option value="1">★☆☆☆☆ (1 - Sangat Kurang)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">🚚 Rating Pelayanan & Ketepatan Pengiriman</label>
                    <select name="rating_pelayanan" class="form-control" required>
                        <option value="5">★★★★★ (5 - Sangat Ramah & Tepat Waktu)</option>
                        <option value="4">★★★★☆ (4 - Baik)</option>
                        <option value="3">★★★☆☆ (3 - Cukup)</option>
                        <option value="2">★★☆☆☆ (2 - Kurang)</option>
                        <option value="1">★☆☆☆☆ (1 - Sangat Kurang)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Komentar & Testimoni Anda</label>
                    <textarea name="komentar" class="form-control" rows="4" required placeholder="Ceritakan pengalaman Anda tentang rasa masakan, porsi, kemasan, atau ketepatan waktu pengiriman..."></textarea>
                </div>

                <button type="submit" name="kirim_ulasan" class="btn btn-primary btn-block">Kirim Ulasan</button>
                <a href="pesanan_saya.php" class="btn btn-secondary btn-block mt-1">Batal</a>
            </form>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>