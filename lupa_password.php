<?php
require_once 'config/koneksi.php';
require_once 'config/fungsi.php';

$page_title = "Lupa Password";
$error = '';
$user_ditemukan = null;

// Tahap 1: Cek Email untuk memunculkan pertanyaan keamanan
if (isset($_POST['cek_email'])) {
    $email = trim($_POST['email']);
    $email_esc = mysqli_real_escape_string($conn, $email);
    $query = mysqli_query($conn, "SELECT id_user, email, pertanyaan_keamanan FROM users WHERE email = '$email_esc' LIMIT 1");
    $user_ditemukan = mysqli_fetch_assoc($query);

    if (!$user_ditemukan) {
        $error = "Email tidak ditemukan di sistem kami.";
    }
}

// Tahap 2: Verifikasi jawaban keamanan & simpan password baru
if (isset($_POST['reset_password'])) {
    $id_user = (int) $_POST['id_user'];
    $jawaban_input = strtolower(trim($_POST['jawaban_keamanan']));
    $password_baru = $_POST['password_baru'];
    $konfirmasi = $_POST['konfirmasi_password'];

    $query = mysqli_query($conn, "SELECT * FROM users WHERE id_user = $id_user LIMIT 1");
    $user_data = mysqli_fetch_assoc($query);

    if (!$user_data) {
        $error = "Data akun tidak valid.";
    } elseif ($jawaban_input !== strtolower(trim($user_data['jawaban_keamanan']))) {
        $error = "Jawaban keamanan tidak sesuai.";
        $user_ditemukan = $user_data;
    } elseif (strlen($password_baru) < 6) {
        $error = "Password baru minimal 6 karakter.";
        $user_ditemukan = $user_data;
    } elseif ($password_baru !== $konfirmasi) {
        $error = "Konfirmasi password baru tidak cocok.";
        $user_ditemukan = $user_data;
    } else {
        $pass_hash = password_hash($password_baru, PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE users SET password = '$pass_hash' WHERE id_user = $id_user");

        $_SESSION['pesan_sukses'] = "Password berhasil diperbarui! Silakan masuk dengan password baru Anda.";
        header("Location: " . BASE_URL . "/login.php");
        exit;
    }
}

include 'includes/header.php';
include 'includes/navbar.php';
?>

<main class="main-content">
    <div class="container">
        <div class="auth-wrapper card">
            <h1 class="auth-title">Reset Password</h1>
            <p class="auth-subtitle">Jawab pertanyaan keamanan akun Anda untuk membuat password baru.</p>

            <?php if ($error !== '') : ?>
                <div class="alert alert-error"><?= htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if (!$user_ditemukan) : ?>
                <!-- Form Langkah 1: Cari Akun -->
                <form method="POST" action="lupa_password.php">
                    <div class="form-group">
                        <label class="form-label">Masukkan Email Terdaftar</label>
                        <input type="email" name="email" class="form-control" required placeholder="nama@email.com">
                    </div>
                    <button type="submit" name="cek_email" class="btn btn-primary btn-block">Lanjutkan</button>
                </form>
            <?php else : ?>
                <!-- Form Langkah 2: Jawab Pertanyaan & Buat Password Baru -->
                <form method="POST" action="lupa_password.php">
                    <input type="hidden" name="id_user" value="<?= $user_ditemukan['id_user']; ?>">

                    <div class="alert alert-info">
                        <strong>Pertanyaan Keamanan:</strong><br>
                        <?= htmlspecialchars($user_ditemukan['pertanyaan_keamanan']); ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Jawaban Anda</label>
                        <input type="text" name="jawaban_keamanan" class="form-control" required placeholder="Tulis jawaban keamanan">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Password Baru</label>
                        <input type="password" name="password_baru" class="form-control" required placeholder="Minimal 6 karakter">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Konfirmasi Password Baru</label>
                        <input type="password" name="konfirmasi_password" class="form-control" required placeholder="Ulangi password baru">
                    </div>

                    <button type="submit" name="reset_password" class="btn btn-primary btn-block">Simpan Password Baru</button>
                </form>
            <?php endif; ?>

            <p class="text-center mt-2" style="font-size: 0.88rem;">
                <a href="login.php" style="color: var(--primary); font-weight: 600;">← Kembali ke halaman Masuk</a>
            </p>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>