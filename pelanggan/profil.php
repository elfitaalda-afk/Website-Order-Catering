<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../includes/cek_akses.php';
/** @var mysqli $conn */

wajibPelanggan();
$id_user = (int) $_SESSION['id_user'];

$stmt_u = mysqli_prepare($conn, "SELECT * FROM users WHERE id_user = ? LIMIT 1");
mysqli_stmt_bind_param($stmt_u, "i", $id_user);
mysqli_stmt_execute($stmt_u);
$res_u = mysqli_stmt_get_result($stmt_u);
$user = mysqli_fetch_assoc($res_u);
mysqli_stmt_close($stmt_u);

if (!$user) {
    session_destroy();
    header("Location: ../login.php");
    exit;
}

$pesan_sukses = $_SESSION['flash_profil_sukses'] ?? '';
$pesan_error  = $_SESSION['flash_profil_error'] ?? '';
unset($_SESSION['flash_profil_sukses'], $_SESSION['flash_profil_error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajibCsrf();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'update_profil') {
        $nama         = trim($_POST['nama_lengkap'] ?? '');
        $email        = trim($_POST['email'] ?? '');
        $wa           = trim($_POST['no_whatsapp'] ?? '');
        $alamat       = trim($_POST['alamat'] ?? '');
        $pertanyaan   = trim($_POST['pertanyaan_keamanan'] ?? '');
        $jawaban_baru = trim($_POST['jawaban_keamanan'] ?? '');
        $pass_baru    = $_POST['password_baru'] ?? '';

        if ($nama === '' || $email === '') {
            $pesan_error = "Nama lengkap dan email wajib diisi.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $pesan_error = "Format alamat email tidak valid.";
        } elseif ($pass_baru !== '' && strlen($pass_baru) < 6) {
            $pesan_error = "Password baru minimal terdiri dari 6 karakter.";
        } else {
            $stmt_cek = mysqli_prepare($conn, "SELECT id_user FROM users WHERE email = ? AND id_user != ? LIMIT 1");
            mysqli_stmt_bind_param($stmt_cek, "si", $email, $id_user);
            mysqli_stmt_execute($stmt_cek);
            $res_cek = mysqli_stmt_get_result($stmt_cek);
            $email_dipakai = mysqli_num_rows($res_cek) > 0;
            mysqli_stmt_close($stmt_cek);

            if ($email_dipakai) {
                $pesan_error = "Email tersebut sudah digunakan oleh akun lain.";
            } else {
                $jawab_simpan = ($jawaban_baru !== '')
                    ? password_hash(strtolower($jawaban_baru), PASSWORD_DEFAULT)
                    : $user['jawaban_keamanan'];

                $pass_simpan = ($pass_baru !== '')
                    ? password_hash($pass_baru, PASSWORD_DEFAULT)
                    : $user['password'];

                $stmt_up = mysqli_prepare($conn, "UPDATE users SET nama_lengkap = ?, email = ?, no_whatsapp = ?, alamat = ?, pertanyaan_keamanan = ?, jawaban_keamanan = ?, password = ? WHERE id_user = ?");
                mysqli_stmt_bind_param($stmt_up, "sssssssi", $nama, $email, $wa, $alamat, $pertanyaan, $jawab_simpan, $pass_simpan, $id_user);

                if (mysqli_stmt_execute($stmt_up)) {
                    mysqli_stmt_close($stmt_up);
                    $_SESSION['nama_lengkap'] = $nama;
                    $_SESSION['flash_profil_sukses'] = "Perubahan data profil berhasil disimpan.";
                    header("Location: profil.php");
                    exit;
                } else {
                    mysqli_stmt_close($stmt_up);
                    $pesan_error = "Gagal menyimpan perubahan profil.";
                }
            }
        }
    } elseif ($aksi === 'hapus_akun') {
        $password_konfirmasi = $_POST['password_konfirmasi'] ?? '';

        if (!password_verify($password_konfirmasi, $user['password'])) {
            $pesan_error = "Password konfirmasi salah. Penghapusan akun dibatalkan.";
        } else {
            $stmt_aktif = mysqli_prepare($conn, "SELECT COUNT(*) AS jml FROM pesanan WHERE id_user = ? AND status_pesanan NOT IN ('Selesai', 'Dibatalkan')");
            mysqli_stmt_bind_param($stmt_aktif, "i", $id_user);
            mysqli_stmt_execute($stmt_aktif);
            $res_aktif = mysqli_stmt_get_result($stmt_aktif);
            $r_aktif = mysqli_fetch_assoc($res_aktif);
            mysqli_stmt_close($stmt_aktif);

            if ((int) ($r_aktif['jml'] ?? 0) > 0) {
                $pesan_error = "Akun tidak dapat dihapus karena masih ada pesanan yang sedang berjalan.";
            } else {
                $stmt_del = mysqli_prepare($conn, "DELETE FROM users WHERE id_user = ?");
                mysqli_stmt_bind_param($stmt_del, "i", $id_user);
                if (mysqli_stmt_execute($stmt_del)) {
                    mysqli_stmt_close($stmt_del);
                    $_SESSION = [];
                    session_destroy();
                    header("Location: ../login.php");
                    exit;
                }
                mysqli_stmt_close($stmt_del);
                $pesan_error = "Terjadi kendala saat menghapus akun.";
            }
        }
    }
}

$daftar_pertanyaan = [
    'Di kota mana Anda lahir?',
    'Apa makanan favorit Anda?',
    'Siapa nama hewan peliharaan pertama Anda?',
    'Apa nama sekolah dasar Anda?',
    'Siapa nama ibu kandung Anda?'
];
$val_tanya = $user['pertanyaan_keamanan'] ?? 'Di kota mana Anda lahir?';
if ($val_tanya !== '' && !in_array($val_tanya, $daftar_pertanyaan, true)) {
    array_unshift($daftar_pertanyaan, $val_tanya);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - Njam-njam Kitchen</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css?v=10">
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div class="container">
    <div style="margin-bottom:22px;">
        <span style="display:inline-flex; align-items:center; gap:6px; padding:6px 13px; border-radius:999px; background:#FDF0EC; color:#D95D39; font-size:0.78rem; font-weight:700; margin-bottom:8px;">
            👤 Informasi Akun Pelanggan
        </span>
        <h1 style="margin:0; font-size:1.65rem; color:#231F20;">Profil Saya</h1>
        <p style="margin:4px 0 0; font-size:0.9rem; color:#6B6560;">Data identitas dan alamat pengiriman yang tersimpan di akun Anda.</p>
    </div>

    <?php if ($pesan_sukses !== ''): ?>
        <div class="alert alert-success">✅ <?php echo htmlspecialchars($pesan_sukses); ?></div>
    <?php endif; ?>

    <?php if ($pesan_error !== ''): ?>
        <div class="alert alert-error">⚠️ <?php echo htmlspecialchars($pesan_error); ?></div>
    <?php endif; ?>

    <div class="profile-grid">
        <div>
            <div class="card">
                <div class="card-header">📋 Data Tersimpan Saat Ini</div>
                <table class="table">
                    <tr><th>Nama Lengkap</th><td><strong><?php echo htmlspecialchars($user['nama_lengkap']); ?></strong></td></tr>
                    <tr><th>Email Terdaftar</th><td><?php echo htmlspecialchars($user['email']); ?></td></tr>
                    <tr><th>No. WhatsApp</th><td><?php echo htmlspecialchars($user['no_whatsapp'] ?: '-'); ?></td></tr>
                    <tr><th>Alamat Pengiriman</th><td><?php echo htmlspecialchars($user['alamat'] ?: 'Belum diatur'); ?></td></tr>
                    <tr><th>Pertanyaan Keamanan</th><td><?php echo htmlspecialchars($val_tanya); ?></td></tr>
                </table>
            </div>

            <div class="card" style="border-color:#F0D4D4; background:#FFFDFD;">
                <div class="card-header" style="color:#B91C1C;">⚠️ Hapus Akun Pelanggan</div>
                <p style="font-size:0.85rem; color:#7F1D1D; margin-bottom:14px;">
                    Menghapus akun akan menghapus data profil dan riwayat pesanan Anda secara permanen.
                </p>
                <form method="POST" action="profil.php" onsubmit="return confirm('PERINGATAN: Akun dan seluruh data Anda akan dihapus permanen. Lanjutkan?');">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="aksi" value="hapus_akun">
                    <div class="form-group">
                        <label class="form-label" style="color:#7F1D1D;">Konfirmasi Password Anda</label>
                        <input type="password" name="password_konfirmasi" class="form-control" placeholder="Masukkan password akun untuk menghapus" required>
                    </div>
                    <button type="submit" class="btn btn-danger btn-block">🗑️ Hapus Akun Permanen</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">✏️ Ubah Data Profil</div>
            <form method="POST" action="profil.php">
                <?php echo csrfField(); ?>
                <input type="hidden" name="aksi" value="update_profil">

                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" class="form-control" value="<?php echo htmlspecialchars($user['nama_lengkap']); ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">No. WhatsApp</label>
                    <input type="text" name="no_whatsapp" class="form-control" value="<?php echo htmlspecialchars($user['no_whatsapp'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Alamat Lengkap Pengiriman</label>
                    <textarea name="alamat" rows="2" class="form-control"><?php echo htmlspecialchars($user['alamat'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Pertanyaan Keamanan</label>
                    <select name="pertanyaan_keamanan" class="form-control">
                        <?php foreach ($daftar_pertanyaan as $tanya_opt): ?>
                            <option value="<?php echo htmlspecialchars($tanya_opt); ?>" <?php echo ($val_tanya === $tanya_opt) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($tanya_opt); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Jawaban Keamanan Baru (Kosongkan jika tidak diubah)</label>
                    <input type="text" name="jawaban_keamanan" class="form-control" placeholder="Isi jika ingin mengganti jawaban keamanan">
                </div>

                <div class="form-group">
                    <label class="form-label">Password Baru (Opsional, minimal 6 karakter)</label>
                    <input type="password" name="password_baru" class="form-control" minlength="6" placeholder="Kosongkan jika tidak ingin mengganti password">
                </div>

                <button type="submit" class="btn btn-primary btn-block">Simpan Perubahan Profil</button>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
</body>
</html>