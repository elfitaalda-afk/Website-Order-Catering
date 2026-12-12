<?php
require_once '../config/koneksi.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];

// Deteksi kolom tabel users secara dinamis
$kolom_users = [];
$res_ku = mysqli_query($conn, "SHOW COLUMNS FROM users");
if ($res_ku) {
    while ($cu = mysqli_fetch_assoc($res_ku)) {
        $kolom_users[] = $cu['Field'];
    }
}

$col_nama = in_array('nama_lengkap', $kolom_users) ? 'nama_lengkap' : (in_array('nama', $kolom_users) ? 'nama' : 'nama_lengkap');

$col_wa = '';
foreach (['no_whatsapp', 'no_hp', 'telepon', 'no_telp'] as $k) {
    if (in_array($k, $kolom_users)) { $col_wa = $k; break; }
}

$col_alamat = '';
foreach (['alamat', 'alamat_pengiriman', 'alamat_lengkap'] as $k) {
    if (in_array($k, $kolom_users)) { $col_alamat = $k; break; }
}

$col_tanya = '';
foreach (['pertanyaan_keamanan', 'security_question'] as $k) {
    if (in_array($k, $kolom_users)) { $col_tanya = $k; break; }
}

$col_jawab = '';
foreach (['jawaban_keamanan', 'security_answer', 'jawaban'] as $k) {
    if (in_array($k, $kolom_users)) { $col_jawab = $k; break; }
}

$col_pass = in_array('password', $kolom_users) ? 'password' : 'kata_sandi';

// Ambil data pelanggan saat ini
$q_user = mysqli_query($conn, "SELECT * FROM users WHERE id_user = $id_user LIMIT 1");
if (!$q_user || mysqli_num_rows($q_user) === 0) {
    session_destroy();
    header("Location: ../login.php");
    exit;
}
$user = mysqli_fetch_assoc($q_user);

$pesan_sukses = $_SESSION['flash_profil_sukses'] ?? '';
$pesan_error  = $_SESSION['flash_profil_error'] ?? '';
unset($_SESSION['flash_profil_sukses'], $_SESSION['flash_profil_error']);

// Proses aksi form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? 'update_profil';

    // 1. Simpan Perubahan Profil & Keamanan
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
            $email_esc = mysqli_real_escape_string($conn, $email);
            $cek_email = mysqli_query($conn, "SELECT id_user FROM users WHERE email = '$email_esc' AND id_user != $id_user LIMIT 1");
            if ($cek_email && mysqli_num_rows($cek_email) > 0) {
                $pesan_error = "Email tersebut sudah digunakan oleh akun lain.";
            } else {
                $nama_esc   = mysqli_real_escape_string($conn, $nama);
                $wa_esc     = mysqli_real_escape_string($conn, $wa);
                $alamat_esc = mysqli_real_escape_string($conn, $alamat);

                $sets = [
                    "$col_nama = '$nama_esc'",
                    "email = '$email_esc'"
                ];
                if ($col_wa !== '')     { $sets[] = "$col_wa = '$wa_esc'"; }
                if ($col_alamat !== '') { $sets[] = "$col_alamat = '$alamat_esc'"; }
                if ($col_tanya !== '' && $pertanyaan !== '') {
                    $tanya_esc = mysqli_real_escape_string($conn, $pertanyaan);
                    $sets[] = "$col_tanya = '$tanya_esc'";
                }
                if ($col_jawab !== '' && $jawaban_baru !== '') {
                    $jawab_lama = (string) ($user[$col_jawab] ?? '');
                    if (strpos($jawab_lama, '$2y$') === 0 || strpos($jawab_lama, '$2a$') === 0) {
                        $jawab_simpan = password_hash(strtolower($jawaban_baru), PASSWORD_DEFAULT);
                    } else {
                        $jawab_simpan = $jawaban_baru;
                    }
                    $jawab_esc = mysqli_real_escape_string($conn, $jawab_simpan);
                    $sets[] = "$col_jawab = '$jawab_esc'";
                }
                if ($pass_baru !== '') {
                    $pass_hash = mysqli_real_escape_string($conn, password_hash($pass_baru, PASSWORD_DEFAULT));
                    $sets[] = "$col_pass = '$pass_hash'";
                }

                if (mysqli_query($conn, "UPDATE users SET " . implode(', ', $sets) . " WHERE id_user = $id_user")) {
                    if (isset($_SESSION['nama_lengkap'])) { $_SESSION['nama_lengkap'] = $nama; }
                    if (isset($_SESSION['nama']))         { $_SESSION['nama'] = $nama; }
                    $_SESSION['flash_profil_sukses'] = "Perubahan data profil berhasil disimpan.";
                    header("Location: profil.php");
                    exit;
                } else {
                    $pesan_error = "Gagal menyimpan perubahan profil ke database.";
                }
            }
        }
    }

    // 2. Hapus Akun Pelanggan Secara Permanen
    if ($aksi === 'hapus_akun') {
        $password_konfirmasi = $_POST['password_konfirmasi'] ?? '';
        $hash_tersimpan      = (string) ($user[$col_pass] ?? '');

        $password_valid = false;
        if ($password_konfirmasi !== '') {
            if (password_verify($password_konfirmasi, $hash_tersimpan) || $password_konfirmasi === $hash_tersimpan || md5($password_konfirmasi) === $hash_tersimpan) {
                $password_valid = true;
            }
        }

        if (!$password_valid) {
            $pesan_error = "Password konfirmasi salah. Penghapusan akun dibatalkan.";
        } else {
            $kolom_pesanan = [];
            $res_kp = mysqli_query($conn, "SHOW COLUMNS FROM pesanan");
            if ($res_kp) {
                while ($cp = mysqli_fetch_assoc($res_kp)) {
                    $kolom_pesanan[] = $cp['Field'];
                }
            }
            $col_status = in_array('status_pesanan', $kolom_pesanan) ? 'status_pesanan' : (in_array('status', $kolom_pesanan) ? 'status' : '');

            $ada_order_aktif = false;
            if ($col_status !== '') {
                $q_aktif = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM pesanan WHERE id_user = $id_user AND $col_status NOT IN ('Selesai', 'Dibatalkan')");
                if ($q_aktif && $r_aktif = mysqli_fetch_assoc($q_aktif)) {
                    if ((int) $r_aktif['jml'] > 0) {
                        $ada_order_aktif = true;
                    }
                }
            }

            if ($ada_order_aktif) {
                $pesan_error = "Akun tidak dapat dihapus karena masih ada pesanan yang sedang berjalan. Selesaikan atau batalkan pesanan terlebih dahulu.";
            } else {
                $cek_pb = mysqli_query($conn, "SHOW TABLES LIKE 'pembayaran'");
                if ($cek_pb && mysqli_num_rows($cek_pb) > 0) {
                    mysqli_query($conn, "DELETE FROM pembayaran WHERE id_pesanan IN (SELECT id_pesanan FROM pesanan WHERE id_user = $id_user)");
                }
                $cek_dp = mysqli_query($conn, "SHOW TABLES LIKE 'detail_pesanan'");
                if ($cek_dp && mysqli_num_rows($cek_dp) > 0) {
                    mysqli_query($conn, "DELETE FROM detail_pesanan WHERE id_pesanan IN (SELECT id_pesanan FROM pesanan WHERE id_user = $id_user)");
                }
                mysqli_query($conn, "DELETE FROM pesanan WHERE id_user = $id_user");

                if (mysqli_query($conn, "DELETE FROM users WHERE id_user = $id_user")) {
                    $_SESSION = [];
                    session_destroy();
                    header("Location: ../login.php");
                    exit;
                } else {
                    $pesan_error = "Terjadi kendala saat menghapus akun dari database.";
                }
            }
        }
    }
}

$val_nama   = $user[$col_nama] ?? '';
$val_email  = $user['email'] ?? '';
$val_wa     = ($col_wa !== '') ? ($user[$col_wa] ?? '') : '';
$val_alamat = ($col_alamat !== '') ? ($user[$col_alamat] ?? '') : '';
$val_tanya  = ($col_tanya !== '') ? ($user[$col_tanya] ?? 'Di kota mana Anda lahir?') : 'Di kota mana Anda lahir?';

$daftar_pertanyaan = [
    'Di kota mana Anda lahir?',
    'Apa makanan favorit Anda?',
    'Siapa nama hewan peliharaan pertama Anda?',
    'Apa nama sekolah dasar Anda?',
    'Siapa nama ibu kandung Anda?'
];
if ($val_tanya !== '' && !in_array($val_tanya, $daftar_pertanyaan)) {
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
    <style>
        .profil-wrapper {
            max-width: 1120px;
            margin: 0 auto 32px;
        }
        .profil-grid {
            display: grid;
            grid-template-columns: 1fr 1.18fr;
            gap: 24px;
            align-items: stretch;
        }
        .profil-left-stack {
            display: flex;
            flex-direction: column;
            gap: 24px;
        }
        .profil-card {
            background: #FFFFFF;
            border: 1px solid #E2DDD5;
            border-radius: 20px;
            padding: 26px;
            box-shadow: 0 4px 16px rgba(35, 31, 32, 0.03);
        }
        .profil-card-danger {
            background: #FFFDFD;
            border: 1px solid #F0D4D4;
            border-radius: 20px;
            padding: 26px;
            box-shadow: 0 4px 16px rgba(185, 28, 28, 0.03);
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .profil-card-header {
            display: flex;
            align-items: center;
            gap: 9px;
            margin: 0 0 18px;
            padding-bottom: 14px;
            border-bottom: 1px solid #EFECE6;
            font-size: 1.06rem;
            font-weight: 800;
            color: #231F20;
        }
        .profil-summary-box {
            border: 1px solid #EAE5DC;
            border-radius: 14px;
            overflow: hidden;
        }
        .profil-summary-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.88rem;
        }
        .profil-summary-table tr {
            border-bottom: 1px solid #EFECE6;
        }
        .profil-summary-table tr:last-child {
            border-bottom: none;
        }
        .profil-summary-table td.lbl {
            width: 42%;
            padding: 13px 16px;
            background: #F7F5F0;
            font-weight: 700;
            color: #4A4540;
        }
        .profil-summary-table td.val {
            padding: 13px 16px;
            background: #FFFFFF;
            color: #231F20;
            font-weight: 500;
            word-break: break-word;
        }
        .form-row-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-label {
            display: block;
            font-size: 0.83rem;
            font-weight: 700;
            color: #231F20;
            margin-bottom: 6px;
        }
        .form-control {
            width: 100%;
            padding: 11px 14px;
            border: 1.5px solid #DCD6CD;
            border-radius: 11px;
            font-family: inherit;
            font-size: 0.89rem;
            color: #231F20;
            background: #FFFFFF;
            box-sizing: border-box;
            transition: border-color 0.2s ease;
        }
        .form-control:focus {
            outline: none;
            border-color: #D95D39;
        }
        .form-section-divider {
            margin: 18px 0 16px;
            padding-top: 16px;
            border-top: 1px dashed #E2DDD5;
        }
        .btn-primary-full {
            width: 100%;
            padding: 13px 18px;
            border: none;
            border-radius: 12px;
            background: #D95D39;
            color: #FFFFFF;
            font-family: inherit;
            font-weight: 700;
            font-size: 0.92rem;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(217, 93, 57, 0.22);
            margin-top: 4px;
        }
        .btn-danger-full {
            width: 100%;
            padding: 12px 16px;
            border: none;
            border-radius: 11px;
            background: #B91C1C;
            color: #FFFFFF;
            font-family: inherit;
            font-weight: 700;
            font-size: 0.88rem;
            cursor: pointer;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 7px;
        }

        @media (max-width: 920px) {
            .profil-grid {
                grid-template-columns: 1fr;
            }
            .form-row-2 {
                grid-template-columns: 1fr;
                gap: 0;
            }
        }
    </style>
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div class="profil-wrapper">
    <!-- Header Halaman -->
    <div style="margin-bottom:22px;">
        <span style="display:inline-flex; align-items:center; gap:6px; padding:6px 13px; border-radius:999px; background:#FDF0EC; color:#D95D39; font-size:0.78rem; font-weight:700; margin-bottom:8px;">
            👤 Informasi Akun Pelanggan
        </span>
        <h1 style="margin:0; font-size:1.65rem; color:#231F20;">Profil Saya</h1>
        <p style="margin:4px 0 0; font-size:0.9rem; color:#6B6560;">Data identitas dan alamat pengiriman yang tersimpan di akun Anda.</p>
    </div>

    <?php if ($pesan_sukses !== ''): ?>
        <div style="background:#EAF4F0; border:1.5px solid #3B6E5C; color:#244B3E; padding:14px 18px; border-radius:14px; margin-bottom:20px; font-size:0.88rem; font-weight:600;">
            ✅ <?php echo htmlspecialchars($pesan_sukses); ?>
        </div>
    <?php endif; ?>

    <?php if ($pesan_error !== ''): ?>
        <div style="background:#FDF0EC; border:1.5px solid #D95D39; color:#9E381B; padding:14px 18px; border-radius:14px; margin-bottom:20px; font-size:0.88rem; font-weight:600;">
            ⚠️ <?php echo htmlspecialchars($pesan_error); ?>
        </div>
    <?php endif; ?>

    <!-- Grid Utama 2 Kolom Seimbang -->
    <div class="profil-grid">
        <!-- KOLOM KIRI: Data Tersimpan + Hapus Akun -->
        <div class="profil-left-stack">
            <!-- Kartu 1: Data Tersimpan Saat Ini -->
            <div class="profil-card">
                <h2 class="profil-card-header">📋 Data Tersimpan Saat Ini</h2>

                <div class="profil-summary-box">
                    <table class="profil-summary-table">
                        <tr>
                            <td class="lbl">Nama Lengkap</td>
                            <td class="val" style="font-weight:800;"><?php echo htmlspecialchars($val_nama !== '' ? $val_nama : '-'); ?></td>
                        </tr>
                        <tr>
                            <td class="lbl">Email Terdaftar</td>
                            <td class="val"><?php echo htmlspecialchars($val_email !== '' ? $val_email : '-'); ?></td>
                        </tr>
                        <tr>
                            <td class="lbl">No. WhatsApp</td>
                            <td class="val"><?php echo htmlspecialchars($val_wa !== '' ? $val_wa : '-'); ?></td>
                        </tr>
                        <tr>
                            <td class="lbl">Alamat Pengiriman</td>
                            <td class="val"><?php echo htmlspecialchars($val_alamat !== '' ? $val_alamat : 'Belum diatur'); ?></td>
                        </tr>
                        <?php if ($col_tanya !== ''): ?>
                            <tr>
                                <td class="lbl">Pertanyaan Keamanan</td>
                                <td class="val"><?php echo htmlspecialchars($val_tanya); ?></td>
                            </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>

            <!-- Kartu 2: Hapus Akun Pelanggan (Sejajar di Bawah Kartu Kiri) -->
            <div class="profil-card-danger">
                <div>
                    <div style="display:flex; align-items:center; gap:8px; margin-bottom:8px; font-size:1rem; font-weight:800; color:#B91C1C;">
                        ⚠️ Hapus Akun Pelanggan
                    </div>
                    <p style="margin:0 0 16px; font-size:0.84rem; color:#7F1D1D; line-height:1.55;">
                        Menghapus akun akan menghapus data profil dan riwayat pesanan Anda secara permanen. Tindakan ini tidak dapat dibatalkan.
                    </p>
                </div>

                <form method="POST" action="profil.php" onsubmit="return confirm('PERINGATAN: Akun dan seluruh data Anda akan dihapus permanen. Lanjutkan?');">
                    <input type="hidden" name="aksi" value="hapus_akun">
                    <div class="form-group" style="margin-bottom:12px;">
                        <label class="form-label" style="color:#7F1D1D;">Konfirmasi Password Anda</label>
                        <input
                            type="password"
                            name="password_konfirmasi"
                            class="form-control"
                            placeholder="Masukkan password akun untuk menghapus"
                            required
                            style="border-color:#E7BEBE;"
                        >
                    </div>
                    <button type="submit" class="btn-danger-full">
                        🗑️ Hapus Akun Permanen
                    </button>
                </form>
            </div>
        </div>

        <!-- KOLOM KANAN: Ubah Data Profil -->
        <div class="profil-card">
            <h2 class="profil-card-header">✏️ Ubah Data Profil</h2>

            <form method="POST" action="profil.php">
                <input type="hidden" name="aksi" value="update_profil">

                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" class="form-control" value="<?php echo htmlspecialchars($val_nama); ?>" required>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($val_email); ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">No. WhatsApp</label>
                        <input type="text" name="no_whatsapp" class="form-control" value="<?php echo htmlspecialchars($val_wa); ?>">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Alamat Lengkap Pengiriman</label>
                    <textarea name="alamat" rows="2" class="form-control" style="resize:vertical;"><?php echo htmlspecialchars($val_alamat); ?></textarea>
                </div>

                <div class="form-section-divider">
                    <?php if ($col_tanya !== ''): ?>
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
                    <?php endif; ?>

                    <?php if ($col_jawab !== ''): ?>
                        <div class="form-group">
                            <label class="form-label">Jawaban Keamanan Baru <span style="font-weight:500; color:#6B6560;">(Kosongkan jika tidak diubah)</span></label>
                            <input type="text" name="jawaban_keamanan" class="form-control" placeholder="Isi jika ingin mengganti jawaban keamanan">
                        </div>
                    <?php endif; ?>

                    <div class="form-group" style="margin-bottom:16px;">
                        <label class="form-label">Password Baru <span style="font-weight:500; color:#6B6560;">(Opsional)</span></label>
                        <input type="password" name="password_baru" class="form-control" placeholder="Kosongkan jika tidak ingin mengganti password">
                    </div>
                </div>

                <button type="submit" class="btn-primary-full">
                    Simpan Perubahan Profil
                </button>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
</body>
</html>