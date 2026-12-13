<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../includes/cek_akses.php';
/** @var mysqli $conn */

wajibPelanggan();
$page_title = "Beri Ulasan Pesanan";
$id_user    = (int) $_SESSION['id_user'];
$id_pesanan = (int) ($_GET['id'] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT p.id_pesanan, p.no_nota, p.tanggal_acara, p.status_pesanan, u.id_ulasan
        FROM pesanan p
        LEFT JOIN ulasan u ON p.id_pesanan = u.id_pesanan
        WHERE p.id_pesanan = ? AND p.id_user = ?
        LIMIT 1");
mysqli_stmt_bind_param($stmt, "ii", $id_pesanan, $id_user);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$pesanan = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$pesanan || $pesanan['status_pesanan'] !== 'Selesai' || !empty($pesanan['id_ulasan'])) {
    $_SESSION['pesan_error'] = "Ulasan hanya dapat diberikan satu kali untuk pesanan yang berstatus Selesai.";
    header("Location: " . BASE_URL . "/pelanggan/pesanan_saya.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_ulasan'])) {
    wajibCsrf();
    $rating_makanan   = (int) ($_POST['rating_makanan'] ?? 0);
    $rating_pelayanan = (int) ($_POST['rating_pelayanan'] ?? 0);
    $komentar         = trim($_POST['komentar'] ?? '');

    if ($rating_makanan < 1 || $rating_makanan > 5 || $rating_pelayanan < 1 || $rating_pelayanan > 5) {
        $error = "Nilai rating harus antara 1 sampai 5 bintang.";
    } elseif ($komentar === '') {
        $error = "Silakan tuliskan komentar pengalaman Anda.";
    } else {
        $tgl_ulasan = date('Y-m-d H:i:s');
        $status_tampil = 'Tampil';
        $stmt_ins = mysqli_prepare($conn, "INSERT INTO ulasan (id_pesanan, id_user, rating_makanan, rating_pelayanan, komentar, tanggal_ulasan, status_tampil) VALUES (?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt_ins, "iiiisss", $id_pesanan, $id_user, $rating_makanan, $rating_pelayanan, $komentar, $tgl_ulasan, $status_tampil);

        if (mysqli_stmt_execute($stmt_ins)) {
            mysqli_stmt_close($stmt_ins);
            $_SESSION['pesan_sukses'] = "Terima kasih! Ulasan Anda telah berhasil dikirim.";
            header("Location: " . BASE_URL . "/pelanggan/pesanan_saya.php");
            exit;
        } else {
            mysqli_stmt_close($stmt_ins);
            $error = "Gagal menyimpan ulasan.";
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
                <?php echo csrfField(); ?>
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
                    <textarea name="komentar" class="form-control" rows="4" required placeholder="Ceritakan pengalaman Anda..."></textarea>
                </div>

                <button type="submit" name="kirim_ulasan" class="btn btn-primary btn-block">Kirim Ulasan</button>
                <a href="pesanan_saya.php" class="btn btn-block mt-2">Batal</a>
            </form>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>