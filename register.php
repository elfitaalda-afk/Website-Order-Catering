<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/fungsi.php';
/** @var mysqli $conn */

if (isset($_SESSION['id_user'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajibCsrf();
    $nama       = trim($_POST['nama_lengkap'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $no_wa      = trim($_POST['no_whatsapp'] ?? '');
    $alamat     = trim($_POST['alamat'] ?? '');
    $password   = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';
    $pertanyaan = trim($_POST['pertanyaan_keamanan'] ?? '');
    $jawaban    = trim($_POST['jawaban_keamanan'] ?? '');

    if ($nama === '' || $email === '' || $password === '' || $pertanyaan === '' || $jawaban === '') {
        $error = "Semua kolom wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } elseif ($password !== $konfirmasi) {
        $error = "Konfirmasi password tidak cocok.";
    } else {
        $stmt_cek = mysqli_prepare($conn, "SELECT id_user FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt_cek, "s", $email);
        mysqli_stmt_execute($stmt_cek);
        $res_cek = mysqli_stmt_get_result($stmt_cek);
        $sudah_ada = mysqli_num_rows($res_cek) > 0;
        mysqli_stmt_close($stmt_cek);

        if ($sudah_ada) {
            $error = "Email sudah terdaftar. Silakan gunakan email lain atau masuk.";
        } else {
            $pass_hash    = password_hash($password, PASSWORD_DEFAULT);
            $jawaban_hash = password_hash(strtolower($jawaban), PASSWORD_DEFAULT);
            $role         = 'pelanggan';

            $stmt_ins = mysqli_prepare($conn, "INSERT INTO users (nama_lengkap, email, password, no_whatsapp, alamat, pertanyaan_keamanan, jawaban_keamanan, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_ins, "ssssssss", $nama, $email, $pass_hash, $no_wa, $alamat, $pertanyaan, $jawaban_hash, $role);

            if (mysqli_stmt_execute($stmt_ins)) {
                mysqli_stmt_close($stmt_ins);
                $_SESSION['flash_register'] = "Pendaftaran berhasil! Silakan masuk menggunakan akun Anda.";
                header("Location: login.php");
                exit;
            } else {
                mysqli_stmt_close($stmt_ins);
                $error = "Gagal mendaftarkan akun. Silakan coba lagi.";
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
    <title>Daftar Akun - Njam-njam Kitchen</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/auth.css?v=1">
</head>
<body class="auth-page">
    <div class="auth-backdrop"></div>

    <div class="auth-modal modal-wide">
        <div class="auth-brand">
            <span class="brand-pill">🍲 Njam-njam Kitchen</span>
            <h1 class="auth-title">Buat Akun Pelanggan</h1>
            <p class="auth-subtitle">Daftar untuk mulai memesan paket katering acara Anda.</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="auth-alert error">⚠️ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="register.php">
            <?php echo csrfField(); ?>

            <div class="form-group">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" class="form-control" required placeholder="Masukkan nama lengkap" value="<?php echo htmlspecialchars($_POST['nama_lengkap'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required placeholder="nama@email.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label class="form-label">No. WhatsApp</label>
                <input type="text" name="no_whatsapp" class="form-control" required placeholder="081234567890" value="<?php echo htmlspecialchars($_POST['no_whatsapp'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label class="form-label">Alamat Pengiriman</label>
                <textarea name="alamat" class="form-control" rows="2" required placeholder="Masukkan alamat lengkap pengiriman..."><?php echo htmlspecialchars($_POST['alamat'] ?? ''); ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Password (Minimal 6 karakter)</label>
                <input type="password" name="password" class="form-control" required minlength="6" placeholder="Buat password">
            </div>

            <div class="form-group">
                <label class="form-label">Konfirmasi Password</label>
                <input type="password" name="konfirmasi_password" class="form-control" required minlength="6" placeholder="Ulangi password">
            </div>

            <div class="form-group">
                <label class="form-label">Pertanyaan Keamanan (Untuk Lupa Password)</label>
                <select name="pertanyaan_keamanan" class="form-control" required>
                    <option value="Apa makanan favorit Anda?">Apa makanan favorit Anda?</option>
                    <option value="Di kota mana Anda lahir?">Di kota mana Anda lahir?</option>
                    <option value="Siapa nama hewan peliharaan pertama Anda?">Siapa nama hewan peliharaan pertama Anda?</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Jawaban Keamanan</label>
                <input type="text" name="jawaban_keamanan" class="form-control" required placeholder="Jawaban Anda">
            </div>

            <button type="submit" class="btn-auth-primary">Daftar Sekarang →</button>
        </form>

        <div class="auth-footer">
            Sudah punya akun? <a href="login.php">Masuk di sini</a>
        </div>
    </div>
</body>
</html>