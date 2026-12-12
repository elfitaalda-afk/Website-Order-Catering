<?php
require_once 'config/koneksi.php';
if (file_exists('config/fungsi.php')) {
    require_once 'config/fungsi.php';
}

if (isset($_SESSION['id_user'])) {
    if (($_SESSION['role'] ?? '') === 'admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: index.php");
    }
    exit;
}

$page_title = "Masuk";
$error = '';
$sukses = $_SESSION['flash_register'] ?? '';
unset($_SESSION['flash_register']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = "Email dan password wajib diisi.";
    } else {
        $email_esc = mysqli_real_escape_string($conn, $email);
        $query = mysqli_query($conn, "SELECT * FROM users WHERE email = '$email_esc' LIMIT 1");

        if ($query && mysqli_num_rows($query) > 0) {
            $user = mysqli_fetch_assoc($query);
            $hash = $user['password'] ?? '';

            if (password_verify($password, $hash) || $password === $hash) {
                $_SESSION['id_user']      = (int) $user['id_user'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'] ?? 'Pengguna';
                $_SESSION['email']        = $user['email'];
                $_SESSION['role']         = $user['role'] ?? 'pelanggan';

                if ($_SESSION['role'] === 'admin') {
                    header("Location: admin/dashboard.php");
                } else {
                    header("Location: index.php");
                }
                exit;
            } else {
                $error = "Password yang Anda masukkan salah.";
            }
        } else {
            $error = "Email tidak terdaftar.";
        }
    }
}

include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="auth-wrapper">
    <div class="card">
        <h1 class="auth-title">Selamat Datang Kembali</h1>
        <p class="auth-subtitle">Masuk ke akun Njam-njam Kitchen Anda.</p>

        <?php if ($sukses !== ''): ?>
            <div class="alert alert-success">✅ <?php echo htmlspecialchars($sukses); ?></div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error">⚠️ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required placeholder="nama@email.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                    <label class="form-label" style="margin-bottom: 0;">Password</label>
                    <a href="lupa_password.php" style="font-size: 0.82rem; font-weight: 700; color: #D95D39; text-decoration: none;">Lupa Password?</a>
                </div>
                <input type="password" name="password" class="form-control" required placeholder="Masukkan password">
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 8px;">Masuk</button>
        </form>

        <p class="text-center" style="margin-top: 18px; font-size: 0.9rem; color: #6B6560;">
            Belum punya akun pelanggan? <a href="register.php" style="color: #D95D39; font-weight: 700; text-decoration: none;">Daftar sekarang</a>
        </p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>