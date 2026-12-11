<?php
require_once 'config/koneksi.php';
if (file_exists('config/fungsi.php')) {
    require_once 'config/fungsi.php';
}

if (isset($_SESSION['id_user'])) {
    header("Location: index.php");
    exit;
}

$page_title = "Daftar Akun";
$error = '';
$sukses = '';

$kolom_users = [];
$res_ku = mysqli_query($conn, "SHOW COLUMNS FROM users");
if ($res_ku) {
    while ($c = mysqli_fetch_assoc($res_ku)) {
        $kolom_users[] = $c['Field'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama        = trim($_POST['nama_lengkap'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $no_wa       = trim($_POST['no_whatsapp'] ?? '');
    $alamat      = trim($_POST['alamat'] ?? '');
    $password    = $_POST['password'] ?? '';
    $konfirmasi  = $_POST['konfirmasi_password'] ?? '';
    $pertanyaan  = trim($_POST['pertanyaan_keamanan'] ?? '');
    $jawaban     = trim($_POST['jawaban_keamanan'] ?? '');

    if ($nama === '' || $email === '' || $password === '') {
        $error = "Nama lengkap, email, dan password wajib diisi.";
    } elseif ($password !== $konfirmasi) {
        $error = "Konfirmasi password tidak cocok.";
    } else {
        $email_esc = mysqli_real_escape_string($conn, $email);
        $cek = mysqli_query($conn, "SELECT id_user FROM users WHERE email = '$email_esc' LIMIT 1");

        if ($cek && mysqli_num_rows($cek) > 0) {
            $error = "Email sudah terdaftar. Silakan gunakan email lain atau masuk.";
        } else {
            $nama_esc   = mysqli_real_escape_string($conn, $nama);
            $wa_esc     = mysqli_real_escape_string($conn, $no_wa);
            $alamat_esc = mysqli_real_escape_string($conn, $alamat);
            $pass_hash  = password_hash($password, PASSWORD_DEFAULT);

            $fields = ['nama_lengkap', 'email', 'password', 'role'];
            $values = ["'$nama_esc'", "'$email_esc'", "'$pass_hash'", "'pelanggan'"];

            if (in_array('no_whatsapp', $kolom_users)) {
                $fields[] = 'no_whatsapp';
                $values[] = "'$wa_esc'";
            }
            if (in_array('alamat', $kolom_users)) {
                $fields[] = 'alamat';
                $values[] = "'$alamat_esc'";
            }
            if (in_array('pertanyaan_keamanan', $kolom_users) && $pertanyaan !== '') {
                $fields[] = 'pertanyaan_keamanan';
                $values[] = "'" . mysqli_real_escape_string($conn, $pertanyaan) . "'";
            }
            if (in_array('jawaban_keamanan', $kolom_users) && $jawaban !== '') {
                $fields[] = 'jawaban_keamanan';
                $values[] = "'" . mysqli_real_escape_string($conn, strtolower($jawaban)) . "'";
            }

            $sql = "INSERT INTO users (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $values) . ")";
            if (mysqli_query($conn, $sql)) {
                $sukses = "Pendaftaran berhasil! Silakan masuk menggunakan akun Anda.";
            } else {
                $error = "Gagal mendaftarkan akun: " . mysqli_error($conn);
            }
        }
    }
}

include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="auth-wrapper" style="max-width: 480px;">
    <div class="card">
        <h1 class="auth-title">Buat Akun Pelanggan</h1>
        <p class="auth-subtitle">Daftar untuk mulai memesan katering di Njam Njam Kitchen.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error">⚠️ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($sukses !== ''): ?>
            <div class="alert alert-success">✅ <?php echo htmlspecialchars($sukses); ?></div>
        <?php endif; ?>

        <form method="POST" action="register.php">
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
                <textarea name="alamat" class="form-control" rows="2" placeholder="Masukkan alamat lengkap pengiriman..."><?php echo htmlspecialchars($_POST['alamat'] ?? ''); ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required placeholder="Buat password">
            </div>

            <div class="form-group">
                <label class="form-label">Konfirmasi Password</label>
                <input type="password" name="konfirmasi_password" class="form-control" required placeholder="Ulangi password">
            </div>

            <?php if (in_array('pertanyaan_keamanan', $kolom_users)): ?>
                <div class="form-group">
                    <label class="form-label">Pertanyaan Keamanan (Untuk Lupa Password)</label>
                    <select name="pertanyaan_keamanan" class="form-control">
                        <option value="Apa makanan favorit Anda?">Apa makanan favorit Anda?</option>
                        <option value="Di kota mana Anda lahir?">Di kota mana Anda lahir?</option>
                        <option value="Siapa nama hewan peliharaan pertama Anda?">Siapa nama hewan peliharaan pertama Anda?</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Jawaban Keamanan</label>
                    <input type="text" name="jawaban_keamanan" class="form-control" placeholder="Jawaban Anda">
                </div>
            <?php endif; ?>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 8px;">Daftar Sekarang</button>
        </form>

        <p class="text-center" style="margin-top: 18px; font-size: 0.9rem; color: #6B6560;">
            Sudah punya akun? <a href="login.php" style="color: #D95D39; font-weight: 700; text-decoration: none;">Masuk di sini</a>
        </p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>