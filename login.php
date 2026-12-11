<?php
require_once 'config/koneksi.php';
require_once 'config/fungsi.php';

if (isset($_SESSION['id_user'], $_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'pelanggan'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: " . BASE_URL . "/admin/dashboard.php");
    } else {
        header("Location: " . BASE_URL . "/index.php");
    }
    exit;
}

$page_title = "Masuk Akun";
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "Email dan password wajib diisi.";
    } else {
        $email_esc = mysqli_real_escape_string($conn, $email);
        $query = mysqli_query($conn, "SELECT * FROM users WHERE email = '$email_esc' LIMIT 1");
        $user = mysqli_fetch_assoc($query);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['id_user'] = $user['id_user'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'admin') {
                header("Location: " . BASE_URL . "/admin/dashboard.php");
            } else {
                header("Location: " . BASE_URL . "/index.php");
            }
            exit;
        } else {
            $error = "Email atau password salah.";
        }
    }
}

include 'includes/header.php';
include 'includes/navbar.php';
?>

<main class="main-content">
    <div class="container">
        <div class="auth-wrapper card">
            <h1 class="auth-title">Selamat Datang Kembali</h1>
            <p class="auth-subtitle">Masuk ke akun Njam Njam Kitchen Anda.</p>

            <?php if (isset($_SESSION['pesan_sukses'])) : ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($_SESSION['pesan_sukses']); unset($_SESSION['pesan_sukses']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['pesan_error'])) : ?>
                <div class="alert alert-error">
                    <?= htmlspecialchars($_SESSION['pesan_error']); unset($_SESSION['pesan_error']); ?>
                </div>
            <?php endif; ?>

            <?php if ($error !== '') : ?>
                <div class="alert alert-error"><?= htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required placeholder="Masukkan email terdaftar" value="<?= htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <label class="form-label">Password</label>
                        <a href="lupa_password.php" style="font-size: 0.8rem; color: var(--primary); font-weight: 600;">Lupa Password?</a>
                    </div>
                    <input type="password" name="password" class="form-control" required placeholder="Masukkan password">
                </div>

                <button type="submit" class="btn btn-primary btn-block mt-2">Masuk</button>
            </form>

            <p class="text-center mt-2" style="font-size: 0.88rem;">
                Belum punya akun pelanggan? <a href="register.php" style="color: var(--primary); font-weight: 600;">Daftar sekarang</a>
            </p>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>