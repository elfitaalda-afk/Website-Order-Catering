<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/fungsi.php';
/** @var mysqli $conn */

$error = '';
$user_ditemukan = null;

if (!isset($_SESSION['reset_attempts'])) {
    $_SESSION['reset_attempts'] = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajibCsrf();

    if ($_SESSION['reset_attempts'] >= 5) {
        $error = "Terlalu banyak percobaan gagal. Silakan tutup peramban atau coba beberapa saat lagi.";
    } elseif (isset($_POST['cek_email'])) {
        $email = trim($_POST['email'] ?? '');
        $stmt = mysqli_prepare($conn, "SELECT id_user, email, pertanyaan_keamanan FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $user_ditemukan = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if (!$user_ditemukan) {
            $_SESSION['reset_attempts']++;
            $error = "Email tidak ditemukan di sistem kami.";
        }
    } elseif (isset($_POST['reset_password'])) {
        $id_user       = (int) ($_POST['id_user'] ?? 0);
        $jawaban_input = strtolower(trim($_POST['jawaban_keamanan'] ?? ''));
        $password_baru = $_POST['password_baru'] ?? '';
        $konfirmasi    = $_POST['konfirmasi_password'] ?? '';

        $stmt = mysqli_prepare($conn, "SELECT id_user, email, pertanyaan_keamanan, jawaban_keamanan FROM users WHERE id_user = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "i", $id_user);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $user_data = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if (!$user_data) {
            $error = "Data akun tidak valid.";
        } else {
            $stored = (string) ($user_data['jawaban_keamanan'] ?? '');
            $jawaban_cocok = str_starts_with($stored, '$2y$')
                ? password_verify($jawaban_input, $stored)
                : hash_equals(strtolower(trim($stored)), $jawaban_input);

            if (!$jawaban_cocok) {
                $_SESSION['reset_attempts']++;
                $error = "Jawaban keamanan tidak sesuai.";
                $user_ditemukan = $user_data;
            } elseif (strlen($password_baru) < 6) {
                $error = "Password baru minimal 6 karakter.";
                $user_ditemukan = $user_data;
            } elseif ($password_baru !== $konfirmasi) {
                $error = "Konfirmasi password baru tidak cocok.";
                $user_ditemukan = $user_data;
            } else {
                $pass_hash  = password_hash($password_baru, PASSWORD_DEFAULT);
                $jawab_hash = password_hash($jawaban_input, PASSWORD_DEFAULT);

                $stmt_up = mysqli_prepare($conn, "UPDATE users SET password = ?, jawaban_keamanan = ? WHERE id_user = ?");
                mysqli_stmt_bind_param($stmt_up, "ssi", $pass_hash, $jawab_hash, $id_user);
                mysqli_stmt_execute($stmt_up);
                mysqli_stmt_close($stmt_up);

                $_SESSION['reset_attempts'] = 0;
                $_SESSION['pesan_sukses'] = "Password berhasil diperbarui! Silakan masuk dengan password baru Anda.";
                header("Location: " . BASE_URL . "/login.php");
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Njam-njam Kitchen</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/auth.css?v=1">
</head>
<body class="auth-page">
    <div class="auth-backdrop"></div>

    <div class="auth-modal">
        <div class="auth-brand">
            <span class="brand-pill">🍲 Njam-njam Kitchen</span>
            <h1 class="auth-title">Reset Password</h1>
            <p class="auth-subtitle">Jawab pertanyaan keamanan akun Anda untuk membuat password baru.</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="auth-alert error">⚠️ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (!$user_ditemukan): ?>
            <form method="POST" action="lupa_password.php">
                <?php echo csrfField(); ?>
                <div class="form-group">
                    <label class="form-label">Masukkan Email Terdaftar</label>
                    <input type="email" name="email" class="form-control" required placeholder="nama@email.com">
                </div>
                <button type="submit" name="cek_email" class="btn-auth-primary">Lanjutkan →</button>
            </form>
        <?php else: ?>
            <form method="POST" action="lupa_password.php">
                <?php echo csrfField(); ?>
                <input type="hidden" name="id_user" value="<?php echo (int) $user_ditemukan['id_user']; ?>">

                <div class="auth-alert info">
                    <strong>Pertanyaan Keamanan:</strong><br>
                    <?php echo htmlspecialchars($user_ditemukan['pertanyaan_keamanan']); ?>
                </div>

                <div class="form-group">
                    <label class="form-label">Jawaban Anda</label>
                    <input type="text" name="jawaban_keamanan" class="form-control" required placeholder="Tulis jawaban keamanan">
                </div>

                <div class="form-group">
                    <label class="form-label">Password Baru (Minimal 6 karakter)</label>
                    <input type="password" name="password_baru" class="form-control" required minlength="6" placeholder="Minimal 6 karakter">
                </div>

                <div class="form-group">
                    <label class="form-label">Konfirmasi Password Baru</label>
                    <input type="password" name="konfirmasi_password" class="form-control" required minlength="6" placeholder="Ulangi password baru">
                </div>

                <button type="submit" name="reset_password" class="btn-auth-primary">Simpan Password Baru</button>
            </form>
        <?php endif; ?>

        <div class="auth-footer">
            <a href="login.php">← Kembali ke halaman Masuk</a>
        </div>
    </div>
</body>
</html>