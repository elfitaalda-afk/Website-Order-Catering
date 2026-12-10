<?php
require_once 'config/koneksi.php';
require_once 'config/fungsi.php';

if (isset($_SESSION['id_user'])) {
    header("Location: " . BASE_URL . "/index.php");
    exit;
}

$page_title = "Daftar Akun Pelanggan";
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $email = trim($_POST['email']);
    $no_whatsapp = trim($_POST['no_whatsapp']);
    $password = $_POST['password'];
    $konfirmasi = $_POST['konfirmasi_password'];
    $pertanyaan = trim($_POST['pertanyaan_keamanan']);
    $jawaban = strtolower(trim($_POST['jawaban_keamanan']));

    if (empty($nama_lengkap) || empty($email) || empty($password) || empty($pertanyaan) || empty($jawaban)) {
        $error = "Semua kolom wajib diisi.";
    } elseif ($password !== $konfirmasi) {
        $error = "Konfirmasi password tidak cocok.";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } else {
        $email_esc = mysqli_real_escape_string($conn, $email);
        $cek_email = mysqli_query($conn, "SELECT id_user FROM users WHERE email = '$email_esc'");

        if (mysqli_num_rows($cek_email) > 0) {
            $error = "Email sudah terdaftar. Silakan gunakan email lain atau masuk ke akun Anda.";
        } else {
            $nama_esc = mysqli_real_escape_string($conn, $nama_lengkap);
            $wa_esc = mysqli_real_escape_string($conn, $no_whatsapp);
            $pass_hash = password_hash($password, PASSWORD_DEFAULT);
            $tanya_esc = mysqli_real_escape_string($conn, $pertanyaan);
            $jawab_esc = mysqli_real_escape_string($conn, $jawaban);

            $sql = "INSERT INTO users (nama_lengkap, email, password, no_whatsapp, pertanyaan_keamanan, jawaban_keamanan, role)
                    VALUES ('$nama_esc', '$email_esc', '$pass_hash', '$wa_esc', '$tanya_esc', '$jawab_esc', 'pelanggan')";

            if (mysqli_query($conn, $sql)) {
                $_SESSION['pesan_sukses'] = "Pendaftaran berhasil! Silakan masuk dengan akun baru Anda.";
                header("Location: " . BASE_URL . "/login.php");
                exit;
            } else {
                $error = "Terjadi kesalahan saat mendaftar: " . mysqli_error($conn);
            }
        }
    }
}

include 'includes/header.php';
include 'includes/navbar.php';
?>

<main class="main-content">
    <div class="container">
        <div class="auth-wrapper card">
            <h1 class="auth-title">Daftar Akun Baru</h1>
            <p class="auth-subtitle">Buat akun pelanggan untuk memesan paket katering Njam Njam Kitchen.</p>

            <?php if ($error !== '') : ?>
                <div class="alert alert-error"><?= htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="register.php">
                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" class="form-control" required placeholder="Contoh: Alda Elfita" value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required placeholder="nama@email.com" value="<?= htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Nomor WhatsApp</label>
                    <input type="text" name="no_whatsapp" class="form-control" required placeholder="0812xxxxxxxx" value="<?= htmlspecialchars($_POST['no_whatsapp'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required placeholder="Minimal 6 karakter">
                </div>

                <div class="form-group">
                    <label class="form-label">Konfirmasi Password</label>
                    <input type="password" name="konfirmasi_password" class="form-control" required placeholder="Ulangi password">
                </div>

                <div class="form-group">
                    <label class="form-label">Pertanyaan Keamanan (Untuk Lupa Password)</label>
                    <select name="pertanyaan_keamanan" class="form-control" required>
                        <option value="">-- Pilih Pertanyaan Keamanan --</option>
                        <option value="Apa nama hewan peliharaan pertama Anda?">Apa nama hewan peliharaan pertama Anda?</option>
                        <option value="Di kota mana Anda dilahirkan?">Di kota mana Anda dilahirkan?</option>
                        <option value="Apa makanan favorit Anda?">Apa makanan favorit Anda?</option>
                        <option value="Siapa nama guru favorit Anda saat SMA?">Siapa nama guru favorit Anda saat SMA?</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Jawaban Keamanan</label>
                    <input type="text" name="jawaban_keamanan" class="form-control" required placeholder="Tulis jawaban yang mudah Anda ingat">
                    <small class="form-hint">Digunakan untuk mereset password secara mandiri jika suatu saat lupa.</small>
                </div>

                <button type="submit" class="btn btn-primary btn-block mt-2">Daftar Sekarang</button>
            </form>

            <p class="text-center mt-2" style="font-size: 0.88rem;">
                Sudah punya akun? <a href="login.php" style="color: var(--primary); font-weight: 600;">Masuk di sini</a>
            </p>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>