<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/fungsi.php';
/** @var mysqli $conn */

if (isset($_SESSION['id_user'])) {
    header("Location: " . (($_SESSION['role'] ?? '') === 'admin' ? "admin/dashboard.php" : "index.php"));
    exit;
}

$error  = $_SESSION['pesan_error'] ?? '';
$sukses = $_SESSION['flash_register'] ?? $_SESSION['pesan_sukses'] ?? '';
unset($_SESSION['pesan_error'], $_SESSION['flash_register'], $_SESSION['pesan_sukses']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajibCsrf();
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = "Email dan password wajib diisi.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id_user, nama_lengkap, email, password, role FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['id_user']      = (int) $user['id_user'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['email']        = $user['email'];
            $_SESSION['role']         = $user['role'];

            header("Location: " . ($user['role'] === 'admin' ? "admin/dashboard.php" : "index.php"));
            exit;
        } else {
            $error = "Email atau password yang Anda masukkan salah.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Njam-njam Kitchen</title>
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
            <h1 class="auth-title">Selamat Datang Kembali</h1>
            <p class="auth-subtitle">Masuk untuk memesan katering atau mengelola jadwal dapur Anda.</p>
        </div>

        <?php if ($sukses !== ''): ?>
            <div class="auth-alert success">✅ <?php echo htmlspecialchars($sukses); ?></div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="auth-alert error">⚠️ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <?php echo csrfField(); ?>

            <div class="form-group">
                <label class="form-label" for="email">Alamat Email</label>
                <div class="input-wrap">
                    <span class="input-icon">✉️</span>
                    <input type="email" id="email" name="email" class="form-control" required placeholder="nama@email.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
            </div>

            <div class="form-group">
                <div class="label-row">
                    <label class="form-label" for="password">Password</label>
                    <a href="lupa_password.php" class="forgot-link">Lupa Password?</a>
                </div>
                <div class="input-wrap">
                    <span class="input-icon">🔒</span>
                    <input type="password" id="password" name="password" class="form-control" required placeholder="Masukkan password Anda">
                    <button type="button" class="toggle-pass" onclick="togglePassword('password', this)" title="Tampilkan/Sembunyikan Password">👁️</button>
                </div>
            </div>

            <button type="submit" class="btn-auth-primary">Masuk ke Akun →</button>
        </form>

        <div class="auth-footer">
            Belum punya akun pelanggan? <a href="register.php">Daftar sekarang</a>
        </div>
    </div>

    <script>
        function togglePassword(inputId, btn) {
            const input = document.getElementById(inputId);
            if (input.type === 'password') {
                input.type = 'text';
                btn.textContent = '🙈';
            } else {
                input.type = 'password';
                btn.textContent = '👁️';
            }
        }
    </script>
</body>
</html>